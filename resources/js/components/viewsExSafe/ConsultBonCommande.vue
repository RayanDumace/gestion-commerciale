<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold" :class="isConsultationMode ? 'text-blue-700' : isActionMode ? 'text-orange-700' : isCreateMode ? 'text-green-700' : 'text-green-700'">
                    {{ isConsultationMode ? '📋 Afficher les Bons de Commande' : isActionMode ? '⚙️ Actions sur les Bons de Commande' : isCreateMode ? '➕ Créer des Bons de Commande' : '📋 Consultation des Bons de Commande' }}
                </h1>
                <p v-if="isConsultationMode || isActionMode || isCreateMode" class="mt-1 text-sm text-gray-600">
                    {{ isConsultationMode ? 'Consultez les informations détaillées des bons de commande, leurs statuts et historiques' : isActionMode ? 'Effectuez des actions sur les bons de commande : modifier, supprimer, valider, etc.' : isCreateMode ? 'Créez de nouveaux bons de commande. Par défaut, seuls les bons créés aujourd\'hui sont affichés.' : '' }}
                </p>
            </div>
            <!-- Debug badge (à retirer en production) -->
            <div v-if="props.title" class="text-xs px-2 py-1 rounded" :class="isActionMode ? 'bg-orange-100 text-orange-700' : isConsultationMode ? 'bg-blue-100 text-blue-700' : isCreateMode ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'">
                Mode: {{ isActionMode ? 'Action' : isConsultationMode ? 'Afficher' : isCreateMode ? 'Créer' : 'Standard' }} | Titre: {{ props.title }}
            </div>
        </div>

        <!-- Statistiques - Masquées en mode Créer -->
        <div v-if="!isCreateMode" class="mb-6 grid grid-cols-1 gap-3 md:grid-cols-5">
            <div class="rounded-lg border-l-4 border-green-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-1.5">
                        <svg class="h-4 w-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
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
                <button
                    @click="rechercher"
                    class="rounded-lg bg-green-600 px-4 py-2 text-white hover:bg-green-700"
                >
                    🔍 Rechercher
                </button>
                <button
                    @click="resetFiltres"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50"
                >
                    🔄 Réinitialiser
                </button>
                <button
                    @click="ouvrirModalNoteListe"
                    class="rounded-lg bg-purple-600 px-4 py-2 text-white hover:bg-purple-700"
                >
                    📄 Imprimer la liste
                </button>
            </div>
        </div>

        <!-- Tableau des bons de commande - Masqué en mode Créer -->
        <div v-if="!isCreateMode" class="rounded-xl border border-gray-200 bg-white p-6 shadow">
            <div class="overflow-x-auto">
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
                            :class="[
                                'border-b',
                                (bc.statut === 'annule' || bc.statut === 'annulé' || bc.statut === 'annulee' || bc.statut === 'annulée')
                                    ? 'bg-red-50 border-red-200 hover:bg-red-100'
                                    : 'border-gray-100 hover:bg-gray-50'
                            ]"
                        >
                            <td :class="[
                                'px-4 py-3 text-sm',
                                (bc.statut === 'annule' || bc.statut === 'annulé' || bc.statut === 'annulee' || bc.statut === 'annulée')
                                    ? 'text-red-600'
                                    : 'text-gray-600'
                            ]">{{ formatDate(bc.date_bon_commande || bc.created_at) }}</td>
                            <td :class="[
                                'px-4 py-3 text-sm font-mono',
                                (bc.statut === 'annule' || bc.statut === 'annulé' || bc.statut === 'annulee' || bc.statut === 'annulée')
                                    ? 'text-red-600'
                                    : 'text-blue-600'
                            ]">{{ bc.code_bon_commande }}</td>
                            <td :class="[
                                'px-4 py-3 text-sm',
                                (bc.statut === 'annule' || bc.statut === 'annulé' || bc.statut === 'annulee' || bc.statut === 'annulée')
                                    ? 'text-red-600'
                                    : 'text-gray-900'
                            ]">{{ bc.client?.nom || bc.client_detail || 'N/A' }}</td>
                            <td :class="[
                                'px-4 py-3 text-right text-sm font-semibold',
                                (bc.statut === 'annule' || bc.statut === 'annulé' || bc.statut === 'annulee' || bc.statut === 'annulée')
                                    ? 'text-red-600'
                                    : 'text-gray-900'
                            ]">{{ formatMontant(bc.montant_ttc) }} FCFA</td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <span :class="getStatutClass(bc.statut)" class="rounded-full px-3 py-1 text-xs font-semibold">
                                        {{ getStatutLabel(bc.statut) }}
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
                                        v-if="(bc.statut === 'confirme' || bc.statut === 'confirmé') && bc.confirme_par_nom && bc.confirme_par_nom !== '-'"
                                        class="text-xs text-gray-600 mt-1"
                                        title="Confirmé par"
                                    >
                                        {{ bc.confirme_par_nom }}
                                    </span>
                                    <span 
                                        v-if="(bc.statut === 'annule' || bc.statut === 'annulé' || bc.statut === 'annulee' || bc.statut === 'annulée') && bc.annule_par_nom && bc.annule_par_nom !== '-'"
                                        class="text-xs text-red-600 font-semibold mt-1"
                                        title="Annulé par"
                                    >
                                        {{ bc.annule_par_nom }}
                                    </span>
                                </div>
                            </td>
                            <td :class="[
                                'px-4 py-3 text-sm',
                                (bc.statut === 'annule' || bc.statut === 'annulé' || bc.statut === 'annulee' || bc.statut === 'annulée')
                                    ? 'text-red-600'
                                    : 'text-gray-900'
                            ]">
                                {{ bc.cree_par_nom || '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <DocumentActionsMenu document-type="bon-commande" :document-id="bc.id" :label="bc.code_bon_commande || 'bon de commande'" @duplicated="chargerDonnees">
                                    <template #default="{ itemClass, close }">
                                    <!-- Bouton Voir détail - visible en mode Action et Consultation -->
                                    <button
                                        @click="voirDetail(bc); close()"
                                        :class="itemClass"
                                        title="Voir"
                                    >
                                        <span aria-hidden="true">👁️</span><span>Voir le détail</span>
                                    </button>
                                    
                                    <!-- Autres actions -->
                                        <!-- Export PDF -->
                                        <button
                                            @click="exporterPDF(bc)"
                                            :class="itemClass"
                                            title="Exporter en PDF"
                                        >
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
                                            @click="confirmerBC(bc)"
                                            :class="itemClass"
                                            title="Confirmer"
                                        >
                                            <span aria-hidden="true">✓</span><span>Confirmer</span>
                                        </button>

                                        <!-- Annuler (brouillon ou en_attente) -->
                                        <button
                                            :disabled="!['brouillon', 'en_attente'].includes(bc.statut)"
                                            @click="annulerBC(bc)"
                                            :class="itemClass"
                                            title="Annuler"
                                        >
                                            <span aria-hidden="true">✖</span><span>Annuler</span>
                                        </button>
                                    </template>
                                </DocumentActionsMenu>
                            </td>
                        </tr>

                        <tr v-if="bonsCommande.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                Aucun bon de commande trouvé
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Détail -->
        <div v-if="modalDetail" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between border-b pb-3">
                    <h2 class="text-2xl font-bold text-green-700">Détail du Bon de Commande</h2>
                    <button
                        @click="modalDetail = false"
                        class="text-2xl text-gray-500 hover:text-gray-700"
                    >
                        ×
                    </button>
                </div>

                <div v-if="bcSelectionne" class="space-y-4">
                    <SalesDocumentFilledFields :document="bcSelectionne" />
                    <!-- En-tête -->
                    <div class="grid grid-cols-2 gap-4 rounded-lg border border-green-200 bg-green-50 p-4">
                        <div>
                            <p class="text-sm text-gray-600">Code BC</p>
                            <p class="font-mono text-lg font-bold text-gray-900">{{ bcSelectionne.code_bon_commande }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Statut</p>
                            <span :class="getStatutClass(bcSelectionne.statut)" class="inline-block rounded-full px-3 py-1 text-sm font-semibold">
                                {{ getStatutLabel(bcSelectionne.statut) }}
                            </span>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Date</p>
                            <p class="font-semibold">{{ formatDate(bcSelectionne.date_bon_commande) }}</p>
                        </div>
                        <div v-if="bcSelectionne.reference_externe">
                            <p class="text-sm text-gray-600">Document de référence</p>
                            <p class="font-mono font-semibold">{{ bcSelectionne.reference_externe }}</p>
                        </div>
                    </div>

                    <!-- Informations client -->
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h3 class="mb-3 font-semibold text-gray-800">👤 Client</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Nom</p>
                                <p class="font-semibold">{{ bcSelectionne.client?.nom || bcSelectionne.client_detail || 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Acheteur</p>
                                <p class="font-semibold">{{ bcSelectionne.acheteur }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Agence</p>
                                <p class="font-semibold">{{ bcSelectionne.agence?.libelle || 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Mode de paiement</p>
                                <p class="font-semibold">{{ typeof bcSelectionne.mode_paiement === 'object' ? bcSelectionne.mode_paiement?.libelle : bcSelectionne.mode_paiement }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Articles -->
                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <h3 class="mb-3 font-semibold text-gray-800">📦 Articles</h3>
                        <table class="w-full">
                            <thead class="border-b">
                                <tr>
                                    <th class="pb-2 text-left text-sm font-semibold text-gray-700">Article</th>
                                    <th class="pb-2 text-center text-sm font-semibold text-gray-700">Qté</th>
                                    <th class="pb-2 text-right text-sm font-semibold text-gray-700">Prix HT</th>
                                    <th v-if="(bcSelectionne.tva || 0) > 0" class="pb-2 text-center text-sm font-semibold text-gray-700">TVA</th>
                                    <th v-if="(bcSelectionne.precompte || 0) > 0" class="pb-2 text-center text-sm font-semibold text-gray-700">Précompte</th>
                                    <th class="pb-2 text-right text-sm font-semibold text-gray-700">Total TTC</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="ligne in bcSelectionne.lignes" :key="ligne.id" class="border-b last:border-0">
                                    <td class="py-2 text-sm">{{ ligne.nom }}</td>
                                    <td class="py-2 text-center text-sm">
                                        <div>
                                            <strong>{{ formatQuantite(ligne.quantite) }}</strong>
                                            <span class="text-gray-600">
                                                {{ getUniteAffichage(ligne) }}{{ parseFloat(ligne.quantite) > 1 ? 's' : '' }}
                                            </span>
                                        </div>
                                        <span v-if="getTypeUnite(ligne) === 'pack' && getMultiplicateur(ligne) > 1" class="block text-xs text-gray-500 mt-1">
                                            ({{ formatMontant(Math.round(ligne.quantite * getMultiplicateur(ligne))) }} pièces)
                                        </span>
                                    </td>
                                    <td class="py-2 text-right text-sm">{{ formatMontant(ligne.prix_vente_ht) }}</td>
                                    <td v-if="(bcSelectionne.tva || 0) > 0" class="py-2 text-center text-sm">{{ bcSelectionne.tva }}%</td>
                                    <td v-if="(bcSelectionne.precompte || 0) > 0" class="py-2 text-center text-sm">{{ bcSelectionne.precompte }}%</td>
                                    <td class="py-2 text-right text-sm font-semibold">
                                        {{ formatMontant(calculerTTCLigne(ligne, bcSelectionne)) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Totaux -->
                    <div class="rounded-lg border-2 border-green-300 bg-green-50 p-4">
                        <h3 class="mb-3 text-lg font-semibold text-green-800">💰 Totaux</h3>
                        <div class="grid gap-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-700">Total HT :</span>
                                <span class="font-semibold">{{ formatMontant(bcSelectionne.montant_ht) }} FCFA</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">TVA :</span>
                                <span class="font-semibold">{{ formatMontant(bcSelectionne.montant_tva) }} FCFA</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">Précompte :</span>
                                <span class="font-semibold">{{ formatMontant(bcSelectionne.montant_precompte) }} FCFA</span>
                            </div>
                            <div class="flex justify-between border-t-2 border-green-400 pt-2">
                                <span class="text-lg font-bold text-green-800">Total TTC :</span>
                                <span class="text-lg font-bold text-green-800">{{ formatMontant(bcSelectionne.montant_ttc) }} FCFA</span>
                            </div>
                        </div>
                    </div>

                    <div v-if="bcSelectionne.commentaire" class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h3 class="mb-2 font-semibold text-gray-800">💬 Commentaire</h3>
                        <p class="text-sm text-gray-700">{{ bcSelectionne.commentaire }}</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse justify-end gap-2 border-t border-gray-200 pt-4 sm:flex-row">
                    <button
                        @click="modalDetail = false"
                        class="rounded-lg px-4 py-2.5 font-semibold text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400"
                    >
                        Fermer
                    </button>
                    <button
                        v-if="bcSelectionne"
                        @click="exporterPDF(bcSelectionne)"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 font-semibold text-white shadow-sm transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                    >
                        <span aria-hidden="true">🖨️</span>
                        Imprimer le PDF
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de modification -->
        <div v-if="modalModification && bcEnModification" class="fixed inset-0 z-[70] overflow-y-auto bg-slate-100">
            <div class="sticky top-0 z-[80] flex items-center justify-between border-b bg-white/95 px-5 py-3 shadow-sm backdrop-blur">
                <div><p class="font-semibold text-slate-900">Modification complète du Bon de Commande</p><p class="text-xs text-slate-500">{{ bcEnModification.code_bon_commande }}</p></div>
                <button type="button" class="rounded-lg border px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" @click="fermerModification">Fermer</button>
            </div>
            <BonCommande :initial-document="bcEnModification" edit-mode @saved="terminerModificationComplete" />
        </div>

        <div v-if="false" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-4" @click.self="fermerModification">
            <div class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="titre-modification-bc">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 id="titre-modification-bc" class="text-xl font-bold text-gray-900">Modifier le bon de commande</h2>
                        <p class="mt-1 text-sm text-gray-500">{{ bcEnModification?.code_bon_commande }}</p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-800" @click="fermerModification" aria-label="Fermer">✕</button>
                </div>

                <form class="overflow-y-auto p-6" @submit.prevent="enregistrerModification">
                    <div v-if="erreurModification" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ erreurModification }}</div>

                    <section class="grid gap-4 rounded-xl border border-gray-200 bg-gray-50 p-5 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Date du bon *</label>
                            <input v-model="formModification.date_bon_commande" type="date" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Client</label>
                            <select v-model="formModification.client_id" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200">
                                <option value="">Client comptoir</option>
                                <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.nom }}</option>
                            </select>
                        </div>
                        <div v-if="!formModification.client_id">
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Nom du client comptoir</label>
                            <input v-model="formModification.client_detail" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Agence *</label>
                            <select v-model="formModification.agence_id" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200">
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Mode de paiement *</label>
                            <select v-model="formModification.mode_paiement_id" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" @change="synchroniserModePaiement">
                                <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">{{ mode.libelle }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Livraison souhaitée</label>
                            <input v-model="formModification.date_livraison_souhaitee" type="date" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">TVA (%)</label>
                            <input v-model.number="formModification.tva" type="number" min="0" max="100" step="0.01" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Remise (%)</label>
                            <input v-model.number="formModification.remise" type="number" min="0" max="100" step="0.01" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Acheteur</label>
                            <input v-model="formModification.acheteur" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Commercial</label>
                            <select v-model="formModification.commercial_id" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"><option value="">Non renseigné</option><option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">{{ commercial.prenom }} {{ commercial.nom }}</option></select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Vendeur</label>
                            <select v-model="formModification.vendeur_id" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"><option value="">Non renseigné</option><option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">{{ vendeur.prenom }} {{ vendeur.nom }}</option></select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Référence externe</label>
                            <input v-model="formModification.reference_externe" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Escompte (%)</label>
                            <input v-model.number="formModification.escompte" type="number" min="0" max="100" step="0.01" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Précompte (%)</label>
                            <input v-model.number="formModification.precompte" type="number" min="0" max="100" step="0.01" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Acompte</label>
                            <input v-model.number="formModification.acompte" type="number" min="0" step="0.01" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Conditions de paiement</label>
                            <input v-model="formModification.conditions_paiement" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200" />
                        </div>
                    </section>

                    <section class="mt-6 overflow-hidden rounded-xl border border-gray-200">
                        <div class="flex items-center justify-between border-b border-gray-200 bg-white px-5 py-4">
                            <div><h3 class="font-bold text-gray-900">Articles</h3><p class="text-sm text-gray-500">Modifiez les quantités et les prix de la copie.</p></div>
                            <button type="button" class="rounded-lg bg-green-50 px-3 py-2 text-sm font-semibold text-green-700 hover:bg-green-100" @click="ajouterLigneModification">+ Ajouter une ligne</button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-500"><tr><th class="px-4 py-3 text-left">Article</th><th class="px-4 py-3 text-left">Désignation / description</th><th class="px-4 py-3 text-left">Unité</th><th class="px-4 py-3 text-right">Quantité</th><th class="px-4 py-3 text-right">Prix HT</th><th class="px-4 py-3 text-right">Total</th><th class="w-12"></th></tr></thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(ligne, index) in formModification.articles" :key="index">
                                        <td class="px-4 py-3"><select v-model="ligne.article_id" class="w-48 rounded-lg border border-gray-300 px-2 py-2 text-sm" @change="appliquerArticle(ligne)"><option value="">Article libre</option><option v-for="article in articlesDisponibles" :key="article.id" :value="article.id">{{ article.code }} — {{ article.nom }}</option></select></td>
                                        <td class="space-y-2 px-4 py-3"><input v-model="ligne.nom" required class="w-56 rounded-lg border border-gray-300 px-3 py-2 text-sm" /><input v-model="ligne.description" placeholder="Description" class="w-56 rounded-lg border border-gray-300 px-3 py-2 text-sm" /></td>
                                        <td class="space-y-2 px-4 py-3"><input v-model="ligne.unite" placeholder="Unité" class="w-28 rounded-lg border border-gray-300 px-3 py-2 text-sm" /><select v-model="ligne.prix_pour" class="w-28 rounded-lg border border-gray-300 px-2 py-2 text-sm"><option value="piece">Pièce</option><option value="pack">Pack</option></select><input v-if="ligne.prix_pour === 'pack'" v-model.number="ligne.multiplicateur" type="number" min="0.01" step="0.01" placeholder="Multiplicateur" class="w-28 rounded-lg border border-gray-300 px-3 py-2 text-sm" /></td>
                                        <td class="px-4 py-3"><input v-model.number="ligne.quantite" required type="number" min="0.01" step="0.01" class="w-28 rounded-lg border border-gray-300 px-3 py-2 text-right text-sm" /></td>
                                        <td class="px-4 py-3"><input v-model.number="ligne.prix_vente_ht" required type="number" min="0" step="0.01" class="w-36 rounded-lg border border-gray-300 px-3 py-2 text-right text-sm" /></td>
                                        <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">{{ formatMontant((ligne.quantite || 0) * (ligne.prix_vente_ht || 0)) }}</td>
                                        <td class="px-4 py-3"><button type="button" :disabled="formModification.articles.length === 1" class="rounded-lg p-2 text-red-600 hover:bg-red-50 disabled:opacity-30" @click="supprimerLigneModification(index)" title="Supprimer la ligne">✕</button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <div class="mt-6 grid gap-5 md:grid-cols-[1fr_320px]">
                        <div class="space-y-4"><div><label class="mb-1.5 block text-sm font-semibold text-gray-700">Commentaire interne</label><textarea v-model="formModification.commentaire" rows="3" class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-green-500 focus:ring-2 focus:ring-green-200"></textarea></div><div><label class="mb-1.5 block text-sm font-semibold text-gray-700">Commentaire d’impression</label><textarea v-model="formModification.commentaire_impression" rows="3" class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-green-500 focus:ring-2 focus:ring-green-200"></textarea></div></div>
                        <div class="rounded-xl bg-slate-900 p-5 text-white"><p class="text-sm text-slate-300">Nouveau total estimé</p><p class="mt-2 text-2xl font-bold">{{ formatMontant(totalModification) }} FCFA</p></div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 font-semibold text-gray-700 hover:bg-gray-50" @click="fermerModification">Annuler</button>
                        <button type="submit" :disabled="enregistrementModification" class="rounded-lg bg-green-600 px-5 py-2 font-semibold text-white shadow-sm hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-60">{{ enregistrementModification ? 'Enregistrement…' : 'Enregistrer les modifications' }}</button>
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
            <div class="border-b border-gray-200 bg-gradient-to-r from-blue-500 to-indigo-500 p-6 text-white rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold flex items-center gap-2">
                            📝 Commentaire d'impression
                        </h3>
                        <p class="mt-1 text-sm text-blue-100">
                            Ajoutez un commentaire formaté qui sera affiché sur le PDF du bon de commande
                        </p>
                    </div>
                    <button 
                        @click="fermerModalCommentaire" 
                        class="text-white hover:text-blue-200 transition-colors"
                    >
                        <span class="text-3xl">&times;</span>
                    </button>
                </div>
            </div>

            <!-- Corps du modal -->
            <div class="p-6">
                <!-- Barre d'outils de formatage -->
                <div class="mb-3 flex gap-2 rounded-lg border border-gray-300 bg-gray-50 p-2">
                    <button
                        @click="appliquerFormatage('bold')"
                        class="rounded px-3 py-1 text-sm font-bold hover:bg-gray-200"
                        title="Gras"
                    >
                        <strong>G</strong>
                    </button>
                    <button
                        @click="appliquerFormatage('italic')"
                        class="rounded px-3 py-1 text-sm italic hover:bg-gray-200"
                        title="Italique"
                    >
                        <em>I</em>
                    </button>
                    <button
                        @click="appliquerFormatage('underline')"
                        class="rounded px-3 py-1 text-sm underline hover:bg-gray-200"
                        title="Souligné"
                    >
                        <u>S</u>
                    </button>
                    <button
                        @click="insererSautDeLigne"
                        class="rounded px-3 py-1 text-sm hover:bg-gray-200"
                        title="Saut de ligne"
                    >
                        ↵
                    </button>
                </div>

                <!-- Zone de texte -->
                <div class="mb-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Commentaire (HTML supporté)
                    </label>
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
            <div class="border-t border-gray-200 bg-gray-50 p-4 rounded-b-2xl flex gap-3">
                <button
                    @click="fermerModalCommentaire"
                    class="px-4 py-2 bg-gray-200 text-gray-800 hover:bg-gray-300 rounded-lg transition-colors"
                >
                    Annuler
                </button>
                <button
                    @click="imprimerSansCommentaire"
                    class="px-4 py-2 bg-yellow-500 text-white hover:bg-yellow-600 rounded-lg transition-colors"
                >
                    Imprimer sans commentaire
                </button>
                <button
                    @click="confirmerEtImprimerBC"
                    class="flex-1 px-4 py-2 bg-blue-600 text-white hover:bg-blue-700 rounded-lg transition-colors"
                >
                    💾 Enregistrer et imprimer
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de note pour impression de la liste -->
    <div v-if="showNoteListeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
        <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
            <!-- En-tête du modal -->
            <div class="border-b border-gray-200 bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold flex items-center gap-2">
                            📋 Note pour la liste des bons de commande
                        </h3>
                        <p class="mt-1 text-sm text-purple-100">
                            Ajoutez une note qui sera affichée sur le document imprimé ({{ bonsCommande.length }} BC)
                        </p>
                    </div>
                    <button 
                        @click="fermerModalNoteListe" 
                        class="text-white hover:text-purple-200 transition-colors"
                    >
                        <span class="text-3xl">&times;</span>
                    </button>
                </div>
            </div>

            <!-- Corps du modal -->
            <div class="p-6">
                <!-- Zone de texte -->
                <div class="mb-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Note / Titre du document (optionnel)
                    </label>
                    <textarea
                        v-model="noteListeImpression"
                        rows="4"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 shadow-sm focus:border-purple-500 focus:ring focus:ring-purple-200"
                        placeholder="Ex: Liste des bons de commande du mois d'octobre 2025..."
                    ></textarea>
                </div>

                <!-- Résumé du filtre appliqué -->
                <div class="rounded-lg bg-gray-50 border border-gray-200 p-4 mb-4">
                    <h4 class="text-sm font-semibold text-gray-700 mb-2">📊 Filtres appliqués :</h4>
                    <div class="text-xs text-gray-600 space-y-1">
                        <div v-if="filtres.code_bon_commande">
                            <strong>Code BC :</strong> {{ filtres.code_bon_commande }}
                        </div>
                        <div v-if="filtres.client">
                            <strong>Client :</strong> {{ filtres.client }}
                        </div>
                        <div v-if="filtres.statut">
                            <strong>Statut :</strong> {{ filtres.statut }}
                        </div>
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
                <div class="rounded-lg bg-purple-50 border border-purple-200 p-4">
                    <h4 class="text-sm font-semibold text-purple-700 mb-2">📈 Statistiques :</h4>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div><strong>Total BC :</strong> {{ stats.total_bons_commande }}</div>
                        <div><strong>Confirmés :</strong> {{ stats.total_confirme }}</div>
                        <div><strong>Validés :</strong> {{ stats.total_valide }}</div>
                        <div><strong>Montant Total :</strong> {{ formatMontant(stats.montant_total_ttc) }} FCFA</div>
                    </div>
                </div>

                <!-- Message d'information -->
                <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                    <strong>💡 Information :</strong> Cette note sera affichée en haut du document PDF mais ne sera pas enregistrée en base de données.
                </div>
            </div>

            <!-- Pied du modal -->
            <div class="border-t border-gray-200 bg-gray-50 p-4 rounded-b-2xl flex gap-3">
                <button
                    @click="fermerModalNoteListe"
                    class="px-4 py-2 bg-gray-200 text-gray-800 hover:bg-gray-300 rounded-lg transition-colors"
                >
                    Annuler
                </button>
                <button
                    @click="imprimerListeSansNote"
                    class="px-4 py-2 bg-yellow-500 text-white hover:bg-yellow-600 rounded-lg transition-colors"
                >
                    Imprimer sans note
                </button>
                <button
                    @click="imprimerListeAvecNote"
                    class="flex-1 px-4 py-2 bg-purple-600 text-white hover:bg-purple-700 rounded-lg transition-colors"
                >
                    🖨️ Générer le PDF
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { ref, reactive, onMounted, watch, computed } from 'vue';
import axiosInstance from '@/lib/axios';
import { usePermissions } from '../../composables/usePermissions';
import { useModeDetection } from '@/composables/useModeDetection';
import { getDownloadUrl } from '@/utils/url';
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import PrintCommentEditor from '@/components/ui/PrintCommentEditor.vue';
import BonCommande from './BonCommande.vue';

// Props
const props = defineProps({
    title: {
        type: String,
        default: ''
    }
})

// Déclarer les événements émis
const emit = defineEmits(['fermer', 'updated']);

// Détection du mode avec vérification directe en fallback
const titleRef = computed(() => props.title || '')
const { isCreateMode: isCreateModeDetected, isActionMode: isActionModeDetected, isConsultationMode: isConsultationModeDetected } = useModeDetection(titleRef)

// Computed supplémentaires pour une détection plus robuste
const isActionMode = computed(() => {
    const title = titleRef.value
    const detected = isActionModeDetected.value || (typeof title === 'string' && title.includes('Action'))
    // Debug log
    if (title) {
        console.log('[ConsultBonCommande] Mode détection:', {
            title,
            isActionModeDetected: isActionModeDetected.value,
            includesAction: typeof title === 'string' && title.includes('Action'),
            final: detected
        })
    }
    return detected
})

const isCreateMode = computed(() => {
    const title = titleRef.value
    return isCreateModeDetected.value || (typeof title === 'string' && title.includes('Créer'))
})

const isConsultationMode = computed(() => {
    const title = titleRef.value
    return isConsultationModeDetected.value || (typeof title === 'string' && title.includes('Afficher'))
})

// Watch pour déboguer
watch(() => props.title, (newTitle) => {
    console.log('[ConsultBonCommande] Title changed:', newTitle)
}, { immediate: true })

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
const modalModification = ref(false);
const bcEnModification = ref(null);
const enregistrementModification = ref(false);
const erreurModification = ref('');

const formModification = reactive({
    client_id: '', client_detail: '', agence_id: '', commercial_id: '', vendeur_id: '', acheteur: '', reference_externe: '',
    mode_paiement: '', mode_paiement_id: '', date_bon_commande: '', date_livraison_souhaitee: '',
    remise: 0, escompte: 0, tva: 0, precompte: 0, acompte: 0, commentaire: '', commentaire_impression: '', conditions_paiement: '', articles: []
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
    montant_total_ttc: 0
});

const filtres = reactive({
    code_bon_commande: '',
    client: '',
    agence_id: '',
    statut: '',
    reference_externe: '',
    date_debut: '',
    date_fin: ''
});

// Fonctions
const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant || 0);
};

// Formater la quantité avec 2 décimales
const formatQuantite = (quantite) => {
    const qty = parseFloat(quantite) || 0;
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(qty);
};

const calculerTTCLigne = (ligne, bc) => {
    // Calculer le HT de la ligne
    const quantite = parseFloat(ligne.quantite) || 0;
    const prixHT = parseFloat(ligne.prix_vente_ht) || 0;
    const totalHT = parseFloat(ligne.total_ligne_ht) || (quantite * prixHT) || 0;
    
    // Appliquer la TVA et le précompte globaux du BC
    const tauxTVA = parseFloat(bc?.tva || 0);
    const tauxPrecompte = parseFloat(bc?.precompte || 0);
    
    const montantTVA = totalHT * (tauxTVA / 100);
    const montantPrecompte = totalHT * (tauxPrecompte / 100);
    
    const result = totalHT + montantTVA + montantPrecompte;
    
    return isNaN(result) ? 0 : result;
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

// Obtenir le multiplicateur: utiliser multiplicateur si disponible, sinon 24 pour pack, sinon 1
const getMultiplicateur = (ligne) => {
    const typeUnite = getTypeUnite(ligne);
    return parseFloat(ligne.multiplicateur) || (typeUnite === 'pack' ? 24 : 1);
};

// Obtenir l'unité d'affichage
const getUniteAffichage = (ligne) => {
    const typeUnite = getTypeUnite(ligne);
    return typeUnite === 'pack' ? 'pack' : 'pièce';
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
        en_attente: 'bg-yellow-100 text-yellow-800'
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
        en_attente: 'En attente'
    };
    return labels[statut] || statut;
};

const chargerDonnees = async () => {
    // En mode Créer, ne pas charger les données (pas de liste à afficher)
    if (isCreateMode.value) {
        return;
    }
    
    try {
        const [bcsResponse, statsResponse, agencesResponse] = await Promise.all([
            axiosInstance.get('/api/bons-commande', { params: filtres }),
            axiosInstance.get('/api/bons-commande/statistiques', { params: filtres }),
            axiosInstance.get('/api/bons-commande/data')
        ]);

        // Gérer à la fois les réponses paginées et les tableaux simples
        if (bcsResponse.data && Array.isArray(bcsResponse.data)) {
            bonsCommande.value = bcsResponse.data;
        } else if (bcsResponse.data && bcsResponse.data.data && Array.isArray(bcsResponse.data.data)) {
            // Si c'est une réponse paginée
            bonsCommande.value = bcsResponse.data.data;
        } else {
            bonsCommande.value = [];
        }
        console.log('Bons de commande chargés:', bonsCommande.value.length);
        Object.assign(stats, statsResponse.data);
        agences.value = agencesResponse.data.agences || [];
        clients.value = agencesResponse.data.clients || [];
        commerciaux.value = agencesResponse.data.commerciaux || [];
        vendeurs.value = agencesResponse.data.vendeurs || [];
        modesPaiement.value = agencesResponse.data.modes_paiement || [];
        articlesDisponibles.value = agencesResponse.data.articles || [];
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

const rechercher = () => {
    chargerDonnees();
};

const resetFiltres = () => {
    Object.keys(filtres).forEach(key => filtres[key] = '');
    chargerDonnees();
};

const voirDetail = async (bc) => {
    try {
        const response = await axiosInstance.get(`/api/bons-commande/${bc.id}`);
        bcSelectionne.value = response.data;
        modalDetail.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement du détail:', error);
        alert('❌ Erreur lors du chargement du détail');
    }
};

const exporterPDF = async (bc) => {
    if (!bc || !bc.id) {
        console.error('Bon de commande invalide');
        alert('❌ Bon de commande invalide');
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

    commentaireImpression.value =
        commentaireImpression.value.substring(0, start) +
        formattedText +
        commentaireImpression.value.substring(end);
};

const insererSautDeLigne = () => {
    const textarea = document.getElementById('commentaireTextarea');
    if (!textarea) return;

    const start = textarea.selectionStart;
    commentaireImpression.value =
        commentaireImpression.value.substring(0, start) +
        '<br>' +
        commentaireImpression.value.substring(start);
};

const confirmerEtImprimerBC = async () => {
    if (!bcAImprimer.value) return;

    try {
        // Sauvegarder le commentaire
        await axiosInstance.put(`/api/bons-commande/${bcAImprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireImpression.value
        });

        // Ouvrir le PDF
        showCommentaireModal.value = false;
        await ouvrirPDF(bcAImprimer.value.id);
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error);
        alert('Erreur lors de la sauvegarde du commentaire');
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
                'Accept': 'application/pdf, application/json'
            }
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
        console.error('Erreur lors de l\'ouverture du PDF:', error);
        alert(`❌ Erreur lors de l'export PDF: ${error.message || 'Erreur serveur'}\n\nVérifiez les logs du serveur pour plus de détails.`);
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

const confirmerBC = async (bc) => {
    if (!confirm(`Confirmer le bon de commande ${bc.code_bon_commande} ?`)) return;

    try {
        const response = await axiosInstance.put(`/api/bons-commande/${bc.id}/confirmer`);
        
        console.log('Réponse serveur après confirmation:', response.data);

        // Mettre à jour le bon de commande dans la liste avec les données complètes retournées par le serveur
        const index = bonsCommande.value.findIndex(b => b.id === bc.id);
        if (index !== -1 && response.data?.bon_commande) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(bonsCommande.value[index], response.data.bon_commande);
            console.log('Bon de commande mis à jour après confirmation:', {
                id: bonsCommande.value[index].id,
                code_bon_commande: bonsCommande.value[index].code_bon_commande,
                statut: bonsCommande.value[index].statut,
                confirme_par: bonsCommande.value[index].confirme_par,
                confirme_par_nom: bonsCommande.value[index].confirme_par_nom,
                confirmePar_loaded: bonsCommande.value[index].confirmePar ? true : false
            });
        } else if (index !== -1) {
            // Fallback : si le bon de commande n'est pas dans la réponse, mettre à jour au moins le statut
            bonsCommande.value[index].statut = 'confirme';
            // Recharger la liste pour obtenir les données complètes
            chargerDonnees();
        } else {
            // Si le bon de commande n'est pas trouvé dans la liste, recharger
            chargerDonnees();
        }
        
        alert('✅ Bon de commande confirmé avec succès');
    } catch (error) {
        console.error('Erreur lors de la confirmation:', error);
        alert('❌ ' + (error.response?.data?.error || 'Erreur lors de la confirmation'));
    }
};

const annulerBC = async (bc) => {
    const motif = prompt(`Motif d'annulation du bon de commande ${bc.code_bon_commande} :`);
    if (!motif) return;

    try {
        const response = await axiosInstance.post(`/api/bons-commande/${bc.id}/annuler`, { motif });
        
        // Mettre à jour le bon de commande dans la liste avec les données complètes retournées par le serveur
        const index = bonsCommande.value.findIndex(b => b.id === bc.id);
        if (index !== -1 && response.data?.bon_commande) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(bonsCommande.value[index], response.data.bon_commande);
        } else if (index !== -1) {
            // Fallback : si le bon de commande n'est pas dans la réponse, mettre à jour au moins le statut
            bonsCommande.value[index].statut = 'annulee';
            // Recharger la liste pour obtenir les données complètes
            chargerDonnees();
        }
        
        if (window.$toast) {
            window.$toast.success('Bon de commande annulé avec succès');
        } else {
            alert('✅ Bon de commande annulé avec succès');
        }
    } catch (error) {
        console.error('Erreur lors de l\'annulation:', error);
        const errorMessage = error.response?.data?.error || 'Erreur lors de l\'annulation';
        if (window.$toast) {
            window.$toast.error(errorMessage);
        } else {
            alert('❌ ' + errorMessage);
        }
    }
};

// Fonction validerBC supprimée - La validation des bons de commande se fait maintenant uniquement via les bordereaux de livraison
// pour éviter la double déduction de stock (le stock est déjà déduit lors de la création du bordereau de livraison)

const normaliserDateFormulaire = (date) => date ? String(date).slice(0, 10) : '';

const modifierBC = async (bc) => {
    erreurModification.value = '';
    try {
        const { data } = await axiosInstance.get(`/api/bons-commande/${bc.id}`);
        bcEnModification.value = data;
        Object.assign(formModification, {
            client_id: data.client_id || '', client_detail: data.client_detail || '', agence_id: data.agence_id || '',
            commercial_id: data.commercial_id || '', vendeur_id: data.vendeur_id || '', acheteur: data.acheteur || '', reference_externe: data.reference_externe || '',
            mode_paiement: typeof data.mode_paiement === 'string' ? data.mode_paiement : (data.mode_paiement?.libelle || ''),
            mode_paiement_id: data.mode_paiement_id || '', date_bon_commande: normaliserDateFormulaire(data.date_bon_commande),
            date_livraison_souhaitee: normaliserDateFormulaire(data.date_livraison_souhaitee), remise: Number(data.remise) || 0,
            escompte: Number(data.escompte) || 0, tva: Number(data.tva) || 0, precompte: Number(data.precompte) || 0,
            acompte: Number(data.acompte) || 0, commentaire: data.commentaire || '', commentaire_impression: data.commentaire_impression || '', conditions_paiement: data.conditions_paiement || '',
            articles: (data.lignes || []).map(ligne => ({
                article_id: ligne.article_id || '', nom: ligne.nom || ligne.article?.nom || '', description: ligne.description || '',
                quantite: Number(ligne.quantite) || 1, unite: ligne.unite || '', prix_pour: ligne.prix_pour || ligne.type_unite || 'piece',
                multiplicateur: Number(ligne.multiplicateur) || 1, prix_vente_ht: Number(ligne.prix_vente_ht) || 0
            }))
        });
        if (!formModification.mode_paiement_id && formModification.mode_paiement) {
            const modeExistant = modesPaiement.value.find(mode => mode.libelle === formModification.mode_paiement);
            formModification.mode_paiement_id = modeExistant?.id || '';
        }
        if (!formModification.articles.length) ajouterLigneModification();
        modalModification.value = true;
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

const ajouterLigneModification = () => formModification.articles.push({ article_id: '', nom: '', description: '', quantite: 1, unite: '', prix_pour: 'piece', multiplicateur: 1, prix_vente_ht: 0 });
const supprimerLigneModification = (index) => { if (formModification.articles.length > 1) formModification.articles.splice(index, 1); };

const appliquerArticle = (ligne) => {
    const article = articlesDisponibles.value.find(item => Number(item.id) === Number(ligne.article_id));
    if (!article) return;
    ligne.nom = article.nom;
    ligne.unite = article.unite || '';
    ligne.prix_vente_ht = Number(article.prix_vente_ht) || 0;
};

const synchroniserModePaiement = () => {
    const mode = modesPaiement.value.find(item => Number(item.id) === Number(formModification.mode_paiement_id));
    formModification.mode_paiement = mode?.libelle || formModification.mode_paiement;
};

const enregistrerModification = async () => {
    if (!bcEnModification.value) return;
    erreurModification.value = '';
    enregistrementModification.value = true;
    try {
        synchroniserModePaiement();
        const { data } = await axiosInstance.put(`/api/bons-commande/${bcEnModification.value.id}`, formModification);
        modalModification.value = false;
        bcEnModification.value = null;
        await chargerDonnees();
        window.$toast?.success(data.message || 'Bon de commande modifié avec succès.');
    } catch (error) {
        const errors = error.response?.data?.errors;
        erreurModification.value = errors ? Object.values(errors).flat().join(' ') : (error.response?.data?.error || 'La modification a échoué.');
    } finally {
        enregistrementModification.value = false;
    }
};

onMounted(async () => {
    // Charger les permissions de l'utilisateur
    await loadUserPermissions();
    // Puis charger les données
    chargerDonnees();
});

// Watcher pour rendre les filtres automatiques - Ignorer en mode Créer
watch(filtres, () => {
    if (!isCreateMode.value) {
        chargerDonnees();
    }
}, { deep: true });
</script>

