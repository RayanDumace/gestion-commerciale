<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">📋 Bordereau de Livraison Partielle</h1>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_bordereaux }}</div>
                <div class="text-sm text-blue-700">Total bordereaux</div>
            </div>
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-2xl font-bold text-green-600">{{ stats.bordereaux_valides }}</div>
                <div class="text-sm text-green-700">Validés</div>
            </div>
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <div class="text-2xl font-bold text-yellow-600">{{ stats.bordereaux_en_attente }}</div>
                <div class="text-sm text-yellow-700">En attente</div>
            </div>
            <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                <div class="text-2xl font-bold text-purple-600">{{ stats.livraisons_partielles }}</div>
                <div class="text-sm text-purple-700">Livraisons partielles</div>
            </div>
        </div>

        <!-- Interface principale -->
        <div class="rounded-lg bg-white p-6 shadow">
            <div class="mb-6 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-blue-700">📋 Création d'un Bordereau Partiel</h3>
                <button @click="ouvrirModalBordereau()" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                    ➕ Nouveau bordereau
                </button>
            </div>

            <!-- Formulaire de création de bordereau -->
            <form @submit.prevent="creerBordereau" class="space-y-6">
                <!-- Informations de base -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date bordereau</label>
                        <input type="date" v-model="formBordereau.date_bordereau" class="input" required />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">👤 Client</label>
                        <select v-model="formBordereau.client_id" @change="chargerFacturesClient" class="input" required>
                            <option value="">Sélectionner un client</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.nom }} - {{ client.code }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">🏢 Agence</label>
                        <select v-model="formBordereau.agence_id" @change="chargerArticlesAgence" class="input" required>
                            <option value="">Sélectionner une agence</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📄 Facture de référence (optionnel)</label>
                        <div class="relative">
                            <input
                                type="text"
                                v-model="rechercheFacture"
                                @input="rechercherFactures"
                                @focus="afficherSuggestions = true"
                                class="input pr-10"
                                placeholder="Rechercher par code facture..."
                            />
                            <div
                                v-if="afficherSuggestions && suggestionsFactures.length > 0"
                                class="absolute z-10 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                            >
                                <div
                                    v-for="facture in suggestionsFactures"
                                    :key="facture.id"
                                    @click="selectionnerFacture(facture)"
                                    class="cursor-pointer border-b border-gray-200 px-4 py-2 last:border-b-0 hover:bg-gray-100"
                                >
                                    <div class="font-medium">{{ facture.code_facture }}</div>
                                    <div class="text-sm text-gray-600">{{ displayNumber(facture.montant_ttc) }} FCFA</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informations de livraison -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📋 Numéro bordereau</label>
                        <input type="text" v-model="formBordereau.numero_bordereau" class="input" readonly />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📍 Adresse de livraison</label>
                        <input type="text" v-model="formBordereau.adresse_livraison" class="input" placeholder="Adresse complète..." required />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📞 Contact livraison</label>
                        <input type="text" v-model="formBordereau.contact_livraison" class="input" placeholder="Nom et téléphone..." required />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">👤 Client</label>
                        <input type="text" v-model="formBordereau.client_nom" class="input" readonly />
                    </div>
                </div>

                <!-- Détails de la facture -->
                <div v-if="detailsFacture" class="rounded-lg bg-gray-50 p-4">
                    <h4 class="mb-3 font-semibold text-gray-800">📋 Détails de la facture de référence</h4>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Code facture</label>
                            <div class="text-sm font-medium">{{ detailsFacture.code_facture }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Date facture</label>
                            <div class="text-sm font-medium">{{ detailsFacture.date_facture }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Total commandé</label>
                            <div class="text-sm font-medium">{{ detailsFacture.total_commande }} articles</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Montant TTC</label>
                            <div class="text-sm font-medium">{{ displayNumber(detailsFacture.montant_ttc) }} FCFA</div>
                        </div>
                    </div>
                </div>

                <!-- Articles du bordereau -->
                <div>
                    <div class="mb-3 flex items-center justify-between border-b pb-2">
                        <h4 class="flex items-center gap-2 text-lg font-semibold text-gray-800">
                            📦 Articles du bordereau <span class="text-red-500">*</span>
                        </h4>
                        <button
                            type="button"
                            @click="ajouterLigne"
                            class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-1.5 text-white shadow hover:bg-blue-700"
                        >
                            ➕ Ajouter un article
                        </button>
                    </div>

                    <div
                        v-for="(ligne, index) in formBordereau.lignes"
                        :key="index"
                        class="grid grid-cols-1 items-end gap-3 border-b border-gray-100 py-3 md:grid-cols-8"
                    >
                        <!-- Recherche d'article -->
                        <div class="relative md:col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-600">Article</label>
                            <input
                                v-model="ligne.designation"
                                @input="chercherArticles(ligne.designation, ligne)"
                                @blur="masquerSuggestions(ligne)"
                                @focus="chercherArticles(ligne.designation, ligne)"
                                placeholder="Nom de l'article"
                                class="w-full rounded border px-3 py-2 shadow-sm"
                            />
                            <ul
                                v-if="ligne.suggestions?.length"
                                class="absolute z-10 mt-1 max-h-48 w-full overflow-auto rounded border border-gray-300 bg-white text-sm shadow-md"
                            >
                                <li
                                    v-for="s in ligne.suggestions"
                                    :key="s.id"
                                    @click="choisirArticle(index, s)"
                                    :class="['cursor-pointer px-3 py-1', s.stock > 0 ? 'hover:bg-blue-50' : 'opacity-60 hover:bg-red-50']"
                                >
                                    <div class="flex items-center justify-between">
                                        <span>{{ s.designation }}</span>
                                        <span :class="['text-xs', s.stock > 0 ? 'text-gray-500' : 'font-semibold text-red-600']">
                                            Stock: {{ displayNumber(s.stock || 0) }}
                                            <span v-if="s.stock <= 0" class="ml-1">(Rupture)</span>
                                        </span>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-600">Qté</label>
                            <input
                                v-model.number="ligne.quantite"
                                type="number"
                                min="1"
                                :max="ligne.stock_disponible || 1"
                                :class="[
                                    'w-full rounded border px-3 py-2 shadow-sm',
                                    ligne.quantite > (ligne.stock_disponible || 0) ? 'border-red-500 bg-red-50' : '',
                                ]"
                                @input="calculerMontantLigne(ligne)"
                            />
                            <div v-if="ligne.stock_disponible !== undefined" class="mt-1 text-xs">
                                <span :class="ligne.quantite > ligne.stock_disponible ? 'font-semibold text-red-600' : 'text-gray-600'">
                                    Stock disponible : {{ displayNumber(ligne.stock_disponible) }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-600">Prix HT</label>
                            <input
                                v-model.number="ligne.prix_unitaire"
                                type="number"
                                step="0.01"
                                class="w-full rounded border px-3 py-2 text-right shadow-sm"
                                placeholder="0"
                                @input="calculerMontantLigne(ligne)"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-600">TVA (%)</label>
                            <input
                                v-model.number="ligne.taux_tva"
                                type="number"
                                step="0.01"
                                class="w-full rounded border px-3 py-2 text-right shadow-sm"
                                placeholder="0"
                                @input="calculerMontantLigne(ligne)"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-600">Montant HT</label>
                            <input
                                :value="formaterPrix(ligne.montant_ht || 0)"
                                type="text"
                                class="w-full rounded border px-3 py-2 text-right shadow-sm"
                                readonly
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-600">Montant TVA</label>
                            <input
                                :value="formaterPrix(ligne.montant_tva || 0)"
                                type="text"
                                class="w-full rounded border px-3 py-2 text-right shadow-sm"
                                readonly
                            />
                        </div>
                        <div class="flex justify-center">
                            <button @click="supprimerLigne(index)" class="text-red-600 hover:text-red-800" title="Supprimer">🗑️</button>
                        </div>
                    </div>
                </div>

                <!-- Totaux du bordereau -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📦 Total articles</label>
                        <input :value="formBordereau.total_articles" type="text" class="input" readonly />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">💰 Montant HT</label>
                        <input :value="formaterPrix(formBordereau.montant_ht)" type="text" class="input" readonly />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">💰 Montant TVA</label>
                        <input :value="formaterPrix(formBordereau.montant_tva)" type="text" class="input" readonly />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">💰 Montant TTC</label>
                        <input :value="formaterPrix(formBordereau.montant_ttc)" type="text" class="input" readonly />
                    </div>
                </div>

                <!-- Informations logistiques -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">🚛 Transporteur</label>
                        <select v-model="formBordereau.transporteur_id" class="input">
                            <option value="">Sélectionner un transporteur</option>
                            <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.id">
                                {{ transporteur.nom }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date de livraison prévue</label>
                        <input type="date" v-model="formBordereau.date_livraison_prevue" class="input" required />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">⏰ Heure de livraison</label>
                        <input type="time" v-model="formBordereau.heure_livraison" class="input" />
                    </div>
                </div>

                <!-- Observations -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📝 Observations</label>
                    <textarea
                        v-model="formBordereau.observations"
                        class="input"
                        rows="3"
                        placeholder="Instructions spéciales, accès, horaires..."
                    ></textarea>
                </div>

                <!-- Boutons d'action -->
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="annulerBordereau" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">
                        ❌ Annuler
                    </button>
                    <button
                        type="button"
                        @click="previsualiserBordereau"
                        class="rounded bg-green-600 px-4 py-2 text-white transition hover:bg-green-700"
                    >
                        👁️ Prévisualiser
                    </button>
                    <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">💾 Créer le bordereau</button>
                </div>
            </form>
        </div>

        <!-- Liste des bordereaux -->
        <div class="mt-6 rounded-lg bg-white p-6 shadow">
            <h3 class="mb-4 text-lg font-semibold text-blue-700">📋 Bordereaux récents</h3>

            <!-- Filtres -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                    <input
                        type="text"
                        v-model="filtres.recherche"
                        @input="rechercheDynamique"
                        class="input"
                        placeholder="Numéro bordereau, client..."
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                    <select v-model="filtres.statut" @change="rechercheDynamique" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="valide">Validé</option>
                        <option value="en_attente">En attente</option>
                        <option value="livre">Livré</option>
                        <option value="annule">Annulé</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date début</label>
                    <input type="date" v-model="filtres.date_debut" @change="rechercheDynamique" class="input" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date fin</label>
                    <input type="date" v-model="filtres.date_fin" @change="rechercheDynamique" class="input" />
                </div>
            </div>

            <!-- Tableau des bordereaux -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Numéro bordereau</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Facture</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Articles</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Montant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="bordereau in bordereaux" :key="bordereau.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ bordereau.numero_bordereau }}</div>
                                <div class="text-sm text-gray-500">{{ bordereau.date_bordereau }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ bordereau.client }}</td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ bordereau.facture_reference }}</td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ bordereau.nombre_articles }} articles</td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ displayNumber(bordereau.montant_ttc) }} FCFA</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(bordereau.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ bordereau.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <button @click="voirDetails(bordereau)" class="mr-3 text-green-600 hover:text-green-900">👁️</button>
                                <button @click="imprimerBordereau(bordereau)" class="mr-3 text-blue-600 hover:text-blue-900">🖨️</button>
                                <button
                                    @click="validerBordereau(bordereau)"
                                    v-if="bordereau.statut === 'en_attente'"
                                    class="text-orange-600 hover:text-orange-900"
                                >
                                    ✅
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal de prévisualisation -->
        <div
            v-if="afficherModalPrevisualisation"
            class="bg-opacity-50 modal-print-content fixed inset-0 z-50 flex items-center justify-center bg-black"
        >
            <div class="mx-4 max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <!-- En-tête de la modal -->
                <div class="no-print flex items-center justify-between border-b border-gray-200 p-6">
                    <h2 class="text-2xl font-bold text-blue-700">👁️ Prévisualisation du Bordereau</h2>
                    <button @click="afficherModalPrevisualisation = false" class="text-2xl font-bold text-gray-500 hover:text-gray-700">×</button>
                </div>

                <!-- Contenu de la prévisualisation -->
                <div class="p-6">
                    <!-- En-tête du bordereau -->
                    <div class="mb-6 text-center">
                        <h1 class="mb-2 text-3xl font-bold text-blue-800">BORDEREAU DE LIVRAISON</h1>
                        <div class="text-lg text-gray-600">{{ formBordereau.numero_bordereau }}</div>
                    </div>

                    <!-- Informations principales -->
                    <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <h3 class="mb-3 font-semibold text-gray-800">📋 Informations générales</h3>
                            <div class="space-y-2 text-sm">
                                <div><span class="font-medium">Date :</span> {{ formBordereau.date_bordereau }}</div>
                                <div><span class="font-medium">Client :</span> {{ formBordereau.client_nom }}</div>
                                <div><span class="font-medium">Adresse de livraison :</span> {{ formBordereau.adresse_livraison }}</div>
                                <div><span class="font-medium">Contact :</span> {{ formBordereau.contact_livraison }}</div>
                            </div>
                        </div>
                        <div>
                            <h3 class="mb-3 font-semibold text-gray-800">🚛 Informations logistiques</h3>
                            <div class="space-y-2 text-sm">
                                <div><span class="font-medium">Date de livraison prévue :</span> {{ formBordereau.date_livraison_prevue }}</div>
                                <div><span class="font-medium">Heure de livraison :</span> {{ formBordereau.heure_livraison }}</div>
                                <div v-if="formBordereau.facture_id">
                                    <span class="font-medium">Facture de référence :</span> {{ rechercheFacture }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tableau des articles -->
                    <div class="mb-6">
                        <h3 class="mb-3 font-semibold text-gray-800">📦 Articles à livrer</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full border border-gray-300">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="border border-gray-300 px-3 py-2 text-left text-sm font-medium text-gray-700">Article</th>
                                        <th class="border border-gray-300 px-3 py-2 text-left text-sm font-medium text-gray-700">Code</th>
                                        <th class="border border-gray-300 px-3 py-2 text-center text-sm font-medium text-gray-700">Qté</th>
                                        <th class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">Prix HT</th>
                                        <th class="border border-gray-300 px-3 py-2 text-center text-sm font-medium text-gray-700">TVA %</th>
                                        <th class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">Montant HT</th>
                                        <th class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">Montant TVA</th>
                                        <th class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">Montant TTC</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(ligne, index) in formBordereau.lignes" :key="index" class="hover:bg-gray-50">
                                        <td class="border border-gray-300 px-3 py-2 text-sm">{{ ligne.designation }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm">{{ ligne.code_article }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center text-sm">{{ displayNumber(ligne.quantite) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-right text-sm">{{ formaterPrix(ligne.prix_unitaire) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center text-sm">{{ displayNumber(ligne.taux_tva) }}%</td>
                                        <td class="border border-gray-300 px-3 py-2 text-right text-sm">{{ formaterPrix(ligne.montant_ht) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-right text-sm">{{ formaterPrix(ligne.montant_tva) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-right text-sm font-medium">
                                            {{ formaterPrix(ligne.montant_ttc) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totaux -->
                    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div class="rounded-lg bg-gray-50 p-4">
                            <div class="text-sm text-gray-600">📦 Total articles</div>
                            <div class="text-xl font-bold text-gray-800">{{ formBordereau.total_articles }}</div>
                        </div>
                        <div class="rounded-lg bg-blue-50 p-4">
                            <div class="text-sm text-blue-600">💰 Montant HT</div>
                            <div class="text-xl font-bold text-blue-800">{{ formaterPrix(formBordereau.montant_ht) }}</div>
                        </div>
                        <div class="rounded-lg bg-green-50 p-4">
                            <div class="text-sm text-green-600">💰 Montant TVA</div>
                            <div class="text-xl font-bold text-green-800">{{ formaterPrix(formBordereau.montant_tva) }}</div>
                        </div>
                        <div class="rounded-lg bg-purple-50 p-4">
                            <div class="text-sm text-purple-600">💰 Montant TTC</div>
                            <div class="text-xl font-bold text-purple-800">{{ formaterPrix(formBordereau.montant_ttc) }}</div>
                        </div>
                    </div>

                    <!-- Observations -->
                    <div v-if="formBordereau.observations" class="mb-6">
                        <h3 class="mb-2 font-semibold text-gray-800">📝 Observations</h3>
                        <div class="rounded-lg bg-gray-50 p-4 text-sm">
                            {{ formBordereau.observations }}
                        </div>
                    </div>

                    <!-- Espaces pour signatures -->
                    <div class="mt-8 grid grid-cols-1 gap-6 border-t border-gray-300 pt-6 md:grid-cols-3">
                        <div class="text-center">
                            <div class="mb-2 border-t-2 border-gray-400 pt-2"></div>
                            <div class="text-sm text-gray-600">Signature du livreur</div>
                        </div>
                        <div class="text-center">
                            <div class="mb-2 border-t-2 border-gray-400 pt-2"></div>
                            <div class="text-sm text-gray-600">Signature du client</div>
                        </div>
                        <div class="text-center">
                            <div class="mb-2 border-t-2 border-gray-400 pt-2"></div>
                            <div class="text-sm text-gray-600">Cachet de l'entreprise</div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="no-print flex justify-end space-x-3 border-t border-gray-200 p-6">
                    <button
                        @click="afficherModalPrevisualisation = false"
                        class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600"
                    >
                        ❌ Fermer
                    </button>
                    <button @click="imprimerPrevisualisation" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                        🖨️ Imprimer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { onMounted, reactive, ref, watch } from 'vue';

// État réactif
const clients = ref([]);
const agences = ref([]);
const transporteurs = ref([]);
const bordereaux = ref([]);
const detailsFacture = ref(null);

// Recherche intelligente
const rechercheFacture = ref('');
const suggestionsFactures = ref([]);
const afficherSuggestions = ref(false);

// Modal de prévisualisation
const afficherModalPrevisualisation = ref(false);

// Liste des articles récupérés à la montée du composant
const tousLesArticles = ref([]);

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    date_debut: '',
    date_fin: '',
});

// Statistiques
const stats = reactive({
    total_bordereaux: 0,
    bordereaux_valides: 0,
    bordereaux_en_attente: 0,
    livraisons_partielles: 0,
});

// Formulaire
const formBordereau = reactive({
    date_bordereau: '',
    client_id: '',
    client_uuid: null,
    client_nom: '',
    agence_id: '',
    agence_uuid: null,
    facture_id: '',
    numero_bordereau: '',
    adresse_livraison: '',
    contact_livraison: '',
    total_articles: 0,
    montant_ht: 0,
    montant_tva: 0,
    montant_ttc: 0,
    transporteur_id: '',
    transporteur_uuid: null,
    date_livraison_prevue: '',
    heure_livraison: '',
    observations: '',
    lignes: [],
});

// Méthodes
const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'valide':
            return 'bg-green-100 text-green-800';
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800';
        case 'livre':
            return 'bg-blue-100 text-blue-800';
        case 'annule':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const ouvrirModalBordereau = async () => {
    // Réinitialiser le formulaire
    Object.assign(formBordereau, {
        date_bordereau: new Date().toISOString().split('T')[0],
        client_id: '',
        client_uuid: null,
        client_nom: '',
        agence_id: '',
        agence_uuid: null,
        facture_id: '',
        numero_bordereau: '',
        adresse_livraison: '',
        contact_livraison: '',
        total_articles: 0,
        montant_ht: 0,
        montant_tva: 0,
        montant_ttc: 0,
        transporteur_id: '',
        transporteur_uuid: null,
        date_livraison_prevue: '',
        heure_livraison: '',
        observations: '',
        lignes: [],
    });

    // Générer le numéro de bordereau
    await genererNumeroBordereau();

    // Réinitialiser les recherches
    rechercheFacture.value = '';
    suggestionsFactures.value = [];
};

// Générer le numéro de bordereau
const genererNumeroBordereau = async () => {
    try {
        const response = await axiosInstance.get('/bordereaux-livraison/generer-numero');
        formBordereau.numero_bordereau = response.data.numero;
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error);
        formBordereau.numero_bordereau = 'BL-' + new Date().getFullYear() + '-' + String(Date.now()).slice(-4);
    }
};

// Recherche intelligente des factures
const rechercherFactures = async () => {
    if (rechercheFacture.value.length < 2) {
        suggestionsFactures.value = [];
        return;
    }

    try {
        const response = await axiosInstance.get('/factures/recherche', {
            params: { code: rechercheFacture.value },
        });
        suggestionsFactures.value = response.data;
    } catch (error) {
        console.error('Erreur lors de la recherche des factures:', error);
        suggestionsFactures.value = [];
    }
};

const selectionnerFacture = (facture) => {
    formBordereau.facture_id = facture.id;
    rechercheFacture.value = facture.code_facture;
    afficherSuggestions.value = false;
    suggestionsFactures.value = [];
    // Charger les détails de la facture
    chargerDetailsFacture(facture.id);
};

const chargerFacturesClient = async () => {
    // Cette méthode est appelée quand on change de client
    if (formBordereau.client_id) {
        const client = clients.value.find((c) => c.id == formBordereau.client_id);
        if (client) {
            formBordereau.client_nom = client.nom;
        }
    } else {
        formBordereau.client_nom = '';
    }

    // Réinitialiser la facture de référence
    rechercheFacture.value = '';
    formBordereau.facture_id = '';
    detailsFacture.value = null;
};

const chargerDetailsFacture = async (factureId) => {
    if (!factureId) {
        detailsFacture.value = null;
        return;
    }

    try {
        const response = await axiosInstance.get(`/factures/${factureId}`);
        detailsFacture.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des détails de la facture:', error);
        detailsFacture.value = null;
    }
};

// Charger les articles par agence
const chargerArticlesAgence = async () => {
    if (!formBordereau.agence_id) {
        return;
    }
    // Les articles seront chargés lors de la recherche
};

// Gestion des lignes
const ajouterLigne = () => {
    formBordereau.lignes.push({
        article_id: null,
        article_uuid: null,
        designation: '',
        code_article: '',
        quantite: 1,
        prix_unitaire: 0,
        taux_tva: 0,
        stock_disponible: 0,
        montant_ht: 0,
        montant_tva: 0,
        montant_ttc: 0,
        suggestions: [],
    });
};

const chercherArticles = async (query, ligne) => {
    if (!query || query.length < 1) {
        ligne.suggestions = [];
        return;
    }

    try {
        // Debug: afficher les paramètres de recherche

        // Utiliser l'API de recherche au lieu du filtrage côté client
        const response = await axiosInstance.get('/articles/recherche', {
            params: {
                recherche: query,
                agence_id: formBordereau.agence_id,
            },
        });

        ligne.suggestions = response.data.slice(0, 10);
    } catch (error) {
        console.error("Erreur lors de la recherche d'articles:", error);
        console.error("Détails de l'erreur:", error.response?.data || error.message);
        ligne.suggestions = [];
    }
};

const masquerSuggestions = (ligne) => {
    setTimeout(() => {
        ligne.suggestions = [];
    }, 200);
};

const choisirArticle = (index, article) => {
    // Empêcher la sélection d'articles en rupture de stock
    if (article.stock <= 0) {
        alert(`Impossible de sélectionner "${article.designation}" : Article en rupture de stock`);
        return;
    }

    const ligne = formBordereau.lignes[index];
    ligne.article_id = article.id;
    ligne.designation = article.designation;
    ligne.code_article = article.code_article;
    ligne.prix_unitaire = article.prix_vente || 0;
    ligne.taux_tva = article.taux_tva || 0;
    ligne.stock_disponible = article.stock || 0;
    ligne.suggestions = [];

    // Calculer automatiquement les montants de la ligne
    calculerMontantLigne(ligne);
};

const calculerMontantLigne = (ligne) => {
    if (!ligne) return;

    const montantHT = ligne.quantite * ligne.prix_unitaire;
    const tauxTVA = ligne.taux_tva / 100; // Convertir le pourcentage en décimal
    const montantTVA = montantHT * tauxTVA;
    const montantTTC = montantHT + montantTVA;

    ligne.montant_ht = montantHT;
    ligne.montant_tva = montantTVA;
    ligne.montant_ttc = montantTTC;

    // Recalculer les totaux après chaque modification de ligne
    calculerTotaux();
};

const formaterPrix = (prix) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(prix);
};

const supprimerLigne = (index) => {
    formBordereau.lignes.splice(index, 1);
    calculerTotaux();
};

const calculerTotaux = () => {
    let totalArticles = 0;
    let montantHT = 0;
    let montantTVA = 0;
    let montantTTC = 0;

    formBordereau.lignes.forEach((ligne) => {
        totalArticles += ligne.quantite;
        montantHT += ligne.montant_ht;
        montantTVA += ligne.montant_tva;
        montantTTC += ligne.montant_ttc;
    });

    formBordereau.total_articles = totalArticles;
    formBordereau.montant_ht = montantHT;
    formBordereau.montant_tva = montantTVA;
    formBordereau.montant_ttc = montantTTC;
};

// Fermer les suggestions quand on clique ailleurs
const fermerSuggestions = () => {
    afficherSuggestions.value = false;
};

// Ajouter un event listener pour fermer les suggestions
onMounted(() => {
    document.addEventListener('click', fermerSuggestions);
});

const creerBordereau = async () => {
    // Validation
    const erreurs = [];

    // Vérifier qu'il y a au moins un article
    if (formBordereau.lignes.length === 0) {
        erreurs.push('Veuillez ajouter au moins un article');
    }

    // Vérifier que tous les articles ont un nom
    const articlesSansNom = formBordereau.lignes.filter((ligne) => !ligne.designation.trim());
    if (articlesSansNom.length > 0) {
        erreurs.push('Tous les articles doivent avoir un nom');
    }

    // Vérifier si tous les articles ont un stock suffisant
    const articlesSansStock = formBordereau.lignes.filter((ligne) => ligne.stock_disponible !== undefined && ligne.quantite > ligne.stock_disponible);
    if (articlesSansStock.length > 0) {
        const nomsArticles = articlesSansStock.map((ligne) => ligne.designation).join(', ');
        alert(`Impossible de valider le bordereau. Les articles suivants dépassent le stock disponible : ${nomsArticles}`);
        return;
    }

    if (erreurs.length > 0) {
        alert('Erreurs de validation :\n' + erreurs.join('\n'));
        return;
    }

    try {
        const response = await axiosInstance.post('/bordereaux-livraison', formBordereau);
        alert('Bordereau créé avec succès!');
        await chargerDonnees();
        ouvrirModalBordereau();
    } catch (error) {
        console.error('Erreur lors de la création:', error);
        alert('Erreur lors de la création du bordereau');
    }
};

const annulerBordereau = () => {
    ouvrirModalBordereau();
};

const previsualiserBordereau = () => {
    // Ouvrir la modal de prévisualisation
    afficherModalPrevisualisation.value = true;
};

const voirDetails = (bordereau: any) => {};

const imprimerBordereau = (bordereau: any) => {
    alert('Impression en cours...');
};

const imprimerPrevisualisation = () => {
    // Ouvrir la fenêtre d'impression du navigateur
    window.print();
};

const validerBordereau = async (bordereau: any) => {
    try {
        await axiosInstance.put(`/bordereaux-livraison/${bordereau.id}/valider`);
        await chargerDonnees();
        alert('Bordereau validé avec succès!');
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        alert('Erreur lors de la validation');
    }
};

// Timer pour la recherche dynamique
let searchTimer: NodeJS.Timeout | null = null;

const rechercheDynamique = () => {
    // Annuler le timer précédent
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    // Créer un nouveau timer pour éviter trop de requêtes
    searchTimer = setTimeout(() => {
        chargerDonnees();
    }, 300); // Délai de 300ms
};

const chargerDonnees = async () => {
    try {
        // Paramètres de requête pour les filtres
        const params = {
            recherche: filtres.recherche,
            statut: filtres.statut,
            date_debut: filtres.date_debut,
            date_fin: filtres.date_fin,
        };

        // Charger les clients
        const clientsRes = await axiosInstance.get('/clients');
        clients.value = clientsRes.data;

        // Charger les agences
        const agencesRes = await axiosInstance.get('/agences');
        agences.value = agencesRes.data;

        // Charger les articles (seulement les actifs)
        const articlesRes = await axiosInstance.get('/articles');
        tousLesArticles.value = articlesRes.data.filter((article) => article.actif === true);

        // Charger les transporteurs
        const transporteursRes = await axiosInstance.get('/transporteurs');
        transporteurs.value = transporteursRes.data;

        // Charger les bordereaux avec filtres
        const bordereauxRes = await axiosInstance.get('/bordereaux-livraison', { params });
        bordereaux.value = bordereauxRes.data;

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/bordereaux-livraison/statistiques');
        Object.assign(stats, statsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

// Watcher pour recalculer les totaux automatiquement
watch(
    () => formBordereau.lignes,
    () => {
        calculerTotaux();
    },
    { deep: true },
);

// Chargement initial
onMounted(async () => {
    await chargerDonnees();
});
</script>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}

/* Styles pour l'impression */
@media print {
    body * {
        visibility: hidden;
    }

    .modal-print-content,
    .modal-print-content * {
        visibility: visible;
    }

    .modal-print-content {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }

    .no-print {
        display: none !important;
    }
}
</style>
