<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-blue-700">Ordres de Production - Matières Premières</h2>
            <div class="flex items-center gap-2">
                <button @click="openAdd"
                    class="bg-blue-500 text-white px-4 py-2 rounded-lg shadow-lg hover:bg-blue-600 transition-all">
                    ➕ Nouvel ordre
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-lg shadow-lg border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <input v-model="filtre.recherche" placeholder="Recherche numéro ordre..."
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" />
                <select v-model="filtre.statut"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Tous les statuts</option>
                    <option value="en_attente">En attente</option>
                    <option value="en_cours">En cours</option>
                    <option value="termine">Terminé</option>
                    <option value="annule">Annulé</option>
                </select>
                <select v-model="filtre.matiere_premiere"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Toutes les MP</option>
                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
                </select>
                <select v-model="filtre.priorite"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                    <option value="">Toutes priorités</option>
                    <option value="basse">Basse</option>
                    <option value="normale">Normale</option>
                    <option value="haute">Haute</option>
                    <option value="urgente">Urgente</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-200">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-blue-500 to-blue-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Numéro</th>
                        <th class="p-4 text-left font-semibold">🏷️ Matière Première</th>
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
                    <tr v-for="ordre in ordresFiltres" :key="ordre.id"
                        class="border-b border-gray-200 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 transition-all duration-200 cursor-pointer"
                        @dblclick="voirDetails(ordre)">
                        <td class="p-4">
                            <span class="font-mono text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded">{{
                                ordre.numero }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ ordre.matiere_premiere?.nom }}</td>
                        <td class="p-4">
                            <span class="font-semibold">{{ ordre.quantite_a_produire }}</span>
                            <span class="text-sm text-gray-500 ml-1">{{ ordre.matiere_premiere?.unite }}</span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(ordre.date_debut) }}</td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(ordre.date_fin_prevue) }}</td>
                        <td class="p-4 text-sm">
                            <div v-if="ordre.lignes && ordre.lignes.length > 0" class="space-y-1">
                                <div v-for="ligne in ordre.lignes" :key="ligne.id" class="text-xs">
                                    <span class="font-medium">{{ ligne.composant?.nom }}</span>
                                    <span class="text-gray-500">: {{ ligne.quantite_requise }} {{ ligne.unite }}</span>
                                </div>
                            </div>
                            <span v-else class="text-gray-400 text-xs">Aucun composant défini</span>
                        </td>
                        <td class="p-4">
                            <span :class="getStatutClass(ordre.statut)"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                {{ getStatutLabel(ordre.statut) }}
                            </span>
                        </td>
                        <td class="p-4">
                            <span :class="getPrioriteClass(ordre.priorite)"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                {{ getPrioriteLabel(ordre.priorite) }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button @click="editOrdre(ordre)"
                                    :disabled="ordre.statut === 'en_cours' || ordre.statut === 'termine'" :class="[
                                        'inline-flex items-center px-3 py-1 border rounded-md transition-colors text-sm',
                                        ordre.statut === 'en_cours' || ordre.statut === 'termine'
                                            ? 'border-gray-300 text-gray-400 bg-gray-100 cursor-not-allowed'
                                            : 'border-blue-300 text-blue-700 hover:bg-blue-50'
                                    ]" :title="ordre.statut === 'en_cours' || ordre.statut === 'termine'
                                        ? 'Impossible de modifier un ordre en cours ou terminé'
                                        : 'Modifier l\'ordre'">
                                    ✏️ Modifier
                                </button>
                                <button v-if="ordre.statut === 'en_attente'" @click="demarrerOrdre(ordre.id)"
                                    class="inline-flex items-center px-3 py-1 border border-green-300 text-green-700 rounded-md hover:bg-green-50 transition-colors text-sm">
                                    ▶️ Démarrer
                                </button>
                                <button v-if="ordre.statut === 'en_cours'" @click="terminerOrdre(ordre)"
                                    class="inline-flex items-center px-3 py-1 border border-blue-300 text-blue-700 rounded-md hover:bg-blue-50 transition-colors text-sm">
                                    ✅ Terminer
                                </button>
                                <button @click="voirDetails(ordre)"
                                    class="inline-flex items-center px-3 py-1 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 transition-colors text-sm">
                                    👁️ Détails
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Formulaire -->
        <div v-if="showForm" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-xl font-semibold text-gray-800">
                        {{ editedOrdre ? 'Modifier l\'ordre de production' : 'Nouvel ordre de production' }}
                    </h3>
                </div>

                <form @submit.prevent="saveOrdre" class="p-6 space-y-6">
                    <!-- Informations de base -->
                    <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                        <h4 class="text-lg font-semibold text-blue-800 mb-4">📋 Informations de base</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Numéro d'ordre *</label>
                                <div class="flex gap-2">
                                    <input v-model="form.numero" placeholder="Ex: OPM2024001"
                                        class="flex-1 border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                                        required />
                                    <button type="button" @click="genererNumero"
                                        class="px-4 py-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-all border border-blue-300">
                                        🔄
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Matière première à fabriquer
                                    *</label>
                                <select v-model="form.matiere_premiere_id"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                                    required>
                                    <option value="" disabled>-- Sélectionner une matière première --</option>
                                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }} ({{
                                        mp.unite }}) - Stock: {{ mp.stock_actuel || 0 }} {{ mp.unite }}
                                    </option>
                                </select>
                                <!-- Affichage du stock actuel de la matière première sélectionnée -->
                                <div v-if="form.matiere_premiere_id"
                                    class="mt-2 p-3 bg-blue-100 rounded-lg border border-blue-200">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-medium text-blue-800">
                                            📦 Stock actuel de <strong>{{
                                                getMatierePremiereNom(form.matiere_premiere_id) }}</strong>:
                                        </span>
                                        <span class="text-lg font-bold text-blue-900">
                                            {{ getMatierePremiereStock(form.matiere_premiere_id) }} {{
                                            getMatierePremiereUnite(form.matiere_premiere_id) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et dates -->
                    <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                        <h4 class="text-lg font-semibold text-green-800 mb-4">📦 Quantité et planning</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Quantité à produire
                                    *</label>
                                <div class="flex items-center">
                                    <button type="button" @click="incrementQuantite('quantite_a_produire', -1)"
                                        class="bg-gray-200 text-gray-700 px-3 py-2 rounded-l-lg hover:bg-gray-300 transition-all">
                                        -
                                    </button>
                                    <input v-model.number="form.quantite_a_produire" type="number" min="0" step="0.01"
                                        class="w-full border-t border-b border-gray-300 p-3 text-center focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                                    <button type="button" @click="incrementQuantite('quantite_a_produire', 1)"
                                        class="bg-gray-200 text-gray-700 px-3 py-2 rounded-r-lg hover:bg-gray-300 transition-all">
                                        +
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date de début *</label>
                                <input v-model="form.date_debut" type="date"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date de fin prévue *</label>
                                <input v-model="form.date_fin_prevue" type="date"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Priorité</label>
                                <select v-model="form.priorite"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                                    <option value="basse">Basse</option>
                                    <option value="normale">Normale</option>
                                    <option value="haute">Haute</option>
                                    <option value="urgente">Urgente</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Composants -->
                    <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                        <h4 class="text-lg font-semibold text-purple-800 mb-4">🏷️ Composants</h4>
                        <div class="space-y-4">
                            <div v-for="(composant, index) in form.lignes" :key="index" class="grid grid-cols-4 gap-2">
                                <select v-model="composant.composant_id" @change="onComposantChange(index)"
                                    class="border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                                    <option value="">-- Sélectionner composant --</option>
                                    <option v-for="c in composants" :key="c.id" :value="c.id">
                                        {{ c.nom }} - Stock: {{ c.stock_actuel || 0 }} {{ c.unite }}
                                    </option>
                                </select>
                                <div class="flex items-center">
                                    <button type="button" @click="incrementLigneQuantite(index, -1)"
                                        class="bg-gray-200 text-gray-700 px-2 py-2 rounded-l-lg hover:bg-gray-300 transition-all">
                                        -
                                    </button>
                                    <input v-model.number="composant.quantite_requise" type="number" min="0" step="0.01"
                                        @blur="validateQuantite(index)"
                                        class="w-full border-t border-b border-gray-300 p-2 text-center focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" />
                                    <button type="button" @click="incrementLigneQuantite(index, 1)"
                                        class="bg-gray-200 text-gray-700 px-2 py-2 rounded-r-lg hover:bg-gray-300 transition-all">
                                        +
                                    </button>
                                </div>
                                <input v-model="composant.unite" placeholder="Unité" readonly
                                    class="border border-gray-300 p-2 rounded-lg bg-gray-50 text-gray-600" />
                                <button type="button" @click="removeComposant(index)"
                                    class="bg-red-500 text-white px-3 py-2 rounded-lg hover:bg-red-600 transition-all">
                                    🗑️
                                </button>
                            </div>
                            <button type="button" @click="addComposant"
                                class="bg-purple-500 text-white px-4 py-2 rounded-lg hover:bg-purple-600 transition-all">
                                ➕ Ajouter un composant
                            </button>
                        </div>
                    </div>

                    <!-- Instructions et observations -->
                    <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                        <h4 class="text-lg font-semibold text-yellow-800 mb-4">📝 Instructions et observations</h4>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Instructions de
                                    production</label>
                                <textarea v-model="form.instructions" rows="3"
                                    placeholder="Instructions spécifiques pour la production..."
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Observations</label>
                                <textarea v-model="form.observations" rows="2"
                                    placeholder="Observations supplémentaires..."
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button type="button" @click="showForm = false"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-200 font-medium">
                            ✕ Annuler
                        </button>
                        <button type="submit"
                            class="px-6 py-3 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-all duration-200 font-medium">
                            💾 {{ editedOrdre ? 'Modifier' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetails" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-xl font-semibold text-gray-800">Détails de l'ordre de production</h3>
                </div>

                <!-- Contenu des détails -->
                <div class="p-6 space-y-6" v-if="selectedOrdre">
                    <!-- Informations générales -->
                    <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                        <h4 class="text-lg font-semibold text-blue-800 mb-4">📊 Informations générales</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro d'ordre</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedOrdre.numero }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Statut</label>
                                <span :class="getStatutClass(selectedOrdre.statut)"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                    {{ getStatutLabel(selectedOrdre.statut) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Priorité</label>
                                <span :class="getPrioriteClass(selectedOrdre.priorite)"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                    {{ getPrioriteLabel(selectedOrdre.priorite) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Matière première à
                                    produire</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedOrdre.matiere_premiere?.nom }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et planning -->
                    <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                        <h4 class="text-lg font-semibold text-green-800 mb-4">📦 Quantité et planning</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité à produire</label>
                                <p class="text-lg font-semibold text-gray-800">
                                    {{ selectedOrdre.quantite_a_produire }} {{ selectedOrdre.matiere_premiere?.unite }}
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
                    <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                        <h4 class="text-lg font-semibold text-purple-800 mb-4">🏷️ Composants</h4>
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
                                        <tr v-for="ligne in selectedOrdre.lignes" :key="ligne.id"
                                            class="border-b border-purple-200">
                                            <td class="p-2 font-medium">{{ ligne.composant?.nom }}</td>
                                            <td class="p-2">{{ ligne.quantite_requise }}</td>
                                            <td class="p-2">
                                                <span
                                                    :class="ligne.quantite_consommee >= ligne.quantite_requise ? 'text-green-600' : 'text-orange-600'">
                                                    {{ ligne.quantite_consommee || 0 }}
                                                </span>
                                            </td>
                                            <td class="p-2">{{ ligne.unite }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div v-else class="text-gray-500 text-center py-4">
                            Aucun composant défini
                        </div>
                    </div>

                    <!-- Instructions et observations -->
                    <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                        <h4 class="text-lg font-semibold text-yellow-800 mb-4">📝 Instructions et observations</h4>
                        <div class="space-y-4">
                            <div v-if="selectedOrdre.instructions">
                                <label class="block text-sm font-medium text-gray-600">Instructions de
                                    production</label>
                                <p class="text-gray-800 whitespace-pre-wrap">{{ selectedOrdre.instructions }}</p>
                            </div>
                            <div v-if="selectedOrdre.observations">
                                <label class="block text-sm font-medium text-gray-600">Observations</label>
                                <p class="text-gray-800 whitespace-pre-wrap">{{ selectedOrdre.observations }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button @click="showDetails = false"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-200 font-medium">
                            ✕ Fermer
                        </button>
                        <button @click="editOrdre(selectedOrdre); showDetails = false"
                            :disabled="selectedOrdre.statut === 'en_cours' || selectedOrdre.statut === 'termine'"
                            :class="[
                                'px-6 py-3 rounded-lg transition-all duration-200 font-medium',
                                selectedOrdre.statut === 'en_cours' || selectedOrdre.statut === 'termine'
                                    ? 'bg-gray-400 text-gray-600 cursor-not-allowed'
                                    : 'bg-blue-500 text-white hover:bg-blue-600'
                            ]" :title="selectedOrdre.statut === 'en_cours' || selectedOrdre.statut === 'termine'
                                ? 'Impossible de modifier un ordre en cours ou terminé'
                                : 'Modifier l\'ordre'">
                            ✏️ Modifier
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Finalisation -->
        <div v-if="showTerminerForm" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-xl font-semibold text-gray-800">Finaliser l'ordre de production</h3>
                    <p class="text-sm text-gray-600 mt-2">Ordre: {{ ordreATerminer?.numero }} - {{
                        ordreATerminer?.matiere_premiere?.nom }}</p>
                </div>

                <form @submit.prevent="finaliserOrdre" class="p-6 space-y-6">
                    <!-- Quantités et temps -->
                    <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                        <h4 class="text-lg font-semibold text-blue-800 mb-4">📊 Quantités et temps de production</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Quantité produite *</label>
                                <input v-model.number="formTerminer.quantite_produite" type="number" min="0" step="0.01"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                                    required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Temps production (h)</label>
                                <input v-model.number="formTerminer.temps_production_heures" type="number" min="0"
                                    step="0.1"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Coût unitaire</label>
                                <input v-model.number="formTerminer.cout_unitaire" type="number" min="0" step="0.01"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Qualité (%)</label>
                                <input v-model.number="formTerminer.qualite" type="number" min="0" max="100" step="0.1"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" />
                            </div>
                        </div>
                    </div>

                    <!-- Composants consommés -->
                    <div v-if="ordreATerminer?.lignes?.length > 0"
                        class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                        <h4 class="text-lg font-semibold text-green-800 mb-4">🏷️ Composants consommés</h4>
                        <div class="space-y-3">
                            <div v-for="ligne in ordreATerminer.lignes" :key="ligne.id"
                                class="grid grid-cols-3 gap-4 items-center">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">{{ ligne.composant?.nom
                                    }}</label>
                                    <p class="text-xs text-gray-500">Prévu: {{ ligne.quantite_requise }} {{ ligne.unite
                                    }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Quantité consommée</label>
                                    <input v-model.number="formTerminer.composants_consommes[ligne.composant_id]"
                                        type="number" min="0" step="0.01"
                                        class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                                </div>
                                <div>
                                    <span class="text-sm text-gray-600">{{ ligne.unite }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de production -->
                    <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                        <h4 class="text-lg font-semibold text-purple-800 mb-4">🏭 Informations de production</h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Opérateur</label>
                                <input v-model="formTerminer.operateur" type="text"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Atelier</label>
                                <input v-model="formTerminer.atelier" type="text"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Machine</label>
                                <input v-model="formTerminer.machine" type="text"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" />
                            </div>
                        </div>
                    </div>

                    <!-- Qualité et observations -->
                    <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                        <h4 class="text-lg font-semibold text-yellow-800 mb-4">📝 Qualité et observations</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Statut qualité</label>
                                <select v-model="formTerminer.statut_qualite"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all">
                                    <option value="conforme">Conforme</option>
                                    <option value="non_conforme">Non conforme</option>
                                    <option value="a_controler">À contrôler</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Notes qualité</label>
                                <textarea v-model="formTerminer.notes_qualite" rows="2"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all"></textarea>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Observations</label>
                            <textarea v-model="formTerminer.observations" rows="3"
                                class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all"></textarea>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button type="button" @click="showTerminerForm = false"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-200 font-medium">
                            ✕ Annuler
                        </button>
                        <button type="submit"
                            class="px-6 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-all duration-200 font-medium">
                            ✅ Finaliser l'ordre
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import axiosInstance from '@/lib/axios'

const ordres = ref([])
const matieresPremieres = ref([])
const composants = ref([])

const form = reactive({
    numero: '',
    matiere_premiere_id: '',
    quantite_a_produire: 0,
    date_debut: '',
    date_fin_prevue: '',
    statut: 'en_attente',
    priorite: 'normale',
    instructions: '',
    observations: '',
    lignes: []
})

const formTerminer = reactive({
    quantite_produite: 0,
    temps_production_heures: 0,
    cout_unitaire: 0,
    qualite: 100,
    observations: '',
    operateur: '',
    atelier: '',
    machine: '',
    statut_qualite: 'conforme',
    notes_qualite: '',
    composants_consommes: {}
})

const showForm = ref(false)
const editedOrdre = ref(null)
const showDetails = ref(false)
const selectedOrdre = ref(null)
const showTerminerForm = ref(false)
const ordreATerminer = ref(null)

const filtre = reactive({
    recherche: '',
    statut: '',
    matiere_premiere: '',
    priorite: ''
})

const ordresFiltres = computed(() => {
    return ordres.value.filter(ordre => {
        // Recherche numéro
        const rech = filtre.recherche?.toLowerCase() || ''
        if (rech && !ordre.numero?.toLowerCase().includes(rech)) return false

        // Statut
        if (filtre.statut && ordre.statut !== filtre.statut) return false

        // Matière première
        if (filtre.matiere_premiere && String(ordre.matiere_premiere_id) !== String(filtre.matiere_premiere)) return false

        // Priorité
        if (filtre.priorite && ordre.priorite !== filtre.priorite) return false

        return true
    })
})

onMounted(async () => {
    try {
        const [ordresRes, mps, comps] = await Promise.all([
            axiosInstance.get('/api/ordres-production-mp'),
            axiosInstance.get('/api/ordres-production-mp/matieres-premieres'),
            axiosInstance.get('/api/ordres-production-mp/composants')
        ])
        ordres.value = ordresRes.data
        matieresPremieres.value = mps.data
        composants.value = comps.data
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error)
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message))
    }
})

async function openAdd() {
    editedOrdre.value = null
    resetForm()

    // Générer automatiquement le numéro d'ordre
    try {
        const response = await axiosInstance.get('/api/ordres-production-mp/generer-code')
        form.numero = response.data.numero
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error)
        // Fallback si la génération échoue
        const date = new Date()
        const annee = date.getFullYear()
        const sequence = Math.floor(Math.random() * 9999).toString().padStart(4, '0')
        form.numero = `OPM${annee}${sequence}`
    }

    showForm.value = true
}

function editOrdre(ordre) {
    // Empêcher la modification d'ordres en cours ou terminés
    if (ordre.statut === 'en_cours' || ordre.statut === 'termine') {
        alert('❌ Impossible de modifier un ordre en cours ou terminé.\n\nLes modifications ne sont autorisées que pour les ordres en attente.')
        return
    }

    editedOrdre.value = ordre
    Object.assign(form, ordre)

    // Formater les dates pour les inputs de type date
    if (ordre.date_debut) {
        form.date_debut = new Date(ordre.date_debut).toISOString().split('T')[0]
    }
    if (ordre.date_fin_prevue) {
        form.date_fin_prevue = new Date(ordre.date_fin_prevue).toISOString().split('T')[0]
    }

    // Charger les lignes de composants si elles existent
    if (ordre.lignes && ordre.lignes.length > 0) {
        form.lignes = ordre.lignes.map(ligne => ({
            composant_id: ligne.composant_id,
            quantite_requise: ligne.quantite_requise || 0,
            unite: ligne.unite || ''
        }))
    } else {
        form.lignes = []
    }

    showForm.value = true
}

function voirDetails(ordre) {
    selectedOrdre.value = ordre
    showDetails.value = true
}

function addComposant() {
    form.lignes.push({
        composant_id: '',
        quantite_requise: 0,
        unite: ''
    })
}

function removeComposant(index) {
    form.lignes.splice(index, 1)
}

function onComposantChange(index) {
    const comp = form.lignes[index];
    if (comp.composant_id) {
        const composant = composants.value.find(c => c.id === comp.composant_id);
        if (composant) {
            comp.unite = composant.unite;
        }
    }
}

function validateQuantite(index) {
    const comp = form.lignes[index];
    if (comp.quantite_requise > getStockDisponible(comp.composant_id)) {
        comp.quantite_requise = getStockDisponible(comp.composant_id);
    }
}

function getStockDisponible(compId) {
    const composant = composants.value.find(c => c.id === compId);
    if (composant) {
        return composant.stock_actuel || 0;
    }
    return 0;
}

function incrementQuantite(field, increment) {
    const currentValue = parseFloat(form[field]) || 0;
    form[field] = Math.max(0, currentValue + increment);
}

function incrementLigneQuantite(index, increment) {
    const currentValue = parseFloat(form.lignes[index].quantite_requise) || 0;
    form.lignes[index].quantite_requise = Math.max(0, currentValue + increment);
}

async function genererNumero() {
    try {
        const response = await axiosInstance.get('/api/ordres-production-mp/generer-code')
        form.numero = response.data.numero
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error)
        alert('Erreur lors de la génération du numéro d\'ordre')
    }
}

function resetForm() {
    Object.assign(form, {
        numero: '',
        matiere_premiere_id: '',
        quantite_a_produire: 0,
        date_debut: '',
        date_fin_prevue: '',
        statut: 'en_attente',
        priorite: 'normale',
        instructions: '',
        observations: '',
        lignes: []
    })
}

async function saveOrdre() {
    try {
        const data = {
            ...form,
            lignes: form.lignes.filter(ligne => ligne.composant_id && ligne.quantite_requise > 0)
        }

        if (editedOrdre.value) {
            await axiosInstance.put(`/api/ordres-production-mp/${editedOrdre.value.id}`, data)
        } else {
            await axiosInstance.post('/api/ordres-production-mp', data)
        }

        // Recharger les données
        const response = await axiosInstance.get('/api/ordres-production-mp')
        ordres.value = response.data

        showForm.value = false
        resetForm()
        alert(editedOrdre.value ? '✅ Ordre modifié avec succès !' : '✅ Ordre créé avec succès !')
    } catch (error) {
        console.error('Erreur lors de la sauvegarde :', error)
        alert('Erreur lors de la sauvegarde : ' + (error.response?.data?.message || error.message))
    }
}

async function demarrerOrdre(ordreId) {
    try {
        await axiosInstance.post(`/api/ordres-production-mp/${ordreId}/demarrer`)

        // Recharger les données
        const response = await axiosInstance.get('/api/ordres-production-mp')
        ordres.value = response.data

        alert('✅ Ordre démarré avec succès !')
    } catch (error) {
        console.error('Erreur lors du démarrage :', error)
        alert('Erreur lors du démarrage : ' + (error.response?.data?.message || error.message))
    }
}

function terminerOrdre(ordre) {
    ordreATerminer.value = ordre
    formTerminer.quantite_produite = ordre.quantite_a_produire
    formTerminer.temps_production_heures = ordre.temps_estime_heures || 0

    // Initialiser les quantités consommées des composants
    if (ordre.lignes) {
        ordre.lignes.forEach(ligne => {
            formTerminer.composants_consommes[ligne.composant_id] = ligne.quantite_requise || 0
        })
    }

    showTerminerForm.value = true
}

async function finaliserOrdre() {
    try {
        // Calculer le coût total si le coût unitaire est fourni
        const dataToSend = { ...formTerminer }
        if (dataToSend.cout_unitaire && dataToSend.quantite_produite) {
            dataToSend.cout_total = dataToSend.cout_unitaire * dataToSend.quantite_produite
        }

        await axiosInstance.post(`/api/ordres-production-mp/${ordreATerminer.value.id}/terminer`, dataToSend)

        // Recharger les données
        const response = await axiosInstance.get('/api/ordres-production-mp')
        ordres.value = response.data

        showTerminerForm.value = false
        ordreATerminer.value = null
        alert('✅ Ordre terminé avec succès !')
    } catch (error) {
        console.error('Erreur lors de la finalisation :', error)
        alert('Erreur lors de la finalisation : ' + (error.response?.data?.message || error.message))
    }
}

function formatDate(date) {
    if (!date) return '-'
    return new Date(date).toLocaleDateString('fr-FR')
}

function getStatutClass(statut) {
    const classes = {
        'en_attente': 'bg-yellow-100 text-yellow-800',
        'en_cours': 'bg-blue-100 text-blue-800',
        'termine': 'bg-green-100 text-green-800',
        'annule': 'bg-red-100 text-red-800'
    }
    return classes[statut] || 'bg-gray-100 text-gray-800'
}

function getStatutLabel(statut) {
    const labels = {
        'en_attente': 'En attente',
        'en_cours': 'En cours',
        'termine': 'Terminé',
        'annule': 'Annulé'
    }
    return labels[statut] || statut
}

function getPrioriteClass(priorite) {
    const classes = {
        'basse': 'bg-gray-100 text-gray-800',
        'normale': 'bg-blue-100 text-blue-800',
        'haute': 'bg-orange-100 text-orange-800',
        'urgente': 'bg-red-100 text-red-800'
    }
    return classes[priorite] || 'bg-gray-100 text-gray-800'
}

function getPrioriteLabel(priorite) {
    const labels = {
        'basse': 'Basse',
        'normale': 'Normale',
        'haute': 'Haute',
        'urgente': 'Urgente'
    }
    return labels[priorite] || priorite
}

// Fonctions helper pour récupérer les informations de la matière première sélectionnée
function getMatierePremiereNom(mpId) {
    const mp = matieresPremieres.value.find(mp => mp.id === mpId)
    return mp ? mp.nom : 'Matière première inconnue'
}

function getMatierePremiereStock(mpId) {
    const mp = matieresPremieres.value.find(mp => mp.id === mpId)
    return mp ? (mp.stock_actuel || 0) : 0
}

function getMatierePremiereUnite(mpId) {
    const mp = matieresPremieres.value.find(mp => mp.id === mpId)
    return mp ? mp.unite : ''
}
</script>
