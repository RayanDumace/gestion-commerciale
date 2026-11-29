<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-purple-700">Ordres de Production - Marchandises</h2>
            <div class="flex items-center gap-2">
                <button @click="openAdd" class="rounded-lg bg-purple-500 px-4 py-2 text-white shadow-lg transition-all hover:bg-purple-600">
                    ➕ Nouvel ordre
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
                <input
                    v-model="filtre.recherche"
                    placeholder="Recherche numéro ordre..."
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                />
                <select
                    v-model="filtre.statut"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                >
                    <option value="">Tous les statuts</option>
                    <option value="en_attente">En attente</option>
                    <option value="en_cours">En cours</option>
                    <option value="termine">Terminé</option>
                    <option value="annule">Annulé</option>
                </select>
                <select
                    v-model="filtre.marchandise_uuid"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                >
                    <option value="">Toutes les marchandises</option>
                    <option v-for="march in marchandises" :key="identifiant(march)" :value="identifiant(march)">{{ march.libelle }}</option>
                </select>
                <select
                    v-model="filtre.responsable_uuid"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                >
                    <option value="">Tous les responsables</option>
                    <option v-for="user in responsables" :key="identifiant(user)" :value="identifiant(user)">{{ user.name }}</option>
                </select>
                <select
                    v-model="filtre.priorite"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                >
                    <option value="">Toutes priorités</option>
                    <option value="basse">Basse</option>
                    <option value="normale">Normale</option>
                    <option value="haute">Haute</option>
                    <option value="urgente">Urgente</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-purple-500 to-purple-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Numéro</th>
                        <th class="p-4 text-left font-semibold">🏷️ Marchandise</th>
                        <th class="p-4 text-left font-semibold">📊 Quantité</th>
                        <th class="p-4 text-left font-semibold">📅 Date début</th>
                        <th class="p-4 text-left font-semibold">📅 Date fin</th>
                        <th class="p-4 text-left font-semibold">🧪 Composants</th>
                        <th class="p-4 text-left font-semibold">📈 Statut</th>
                        <th class="p-4 text-left font-semibold">⚡ Priorité</th>
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="ordre in ordresFiltres"
                        :key="identifiantOrdre(ordre)"
                        class="cursor-pointer border-b border-gray-200 transition-all duration-200 hover:bg-gradient-to-r hover:from-purple-50 hover:to-indigo-50"
                        @dblclick="voirDetails(ordre)"
                    >
                        <td class="p-4">
                            <span class="rounded bg-purple-100 px-2 py-1 font-mono text-sm text-purple-800">{{ ordre.numero }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ ordre.marchandise?.libelle }}</td>
                        <td class="p-4">
                            <span class="font-semibold">{{ displayNumber(ordre.quantite_a_produire) }}</span>
                            <span class="ml-1 text-sm text-gray-500">{{ ordre.marchandise?.unite_mesure }}</span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(ordre.date_debut) }}</td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(ordre.date_fin_prevue) }}</td>
                        <td class="p-4 text-sm">
                            <div v-if="ordre.lignes && ordre.lignes.length > 0" class="space-y-1">
                                <div v-for="ligne in ordre.lignes" :key="ligne.id || identifiant(ligne.composant)" class="text-xs">
                                    <span class="font-medium">{{ getComposantLibelle(ligne.composant) }}</span>
                                    <span class="text-gray-500">: {{ displayNumber(ligne.quantite_requise) }} {{ ligne.unite }}</span>
                                </div>
                            </div>
                            <span v-else class="text-xs text-gray-400">Aucun composant défini</span>
                        </td>
                        <td class="p-4">
                            <span
                                :class="getStatutClass(ordre.statut)"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ getStatutLabel(ordre.statut) }}
                            </span>
                        </td>
                        <td class="p-4">
                            <span
                                :class="getPrioriteClass(ordre.priorite)"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ getPrioriteLabel(ordre.priorite) }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button
                                    @click="editOrdre(ordre)"
                                    :disabled="ordre.statut === 'en_cours' || ordre.statut === 'termine'"
                                    :class="[
                                        'inline-flex items-center rounded-md border px-3 py-1 text-sm transition-colors',
                                        ordre.statut === 'en_cours' || ordre.statut === 'termine'
                                            ? 'cursor-not-allowed border-gray-300 bg-gray-100 text-gray-400'
                                            : 'border-purple-300 text-purple-700 hover:bg-purple-50',
                                    ]"
                                    :title="
                                        ordre.statut === 'en_cours' || ordre.statut === 'termine'
                                            ? 'Impossible de modifier un ordre en cours ou terminé'
                                            : 'Modifier l\'ordre'
                                    "
                                >
                                    ✏️ Modifier
                                </button>
                                <button
                                    v-if="ordre.statut === 'en_attente'"
                                    @click="demarrerOrdre(ordre)"
                                    class="inline-flex items-center rounded-md border border-green-300 px-3 py-1 text-sm text-green-700 transition-colors hover:bg-green-50"
                                >
                                    ▶️ Démarrer
                                </button>
                                <button
                                    v-if="ordre.statut === 'en_cours'"
                                    @click="terminerOrdre(ordre)"
                                    class="inline-flex items-center rounded-md border border-purple-300 px-3 py-1 text-sm text-purple-700 transition-colors hover:bg-purple-50"
                                >
                                    ✅ Terminer
                                </button>
                                <button
                                    @click="voirDetails(ordre)"
                                    class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1 text-sm text-gray-700 transition-colors hover:bg-gray-50"
                                >
                                    👁️ Détails
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Formulaire -->
        <div v-if="showForm" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b border-gray-200 p-6">
                    <h3 class="text-xl font-semibold text-gray-800">
                        {{ editedOrdre ? "Modifier l'ordre de production" : 'Nouvel ordre de production' }}
                    </h3>
                </div>

                <form @submit.prevent="saveOrdre" class="space-y-6 p-6">
                    <!-- Informations de base -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">📋 Informations de base</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Numéro d'ordre *</label>
                                <div class="flex gap-2">
                                    <input
                                        v-model="form.numero"
                                        placeholder="Ex: OPM2024001"
                                        class="flex-1 rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                        required
                                    />
                                    <button
                                        type="button"
                                        @click="genererCode"
                                        class="rounded-lg bg-purple-500 px-4 py-2 text-white transition-all hover:bg-purple-600"
                                        title="Générer automatiquement un nouveau numéro d'ordre"
                                    >
                                        🔄
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Marchandise à fabriquer *</label>
                                <select
                                    v-model="form.marchandise_uuid"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                    required
                                >
                                    <option value="" disabled>-- Sélectionner une marchandise --</option>
                                    <option v-for="march in marchandises" :key="identifiant(march)" :value="identifiant(march)">
                                        {{ march.libelle }} ({{ march.unite_mesure }}) - Stock: {{ displayNumber(march.stock_actuel || 0) }}
                                        {{ march.unite_mesure }}
                                    </option>
                                </select>
                                <!-- Affichage du stock actuel de la marchandise sélectionnée -->
                                <div v-if="form.marchandise_uuid" class="mt-2 rounded-lg border border-purple-200 bg-purple-100 p-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-medium text-purple-800">
                                            📦 Stock actuel de <strong>{{ getMarchandiseLibelle(form.marchandise_uuid) }}</strong
                                            >:
                                        </span>
                                        <span class="text-lg font-bold text-purple-900">
                                            {{ getMarchandiseStock(form.marchandise_uuid) }}
                                            {{ getMarchandiseUnite(form.marchandise_uuid) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Responsable</label>
                                <select
                                    v-model="form.responsable_uuid"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="">-- Sélectionner un responsable --</option>
                                    <option v-for="user in responsables" :key="identifiant(user)" :value="identifiant(user)">
                                        {{ user.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et dates -->
                    <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">📦 Quantité et planning</h4>
                        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Quantité à produire *</label>
                                <div class="flex items-center">
                                    <button
                                        type="button"
                                        @click="incrementQuantite('quantite_a_produire', -1)"
                                        class="rounded-l-lg bg-gray-200 px-3 py-2 text-gray-700 transition-all hover:bg-gray-300"
                                    >
                                        -
                                    </button>
                                    <input
                                        v-model.number="form.quantite_a_produire"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full border-t border-b border-gray-300 p-3 text-center transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    />
                                    <button
                                        type="button"
                                        @click="incrementQuantite('quantite_a_produire', 1)"
                                        class="rounded-r-lg bg-gray-200 px-3 py-2 text-gray-700 transition-all hover:bg-gray-300"
                                    >
                                        +
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de début *</label>
                                <input
                                    v-model="form.date_debut"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de fin prévue *</label>
                                <input
                                    v-model="form.date_fin_prevue"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Priorité</label>
                                <select
                                    v-model="form.priorite"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                >
                                    <option value="basse">Basse</option>
                                    <option value="normale">Normale</option>
                                    <option value="haute">Haute</option>
                                    <option value="urgente">Urgente</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Composants -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">🏷️ Composants</h4>
                        <div class="space-y-4">
                            <div v-for="(composant, index) in form.lignes" :key="index" class="grid grid-cols-4 gap-2">
                                <select
                                    v-model="composant.composant_uuid"
                                    @change="onComposantChange(index)"
                                    class="rounded-lg border border-gray-300 p-2 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="">-- Sélectionner composant --</option>
                                    <option v-for="c in composants" :key="identifiant(c)" :value="identifiant(c)">
                                        {{ getComposantLibelle(c) }} - Stock: {{ displayNumber(c.stock_actuel || 0) }}
                                        {{ c.unite_mesure || c.unite }}
                                    </option>
                                </select>
                                <div class="flex items-center">
                                    <button
                                        type="button"
                                        @click="incrementLigneQuantite(index, -1)"
                                        class="rounded-l-lg bg-gray-200 px-2 py-2 text-gray-700 transition-all hover:bg-gray-300"
                                    >
                                        -
                                    </button>
                                    <input
                                        v-model.number="composant.quantite_requise"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        @blur="validateQuantite(index)"
                                        class="w-full border-t border-b border-gray-300 p-2 text-center transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                    />
                                    <button
                                        type="button"
                                        @click="incrementLigneQuantite(index, 1)"
                                        class="rounded-r-lg bg-gray-200 px-2 py-2 text-gray-700 transition-all hover:bg-gray-300"
                                    >
                                        +
                                    </button>
                                </div>
                                <input
                                    v-model="composant.unite"
                                    placeholder="Unité"
                                    readonly
                                    class="rounded-lg border border-gray-300 bg-gray-50 p-2 text-gray-600"
                                />
                                <button
                                    type="button"
                                    @click="removeComposant(index)"
                                    class="rounded-lg bg-red-500 px-3 py-2 text-white transition-all hover:bg-red-600"
                                >
                                    🗑️
                                </button>
                            </div>
                            <button
                                type="button"
                                @click="addComposant"
                                class="rounded-lg bg-purple-500 px-4 py-2 text-white transition-all hover:bg-purple-600"
                            >
                                ➕ Ajouter un composant
                            </button>
                        </div>
                    </div>

                    <!-- Instructions et observations -->
                    <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-yellow-800">📝 Instructions et observations</h4>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Instructions de production</label>
                                <textarea
                                    v-model="form.instructions"
                                    rows="3"
                                    placeholder="Instructions spécifiques pour la production..."
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                ></textarea>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Observations</label>
                                <textarea
                                    v-model="form.observations"
                                    rows="2"
                                    placeholder="Observations supplémentaires..."
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            type="button"
                            @click="showForm = false"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ✕ Annuler
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-purple-500 px-6 py-3 font-medium text-white transition-all duration-200 hover:bg-purple-600"
                        >
                            💾 {{ editedOrdre ? 'Modifier' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetails" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b border-gray-200 p-6">
                    <h3 class="text-xl font-semibold text-gray-800">Détails de l'ordre de production</h3>
                </div>

                <!-- Contenu des détails -->
                <div class="space-y-6 p-6" v-if="selectedOrdre">
                    <!-- Informations générales -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">📊 Informations générales</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro d'ordre</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedOrdre.numero }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Statut</label>
                                <span
                                    :class="getStatutClass(selectedOrdre.statut)"
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                >
                                    {{ getStatutLabel(selectedOrdre.statut) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Priorité</label>
                                <span
                                    :class="getPrioriteClass(selectedOrdre.priorite)"
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                >
                                    {{ getPrioriteLabel(selectedOrdre.priorite) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Marchandise à produire</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedOrdre.marchandise?.libelle }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et planning -->
                    <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">📦 Quantité et planning</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité à produire</label>
                                <p class="text-lg font-semibold text-gray-800">
                                    {{ displayNumber(selectedOrdre.quantite_a_produire) }} {{ selectedOrdre.marchandise?.unite_mesure }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date de début</label>
                                <p class="text-gray-800">{{ formatDate(selectedOrdre.date_debut) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date de fin prévue</label>
                                <p class="text-gray-800">{{ formatDate(selectedOrdre.date_fin_prevue) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Composants -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">🏷️ Composants</h4>
                        <div v-if="selectedOrdre.lignes && selectedOrdre.lignes.length > 0">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="bg-purple-100">
                                            <th class="p-2 text-left">Composant</th>
                                            <th class="p-2 text-left">Quantité requise</th>
                                            <th class="p-2 text-left">Quantité consommée</th>
                                            <th class="p-2 text-left">Unité</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="ligne in selectedOrdre.lignes"
                                            :key="ligne.id || identifiant(ligne.composant)"
                                            class="border-b border-purple-200"
                                        >
                                            <td class="p-2 font-medium">{{ getComposantLibelle(ligne.composant) }}</td>
                                            <td class="p-2">{{ displayNumber(ligne.quantite_requise) }}</td>
                                            <td class="p-2">
                                                <span
                                                    :class="ligne.quantite_consommee >= ligne.quantite_requise ? 'text-green-600' : 'text-orange-600'"
                                                >
                                                    {{ displayNumber(ligne.quantite_consommee || 0) }}
                                                </span>
                                            </td>
                                            <td class="p-2">{{ ligne.unite }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div v-else class="py-4 text-center text-gray-500">Aucun composant défini</div>
                    </div>

                    <!-- Instructions et observations -->
                    <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-yellow-800">📝 Instructions et observations</h4>
                        <div class="space-y-4">
                            <div v-if="selectedOrdre.instructions">
                                <label class="block text-sm font-medium text-gray-600">Instructions de production</label>
                                <p class="whitespace-pre-wrap text-gray-800">{{ selectedOrdre.instructions }}</p>
                            </div>
                            <div v-if="selectedOrdre.observations">
                                <label class="block text-sm font-medium text-gray-600">Observations</label>
                                <p class="whitespace-pre-wrap text-gray-800">{{ selectedOrdre.observations }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            @click="showDetails = false"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ✕ Fermer
                        </button>
                        <button
                            @click="
                                editOrdre(selectedOrdre);
                                showDetails = false;
                            "
                            :disabled="selectedOrdre.statut === 'en_cours' || selectedOrdre.statut === 'termine'"
                            :class="[
                                'rounded-lg px-6 py-3 font-medium transition-all duration-200',
                                selectedOrdre.statut === 'en_cours' || selectedOrdre.statut === 'termine'
                                    ? 'cursor-not-allowed bg-gray-400 text-gray-600'
                                    : 'bg-purple-500 text-white hover:bg-purple-600',
                            ]"
                            :title="
                                selectedOrdre.statut === 'en_cours' || selectedOrdre.statut === 'termine'
                                    ? 'Impossible de modifier un ordre en cours ou terminé'
                                    : 'Modifier l\'ordre'
                            "
                        >
                            ✏️ Modifier
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Finalisation -->
        <div v-if="showTerminerForm" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b border-gray-200 p-6">
                    <h3 class="text-xl font-semibold text-gray-800">Finaliser l'ordre de production</h3>
                    <p class="mt-2 text-sm text-gray-600">Ordre: {{ ordreATerminer?.numero }} - {{ ordreATerminer?.marchandise?.libelle }}</p>
                </div>

                <form @submit.prevent="finaliserOrdre" class="space-y-6 p-6">
                    <!-- Quantités et temps -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">📊 Quantités et temps de production</h4>
                        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Quantité produite *</label>
                                <input
                                    v-model.number="formTerminer.quantite_produite"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Temps production (h)</label>
                                <input
                                    v-model.number="formTerminer.temps_reel_heures"
                                    type="number"
                                    min="0"
                                    step="0.1"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Coût unitaire</label>
                                <input
                                    v-model.number="formTerminer.cout_reel"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Qualité (%)</label>
                                <input
                                    v-model.number="formTerminer.qualite_reelle"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.1"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Composants consommés -->
                    <div v-if="ordreATerminer?.lignes?.length > 0" class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">🏷️ Composants consommés</h4>
                        <div class="space-y-3">
                            <div
                                v-for="ligne in ordreATerminer.lignes"
                                :key="ligne.id || identifiant(ligne.composant)"
                                class="grid grid-cols-3 items-center gap-4"
                            >
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">{{ getComposantLibelle(ligne.composant) }}</label>
                                    <p class="text-xs text-gray-500">Prévu: {{ displayNumber(ligne.quantite_requise) }} {{ ligne.unite }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Quantité consommée</label>
                                    <input
                                        v-model.number="formTerminer.composants_consommes[ligne.id || ligne.composant_id]"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full rounded-lg border border-gray-300 p-2 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    />
                                </div>
                                <div>
                                    <span class="text-sm text-gray-600">{{ ligne.unite }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de production -->
                    <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-yellow-800">🏭 Informations de production</h4>
                        <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Opérateur</label>
                                <input
                                    v-model="formTerminer.operateur"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Atelier</label>
                                <input
                                    v-model="formTerminer.atelier"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Machine</label>
                                <input
                                    v-model="formTerminer.machine"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Qualité et observations -->
                    <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-blue-800">📝 Qualité et observations</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Statut qualité</label>
                                <select
                                    v-model="formTerminer.statut_qualite"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                >
                                    <option value="conforme">Conforme</option>
                                    <option value="non_conforme">Non conforme</option>
                                    <option value="a_controler">À contrôler</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Notes qualité</label>
                                <textarea
                                    v-model="formTerminer.notes_qualite"
                                    rows="2"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                ></textarea>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="mb-2 block text-sm font-medium text-gray-700">Observations</label>
                            <textarea
                                v-model="formTerminer.observations"
                                rows="3"
                                class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            type="button"
                            @click="showTerminerForm = false"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ✕ Annuler
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-purple-500 px-6 py-3 font-medium text-white transition-all duration-200 hover:bg-purple-600"
                        >
                            ✅ Finaliser l'ordre
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { computed, onMounted, reactive, ref, watch } from 'vue';

const ordres = ref([]);
const marchandises = ref([]);
const responsables = ref([]);
const composants = ref([]);

const estUuid = (valeur) => typeof valeur === 'string' && /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(valeur);
const identifiant = (element) => element?.uuid || element?.id;
const identifiantOrdre = (ordre) => ordre?.uuid || ordre?.id;
const correspond = (valeurs, identifiantAttendu) =>
    Boolean(identifiantAttendu) && valeurs.some((valeur) => valeur && String(valeur) === String(identifiantAttendu));

const form = reactive({
    numero: '',
    marchandise_uuid: '',
    responsable_uuid: '',
    quantite_a_produire: 0,
    date_debut: '',
    date_fin_prevue: '',
    statut: 'en_attente',
    priorite: 'normale',
    instructions: '',
    observations: '',
    lignes: [],
});

const formTerminer = reactive({
    quantite_produite: 0,
    temps_reel_heures: 0,
    cout_reel: 0,
    cout_total: 0,
    qualite_reelle: 100,
    observations: '',
    operateur: '',
    atelier: '',
    machine: '',
    statut_qualite: 'conforme',
    notes_qualite: '',
    composants_consommes: {},
});

const showForm = ref(false);
const editedOrdre = ref(null);
const showDetails = ref(false);
const selectedOrdre = ref(null);
const showTerminerForm = ref(false);
const ordreATerminer = ref(null);

const filtre = reactive({
    recherche: '',
    statut: '',
    marchandise_uuid: '',
    responsable_uuid: '',
    priorite: '',
});

function construireParametresFiltres() {
    const params = {};

    if (filtre.recherche) params.search = filtre.recherche;
    if (filtre.statut) params.statut = filtre.statut;
    if (filtre.priorite) params.priorite = filtre.priorite;

    if (filtre.marchandise_uuid) {
        const cle = estUuid(filtre.marchandise_uuid) ? 'marchandise_uuid' : 'marchandise_id';
        params[cle] = filtre.marchandise_uuid;
    }

    if (filtre.responsable_uuid) {
        const cle = estUuid(filtre.responsable_uuid) ? 'responsable_uuid' : 'responsable_id';
        params[cle] = filtre.responsable_uuid;
    }

    return params;
}

async function chargerOrdres() {
    const response = await axiosInstance.get('/api/ordres-production-marchandise', { params: construireParametresFiltres() });

    return Array.isArray(response.data) ? response.data : [];
}

const ordresFiltres = computed(() => {
    if (!ordres.value || !Array.isArray(ordres.value)) {
        return [];
    }

    return ordres.value.filter((ordre) => {
        if (!ordre) return false;

        // Recherche numéro
        const rech = filtre.recherche?.toLowerCase() || '';
        if (rech && !ordre.numero?.toLowerCase().includes(rech)) return false;

        // Statut
        if (filtre.statut && ordre.statut !== filtre.statut) return false;

        // Marchandise
        if (
            filtre.marchandise_uuid &&
            !correspond([ordre.marchandise_uuid, ordre.marchandise_id, identifiant(ordre.marchandise)], filtre.marchandise_uuid)
        ) {
            return false;
        }

        // Responsable
        if (
            filtre.responsable_uuid &&
            !correspond([ordre.responsable_uuid, ordre.responsable_id, identifiant(ordre.responsable)], filtre.responsable_uuid)
        ) {
            return false;
        }

        // Priorité
        if (filtre.priorite && ordre.priorite !== filtre.priorite) return false;

        return true;
    });
});

let timeoutFiltres = null;
watch(
    filtre,
    () => {
        if (timeoutFiltres) clearTimeout(timeoutFiltres);

        timeoutFiltres = setTimeout(async () => {
            try {
                ordres.value = await chargerOrdres();
            } catch (error) {
                console.error('Erreur lors du filtrage des ordres :', error);
            }
        }, 300);
    },
    { deep: true },
);

onMounted(async () => {
    try {
        const [ordresRes, marchs, mp, responsablesRes] = await Promise.all([
            chargerOrdres(),
            axiosInstance.get('/api/ordres-production-marchandise/marchandises'),
            axiosInstance.get('/api/ordres-production-marchandise/matieres-premieres'),
            axiosInstance.get('/api/ordres-production-marchandise/responsables'),
        ]);
        ordres.value = ordresRes;
        marchandises.value = marchs.data || [];
        responsables.value = responsablesRes.data || [];
        composants.value = [
            ...(marchs.data || []).map((march) => ({ ...march, composant_type: 'marchandise' })),
            ...(mp.data || []).map((mpItem) => ({ ...mpItem, composant_type: 'mp' })),
        ]; // Combiner marchandises et matières premières
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error);
        // Initialiser avec des tableaux vides en cas d'erreur
        ordres.value = [];
        marchandises.value = [];
        responsables.value = [];
        composants.value = [];
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message));
    }
});

// Gestionnaire d'erreurs global
window.addEventListener('error', function (e) {
    console.error('Erreur JavaScript globale:', e.error);
});

async function genererCode() {
    try {
        const response = await axiosInstance.get('/api/ordres-production-marchandise/generer-code');
        form.numero = response.data.code;
    } catch (error) {
        console.error('Erreur lors de la génération du code:', error);
        // En cas d'erreur, on génère un code basique
        const date = new Date();
        const annee = date.getFullYear();
        const mois = String(date.getMonth() + 1).padStart(2, '0');
        const jour = String(date.getDate()).padStart(2, '0');
        const heure = String(date.getHours()).padStart(2, '0');
        const minute = String(date.getMinutes()).padStart(2, '0');
        form.numero = `OPM${annee}${mois}${jour}${heure}${minute}`;
    }
}

async function openAdd() {
    editedOrdre.value = null;
    resetForm();
    await genererCode();
    showForm.value = true;
}

function editOrdre(ordre) {
    // Empêcher la modification d'ordres en cours ou terminés
    if (ordre.statut === 'en_cours' || ordre.statut === 'termine') {
        alert('❌ Impossible de modifier un ordre en cours ou terminé.\n\nLes modifications ne sont autorisées que pour les ordres en attente.');
        return;
    }

    editedOrdre.value = ordre;
    Object.assign(form, {
        numero: ordre.numero || '',
        marchandise_uuid: identifiant(ordre.marchandise) || ordre.marchandise_uuid || ordre.marchandise_id || '',
        responsable_uuid: identifiant(ordre.responsable) || ordre.responsable_uuid || ordre.responsable_id || '',
        quantite_a_produire: ordre.quantite_a_produire || 0,
        date_debut: ordre.date_debut || '',
        date_fin_prevue: ordre.date_fin_prevue || '',
        statut: ordre.statut || 'en_attente',
        priorite: ordre.priorite || 'normale',
        instructions: ordre.instructions || '',
        observations: ordre.observations || '',
    });

    // Formater les dates pour les inputs de type date
    if (ordre.date_debut) {
        form.date_debut = new Date(ordre.date_debut).toISOString().split('T')[0];
    }
    if (ordre.date_fin_prevue) {
        form.date_fin_prevue = new Date(ordre.date_fin_prevue).toISOString().split('T')[0];
    }

    // Charger les lignes de composants si elles existent
    if (ordre.lignes && ordre.lignes.length > 0) {
        form.lignes = ordre.lignes.map((ligne) => {
            const reference = ligne.composant_uuid || identifiant(ligne.composant) || ligne.composant_id || '';
            const composant = trouverComposant({ composant_uuid: reference });

            return {
                composant_uuid: identifiant(composant) || reference,
                composant_id: composant?.id || ligne.composant_id || null,
                composant_type: composant?.composant_type || ligne.composant_type || 'mp',
                quantite_requise: ligne.quantite_requise || 0,
                unite: ligne.unite || '',
            };
        });
    } else {
        form.lignes = [];
    }

    showForm.value = true;
}

function voirDetails(ordre) {
    selectedOrdre.value = ordre;
    showDetails.value = true;
}

function trouverComposant(ligne) {
    const reference = ligne?.composant_uuid || ligne?.composant_id;
    if (!reference) return null;

    return composants.value.find((c) => c.uuid === reference || correspond([c.uuid, c.id], reference)) || null;
}

function getComposantLibelle(composant) {
    if (!composant) return '';

    const libelle = composant.composant_type === 'marchandise' ? composant.libelle : composant.nom;

    return libelle || composant.libelle || composant.nom || '';
}

function addComposant() {
    form.lignes.push({
        composant_uuid: '',
        composant_id: null,
        composant_type: 'mp',
        quantite_requise: 0,
        unite: '',
    });
}

function removeComposant(index) {
    form.lignes.splice(index, 1);
}

function onComposantChange(index) {
    const comp = form.lignes[index];
    const composant = trouverComposant(comp);
    if (composant) {
        comp.composant_id = composant.id || null;
        comp.composant_type = composant.composant_type || 'mp';
        comp.unite = composant.unite_mesure || composant.unite || '';
    }
}

function validateQuantite(index) {
    const comp = form.lignes[index];
    const stock = getStockDisponible(comp);
    if (comp.quantite_requise > stock) {
        comp.quantite_requise = stock;
    }
}

function getStockDisponible(ligne) {
    const composant = trouverComposant(ligne);

    return composant ? composant.stock_actuel || 0 : 0;
}

function incrementQuantite(field, increment) {
    const currentValue = parseFloat(form[field]) || 0;
    form[field] = Math.max(0, currentValue + increment);
}

function incrementLigneQuantite(index, increment) {
    const currentValue = parseFloat(form.lignes[index].quantite_requise) || 0;
    form.lignes[index].quantite_requise = Math.max(0, currentValue + increment);
}

function resetForm() {
    Object.assign(form, {
        numero: '',
        marchandise_uuid: '',
        responsable_uuid: '',
        quantite_a_produire: 0,
        date_debut: '',
        date_fin_prevue: '',
        statut: 'en_attente',
        priorite: 'normale',
        instructions: '',
        observations: '',
        lignes: [],
    });
}

async function saveOrdre() {
    try {
        // Validation côté client
        if (!form.numero || !form.marchandise_uuid || !form.quantite_a_produire || !form.date_debut || !form.date_fin_prevue) {
            alert("❌ Veuillez remplir tous les champs obligatoires (marqués d'un *)");
            return;
        }

        // Vérifier l'unicité du numéro d'ordre (seulement si on modifie un ordre existant)
        if (editedOrdre.value) {
            if (Array.isArray(ordres.value)) {
                const ordreExistant = ordres.value.find(
                    (o) => o.numero === form.numero && identifiantOrdre(o) !== identifiantOrdre(editedOrdre.value),
                );
                if (ordreExistant) {
                    alert("❌ Ce numéro d'ordre existe déjà. Veuillez générer un nouveau numéro.");
                    return;
                }
            }
        }

        const data = {
            numero: form.numero,
            [estUuid(form.marchandise_uuid) ? 'marchandise_uuid' : 'marchandise_id']: form.marchandise_uuid,
            quantite_a_produire: form.quantite_a_produire,
            date_debut: form.date_debut,
            date_fin_prevue: form.date_fin_prevue,
            statut: form.statut,
            priorite: form.priorite,
            instructions: form.instructions,
            observations: form.observations,
            lignes: form.lignes
                .map((ligne) => {
                    const composant = trouverComposant(ligne);

                    return {
                        composant_id: composant?.id || ligne.composant_id,
                        composant_type: composant?.composant_type || ligne.composant_type || 'mp',
                        quantite_requise: ligne.quantite_requise,
                        unite: ligne.unite || '',
                    };
                })
                .filter((ligne) => ligne.composant_id && ligne.quantite_requise > 0),
        };

        if (form.responsable_uuid) {
            const cle = estUuid(form.responsable_uuid) ? 'responsable_uuid' : 'responsable_id';
            data[cle] = form.responsable_uuid;
        }

        if (editedOrdre.value) {
            await axiosInstance.put(`/api/ordres-production-marchandise/${identifiantOrdre(editedOrdre.value)}`, data);
        } else {
            await axiosInstance.post('/api/ordres-production-marchandise', data);
        }

        // Recharger les données
        ordres.value = await chargerOrdres();

        showForm.value = false;
        resetForm();
        alert(editedOrdre.value ? '✅ Ordre modifié avec succès !' : '✅ Ordre créé avec succès !');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde :', error);
        if (error.response?.data?.message?.includes('numero')) {
            alert("❌ Ce numéro d'ordre existe déjà. Veuillez générer un nouveau numéro.");
        } else {
            alert('Erreur lors de la sauvegarde : ' + (error.response?.data?.message || error.message));
        }
    }
}

async function demarrerOrdre(ordre) {
    try {
        await axiosInstance.post(`/api/ordres-production-marchandise/${identifiantOrdre(ordre)}/demarrer`);

        // Recharger les données
        ordres.value = await chargerOrdres();

        alert('✅ Ordre démarré avec succès !');
    } catch (error) {
        console.error('Erreur lors du démarrage :', error);
        alert('Erreur lors du démarrage : ' + (error.response?.data?.message || error.message));
    }
}

function terminerOrdre(ordre) {
    ordreATerminer.value = ordre;
    formTerminer.quantite_produite = ordre.quantite_a_produire;
    formTerminer.temps_reel_heures = ordre.temps_prevue_heures || 0;

    // Initialiser les quantités consommées des composants
    if (ordre.lignes) {
        ordre.lignes.forEach((ligne) => {
            formTerminer.composants_consommes[ligne.id || ligne.composant_id] = ligne.quantite_requise || 0;
        });
    }

    showTerminerForm.value = true;
}

async function finaliserOrdre() {
    try {
        const dataToSend = {
            quantite_produite: formTerminer.quantite_produite,
            cout_reel: formTerminer.cout_reel,
            temps_reel_heures: formTerminer.temps_reel_heures,
            qualite_reelle: formTerminer.qualite_reelle,
            notes: formTerminer.observations,
            composants_consommes: formTerminer.composants_consommes,
        };

        // Calculer le coût total si le coût unitaire est fourni
        if (dataToSend.cout_reel && dataToSend.quantite_produite) {
            dataToSend.cout_total = dataToSend.cout_reel * dataToSend.quantite_produite;
        }

        await axiosInstance.post(`/api/ordres-production-marchandise/${identifiantOrdre(ordreATerminer.value)}/terminer`, dataToSend);

        // Recharger les données
        ordres.value = await chargerOrdres();

        showTerminerForm.value = false;
        ordreATerminer.value = null;
        alert('✅ Ordre terminé avec succès !');
    } catch (error) {
        console.error('Erreur lors de la finalisation :', error);
        if (error.response?.data?.errors) {
            const errors = Object.values(error.response.data.errors).flat();
            alert('❌ Erreurs de validation : ' + errors.join(', '));
        } else {
            alert('Erreur lors de la finalisation : ' + (error.response?.data?.message || error.message));
        }
    }
}

function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
}

function getStatutClass(statut) {
    const classes = {
        en_attente: 'bg-yellow-100 text-yellow-800',
        en_cours: 'bg-blue-100 text-blue-800',
        termine: 'bg-green-100 text-green-800',
        annule: 'bg-red-100 text-red-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
}

function getStatutLabel(statut) {
    const labels = {
        en_attente: 'En attente',
        en_cours: 'En cours',
        termine: 'Terminé',
        annule: 'Annulé',
    };
    return labels[statut] || statut;
}

function getPrioriteClass(priorite) {
    const classes = {
        basse: 'bg-gray-100 text-gray-800',
        normale: 'bg-blue-100 text-blue-800',
        haute: 'bg-orange-100 text-orange-800',
        urgente: 'bg-red-100 text-red-800',
    };
    return classes[priorite] || 'bg-gray-100 text-gray-800';
}

function getPrioriteLabel(priorite) {
    const labels = {
        basse: 'Basse',
        normale: 'Normale',
        haute: 'Haute',
        urgente: 'Urgente',
    };
    return labels[priorite] || priorite;
}

// Fonctions helper pour récupérer les informations de la marchandise sélectionnée
function trouverMarchandise(identifiantAttendu) {
    return marchandises.value.find((march) => correspond([march.uuid, march.id], identifiantAttendu)) || null;
}

function getMarchandiseLibelle(identifiantAttendu) {
    const march = trouverMarchandise(identifiantAttendu);
    return march ? march.libelle : 'Marchandise inconnue';
}

function getMarchandiseStock(identifiantAttendu) {
    const march = trouverMarchandise(identifiantAttendu);
    return march ? march.stock_actuel || 0 : 0;
}

function getMarchandiseUnite(identifiantAttendu) {
    const march = trouverMarchandise(identifiantAttendu);
    return march ? march.unite_mesure : '';
}
</script>
