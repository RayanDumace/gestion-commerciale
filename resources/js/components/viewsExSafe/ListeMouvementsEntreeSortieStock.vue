ment<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-5">
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-blue-600">{{ mouvementsFiltres.length }}</div>
                <div class="text-sm text-gray-600">Total mouvements</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-green-600">{{ mouvementsEntree.length }}</div>
                <div class="text-sm text-gray-600">Entrées</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-red-600">{{ mouvementsSortie.length }}</div>
                <div class="text-sm text-gray-600">Sorties</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-green-600">{{ formatQuantite(totalQuantiteEntree) }}</div>
                <div class="text-xs text-gray-500">({{ Math.floor(totalQuantiteEntree / 24) }} packs)</div>
                <div class="text-sm text-gray-600">Qté totale entrées</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-red-600">{{ formatQuantite(totalQuantiteSortie) }}</div>
                <div class="text-xs text-gray-500">({{ Math.floor(totalQuantiteSortie / 24) }} packs)</div>
                <div class="text-sm text-gray-600">Qté totale sorties</div>
            </div>
        </div>

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-blue-800">📋 Consultation des Mouvements de Stock</h1>
                <p class="mt-1 text-sm text-gray-600">Consultez les informations détaillées des mouvements de stock, leurs statuts et historiques</p>
            </div>
            <div class="flex gap-2">
                <button @click="resetFilters" class="rounded bg-gray-600 px-4 py-2 text-white hover:bg-gray-700">🔄 Réinitialiser</button>

                <!-- Bouton export avec menu déroulant -->
                <div class="relative">
                    <button
                        @click="toggleExportMenu"
                        class="flex items-center gap-2 rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                    >
                        📄 Exporter ▼
                    </button>
                    <div v-if="showExportMenu" class="absolute right-0 z-50 mt-2 w-48 rounded-lg border bg-white shadow-xl" @click.stop>
                        <button
                            @click="exporterMouvements('pdf')"
                            class="block w-full border-b px-4 py-3 text-left text-sm hover:bg-red-50 hover:text-red-700"
                        >
                            📕 Export PDF
                        </button>
                        <button
                            @click="exporterMouvements('csv')"
                            class="block w-full border-b px-4 py-3 text-left text-sm hover:bg-green-50 hover:text-green-700"
                        >
                            📊 Export CSV
                        </button>
                        <button
                            @click="exporterMouvements('txt')"
                            class="block w-full px-4 py-3 text-left text-sm hover:bg-blue-50 hover:text-blue-700"
                        >
                            📝 Export TXT
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres améliorés -->
        <div class="mb-6 rounded-lg bg-white p-4 shadow">
            <h3 class="mb-4 text-lg font-semibold">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Recherche globale</label>
                    <input
                        type="text"
                        v-model="filters.recherche"
                        placeholder="N° bon, article, motif..."
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @input="debounceSearch"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">N° Bon spécifique</label>
                    <input
                        type="text"
                        v-model="filters.numero_bon"
                        placeholder="Ex: SD-FACVTD20250801"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @input="debounceSearch"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date de début</label>
                    <input
                        type="date"
                        v-model="filters.date_debut"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @change="debounceSearch"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date de fin</label>
                    <input
                        type="date"
                        v-model="filters.date_fin"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @change="debounceSearch"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Type de mouvement</label>
                    <select
                        v-model="filters.type"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @change="debounceSearch"
                    >
                        <option value="">Tous les types</option>
                        <option value="entree">Entrée</option>
                        <option value="sortie">Sortie</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Article</label>
                    <select
                        v-model="filters.article_id"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @change="debounceSearch"
                    >
                        <option value="">Tous les articles</option>
                        <option v-for="a in articles" :key="a.id" :value="a.id">{{ a.nom }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Entrepôt</label>
                    <select
                        v-model="filters.entrepot_id"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @change="debounceSearch"
                    >
                        <option value="">Tous les entrepôts</option>
                        <option v-for="e in entrepots" :key="e.id" :value="e.id">{{ e.libelle }} - {{ e.ville || '' }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Quantité minimale</label>
                    <input
                        type="number"
                        v-model.number="filters.qte_min"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @input="debounceSearch"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Quantité maximale</label>
                    <input
                        type="number"
                        v-model.number="filters.qte_max"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @input="debounceSearch"
                    />
                </div>
                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                    <input
                        v-model="clientSearch"
                        @focus="
                            showClientDropdown = true;
                            filterClients();
                        "
                        @input="filterClients"
                        placeholder="Rechercher un client..."
                        class="client-search-input w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        @change="debounceSearch"
                    />
                    <!-- Dropdown suggestions Clients -->
                    <div
                        v-if="showClientDropdown && filteredClients.length > 0"
                        class="client-dropdown absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                    >
                        <div
                            v-for="client in filteredClients"
                            :key="client.id"
                            @click="selectClient(client)"
                            class="cursor-pointer px-3 py-2 hover:bg-blue-100"
                        >
                            <div class="font-semibold text-gray-900">{{ client.nom }}</div>
                            <div class="text-xs text-gray-500">{{ client.code }}</div>
                        </div>
                    </div>
                    <!-- Afficher le client sélectionné -->
                    <div v-if="filters.client_id" class="mt-1 flex items-center justify-between rounded bg-blue-50 px-2 py-1 text-xs">
                        <span class="text-blue-700">{{ getClientName(filters.client_id) }}</span>
                        <button @click="clearClient" class="text-blue-600 hover:text-blue-800">✕</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau dynamique -->
        <div class="overflow-hidden rounded-lg bg-white shadow">
            <div class="border-b bg-gray-50 p-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold">📊 Résultats ({{ mouvementsFiltres.length }} mouvements)</h3>
                    <div class="text-sm text-gray-600">Dernière mise à jour : {{ lastUpdate }}</div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100 text-gray-800">
                        <tr>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('type')">
                                Type
                                <span v-if="sortField === 'type'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('date')">
                                Date
                                <span v-if="sortField === 'date'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('numero')">
                                N° Bon
                                <span v-if="sortField === 'numero'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('article')">
                                Article
                                <span v-if="sortField === 'article'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('quantite')">
                                Quantité
                                <span v-if="sortField === 'quantite'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('montant_ht')">
                                Montant HT
                                <span v-if="sortField === 'montant_ht'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('taux_tva')">
                                Taux TVA
                                <span v-if="sortField === 'taux_tva'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('entrepot')">
                                Entrepôt
                                <span v-if="sortField === 'entrepot'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-gray-200" @click="sortBy('client')">
                                Client
                                <span v-if="sortField === 'client'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="p-3 text-right">Solde</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in mouvementsAvecSolde" :key="m.id" class="border-b transition-colors hover:bg-gray-50">
                            <td class="p-3 font-semibold" :class="m.type === 'entrée' || m.type === 'entree' ? 'text-green-600' : 'text-red-600'">
                                <span class="inline-flex items-center">
                                    {{ m.type === 'entrée' || m.type === 'entree' ? '📥 Entrée' : '📤 Sortie' }}
                                </span>
                            </td>
                            <td class="p-3">{{ formatDate(m.date) }}</td>
                            <td class="rounded bg-gray-100 p-3 px-2 py-1 font-mono text-sm">{{ m.numero }}</td>
                            <td class="p-3">{{ m.article?.nom || '-' }}</td>
                            <td class="p-3 text-right font-semibold whitespace-nowrap">
                                {{ formatQuantite(m.quantite) }} pcs
                                <span class="text-xs text-gray-500">({{ Math.floor(parseFloat(m.quantite) / 24) }})</span>
                            </td>
                            <td class="p-3 text-right">{{ m.type === 'sortie' && !m.prix_unitaire ? '-' : formatMontant(m.montant_ht) }}</td>
                            <td class="p-3 text-center">{{ m.taux_tva ? m.taux_tva + '%' : '-' }}</td>
                            <td class="p-3">{{ m.entrepot?.libelle || '-' }}</td>
                            <td class="p-3">{{ m.client || '-' }}</td>
                            <td class="p-3 text-right font-bold whitespace-nowrap" :class="m.solde >= 0 ? 'text-green-600' : 'text-red-600'">
                                {{ formatQuantite(m.solde) }} pcs <span class="text-xs text-gray-500">({{ Math.floor(m.solde / 24) }})</span>
                            </td>
                            <td class="p-3 text-center">
                                <button @click="showDetails(m)" class="rounded bg-blue-500 px-3 py-1 text-xs text-white hover:bg-blue-600">
                                    👁️ Voir
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucun résultat -->
            <div v-if="mouvementsFiltres.length === 0" class="p-8 text-center text-gray-500">
                <div class="mb-4 text-4xl">🔍</div>
                <div class="mb-2 text-lg font-semibold">Aucun mouvement trouvé</div>
                <div class="text-sm">Essayez de modifier vos critères de recherche</div>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetailsModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b bg-gray-50 p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-bold text-gray-800">📋 Détails du Mouvement de Stock</h3>
                        <div class="flex items-center gap-2">
                            <button @click="telechargerFicheMouvement()" class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                                📥 Télécharger PDF
                            </button>
                            <button @click="closeDetails" class="text-2xl text-gray-500 hover:text-gray-700">×</button>
                        </div>
                    </div>
                </div>

                <div class="p-6" v-if="selectedMouvement">
                    <!-- Informations générales -->
                    <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-3 font-semibold text-gray-800">📊 Informations Générales</h4>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="font-medium">Type:</span>
                                    <span :class="selectedMouvement.type === 'entree' ? 'text-green-600' : 'text-red-600'">
                                        {{ selectedMouvement.type === 'entree' ? '📥 Entrée' : '📤 Sortie' }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">N° Bon:</span>
                                    <span class="rounded bg-gray-200 px-2 py-1 font-mono">{{ selectedMouvement.numero }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Date:</span>
                                    <span>{{ formatDate(selectedMouvement.date) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Article:</span>
                                    <span>{{ selectedMouvement.article?.nom || '-' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Quantité:</span>
                                    <span class="font-semibold"
                                        >{{ formatQuantite(selectedMouvement.quantite) }} pcs
                                        <span class="text-xs text-gray-500"
                                            >({{ Math.floor(parseFloat(selectedMouvement.quantite) / 24) }} packs)</span
                                        ></span
                                    >
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Entrepôt:</span>
                                    <span>{{ selectedMouvement.entrepot?.libelle || '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-3 font-semibold text-gray-800">💰 Informations Financières</h4>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="font-medium">Prix unitaire:</span>
                                    <span>{{ formatMontant(selectedMouvement.prix_unitaire) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Montant HT:</span>
                                    <span class="font-semibold">{{ formatMontant(selectedMouvement.montant_ht) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Taux TVA:</span>
                                    <span>{{ selectedMouvement.taux_tva ? selectedMouvement.taux_tva + '%' : '-' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Montant TTC:</span>
                                    <span class="font-semibold">{{ formatMontant(selectedMouvement.montant_ttc) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Détails spécifiques selon le type -->
                    <div class="mb-6">
                        <div v-if="selectedMouvement.type === 'entree'" class="rounded-lg bg-green-50 p-4">
                            <h4 class="mb-3 font-semibold text-green-800">📥 Détails de l'Entrée</h4>
                            <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                                <div>
                                    <span class="font-medium">Motif:</span>
                                    <span>{{ selectedMouvement.motif || 'Non spécifié' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Fournisseur:</span>
                                    <span>{{ selectedMouvement.fournisseur || '-' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">N° Facture:</span>
                                    <span>{{ selectedMouvement.numero_facture || '-' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Date réception:</span>
                                    <span>{{ formatDate(selectedMouvement.date_reception) }}</span>
                                </div>
                            </div>
                        </div>

                        <div v-else class="rounded-lg bg-red-50 p-4">
                            <h4 class="mb-3 font-semibold text-red-800">📤 Détails de la Sortie</h4>
                            <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                                <div>
                                    <span class="font-medium">Motif:</span>
                                    <span>{{ selectedMouvement.motif || 'Non spécifié' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Client:</span>
                                    <span>{{ selectedMouvement.client || '-' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">N° Facture:</span>
                                    <span>{{ selectedMouvement.numero_facture || '-' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Type de sortie:</span>
                                    <span>{{ selectedMouvement.type_sortie || '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lignes détaillées -->
                    <div v-if="selectedMouvement.lignes && selectedMouvement.lignes.length > 0" class="mb-6">
                        <h4 class="mb-3 font-semibold text-gray-800">📋 Lignes Détaillées</h4>
                        <div class="overflow-hidden rounded-lg border bg-white">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="p-3 text-left">Article</th>
                                        <th class="p-3 text-left">Quantité</th>
                                        <th class="p-3 text-left">Prix unitaire</th>
                                        <th class="p-3 text-left">Montant HT</th>
                                        <th class="p-3 text-left">TVA</th>
                                        <th class="p-3 text-left">Montant TTC</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="ligne in selectedMouvement.lignes" :key="ligne.id" class="border-b">
                                        <td class="p-3">{{ ligne.article?.nom || '-' }}</td>
                                        <td class="p-3 whitespace-nowrap">
                                            {{ formatQuantite(ligne.quantite) }} pcs
                                            <span class="text-xs text-gray-500">({{ Math.floor(parseFloat(ligne.quantite) / 24) }})</span>
                                        </td>
                                        <td class="p-3">{{ formatMontant(ligne.prix_unitaire) }}</td>
                                        <td class="p-3">{{ formatMontant(ligne.montant_ht) }}</td>
                                        <td class="p-3">{{ ligne.taux_tva ? ligne.taux_tva + '%' : '-' }}</td>
                                        <td class="p-3">{{ formatMontant(ligne.montant_ttc) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informations complémentaires -->
                    <div class="rounded-lg bg-gray-50 p-4">
                        <h4 class="mb-3 font-semibold text-gray-800">📝 Informations Complémentaires</h4>
                        <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                            <div>
                                <span class="font-medium">Observations:</span>
                                <span>{{ selectedMouvement.observations || 'Aucune observation' }}</span>
                            </div>
                            <div>
                                <span class="font-medium">Créé le:</span>
                                <span>{{ formatDate(selectedMouvement.created_at) }}</span>
                            </div>
                            <div>
                                <span class="font-medium">Modifié le:</span>
                                <span>{{ formatDate(selectedMouvement.updated_at) }}</span>
                            </div>
                            <div>
                                <span class="font-medium">ID:</span>
                                <span class="font-mono">{{ selectedMouvement.id }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t bg-gray-50 p-6">
                    <div class="flex justify-end gap-3">
                        <button @click="closeDetails" class="rounded bg-gray-500 px-4 py-2 text-white hover:bg-gray-600">Fermer</button>
                        <button
                            v-if="selectedMouvement"
                            @click="telechargerFicheMouvement"
                            class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                        >
                            🖨️ Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useModeDetection } from '@/composables/useModeDetection';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

// Props pour détecter le mode
const props = defineProps({
    title: {
        type: String,
        default: '',
    },
});

// Liste mouvements est toujours en mode consultation uniquement
// On utilise le composable pour la cohérence mais on force les valeurs
const { isCreateMode: _, isActionMode: __, isConsultationMode: ___ } = useModeDetection(() => props.title);
const isConsultationMode = computed(() => true);
const isActionMode = computed(() => false);
const isCreateMode = computed(() => false);

const mouvements = ref([]);
const articles = ref([]);
const entrepots = ref([]);
const clients = ref([]);
const lastUpdate = ref('');
const sortField = ref('date');
const sortOrder = ref('desc');
const showDetailsModal = ref(false);
const selectedMouvement = ref(null);
const showExportMenu = ref(false);
let searchTimeout = null;

// Variables pour la recherche de clients
const clientSearch = ref('');
const showClientDropdown = ref(false);
const filteredClients = ref([]);

const filters = ref({
    recherche: '',
    numero_bon: '',
    type: '',
    date_debut: '',
    date_fin: '',
    article_id: '',
    entrepot_id: '',
    qte_min: 0,
    qte_max: 0,
    client_id: '',
});

// Computed properties pour les statistiques
const mouvementsEntree = computed(() => {
    return mouvements.value.filter((m) => m.type === 'entrée' || m.type === 'entree');
});

const mouvementsSortie = computed(() => {
    return mouvements.value.filter((m) => m.type === 'sortie');
});

const totalQuantite = computed(() => {
    return mouvements.value.reduce((total, m) => total + (parseFloat(m.quantite) || 0), 0);
});

const totalQuantiteEntree = computed(() => {
    return mouvements.value.filter((m) => m.type === 'entrée' || m.type === 'entree').reduce((total, m) => total + (parseFloat(m.quantite) || 0), 0);
});

const totalQuantiteSortie = computed(() => {
    return mouvements.value.filter((m) => m.type === 'sortie').reduce((total, m) => total + (parseFloat(m.quantite) || 0), 0);
});

// Fonction pour afficher les détails
function showDetails(mouvement) {
    selectedMouvement.value = mouvement;
    showDetailsModal.value = true;
}

// Fonction pour fermer le modal
function closeDetails() {
    showDetailsModal.value = false;
    selectedMouvement.value = null;
}

const imprimerDetails = () => {
    if (!selectedMouvement.value || !selectedMouvement.value.id) {
        if (window.$toast) {
            window.$toast.error('Aucun mouvement sélectionné');
        }
        return;
    }

    // Pour les mouvements, on peut utiliser la fiche PDF si elle existe
    // Sinon, on peut créer une route dédiée
    const mouvement = selectedMouvement.value;
    if (mouvement.type === 'entrée' || mouvement.type === 'entree') {
        const url = getDownloadUrl(`/entrees-stock/${mouvement.entree_id || mouvement.id}/pdf`);
        window.open(url, '_blank');
    } else {
        const url = getDownloadUrl(`/sorties-stock/${mouvement.sortie_id || mouvement.id}/pdf`);
        window.open(url, '_blank');
    }
};

// Fonction de recherche avec debounce
function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchMouvements();
    }, 300);
}

// Fonction de tri
function sortBy(field) {
    if (sortField.value === field) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortOrder.value = 'asc';
    }
}

// Computed property pour le filtrage et tri
const mouvementsFiltres = computed(() => {
    let filtered = mouvements.value;

    // Filtrage par recherche globale
    if (filters.value.recherche) {
        const search = filters.value.recherche.toLowerCase();
        filtered = filtered.filter(
            (m) =>
                (m.numero && m.numero.toLowerCase().includes(search)) ||
                (m.article?.nom && m.article.nom.toLowerCase().includes(search)) ||
                (m.motif && m.motif.toLowerCase().includes(search)),
        );
    }

    // Filtrage par numéro de bon spécifique
    if (filters.value.numero_bon) {
        const numero = filters.value.numero_bon.toLowerCase();
        filtered = filtered.filter((m) => m.numero && m.numero.toLowerCase().includes(numero));
    }

    // Filtrage par type
    if (filters.value.type) {
        filtered = filtered.filter((m) => m.type === filters.value.type);
    }

    // Filtrage par article
    if (filters.value.article_id) {
        filtered = filtered.filter((m) => m.article_id == filters.value.article_id);
    }

    // Filtrage par entrepôt
    if (filters.value.entrepot_id) {
        filtered = filtered.filter((m) => {
            const entrepotId = m.entrepot_id || m.entrepot?.id;
            return entrepotId == filters.value.entrepot_id;
        });
    }

    // Filtrage par client
    if (filters.value.client_id) {
        const selectedClient = clients.value.find((c) => c.id === Number(filters.value.client_id));
        if (selectedClient) {
            filtered = filtered.filter((m) => {
                // Pour les sorties, le champ client est un string (nom du client)
                if (m.type === 'sortie') {
                    return m.client === selectedClient.nom;
                }
                // Pour les entrées, il n'y a généralement pas de client
                return false;
            });
        }
    }

    // Filtrage par quantité
    if (filters.value.qte_min > 0) {
        filtered = filtered.filter((m) => m.quantite >= filters.value.qte_min);
    }
    if (filters.value.qte_max > 0) {
        filtered = filtered.filter((m) => m.quantite <= filters.value.qte_max);
    }

    // Tri
    filtered.sort((a, b) => {
        let aValue, bValue;

        switch (sortField.value) {
            case 'type':
                aValue = a.type;
                bValue = b.type;
                break;
            case 'date':
                aValue = new Date(a.date);
                bValue = new Date(b.date);
                break;
            case 'numero':
                aValue = a.numero || '';
                bValue = b.numero || '';
                break;
            case 'article':
                aValue = a.article?.nom || '';
                bValue = b.article?.nom || '';
                break;
            case 'quantite':
                aValue = a.quantite || 0;
                bValue = b.quantite || 0;
                break;
            case 'montant_ht':
                aValue = a.montant_ht || 0;
                bValue = b.montant_ht || 0;
                break;
            case 'taux_tva':
                aValue = a.taux_tva || 0;
                bValue = b.taux_tva || 0;
                break;
            case 'entrepot':
                aValue = a.entrepot?.libelle || '';
                bValue = b.entrepot?.libelle || '';
                break;
            case 'client':
                aValue = a.client || '';
                bValue = b.client || '';
                break;
            default:
                aValue = new Date(a.date);
                bValue = new Date(b.date);
        }

        if (aValue < bValue) return sortOrder.value === 'asc' ? -1 : 1;
        if (aValue > bValue) return sortOrder.value === 'asc' ? 1 : -1;
        return 0;
    });

    return filtered;
});

// Computed property pour calculer les soldes cumulés par entrepôt et article
const mouvementsAvecSolde = computed(() => {
    // Créer un Map pour stocker les soldes par clé (entrepot_id + article_id)
    const soldesParEntrepotEtArticle = new Map();

    // Trier TOUS les mouvements filtrés par date pour calculer le solde chronologiquement
    // Cela garantit que le solde est calculé correctement même si l'utilisateur change le tri
    const mouvementsTriesParDate = [...mouvementsFiltres.value].sort((a, b) => {
        const dateA = new Date(a.date);
        const dateB = new Date(b.date);
        if (dateA.getTime() !== dateB.getTime()) {
            return dateA.getTime() - dateB.getTime();
        }
        // Si même date, trier par ID pour avoir un ordre stable
        return (a.id || '').localeCompare(b.id || '');
    });

    // Créer un Map pour stocker les soldes calculés par ID de mouvement
    const soldesParMouvement = new Map();

    // Calculer les soldes sur les mouvements triés par date
    mouvementsTriesParDate.forEach((mouvement) => {
        // Créer une clé unique pour l'entrepôt et l'article
        const entrepotId = mouvement.entrepot_id || mouvement.entrepot?.id || 'unknown';
        const articleId = mouvement.article_id || mouvement.article?.id || 'unknown';
        const cle = `${entrepotId}_${articleId}`;

        // Récupérer le solde actuel pour cette combinaison entrepôt/article
        let solde = soldesParEntrepotEtArticle.get(cle) || 0;

        // Convertir la quantité en nombre pour éviter les concaténations de chaînes
        const quantite = parseFloat(mouvement.quantite) || 0;

        // Calculer le solde en fonction du type de mouvement
        if (mouvement.type === 'entrée' || mouvement.type === 'entree') {
            solde += quantite;
        } else if (mouvement.type === 'sortie') {
            solde -= quantite;
        }

        // Mettre à jour le solde dans le Map
        soldesParEntrepotEtArticle.set(cle, solde);

        // Stocker le solde pour ce mouvement spécifique
        soldesParMouvement.set(mouvement.id || `${mouvement.numero}_${mouvement.date}`, solde);
    });

    // Maintenant, appliquer le tri de l'utilisateur et ajouter les soldes
    return mouvementsFiltres.value.map((mouvement) => {
        // Récupérer le solde calculé pour ce mouvement
        const solde = soldesParMouvement.get(mouvement.id || `${mouvement.numero}_${mouvement.date}`) || 0;

        return {
            ...mouvement,
            solde: solde,
        };
    });
});

function formatMontant(montant) {
    if (!montant || montant === 0 || montant === null || montant === undefined) return '0.00';
    return parseFloat(montant).toFixed(2);
}

function formatQuantite(quantite) {
    if (!quantite || quantite === 0 || quantite === null || quantite === undefined) return '0';
    const qte = parseFloat(quantite);
    // Si c'est un nombre entier, l'afficher sans décimales
    if (qte % 1 === 0) {
        return qte.toString();
    }
    // Sinon, afficher avec 2 décimales maximum
    return qte.toFixed(2).replace(/\.?0+$/, '');
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function updateLastUpdate() {
    lastUpdate.value = new Date().toLocaleString('fr-FR');
}

function fetchMouvements() {
    const params = {};
    if (filters.value.type) params.type = filters.value.type;
    if (filters.value.date_debut) params.date_debut = filters.value.date_debut;
    if (filters.value.date_fin) params.date_fin = filters.value.date_fin;
    if (filters.value.article_id) params.article_id = filters.value.article_id;
    if (filters.value.entrepot_id) params.entrepot_id = filters.value.entrepot_id;
    if (filters.value.qte_min) params.qte_min = filters.value.qte_min;
    if (filters.value.qte_max) params.qte_max = filters.value.qte_max;
    if (filters.value.client_id) {
        // Envoyer l'ID du client, le backend le convertira en nom
        params.client_id = filters.value.client_id;
    }

    axiosInstance
        .get('/mouvements-stock', { params })
        .then((res) => {
            mouvements.value = res.data;
            updateLastUpdate();
            console.log('Mouvements reçus:', res.data);
        })
        .catch((error) => {
            console.error('Erreur lors de la récupération des mouvements:', error);
        });
}

function fetchArticles() {
    axiosInstance
        .get('/articles')
        .then((res) => {
            articles.value = res.data;
        })
        .catch((error) => {
            console.error('Erreur lors de la récupération des articles:', error);
        });
}

function fetchEntrepots() {
    axiosInstance
        .get('/agences', { params: { all: true, tous_types: 1 } })
        .then((res) => {
            entrepots.value = res.data;
        })
        .catch((error) => {
            console.error('Erreur lors de la récupération des entrepôts:', error);
        });
}

function fetchClients() {
    axiosInstance
        .get('/clients')
        .then((res) => {
            // Gérer à la fois les réponses paginées et les tableaux simples
            if (res.data && Array.isArray(res.data)) {
                clients.value = res.data;
            } else if (res.data && res.data.data && Array.isArray(res.data.data)) {
                clients.value = res.data.data;
            } else {
                clients.value = [];
            }
        })
        .catch((error) => {
            console.error('Erreur lors de la récupération des clients:', error);
            clients.value = [];
        });
}

// Fonction pour filtrer les clients dans les filtres
function filterClients() {
    const search = clientSearch.value.toLowerCase();
    if (!search) {
        filteredClients.value = clients.value.slice(0, 10); // Limiter à 10 résultats par défaut
    } else {
        filteredClients.value = clients.value
            .filter((client) => {
                const nom = (client.nom || '').toLowerCase();
                const code = (client.code || '').toLowerCase();
                return nom.includes(search) || code.includes(search);
            })
            .slice(0, 10); // Limiter à 10 résultats
    }
}

// Fonction pour sélectionner un client dans les filtres
function selectClient(client) {
    filters.value.client_id = client.id;
    clientSearch.value = '';
    showClientDropdown.value = false;
    debounceSearch();
}

// Fonction pour effacer le client sélectionné dans les filtres
function clearClient() {
    filters.value.client_id = '';
    clientSearch.value = '';
    showClientDropdown.value = false;
    debounceSearch();
}

// Fonction pour obtenir le nom du client
function getClientName(clientId) {
    const client = clients.value.find((c) => c.id === Number(clientId));
    return client ? `${client.nom} - ${client.code}` : 'Client inconnu';
}

function resetFilters() {
    filters.value = {
        recherche: '',
        numero_bon: '',
        type: '',
        date_debut: '',
        date_fin: '',
        article_id: '',
        entrepot_id: '',
        qte_min: 0,
        qte_max: 0,
        client_id: '',
    };
    sortField.value = 'date';
    sortOrder.value = 'desc';
    fetchMouvements();
}

function toggleExportMenu() {
    showExportMenu.value = !showExportMenu.value;
}

// Fonction pour exporter la liste des mouvements avec filtres
function exporterMouvements(format) {
    // Fermer le menu
    showExportMenu.value = false;

    // Construire les paramètres de filtrage
    const params = new URLSearchParams();
    if (filters.value.type) params.append('type', filters.value.type);
    if (filters.value.date_debut) params.append('date_debut', filters.value.date_debut);
    if (filters.value.date_fin) params.append('date_fin', filters.value.date_fin);
    if (filters.value.article_id) params.append('article_id', filters.value.article_id);
    if (filters.value.entrepot_id) params.append('entrepot_id', filters.value.entrepot_id);
    if (filters.value.qte_min !== '' && filters.value.qte_min !== null && filters.value.qte_min !== undefined && filters.value.qte_min > 0) {
        params.append('qte_min', filters.value.qte_min);
    }
    if (filters.value.qte_max !== '' && filters.value.qte_max !== null && filters.value.qte_max !== undefined && filters.value.qte_max > 0) {
        params.append('qte_max', filters.value.qte_max);
    }
    if (filters.value.recherche) params.append('recherche', filters.value.recherche);
    if (filters.value.numero_bon) params.append('numero_bon', filters.value.numero_bon);
    if (filters.value.client_id) params.append('client_id', filters.value.client_id);

    // Ajouter les paramètres de tri
    params.append('sort_by', sortField.value);
    params.append('sort_direction', sortOrder.value);

    const url = getDownloadUrl(`/mouvements-stock/export/${format}?${params.toString()}`);

    // Ouvrir l'URL dans une nouvelle fenêtre pour déclencher le téléchargement
    window.open(url, '_blank');
}

// Fonction pour télécharger la fiche détaillée d'un mouvement
async function telechargerFicheMouvement() {
    if (!selectedMouvement.value) return;

    try {
        const type = selectedMouvement.value.type;
        const numero = selectedMouvement.value.numero;

        // Afficher un indicateur de chargement
        console.log(`🔄 Téléchargement de la fiche mouvement ${numero}...`);

        // Utiliser axiosInstance pour gérer automatiquement le token CSRF et les cookies
        const response = await axiosInstance.get(`/mouvements-stock/fiche-pdf`, {
            params: {
                type: type,
                numero: numero,
            },
            responseType: 'blob', // Important pour les fichiers binaires
        });

        // Vérifier que la réponse est bien un blob PDF
        if (response.data instanceof Blob) {
            // Vérifier le type MIME
            const blobType = response.data.type || '';
            if (blobType && !blobType.includes('pdf') && !blobType.includes('application/octet-stream')) {
                // Si ce n'est pas un PDF, essayer de lire comme texte (erreur JSON)
                const text = await response.data.text();
                try {
                    const errorData = JSON.parse(text);
                    throw new Error(errorData.error || 'Erreur lors de la génération du PDF');
                } catch (e) {
                    throw new Error("Le fichier téléchargé n'est pas un PDF valide");
                }
            }
        }

        // Obtenir le nom du fichier depuis les headers ou générer un nom par défaut
        const contentDisposition = response.headers['content-disposition'] || '';
        let filename = `fiche_mouvement_${numero}.pdf`;

        if (contentDisposition) {
            const filenameMatch = contentDisposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
            if (filenameMatch && filenameMatch[1]) {
                filename = filenameMatch[1].replace(/['"]/g, '');
            }
        }

        // Créer un blob et télécharger
        const blob = new Blob([response.data], { type: 'application/pdf' });
        const downloadUrl = window.URL.createObjectURL(blob);

        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = filename;
        link.style.display = 'none';

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        // Nettoyer l'URL après un délai
        setTimeout(() => {
            window.URL.revokeObjectURL(downloadUrl);
        }, 1000);

        console.log(`✅ Fiche mouvement téléchargée avec succès: ${filename}`);
    } catch (error) {
        console.error('❌ Erreur lors du téléchargement de la fiche mouvement:', error);

        // Gérer les erreurs axios spécifiques
        let errorMessage = 'Erreur lors du téléchargement';
        if (error.response) {
            // Erreur de réponse du serveur
            if (error.response.data instanceof Blob) {
                // Si c'est un blob, essayer de le lire comme texte
                try {
                    const text = await error.response.data.text();
                    const errorData = JSON.parse(text);
                    errorMessage = errorData.error || errorMessage;
                } catch (e) {
                    errorMessage = `Erreur serveur: ${error.response.status} ${error.response.statusText}`;
                }
            } else if (error.response.data && typeof error.response.data === 'object') {
                errorMessage = error.response.data.error || error.response.data.message || errorMessage;
            } else {
                errorMessage = `Erreur serveur: ${error.response.status} ${error.response.statusText}`;
            }
        } else if (error.request) {
            errorMessage = 'Erreur de connexion au serveur';
        } else {
            errorMessage = error.message || errorMessage;
        }

        alert(`Erreur lors du téléchargement: ${errorMessage}`);
    }
}

// Surveillance des changements de filtres pour recherche automatique
watch(
    filters,
    () => {
        debounceSearch();
    },
    { deep: true },
);

// Fonction pour fermer le menu export quand on clique à l'extérieur
function handleClickOutside(event) {
    if (showExportMenu.value && !event.target.closest('.relative')) {
        showExportMenu.value = false;
    }
    // Fermer le dropdown client si on clique ailleurs
    if (showClientDropdown.value && !event.target.closest('.client-search-input') && !event.target.closest('.client-dropdown')) {
        showClientDropdown.value = false;
    }
}

onMounted(() => {
    fetchMouvements();
    fetchArticles();
    fetchEntrepots();
    fetchClients();
    updateLastUpdate();
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}
</style>
