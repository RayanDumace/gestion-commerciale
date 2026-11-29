<template>
    <div class="space-y-6">
        <!-- En-tête -->
        <div class="mb-6 rounded-lg border border-gray-200 bg-white p-6 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold text-green-700">💰 Gestion des Taux de Remise</h2>
                    <p class="mt-1 text-gray-600">Configuration et suivi des taux de remise applicables</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="exportData"
                        class="flex items-center gap-2 rounded-lg bg-blue-500 px-4 py-2 font-medium text-white shadow-lg transition-all duration-200 hover:bg-blue-600"
                    >
                        📊 Exporter
                    </button>
                    <button
                        @click="showMotifManager = true"
                        class="flex items-center gap-2 rounded-lg bg-purple-500 px-4 py-2 font-medium text-white shadow-lg transition-all duration-200 hover:bg-purple-600"
                    >
                        🛠️ Gérer les Motifs
                    </button>
                    <button
                        @click="showAdd = true"
                        class="flex items-center gap-2 rounded-lg bg-green-500 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:bg-green-600"
                    >
                        ➕ Ajouter une Remise
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4 lg:grid-cols-6">
            <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-blue-100 p-2">
                        <span class="text-xl text-blue-600">📊</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-blue-600">Total</p>
                        <p class="text-2xl font-bold text-blue-900">{{ stats.total || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-2">
                        <span class="text-xl text-green-600">✅</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-green-600">Actifs</p>
                        <p class="text-2xl font-bold text-green-900">{{ stats.actifs || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-red-400 bg-red-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-red-100 p-2">
                        <span class="text-xl text-red-600">🔴</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-red-600">Inactifs</p>
                        <p class="text-2xl font-bold text-red-900">{{ stats.inactifs || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-yellow-100 p-2">
                        <span class="text-xl text-yellow-600">⏳</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-yellow-600">En attente</p>
                        <p class="text-2xl font-bold text-yellow-900">{{ stats.en_attente || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-gray-400 bg-gray-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-gray-100 p-2">
                        <span class="text-xl text-gray-600">⏰</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-gray-600">Expirés</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.expires || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-purple-100 p-2">
                        <span class="text-xl text-purple-600">💰</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-purple-600">% Pourcentage</p>
                        <p class="text-2xl font-bold text-purple-900">{{ stats.par_type?.pourcentage || 0 }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-lg border bg-white p-6 shadow">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de Recherche</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        placeholder="Code, libellé..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Type</label>
                    <select
                        v-model="filtres.type_remise"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                    >
                        <option value="">Tous les types</option>
                        <option value="pourcentage">📊 Pourcentage</option>
                        <option value="montant_fixe">💰 Montant Fixe</option>
                        <option value="quantite">📦 Quantité</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie Client</label>
                    <select
                        v-model="filtres.categorie_client"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                    >
                        <option value="">Toutes les catégories</option>
                        <option value="particulier">👤 Particulier</option>
                        <option value="professionnel">🏢 Professionnel</option>
                        <option value="gros_client">🏭 Gros Client</option>
                        <option value="distributeur">🚚 Distributeur</option>
                        <option value="tous">🌍 Tous</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="Actif">🟢 Actif</option>
                        <option value="Inactif">🔴 Inactif</option>
                        <option value="En attente">🟡 En attente</option>
                        <option value="Expiré">⚫ Expiré</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button
                    @click="reinitialiserFiltres"
                    class="rounded-lg bg-gray-500 px-4 py-2 text-white transition-all duration-200 hover:bg-gray-600"
                >
                    🔄 Réinitialiser
                </button>
            </div>
        </div>

        <!-- Tableau -->
        <div class="overflow-hidden rounded-lg border bg-white shadow">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Libellé</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Taux</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Catégorie</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Motifs</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr v-for="remise in remisesFiltrees" :key="remise.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ remise.code }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <div class="font-medium">{{ remise.libelle }}</div>
                            <div v-if="remise.description" class="text-xs text-gray-500">{{ remise.description }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', remise.type_remise_class]">
                                {{ remise.type_remise_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ formatMontantRemise(remise) }}</td>
                        <td class="px-4 py-3">
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', remise.categorie_client_class]">
                                {{ remise.categorie_client_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-for="motif in remise.motifs"
                                    :key="motif.id"
                                    :class="['inline-flex rounded-full border px-2 py-1 text-xs font-semibold', motif.couleur_class]"
                                >
                                    {{ motif.icone }} {{ motif.libelle }}
                                </span>
                                <span v-if="!remise.motifs || remise.motifs.length === 0" class="text-xs text-gray-400"> Aucun motif </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', remise.statut_class]">
                                {{ remise.statut }}
                            </span>
                        </td>
                        <td class="space-x-2 px-4 py-3 text-sm font-medium">
                            <button @click="editerRemise(remise)" class="text-blue-600 hover:text-blue-900">✏️ Modifier</button>
                            <button @click="confirmDelete(remise.id)" class="text-red-600 hover:text-red-900">🗑️ Supprimer</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal de gestion des motifs -->
        <div v-if="showMotifManager" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-bold text-gray-900">🛠️ Gestion des Motifs de Remise</h3>
                        <button @click="fermerMotifManager" class="text-gray-400 hover:text-gray-600">
                            <span class="text-2xl">×</span>
                        </button>
                    </div>
                </div>

                <div class="p-6">
                    <!-- Formulaire d'ajout de motif -->
                    <div class="mb-6 rounded-lg border bg-gray-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold">➕ Ajouter un nouveau motif</h4>
                        <form @submit.prevent="ajouterMotif" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Code *</label>
                                <input
                                    v-model="motifForm.code"
                                    placeholder="Ex: FIDELITE"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Libellé *</label>
                                <input
                                    v-model="motifForm.libelle"
                                    placeholder="Ex: Fidélité Client"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie *</label>
                                <select v-model="motifForm.categorie" class="w-full rounded-md border border-gray-300 px-3 py-2" required>
                                    <option value="">Sélectionner une catégorie</option>
                                    <option v-for="(label, value) in motifOptions.categories" :key="value" :value="value">
                                        {{ label }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Couleur *</label>
                                <select v-model="motifForm.couleur" class="w-full rounded-md border border-gray-300 px-3 py-2" required>
                                    <option value="">Sélectionner une couleur</option>
                                    <option v-for="(label, value) in motifOptions.couleurs" :key="value" :value="value">
                                        {{ label }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Icône</label>
                                <input v-model="motifForm.icone" placeholder="Ex: 👥" class="w-full rounded-md border border-gray-300 px-3 py-2" />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Ordre</label>
                                <input
                                    v-model="motifForm.ordre"
                                    type="number"
                                    placeholder="0"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2"
                                />
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-gray-700">Description</label>
                                <textarea
                                    v-model="motifForm.description"
                                    placeholder="Description du motif"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2"
                                    rows="2"
                                ></textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label class="flex items-center">
                                    <input v-model="motifForm.actif" type="checkbox" class="rounded border-gray-300 text-green-600" />
                                    <span class="ml-2 text-sm text-gray-700">Actif</span>
                                </label>
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="rounded-md bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                                    ➕ Ajouter le motif
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Liste des motifs existants -->
                    <div>
                        <h4 class="mb-4 text-lg font-semibold">📋 Motifs existants</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <div v-for="motif in motifs" :key="motif.id" class="rounded-lg border p-4 transition-shadow hover:shadow-md">
                                <div class="mb-2 flex items-start justify-between">
                                    <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', motif.couleur_class]">
                                        {{ motif.icone }} {{ motif.libelle }}
                                    </span>
                                    <div class="flex space-x-1">
                                        <button @click="editerMotif(motif)" class="text-sm text-blue-600 hover:text-blue-800">✏️</button>
                                        <button @click="supprimerMotif(motif.id)" class="text-sm text-red-600 hover:text-red-800">🗑️</button>
                                    </div>
                                </div>
                                <div class="mb-2 text-sm text-gray-600">{{ motif.description || 'Aucune description' }}</div>
                                <div class="text-xs text-gray-500">
                                    <div>Code: {{ motif.code }}</div>
                                    <div>Catégorie: {{ motif.categorie_label }}</div>
                                    <div>Utilisé par {{ motif.nombre_remises }} remise(s)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire modal -->
        <div v-if="showAdd || editedRemise" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b p-6">
                    <h3 class="text-xl font-bold text-gray-900">{{ editedRemise ? 'Modifier' : 'Ajouter' }} une Remise</h3>
                </div>

                <form @submit.prevent="sauvegarderRemise" class="space-y-6 p-6">
                    <!-- Informations de base -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Code *</label>
                            <div class="flex space-x-2">
                                <input
                                    v-model="form.code"
                                    placeholder="Code unique"
                                    class="flex-1 rounded-md border border-gray-300 px-3 py-2"
                                    required
                                />
                                <button
                                    type="button"
                                    @click="genererCodeRemise"
                                    class="rounded-md bg-gray-500 px-3 py-2 text-white hover:bg-gray-600"
                                >
                                    🔄 Générer
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Libellé *</label>
                            <input
                                v-model="form.libelle"
                                placeholder="Nom de la remise"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                                required
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Description</label>
                        <textarea
                            v-model="form.description"
                            placeholder="Description détaillée"
                            rows="3"
                            class="w-full rounded-md border border-gray-300 px-3 py-2"
                        ></textarea>
                    </div>

                    <!-- Configuration -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Type de Remise *</label>
                            <select
                                v-model="form.type_remise"
                                @change="onTypeChange"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                                required
                            >
                                <option value="">Sélectionner un type</option>
                                <option value="pourcentage">📊 Pourcentage</option>
                                <option value="montant_fixe">💰 Montant Fixe</option>
                                <option value="quantite">📦 Quantité</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Taux de Remise *</label>
                            <input
                                v-model="form.taux_remise"
                                type="number"
                                step="0.01"
                                :placeholder="getPlaceholderTaux()"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                                required
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie Client *</label>
                            <select v-model="form.categorie_client" class="w-full rounded-md border border-gray-300 px-3 py-2" required>
                                <option value="">Sélectionner une catégorie</option>
                                <option value="particulier">👤 Particulier</option>
                                <option value="professionnel">🏢 Professionnel</option>
                                <option value="gros_client">🏭 Gros Client</option>
                                <option value="distributeur">🚚 Distributeur</option>
                                <option value="tous">🌍 Tous</option>
                            </select>
                        </div>
                    </div>

                    <!-- Conditions -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Montant Minimum</label>
                            <input
                                v-model="form.montant_minimum"
                                type="number"
                                step="0.01"
                                placeholder="Montant minimum"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Montant Maximum</label>
                            <input
                                v-model="form.montant_maximum"
                                type="number"
                                step="0.01"
                                placeholder="Montant maximum"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Quantité Minimum</label>
                            <input
                                v-model="form.quantite_minimum"
                                type="number"
                                placeholder="Quantité minimum"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Quantité Maximum</label>
                            <input
                                v-model="form.quantite_maximum"
                                type="number"
                                placeholder="Quantité maximum"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                            />
                        </div>
                    </div>

                    <!-- Période -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Date de Début</label>
                            <input v-model="form.date_debut" type="date" class="w-full rounded-md border border-gray-300 px-3 py-2" />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Date de Fin</label>
                            <input v-model="form.date_fin" type="date" class="w-full rounded-md border border-gray-300 px-3 py-2" />
                        </div>
                    </div>

                    <!-- Options -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Compte Comptable</label>
                            <input
                                v-model="form.compte_comptable"
                                placeholder="Ex: 7090, 6090, 7070..."
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                            />
                        </div>

                        <div class="flex items-center space-x-4">
                            <label class="flex items-center">
                                <input v-model="form.actif" type="checkbox" class="rounded border-gray-300 text-green-600" />
                                <span class="ml-2 text-sm text-gray-700">Actif</span>
                            </label>

                            <label class="flex items-center">
                                <input v-model="form.cumulable" type="checkbox" class="rounded border-gray-300 text-green-600" />
                                <span class="ml-2 text-sm text-gray-700">Cumulable</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Motifs de Remise</label>
                        <div class="space-y-3">
                            <div class="mb-2 text-sm text-gray-600">Sélectionner les motifs applicables :</div>
                            <div class="grid max-h-48 grid-cols-2 gap-3 overflow-y-auto rounded-md border border-gray-200 p-3 md:grid-cols-3">
                                <label
                                    v-for="motif in motifsActifs"
                                    :key="motif.id"
                                    class="flex cursor-pointer items-center space-x-2 rounded border p-2 hover:bg-gray-50"
                                >
                                    <input type="checkbox" :value="motif.id" v-model="form.motifs" class="rounded border-gray-300 text-green-600" />
                                    <span class="text-sm">{{ motif.affichage_complet }}</span>
                                </label>
                            </div>
                            <div v-if="form.motifs.length > 0" class="text-sm text-gray-600">Motifs sélectionnés : {{ getMotifsSelectionnes() }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                        <textarea
                            v-model="form.notes"
                            placeholder="Notes internes"
                            rows="3"
                            class="w-full rounded-md border border-gray-300 px-3 py-2"
                        ></textarea>
                    </div>

                    <!-- Boutons -->
                    <div class="flex justify-end space-x-3 border-t pt-4">
                        <button type="button" @click="fermerForm" class="rounded-md bg-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-400">
                            Annuler
                        </button>
                        <button type="submit" class="rounded-md bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                            {{ editedRemise ? 'Mettre à jour' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { computed, onMounted, ref } from 'vue';

// Références réactives
const remises = ref([]);
const stats = ref({});
const motifs = ref([]);
const motifsActifs = ref([]);
const motifOptions = ref({
    categories: {},
    couleurs: {},
});

const form = ref({
    code: '',
    libelle: '',
    description: '',
    taux_remise: '',
    type_remise: '',
    categorie_client: '',
    actif: true,
    date_debut: '',
    date_fin: '',
    montant_minimum: '',
    montant_maximum: '',
    quantite_minimum: '',
    quantite_maximum: '',
    cumulable: false,
    compte_comptable: '',
    notes: '',
    motifs: [],
});

const motifForm = ref({
    code: '',
    libelle: '',
    description: '',
    categorie: '',
    icone: '',
    couleur: '#6B7280',
    actif: true,
    ordre: 0,
});

const showAdd = ref(false);
const editedRemise = ref(null);
const showMotifManager = ref(false);
const editedMotif = ref(null);
const filtres = ref({
    recherche: '',
    type_remise: '',
    categorie_client: '',
    statut: '',
});

// Computed properties
const remisesFiltrees = computed(() => {
    return remises.value.filter((remise) => {
        const matchRecherche =
            !filtres.value.recherche ||
            remise.code?.toLowerCase().includes(filtres.value.recherche.toLowerCase()) ||
            remise.libelle?.toLowerCase().includes(filtres.value.recherche.toLowerCase());

        const matchType = !filtres.value.type_remise || remise.type_remise === filtres.value.type_remise;
        const matchCategorie = !filtres.value.categorie_client || remise.categorie_client === filtres.value.categorie_client;
        const matchStatut = !filtres.value.statut || remise.statut === filtres.value.statut;

        return matchRecherche && matchType && matchCategorie && matchStatut;
    });
});

// Méthodes
onMounted(() => {
    chargerRemises();
    chargerStatistiques();
    chargerMotifs();
    chargerMotifsActifs();
    chargerMotifOptions();
});

async function chargerRemises() {
    try {
        const response = await axiosInstance.get('/remises');
        remises.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des remises:', error);
    }
}

async function chargerStatistiques() {
    try {
        const response = await axiosInstance.get('/remises/statistiques');
        stats.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
}

async function sauvegarderRemise() {
    try {
        // Préparation des données avec formatage des dates
        const dataToSend = {
            ...form.value,
            date_debut: form.value.date_debut ? new Date(form.value.date_debut).toISOString() : null,
            date_fin: form.value.date_fin ? new Date(form.value.date_fin).toISOString() : null,
        };

        if (editedRemise.value) {
            await axiosInstance.put(`/remises/${routeIdentifier(editedRemise.value)}`, dataToSend);
        } else {
            await axiosInstance.post('/remises', dataToSend);
        }

        await chargerRemises();
        await chargerStatistiques();
        fermerForm();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

        // Afficher les erreurs de validation
        if (error.response && error.response.status === 422) {
            const errors = error.response.data.errors;
            if (errors) {
                let errorMessage = 'Erreurs de validation:\n';
                Object.keys(errors).forEach((field) => {
                    errorMessage += `- ${field}: ${errors[field].join(', ')}\n`;
                });
                alert(errorMessage);
            } else {
                alert('Erreur de validation des données');
            }
        } else {
            alert('Erreur lors de la sauvegarde: ' + (error.response?.data?.message || error.message));
        }
    }
}

async function genererCodeRemise() {
    if (!form.value.type_remise) {
        alert("Veuillez d'abord sélectionner un type de remise");
        return;
    }

    try {
        const response = await axiosInstance.post('/remises/generer-code', {
            type_remise: form.value.type_remise,
        });
        form.value.code = response.data.code;
    } catch (error) {
        console.error('Erreur lors de la génération du code:', error);
    }
}

function formatDateForInput(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toISOString().split('T')[0];
}

function editerRemise(remise) {
    editedRemise.value = remise;
    form.value = {
        code: remise.code,
        libelle: remise.libelle,
        description: remise.description || '',
        taux_remise: remise.taux_remise,
        type_remise: remise.type_remise,
        categorie_client: remise.categorie_client,
        actif: remise.actif,
        date_debut: formatDateForInput(remise.date_debut),
        date_fin: formatDateForInput(remise.date_fin),
        montant_minimum: remise.montant_minimum || '',
        montant_maximum: remise.montant_maximum || '',
        quantite_minimum: remise.quantite_minimum || '',
        quantite_maximum: remise.quantite_maximum || '',
        cumulable: remise.cumulable,
        compte_comptable: remise.compte_comptable || '',
        notes: remise.notes || '',
        motifs: remise.motifs ? remise.motifs.map((m) => m.id) : [],
    };
}

async function confirmDelete(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette remise ?')) {
        try {
            await axiosInstance.delete(`/remises/${id}`);
            await chargerRemises();
            await chargerStatistiques();
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
        }
    }
}

function fermerForm() {
    showAdd.value = false;
    editedRemise.value = null;
    resetForm();
}

function fermerMotifManager() {
    showMotifManager.value = false;
    editedMotif.value = null;
    resetMotifForm();
}

function resetForm() {
    form.value = {
        code: '',
        libelle: '',
        description: '',
        taux_remise: '',
        type_remise: '',
        categorie_client: '',
        actif: true,
        date_debut: '',
        date_fin: '',
        montant_minimum: '',
        montant_maximum: '',
        quantite_minimum: '',
        quantite_maximum: '',
        cumulable: false,
        compte_comptable: '7090', // Compte par défaut pour les remises
        notes: '',
        motifs: [],
    };
}

function onTypeChange() {
    if (form.value.type_remise && !form.value.code) {
        genererCodeRemise();
    }

    // Générer le compte comptable par défaut si vide
    if (form.value.type_remise && !form.value.compte_comptable) {
        form.value.compte_comptable = genererCompteComptable(form.value.type_remise);
    }
}

function genererCompteComptable(typeRemise) {
    const comptesParType = {
        pourcentage: '7090', // RRR accordés
        montant_fixe: '6090', // RRR obtenus
        quantite: '7070', // Ventes de marchandises
    };

    return comptesParType[typeRemise] || '7090';
}

function getPlaceholderTaux() {
    switch (form.value.type_remise) {
        case 'pourcentage':
            return 'Ex: 15 pour 15%';
        case 'montant_fixe':
            return 'Ex: 10 pour 10FCFA';
        case 'quantite':
            return 'Ex: 2 pour 2FCFA/unité';
        default:
            return 'Taux de remise';
    }
}

function reinitialiserFiltres() {
    Object.assign(filtres.value, {
        recherche: '',
        type_remise: '',
        categorie_client: '',
        statut: '',
    });
}

function exportData() {
    // Logique d'export des données
}

function refreshData() {
    Promise.all([chargerRemises(), chargerStatistiques()]);
}

function formatMontantRemise(remise) {
    const taux = Math.round(remise.taux_remise);
    switch (remise.type_remise) {
        case 'pourcentage':
            return `${taux}%`;
        case 'montant_fixe':
            return `${taux} FCFA`;
        case 'quantite':
            return `${taux} FCFA/unité`;
        default:
            return `${taux}`;
    }
}

// Fonctions pour les motifs
async function chargerMotifs() {
    try {
        const response = await axiosInstance.get('/motifs-remise');
        motifs.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des motifs:', error);
    }
}

async function chargerMotifsActifs() {
    try {
        const response = await axiosInstance.get('/motifs-remise/actifs');
        motifsActifs.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des motifs actifs:', error);
    }
}

async function chargerMotifOptions() {
    try {
        const response = await axiosInstance.get('/motifs-remise/options');
        motifOptions.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des options:', error);
    }
}

async function ajouterMotif() {
    try {
        if (editedMotif.value) {
            await axiosInstance.put(`/motifs-remise/${routeIdentifier(editedMotif.value)}`, motifForm.value);
        } else {
            await axiosInstance.post('/motifs-remise', motifForm.value);
        }

        await chargerMotifs();
        await chargerMotifsActifs();
        resetMotifForm();
        editedMotif.value = null;
    } catch (error) {
        console.error("Erreur lors de l'ajout du motif:", error);
        alert("Erreur lors de l'ajout du motif: " + (error.response?.data?.message || error.message));
    }
}

function editerMotif(motif) {
    editedMotif.value = motif;
    motifForm.value = {
        code: motif.code,
        libelle: motif.libelle,
        description: motif.description || '',
        categorie: motif.categorie,
        icone: motif.icone || '',
        couleur: motif.couleur || '#6B7280',
        actif: motif.actif,
        ordre: motif.ordre || 0,
    };
}

async function supprimerMotif(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce motif ?')) {
        try {
            await axiosInstance.delete(`/motifs-remise/${id}`);
            await chargerMotifs();
            await chargerMotifsActifs();
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
            alert('Erreur lors de la suppression: ' + (error.response?.data?.message || error.message));
        }
    }
}

function resetMotifForm() {
    motifForm.value = {
        code: '',
        libelle: '',
        description: '',
        categorie: '',
        icone: '',
        couleur: '#6B7280',
        actif: true,
        ordre: 0,
    };
}

function getMotifsSelectionnes() {
    if (!form.value.motifs || form.value.motifs.length === 0) {
        return 'Aucun motif sélectionné';
    }

    const motifsSelectionnes = motifsActifs.value.filter((motif) => form.value.motifs.includes(motif.id));

    return motifsSelectionnes.map((motif) => motif.affichage_complet).join(', ');
}
</script>
