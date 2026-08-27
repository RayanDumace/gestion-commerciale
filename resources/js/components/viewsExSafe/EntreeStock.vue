<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col items-start justify-between sm:flex-row sm:items-center">
            <div>
                <h1
                    class="mb-4 text-3xl font-bold sm:mb-0"
                    :class="
                        isConsultationMode ? 'text-blue-800' : isActionMode ? 'text-orange-800' : isCreateMode ? 'text-green-800' : 'text-green-800'
                    "
                >
                    {{
                        isConsultationMode
                            ? '📋 Consultation des Entrées en Stock'
                            : isActionMode
                              ? '⚙️ Actions sur les Entrées en Stock'
                              : isCreateMode
                                ? '➕ Créer des Entrées en Stock'
                                : "📦 Bons d'Entrée en Stock"
                    }}
                </h1>
                <p v-if="isConsultationMode || isActionMode || isCreateMode" class="mt-1 text-sm text-gray-600">
                    {{
                        isConsultationMode
                            ? 'Consultez les informations détaillées des entrées de stock, leurs statuts et historiques'
                            : isActionMode
                              ? 'Effectuez des actions sur les entrées de stock : modifier, supprimer, valider, etc.'
                              : isCreateMode
                                ? "Créez de nouvelles entrées de stock. Par défaut, seules les entrées créées aujourd'hui sont affichées."
                                : ''
                    }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <!-- Bouton Ajouter - visible seulement en mode Créer ou mode normal (jamais en Action ni Consultation) -->
                <button
                    v-if="!isActionMode && !isConsultationMode"
                    @click="
                        initForm();
                        showAdd = true;
                    "
                    class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700"
                >
                    + Ajouter une entrée
                </button>
                <div class="flex gap-1">
                    <button
                        v-for="format in ['pdf', 'csv', 'txt']"
                        :key="format"
                        @click="exporter(format)"
                        class="rounded-md bg-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-300"
                    >
                        🖨 {{ format.toUpperCase() }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Filtres - Masqués en mode Créer -->
        <div v-if="!isCreateMode" class="mb-2 flex flex-wrap items-end gap-2">
            <input v-model="filtre.recherche" placeholder="Recherche n° bon, motif, article..." class="w-56 rounded border p-2" />
            <select v-model="filtre.statut" class="rounded border p-2">
                <option value="">Tous statuts</option>
                <option value="en_attente">En attente</option>
                <option value="validee">Validée</option>
                <option value="rejetee">Rejetée</option>
            </select>
            <select v-model="filtre.entrepot" class="rounded border p-2">
                <option value="">Toutes les agences</option>
                <option v-for="e in entrepotsFiltres" :key="e.id" :value="e.id">{{ e.libelle }}</option>
            </select>
            <!-- <select v-model="filtre.agence" class="border p-2 rounded">
                <option value="">Toutes agences</option>
                <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
            </select> -->
            <!-- <select v-model="filtre.article" class="border p-2 rounded">
                <option value="">Tous articles</option>
                <option v-for="a in articles" :key="a.id" :value="a.id">{{ a.nom }}</option>
            </select> -->
            <select v-model="filtre.categorie" class="rounded border p-2">
                <option value="">Toutes catégories</option>
                <option v-for="categorie in categoriesUniques" :key="categorie.id" :value="categorie.id">{{ categorie.libelle }}</option>
            </select>
            <select v-model="filtre.motif" class="rounded border p-2">
                <option value="">Tous motifs</option>
                <option value="Achat Fournisseur">Achat Fournisseur</option>
                <option value="Approvisionnement">Approvisionnement</option>
                <option value="Autre">Autre</option>
            </select>
            <input v-model="filtre.dateDebut" type="date" class="w-36 rounded border p-2" placeholder="Date début" />
            <input v-model="filtre.dateFin" type="date" class="w-36 rounded border p-2" placeholder="Date fin" />
            <input v-model.number="filtre.qteMin" type="number" placeholder="Qte min" class="w-20 rounded border p-2" />
            <input v-model.number="filtre.qteMax" type="number" placeholder="Qte max" class="w-20 rounded border p-2" />
            <input v-model.number="filtre.prixMin" type="number" placeholder="PU min" class="w-20 rounded border p-2" />
            <input v-model.number="filtre.prixMax" type="number" placeholder="PU max" class="w-20 rounded border p-2" />
            <input v-model.number="filtre.totalMin" type="number" placeholder="Total min" class="w-24 rounded border p-2" />
            <input v-model.number="filtre.totalMax" type="number" placeholder="Total max" class="w-24 rounded border p-2" />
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
                    class="client-search-input w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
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
                        class="cursor-pointer px-3 py-2 hover:bg-green-100"
                    >
                        <div class="font-semibold text-gray-900">{{ client.nom }}</div>
                        <div class="text-xs text-gray-500">{{ client.code }}</div>
                    </div>
                </div>
                <!-- Afficher le client sélectionné -->
                <div v-if="filtre.client" class="mt-1 flex items-center justify-between rounded bg-green-50 px-2 py-1 text-xs">
                    <span class="text-green-700">{{ getClientName(filtre.client) }}</span>
                    <button @click="clearClient" class="text-green-600 hover:text-green-800">✕</button>
                </div>
            </div>
        </div>

        <!-- Message informatif en mode Créer -->
        <div v-if="isCreateMode" class="mb-4 rounded-lg border-l-4 border-green-500 bg-green-50 p-4">
            <div class="flex items-center">
                <span class="mr-3 text-2xl">ℹ️</span>
                <div>
                    <p class="font-semibold text-green-800">Mode Création</p>
                    <p class="text-sm text-green-700">Seules les entrées créées aujourd'hui sont affichées ci-dessous.</p>
                </div>
            </div>
        </div>

        <!-- Tableau - Affiche seulement les entrées créées aujourd'hui en mode Créer -->
        <div class="overflow-x-auto rounded-xl bg-white shadow">
            <table class="w-full text-sm">
                <thead class="bg-green-100 tracking-wider text-green-800 uppercase">
                    <tr>
                        <th class="cursor-pointer p-3 text-left hover:bg-green-200" @click="sortBy('numero')">
                            N° Bon
                            <span v-if="sortField === 'numero'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                        </th>
                        <!-- <th class="p-3 text-left">Date</th> -->
                        <th class="cursor-pointer p-3 text-left hover:bg-green-200" @click="sortBy('motif')">
                            Motif
                            <span v-if="sortField === 'motif'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                        </th>
                        <th class="cursor-pointer p-3 text-left hover:bg-green-200" @click="sortBy('statut')">
                            Statut
                            <span v-if="sortField === 'statut'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                        </th>
                        <th class="p-3 text-left">Créé par</th>
                        <th class="p-3 text-left">Article</th>
                        <th class="cursor-pointer p-3 text-right hover:bg-green-200" @click="sortBy('quantite')">
                            Quantité
                            <span v-if="sortField === 'quantite'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                        </th>
                        <th class="cursor-pointer p-3 text-right hover:bg-green-200" @click="sortBy('prix')">
                            PU
                            <span v-if="sortField === 'prix'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                        </th>
                        <!-- <th class="p-3 text-right">Total HT</th> -->
                        <th class="p-3 text-left">Client</th>
                        <th class="p-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!entreesFiltres || entreesFiltres.length === 0">
                        <td colspan="9" class="p-8 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <span class="text-4xl">📦</span>
                                <p class="text-lg font-medium">Aucune entrée en stock trouvée</p>
                                <p class="text-sm">Les entrées seront affichées ici une fois créées</p>
                            </div>
                        </td>
                    </tr>
                    <template v-else>
                        <tr v-for="entree in entreesFiltres" :key="entree?.id || Math.random()" class="border-b transition hover:bg-green-50">
                            <td class="p-3 font-medium">{{ entree?.numero || 'N/A' }}</td>
                            <!-- <td class="p-3">{{ entree.date_entree }}</td> -->
                            <td class="p-3">{{ entree?.motif || 'N/A' }}</td>
                            <td class="p-3">
                                <div class="space-y-1">
                                    <span
                                        class="rounded-full px-2 py-1 text-xs font-semibold"
                                        :class="{
                                            'bg-yellow-100 text-yellow-800': entree?.statut === 'en_attente',
                                            'bg-green-100 text-green-800': entree?.statut === 'validee',
                                            'bg-red-100 text-red-800': entree?.statut === 'rejetee',
                                        }"
                                    >
                                        {{ getStatutLabel(entree?.statut) }}
                                    </span>
                                    <!-- Afficher qui a validé ou rejeté sous le statut -->
                                    <div v-if="entree?.statut === 'validee'" class="text-xs text-green-600">
                                        Validé par {{ entree?.valideur?.name || 'N/A' }}
                                    </div>
                                    <div v-else-if="entree?.statut === 'rejetee'" class="text-xs text-red-600">
                                        Rejeté par {{ entree?.valideur?.name || 'N/A' }}
                                    </div>
                                </div>
                            </td>
                            <td class="p-3">
                                <span class="text-xs text-gray-700">{{ entree?.createur_utilisateur?.name || 'N/A' }}</span>
                            </td>
                            <td class="p-3">
                                <div class="space-y-1 text-xs">
                                    <!-- Afficher chaque ligne : article + entrepôt sur la même ligne -->
                                    <template v-if="entree?.lignes && Array.isArray(entree.lignes) && entree.lignes.length > 0">
                                        <div
                                            v-for="(ligne, index) in entree.lignes"
                                            :key="ligne?.id || index"
                                            :class="{ 'border-t border-gray-200 pt-1': index > 0 }"
                                            class="flex items-center gap-1"
                                        >
                                            <span class="text-gray-500">•</span>
                                            <span class="font-medium text-gray-900">{{ ligne?.article?.nom || 'N/A' }}</span>
                                            <span class="text-[10px] text-gray-500">
                                                <template v-if="entree?.motif === 'Approvisionnement' || entree?.motif === 'Transfert Interne'">
                                                    ({{ getAgenceNameById(entree?.agence_origine) || 'N/A' }} →
                                                    {{ getAgenceNameById(entree?.agence_destination) || 'N/A' }})
                                                </template>
                                                <template v-else> ({{ ligne?.entrepot?.libelle || 'N/A' }}) </template>
                                            </span>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <span class="text-gray-400">Aucune ligne</span>
                                    </template>
                                </div>
                            </td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="space-y-1 text-xs">
                                    <!-- Afficher la quantité de chaque ligne -->
                                    <template v-if="entree?.lignes && Array.isArray(entree.lignes) && entree.lignes.length > 0">
                                        <div
                                            v-for="(ligne, index) in entree.lignes"
                                            :key="ligne?.id || index"
                                            :class="{ 'border-t border-gray-200 pt-1': index > 0 }"
                                            class="font-medium text-gray-900"
                                        >
                                            {{ ligne?.quantite || 0 }} pcs
                                            <span class="text-gray-500">({{ Math.floor((ligne?.quantite || 0) / 24) }})</span>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <span class="text-gray-400">-</span>
                                    </template>
                                </div>
                            </td>
                            <td class="p-3 text-right">{{ Number(entree?.lignes?.[0]?.prix_achat || 0).toFixed(2) }} FCFA</td>
                            <!-- <td class="p-3 text-right font-semibold">
                            {{ entree.lignes?.[0]?.montant_total_ht?.toFixed(2) || '0.00' }} FCFA
                        </td> -->
                            <td class="p-3">{{ entree?.client || '-' }}</td>
                            <td class="space-x-2 p-3 text-center">
                                <!-- Actions selon le statut -->
                                <!-- En mode Créer ou Consultation : seulement voir détails -->
                                <template v-if="isCreateMode || isConsultationMode">
                                    <button
                                        @click="voirDetails(entree)"
                                        class="text-purple-600 transition hover:text-purple-800"
                                        title="Voir détails"
                                    >
                                        👁️
                                    </button>
                                </template>
                                <!-- En mode Action : toutes les actions selon le statut -->
                                <template v-else-if="entree?.statut === 'en_attente'">
                                    <button @click="validerEntree(entree)" class="text-green-600 transition hover:text-green-800" title="Valider">
                                        ✅
                                    </button>
                                    <button @click="rejeterEntree(entree)" class="text-red-600 transition hover:text-red-800" title="Rejeter">
                                        ❌
                                    </button>
                                    <button @click="editEntree(entree)" class="text-blue-600 transition hover:text-blue-800" title="Modifier">
                                        ✏️
                                    </button>
                                    <button @click="confirmDelete(entree?.id)" class="text-red-600 transition hover:text-red-800" title="Supprimer">
                                        🗑️
                                    </button>
                                    <button
                                        @click="voirDetails(entree)"
                                        class="text-purple-600 transition hover:text-purple-800"
                                        title="Voir détails"
                                    >
                                        👁️
                                    </button>
                                </template>
                                <template v-else-if="entree?.statut === 'validee'">
                                    <button
                                        @click="voirDetails(entree)"
                                        class="text-purple-600 transition hover:text-purple-800"
                                        title="Voir détails"
                                    >
                                        👁️
                                    </button>
                                </template>
                                <template v-else-if="entree?.statut === 'rejetee'">
                                    <button
                                        @click="voirDetails(entree)"
                                        class="text-purple-600 transition hover:text-purple-800"
                                        title="Voir détails"
                                    >
                                        👁️
                                    </button>
                                    <button
                                        @click="showMotifRejet(entree)"
                                        class="text-orange-600 transition hover:text-orange-800"
                                        title="Voir motif de rejet"
                                    >
                                        📝
                                    </button>
                                </template>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Modal Formulaire -->
        <div v-if="showAdd || editedEntree" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="flex max-h-[95vh] w-full max-w-4xl flex-col rounded-lg bg-white shadow-xl">
                <!-- Header -->
                <div class="flex items-center justify-between rounded-t-lg border-b bg-gray-50 p-4">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold">
                            {{ isConsultationMode && editedEntree ? "📋 Détails de l'entrée" : editedEntree ? '✏️ Modifier' : '➕ Ajouter' }} une
                            entrée en stock
                        </h3>
                        <p v-if="!isConsultationMode" class="mt-1 text-xs text-red-600">* Champs obligatoires</p>
                    </div>
                    <button @click="closeForm" class="p-2 text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">×</span>
                    </button>
                </div>

                <!-- Info badge -->
                <div class="border-b bg-yellow-50 p-3">
                    <p class="text-xs text-yellow-800">
                        ℹ️ Cette entrée sera créée avec le statut "En attente" et devra être validée pour mettre à jour le stock.
                    </p>
                </div>

                <!-- Aide contextuelle selon le motif -->
                <div v-if="form.motif" class="border-b bg-blue-50 p-3">
                    <div class="flex items-start">
                        <span class="mr-2 font-bold text-blue-600">💡</span>
                        <div class="text-xs text-blue-800">
                            <div v-if="form.motif === 'Approvisionnement'" class="mb-1 font-medium">Aide - Approvisionnement :</div>
                            <div v-else-if="form.motif === 'Transfert Interne'" class="mb-1 font-medium">Aide - Transfert Interne :</div>
                            <div v-else-if="form.motif === 'Retour Client'" class="mb-1 font-medium">Aide - Retour Client :</div>
                            <div v-else-if="form.motif === 'Autre'" class="mb-1 font-medium">Aide - Autre :</div>

                            <ul class="list-inside list-disc space-y-1">
                                <li v-if="form.motif === 'Achat Fournisseur'">
                                    Enregistrement d'un achat de marchandises auprès d'un fournisseur. Destination : Dépôt Principal uniquement.
                                </li>
                                <li v-if="form.motif === 'Approvisionnement'">
                                    Transfert de stock entre dépôts/entrepôts et agences. Génère automatiquement 2 mouvements (sortie + entrée).
                                </li>
                                <li v-if="form.motif === 'Transfert Interne'">
                                    Transfert de stock entre agences. Génère automatiquement 2 mouvements (sortie + entrée).
                                </li>
                                <li v-if="form.motif === 'Retour Client'">
                                    Enregistrement d'un retour de marchandises avec informations sur la facture. Destination : Dépôt Principal.
                                </li>
                                <li v-if="form.motif === 'Autre'">
                                    Utilisez cette option pour tout autre type d'entrée en stock non couvert par les motifs précédents
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Content - Scrollable -->
                <div class="flex-1 overflow-y-auto p-6">
                    <form id="entreeForm" @submit.prevent="isConsultationMode ? null : saveEntree()" class="space-y-6">
                        <!-- Section 1: Informations générales -->
                        <div class="rounded-lg border-2 border-blue-200 bg-blue-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📋</span>
                                <h4 class="text-lg font-bold text-blue-900">Informations générales</h4>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <!-- N° Bon -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        N° Bon <span class="text-red-600">*</span>
                                        <span class="text-xs font-normal text-blue-600">(généré automatiquement)</span>
                                    </label>
                                    <input
                                        v-model="form.numero"
                                        class="w-full cursor-not-allowed rounded-lg border-2 border-gray-300 bg-gray-50 p-2.5 font-mono text-sm text-gray-600 shadow-sm"
                                        readonly
                                    />
                                    <p class="mt-1.5 text-xs text-gray-600">💡 Saisissez le code complet (ex: HTPR0001, FSTO0001)</p>
                                </div>

                                <!-- Date -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800"> Date <span class="text-red-600">*</span> </label>
                                    <input
                                        v-model="form.date"
                                        type="date"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
                                        required
                                    />
                                </div>

                                <!-- Motif -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800"> Motif <span class="text-red-600">*</span> </label>
                                    <select
                                        v-model="form.motif"
                                        @change="onMotifChange"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
                                        required
                                    >
                                        <option disabled value="">Sélectionner un motif</option>
                                        <option value="Achat Fournisseur">Achat Fournisseur</option>
                                        <option value="Approvisionnement">Approvisionnement</option>
                                        <option value="Transfert Interne">Transfert Interne</option>
                                        <option value="Retour Client">Retour Client</option>
                                        <option value="Autre">Autre</option>
                                    </select>
                                </div>

                                <!-- Type de document (auto-généré) -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        Type de document
                                        <span class="text-xs font-normal text-blue-600">(auto-généré)</span>
                                    </label>
                                    <input
                                        v-model="form.type_document"
                                        disabled
                                        class="w-full cursor-not-allowed rounded-lg border-2 border-gray-300 bg-gray-100 p-2.5 text-sm shadow-sm"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Origine et destination -->
                        <div v-if="form.motif" class="rounded-lg border-2 border-green-200 bg-green-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">🏢</span>
                                <h4 class="text-lg font-bold text-green-900">Origine et destination</h4>
                            </div>

                            <div class="space-y-4">
                                <div class="grid grid-cols-1 gap-4" :class="form.motif === 'Achat Fournisseur' ? 'sm:grid-cols-1' : 'sm:grid-cols-2'">
                                    <!-- Origine (masqué pour Achat Fournisseur et Retour Client) -->
                                    <div v-if="form.motif !== 'Achat Fournisseur' && form.motif !== 'Retour Client'" class="agence-origine-container">
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            {{ getOrigineLabel() }} <span class="text-red-600">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                v-model="agenceOrigineSearch"
                                                @input="filterAgencesOrigine"
                                                @focus="
                                                    showAgenceOrigineDropdown = true;
                                                    filterAgencesOrigine();
                                                "
                                                @blur="handleBlurAgenceOrigine"
                                                :placeholder="getOrigineOptionLabel()"
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 pr-8 text-sm shadow-sm transition focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                                required
                                            />
                                            <div class="absolute inset-y-0 right-0 flex items-center pr-2">
                                                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                                    ></path>
                                                </svg>
                                            </div>

                                            <!-- Dropdown des suggestions -->
                                            <div
                                                v-if="showAgenceOrigineDropdown && filteredAgencesOrigine.length > 0"
                                                class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                                            >
                                                <div
                                                    v-for="agence in filteredAgencesOrigine"
                                                    :key="agence.id"
                                                    @mousedown="selectAgenceOrigine(agence)"
                                                    class="cursor-pointer border-b border-gray-100 px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                                >
                                                    <div class="font-medium text-gray-900">{{ agence.libelle }}</div>
                                                    <div class="text-sm text-gray-500">
                                                        {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Bouton de suppression -->
                                            <div v-if="selectedAgenceOrigine" class="absolute inset-y-0 right-8 flex items-center">
                                                <button
                                                    @click="clearAgenceOrigine"
                                                    type="button"
                                                    class="rounded-full p-1 text-red-500 transition-colors hover:bg-red-50 hover:text-red-700"
                                                >
                                                    ✕
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Destination -->
                                    <div class="agence-destination-container">
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            {{ getDestinationLabel() }} <span class="text-red-600">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                v-model="agenceDestinationSearch"
                                                @input="filterAgencesDestination"
                                                @focus="
                                                    showAgenceDestinationDropdown = true;
                                                    filterAgencesDestination();
                                                "
                                                @blur="handleBlurAgenceDestination"
                                                :placeholder="getDestinationOptionLabel()"
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 pr-8 text-sm shadow-sm transition focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                                required
                                            />
                                            <div class="absolute inset-y-0 right-0 flex items-center pr-2">
                                                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                                    ></path>
                                                </svg>
                                            </div>

                                            <!-- Dropdown des suggestions -->
                                            <div
                                                v-if="showAgenceDestinationDropdown && filteredAgencesDestination.length > 0"
                                                class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                                            >
                                                <div
                                                    v-for="agence in filteredAgencesDestination"
                                                    :key="agence.id"
                                                    @mousedown="selectAgenceDestination(agence)"
                                                    class="cursor-pointer border-b border-gray-100 px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                                >
                                                    <div class="font-medium text-gray-900">{{ agence.libelle }}</div>
                                                    <div class="text-sm text-gray-500">
                                                        {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Bouton de suppression -->
                                            <div v-if="selectedAgenceDestination" class="absolute inset-y-0 right-8 flex items-center">
                                                <button
                                                    @click="clearAgenceDestination"
                                                    type="button"
                                                    class="rounded-full p-1 text-red-500 transition-colors hover:bg-red-50 hover:text-red-700"
                                                >
                                                    ✕
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Responsable pour Approvisionnement -->
                            <div v-if="form.motif === 'Approvisionnement'">
                                <label class="mb-2 block text-sm font-semibold text-gray-800">
                                    Responsable <span class="text-red-600">*</span>
                                </label>
                                <input
                                    v-model="form.responsable_approvisionnement"
                                    placeholder="Nom du responsable"
                                    class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                    required
                                />
                            </div>

                            <!-- Type de destination et agence -->
                            <div
                                v-if="form.motif && form.motif !== 'Approvisionnement' && form.motif !== 'Transfert Interne'"
                                class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                            >
                                <!-- Type de destination -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        Type de destination <span class="text-red-600">*</span>
                                    </label>
                                    <select
                                        v-model="form.typeDestination"
                                        @change="onTypeDestinationChange"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                        required
                                    >
                                        <option disabled value="">Choisir le type</option>
                                        <option value="entrepot">Entrepôt unique</option>
                                        <option value="agences">{{ getRepartitionOptionText() }}</option>
                                    </select>
                                </div>

                                <!-- Agence unique (visible si typeDestination = entrepot) -->
                                <div v-if="form.typeDestination === 'entrepot'">
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        {{ getAgenceLabel() }} <span class="text-red-600">*</span>
                                    </label>
                                    <select
                                        v-model="form.entrepot_id"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                        required
                                    >
                                        <option disabled value="">Choisir {{ getAgenceLabel().toLowerCase() }}</option>
                                        <option v-for="e in getAgencesFiltrees()" :key="e.id" :value="e.id">{{ e.libelle }}</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Répartition par agences (visible si typeDestination = agences) -->
                            <div v-if="form.typeDestination === 'agences'">
                                <label class="mb-2 block text-sm font-semibold text-gray-800">
                                    Répartition par {{ getRepartitionLabel() }} <span class="text-red-600">*</span>
                                    <span
                                        class="text-xs font-normal"
                                        :class="{
                                            'text-green-600': totalRepartition === form.quantite,
                                            'text-orange-600': totalRepartition < form.quantite,
                                            'text-red-600': totalRepartition > form.quantite,
                                        }"
                                    >
                                        (Total: {{ totalRepartition }}/{{ form.quantite }})
                                        <span v-if="totalRepartition > form.quantite" class="font-bold"> ❌ Dépassement ! </span>
                                        <span v-else-if="totalRepartition === form.quantite" class="font-bold"> ✅ OK </span>
                                        <span v-else class="font-bold"> ⚠️ Incomplet </span>
                                    </span>
                                </label>
                                <div class="rounded-lg border border-blue-200 bg-white p-3">
                                    <div class="space-y-3">
                                        <div
                                            v-for="(repartition, index) in form.repartitionAgences"
                                            :key="index"
                                            class="flex items-center gap-3 rounded-lg border bg-white p-3"
                                        >
                                            <div class="flex-1">
                                                <select
                                                    v-model="repartition.agence_id"
                                                    class="w-full rounded-md border border-gray-300 p-2"
                                                    @change="calculerTotalRepartition"
                                                >
                                                    <option value="">{{ getRepartitionOptionLabel() }}</option>
                                                    <option v-for="agence in getRepartitionOptions()" :key="agence.id" :value="agence.id">
                                                        {{ agence.libelle }}
                                                    </option>
                                                </select>
                                            </div>
                                            <div class="w-32">
                                                <input
                                                    v-model.number="repartition.quantite"
                                                    type="number"
                                                    min="0"
                                                    :max="getMaxQuantitePourRepartition(index)"
                                                    placeholder="Quantité"
                                                    :class="[
                                                        'w-full rounded-md border p-2',
                                                        repartition.quantite > getMaxQuantitePourRepartition(index)
                                                            ? 'border-red-500 bg-red-50'
                                                            : 'border-gray-300',
                                                    ]"
                                                    @input="calculerTotalRepartition"
                                                />
                                                <div
                                                    v-if="repartition.quantite > getMaxQuantitePourRepartition(index)"
                                                    class="mt-1 text-xs text-red-600"
                                                >
                                                    Max: {{ getMaxQuantitePourRepartition(index) }}
                                                </div>
                                            </div>
                                            <button
                                                @click="supprimerRepartition(index)"
                                                class="p-2 text-red-600 transition hover:text-red-800"
                                                title="Supprimer cette répartition"
                                            >
                                                🗑️
                                            </button>
                                        </div>
                                        <div class="flex gap-2">
                                            <button
                                                @click="ajouterRepartition"
                                                class="flex-1 rounded-md bg-blue-100 px-4 py-2 text-blue-800 transition hover:bg-blue-200"
                                            >
                                                + Ajouter une agence
                                            </button>
                                            <button
                                                @click="repartirAutomatiquement"
                                                class="rounded-md bg-green-100 px-4 py-2 text-green-800 transition hover:bg-green-200"
                                                :disabled="form.repartitionAgences.length === 0 || form.quantite <= 0"
                                            >
                                                🔄 Répartir auto
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Articles -->
                        <div class="rounded-lg border-2 border-purple-200 bg-purple-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-2xl">📦</span>
                                    <h4 class="text-lg font-bold text-purple-900">Articles à enregistrer</h4>
                                </div>
                                <button
                                    @click="addArticle"
                                    type="button"
                                    class="flex items-center gap-2 rounded-lg bg-purple-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-purple-700 focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 focus:outline-none"
                                >
                                    <Plus class="h-4 w-4" />
                                    Ajouter un article
                                </button>
                            </div>

                            <!-- Liste des articles -->
                            <div class="space-y-4">
                                <div v-for="(ligne, index) in form.articles" :key="index" class="rounded-lg border border-purple-300 bg-white p-4">
                                    <!-- En-tête de l'article -->
                                    <div class="mb-4 flex items-center justify-between">
                                        <h5 class="text-sm font-semibold text-purple-900">Article {{ index + 1 }}</h5>
                                        <button
                                            v-if="form.articles.length > 1"
                                            @click="removeArticle(index)"
                                            type="button"
                                            class="flex items-center gap-1 text-sm text-red-600 hover:text-red-800"
                                        >
                                            <Trash class="h-4 w-4" />
                                            Supprimer
                                        </button>
                                    </div>

                                    <!-- Recherche d'article -->
                                    <div class="mb-4">
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            Rechercher un article <span class="text-red-600">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                v-model="ligne.nom"
                                                @input="chercherArticles(ligne.nom, ligne)"
                                                @blur="masquerSuggestions(ligne)"
                                                @focus="chercherArticles(ligne.nom, ligne)"
                                                placeholder="Rechercher un article..."
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                                required
                                            />

                                            <!-- Dropdown des suggestions -->
                                            <ul
                                                v-if="ligne.suggestions?.length"
                                                class="absolute z-50 mt-1 max-h-64 w-full overflow-auto rounded-lg border border-gray-300 bg-white text-sm shadow-lg"
                                            >
                                                <li
                                                    v-for="s in ligne.suggestions"
                                                    :key="s?.id"
                                                    @mousedown="choisirArticle(index, s)"
                                                    class="cursor-pointer border-b border-gray-100 px-3 py-2 last:border-b-0 hover:bg-purple-50"
                                                >
                                                    <div class="font-medium text-gray-900">{{ s?.nom || 'Article sans nom' }}</div>
                                                    <div class="text-xs text-gray-500">
                                                        {{ s?.categorie?.libelle }} • {{ s?.unite }}
                                                        <span class="ml-2 text-green-600"> • PV: {{ s?.prix_vente_ht || '0' }} FCFA </span>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <!-- Affichage des quantités disponibles par agence -->
                                    <div
                                        v-if="
                                            ligne.article_id &&
                                            (ligne.stock_origine !== null ||
                                                ligne.stock_destination !== null ||
                                                (form.agence_origine && form.motif !== 'Achat Fournisseur' && form.motif !== 'Retour Client') ||
                                                form.agence_destination ||
                                                form.entrepot_id)
                                        "
                                        class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4"
                                    >
                                        <h6 class="mb-3 text-sm font-semibold text-blue-900">📊 Quantités disponibles</h6>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <!-- Stock agence d'origine -->
                                            <div v-if="form.motif !== 'Achat Fournisseur' && form.motif !== 'Retour Client'">
                                                <div class="rounded-lg border border-blue-300 bg-white p-3">
                                                    <div class="mb-2">
                                                        <div class="text-xs font-medium text-gray-600">
                                                            {{ getOrigineLabel() }}
                                                        </div>
                                                        <div class="text-sm font-semibold text-gray-900">
                                                            {{ selectedAgenceOrigine?.libelle || 'Non sélectionnée' }}
                                                        </div>
                                                    </div>
                                                    <div v-if="ligne.stock_origine !== null && ligne.stock_origine !== undefined" class="space-y-1">
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-xs text-gray-600">📦 Packs:</span>
                                                            <span class="text-base font-bold text-blue-600">
                                                                {{ Math.floor(Number(ligne.stock_origine || 0) / 24) }}
                                                            </span>
                                                        </div>
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-xs text-gray-600">🔢 Pièces:</span>
                                                            <span class="text-base font-bold text-blue-600">
                                                                {{ Number(ligne.stock_origine || 0).toFixed(0) }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div v-else class="py-2 text-center text-sm text-gray-400 italic">
                                                        {{ form.agence_origine ? 'Chargement...' : 'Sélectionnez une agence' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Stock agence de destination -->
                                            <div>
                                                <div class="rounded-lg border border-green-300 bg-white p-3">
                                                    <div class="mb-2">
                                                        <div class="text-xs font-medium text-gray-600">
                                                            {{ getDestinationLabel() }}
                                                        </div>
                                                        <div class="text-sm font-semibold text-gray-900">
                                                            {{
                                                                selectedAgenceDestination?.libelle ||
                                                                (form.entrepot_id ? getAgenceNameById(form.entrepot_id) : 'Non sélectionnée')
                                                            }}
                                                        </div>
                                                    </div>
                                                    <div
                                                        v-if="ligne.stock_destination !== null && ligne.stock_destination !== undefined"
                                                        class="space-y-1"
                                                    >
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-xs text-gray-600">📦 Packs:</span>
                                                            <span class="text-base font-bold text-green-600">
                                                                {{ Math.floor(Number(ligne.stock_destination || 0) / 24) }}
                                                            </span>
                                                        </div>
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-xs text-gray-600">🔢 Pièces:</span>
                                                            <span class="text-base font-bold text-green-600">
                                                                {{ Number(ligne.stock_destination || 0).toFixed(0) }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div v-else class="py-2 text-center text-sm text-gray-400 italic">
                                                        {{
                                                            form.agence_destination || form.entrepot_id
                                                                ? 'Chargement...'
                                                                : 'Sélectionnez une destination'
                                                        }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <!-- Catégorie -->
                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-gray-800">Catégorie</label>
                                            <input
                                                v-model="ligne.categorie"
                                                disabled
                                                class="w-full cursor-not-allowed rounded-lg border-2 border-gray-300 bg-gray-100 p-2.5 text-sm shadow-sm"
                                            />
                                        </div>

                                        <!-- Unité -->
                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-gray-800">Unité</label>
                                            <input
                                                v-model="ligne.unite"
                                                disabled
                                                class="w-full cursor-not-allowed rounded-lg border-2 border-gray-300 bg-gray-100 p-2.5 text-sm shadow-sm"
                                            />
                                        </div>

                                        <!-- Type de saisie (Pack ou Pièce) -->
                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-gray-800">
                                                Type de saisie <span class="text-red-600">*</span>
                                            </label>
                                            <select
                                                v-model="ligne.type_saisie"
                                                @change="
                                                    if (ligne.type_saisie === 'piece') {
                                                        ligne.multiplicateur = 1;
                                                    } else if (!ligne.multiplicateur || ligne.multiplicateur === 1) {
                                                        ligne.multiplicateur = 24;
                                                    }
                                                "
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                                required
                                            >
                                                <option value="piece">🔢 Pièce</option>
                                                <option value="pack">📦 Pack</option>
                                            </select>
                                        </div>

                                        <!-- Multiplicateur (affiché uniquement si type_saisie est 'pack') -->
                                        <div v-if="ligne.type_saisie === 'pack'">
                                            <label class="mb-2 block text-sm font-semibold text-gray-800">
                                                Multiplicateur <span class="text-red-600">*</span>
                                            </label>
                                            <input
                                                v-model.number="ligne.multiplicateur"
                                                type="number"
                                                step="0.01"
                                                min="0.01"
                                                placeholder="24"
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                                required
                                            />
                                            <div class="mt-1 text-xs text-gray-500">Ex: 3, 5, 10, 12, 24...</div>
                                        </div>

                                        <!-- Quantité -->
                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-gray-800">
                                                Quantité <span class="text-red-600">*</span>
                                            </label>
                                            <input
                                                v-model="ligne.quantite"
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                placeholder="Saisir la quantité"
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                                required
                                            />

                                            <!-- Affichage de la conversion en temps réel -->
                                            <div
                                                v-if="ligne.quantite && ligne.type_saisie === 'pack' && ligne.multiplicateur"
                                                class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2"
                                            >
                                                <p class="text-sm font-semibold text-blue-800">
                                                    📦 {{ ligne.quantite }} pack(s) = {{ (ligne.quantite * ligne.multiplicateur).toFixed(2) }} pièces
                                                </p>
                                            </div>
                                            <div
                                                v-else-if="ligne.quantite && ligne.type_saisie === 'piece'"
                                                class="mt-2 rounded-lg border border-green-200 bg-green-50 p-2"
                                            >
                                                <p class="text-sm font-semibold text-green-800">🔢 {{ ligne.quantite }} pièce(s)</p>
                                            </div>
                                        </div>

                                        <!-- Prix unitaire -->
                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-gray-800">
                                                Prix unitaire (FCFA)
                                                <span class="text-xs font-normal text-blue-600">(prix de vente auto-rempli)</span>
                                            </label>
                                            <input
                                                v-model="ligne.prix_unitaire"
                                                type="number"
                                                step="0.01"
                                                placeholder="0"
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none"
                                            />
                                        </div>

                                        <!-- Montant HT -->
                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-gray-800">Montant HT (FCFA)</label>
                                            <input
                                                :value="
                                                    (
                                                        (ligne.type_saisie === 'pack'
                                                            ? ligne.quantite * (ligne.multiplicateur || 24)
                                                            : ligne.quantite) * ligne.prix_unitaire
                                                    ).toFixed(2)
                                                "
                                                disabled
                                                class="w-full cursor-not-allowed rounded-lg border-2 border-gray-300 bg-gray-100 p-2.5 text-sm font-semibold shadow-sm"
                                            />
                                        </div>

                                        <!-- Date de péremption -->
                                        <div>
                                            <label class="mb-2 block text-sm font-semibold text-gray-800"> Date de péremption (optionnel) </label>
                                            <input
                                                v-model="ligne.date_peremption"
                                                type="date"
                                                class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Informations complémentaires -->
                        <div class="rounded-lg border-2 border-gray-200 bg-gray-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📄</span>
                                <h4 class="text-lg font-bold text-gray-900">Informations complémentaires</h4>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <!-- Document source -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800"> Document source (optionnel) </label>
                                    <input
                                        v-model="form.document_source"
                                        placeholder="Ex: BL123456"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-gray-500 focus:ring-2 focus:ring-gray-200 focus:outline-none"
                                    />
                                </div>

                                <!-- Commentaire -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Commentaire (optionnel)</label>
                                    <textarea
                                        v-model="form.commentaire"
                                        rows="3"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-gray-500 focus:ring-2 focus:ring-gray-200 focus:outline-none"
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Ancienne Section 4: Prix et montant - Supprimée car maintenant intégrée dans chaque article -->

                        <!-- Section 5: Informations du transfert interne -->
                        <div v-if="form.motif === 'Transfert Interne'" class="rounded-lg border-2 border-indigo-200 bg-indigo-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">🔄</span>
                                <h4 class="text-lg font-bold text-indigo-900">Informations du transfert</h4>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <!-- Responsable du transfert -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        Responsable <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        v-model="form.responsable_transfert"
                                        placeholder="Nom du responsable"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none"
                                        required
                                    />
                                </div>

                                <!-- Date de transfert -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        Date de transfert <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        v-model="form.date_transfert"
                                        type="date"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none"
                                        required
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section 6: Informations de retour client -->
                        <div v-if="form.motif === 'Retour Client'" class="rounded-lg border-2 border-pink-200 bg-pink-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">↩️</span>
                                <h4 class="text-lg font-bold text-pink-900">Informations de retour</h4>
                            </div>

                            <div class="space-y-4">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <!-- N° Facture -->
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            N° Facture <span class="text-red-600">*</span>
                                        </label>
                                        <input
                                            v-model="form.numero_facture"
                                            placeholder="N° de facture"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-pink-500 focus:ring-2 focus:ring-pink-200 focus:outline-none"
                                            required
                                        />
                                    </div>

                                    <!-- Date facture -->
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            Date facture <span class="text-red-600">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_facture"
                                            type="date"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-pink-500 focus:ring-2 focus:ring-pink-200 focus:outline-none"
                                            required
                                        />
                                    </div>

                                    <!-- Quantité retournée -->
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            Quantité retournée <span class="text-red-600">*</span>
                                        </label>
                                        <input
                                            v-model="form.quantite_retournee"
                                            type="number"
                                            min="0"
                                            placeholder="Saisir la quantité retournée"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-pink-500 focus:ring-2 focus:ring-pink-200 focus:outline-none"
                                            required
                                        />
                                    </div>

                                    <!-- Prix unitaire -->
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            Prix unitaire (FCFA) <span class="text-red-600">*</span>
                                        </label>
                                        <input
                                            v-model="form.prix_unitaire_retour"
                                            type="number"
                                            step="0.01"
                                            placeholder="Prix unitaire"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-pink-500 focus:ring-2 focus:ring-pink-200 focus:outline-none"
                                            required
                                        />
                                    </div>
                                </div>

                                <!-- Motif de retour -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        Motif de retour <span class="text-red-600">*</span>
                                    </label>
                                    <select
                                        v-model="form.motif_retour"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-pink-500 focus:ring-2 focus:ring-pink-200 focus:outline-none"
                                        required
                                    >
                                        <option disabled value="">Choisir le motif</option>
                                        <option value="defaut_produit">Défaut produit</option>
                                        <option value="erreur_commande">Erreur de commande</option>
                                        <option value="non_conforme">Produit non conforme</option>
                                        <option value="expire">Produit expiré</option>
                                        <option value="autre">Autre</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section 7: Autre motif -->
                        <div v-if="form.motif === 'Autre'" class="rounded-lg border-2 border-teal-200 bg-teal-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📝</span>
                                <h4 class="text-lg font-bold text-teal-900">Détails du motif</h4>
                            </div>

                            <div class="space-y-4">
                                <!-- Détail du motif -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        Détail du motif <span class="text-red-600">*</span>
                                    </label>
                                    <textarea
                                        v-model="form.detail_motif"
                                        rows="3"
                                        required
                                        placeholder="Expliquez en détail le motif de cette entrée en stock..."
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
                                    ></textarea>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <!-- Type d'entrée -->
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Type d'entrée</label>
                                        <select
                                            v-model="form.type_entree"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
                                        >
                                            <option value="">Sélectionner</option>
                                            <option value="don">Don</option>
                                            <option value="echange">Échange</option>
                                            <option value="transfert">Transfert</option>
                                            <option value="regularisation">Régularisation</option>
                                            <option value="autre">Autre</option>
                                        </select>
                                    </div>

                                    <!-- Source -->
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Source</label>
                                        <input
                                            v-model="form.source_autre"
                                            placeholder="Source de l'entrée (ex: donateur, partenaire...)"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-teal-500 focus:ring-2 focus:ring-teal-200 focus:outline-none"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 8: Informations complémentaires -->
                        <div class="rounded-lg border-2 border-gray-200 bg-gray-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📄</span>
                                <h4 class="text-lg font-bold text-gray-900">Informations complémentaires</h4>
                            </div>

                            <div class="space-y-4">
                                <!-- Date de péremption -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Date de péremption (optionnel)</label>
                                    <input
                                        v-model="form.date_peremption"
                                        type="date"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-gray-500 focus:ring-2 focus:ring-gray-200 focus:outline-none"
                                        placeholder="jj/mm/aaaa"
                                    />
                                </div>

                                <!-- Document source -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Document source (optionnel)</label>
                                    <input
                                        v-model="form.document_source"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-gray-500 focus:ring-2 focus:ring-gray-200 focus:outline-none"
                                    />
                                </div>

                                <!-- Commentaire -->
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Commentaire (optionnel)</label>
                                    <textarea
                                        v-model="form.commentaire"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-gray-500 focus:ring-2 focus:ring-gray-200 focus:outline-none"
                                        rows="3"
                                    ></textarea>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-3 rounded-b-lg border-t bg-gray-50 p-4">
                    <button
                        type="button"
                        @click="closeForm"
                        class="rounded-lg border-2 border-gray-300 bg-white px-6 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                    <button
                        type="submit"
                        form="entreeForm"
                        class="rounded-lg bg-green-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                    >
                        Enregistrer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de rejet -->
        <div v-if="showRejetModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                <h2 class="mb-4 text-xl font-bold text-red-800">❌ Rejeter l'entrée en stock</h2>
                <p class="mb-4 text-gray-600">
                    Veuillez indiquer le motif du rejet pour l'entrée <strong>{{ entreeARejeter?.numero }}</strong>
                </p>
                <form @submit.prevent="confirmerRejet" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Motif du rejet <span class="font-bold text-red-500">*</span>
                        </label>
                        <textarea
                            v-model="motifRejet"
                            rows="3"
                            required
                            class="w-full rounded-md border border-gray-300 p-2 focus:border-red-500 focus:ring-red-500"
                            placeholder="Expliquez pourquoi cette entrée est rejetée..."
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-3 pt-4">
                        <button
                            type="button"
                            @click="showRejetModal = false"
                            class="rounded-md bg-gray-300 px-4 py-2 text-gray-800 transition hover:bg-gray-400"
                        >
                            Annuler
                        </button>
                        <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-white transition hover:bg-red-700">Rejeter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de consultation des détails -->
        <EntreeStockDetailsModal v-model="showDetailsModal" :entree="selectedEntreeForDetails" :agences="agences" @print="imprimerDetailsFromModal" />

        <!-- Modal d'affichage du motif de rejet -->
        <div v-if="showMotifModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                <h2 class="mb-4 text-xl font-bold text-red-800">📝 Motif du rejet</h2>
                <div class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Entrée rejetée :</label>
                        <p class="font-semibold">{{ entreeMotif?.numero }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Motif :</label>
                        <p class="rounded border bg-gray-50 p-3">{{ entreeMotif?.motif_rejet || 'Aucun motif spécifié' }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Rejetée par :</label>
                        <p>{{ entreeMotif?.valideur?.name || 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Date :</label>
                        <p>{{ formatDate(entreeMotif?.date_validation) }}</p>
                    </div>
                </div>
                <div class="flex justify-end pt-4">
                    <button @click="showMotifModal = false" class="rounded-md bg-gray-300 px-4 py-2 text-gray-800 transition hover:bg-gray-400">
                        Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import EntreeStockDetailsModal from '@/components/modals/EntreeStockDetailsModal.vue';
import { useModeDetection } from '@/composables/useModeDetection';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl, redirectTo } from '@/utils/url';
import { Plus, Trash } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

// Props pour détecter le mode
const props = defineProps({
    title: {
        type: String,
        default: '',
    },
});

// Détecter les modes avec le composable - utiliser computed pour la réactivité
const titleRef = computed(() => props.title || '');
const { isCreateMode, isActionMode, isConsultationMode } = useModeDetection(titleRef);

// Déclaration des événements émis par le composant
defineEmits(['fermer', 'updated']);

const entrees = ref([]);
const articles = ref([]);
const clients = ref([]);

// Variables pour la recherche de clients
const clientSearch = ref('');
const showClientDropdown = ref(false);
const filteredClients = ref([]);

// Watcher pour déboguer les changements de entrees.value (désactivé temporairement pour éviter les problèmes)
// watch(entrees, (newVal, oldVal) => {
//     console.log('🔍 WATCHER entrees.value changé:');
//     console.log('  Ancien:', oldVal?.length || 0, 'entrées');
//     console.log('  Nouveau:', newVal?.length || 0, 'entrées');
//     console.log('  Stack trace:', new Error().stack);
// }, { deep: true });
const articlesDepot = ref([]); // Articles avec stock du dépôt d'origine pour Approvisionnement
const entrepots = ref([]);
const agences = ref([]);
const matieresPremieres = ref([]);
const marchandises = ref([]);
const productionsApprovisionnement = ref([]);
const stockParAgence = ref(0);

// Variables pour la recherche d'articles
const articleSearch = ref('');
const showArticleDropdown = ref(false);
const filteredArticles = ref([]);
const selectedArticle = ref(null);

// Variables pour la recherche d'agence origine
const agenceOrigineSearch = ref('');
const showAgenceOrigineDropdown = ref(false);
const filteredAgencesOrigine = ref([]);
const selectedAgenceOrigine = ref(null);

// Variables pour la recherche d'agence destination
const agenceDestinationSearch = ref('');
const showAgenceDestinationDropdown = ref(false);
const filteredAgencesDestination = ref([]);
const selectedAgenceDestination = ref(null);

// Note: Les variables de production ne sont plus utilisées

// Variable pour le type de saisie (pack ou pièce)
const typeSaisie = ref('piece'); // par défaut en pièce
const COEFFICIENT_PACK = 24; // 1 pack = 24 pièces

// Computed property pour calculer la quantité en pièces
const quantiteEnPieces = computed(() => {
    if (!form.value.quantite) return 0;
    if (typeSaisie.value === 'pack') {
        return parseFloat(form.value.quantite) * COEFFICIENT_PACK;
    }
    return parseFloat(form.value.quantite);
});

const form = ref({
    numero: '',
    date: '',
    motif: '',
    type_document: '',
    document_source: '',
    entrepot_id: '',
    agence_id: '',
    commentaire: '',
    // Type de destination
    typeDestination: '',
    // Champs spécifiques pour Approvisionnement
    type_approvisionnement: '',
    agence_origine: '',
    agence_destination: '',
    responsable_approvisionnement: '',
    // Champs spécifiques pour Transfert Interne
    responsable_transfert: '',
    date_transfert: '',
    // Champs spécifiques pour Retour Client
    numero_facture: '',
    date_facture: '',
    motif_retour: '',
    // Champs spécifiques pour Autre
    detail_motif: '',
    type_entree: '',
    source_autre: '',
    // Répartition par agences
    repartitionAgences: [],
    // Support multi-articles
    articles: [],
});

// Variable pour calculer le total de la répartition
const totalRepartition = ref(0);

const showAdd = ref(false);
const editedEntree = ref(null);
const showRejetModal = ref(false);
const showMotifModal = ref(false);
const entreeARejeter = ref(null);
const entreeMotif = ref(null);
const motifRejet = ref('');
const showDetailsModal = ref(false);
const selectedEntreeForDetails = ref(null);

const filtre = ref({
    recherche: '',
    entrepot: '',
    agence: '',
    article: '',
    categorie: '',
    motif: '',
    dateDebut: '',
    dateFin: '',
    qteMin: '',
    qteMax: '',
    prixMin: '',
    prixMax: '',
    totalMin: '',
    totalMax: '',
    statut: '',
    client: '',
    afficher_tous: false, // Case à cocher pour afficher tous les éléments en mode Créer
});

// Variables pour le tri
const sortField = ref('date_entree');
const sortOrder = ref('desc');

// Fonction de tri
function sortBy(field) {
    if (sortField.value === field) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortOrder.value = 'asc';
    }
}

// Computed property pour les articles filtrés (sans les éléments null)
const articlesFiltres = computed(() => {
    return (articles.value || []).filter((article) => article && article.id);
});

// Computed property pour les catégories uniques
const categoriesUniques = computed(() => {
    const categoriesMap = new Map();

    articlesFiltres.value.forEach((article) => {
        if (article.categorie_id && article.categorie) {
            // Utiliser l'ID de la catégorie comme clé pour éviter les doublons
            if (!categoriesMap.has(article.categorie_id)) {
                categoriesMap.set(article.categorie_id, {
                    id: article.categorie_id,
                    libelle: article.categorie.libelle || 'Sans catégorie',
                });
            }
        } else if (!categoriesMap.has(null)) {
            // Gérer les articles sans catégorie
            categoriesMap.set(null, {
                id: null,
                libelle: 'Sans catégorie',
            });
        }
    });

    // Convertir le Map en array et trier par libellé
    return Array.from(categoriesMap.values()).sort((a, b) => (a.libelle || '').localeCompare(b.libelle || ''));
});

// Computed property pour les entrepots filtrés (sans les éléments null)
const entrepotsFiltres = computed(() => {
    return (entrepots.value || []).filter((entrepot) => entrepot && entrepot.id);
});

// Computed property pour les agences filtrées (sans les éléments null)
const agencesFiltres = computed(() => {
    return (agences.value || []).filter((agence) => agence && agence.id);
});

const entreesFiltres = computed(() => {
    // Vérifications de base
    if (!entrees.value || !Array.isArray(entrees.value)) {
        return [];
    }

    if (entrees.value.length === 0) {
        return [];
    }

    // Appliquer les filtres
    let filtered = entrees.value.filter((entree) => {
        // Filtre par recherche (n° bon, motif, article)
        if (filtre.value.recherche) {
            const recherche = filtre.value.recherche.toLowerCase();
            const matchNumero = entree.numero?.toLowerCase().includes(recherche);
            const matchMotif = entree.motif?.toLowerCase().includes(recherche);
            const matchArticle = entree.lignes?.some((ligne) => ligne.article?.nom?.toLowerCase().includes(recherche));

            if (!matchNumero && !matchMotif && !matchArticle) {
                return false;
            }
        }

        // Filtre par statut
        if (filtre.value.statut && entree.statut !== filtre.value.statut) {
            return false;
        }

        // Filtre par entrepôt
        if (filtre.value.entrepot && String(entree.entrepot_id) !== String(filtre.value.entrepot)) {
            return false;
        }

        // Filtre par motif
        if (filtre.value.motif && entree.motif !== filtre.value.motif) {
            return false;
        }

        // Filtre par catégorie (vérifier si au moins une ligne a un article de la catégorie)
        if (filtre.value.categorie) {
            const hasCategory = entree.lignes?.some((ligne) => String(ligne.article?.categorie_id) === String(filtre.value.categorie));
            if (!hasCategory) {
                return false;
            }
        }

        // En mode "Créer", filtrer par défaut les entrées créées aujourd'hui sauf si "Afficher tous" est coché
        if (isCreateMode.value && !filtre.value.afficher_tous && !filtre.value.dateDebut && !filtre.value.dateFin) {
            const aujourdhui = new Date();
            aujourdhui.setHours(0, 0, 0, 0);
            const demain = new Date(aujourdhui);
            demain.setDate(demain.getDate() + 1);

            if (entree.created_at) {
                const dateCreation = new Date(entree.created_at);
                if (dateCreation < aujourdhui || dateCreation >= demain) return false;
            } else {
                return false; // Pas de date de création = ne pas afficher
            }
        }

        // Filtre par date début
        if (filtre.value.dateDebut) {
            const dateEntree = new Date(entree.date_entree);
            const dateDebut = new Date(filtre.value.dateDebut);
            if (dateEntree < dateDebut) {
                return false;
            }
        }

        // Filtre par date fin
        if (filtre.value.dateFin) {
            const dateEntree = new Date(entree.date_entree);
            const dateFin = new Date(filtre.value.dateFin);
            dateFin.setHours(23, 59, 59, 999); // Inclure toute la journée
            if (dateEntree > dateFin) {
                return false;
            }
        }

        // Filtre par quantité min/max (vérifier si au moins une ligne respecte les critères)
        if (filtre.value.qteMin !== '' && filtre.value.qteMin !== null && filtre.value.qteMin !== undefined) {
            const hasValidQte = entree.lignes?.some((ligne) => parseFloat(ligne.quantite || 0) >= parseFloat(filtre.value.qteMin));
            if (!hasValidQte) {
                return false;
            }
        }

        if (filtre.value.qteMax !== '' && filtre.value.qteMax !== null && filtre.value.qteMax !== undefined) {
            const hasValidQte = entree.lignes?.some((ligne) => parseFloat(ligne.quantite || 0) <= parseFloat(filtre.value.qteMax));
            if (!hasValidQte) {
                return false;
            }
        }

        // Filtre par prix unitaire min/max (vérifier si au moins une ligne respecte les critères)
        if (filtre.value.prixMin !== '' && filtre.value.prixMin !== null && filtre.value.prixMin !== undefined) {
            const hasValidPrix = entree.lignes?.some((ligne) => parseFloat(ligne.prix_achat || 0) >= parseFloat(filtre.value.prixMin));
            if (!hasValidPrix) {
                return false;
            }
        }

        if (filtre.value.prixMax !== '' && filtre.value.prixMax !== null && filtre.value.prixMax !== undefined) {
            const hasValidPrix = entree.lignes?.some((ligne) => parseFloat(ligne.prix_achat || 0) <= parseFloat(filtre.value.prixMax));
            if (!hasValidPrix) {
                return false;
            }
        }

        // Filtre par total min/max (calculer le total de toutes les lignes)
        const totalEntree = entree.lignes?.reduce((sum, ligne) => sum + parseFloat(ligne.montant_total_ht || 0), 0) || 0;

        if (filtre.value.totalMin !== '' && filtre.value.totalMin !== null && filtre.value.totalMin !== undefined) {
            if (totalEntree < parseFloat(filtre.value.totalMin)) {
                return false;
            }
        }

        if (filtre.value.totalMax !== '' && filtre.value.totalMax !== null && filtre.value.totalMax !== undefined) {
            if (totalEntree > parseFloat(filtre.value.totalMax)) {
                return false;
            }
        }

        // Filtre par client
        if (filtre.value.client) {
            const clientId = entree.client_id || (entree.client && typeof entree.client === 'object' ? entree.client.id : null);
            if (String(clientId) !== String(filtre.value.client)) {
                return false;
            }
        }

        // Si tous les filtres passent
        return true;
    });

    // Dans les écrans d'action, garder les documents à traiter immédiatement visibles.
    filtered.sort((a, b) => {
        if (isActionMode.value) {
            const priority = { brouillon: 0, en_attente: 1 };
            const aPriority = priority[a.statut] ?? 2;
            const bPriority = priority[b.statut] ?? 2;

            if (aPriority !== bPriority) {
                return aPriority - bPriority;
            }
        }

        let aValue, bValue;

        switch (sortField.value) {
            case 'numero':
                aValue = a.numero || '';
                bValue = b.numero || '';
                break;
            case 'motif':
                aValue = a.motif || '';
                bValue = b.motif || '';
                break;
            case 'statut':
                aValue = a.statut || '';
                bValue = b.statut || '';
                break;
            case 'quantite':
                // Prendre la première ligne pour la quantité
                aValue = a.lignes?.[0]?.quantite || 0;
                bValue = b.lignes?.[0]?.quantite || 0;
                break;
            case 'prix':
                // Prendre le prix de la première ligne
                aValue = a.lignes?.[0]?.prix_achat || 0;
                bValue = b.lignes?.[0]?.prix_achat || 0;
                break;
            case 'date_entree':
            default:
                aValue = new Date(a.date_entree || 0);
                bValue = new Date(b.date_entree || 0);
                break;
        }

        // Comparaison
        if (aValue < bValue) return sortOrder.value === 'asc' ? -1 : 1;
        if (aValue > bValue) return sortOrder.value === 'asc' ? 1 : -1;
        return 0;
    });

    return filtered;
});

// Computed property pour déterminer le stock maximum disponible selon le type d'article et le motif
const stockMaxDisponible = computed(() => {
    if (!selectedArticle.value) return 0;

    // Pour Approvisionnement et Transfert Interne : utiliser le stock du dépôt d'origine
    if (form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne') {
        return stockParAgence.value || 0;
    }

    // Pour les autres motifs : pas de limitation (on peut ajouter autant qu'on veut)
    return Infinity;
});

// Fonction pour voir les détails d'une entrée
const voirDetails = (entree) => {
    if (isConsultationMode.value) {
        // En mode consultation, ouvrir la modal de détails en lecture seule
        selectedEntreeForDetails.value = entree;
        showDetailsModal.value = true;
    } else {
        // Dans les autres modes, ouvrir le formulaire d'édition
        editedEntree.value = entree;
        showAdd.value = true;
    }
};

onMounted(() => {
    // En mode "Créer", initialiser le filtre pour n'afficher que les entrées créées aujourd'hui
    if (isCreateMode.value) {
        filtre.value.afficher_tous = false;
    }

    // Charger les données dans tous les modes
    fetchEntrees();
    axiosInstance
        .get('/articles')
        .then((res) => {
            // Gérer à la fois les réponses paginées et les tableaux simples
            let data = [];
            if (res.data && Array.isArray(res.data)) {
                data = res.data;
            } else if (res.data && res.data.data && Array.isArray(res.data.data)) {
                // Si c'est une réponse paginée
                data = res.data.data;
            }
            // Filtrer les articles null ou undefined
            articles.value = data.filter((article) => article && article.id);
        })
        .catch((err) => {
            console.error('Erreur lors du chargement des articles:', err);
            articles.value = [];
        });
    // Charger les agences/entrepôts (TOUS les types: agence, entrepot, depot_principale)
    axiosInstance
        .get('/agences', {
            params: {
                per_page: 'all',
                tous_types: '1',
            },
        })
        .then((res) => {
            // Gérer à la fois les réponses paginées et les tableaux simples
            let data = [];
            if (res.data && Array.isArray(res.data)) {
                data = res.data;
            } else if (res.data && res.data.data && Array.isArray(res.data.data)) {
                // Si c'est une réponse paginée
                data = res.data.data;
            }
            // Récupérer toutes les agences sans pagination
            const agencesFiltrees = Array.isArray(data) ? data.filter((agence) => agence && agence.id) : [];
            entrepots.value = agencesFiltrees;
            agences.value = agencesFiltrees;
        })
        .catch((err) => {
            console.error('Erreur lors du chargement des agences:', err);
            entrepots.value = [];
            agences.value = [];
        });
    // Charger les clients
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
        .catch((err) => {
            console.error('Erreur lors du chargement des clients:', err);
            clients.value = [];
        });

    // Charger les données des matières premières et marchandises
    fetchMatieresPremieres();
    fetchMarchandises();

    // Fermer le dropdown quand on clique ailleurs
    document.addEventListener('click', (e) => {
        // Dropdown clients
        if (showClientDropdown.value && !e.target.closest('.client-search-input') && !e.target.closest('.client-dropdown')) {
            showClientDropdown.value = false;
        }
        // Dropdown articles
        const dropdown = document.querySelector('.article-dropdown');
        const input = document.querySelector('.article-search-input');
        if (dropdown && input && !dropdown.contains(e.target) && !input.contains(e.target)) {
            showArticleDropdown.value = false;
        }

        // Dropdown agence origine
        if (!e.target.closest('.agence-origine-container')) {
            showAgenceOrigineDropdown.value = false;
        }

        // Dropdown agence destination
        if (!e.target.closest('.agence-destination-container')) {
            showAgenceDestinationDropdown.value = false;
        }
    });
});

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
    filtre.value.client = client.id;
    clientSearch.value = '';
    showClientDropdown.value = false;
}

// Fonction pour effacer le client sélectionné dans les filtres
function clearClient() {
    filtre.value.client = '';
    clientSearch.value = '';
    showClientDropdown.value = false;
}

// Fonction pour obtenir le nom du client
function getClientName(clientId) {
    const client = clients.value.find((c) => c.id === Number(clientId));
    return client ? `${client.nom} - ${client.code}` : 'Client inconnu';
}

// Note: Les productions ne sont plus utilisées pour l'approvisionnement

// Note: Les fonctions de production ne sont plus utilisées

// Fonction pour générer automatiquement le numéro de bon d'entrée selon le nouveau format
// Format: Type document(2) + ID ville(2) + ID agence(2) + Année(2) + Mois(2) + Jour(2) + Minute(2) + Seconde(2) + Heure(2) = 18 caractères
function genererNumeroEntree(typeDocument = 'BE') {
    const aujourdhui = new Date();

    // Type de document (2 caractères)
    const typeDoc = String(typeDocument).padStart(2, '0').substring(0, 2);

    // ID ville (2 caractères) - sera récupéré depuis l'API
    const idVille = '01'; // Valeur par défaut, sera remplacée par l'API

    // ID agence (2 caractères) - sera récupéré depuis l'API
    const idAgence = '01'; // Valeur par défaut, sera remplacée par l'API

    // Année (2 derniers chiffres)
    const annee = String(aujourdhui.getFullYear()).slice(-2);

    // Mois, jour, minute, seconde, heure
    const mois = String(aujourdhui.getMonth() + 1).padStart(2, '0');
    const jour = String(aujourdhui.getDate()).padStart(2, '0');
    const minute = String(aujourdhui.getMinutes()).padStart(2, '0');
    const seconde = String(aujourdhui.getSeconds()).padStart(2, '0');
    const heure = String(aujourdhui.getHours()).padStart(2, '0');

    // Construire le numéro selon le nouveau format (18 caractères)
    return typeDoc + idVille + idAgence + annee + mois + jour + minute + seconde + heure;
}

// Fonction pour gérer le changement de motif
function onMotifChange() {
    // Mettre à jour le type de document selon le motif
    const motifToTypeDocument = {
        'Achat Fournisseur': 'BE', // Bon d'Entrée
        Approvisionnement: 'AP', // Approvisionnement
        'Transfert Interne': 'BT', // Bon de Transfert
        'Retour Client': 'BR', // Bon de Retour
        Autre: 'BE', // Bon d'Entrée par défaut
    };

    form.value.type_document = motifToTypeDocument[form.value.motif] || 'BE';

    // Générer un nouveau numéro via l'API avec le type de document approprié
    axios
        .get('/entrees-stock/generer-numero', {
            params: {
                type_document: form.value.type_document,
            },
        })
        .then((res) => {
            form.value.numero = res.data.numero;
            console.log('Nouveau numéro généré:', res.data.numero);
            if (res.data.details) {
                console.log('Détails du numéro:', res.data.details);
            }
        })
        .catch((err) => {
            console.error('Erreur lors de la génération du numéro:', err);

            // Vérifier si c'est une erreur d'authentification
            if (err.response && err.response.status === 401) {
                console.warn("Erreur d'authentification détectée. Génération locale du numéro.");
            }

            // Fallback avec génération locale
            form.value.numero = genererNumeroEntree(form.value.type_document);
        });

    // Réinitialiser les champs spécifiques au motif
    resetMotifSpecificFields();
}

// Fonction pour réinitialiser les champs spécifiques au motif
function resetMotifSpecificFields() {
    // Réinitialiser le type de destination
    form.value.typeDestination = '';

    // Réinitialiser les champs spécifiques
    // form.value.type_approvisionnement = ''; // Désactivé - affichage direct
    form.value.agence_origine = '';
    form.value.agence_destination = '';
    form.value.responsable_approvisionnement = '';
    form.value.responsable_transfert = '';
    form.value.date_transfert = '';
    // Champs obsolètes supprimés - remplacés par agence_origine et agence_destination
    form.value.numero_facture = '';
    form.value.date_facture = '';
    form.value.quantite_retournee = '';
    form.value.prix_unitaire_retour = 0;
    form.value.motif_retour = '';
    form.value.detail_motif = '';
    form.value.type_entree = '';
    form.value.source_autre = '';
    // Note: production_id n'est plus utilisé

    // Note: Les productions ne sont plus utilisées
}

// Fonction pour obtenir le label de l'agence selon le motif
function getAgenceLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Dépôt Principal';
    } else if (form.value.motif === 'Transfert Interne') {
        return 'Agence';
    } else if (form.value.motif === 'Retour Client') {
        return 'Dépôt Principal';
    }
    return 'Agence';
}

// Fonction pour obtenir les agences filtrées selon le motif
function getAgencesFiltrees() {
    // Retourner tous les types d'agences pour tous les motifs
    return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
}

// Fonction pour obtenir les agences par type
function getAgencesParType(typeAgence) {
    return entrepotsFiltres.value.filter((agence) => agence.type_agence === typeAgence);
}

// Fonction pour obtenir le label de répartition selon le motif
function getRepartitionLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'dépôts';
    }
    return 'agences';
}

// Fonction pour obtenir le label d'option selon le motif
function getRepartitionOptionLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Choisir un dépôt';
    }
    return 'Choisir une agence';
}

// Fonction pour obtenir les options de répartition selon le motif
function getRepartitionOptions() {
    // Retourner tous les types d'agences
    return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
}

// Fonction pour obtenir le texte de l'option de répartition
function getRepartitionOptionText() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Répartition par dépôts';
    }
    return 'Répartition par agences';
}

// Fonction pour obtenir le label d'origine selon le motif
function getOrigineLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Fournisseur';
    } else if (form.value.motif === 'Approvisionnement') {
        return "Dépôt d'origine";
    } else if (form.value.motif === 'Transfert Interne') {
        return 'Agence source';
    } else if (form.value.motif === 'Retour Client') {
        return 'Client';
    }
    return 'Origine';
}

// Fonction pour obtenir le label de destination selon le motif
function getDestinationLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Dépôt de destination';
    } else if (form.value.motif === 'Approvisionnement') {
        return 'Agences de destination';
    } else if (form.value.motif === 'Transfert Interne') {
        return 'Agence destination';
    } else if (form.value.motif === 'Retour Client') {
        return 'Dépôt Principal';
    }
    return 'Destination';
}

// Fonction pour obtenir le label d'option d'origine
function getOrigineOptionLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Choisir le fournisseur';
    } else if (form.value.motif === 'Approvisionnement') {
        return "Choisir le dépôt d'origine";
    } else if (form.value.motif === 'Transfert Interne') {
        return "Choisir l'agence source";
    } else if (form.value.motif === 'Retour Client') {
        return 'Choisir le client';
    }
    return "Choisir l'origine";
}

// Fonction pour obtenir le label d'option de destination
function getDestinationOptionLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Choisir le dépôt de destination';
    } else if (form.value.motif === 'Approvisionnement') {
        return 'Choisir les agences de destination';
    } else if (form.value.motif === 'Transfert Interne') {
        return "Choisir l'agence destination";
    } else if (form.value.motif === 'Retour Client') {
        return 'Choisir le dépôt principal';
    }
    return 'Choisir la destination';
}

// Fonction pour obtenir les options d'origine selon le motif
function getOrigineOptions() {
    if (form.value.motif === 'Achat Fournisseur') {
        // Pour Achat Fournisseur : liste des fournisseurs (à implémenter)
        return [];
    } else if (form.value.motif === 'Approvisionnement') {
        // Retourner tous les types d'agences
        return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
    } else if (form.value.motif === 'Transfert Interne') {
        return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
    } else if (form.value.motif === 'Retour Client') {
        // Pour Retour Client : liste des clients (à implémenter)
        return [];
    }
    return entrepotsFiltres.value;
}

// Fonction pour obtenir les options de destination selon le motif
function getDestinationOptions() {
    // Retourner tous les types d'agences pour tous les motifs
    return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
}

// Fonction pour obtenir le message de stock selon le motif
function getStockMessage() {
    if (form.value.motif === 'Transfert Interne') {
        return 'Sélectionnez une agence source pour voir le stock disponible';
    } else if (form.value.motif === 'Approvisionnement') {
        return "Sélectionnez un dépôt d'origine pour voir le stock disponible";
    } else if (form.value.motif === 'Achat Fournisseur') {
        return 'Sélectionnez un dépôt de destination pour voir le stock spécifique';
    }
    return 'Sélectionnez une agence de destination pour voir le stock spécifique';
}

// Fonction obsolète supprimée - remplacée par l'affichage direct des champs

// Fonctions obsolètes supprimées - remplacées par les nouvelles fonctions unifiées

// Fonction pour filtrer les articles avec ordre de priorité
function filterArticles() {
    const searchTerm = articleSearch.value.toLowerCase();

    // Pour Approvisionnement avec dépôt d'origine : utiliser articlesDepot (articles avec stock)
    // Sinon utiliser tous les articles
    const articlesValides =
        form.value.motif === 'Approvisionnement' && form.value.agence_origine && articlesDepot.value.length > 0
            ? articlesDepot.value
            : articlesFiltres.value;

    console.log('filterArticles appelée, searchTerm:', searchTerm);
    console.log('articlesValides:', articlesValides.length);
    console.log('Motif:', form.value.motif, 'Agence origine:', form.value.agence_origine);

    if (searchTerm.length === 0) {
        // Si pas de recherche, ne rien afficher
        filteredArticles.value = [];
        console.log('Articles affichés (sans recherche):', filteredArticles.value.length);
        return;
    }

    // Filtrer les articles dès le premier caractère
    const filtered = articlesValides.filter(
        (article) =>
            article.nom &&
            (article.nom.toLowerCase().includes(searchTerm) ||
                (article.categorie?.libelle || '').toLowerCase().includes(searchTerm) ||
                (article.code || '').toLowerCase().includes(searchTerm)),
    );

    // Trier par priorité orthographique
    filtered.sort((a, b) => {
        const aName = a.nom.toLowerCase();
        const bName = b.nom.toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aName.startsWith(searchTerm);
        const bStartsWith = bName.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Contient le terme recherché
        const aContains = aName.includes(searchTerm);
        const bContains = bName.includes(searchTerm);

        if (aContains && !bContains) return -1;
        if (!aContains && bContains) return 1;

        // Priorité 3: Ordre alphabétique
        return aName.localeCompare(bName);
    });

    filteredArticles.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner un article
function selectArticle(article) {
    if (!article || !article.id) {
        console.error('Article invalide sélectionné:', article);
        return;
    }

    console.log('Article sélectionné:', article); // Debug
    console.log('Prix achat:', article.prix_achat); // Debug
    console.log('Prix vente HT:', article.prix_vente_ht); // Debug
    console.log('Stock disponible dépôt:', article.stock_disponible_depot); // Debug
    selectedArticle.value = article;
    form.value.article_id = article.id;
    form.value.categorie = article.categorie?.libelle || '';
    form.value.unite = article.unite || '';
    // Afficher automatiquement le prix de vente de l'article
    form.value.prix_unitaire = article.prix_vente_ht || 0;
    console.log('Prix unitaire défini:', form.value.prix_unitaire); // Debug
    articleSearch.value = article.nom;
    showArticleDropdown.value = false;
}

// Fonction pour gérer la fermeture du dropdown
function handleBlur() {
    // Délai pour permettre le clic sur une option du dropdown
    setTimeout(() => {
        showArticleDropdown.value = false;
    }, 150);
}

// Fonctions pour gérer les articles multiples
function addArticle() {
    // S'assurer que form.value.articles existe et est un tableau
    if (!form.value.articles) {
        form.value.articles = [];
    }

    form.value.articles.push({
        nom: '',
        article_id: '',
        categorie: '',
        quantite: 1,
        type_saisie: 'piece', // Par défaut en pièce
        multiplicateur: 1, // Par défaut 1 pour pièce, sera mis à 24 si pack
        unite: '',
        prix_unitaire: 0,
        date_peremption: '',
        stock_actuel: undefined,
        stock_origine: null,
        stock_destination: null,
        suggestions: [],
    });
}

function removeArticle(index) {
    form.value.articles.splice(index, 1);
}

function chercherArticles(query, ligne) {
    if (!query) {
        ligne.suggestions = [];
        return;
    }

    // Filtrer les articles déjà sélectionnés dans d'autres lignes
    const articlesDejaSelectionnes = form.value.articles
        .filter((art, idx) => idx !== form.value.articles.indexOf(ligne) && art.nom)
        .map((art) => art.nom);

    const articlesArray = articles.value || [];
    ligne.suggestions = articlesArray.filter(
        (article) =>
            article && article.nom && article.nom.toLowerCase().includes(query.toLowerCase()) && !articlesDejaSelectionnes.includes(article.nom),
    );
}

function masquerSuggestions(ligne) {
    setTimeout(() => {
        ligne.suggestions = [];
    }, 200);
}

function choisirArticle(index, article) {
    if (!article || !article.id) {
        console.error('Article invalide sélectionné:', article);
        return;
    }

    const ligne = form.value.articles[index];
    ligne.article_id = article.id;
    ligne.nom = article.nom;
    ligne.categorie = article.categorie?.libelle || '';
    ligne.unite = article.unite || '';
    ligne.prix_unitaire = article.prix_vente_ht || 0;
    ligne.stock_actuel = article.stock_actuel;
    ligne.suggestions = [];
    ligne.stock_origine = null;
    ligne.stock_destination = null;

    console.log('✅ Article sélectionné:', article.nom, '- Prix:', ligne.prix_unitaire);

    // Charger les stocks par agence d'origine et de destination
    chargerStocksParAgencePourArticle(index);
}

// Fonction pour effacer l'article sélectionné
function clearSelectedArticle() {
    selectedArticle.value = null;
    form.value.article_id = '';
    form.value.categorie = '';
    form.value.unite = '';
    form.value.prix_unitaire = 0;
    articleSearch.value = '';
    showArticleDropdown.value = false;
}

// ========== FONCTIONS POUR L'AUTOCOMPLÉTION DES AGENCES ==========

// Fonction pour filtrer les agences d'origine
function filterAgencesOrigine() {
    const searchTerm = agenceOrigineSearch.value.toLowerCase();

    if (searchTerm.length === 0) {
        filteredAgencesOrigine.value = [];
        return;
    }

    const agences = getOrigineOptions();
    const filtered = agences.filter(
        (agence) =>
            agence.libelle.toLowerCase().includes(searchTerm) ||
            (agence.identifiant && agence.identifiant.toLowerCase().includes(searchTerm)) ||
            (agence.code && agence.code.toLowerCase().includes(searchTerm)),
    );

    // Trier par pertinence
    filtered.sort((a, b) => {
        const aLabel = a.libelle.toLowerCase();
        const bLabel = b.libelle.toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aLabel.startsWith(searchTerm);
        const bStartsWith = bLabel.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Ordre alphabétique
        return aLabel.localeCompare(bLabel);
    });

    filteredAgencesOrigine.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner une agence d'origine
function selectAgenceOrigine(agence) {
    selectedAgenceOrigine.value = agence;
    form.value.agence_origine = agence.id;
    agenceOrigineSearch.value = agence.libelle;
    showAgenceOrigineDropdown.value = false;

    // Recharger les stocks pour tous les articles sélectionnés
    if (form.value.articles && Array.isArray(form.value.articles)) {
        form.value.articles.forEach((ligne, index) => {
            if (ligne.article_id) {
                chargerStocksParAgencePourArticle(index);
            }
        });
    }
}

// Fonction pour effacer la sélection d'agence d'origine
function clearAgenceOrigine() {
    selectedAgenceOrigine.value = null;
    form.value.agence_origine = '';
    agenceOrigineSearch.value = '';
    showAgenceOrigineDropdown.value = false;
}

// Fonction pour gérer le blur de l'agence d'origine
function handleBlurAgenceOrigine() {
    setTimeout(() => {
        showAgenceOrigineDropdown.value = false;
    }, 150);
}

// Fonction pour filtrer les agences de destination
function filterAgencesDestination() {
    const searchTerm = agenceDestinationSearch.value.toLowerCase();

    if (searchTerm.length === 0) {
        filteredAgencesDestination.value = [];
        return;
    }

    const agences = getDestinationOptions();
    const filtered = agences.filter(
        (agence) =>
            agence.libelle.toLowerCase().includes(searchTerm) ||
            (agence.identifiant && agence.identifiant.toLowerCase().includes(searchTerm)) ||
            (agence.code && agence.code.toLowerCase().includes(searchTerm)),
    );

    // Trier par pertinence
    filtered.sort((a, b) => {
        const aLabel = a.libelle.toLowerCase();
        const bLabel = b.libelle.toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aLabel.startsWith(searchTerm);
        const bStartsWith = bLabel.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Ordre alphabétique
        return aLabel.localeCompare(bLabel);
    });

    filteredAgencesDestination.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner une agence de destination
function selectAgenceDestination(agence) {
    selectedAgenceDestination.value = agence;
    form.value.agence_destination = agence.id;
    agenceDestinationSearch.value = agence.libelle;
    showAgenceDestinationDropdown.value = false;

    // Recharger les stocks pour tous les articles sélectionnés
    if (form.value.articles && Array.isArray(form.value.articles)) {
        form.value.articles.forEach((ligne, index) => {
            if (ligne.article_id) {
                chargerStocksParAgencePourArticle(index);
            }
        });
    }
}

// Fonction pour effacer la sélection d'agence de destination
function clearAgenceDestination() {
    selectedAgenceDestination.value = null;
    form.value.agence_destination = '';
    agenceDestinationSearch.value = '';
    showAgenceDestinationDropdown.value = false;
}

// Fonction pour gérer le blur de l'agence de destination
function handleBlurAgenceDestination() {
    setTimeout(() => {
        showAgenceDestinationDropdown.value = false;
    }, 150);
}

// ========== FIN FONCTIONS AUTOCOMPLÉTION AGENCES ==========

// Watch pour synchroniser avec l'ancien système
watch(
    () => form.value.article_id,
    (val) => {
        const articlesValides = articlesFiltres.value;
        const selected = articlesValides.find((a) => a.id === val);
        if (selected) {
            form.value.categorie = selected.categorie?.libelle || '';
            form.value.unite = selected.unite || '';

            // Pour les corrections d'inventaire, remplir automatiquement le stock théorique
            if (form.value.motif === "Correction d'Inventaire") {
                // Le stock théorique doit toujours être le stock de la table articles
                form.value.stock_theorique = selected.stock_actuel || 0;
            }
        } else {
            form.value.categorie = '';
            form.value.unite = '';
        }
    },
);

// Watch pour réinitialiser les données quand le motif change
watch(
    () => form.value.motif,
    () => {
        // Note: Les variables de production ne sont plus utilisées
        // selectedProduction, productionSearch, filteredProductions ont été supprimées
        // car le système de production n'est plus utilisé pour les entrées en stock
    },
);

// Watch pour réinitialiser articlesDepot quand le motif change
watch(
    () => form.value.motif,
    (newMotif) => {
        // Si le motif n'est plus Approvisionnement, vider articlesDepot
        if (newMotif !== 'Approvisionnement') {
            articlesDepot.value = [];
        }
        // Si on passe à Approvisionnement et qu'un dépôt est déjà sélectionné, charger les articles
        else if (form.value.agence_origine) {
            chargerArticlesDepot(form.value.agence_origine);
        }
    },
);

// Watch pour charger les articles du dépôt d'origine pour Approvisionnement
watch(
    () => form.value.agence_origine,
    (agenceOrigineId) => {
        if (form.value.motif === 'Approvisionnement' && agenceOrigineId) {
            chargerArticlesDepot(agenceOrigineId);
        } else {
            articlesDepot.value = [];
        }
    },
);

// Watch pour charger le stock par agence quand l'article ou l'agence change
watch(
    [() => form.value.article_id, () => form.value.agence_destination, () => form.value.agence_origine, () => form.value.entrepot_id],
    ([articleId, agenceDestinationId, agenceOrigineId, entrepotId]) => {
        // Pour Approvisionnement : utiliser agence_origine (dépôt d'origine)
        if (form.value.motif === 'Approvisionnement' && articleId && agenceOrigineId) {
            chargerStockParAgence(articleId, agenceOrigineId);
        }
        // Pour Transfert Interne : utiliser agence_origine (source)
        else if (form.value.motif === 'Transfert Interne' && articleId && agenceOrigineId) {
            chargerStockParAgence(articleId, agenceOrigineId);
        }
        // Pour les autres motifs avec entrepôt unique : utiliser entrepot_id
        else if (form.value.motif !== 'Approvisionnement' && form.value.typeDestination === 'entrepot' && articleId && entrepotId) {
            chargerStockParAgence(articleId, entrepotId);
        }
        // Pour les autres motifs avec agence de destination sélectionnée
        else if (articleId && agenceDestinationId) {
            chargerStockParAgence(articleId, agenceDestinationId);
        }

        // Recharger les stocks pour tous les articles sélectionnés
        if (form.value.articles && Array.isArray(form.value.articles)) {
            form.value.articles.forEach((ligne, index) => {
                if (ligne.article_id) {
                    chargerStocksParAgencePourArticle(index);
                }
            });
        }
    },
);

// Watch pour ajuster les répartitions quand la quantité totale change
watch(
    () => form.value.quantite,
    (newQuantite) => {
        if (form.value.typeDestination === 'agences' && form.value.repartitionAgences.length > 0) {
            // Si la nouvelle quantité est inférieure au total actuel, ajuster
            if (newQuantite < totalRepartition.value) {
                validerQuantitesRepartition();
            }
            calculerTotalRepartition();
        }
    },
);

// Watch pour recharger les stocks quand l'entrepôt de destination change
watch(
    () => form.value.entrepot_id,
    () => {
        // Recharger les stocks pour tous les articles sélectionnés
        if (form.value.articles && Array.isArray(form.value.articles)) {
            form.value.articles.forEach((ligne, index) => {
                if (ligne.article_id) {
                    chargerStocksParAgencePourArticle(index);
                }
            });
        }
    },
);

// Watch pour recharger les stocks quand le type de destination change
watch(
    () => form.value.typeDestination,
    () => {
        // Recharger les stocks pour tous les articles sélectionnés
        if (form.value.articles && Array.isArray(form.value.articles)) {
            form.value.articles.forEach((ligne, index) => {
                if (ligne.article_id) {
                    chargerStocksParAgencePourArticle(index);
                }
            });
        }
    },
);

// Fonction pour valider la quantité en temps réel
function validateQuantite() {
    // Vérifier que la quantité n'est pas vide
    if (!form.value.quantite || form.value.quantite === '') {
        return;
    }

    // Pour Approvisionnement et Transfert Interne : valider selon le stock du dépôt d'origine
    if ((form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne') && selectedArticle.value) {
        const stockDisponible = stockParAgence.value || 0;

        if (form.value.quantite > stockDisponible) {
            // Bloquer la saisie en remettant la valeur maximale autorisée
            form.value.quantite = stockDisponible;
            // Afficher un message d'alerte
            alert(
                `⚠️ La quantité ne peut pas dépasser le stock disponible dans le dépôt d'origine (${stockDisponible} ${selectedArticle.value.unite})`,
            );
        }
    }
}

function fetchEntrees() {
    axiosInstance
        .get('/entrees-stock')
        .then((res) => {
            // Le contrôleur retourne maintenant un tableau direct
            if (res.data && Array.isArray(res.data)) {
                entrees.value = res.data;
            } else if (res.data && res.data.data && Array.isArray(res.data.data)) {
                // Gérer les réponses paginées au cas où (rétrocompatibilité)
                entrees.value = res.data.data;
            } else {
                entrees.value = [];
            }
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des entrées:', error);
            entrees.value = []; // S'assurer que entrees.value reste un tableau
            if (window.$toast) {
                window.$toast.error('Erreur lors du chargement des entrées en stock');
            }
        });
}

function fetchMatieresPremieres() {
    axiosInstance
        .get('/matieres-premieres')
        .then((res) => (matieresPremieres.value = res.data))
        .catch((err) => {
            console.log('Erreur lors du chargement des matières premières:', err);
            matieresPremieres.value = [];
        });
}

function fetchMarchandises() {
    axiosInstance
        .get('/marchandises')
        .then((res) => (marchandises.value = res.data))
        .catch((err) => {
            console.log('Erreur lors du chargement des marchandises:', err);
            marchandises.value = [];
        });
}

function saveEntree() {
    // Validation : au moins un article
    if (!form.value.articles || form.value.articles.length === 0) {
        alert('❌ Erreur : Veuillez ajouter au moins un article');
        return;
    }

    // Validation de chaque article
    for (let i = 0; i < form.value.articles.length; i++) {
        const article = form.value.articles[i];
        if (!article.article_id) {
            alert(`❌ Erreur : Veuillez sélectionner l'article ${i + 1}`);
            return;
        }
        if (!article.quantite || article.quantite <= 0) {
            alert(`❌ Erreur : Veuillez saisir une quantité valide pour l'article ${i + 1}`);
            return;
        }
    }

    // Validation des champs obligatoires selon le motif
    if (form.value.motif === 'Approvisionnement') {
        if (!form.value.type_approvisionnement) {
            alert("❌ Erreur : Veuillez sélectionner le type d'approvisionnement");
            return;
        }
        if (!form.value.agence_origine) {
            alert("❌ Erreur : Veuillez sélectionner l'origine");
            return;
        }
        if (!form.value.agence_destination) {
            alert('❌ Erreur : Veuillez sélectionner la destination');
            return;
        }
        if (!form.value.responsable_approvisionnement) {
            alert('❌ Erreur : Veuillez saisir le nom du responsable');
            return;
        }
    } else if (form.value.motif === 'Autre') {
        if (!form.value.detail_motif) {
            alert('❌ Erreur : Veuillez remplir le détail du motif pour le type "Autre"');
            return;
        }
    }

    // Validation du type de destination (sauf pour Approvisionnement et Transfert Interne)
    if (form.value.motif !== 'Approvisionnement' && form.value.motif !== 'Transfert Interne' && !form.value.typeDestination) {
        alert('❌ Erreur : Veuillez choisir le type de destination (Entrepôt unique ou Répartition par agences)');
        return;
    }

    // Validation de la répartition par agences
    if (form.value.typeDestination === 'agences') {
        if (form.value.repartitionAgences.length === 0) {
            alert('❌ Erreur : Veuillez ajouter au moins une agence pour la répartition');
            return;
        }

        // Vérifier que toutes les répartitions ont une agence et une quantité
        for (let i = 0; i < form.value.repartitionAgences.length; i++) {
            const repartition = form.value.repartitionAgences[i];
            if (!repartition.agence_id) {
                alert(`❌ Erreur : Veuillez sélectionner une agence pour la répartition ${i + 1}`);
                return;
            }
            if (!repartition.quantite || repartition.quantite <= 0) {
                alert(`❌ Erreur : Veuillez saisir une quantité valide pour la répartition ${i + 1}`);
                return;
            }
        }

        // Vérifier que le total correspond à la quantité totale
        if (totalRepartition.value !== form.value.quantite) {
            alert(
                `❌ Erreur : Le total de la répartition (${totalRepartition.value}) doit être exactement égal à la quantité totale (${form.value.quantite})`,
            );
            return;
        }

        // Vérifier qu'aucune répartition ne dépasse sa limite
        for (let i = 0; i < form.value.repartitionAgences.length; i++) {
            const repartition = form.value.repartitionAgences[i];
            const maxQuantite = getMaxQuantitePourRepartition(i);
            if (repartition.quantite > maxQuantite) {
                alert(`❌ Erreur : La quantité pour la répartition ${i + 1} (${repartition.quantite}) dépasse la limite autorisée (${maxQuantite})`);
                return;
            }
        }
    } else if (form.value.typeDestination === 'entrepot') {
        if (!form.value.entrepot_id) {
            alert('❌ Erreur : Veuillez sélectionner un entrepôt');
            return;
        }
    }

    // Afficher un résumé des informations avant l'enregistrement
    const resume = genererResumeEntree();
    if (!confirm(`📋 Résumé de l'entrée en stock :\n\n${resume}\n\nConfirmer l'enregistrement ?`)) {
        return;
    }

    // Validation de la quantité selon le motif - Pour Approvisionnement, vérifier le stock du dépôt d'origine
    if (selectedArticle.value && form.value.motif === 'Approvisionnement') {
        // Utiliser le stock du dépôt d'origine (stockParAgence)
        const stockDisponible = stockParAgence.value || 0;

        if (form.value.quantite > stockDisponible) {
            alert(
                `❌ Erreur : La quantité saisie (${form.value.quantite}) ne peut pas être supérieure au stock disponible dans le dépôt d'origine (${stockDisponible} ${selectedArticle.value.unite})`,
            );
            return;
        }
    }
    // Pour les autres motifs (Achat Fournisseur, Retour Client, Correction d'Inventaire) :
    // pas de limitation de quantité

    // Restructurer les données pour correspondre à la structure attendue par le backend
    const dataToSend = {
        numero: form.value.numero,
        date_entree: form.value.date,
        motif: form.value.motif,
        type_document: form.value.type_document,
        document_source: form.value.document_source,
        entrepot_id:
            form.value.motif === 'Approvisionnement'
                ? form.value.agence_destination
                : form.value.motif === 'Transfert Interne'
                  ? form.value.agence_destination
                  : form.value.typeDestination === 'entrepot'
                    ? form.value.entrepot_id
                    : form.value.repartitionAgences[0]?.agence_id || form.value.entrepot_id || entrepotsFiltres.value[0]?.id,
        agence_id: form.value.agence_id,
        commentaire: form.value.commentaire,
        // Type de destination
        type_destination: form.value.typeDestination,
        // Champs spécifiques selon le motif
        ...(form.value.motif === 'Approvisionnement' && {
            type_approvisionnement: form.value.type_approvisionnement,
            agence_origine: form.value.agence_origine,
            agence_destination: form.value.agence_destination,
            responsable_approvisionnement: form.value.responsable_approvisionnement,
        }),
        ...(form.value.motif === 'Transfert Interne' && {
            agence_origine: form.value.agence_origine,
            agence_destination: form.value.agence_destination,
            // Mapping vers les anciens champs pour compatibilité backend
            agence_source: form.value.agence_origine,
            responsable_transfert: form.value.responsable_transfert,
            date_transfert: form.value.date_transfert,
        }),
        ...(form.value.motif === 'Retour Client' && {
            numero_facture: form.value.numero_facture,
            date_facture: form.value.date_facture,
            quantite_retournee: form.value.quantite_retournee,
            prix_unitaire_retour: form.value.prix_unitaire_retour,
            motif_retour: form.value.motif_retour,
        }),
        ...(form.value.motif === 'Autre' && {
            detail_motif: form.value.detail_motif,
            type_entree: form.value.type_entree,
            source_autre: form.value.source_autre,
        }),
        // Répartition par agences
        ...(form.value.typeDestination === 'agences' && {
            repartition_agences: form.value.repartitionAgences,
        }),
        lignes: form.value.articles.flatMap((article) => {
            // Calculer la quantité en pièces
            const multiplicateur = article.multiplicateur || (article.type_saisie === 'pack' ? 24 : 1);
            const quantiteEnPieces = article.type_saisie === 'pack' ? parseFloat(article.quantite) * multiplicateur : parseFloat(article.quantite);

            // Si c'est un entrepôt unique ou motifs spéciaux
            if (form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne' || form.value.typeDestination === 'entrepot') {
                return [
                    {
                        article_id: article.article_id,
                        categorie_id: null,
                        quantite: quantiteEnPieces,
                        unite: article.unite,
                        prix_achat: article.prix_unitaire,
                        date_peremption: article.date_peremption || null,
                        production_id: null,
                        entrepot_id:
                            form.value.motif === 'Approvisionnement'
                                ? form.value.agence_destination
                                : form.value.motif === 'Transfert Interne'
                                  ? form.value.agence_destination
                                  : form.value.entrepot_id,
                    },
                ];
            }
            // Si c'est une répartition par agences
            else if (form.value.typeDestination === 'agences') {
                const multiplicateur = article.multiplicateur || (article.type_saisie === 'pack' ? 24 : 1);
                return form.value.repartitionAgences.map((repartition) => ({
                    article_id: article.article_id,
                    categorie_id: null,
                    quantite: parseFloat(repartition.quantite) * (article.type_saisie === 'pack' ? multiplicateur : 1),
                    unite: article.unite,
                    prix_achat: article.prix_unitaire,
                    date_peremption: article.date_peremption || null,
                    entrepot_id: repartition.agence_id,
                    production_id: null,
                }));
            }
            return [];
        }),
    };

    // Debug pour voir les données envoyées
    console.log('Données envoyées:', dataToSend);
    console.log('Articles à enregistrer:', form.value.articles.length);
    console.log('Lignes envoyées:', dataToSend.lignes);
    console.log('JSON des lignes:', JSON.stringify(dataToSend.lignes));

    const request = editedEntree.value
        ? axiosInstance.put(`/entrees-stock/${editedEntree.value.id}`, dataToSend)
        : axiosInstance.post('/entrees-stock', dataToSend);

    request
        .then(() => {
            fetchEntrees();
            closeForm();
        })
        .catch((e) => {
            console.error('Erreur lors de la sauvegarde:', e.response?.data || e.message);
            // Afficher les erreurs de validation si disponibles
            if (e.response?.data?.errors) {
                alert('Erreurs de validation: ' + JSON.stringify(e.response.data.errors));
            }
        });
}

function editEntree(entree) {
    editedEntree.value = entree;
    // Si l'entrée a des lignes, prendre la première ligne pour remplir le formulaire
    if (entree.lignes && entree.lignes.length > 0) {
        const ligne = entree.lignes[0];
        const article = articles.value.find((a) => a.id === ligne.article_id);

        // Debug pour voir les lignes
        console.log("Lignes de l'entrée:", entree.lignes);

        // Déterminer le type de destination basé sur les lignes
        const entrepotIds = entree.lignes.map((l) => l.entrepot_id).filter((id) => id !== null && id !== undefined);
        const uniqueEntrepotIds = [...new Set(entrepotIds)];
        const hasMultipleEntrepots = uniqueEntrepotIds.length > 1;
        const typeDestination = hasMultipleEntrepots ? 'agences' : 'entrepot';

        console.log('Entrepot IDs:', entrepotIds);
        console.log('Unique Entrepot IDs:', uniqueEntrepotIds);
        console.log('Has multiple entrepots:', hasMultipleEntrepots);
        console.log('Type destination:', typeDestination);

        // Préparer la répartition des agences si nécessaire
        let repartitionAgences = [];
        if (typeDestination === 'agences') {
            repartitionAgences = entree.lignes.map((l) => ({
                agence_id: l.entrepot_id,
                quantite: l.quantite,
            }));
            console.log('Répartition agences:', repartitionAgences);
        }

        // Fonction helper pour convertir les dates au format yyyy-MM-dd
        const formatDateForInput = (dateString) => {
            if (!dateString) return '';
            // Si c'est déjà au format yyyy-MM-dd, retourner tel quel
            if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) return dateString;
            // Sinon, convertir depuis ISO format
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return '';
            return date.toISOString().split('T')[0];
        };

        form.value = {
            numero: entree.numero,
            date: formatDateForInput(entree.date_entree),
            motif: entree.motif,
            type_document: entree.type_document || '',
            document_source: entree.document_source,
            entrepot_id: entree.entrepot_id,
            agence_id: entree.agence_id,
            commentaire: entree.commentaire,
            typeDestination: typeDestination,
            repartitionAgences: repartitionAgences,
            article_id: ligne.article_id,
            categorie: article?.categorie?.libelle || '',
            quantite: typeDestination === 'agences' ? entree.lignes.reduce((sum, l) => sum + l.quantite, 0) : ligne.quantite,
            unite: ligne.unite,
            prix_unitaire: ligne.prix_achat || article?.prix_vente_ht || 0,
            date_peremption: formatDateForInput(ligne.date_peremption),
            // Champs spécifiques selon le motif
            type_approvisionnement: entree.type_approvisionnement || '',
            agence_origine: entree.agence_origine || '',
            agence_destination: entree.agence_destination || '',
            responsable_approvisionnement: entree.responsable_approvisionnement || '',
            // Champs spécifiques pour Transfert Interne
            responsable_transfert: entree.responsable_transfert || '',
            date_transfert: formatDateForInput(entree.date_transfert),
            // Champs obsolètes supprimés - remplacés par agence_origine et agence_destination
            numero_facture: entree.numero_facture || '',
            date_facture: formatDateForInput(entree.date_facture),
            quantite_retournee: entree.quantite_retournee || 0,
            prix_unitaire_retour: entree.prix_unitaire_retour || 0,
            motif_retour: entree.motif_retour || '',
            detail_motif: entree.detail_motif || '',
            type_entree: entree.type_entree || '',
            source_autre: entree.source_autre || '',
            production_id: entree.production_id || '',
        };

        // Initialiser form.value.articles avec les lignes de l'entrée
        form.value.articles = entree.lignes.map((ligneItem) => {
            const articleItem = articles.value.find((a) => a.id === ligneItem.article_id);
            return {
                nom: articleItem?.nom || '',
                article_id: ligneItem.article_id,
                categorie: articleItem?.categorie?.libelle || '',
                quantite: ligneItem.quantite,
                type_saisie: 'piece', // Par défaut en pièce
                multiplicateur: 1, // Par défaut 1 pour pièce
                unite: ligneItem.unite || '',
                prix_unitaire: ligneItem.prix_achat || articleItem?.prix_vente_ht || 0,
                date_peremption: formatDateForInput(ligneItem.date_peremption),
                stock_actuel: articleItem?.stock_actuel,
                stock_origine: null,
                stock_destination: null,
                suggestions: [],
            };
        });

        // Mettre à jour la sélection d'article
        if (article) {
            selectedArticle.value = article;
            articleSearch.value = article.nom;
        }

        // Note: Les productions ne sont plus utilisées pour l'approvisionnement
    } else {
        // Fallback si pas de lignes
        form.value = { ...entree };
        // S'assurer que articles est un tableau
        if (!form.value.articles) {
            form.value.articles = [];
        }
    }
}

function confirmDelete(id) {
    if (confirm('Supprimer cette entrée ?')) {
        axiosInstance.delete(`/entrees-stock/${id}`).then(fetchEntrees);
    }
}

// Fonction pour obtenir le label du statut
function getStatutLabel(statut) {
    const labels = {
        en_attente: 'En attente',
        validee: 'Validée',
        rejetee: 'Rejetée',
    };
    return labels[statut] || statut;
}

// Fonction pour compter le nombre d'articles différents dans une entrée
function getNombreArticlesDifferents(lignes) {
    if (!lignes || lignes.length === 0) return 0;
    const articleIds = new Set(lignes.map((ligne) => ligne.article_id));
    return articleIds.size;
}

// Fonction pour regrouper les lignes par article et calculer les quantités totales
function getArticlesGroupes(lignes) {
    if (!lignes || lignes.length === 0) return [];

    const articlesMap = new Map();

    lignes.forEach((ligne) => {
        const articleId = ligne.article_id;
        const articleNom = ligne.article?.nom || 'Article sans nom';

        if (articlesMap.has(articleId)) {
            // Article déjà existant, on additionne la quantité
            articlesMap.get(articleId).quantite_totale += ligne.quantite;
        } else {
            // Nouvel article
            articlesMap.set(articleId, {
                article_id: articleId,
                nom: articleNom,
                quantite_totale: ligne.quantite,
            });
        }
    });

    return Array.from(articlesMap.values());
}

// Fonction pour obtenir le libellé d'une agence par son ID
function getAgenceLibelle(agenceId) {
    const agence = entrepotsFiltres.value.find((a) => a.id === agenceId);
    return agence ? agence.libelle : `Agence ${agenceId}`;
}

// Fonction pour formater une date
function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

// Fonction pour valider une entrée
function validerEntree(entree) {
    if (confirm(`Valider l'entrée ${entree?.numero || entree.id} ? Cette action mettra à jour le stock des articles.`)) {
        axiosInstance
            .post(`/entrees-stock/${entree.id}/valider`)
            .then((response) => {
                alert('Entrée validée avec succès !');
                fetchEntrees();
            })
            .catch((error) => {
                alert('Erreur lors de la validation : ' + (error.response?.data?.error || error.message));
            });
    }
}

// Fonction pour ouvrir le modal de rejet
function rejeterEntree(entree) {
    entreeARejeter.value = entree;
    motifRejet.value = '';
    showRejetModal.value = true;
}

// Fonction pour confirmer le rejet
function confirmerRejet() {
    if (!motifRejet.value.trim()) {
        alert('Veuillez indiquer un motif de rejet');
        return;
    }

    axiosInstance
        .post(`/entrees-stock/${entreeARejeter.value.id}/rejeter`, {
            motif_rejet: motifRejet.value,
        })
        .then((response) => {
            alert('Entrée rejetée avec succès !');
            showRejetModal.value = false;
            entreeARejeter.value = null;
            motifRejet.value = '';
            fetchEntrees();
        })
        .catch((error) => {
            alert('Erreur lors du rejet : ' + (error.response?.data?.error || error.message));
        });
}

// Fonction pour afficher le motif de rejet
function showMotifRejet(entree) {
    entreeMotif.value = entree;
    showMotifModal.value = true;
}

const imprimerDetails = () => {
    if (!editedEntree.value || !editedEntree.value.id) {
        if (window.$toast) {
            window.$toast.error('Aucune entrée sélectionnée');
        }
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet pour téléchargement
    const url = getDownloadUrl(`/entrees-stock/${editedEntree.value.id}/pdf`);
    window.open(url, '_blank');
};

const imprimerDetailsFromModal = (entree) => {
    const entreeToPrint = entree || selectedEntreeForDetails.value;
    if (!entreeToPrint || !entreeToPrint.id) {
        if (window.$toast) {
            window.$toast.error('Aucune entrée sélectionnée');
        }
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet pour téléchargement
    const url = getDownloadUrl(`/entrees-stock/${entreeToPrint.id}/pdf`);
    window.open(url, '_blank');
};

function closeForm() {
    editedEntree.value = null;
    showAdd.value = false;
    form.value = {
        numero: '',
        date: '',
        motif: '',
        type_document: '',
        document_source: '',
        entrepot_id: '',
        agence_id: '',
        commentaire: '',
        article_id: '',
        categorie: '',
        quantite: '',
        unite: '',
        prix_unitaire: 0,
        date_peremption: '',
        // Type de destination
        typeDestination: '',
        // Champs spécifiques pour Approvisionnement
        type_approvisionnement: '',
        agence_origine: '',
        agence_destination: '',
        responsable_approvisionnement: '',
        // Champs spécifiques pour Transfert Interne
        responsable_transfert: '',
        date_transfert: '',
        // Champs obsolètes supprimés - remplacés par agence_origine et agence_destination
        // Champs spécifiques pour Retour Client
        numero_facture: '',
        date_facture: '',
        quantite_retournee: '',
        prix_unitaire_retour: 0,
        motif_retour: '',
        // Champs spécifiques pour Autre
        detail_motif: '',
        type_entree: '',
        source_autre: '',
        // Répartition par agences
        repartitionAgences: [],
        // Champ pour l'approvisionnement
        production_id: '',
    };
    // Réinitialiser la recherche d'articles
    articleSearch.value = '';
    selectedArticle.value = null;
    filteredArticles.value = [];
    showArticleDropdown.value = false;
    // Réinitialiser la recherche d'agences
    agenceOrigineSearch.value = '';
    selectedAgenceOrigine.value = null;
    filteredAgencesOrigine.value = [];
    showAgenceOrigineDropdown.value = false;
    agenceDestinationSearch.value = '';
    selectedAgenceDestination.value = null;
    filteredAgencesDestination.value = [];
    showAgenceDestinationDropdown.value = false;
    // Note: Les productions ne sont plus utilisées
    // Réinitialiser le total de répartition
    totalRepartition.value = 0;
}

// Fonction pour initialiser le formulaire avec les valeurs par défaut
function initForm() {
    // Générer le numéro via l'API avec le nouveau format
    axios
        .get('/entrees-stock/generer-numero', {
            params: {
                type_document: 'BE', // BE par défaut pour Achat Fournisseur
            },
        })
        .then((res) => {
            form.value = {
                numero: res.data.numero,
                date: new Date().toISOString().split('T')[0], // Date d'aujourd'hui
                motif: '',
                type_document: 'BE', // BE par défaut pour Achat Fournisseur
                document_source: '',
                entrepot_id: '',
                agence_id: '',
                commentaire: '',
                // Type de destination
                typeDestination: '',
                // Champs spécifiques pour Approvisionnement
                type_approvisionnement: 'depot_principal', // Par défaut : approvisionner un dépôt principal
                agence_origine: '',
                agence_destination: '',
                responsable_approvisionnement: '',
                // Champs spécifiques pour Retour Client
                numero_facture: '',
                date_facture: '',
                motif_retour: '',
                // Champs spécifiques pour Autre
                detail_motif: '',
                type_entree: '',
                source_autre: '',
                // Répartition par agences
                repartitionAgences: [],
                // Support multi-articles
                articles: [],
            };

            // Ajouter un premier article par défaut
            addArticle();

            // Afficher les détails du numéro généré dans la console pour debug
            if (res.data.details) {
                console.log('Numéro généré:', res.data.numero);
                console.log('Détails:', res.data.details);
            }

            // Réinitialiser les variables liées aux articles
            articlesDepot.value = [];
            selectedArticle.value = null;
            articleSearch.value = '';
            // Réinitialiser les variables liées aux agences
            agenceOrigineSearch.value = '';
            selectedAgenceOrigine.value = null;
            filteredAgencesOrigine.value = [];
            showAgenceOrigineDropdown.value = false;
            agenceDestinationSearch.value = '';
            selectedAgenceDestination.value = null;
            filteredAgencesDestination.value = [];
            showAgenceDestinationDropdown.value = false;
            // Réinitialiser le type de saisie à "pièce" par défaut
            typeSaisie.value = 'piece';
        })
        .catch((err) => {
            console.error('Erreur lors de la génération du numéro:', err);

            // Vérifier si c'est une erreur d'authentification
            if (err.response && err.response.status === 401) {
                console.warn("Erreur d'authentification détectée. Génération locale du numéro.");
                // Optionnel : rediriger vers la page de connexion après un délai
                setTimeout(() => {
                    if (confirm('Votre session a expiré. Voulez-vous vous reconnecter ?')) {
                        redirectTo('/login');
                    }
                }, 3000);
            }

            // Fallback avec génération locale
            form.value = {
                numero: genererNumeroEntree('BE'), // Bon d'Entrée par défaut
                date: new Date().toISOString().split('T')[0], // Date d'aujourd'hui
                motif: '',
                type_document: 'BE',
                document_source: '',
                entrepot_id: '',
                agence_id: '',
                commentaire: '',
                article_id: '',
                categorie: '',
                quantite: '',
                unite: '',
                prix_unitaire: 0,
                date_peremption: '',
                // Type de destination
                typeDestination: '',
                // Champs spécifiques pour Approvisionnement
                type_approvisionnement: 'depot_principal', // Par défaut : approvisionner un dépôt principal
                agence_origine: '',
                agence_destination: '',
                responsable_approvisionnement: '',
                // Champs obsolètes supprimés - remplacés par agence_origine et agence_destination
                // Champs spécifiques pour Retour Client
                numero_facture: '',
                date_facture: '',
                quantite_retournee: '',
                prix_unitaire_retour: 0,
                motif_retour: '',
                // Champs spécifiques pour Autre
                detail_motif: '',
                type_entree: '',
                source_autre: '',
                // Répartition par agences
                repartitionAgences: [],
                // Note: production_id n'est plus utilisé
            };

            // Réinitialiser les variables liées aux articles
            articlesDepot.value = [];
            selectedArticle.value = null;
            articleSearch.value = '';
        });
}

// Fonction pour gérer le changement de type de destination
function onTypeDestinationChange() {
    if (form.value.typeDestination === 'agences') {
        // Initialiser avec une première répartition
        if (form.value.repartitionAgences.length === 0) {
            ajouterRepartition();
        }
    } else {
        // Réinitialiser la répartition si on passe à entrepôt unique
        form.value.repartitionAgences = [];
        totalRepartition.value = 0;
    }

    // Recharger les stocks pour tous les articles sélectionnés
    if (form.value.articles && Array.isArray(form.value.articles)) {
        form.value.articles.forEach((ligne, index) => {
            if (ligne.article_id) {
                chargerStocksParAgencePourArticle(index);
            }
        });
    }
}

// Fonction pour ajouter une répartition d'agence
function ajouterRepartition() {
    form.value.repartitionAgences.push({
        agence_id: '',
        quantite: '',
    });
}

// Fonction pour supprimer une répartition d'agence
function supprimerRepartition(index) {
    form.value.repartitionAgences.splice(index, 1);
    calculerTotalRepartition();
}

// Fonction pour calculer le total de la répartition
function calculerTotalRepartition() {
    totalRepartition.value = form.value.repartitionAgences.reduce((total, repartition) => {
        return total + (parseFloat(repartition.quantite) || 0);
    }, 0);
}

// Fonction pour obtenir la quantité maximale autorisée pour une répartition
function getMaxQuantitePourRepartition(index) {
    const quantiteTotale = form.value.quantite || 0;
    const quantiteActuelle = form.value.repartitionAgences[index]?.quantite || 0;

    // Calculer le total des autres répartitions (sans celle-ci)
    const totalAutres = form.value.repartitionAgences.reduce((total, repartition, i) => {
        if (i !== index) {
            return total + (parseFloat(repartition.quantite) || 0);
        }
        return total;
    }, 0);

    // La quantité maximale = quantité totale - total des autres répartitions
    return quantiteTotale - totalAutres;
}

// Fonction pour valider automatiquement les quantités
function validerQuantitesRepartition() {
    form.value.repartitionAgences.forEach((repartition, index) => {
        const maxQuantite = getMaxQuantitePourRepartition(index);
        if (repartition.quantite > maxQuantite) {
            // Corriger automatiquement la quantité
            repartition.quantite = maxQuantite;
        }
    });
    calculerTotalRepartition();
}

// Fonction pour répartir automatiquement la quantité totale
function repartirAutomatiquement() {
    if (form.value.repartitionAgences.length === 0 || form.value.quantite <= 0) {
        return;
    }

    const quantiteTotale = form.value.quantite;
    const nombreAgences = form.value.repartitionAgences.length;
    const quantiteParAgence = Math.floor(quantiteTotale / nombreAgences);
    const reste = quantiteTotale % nombreAgences;

    // Répartir équitablement
    form.value.repartitionAgences.forEach((repartition, index) => {
        if (index < reste) {
            // Les premières agences reçoivent une unité supplémentaire
            repartition.quantite = quantiteParAgence + 1;
        } else {
            repartition.quantite = quantiteParAgence;
        }
    });

    calculerTotalRepartition();
}

// Fonction pour déterminer si un article est une matière première
function isMatierePremiere(article) {
    if (!article) return false;

    // Vérifier d'abord les liens directs
    if (article.source_sync === 'mp' || article.matiere_premiere_id) {
        return true;
    }

    // Vérifier si l'article a une catégorie MP
    const categorieLibelle = (article.categorie?.libelle || '').toLowerCase();
    if (categorieLibelle.includes('mp') || categorieLibelle.includes('matière première') || categorieLibelle.includes('matiere premiere')) {
        return true;
    }

    // Vérifier le nom et le code
    if (article.nom?.toLowerCase().includes('mp') || article.code?.toLowerCase().includes('mp')) {
        return true;
    }

    // Vérifier si l'article existe dans la liste des matières premières
    const mpExists = matieresPremieres.value.some(
        (mp) => mp.nom?.toLowerCase() === article.nom?.toLowerCase() || mp.code?.toLowerCase() === article.code?.toLowerCase(),
    );

    return mpExists;
}

// Fonction pour déterminer si un article est une marchandise
function isMarchandise(article) {
    if (!article) return false;

    // Vérifier d'abord les liens directs
    if (article.source_sync === 'marchandise' || article.marchandise_id) {
        return true;
    }

    // Vérifier si l'article a une catégorie marchandise
    if (
        article.categorie?.libelle?.toLowerCase().includes('marchandise') ||
        article.categorie?.libelle?.toLowerCase().includes('produit fini') ||
        article.categorie?.libelle?.toLowerCase().includes('produit')
    ) {
        return true;
    }

    // Vérifier le nom et le code
    if (article.nom?.toLowerCase().includes('marchandise') || article.code?.toLowerCase().includes('MCH')) {
        return true;
    }

    // Vérifier si l'article existe dans la liste des marchandises
    const marchandiseExists = marchandises.value.some(
        (m) => m.libelle?.toLowerCase() === article.nom?.toLowerCase() || m.code?.toLowerCase() === article.code?.toLowerCase(),
    );

    return marchandiseExists;
}

// Fonction pour obtenir le type d'article
function getArticleType(article) {
    if (isMatierePremiere(article)) {
        return 'Matière Première';
    } else if (isMarchandise(article)) {
        return 'Marchandise';
    } else {
        return 'Article Standard';
    }
}

// Fonction pour obtenir la classe CSS selon le type d'article
function getArticleTypeClass(article) {
    if (isMatierePremiere(article)) {
        return 'bg-orange-100 text-orange-800';
    } else if (isMarchandise(article)) {
        return 'bg-green-100 text-green-800';
    } else {
        return 'bg-gray-100 text-gray-800';
    }
}

// Fonction pour obtenir le stock MP d'un article
function getStockMP(article) {
    if (!article) return 0;

    // Chercher dans les matières premières par plusieurs critères
    const mp = matieresPremieres.value.find((mp) => {
        // Correspondance par ID d'article (si l'article a un lien direct)
        if (article.matiere_premiere_id && mp.id === article.matiere_premiere_id) {
            return true;
        }
        // Correspondance par nom exact
        if (mp.nom && mp.nom.toLowerCase() === article.nom.toLowerCase()) {
            return true;
        }
        // Correspondance par code exact
        if (mp.code && mp.code.toLowerCase() === article.code.toLowerCase()) {
            return true;
        }
        // Correspondance par nom similaire (contient)
        if (mp.nom && article.nom && mp.nom.toLowerCase().includes(article.nom.toLowerCase())) {
            return true;
        }
        return false;
    });

    if (mp) {
        console.log('MP trouvée pour article:', article.nom, 'MP:', mp.nom, 'Stock:', mp.stock_actuel);
        return mp.stock_actuel || mp.quantite || 0;
    } else {
        console.log(
            'Aucune MP trouvée pour article:',
            article.nom,
            'MP disponibles:',
            matieresPremieres.value.map((m) => m.nom),
        );
        return 0;
    }
}

// Fonction pour obtenir le stock marchandise d'un article
function getStockMarchandise(article) {
    if (!article) return 0;

    // Chercher dans les marchandises par plusieurs critères
    const marchandise = marchandises.value.find((m) => {
        // Correspondance par ID de marchandise (si l'article a un lien direct)
        if (article.marchandise_id && m.id === article.marchandise_id) {
            return true;
        }
        // Correspondance par libellé exact
        if (m.libelle && m.libelle.toLowerCase() === article.nom.toLowerCase()) {
            return true;
        }
        // Correspondance par code exact
        if (m.code && m.code.toLowerCase() === article.code.toLowerCase()) {
            return true;
        }
        // Correspondance par libellé similaire (contient)
        if (m.libelle && article.nom && m.libelle.toLowerCase().includes(article.nom.toLowerCase())) {
            return true;
        }
        return false;
    });

    if (marchandise) {
        console.log('Marchandise trouvée pour article:', article.nom, 'Marchandise:', marchandise.libelle, 'Stock:', marchandise.stock_actuel);
        return marchandise.stock_actuel || marchandise.quantite || 0;
    } else {
        console.log(
            'Aucune marchandise trouvée pour article:',
            article.nom,
            'Marchandises disponibles:',
            marchandises.value.map((m) => m.libelle),
        );
        return 0;
    }
}

// Fonction pour charger les articles du dépôt d'origine avec leur stock
function chargerArticlesDepot(agenceId) {
    if (!agenceId) {
        articlesDepot.value = [];
        return;
    }

    console.log(`🔍 Chargement des articles du dépôt ${agenceId}...`);

    // Appel API pour récupérer les articles avec stock dans l'agence
    axios
        .get(`/stock-par-agence/${agenceId}/articles`)
        .then((response) => {
            // L'API retourne directement les articles avec leur stock_actuel
            articlesDepot.value = (response.data || [])
                .filter((item) => item.stock_actuel > 0)
                .map((item) => {
                    // Normaliser la structure de la catégorie
                    if (item.categorie && item.categorie.nom && !item.categorie.libelle) {
                        item.categorie.libelle = item.categorie.nom;
                    }
                    return {
                        ...item,
                        stock_disponible_depot: item.stock_actuel, // Ajouter une propriété spécifique pour le stock du dépôt
                        prix_vente_ht: item.prix_vente_ht || item.prix_detailant || item.prix_grossiste || 0,
                    };
                });
            console.log(`✅ ${articlesDepot.value.length} articles avec stock trouvés dans le dépôt`);
            console.log('Articles du dépôt:', articlesDepot.value);
        })
        .catch((error) => {
            console.error('❌ Erreur lors du chargement des articles du dépôt:', error);
            articlesDepot.value = [];
        });
}

// Fonction pour charger le stock d'un article dans une agence spécifique
function chargerStockParAgence(articleId, agenceId) {
    if (!articleId || !agenceId) {
        stockParAgence.value = 0;
        return;
    }

    // Appel API pour récupérer le stock depuis la table stocks_par_agence
    axios
        .get(`/stocks-par-agence/${articleId}/${agenceId}`)
        .then((response) => {
            stockParAgence.value = response.data.stock_actuel || 0;
            console.log(`Stock de l'article ${articleId} dans l'agence ${agenceId}:`, stockParAgence.value);
        })
        .catch((error) => {
            console.error('Erreur lors du chargement du stock par agence:', error);
            stockParAgence.value = 0;
        });
}

// Fonction pour charger les stocks par agence pour un article spécifique dans une ligne
function chargerStocksParAgencePourArticle(index) {
    const ligne = form.value.articles[index];
    if (!ligne || !ligne.article_id) {
        return;
    }

    // Vérifier que l'article_id et les agence_id sont valides (nombres)
    const articleId = Number(ligne.article_id);
    if (!articleId || isNaN(articleId)) {
        return;
    }

    // Charger le stock de l'agence d'origine (si applicable)
    if (form.value.motif !== 'Achat Fournisseur' && form.value.motif !== 'Retour Client' && form.value.agence_origine) {
        const agenceOrigineId = Number(form.value.agence_origine);
        if (agenceOrigineId && !isNaN(agenceOrigineId)) {
            axios
                .get(`/stocks-par-agence/${articleId}/${agenceOrigineId}`)
                .then((response) => {
                    // Convertir en nombre pour éviter les erreurs avec toFixed()
                    ligne.stock_origine = Number(response.data.stock_actuel) || 0;
                    console.log(`Stock origine pour article ${ligne.nom}:`, ligne.stock_origine);
                })
                .catch((error) => {
                    // Gérer silencieusement les erreurs (stock inexistant = 0)
                    ligne.stock_origine = 0;
                    // Ne logger que les erreurs non-500 (erreurs de réseau, etc.)
                    if (error.response?.status !== 500 && error.response?.status !== 404) {
                        console.warn(`Erreur lors du chargement du stock origine pour article ${ligne.nom}:`, error.message);
                    }
                });
        }
    }

    // Charger le stock de l'agence de destination
    let agenceDestinationId = null;
    if (form.value.typeDestination === 'entrepot' && form.value.entrepot_id) {
        agenceDestinationId = Number(form.value.entrepot_id);
    } else if (form.value.agence_destination) {
        agenceDestinationId = Number(form.value.agence_destination);
    }

    if (agenceDestinationId && !isNaN(agenceDestinationId)) {
        axios
            .get(`/stocks-par-agence/${articleId}/${agenceDestinationId}`)
            .then((response) => {
                // Convertir en nombre pour éviter les erreurs avec toFixed()
                ligne.stock_destination = Number(response.data.stock_actuel) || 0;
                console.log(`Stock destination pour article ${ligne.nom}:`, ligne.stock_destination);
            })
            .catch((error) => {
                // Gérer silencieusement les erreurs (stock inexistant = 0)
                ligne.stock_destination = 0;
                // Ne logger que les erreurs non-500 (erreurs de réseau, etc.)
                if (error.response?.status !== 500 && error.response?.status !== 404) {
                    console.warn(`Erreur lors du chargement du stock destination pour article ${ligne.nom}:`, error.message);
                }
            });
    }
}

// Fonction pour obtenir le nom d'une agence par son ID
function getAgenceNameById(agenceId) {
    const agence = entrepotsFiltres.value.find((a) => a.id == agenceId);
    return agence ? agence.libelle : 'N/A';
}

// Fonction pour générer un résumé de l'entrée en stock
function genererResumeEntree() {
    let resume = `N° Bon: ${form.value.numero}\n`;
    resume += `Type de document: ${form.value.type_document}\n`;
    resume += `Date: ${form.value.date}\n`;
    resume += `Motif: ${form.value.motif}\n\n`;

    // Afficher les articles
    if (!form.value.articles || !Array.isArray(form.value.articles)) {
        return resume;
    }

    resume += `📦 Articles (${form.value.articles.length}):\n`;
    let totalGeneral = 0;

    form.value.articles.forEach((article, index) => {
        const multiplicateur = article.multiplicateur || (article.type_saisie === 'pack' ? 24 : 1);
        const quantiteEnPieces = article.type_saisie === 'pack' ? parseFloat(article.quantite) * multiplicateur : parseFloat(article.quantite);
        const totalArticle = quantiteEnPieces * article.prix_unitaire;
        totalGeneral += totalArticle;

        resume += `\n${index + 1}. ${article.nom}\n`;
        if (article.type_saisie === 'pack') {
            resume += `   Quantité: ${article.quantite} pack(s) de ${multiplicateur} (${quantiteEnPieces} pièces)\n`;
        } else {
            resume += `   Quantité: ${quantiteEnPieces} pièce(s)\n`;
        }
        resume += `   Prix unitaire: ${article.prix_unitaire} FCFA\n`;
        resume += `   Total: ${totalArticle.toFixed(2)} FCFA\n`;
    });

    resume += `\n💰 Total général: ${totalGeneral.toFixed(2)} FCFA\n`;

    // Ajouter les informations spécifiques selon le motif
    if (form.value.motif === 'Approvisionnement') {
        resume += `\n📈 Informations Approvisionnement:\n`;
        resume += `• Type: ${form.value.type_approvisionnement === 'agence' ? 'Approvisionner une Agence' : 'Approvisionner un Dépôt Principal'}\n`;

        const origine = entrepotsFiltres.value.find((e) => e.id === form.value.agence_origine);
        const destination = entrepotsFiltres.value.find((e) => e.id === form.value.agence_destination);
        resume += `• Origine: ${origine?.libelle || 'N/A'}\n`;
        resume += `• Destination: ${destination?.libelle || 'N/A'}\n`;
        resume += `• Responsable: ${form.value.responsable_approvisionnement || 'N/A'}\n`;

        if (selectedArticle.value) {
            resume += `• Type d'article: ${getArticleType(selectedArticle.value)}\n`;
            if (isMatierePremiere(selectedArticle.value)) {
                resume += `• Stock MP actuel: ${getStockMP(selectedArticle.value)} ${form.value.unite}\n`;
            } else if (isMarchandise(selectedArticle.value)) {
                resume += `• Stock Marchandise actuel: ${getStockMarchandise(selectedArticle.value)} ${form.value.unite}\n`;
            } else {
                resume += `• Stock Articles actuel: ${selectedArticle.value?.stock_actuel || 0} ${form.value.unite}\n`;
            }
        }
    } else if (form.value.motif === 'Autre') {
        resume += `\n🔧 Informations Autre:\n`;
        resume += `• Détail du motif: ${form.value.detail_motif}\n`;
        resume += `• Type d'entrée: ${form.value.type_entree || 'Non spécifié'}\n`;
        resume += `• Source: ${form.value.source_autre || 'Non spécifié'}\n`;
    }

    // Ajouter les informations de destination
    resume += `\n📍 Destination:\n`;
    if (form.value.motif === 'Approvisionnement') {
        const origine = entrepotsFiltres.value.find((e) => e.id === form.value.agence_origine);
        const destination = entrepotsFiltres.value.find((e) => e.id === form.value.agence_destination);
        resume += `• Type: Approvisionnement (${form.value.type_approvisionnement === 'agence' ? 'Agence' : 'Dépôt Principal'})\n`;
        resume += `• Origine: ${origine?.libelle || 'N/A'}\n`;
        resume += `• Destination: ${destination?.libelle || 'N/A'}\n`;
    } else if (form.value.typeDestination === 'entrepot') {
        const entrepot = entrepotsFiltres.value.find((e) => e.id === form.value.entrepot_id);
        resume += `• Type: Entrepôt unique\n`;
        resume += `• Agence: ${entrepot?.libelle || 'N/A'}\n`;
    } else if (form.value.typeDestination === 'agences') {
        const repartitionLabel = getRepartitionLabel();
        resume += `• Type: Répartition par ${repartitionLabel}\n`;
        resume += `• Répartition:\n`;
        form.value.repartitionAgences.forEach((repartition, index) => {
            const options = getRepartitionOptions();
            const entite = options.find((a) => a.id === repartition.agence_id);
            resume += `  - ${entite?.libelle || 'N/A'}: ${repartition.quantite} ${form.value.unite}\n`;
        });
    }

    if (form.value.commentaire) {
        resume += `\n💬 Commentaire: ${form.value.commentaire}\n`;
    }

    return resume;
}

// Fonction pour exporter les données
const exporter = async (format) => {
    try {
        // Afficher un indicateur de chargement
        console.log(`🔄 Export ${format} en cours...`);

        // Construire l'URL avec les paramètres de tri et de filtrage
        const params = new URLSearchParams({
            sort_by: sortField.value,
            sort_direction: sortOrder.value,
        });

        // Ajouter les filtres
        if (filtre.value.recherche) {
            params.append('recherche', filtre.value.recherche);
        }
        if (filtre.value.statut) {
            params.append('statut', filtre.value.statut);
        }
        if (filtre.value.entrepot) {
            params.append('entrepot_id', filtre.value.entrepot);
        }
        if (filtre.value.motif) {
            params.append('motif', filtre.value.motif);
        }
        if (filtre.value.categorie) {
            params.append('categorie_id', filtre.value.categorie);
        }
        if (filtre.value.dateDebut) {
            params.append('date_debut', filtre.value.dateDebut);
        }
        if (filtre.value.dateFin) {
            params.append('date_fin', filtre.value.dateFin);
        }
        if (filtre.value.qteMin !== '' && filtre.value.qteMin !== null && filtre.value.qteMin !== undefined) {
            params.append('qte_min', filtre.value.qteMin);
        }
        if (filtre.value.qteMax !== '' && filtre.value.qteMax !== null && filtre.value.qteMax !== undefined) {
            params.append('qte_max', filtre.value.qteMax);
        }
        if (filtre.value.prixMin !== '' && filtre.value.prixMin !== null && filtre.value.prixMin !== undefined) {
            params.append('prix_min', filtre.value.prixMin);
        }
        if (filtre.value.prixMax !== '' && filtre.value.prixMax !== null && filtre.value.prixMax !== undefined) {
            params.append('prix_max', filtre.value.prixMax);
        }
        if (filtre.value.totalMin !== '' && filtre.value.totalMin !== null && filtre.value.totalMin !== undefined) {
            params.append('total_min', filtre.value.totalMin);
        }
        if (filtre.value.totalMax !== '' && filtre.value.totalMax !== null && filtre.value.totalMax !== undefined) {
            params.append('total_max', filtre.value.totalMax);
        }

        // Utiliser getDownloadUrl comme dans ListeMouvementsEntreeSortieStock pour garantir la bonne URL
        const url = getDownloadUrl(`/entrees-stock/export/${format}?${params.toString()}`);

        // Ouvrir l'URL dans une nouvelle fenêtre pour déclencher le téléchargement
        // Les cookies de session sont transmis automatiquement par le navigateur
        window.open(url, '_blank');

        console.log(`✅ Export ${format} lancé: ${url}`);
    } catch (error) {
        console.error("❌ Erreur lors de l'export:", error);
        alert(`Erreur lors de l'export ${format.toUpperCase()}: ${error.message}`);
    }
};
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
