<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête amélioré -->
        <div class="mb-8 rounded-xl bg-gradient-to-r from-blue-600 to-blue-800 p-8 shadow-2xl">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="mb-2 flex items-center gap-3 text-4xl font-extrabold text-white">📋 Gestion des Livraisons</h1>
                    <p class="text-lg text-blue-100">Gérez vos bordereaux et suivez vos livraisons en temps réel</p>
                </div>
                <div class="hidden lg:block">
                    <div class="rounded-lg bg-white/10 p-4 text-white backdrop-blur-sm">
                        <div class="text-sm font-medium opacity-80">Système de logistique</div>
                        <div class="mt-1 text-2xl font-bold">ExSafe ERP</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Onglets améliorés -->
        <div class="mb-8">
            <div class="rounded-lg bg-white p-2 shadow-md">
                <nav class="flex space-x-2">
                    <button
                        @click="ongletActif = 'bordereaux'"
                        :class="[
                            'flex flex-1 items-center justify-center gap-3 rounded-lg px-6 py-4 text-base font-semibold transition-all duration-300',
                            ongletActif === 'bordereaux'
                                ? 'scale-105 transform bg-gradient-to-r from-blue-500 to-blue-600 text-white shadow-lg'
                                : 'bg-gray-50 text-gray-600 hover:bg-gray-100 hover:text-gray-800',
                        ]"
                    >
                        <span>📋 Bordereaux de Livraison</span>
                        <span
                            :class="[
                                'rounded-full px-3 py-1 text-xs font-bold',
                                ongletActif === 'bordereaux' ? 'bg-white text-blue-600' : 'bg-gray-200 text-gray-700',
                            ]"
                            >{{ stats.total_bordereaux }}</span
                        >
                    </button>
                    <button
                        @click="ongletActif = 'livraisons'"
                        :class="[
                            'flex flex-1 items-center justify-center gap-3 rounded-lg px-6 py-4 text-base font-semibold transition-all duration-300',
                            ongletActif === 'livraisons'
                                ? 'scale-105 transform bg-gradient-to-r from-blue-500 to-blue-600 text-white shadow-lg'
                                : 'bg-gray-50 text-gray-600 hover:bg-gray-100 hover:text-gray-800',
                        ]"
                    >
                        <span>🚚 Suivi des Livraisons</span>
                        <span
                            :class="[
                                'rounded-full px-3 py-1 text-xs font-bold',
                                ongletActif === 'livraisons' ? 'bg-white text-blue-600' : 'bg-gray-200 text-gray-700',
                            ]"
                            >{{ stats.livraisons_en_cours + stats.livraisons_terminees }}</span
                        >
                    </button>
                </nav>
            </div>
        </div>

        <!-- Statistiques améliorées -->
        <div class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
            <!-- Total bordereaux -->
            <div
                class="rounded-xl border-2 border-blue-200 bg-gradient-to-br from-blue-50 to-blue-100 p-6 shadow-lg transition-shadow duration-300 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-extrabold text-blue-700">{{ stats.total_bordereaux }}</div>
                        <div class="mt-1 text-sm font-medium text-blue-600">Total bordereaux</div>
                        <div class="mt-1 text-xs text-blue-500">📊 Tous statuts confondus</div>
                    </div>
                    <div class="text-5xl opacity-20">📋</div>
                </div>
            </div>

            <!-- Bordereaux validés -->
            <div
                class="rounded-xl border-2 border-green-200 bg-gradient-to-br from-green-50 to-green-100 p-6 shadow-lg transition-shadow duration-300 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-extrabold text-green-700">{{ stats.bordereaux_valides }}</div>
                        <div class="mt-1 text-sm font-medium text-green-600">Bordereaux validés</div>
                        <div class="mt-1 text-xs text-green-500">✅ Prêts à livrer</div>
                    </div>
                    <div class="text-5xl opacity-20">✔️</div>
                </div>
            </div>

            <!-- Livraisons en cours -->
            <div
                class="rounded-xl border-2 border-orange-200 bg-gradient-to-br from-orange-50 to-orange-100 p-6 shadow-lg transition-shadow duration-300 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-extrabold text-orange-700">{{ stats.livraisons_en_cours || 0 }}</div>
                        <div class="mt-1 text-sm font-medium text-orange-600">Livraisons en cours</div>
                        <div class="mt-1 text-xs text-orange-500">🚚 Démarrées et en transit</div>
                    </div>
                    <div class="text-5xl opacity-20">🚚</div>
                </div>
            </div>

            <!-- Livraisons terminées -->
            <div
                class="rounded-xl border-2 border-purple-200 bg-gradient-to-br from-purple-50 to-purple-100 p-6 shadow-lg transition-shadow duration-300 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-extrabold text-purple-700">{{ stats.livraisons_terminees || 0 }}</div>
                        <div class="mt-1 text-sm font-medium text-purple-600">Livraisons terminées</div>
                        <div class="mt-1 text-xs text-purple-500">✅ Complétées avec succès</div>
                    </div>
                    <div class="text-5xl opacity-20">📦</div>
                </div>
            </div>
        </div>

        <!-- Contenu des onglets -->
        <div v-if="ongletActif === 'bordereaux'">
            <!-- Interface Bordereaux -->
            <div class="rounded-xl border border-gray-200 bg-white p-8 shadow-lg">
                <div class="mb-8 flex items-center justify-between border-b-2 border-blue-100 pb-4">
                    <div>
                        <h3 class="flex items-center gap-2 text-2xl font-bold text-blue-700">📋 Gestion des Bordereaux</h3>
                        <p class="mt-1 text-sm text-gray-500">Créez et gérez vos bordereaux de livraison</p>
                    </div>
                    <button
                        @click="ouvrirModalBordereau()"
                        class="flex transform items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-300 hover:scale-105 hover:from-blue-700 hover:to-blue-800 hover:shadow-xl"
                    >
                        <span class="text-xl">➕</span>
                        <span>Nouveau bordereau</span>
                    </button>
                </div>

                <!-- Formulaire de création de bordereau -->
                <form @submit.prevent="creerBordereau" class="space-y-6">
                    <!-- Note sur les champs obligatoires -->
                    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3">
                        <p class="text-sm text-blue-700"><span class="font-semibold text-red-500">*</span> Champs obligatoires</p>
                    </div>

                    <!-- Informations de base -->
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date bordereau <span class="text-red-500">*</span></label>
                            <input type="date" v-model="formBordereau.date_bordereau" class="input" required />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700"
                                >📄 Document de référence <span class="text-red-500">*</span></label
                            >
                            <div class="relative">
                                <input
                                    type="text"
                                    v-model="rechercheFacture"
                                    @input="rechercherFactures"
                                    @blur="fermerSuggestions"
                                    class="input pr-10"
                                    placeholder="Rechercher un document..."
                                    autocomplete="off"
                                    required
                                />

                                <!-- Suggestions de documents -->
                                <div
                                    v-if="afficherSuggestions && suggestionsFactures.length > 0"
                                    class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                                >
                                    <div
                                        v-for="doc in suggestionsFactures"
                                        :key="doc.id"
                                        @mousedown="(doc.type_document === 'bon_commande' && (doc.statut === 'en_attente' || doc.statut === 'brouillon')) ? null : selectionnerFacture(doc)"
                                        :class="[
                                            'border-b border-gray-200 px-4 py-2 last:border-b-0',
                                            (doc.type_document === 'bon_commande' && (doc.statut === 'en_attente' || doc.statut === 'brouillon')) 
                                                ? 'cursor-not-allowed opacity-70' 
                                                : 'cursor-pointer hover:bg-blue-50',
                                            doc.bordereau_existant 
                                                ? 'bg-red-50' 
                                                : (doc.type_document === 'bon_commande' && (doc.statut === 'en_attente' || doc.statut === 'brouillon')) 
                                                    ? 'bg-gray-100' 
                                                    : 'bg-white'
                                        ]"
                                    >
                                        <div class="flex items-center gap-2">
                                            <span :class="[
                                                'font-medium',
                                                doc.bordereau_existant 
                                                    ? 'text-red-700' 
                                                    : (doc.type_document === 'bon_commande' && (doc.statut === 'en_attente' || doc.statut === 'brouillon')) 
                                                        ? 'text-gray-700' 
                                                        : 'text-blue-700'
                                            ]">{{
                                                doc.code_facture
                                            }}</span>
                                            <span
                                                v-if="doc.type_document === 'facture_vente_directe'"
                                                class="rounded bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700"
                                                >FVD</span
                                            >
                                            <span
                                                v-else-if="doc.type_document === 'facture'"
                                                class="rounded bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700"
                                                >FA</span
                                            >
                                            <span
                                                v-else-if="doc.type_document === 'bon_commande'"
                                                :class="[
                                                    'rounded px-2 py-0.5 text-xs font-semibold',
                                                    (doc.statut === 'en_attente' || doc.statut === 'brouillon') 
                                                        ? 'bg-gray-200 text-gray-700' 
                                                        : 'bg-purple-100 text-purple-700'
                                                ]"
                                                >BC</span
                                            >
                                            <span
                                                v-if="doc.bordereau_existant"
                                                class="rounded bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700"
                                            >
                                                🚫 Bon existant
                                            </span>
                                            <span
                                                v-else-if="doc.type_document === 'bon_commande' && (doc.statut === 'en_attente' || doc.statut === 'brouillon')"
                                                class="rounded bg-gray-200 px-2 py-0.5 text-xs font-semibold text-gray-700"
                                            >
                                                ⚠️ {{ doc.statut === 'brouillon' ? 'Brouillon' : 'En attente' }} - Confirmer d'abord
                                            </span>
                                        </div>
                                        <div :class="[
                                            'text-sm',
                                            doc.bordereau_existant 
                                                ? 'text-red-500' 
                                                : (doc.type_document === 'bon_commande' && (doc.statut === 'en_attente' || doc.statut === 'brouillon')) 
                                                    ? 'text-gray-600' 
                                                    : 'text-gray-500'
                                        ]">
                                            Client: {{ doc.client?.nom || doc.acheteur }}
                                        </div>
                                        <div :class="[
                                            'text-sm',
                                            doc.bordereau_existant 
                                                ? 'text-red-600' 
                                                : (doc.type_document === 'bon_commande' && (doc.statut === 'en_attente' || doc.statut === 'brouillon')) 
                                                    ? 'text-gray-600' 
                                                    : 'text-gray-600'
                                        ]">
                                            {{ formaterPrix(doc.total_ttc || doc.montant_ttc) }} FCFA
                                        </div>
                                    </div>
                                </div>

                                <!-- Message si aucun résultat -->
                                <div
                                    v-if="afficherSuggestions && rechercheFacture.length >= 1 && suggestionsFactures.length === 0"
                                    class="absolute z-50 mt-1 w-full rounded-md border border-gray-300 bg-white p-4 shadow-lg"
                                >
                                    <p class="text-center text-sm text-gray-500">Aucun document trouvé</p>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">👤 Client</label>
                            <input type="text" v-model="formBordereau.client_nom" class="input bg-gray-100" readonly />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">🏢 Agence</label>
                            <input type="text" v-model="formBordereau.agence_nom" class="input bg-gray-100" readonly />
                        </div>
                    </div>

                    <!-- Informations de livraison -->
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">📋 Numéro bordereau</label>
                            <input type="text" v-model="formBordereau.numero_bordereau" class="input bg-gray-100" readonly />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700"
                                >📍 Adresse de livraison <span class="text-red-500">*</span></label
                            >
                            <input type="text" v-model="formBordereau.adresse_livraison" class="input" placeholder="Adresse complète..." required />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700"
                                >📞 Contact livraison <span class="text-xs text-gray-400">(optionnel)</span></label
                            >
                            <input type="text" v-model="formBordereau.contact_livraison" class="input" placeholder="Nom et téléphone..." />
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
                            class="grid grid-cols-1 items-end gap-4 border-b border-gray-100 py-4 transition-colors hover:bg-gray-50 md:grid-cols-12"
                        >
                            <!-- Recherche d'article -->
                            <div class="relative md:col-span-8">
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
                                                Stock: {{ s.stock || 0 }}
                                                <span v-if="s.stock <= 0" class="ml-1">(Rupture)</span>
                                            </span>
                                        </div>
                                    </li>
                                </ul>
                            </div>

                            <div class="md:col-span-3">
                                <label class="mb-1 block text-sm font-medium text-gray-600">Quantité à livrer</label>
                                <div class="flex items-center gap-2">
                                <input
                                    v-model.number="ligne.quantite"
                                    type="number"
                                    min="1"
                                    :max="ligne.stock_disponible || 1"
                                    :class="[
                                            'flex-1 rounded border px-3 py-2 shadow-sm',
                                        ligne.quantite > (ligne.stock_disponible || 0) ? 'border-red-500 bg-red-50' : '',
                                    ]"
                                        @input="calculerMontantLigne(ligne); calculerTotaux();"
                                />
                                    <span class="rounded bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700">
                                        {{ (ligne.type_unite || 'pack') === 'pack' ? '📦 Pack' : '🔢 Pièce' }}
                                    </span>
                                </div>
                                <div v-if="ligne.stock_disponible !== undefined" class="mt-1 text-xs">
                                    <span :class="ligne.quantite > ligne.stock_disponible ? 'font-semibold text-red-600' : 'text-gray-600'">
                                        Stock : {{ ligne.stock_disponible }} {{ (ligne.type_unite || 'pack') === 'pack' ? 'pack(s)' : 'pièce(s)' }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center justify-center">
                                <button
                                    @click="supprimerLigne(index)"
                                    class="rounded p-2 text-2xl text-red-600 transition-colors hover:bg-red-50 hover:text-red-800"
                                    title="Supprimer"
                                >
                                    🗑️
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Total du bordereau -->
                    <div class="rounded-lg border-2 border-blue-200 bg-blue-50 p-4">
                        <div class="flex flex-col gap-2">
                            <label class="text-lg font-semibold text-blue-700">📦 Total articles à livrer</label>
                            <div class="flex flex-col gap-1">
                                <div class="text-2xl font-bold text-blue-900">
                                    {{ formaterTotalArticles() }}
                                </div>
                                <div v-if="(formBordereau.total_packs || 0) > 0 && (formBordereau.total_pieces || 0) > 0" class="text-sm text-gray-600">
                                    Détail : {{ (formBordereau.total_packs || 0).toFixed(0) }} pack{{ (formBordereau.total_packs || 0) > 1 ? 's' : '' }} et {{ (formBordereau.total_pieces || 0).toFixed(0) }} pièce{{ (formBordereau.total_pieces || 0) > 1 ? 's' : '' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Informations logistiques -->
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700"
                                >🚛 Transporteur <span class="text-xs text-gray-400">(optionnel)</span></label
                            >
                            <select v-model="formBordereau.transporteur_id" class="input">
                                <option value="">Sélectionner un transporteur</option>
                                <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.id">
                                    {{ transporteur.nom }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700"
                                >📅 Date de livraison prévue <span class="text-xs text-gray-400">(optionnel)</span></label
                            >
                            <input type="date" v-model="formBordereau.date_livraison_prevue" class="input" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700"
                                >⏰ Heure de livraison <span class="text-xs text-gray-400">(optionnel)</span></label
                            >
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
                        <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                            💾 Créer le bordereau
                        </button>
                    </div>
                </form>
            </div>

            <!-- Liste des bordereaux -->
            <div class="mt-8 rounded-xl border border-gray-200 bg-white p-8 shadow-lg">
                <div class="mb-6 border-b-2 border-blue-100 pb-4">
                    <h3 class="flex items-center gap-2 text-2xl font-bold text-blue-700">📋 Bordereaux récents</h3>
                    <p class="mt-1 text-sm text-gray-500">Consultez et gérez tous vos bordereaux</p>
                </div>

                <!-- Filtres -->
                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                        <input
                            type="text"
                            v-model="filtresBordereaux.recherche"
                            @input="rechercheDynamiqueBordereaux"
                            class="input"
                            placeholder="Numéro bordereau, client..."
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                        <select v-model="filtresBordereaux.statut" class="input">
                            <option value="">Tous les statuts</option>
                            <option value="brouillon">Brouillon</option>
                            <option value="en_attente">En attente</option>
                            <option value="valide">Validé</option>
                            <option value="converti">Converti</option>
                            <option value="annule">Annulé</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📄 Type de Document</label>
                        <select v-model="filtresBordereaux.type_document" class="input">
                            <option value="">Tous les types</option>
                            <option value="bon_commande">Bon de Commande</option>
                            <option value="facture_vente_directe">Facture Vente Directe</option>
                            <option value="facture_normale">Facture Normale</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date début</label>
                        <input type="date" v-model="filtresBordereaux.date_debut" class="input" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date fin</label>
                        <input type="date" v-model="filtresBordereaux.date_fin" class="input" />
                    </div>
                </div>

                <!-- Bouton Imprimer la liste -->
                <div class="mb-4 flex justify-end">
                    <button
                        @click="ouvrirModalNoteListeBordereaux"
                        class="rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700"
                    >
                        📄 Imprimer la liste
                    </button>
                </div>

                <!-- Tableau des bordereaux -->
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gradient-to-r from-blue-50 to-blue-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">📋 Numéro bordereau</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">👤 Client</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">📦 Articles</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">📊 Statut</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">👤 Créé par</th>
                                <th class="px-6 py-4 text-center text-xs font-bold tracking-wider text-blue-700 uppercase">⚙️ Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-if="bordereaux.length === 0">
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center gap-3">
                                        <span class="text-4xl">📋</span>
                                        <p class="text-lg font-semibold text-gray-600">Aucun bordereau trouvé</p>
                                        <p class="text-sm text-gray-500">Essayez de modifier vos filtres ou créez un nouveau bordereau</p>
                                    </div>
                                </td>
                            </tr>
                            <tr 
                                v-for="bordereau in bordereaux" 
                                :key="bordereau.id" 
                                :class="[
                                    'transition-colors duration-200',
                                    (bordereau.statut === 'annule' || bordereau.statut === 'annulé')
                                        ? 'bg-red-50 border-l-4 border-red-500 hover:bg-red-100'
                                        : 'hover:bg-blue-50'
                                ]"
                            >
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div>
                                            <div 
                                                :class="[
                                                    'text-sm font-bold',
                                                    (bordereau.statut === 'annule' || bordereau.statut === 'annulé')
                                                        ? 'text-red-700'
                                                        : 'text-blue-700'
                                                ]"
                                            >
                                                {{ bordereau.numero_bordereau }}
                                            </div>
                                            <div 
                                                :class="[
                                                    'mt-1 flex items-center gap-1 text-xs',
                                                    (bordereau.statut === 'annule' || bordereau.statut === 'annulé')
                                                        ? 'text-red-400'
                                                        : 'text-gray-500'
                                                ]"
                                            >
                                                📅 {{ formaterDate(bordereau.date_bordereau) }}
                                            </div>
                                        </div>
                                        <!-- Badge type de document -->
                                        <span
                                            v-if="bordereau.type_document === 'facture_vente_directe'"
                                            class="rounded-full bg-green-100 px-2 py-1 text-xs font-bold text-green-700"
                                            title="Bordereau créé depuis une Facture Vente Directe"
                                        >
                                            FVD
                                        </span>
                                        <span
                                            v-else-if="bordereau.type_document === 'bon_commande'"
                                            class="rounded-full bg-blue-100 px-2 py-1 text-xs font-bold text-blue-700"
                                            title="Bordereau créé depuis un Bon de Commande"
                                        >
                                            BC
                                        </span>
                                        <span
                                            v-else-if="bordereau.type_document === 'facture_normale'"
                                            class="rounded-full bg-purple-100 px-2 py-1 text-xs font-bold text-purple-700"
                                            title="Bordereau créé depuis une Facture Normale"
                                        >
                                            FA
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div 
                                        :class="[
                                            'text-sm font-semibold',
                                            (bordereau.statut === 'annule' || bordereau.statut === 'annulé')
                                                ? 'text-red-700'
                                                : 'text-gray-900'
                                        ]"
                                    >
                                        {{ bordereau.client }}
                                    </div>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span 
                                            :class="[
                                                'rounded-full px-3 py-1 text-xs font-bold',
                                                (bordereau.statut === 'annule' || bordereau.statut === 'annulé')
                                                    ? 'bg-red-100 text-red-700'
                                                    : 'bg-blue-100 text-blue-700'
                                            ]"
                                        >
                                            {{ bordereau.nombre_articles }} articles
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="flex flex-col gap-1">
                                        <span :class="getStatutClass(bordereau.statut)" class="rounded-lg px-3 py-1.5 text-xs font-bold shadow-sm">
                                            {{ getStatutLabel(bordereau.statut) }}
                                        </span>
                                        <span 
                                            v-if="bordereau.action_par && bordereau.action_label" 
                                            :class="[
                                                'text-xs italic',
                                                (bordereau.statut === 'annule' || bordereau.statut === 'annulé')
                                                    ? 'text-red-400'
                                                    : 'text-gray-500'
                                            ]"
                                        >
                                            {{ bordereau.action_label }}: {{ bordereau.action_par }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div 
                                        :class="[
                                            'text-sm',
                                            (bordereau.statut === 'annule' || bordereau.statut === 'annulé')
                                                ? 'text-red-600'
                                                : 'text-gray-600'
                                        ]"
                                    >
                                        {{ bordereau.cree_par || 'N/A' }}
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center whitespace-nowrap">
                                    <DocumentActionsMenu
                                        document-type="bordereau"
                                        :document-id="bordereau.id"
                                        :label="bordereau.numero_bordereau || 'bordereau'"
                                        :show-duplicate="false"
                                    >
                                        <template #default="{ itemClass, close }">
                                            <button type="button" :class="itemClass" @click="voirDetails(bordereau); close()">
                                                <span aria-hidden="true">👁️</span><span>Voir les détails</span>
                                            </button>
                                            <button type="button" :class="itemClass" @click="imprimerBordereau(bordereau); close()">
                                                <span aria-hidden="true">🖨️</span><span>Imprimer</span>
                                            </button>
                                            <button
                                                v-if="bordereau.statut === 'brouillon' || bordereau.statut === 'en_attente'"
                                                type="button"
                                                :class="itemClass"
                                                @click="validerBordereau(bordereau); close()"
                                            >
                                                <span aria-hidden="true">✅</span><span>Valider</span>
                                            </button>
                                            <button
                                                v-if="bordereau.statut === 'brouillon' || bordereau.statut === 'en_attente'"
                                                type="button"
                                                :class="itemClass"
                                                @click="annulerBordereau(bordereau); close()"
                                            >
                                                <span aria-hidden="true">❌</span><span>Annuler</span>
                                            </button>
                                            <button
                                                v-if="bordereau.statut === 'valide'"
                                                type="button"
                                                :class="itemClass"
                                                @click="creerLivraisonDepuisBordereau(bordereau); close()"
                                            >
                                                <span aria-hidden="true">🚚</span><span>Créer la livraison</span>
                                            </button>
                                        </template>
                                    </DocumentActionsMenu>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Contenu Livraisons -->
        <div v-if="ongletActif === 'livraisons'">
            <!-- Interface Livraisons améliorée -->
            <div class="rounded-xl border border-gray-200 bg-white p-8 shadow-lg">
                <div class="mb-8 flex items-center justify-between border-b-2 border-blue-100 pb-4">
                    <div>
                        <h3 class="flex items-center gap-2 text-2xl font-bold text-blue-700">🚚 Gestion des Livraisons</h3>
                        <p class="mt-1 text-sm text-gray-500">Créez et suivez vos livraisons en temps réel</p>
                    </div>
                    <button
                        @click="ouvrirModalLivraison()"
                        class="flex transform items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-300 hover:scale-105 hover:from-blue-700 hover:to-blue-800 hover:shadow-xl"
                    >
                        <span class="text-xl">➕</span>
                        <span>Nouvelle livraison</span>
                    </button>
                </div>

                <!-- Formulaire de création de livraison -->
                <form @submit.prevent="creerLivraison" class="space-y-6">
                    <!-- Note sur les champs obligatoires -->
                    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3">
                        <p class="text-sm text-blue-700"><span class="font-semibold text-red-500">*</span> Champs obligatoires</p>
                    </div>

                    <!-- Sélection du bordereau avec recherche intelligente -->
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700"
                                >📋 Bordereau de référence <span class="text-red-500">*</span></label
                            >
                            <div class="relative">
                                <input
                                    type="text"
                                    v-model="rechercheBordereau"
                                    @input="rechercherBordereaux"
                                    @focus="afficherSuggestionsBordereau = true"
                                    @blur="fermerSuggestionsBordereau"
                                    class="input pr-10"
                                    placeholder="Rechercher un bordereau validé..."
                                    required
                                    autocomplete="off"
                                />

                                <!-- Icône de recherche -->
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                    <span class="text-gray-400">🔍</span>
                                </div>

                                <!-- Suggestions de bordereaux -->
                                <div
                                    v-if="afficherSuggestionsBordereau && suggestionsBordereaux.length > 0"
                                    class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                                >
                                    <div
                                        v-for="bl in suggestionsBordereaux"
                                        :key="bl.id"
                                        @mousedown="selectionnerBordereau(bl)"
                                        class="cursor-pointer border-b border-gray-200 px-4 py-3 last:border-b-0 hover:bg-blue-50"
                                    >
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-blue-700">{{ bl.numero_bordereau }}</span>
                                            <span class="rounded bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700"> Validé </span>
                                        </div>
                                        <div class="mt-1 text-sm text-gray-600">👤 Client: {{ bl.client }}</div>
                                        <div class="text-sm text-gray-600">💰 {{ bl.montant_ttc }} FCFA</div>
                                        <div class="mt-1 text-xs text-gray-500">📅 {{ bl.date_bordereau }}</div>
                                    </div>
                                </div>

                                <!-- Message si aucun résultat -->
                                <div
                                    v-if="afficherSuggestionsBordereau && rechercheBordereau.length >= 2 && suggestionsBordereaux.length === 0"
                                    class="absolute z-50 mt-1 w-full rounded-md border border-gray-300 bg-white p-4 shadow-lg"
                                >
                                    <p class="text-center text-sm text-gray-500">Aucun bordereau validé trouvé</p>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date livraison</label>
                            <input type="date" v-model="formLivraison.date_livraison" class="input" required />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">🚚 Type de livraison</label>
                            <select v-model="formLivraison.type_livraison" class="input" required>
                                <option value="">Sélectionner un type</option>
                                <option value="complete">Livraison complète</option>
                                <option value="partielle">Livraison partielle</option>
                                <option value="urgente">Livraison urgente</option>
                                <option value="programmee">Livraison programmée</option>
                            </select>
                        </div>
                    </div>

                    <!-- Détails du bordereau sélectionné -->
                    <div v-if="detailsBordereau" class="rounded-lg bg-gray-50 p-4">
                        <h4 class="mb-3 font-semibold text-gray-800">📋 Détails du bordereau sélectionné</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro bordereau</label>
                                <div class="text-sm font-medium">{{ detailsBordereau.numero_bordereau }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Client</label>
                                <div class="text-sm font-medium">
                                    {{
                                        detailsBordereau.client && typeof detailsBordereau.client === 'object'
                                            ? detailsBordereau.client.nom
                                            : typeof detailsBordereau.client === 'string'
                                              ? detailsBordereau.client
                                              : 'Client comptoir'
                                    }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date bordereau</label>
                                <div class="text-sm font-medium">{{ formaterDate(detailsBordereau.date_bordereau) }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant TTC</label>
                                <div class="text-sm font-medium">{{ formaterPrix(detailsBordereau.montant_ttc) }} FCFA</div>
                            </div>
                        </div>
                    </div>

                    <!-- Articles à livrer avec modifications possibles -->
                    <div v-if="detailsBordereau && detailsBordereau.articles" class="rounded-lg border border-gray-200 bg-white">
                        <h4 class="border-b border-gray-200 p-4 font-semibold text-gray-800">📦 Articles à livrer (modifiables)</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Article</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Qté commandée</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Qté à livrer</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Écart</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Prix unitaire TTC</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Montant TTC</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="(article, index) in formLivraison.articles" :key="index" class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">{{ article.designation || 'Article non trouvé' }}</div>
                                            <div class="text-sm text-gray-500">{{ article.code_article || 'N/A' }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                                            <div class="flex flex-col gap-1">
                                                <span class="text-gray-900 font-semibold">{{ article.quantite_commande }}</span>
                                                <span
                                                    class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium w-fit"
                                                    :class="(article.type_unite || 'pack') === 'pack' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'"
                                                >
                                                    {{ formaterQuantiteArticleLivraison(article.quantite_commande, article.type_unite, article.conditionnement) }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex flex-col gap-1">
                                                <input
                                                    v-model.number="article.quantite_livree"
                                                    type="number"
                                                    min="0"
                                                    :max="article.quantite_commande + 10"
                                                    class="w-20 rounded border px-2 py-1 text-sm"
                                                    @input="calculerEcart(article)"
                                                />
                                                <span
                                                    class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium w-fit"
                                                    :class="(article.type_unite || 'pack') === 'pack' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'"
                                                >
                                                    {{ formaterQuantiteArticleLivraison(article.quantite_livree || 0, article.type_unite, article.conditionnement) }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span :class="getEcartClass(article.ecart)" class="text-sm font-medium">
                                                {{ article.ecart > 0 ? '+' : '' }}{{ article.ecart }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                            {{ formaterPrix(article.prix_unitaire_ttc) }} FCFA
                                        </td>
                                        <td class="px-6 py-4 text-sm font-semibold whitespace-nowrap text-blue-700">
                                            {{ formaterPrix(article.montant_ttc) }} FCFA
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                            <button type="button" @click="ajouterArticle(article)" class="mr-2 text-green-600 hover:text-green-900">
                                                ➕
                                            </button>
                                            <button type="button" @click="supprimerArticle(index)" class="text-red-600 hover:text-red-900">🗑️</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informations logistiques -->
                    <div class="rounded-lg bg-gray-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-gray-800">🚚 Informations logistiques</h4>
                        <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">🚛 Transporteur</label>
                                <select v-model="formLivraison.transporteur_id" class="input">
                                    <option value="">Sélectionner un transporteur</option>
                                    <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.id">
                                        {{ transporteur.nom }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date prévue <span class="text-red-500">*</span></label>
                                <input type="date" v-model="formLivraison.date_prevue" class="input" required />
                            </div>
                        </div>
                        <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">⏰ Heure prévue</label>
                                <input type="time" v-model="formLivraison.heure_prevue" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"
                                    >📍 Adresse de livraison <span class="text-red-500">*</span></label
                                >
                                <input
                                    type="text"
                                    v-model="formLivraison.adresse_livraison"
                                    class="input"
                                    placeholder="Adresse complète de livraison"
                                    required
                                />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"
                                    >📞 Contact livraison <span class="text-red-500">*</span></label
                                >
                                <input
                                    type="text"
                                    v-model="formLivraison.contact_livraison"
                                    class="input"
                                    placeholder="Nom et téléphone du contact"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">📝 Observations</label>
                                <input
                                    type="text"
                                    v-model="formLivraison.observations"
                                    class="input"
                                    placeholder="Instructions spéciales, accès..."
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Remarques livraison -->
                    <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700">📋 Remarques livraison</label>
                        <textarea
                            v-model="formLivraison.remarques_livraison"
                            class="input"
                            rows="3"
                            placeholder="Remarques spécifiques pour le livreur, conditions particulières..."
                        ></textarea>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-3">
                        <button type="button" @click="annulerLivraison" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">
                            ❌ Annuler
                        </button>
                        <button
                            type="button"
                            @click="previsualiserLivraison"
                            class="rounded bg-green-600 px-4 py-2 text-white transition hover:bg-green-700"
                        >
                            👁️ Prévisualiser
                        </button>
                        <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                            💾 Créer la livraison
                        </button>
                    </div>
                </form>
            </div>

            <!-- Liste des livraisons -->
            <div class="mt-8 rounded-xl border border-gray-200 bg-white p-8 shadow-lg">
                <div class="mb-6 border-b-2 border-blue-100 pb-4">
                    <h3 class="flex items-center gap-2 text-2xl font-bold text-blue-700">🚚 Livraisons en cours et terminées</h3>
                    <p class="mt-1 text-sm text-gray-500">Suivez l'état de toutes vos livraisons</p>
                </div>

                <!-- Filtres -->
                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                        <input
                            type="text"
                            v-model="filtresLivraisons.recherche"
                            @input="rechercheDynamiqueLivraisons"
                            class="input"
                            placeholder="Code livraison, client..."
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                        <select v-model="filtresLivraisons.statut" class="input">
                            <option value="">Tous les statuts</option>
                            <option value="en_preparation">En préparation</option>
                            <option value="en_cours">En cours</option>
                            <option value="terminee">Terminée</option>
                            <option value="annulee">Annulée</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date début</label>
                        <input type="date" v-model="filtresLivraisons.date_debut" class="input" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date fin</label>
                        <input type="date" v-model="filtresLivraisons.date_fin" class="input" />
                    </div>
                </div>

                <!-- Bouton Imprimer la liste -->
                <div class="mb-4 flex justify-end">
                    <button
                        @click="ouvrirModalNoteListeLivraisons"
                        class="rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700"
                    >
                        📄 Imprimer la liste
                    </button>
                </div>

                <!-- Tableau des livraisons amélioré -->
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gradient-to-r from-blue-50 to-blue-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">🚚 Code livraison</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">👤 Client</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">📅 Date prévue</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">🏷️ Type</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-blue-700 uppercase">📊 Statut</th>
                                <th class="px-6 py-4 text-center text-xs font-bold tracking-wider text-blue-700 uppercase">⚙️ Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="livraison in livraisons" :key="livraison.id" class="transition-colors duration-200 hover:bg-blue-50">
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="text-sm font-bold text-blue-700">{{ livraison.code_livraison }}</div>
                                    <div class="mt-1 flex items-center gap-1 text-xs text-gray-500">📅 {{ livraison.date_livraison }}</div>
                                </td>
                                
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900">{{ livraison.client }}</div>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ formaterDate(livraison.date_prevue) }}</div>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <span :class="getTypeClass(livraison.type)" class="rounded-lg px-3 py-1.5 text-xs font-bold shadow-sm">
                                        {{ livraison.type }}
                                    </span>
                                </td>
                                <td class="px-6 py-5 whitespace-nowrap">
                                    <div class="flex flex-col gap-1">
                                        <span
                                            :class="getStatutLivraisonClass(livraison.statut)"
                                            class="rounded-lg px-3 py-1.5 text-xs font-bold shadow-sm"
                                        >
                                            {{ getStatutLivraisonLabel(livraison.statut) }}
                                        </span>
                                        <span 
                                            v-if="livraison.action_par && livraison.action_label" 
                                            :class="[
                                                'text-xs italic',
                                                (livraison.statut === 'annulee' || livraison.statut === 'annulée')
                                                    ? 'text-red-400'
                                                    : 'text-gray-500'
                                            ]"
                                        >
                                            {{ livraison.action_label }}: {{ livraison.action_par }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center whitespace-nowrap">
                                    <DocumentActionsMenu
                                        document-type="bordereau"
                                        :document-id="livraison.id"
                                        :label="livraison.code_livraison || 'livraison'"
                                        :show-duplicate="false"
                                    >
                                        <template #default="{ itemClass, close }">
                                            <button type="button" :class="itemClass" @click="voirDetailsLivraison(livraison); close()">
                                                <span aria-hidden="true">👁️</span><span>Voir les détails</span>
                                            </button>
                                            <button type="button" :class="itemClass" @click="imprimerLivraison(livraison); close()">
                                                <span aria-hidden="true">🖨️</span><span>Imprimer</span>
                                            </button>
                                            <button
                                                v-if="livraison.statut === 'en_preparation'"
                                                type="button"
                                                :class="itemClass"
                                                @click="commencerLivraison(livraison); close()"
                                            >
                                                <span aria-hidden="true">🚚</span><span>Commencer la livraison</span>
                                            </button>
                                            <button
                                                v-if="livraison.statut === 'en_cours'"
                                                type="button"
                                                :class="itemClass"
                                                @click="terminerLivraison(livraison); close()"
                                            >
                                                <span aria-hidden="true">✅</span><span>Terminer la livraison</span>
                                            </button>
                                            <button
                                                v-if="livraison.statut !== 'terminee' && livraison.statut !== 'annulee'"
                                                type="button"
                                                :class="itemClass"
                                                @click="annulerLivraison(livraison); close()"
                                            >
                                                <span aria-hidden="true">❌</span><span>Annuler la livraison</span>
                                            </button>
                                        </template>
                                    </DocumentActionsMenu>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Détails Bordereau -->
        <div v-if="modalDetailsBordereau" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 max-w-4xl rounded-md border bg-white p-5 shadow-lg">
                <div class="mt-3">
                    <!-- En-tête du modal -->
                    <div class="mb-6 flex items-center justify-between">
                        <h3 class="text-2xl font-bold text-blue-700">📋 Détails du Bordereau</h3>
                        <button @click="fermerModalDetails" class="text-2xl text-gray-400 hover:text-gray-600">✕</button>
                    </div>

                    <!-- Contenu du modal -->
                    <div v-if="bordereauSelectionne" class="space-y-6">
                        <SalesDocumentFilledFields :document="bordereauSelectionne" />
                        <!-- Informations générales -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">📋 Informations Générales</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Numéro Bordereau</label>
                                    <p class="text-lg font-semibold text-blue-600">{{ bordereauSelectionne.numero_bordereau }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date</label>
                                    <p class="text-lg">{{ formaterDate(bordereauSelectionne.date_bordereau) }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Statut</label>
                                    <span :class="getStatutClass(bordereauSelectionne.statut)" class="rounded-full px-3 py-1 text-sm font-medium">
                                        {{ bordereauSelectionne.statut }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Informations client -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">👤 Informations Client</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Client</label>
                                    <p class="text-lg font-semibold text-blue-600">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.nom
                                                : typeof bordereauSelectionne.client === 'string'
                                                  ? bordereauSelectionne.client
                                                  : 'Client comptoir'
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Code Client</label>
                                    <p class="text-lg">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.code
                                                : bordereauSelectionne.client_code || 'N/A'
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Type</label>
                                    <p class="text-lg">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.type
                                                : 'Comptoir'
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Adresse</label>
                                    <p class="text-lg">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.adresse || 'Non spécifiée'
                                                : bordereauSelectionne.adresse_livraison || 'Non spécifiée'
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Téléphone</label>
                                    <p class="text-lg">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.telephone || 'Non spécifié'
                                                : bordereauSelectionne.contact_livraison || 'Non spécifié'
                                        }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Document de référence</label>
                                    <p class="text-lg">
                                        <span v-if="bordereauSelectionne.bon_commande">
                                            Bon de Commande: {{ bordereauSelectionne.bon_commande.code_bon_commande }}
                                        </span>
                                        <span v-else-if="bordereauSelectionne.facture">
                                            Facture: {{ bordereauSelectionne.facture.code_facture }}
                                        </span>
                                        <span v-else-if="bordereauSelectionne.facture_normale">
                                            Facture: {{ bordereauSelectionne.facture_normale.code_facture }}
                                        </span>
                                        <span v-else>N/A</span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Articles -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">📦 Articles à Livrer</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="w-16 px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">#</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Article</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                            <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Quantité</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr v-for="(ligne, index) in bordereauSelectionne.articles" :key="ligne.id" class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-center text-sm font-bold text-gray-600">
                                                {{ index + 1 }}
                                            </td>
                                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                                {{ ligne.article?.nom || ligne.designation || 'Article non trouvé' }}
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-500">
                                                {{ ligne.article?.code || ligne.code_article || 'N/A' }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <div class="flex flex-col items-center gap-1">
                                                    <span
                                                        class="inline-flex items-center justify-center rounded-full px-4 py-1 text-sm font-bold"
                                                        :class="(ligne.type_unite || 'pack') === 'pack' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'"
                                                    >
                                                        {{ formaterQuantiteLigne(ligne) }}
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Total -->
                        <div class="rounded-lg border-2 border-blue-200 bg-gradient-to-r from-blue-50 to-blue-100 p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="text-3xl">📦</span>
                                    <label class="text-xl font-semibold text-gray-700">Total Articles à Livrer</label>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <p class="text-2xl font-bold text-blue-600">
                                        {{ formaterTotalBordereauSelectionne(bordereauSelectionne) }}
                                </p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations logistiques -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">🚚 Informations Logistiques</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">📍 Adresse de livraison</label>
                                    <p class="text-lg font-semibold">
                                        {{ bordereauSelectionne.adresse_livraison || 'Non spécifiée' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">📞 Contact livraison</label>
                                    <p class="text-lg font-semibold">
                                        {{ bordereauSelectionne.contact_livraison || 'Non spécifié' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">🚛 Transporteur</label>
                                    <p class="text-lg font-semibold">
                                        {{ bordereauSelectionne.transporteur?.nom || bordereauSelectionne.transporteur || 'Non spécifié' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">📅 Date de livraison prévue</label>
                                    <p class="text-lg font-semibold text-blue-600">{{ formaterDate(bordereauSelectionne.date_livraison_prevue) }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">⏰ Heure de livraison</label>
                                    <p class="text-lg">{{ formaterHeure(bordereauSelectionne.heure_livraison) || 'Non spécifiée' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Observations -->
                        <div v-if="bordereauSelectionne.observations" class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">📝 Observations</h4>
                            <p class="text-gray-700">{{ bordereauSelectionne.observations }}</p>
                        </div>

                        <!-- Actions -->
                        <div class="flex justify-end space-x-3 border-t pt-4">
                            <button @click="fermerModalDetails" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">
                                ❌ Fermer
                            </button>
                            <button
                                @click="imprimerBordereau(bordereauSelectionne)"
                                class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700"
                            >
                                🖨️ Imprimer
                            </button>
                            <button
                                v-if="bordereauSelectionne.statut === 'brouillon' || bordereauSelectionne.statut === 'en_attente'"
                                @click="validerBordereau(bordereauSelectionne)"
                                class="rounded bg-emerald-600 px-4 py-2 text-white transition hover:bg-emerald-700"
                            >
                                ✅ Valider
                            </button>
                            <button
                                v-if="bordereauSelectionne.statut === 'brouillon' || bordereauSelectionne.statut === 'en_attente'"
                                @click="annulerBordereau(bordereauSelectionne)"
                                class="rounded bg-red-600 px-4 py-2 text-white transition hover:bg-red-700"
                            >
                                🚫 Annuler
                            </button>
                            <button
                                v-if="bordereauSelectionne.statut === 'valide'"
                                @click="creerLivraisonDepuisBordereau(bordereauSelectionne)"
                                class="rounded bg-purple-600 px-4 py-2 text-white transition hover:bg-purple-700"
                            >
                                🚚 Créer livraison
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Prévisualisation Bordereau -->
        <div v-if="modalPrevisualisation" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 max-w-4xl rounded-md border bg-white p-5 shadow-lg">
                <div class="mt-3">
                    <!-- En-tête du modal -->
                    <div class="mb-6 flex items-center justify-between border-b pb-4">
                        <h3 class="text-2xl font-bold text-blue-700">👁️ Prévisualisation du Bordereau</h3>
                        <button @click="fermerPrevisualisation" class="text-2xl text-gray-400 hover:text-gray-600">✕</button>
                    </div>

                    <!-- Contenu de la prévisualisation -->
                    <div class="space-y-6">
                        <!-- Informations générales -->
                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-blue-800">📋 Informations Générales</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Numéro Bordereau</label>
                                    <p class="text-lg font-semibold text-blue-600">{{ formBordereau.numero_bordereau }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date Bordereau</label>
                                    <p class="text-lg">{{ formaterDate(formBordereau.date_bordereau) }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Statut</label>
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800"> Brouillon </span>
                                </div>
                                <div v-if="formBordereau.type_document">
                                    <label class="block text-sm font-medium text-gray-600">Type Document</label>
                                    <span
                                        v-if="formBordereau.type_document === 'facture_vente_directe'"
                                        class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-700"
                                    >
                                        <span>🟢</span> Facture Vente Directe
                                    </span>
                                    <span
                                        v-else-if="formBordereau.type_document === 'bon_commande'"
                                        class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-3 py-1 text-sm font-bold text-blue-700"
                                    >
                                        <span>🔵</span> Bon de Commande
                                    </span>
                                    <span
                                        v-else-if="formBordereau.type_document === 'facture_normale'"
                                        class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-3 py-1 text-sm font-bold text-purple-700"
                                    >
                                        <span>🟣</span> Facture Normale
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Informations client et agence -->
                        <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-green-800">👤 Client et Agence</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Client</label>
                                    <p class="text-lg font-semibold text-green-700">{{ formBordereau.client_nom }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Agence</label>
                                    <p class="text-lg font-semibold text-green-700">{{ formBordereau.agence_nom }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations de livraison -->
                        <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-purple-800">📦 Informations de Livraison</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Adresse de livraison</label>
                                    <p class="text-lg">{{ formBordereau.adresse_livraison }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Contact</label>
                                    <p class="text-lg">{{ formBordereau.contact_livraison }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date de livraison prévue</label>
                                    <p class="text-lg font-semibold text-purple-600">
                                        {{ formaterDate(formBordereau.date_livraison_prevue) }}
                                        <span v-if="formBordereau.heure_livraison" class="text-sm"> à {{ formBordereau.heure_livraison }} </span>
                                    </p>
                                </div>
                                <div v-if="formBordereau.transporteur_id">
                                    <label class="block text-sm font-medium text-gray-600">Transporteur</label>
                                    <p class="text-lg">
                                        {{ transporteurs.find((t) => t.id === formBordereau.transporteur_id)?.nom || 'N/A' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Articles -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">📦 Articles à Livrer ({{ formBordereau.lignes.length }})</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="w-16 px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">#</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Article</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                            <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Quantité</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr v-for="(ligne, index) in formBordereau.lignes" :key="index" class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-center text-sm font-bold text-gray-600">
                                                {{ index + 1 }}
                                            </td>
                                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                                {{ ligne.designation }}
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-500">
                                                {{ ligne.code_article }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <span
                                                    class="inline-flex items-center justify-center rounded-full bg-blue-100 px-4 py-1 text-sm font-bold text-blue-800"
                                                >
                                                    {{ Number(ligne.quantite).toFixed(0) }}
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Total -->
                        <div class="rounded-lg border-2 border-blue-200 bg-gradient-to-r from-blue-50 to-blue-100 p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="text-3xl">📦</span>
                                    <label class="text-xl font-semibold text-gray-700">Total Articles à Livrer</label>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <p class="text-2xl font-bold text-blue-600">
                                        {{ formaterTotalArticles() }}
                                    </p>
                                    <p v-if="(formBordereau.total_packs || 0) > 0 && (formBordereau.total_pieces || 0) > 0" class="text-sm text-gray-500">
                                        {{ (formBordereau.total_packs || 0).toFixed(0) }} pack{{ (formBordereau.total_packs || 0) > 1 ? 's' : '' }} + {{ (formBordereau.total_pieces || 0).toFixed(0) }} pièce{{ (formBordereau.total_pieces || 0) > 1 ? 's' : '' }}
                                </p>
                                </div>
                            </div>
                        </div>

                        <!-- Observations -->
                        <div v-if="formBordereau.observations" class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                            <h4 class="mb-2 text-lg font-semibold text-yellow-800">📝 Observations</h4>
                            <p class="text-gray-700">{{ formBordereau.observations }}</p>
                        </div>

                        <!-- Actions -->
                        <div class="flex justify-between border-t pt-4">
                            <div class="text-sm text-gray-500">💡 Vous pouvez imprimer ce bordereau après sa création</div>
                            <div class="flex space-x-3">
                                <button @click="fermerPrevisualisation" class="rounded bg-gray-500 px-6 py-2 text-white transition hover:bg-gray-600">
                                    ❌ Fermer
                                </button>
                                <button
                                    @click="
                                        fermerPrevisualisation();
                                        creerBordereau();
                                    "
                                    class="rounded bg-blue-600 px-6 py-2 text-white shadow-lg transition hover:bg-blue-700"
                                >
                                    💾 Confirmer et Créer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de commentaire d'impression - BORDEREAUX -->
        <div v-if="showCommentaireBordereauModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-blue-500 to-indigo-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">📝 Commentaire d'impression</h3>
                            <p class="mt-1 text-sm text-blue-100">Commentaire pour le bordereau de livraison</p>
                        </div>
                        <button @click="fermerModalCommentaireBordereau" class="text-white hover:text-blue-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>
                <div class="p-6">
                    <div class="mb-3 flex gap-2 rounded-lg border border-gray-300 bg-gray-50 p-2">
                        <button @click="appliquerFormatageBordereau('bold')" class="rounded px-3 py-1 text-sm font-bold hover:bg-gray-200">
                            <strong>G</strong>
                        </button>
                        <button @click="appliquerFormatageBordereau('italic')" class="rounded px-3 py-1 text-sm italic hover:bg-gray-200">
                            <em>I</em>
                        </button>
                        <button @click="appliquerFormatageBordereau('underline')" class="rounded px-3 py-1 text-sm underline hover:bg-gray-200">
                            <u>S</u>
                        </button>
                        <button @click="insererSautDeLigneBordereau" class="rounded px-3 py-1 text-sm hover:bg-gray-200">↵</button>
                    </div>
                    <textarea
                        id="commentaireBordereauTextarea"
                        v-model="commentaireBordereauImpression"
                        rows="8"
                        class="w-full rounded-lg border px-4 py-3 font-mono text-sm"
                    ></textarea>
                    <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-blue-900">📋 Aperçu :</h4>
                        <div
                            class="rounded bg-white p-3 text-sm"
                            v-html="commentaireBordereauImpression || '<span class=\'text-gray-400\'>Aucun commentaire</span>'"
                        ></div>
                    </div>
                </div>
                <div class="flex gap-3 border-t bg-gray-50 p-4">
                    <button @click="fermerModalCommentaireBordereau" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300">
                        Annuler
                    </button>
                    <button @click="imprimerBordereauSansCommentaire" class="rounded-lg bg-yellow-500 px-4 py-2 text-white hover:bg-yellow-600">
                        Imprimer sans commentaire
                    </button>
                    <button @click="confirmerEtImprimerBordereau" class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                        💾 Enregistrer et imprimer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de note pour liste bordereaux -->
        <div v-if="showNoteListeBordereaux" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">📋 Note pour la liste des bordereaux</h3>
                            <p class="mt-1 text-sm text-purple-100">Note temporaire pour le PDF</p>
                        </div>
                        <button @click="fermerModalNoteListeBordereaux" class="text-white"><span class="text-3xl">&times;</span></button>
                    </div>
                </div>
                <div class="p-6">
                    <textarea
                        v-model="noteListeBordereaux"
                        rows="4"
                        class="w-full rounded-lg border px-4 py-3"
                        placeholder="Ex: Liste des bordereaux du mois d'octobre 2025..."
                    ></textarea>
                    <div class="mt-4 text-xs text-gray-600"><strong>Total bordereaux :</strong> {{ bordereaux.length }}</div>
                </div>
                <div class="flex gap-3 border-t bg-gray-50 p-4">
                    <button @click="fermerModalNoteListeBordereaux" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800">Annuler</button>
                    <button @click="imprimerListeBordereauSansNote" class="rounded-lg bg-yellow-500 px-4 py-2 text-white">Imprimer sans note</button>
                    <button @click="imprimerListeBordereauAvecNote" class="flex-1 rounded-lg bg-purple-600 px-4 py-2 text-white">
                        🖨️ Générer le PDF
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de note pour liste livraisons -->
        <div v-if="showNoteListeLivraisons" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">📋 Note pour la liste des livraisons</h3>
                            <p class="mt-1 text-sm text-purple-100">Note temporaire pour le PDF</p>
                        </div>
                        <button @click="fermerModalNoteListeLivraisons" class="text-white"><span class="text-3xl">&times;</span></button>
                    </div>
                </div>
                <div class="p-6">
                    <textarea
                        v-model="noteListeLivraisons"
                        rows="4"
                        class="w-full rounded-lg border px-4 py-3"
                        placeholder="Ex: Liste des livraisons du mois d'octobre 2025..."
                    ></textarea>
                    <div class="mt-4 text-xs text-gray-600"><strong>Total livraisons :</strong> {{ livraisons.length }}</div>
                </div>
                <div class="flex gap-3 border-t bg-gray-50 p-4">
                    <button @click="fermerModalNoteListeLivraisons" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800">Annuler</button>
                    <button @click="imprimerListeLivraisonSansNote" class="rounded-lg bg-yellow-500 px-4 py-2 text-white">Imprimer sans note</button>
                    <button @click="imprimerListeLivraisonAvecNote" class="flex-1 rounded-lg bg-purple-600 px-4 py-2 text-white">
                        🖨️ Générer le PDF
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de commentaire d'impression - LIVRAISONS -->
        <div v-if="showCommentaireLivraisonModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-green-500 to-emerald-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">📝 Commentaire d'impression</h3>
                            <p class="mt-1 text-sm text-green-100">Commentaire pour la livraison</p>
                        </div>
                        <button @click="fermerModalCommentaireLivraison" class="text-white hover:text-green-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>
                <div class="p-6">
                    <div class="mb-3 flex gap-2 rounded-lg border border-gray-300 bg-gray-50 p-2">
                        <button @click="appliquerFormatageLivraison('bold')" class="rounded px-3 py-1 text-sm font-bold hover:bg-gray-200">
                            <strong>G</strong>
                        </button>
                        <button @click="appliquerFormatageLivraison('italic')" class="rounded px-3 py-1 text-sm italic hover:bg-gray-200">
                            <em>I</em>
                        </button>
                        <button @click="appliquerFormatageLivraison('underline')" class="rounded px-3 py-1 text-sm underline hover:bg-gray-200">
                            <u>S</u>
                        </button>
                        <button @click="insererSautDeLigneLivraison" class="rounded px-3 py-1 text-sm hover:bg-gray-200">↵</button>
                    </div>
                    <textarea
                        id="commentaireLivraisonTextarea"
                        v-model="commentaireLivraisonImpression"
                        rows="8"
                        class="w-full rounded-lg border px-4 py-3 font-mono text-sm"
                    ></textarea>
                    <div class="mt-4 rounded-lg border border-green-200 bg-green-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-green-900">📋 Aperçu :</h4>
                        <div
                            class="rounded bg-white p-3 text-sm"
                            v-html="commentaireLivraisonImpression || '<span class=\'text-gray-400\'>Aucun commentaire</span>'"
                        ></div>
                    </div>
                </div>
                <div class="flex gap-3 border-t bg-gray-50 p-4">
                    <button @click="fermerModalCommentaireLivraison" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300">
                        Annuler
                    </button>
                    <button @click="imprimerLivraisonSansCommentaire" class="rounded-lg bg-yellow-500 px-4 py-2 text-white hover:bg-yellow-600">
                        Imprimer sans commentaire
                    </button>
                    <button @click="confirmerEtImprimerLivraison" class="flex-1 rounded-lg bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                        💾 Enregistrer et imprimer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import axiosInstance from '@/lib/axios';
import { onMounted, reactive, ref, watch } from 'vue';
import { getDownloadUrl } from '@/utils/url';

// État réactif
const ongletActif = ref('bordereaux');

// Données
const clients = ref([]);
const agences = ref([]);
const transporteurs = ref([]);
const bordereaux = ref([]);
const bordereauxValides = ref([]);
const livraisons = ref([]);
const detailsBordereau = ref(null);

// Modal détails bordereau
const modalDetailsBordereau = ref(false);
const bordereauSelectionne = ref(null);

// Modal prévisualisation bordereau
const modalPrevisualisation = ref(false);

// Variables pour l'impression avec commentaire - Bordereaux
const showCommentaireBordereauModal = ref(false);
const commentaireBordereauImpression = ref('');
const bordereauAImprimer = ref(null);

// Variables pour l'impression avec commentaire - Livraisons
const showCommentaireLivraisonModal = ref(false);
const commentaireLivraisonImpression = ref('');
const livraisonAImprimer = ref(null);

// Variables pour l'impression de la liste - Bordereaux
const showNoteListeBordereaux = ref(false);
const noteListeBordereaux = ref('');

// Variables pour l'impression de la liste - Livraisons
const showNoteListeLivraisons = ref(false);
const noteListeLivraisons = ref('');

// Recherche intelligente pour factures
const rechercheFacture = ref('');
const suggestionsFactures = ref([]);
const afficherSuggestions = ref(false);

// Recherche intelligente pour bordereaux (livraisons)
const rechercheBordereau = ref('');
const suggestionsBordereaux = ref([]);
const afficherSuggestionsBordereau = ref(false);

// Filtres séparés pour bordereaux et livraisons
const filtresBordereaux = reactive({
    recherche: '',
    statut: '',
    type_document: '',
    date_debut: '',
    date_fin: '',
});

const filtresLivraisons = reactive({
    recherche: '',
    statut: '',
    date_debut: '',
    date_fin: '',
});

// Ancien objet filtres pour compatibilité (sera remplacé progressivement)
const filtres = filtresBordereaux;

// Statistiques
const stats = reactive({
    total_bordereaux: 0,
    bordereaux_valides: 0,
    livraisons_en_cours: 0,
    livraisons_terminees: 0,
    livraisons_en_preparation: 0,
    total_livraisons: 0
});

// Formulaire bordereau
const formBordereau = reactive({
    date_bordereau: '',
    client_id: '',
    client_nom: '',
    agence_id: '',
    agence_nom: '',
    facture_id: '',
    bon_commande_id: '',
    facture_normale_id: '',
    facture_vente_direct_id: '',
    type_document: '',
    numero_bordereau: '',
    adresse_livraison: '',
    contact_livraison: '',
    total_articles: 0,
    total_packs: 0,
    total_pieces: 0,
    montant_ht: 0,
    montant_tva: 0,
    montant_precompte: 0,
    montant_ttc: 0,
    transporteur_id: '',
    date_livraison_prevue: '',
    heure_livraison: '',
    observations: '',
    lignes: [],
});

// Formulaire livraison
const formLivraison = reactive({
    bordereau_id: '',
    date_livraison: '',
    type_livraison: '',
    transporteur_id: '',
    date_prevue: '',
    heure_prevue: '',
    adresse_livraison: '',
    contact_livraison: '',
    observations: '',
    remarques_livraison: '',
    articles: [],
});

// Méthodes pour bordereaux
const ouvrirModalBordereau = async () => {
    // Réinitialiser le formulaire
    Object.assign(formBordereau, {
        date_bordereau: new Date().toISOString().split('T')[0],
        client_id: '',
        client_nom: '',
        agence_id: '',
        agence_nom: '',
        facture_id: '',
        bon_commande_id: '',
        facture_normale_id: '',
        type_document: '',
        numero_bordereau: '',
        adresse_livraison: '',
        contact_livraison: '',
        total_articles: 0,
        total_packs: 0,
        total_pieces: 0,
        montant_ht: 0,
        montant_tva: 0,
        montant_precompte: 0,
        montant_ttc: 0,
        transporteur_id: '',
        date_livraison_prevue: '',
        heure_livraison: '',
        observations: '',
        lignes: [],
    });

    // Réinitialiser les recherches
    rechercheFacture.value = '';
    suggestionsFactures.value = [];
    afficherSuggestions.value = false;
};

const genererNumeroBordereau = async () => {
    try {
        const response = await axiosInstance.get('/bordereaux-livraison/generer-numero');
        formBordereau.numero_bordereau = response.data.numero;
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error);
        formBordereau.numero_bordereau = 'BL-' + new Date().getFullYear() + '-' + String(Date.now()).slice(-4);
    }
};

const rechercherFactures = async () => {
    afficherSuggestions.value = true;
    console.log('🔍 Recherche de documents avec:', rechercheFacture.value);

    if (rechercheFacture.value.length < 1) {
        suggestionsFactures.value = [];
        console.log('❌ Recherche trop courte, minimum 1 caractère');
        return;
    }

    try {
        console.log('📡 Appel API: /bordereaux-livraison/rechercher-documents avec q=' + rechercheFacture.value);
        const response = await axiosInstance.get('/bordereaux-livraison/rechercher-documents', {
            params: {
                q: rechercheFacture.value,
            },
        });
        console.log('✅ Réponse API:', response.data);
        suggestionsFactures.value = response.data || [];
        console.log('📋 Suggestions:', suggestionsFactures.value.length, 'documents trouvés');

        if (suggestionsFactures.value.length > 0) {
            afficherSuggestions.value = true;
        }
    } catch (error) {
        console.error('❌ Erreur lors de la recherche des documents:', error);
        suggestionsFactures.value = [];
    }
};

const fermerSuggestions = () => {
    setTimeout(() => {
        afficherSuggestions.value = false;
    }, 200);
};

const rechercherBordereaux = async () => {
    const query = rechercheBordereau.value;

    if (query.length < 2) {
        suggestionsBordereaux.value = [];
        return;
    }

    try {
        // Filtrer les bordereaux validés selon la recherche
        suggestionsBordereaux.value = bordereauxValides.value.filter((bl) => {
            const numero = bl.numero_bordereau?.toLowerCase() || '';
            const client = bl.client?.toLowerCase() || '';
            const searchLower = query.toLowerCase();

            return numero.includes(searchLower) || client.includes(searchLower);
        });

        afficherSuggestionsBordereau.value = true;
    } catch (error) {
        console.error('Erreur recherche bordereaux:', error);
        suggestionsBordereaux.value = [];
    }
};

const selectionnerBordereau = async (bordereau) => {
    try {
        // Remplir le champ de recherche
        rechercheBordereau.value = bordereau.numero_bordereau;

        // Définir le bordereau sélectionné
        formLivraison.bordereau_id = bordereau.id;
        
        // Pré-remplir l'adresse et le contact de livraison depuis le bordereau
        if (bordereau.adresse_livraison) {
            formLivraison.adresse_livraison = bordereau.adresse_livraison;
        }
        if (bordereau.contact_livraison) {
            formLivraison.contact_livraison = bordereau.contact_livraison;
        }

        // Charger les détails du bordereau
        await chargerDetailsBordereau();
        
        // Après le chargement des détails, mettre à jour l'adresse et le contact si disponibles
        if (bordereauSelectionne.value) {
            if (bordereauSelectionne.value.adresse_livraison) {
                formLivraison.adresse_livraison = bordereauSelectionne.value.adresse_livraison;
            }
            if (bordereauSelectionne.value.contact_livraison) {
                formLivraison.contact_livraison = bordereauSelectionne.value.contact_livraison;
            }
        }

        // Fermer les suggestions
        afficherSuggestionsBordereau.value = false;
    } catch (error) {
        console.error('Erreur sélection bordereau:', error);
        alert('Erreur lors de la sélection du bordereau');
    }
};

const fermerSuggestionsBordereau = () => {
    setTimeout(() => {
        afficherSuggestionsBordereau.value = false;
    }, 200);
};

const selectionnerFacture = async (document) => {
    // Note: On permet maintenant la création de plusieurs BL pour un même BC
    // L'indication visuelle rouge (bordereau_existant) reste pour informer l'utilisateur
    
    // Vérifier si c'est un bon de commande en attente ou en brouillon
    if (document.type_document === 'bon_commande' && (document.statut === 'en_attente' || document.statut === 'brouillon')) {
        const statutLibelle = document.statut === 'brouillon' ? 'en brouillon' : 'en attente';
        alert(`⚠️ Ce bon de commande (${document.code_facture}) est ${statutLibelle}. Veuillez d'abord le confirmer avant de créer un bordereau de livraison.`);
        return;
    }

    try {
        let documentComplet = null;
        const typeDocument = document.type_document || 'facture_vente_directe';

        console.log('📄 Chargement du document:', { type: typeDocument, id: document.document_id });

        // Charger les détails complets du document selon son type
        if (typeDocument === 'facture_vente_directe') {
            const response = await axiosInstance.get(`/factures/${document.document_id}`);
            documentComplet = response.data;
        } else if (typeDocument === 'facture') {
            // Pour les factures de la table factures
            try {
                const response = await axiosInstance.get(`/api/new-factures/${document.document_id}`);
                documentComplet = response.data;
            } catch (error) {
                console.error('❌ Erreur lors du chargement de la facture:', error.response?.status);
                // Si l'endpoint ne fonctionne pas, utiliser les données déjà disponibles
                if (error.response?.status === 404) {
                    alert(`La facture ${document.code_facture} n'a pas pu être chargée. Elle pourrait ne pas exister dans la base de données.`);
                    return;
                }
                throw error;
            }
        } else if (typeDocument === 'bon_commande') {
            // Pour les bons de commande
            const response = await axiosInstance.get(`/api/bons-commande/${document.document_id}`);
            documentComplet = response.data;
        }

        if (!documentComplet) {
            console.error('❌ Document non chargé');
            alert('Erreur : Impossible de charger le document sélectionné');
            return;
        }

        // Si le document n'a pas d'ID, c'est qu'il n'existe pas dans la base
        if (!documentComplet.id) {
            console.warn('⚠️ Document sans ID, création de bordereau sans référence facture');
            formBordereau.facture_id = null;
            rechercheFacture.value = document.code_facture;
            // Remplir avec les données de base du document sélectionné
            if (document.client_id) {
                formBordereau.client_id = document.client_id;
                formBordereau.client_nom = document.client?.nom || document.acheteur;
            }
            if (document.agence_id) {
                formBordereau.agence_id = document.agence_id;
                formBordereau.agence_nom = document.agence?.libelle || 'Agence';
            }
            return;
        }

        // Remplir le formulaire selon le type de document
        formBordereau.type_document = typeDocument;

        // Réinitialiser tous les IDs de documents
        formBordereau.facture_id = null;
        formBordereau.bon_commande_id = null;
        formBordereau.facture_normale_id = null;
        formBordereau.facture_vente_direct_id = null;

        // Définir l'ID approprié selon le type
        switch (typeDocument) {
            case 'facture_vente_directe':
                formBordereau.facture_vente_direct_id = documentComplet.id || null;
                break;
            case 'bon_commande':
                formBordereau.bon_commande_id = documentComplet.id || null;
                break;
            case 'facture_normale':
                formBordereau.facture_normale_id = documentComplet.id || null;
                break;
        }

        rechercheFacture.value = documentComplet.code_facture || documentComplet.code_bon_commande || document.code_facture;

        // Remplir automatiquement le client
        if (documentComplet.client_id && documentComplet.client) {
            formBordereau.client_id = documentComplet.client_id;
            formBordereau.client_nom = documentComplet.client.nom;
            formBordereau.adresse_livraison = documentComplet.client.adresse || '';
            formBordereau.contact_livraison = documentComplet.client.telephone || '';
        } else {
            // Client comptoir - pas de client_id (null), utiliser les infos de la facture
            formBordereau.client_id = null;
            formBordereau.client_nom = documentComplet.acheteur || 'Client comptoir';
            formBordereau.adresse_livraison = documentComplet.client_detail || '';
            formBordereau.contact_livraison = '';
        }

        // Remplir automatiquement l'agence
        if (documentComplet.agence_id && documentComplet.agence) {
            formBordereau.agence_id = documentComplet.agence_id;
            formBordereau.agence_nom = documentComplet.agence.libelle;
        }

        // Générer le numéro de bordereau basé sur le document mais unique
        // Exemple: FV0102251008225532 → BL0102251008225532 ou BC0102251008225532 → BL0102251008225532
        const codeDocument = documentComplet.code_facture || documentComplet.code_bon_commande;
        if (codeDocument && codeDocument.length > 2) {
            const numeroBase = 'BL' + codeDocument.substring(2);

            // Vérifier si ce numéro existe déjà
            try {
                const checkResponse = await axiosInstance.get('/bordereaux-livraison/verifier-numero', {
                    params: { numero: numeroBase },
                });

                if (checkResponse.data.exists) {
                    // Si le numéro existe, ajouter un suffixe avec timestamp
                    const timestamp = Date.now().toString().slice(-4);
                    formBordereau.numero_bordereau = numeroBase + '-' + timestamp;
                    console.log('⚠️ Numéro existant, nouveau numéro généré:', formBordereau.numero_bordereau);
                } else {
                    formBordereau.numero_bordereau = numeroBase;
                }
            } catch (error) {
                // En cas d'erreur, utiliser le numéro avec timestamp
                const timestamp = Date.now().toString().slice(-4);
                formBordereau.numero_bordereau = numeroBase + '-' + timestamp;
            }
        } else {
            await genererNumeroBordereau();
        }

        // Charger les lignes du document comme articles du bordereau
        if (documentComplet.lignes && documentComplet.lignes.length > 0) {
            // Récupérer le taux de TVA global du document (pour fallback)
            const tauxTVAGlobal = documentComplet.tva || documentComplet.tva_global || 0;

            // Récupérer le taux de précompte global du document (pour fallback)
            const tauxPrecompteGlobal = documentComplet.precompte || documentComplet.precompte_global || 0;
            const montantPrecompteGlobal = documentComplet.montant_precompte || 0;

            formBordereau.lignes = documentComplet.lignes.map((ligne) => {
                // Utiliser le taux de TVA de la ligne, sinon le taux global du document
                const tauxTVALigne = ligne.tva || ligne.taux_tva || tauxTVAGlobal;
                
                // Calculer le montant HT de la ligne : utiliser total_ligne_ht si disponible, sinon calculer
                let montantHT = parseFloat(ligne.montant_ht || ligne.total_ligne_ht || 0);
                if (montantHT === 0 || (!ligne.montant_ht && !ligne.total_ligne_ht)) {
                    // Si aucun montant HT n'est disponible, calculer à partir du prix et de la quantité
                    const quantite = parseFloat(ligne.quantite) || 0;
                    const prixUnitaire = parseFloat(ligne.prix_vente_ht || ligne.prix_unitaire || 0);
                    const multiplicateur = parseFloat(ligne.multiplicateur || 1);
                    montantHT = quantite * prixUnitaire * multiplicateur;
                }

                // Calculer les montants de TVA et précompte
                // Si les montants sont déjà dans la ligne, les utiliser, sinon calculer
                let montantTVA = parseFloat(ligne.montant_tva || 0);
                let montantPrecompte = parseFloat(ligne.montant_precompte || 0);
                
                if (montantTVA === 0 || (ligne.montant_tva === undefined && ligne.montant_tva === null)) {
                    // Calculer proportionnellement depuis les montants globaux si disponible
                    const montantHTGlobal = parseFloat(documentComplet.montant_ht || documentComplet.total_ht || 0);
                    if (montantHTGlobal > 0) {
                        const montantTVAGlobal = parseFloat(documentComplet.montant_tva || 0);
                        montantTVA = (montantHT / montantHTGlobal) * montantTVAGlobal;
                    } else {
                        montantTVA = montantHT * (parseFloat(tauxTVALigne) / 100);
                    }
                }
                
                if (montantPrecompte === 0 || (ligne.montant_precompte === undefined && ligne.montant_precompte === null)) {
                    // Calculer proportionnellement depuis les montants globaux si disponible
                    const montantHTGlobal = parseFloat(documentComplet.montant_ht || documentComplet.total_ht || 0);
                    if (montantHTGlobal > 0 && montantPrecompteGlobal > 0) {
                        montantPrecompte = (montantHT / montantHTGlobal) * parseFloat(montantPrecompteGlobal);
                    } else if (parseFloat(tauxPrecompteGlobal) > 0) {
                        montantPrecompte = montantHT * (parseFloat(tauxPrecompteGlobal) / 100);
                    } else {
                        montantPrecompte = 0;
                    }
                }

                // Utiliser le montant TTC stocké si disponible, sinon calculer
                let montantTTC = parseFloat(ligne.montant_ttc || ligne.total_ligne_ttc || 0);
                if (montantTTC === 0 || montantTTC === montantHT) {
                    // Si le TTC est égal au HT ou 0, recalculer avec TVA et précompte
                    // S'assurer que toutes les valeurs sont des nombres avant l'addition
                    montantTTC = parseFloat(montantHT) + parseFloat(montantTVA) + parseFloat(montantPrecompte);
                }

                return {
                    article_id: ligne.article_id,
                    designation: ligne.nom || ligne.article?.nom || ligne.article?.designation || 'Article',
                    code_article: ligne.article?.code || ligne.article?.code_article || '',
                    quantite: ligne.quantite,
                    type_unite: ligne.type_unite || 'pack', // Copier le type d'unité
                    conditionnement: ligne.article?.conditionnement || ligne.conditionnement || null,
                    prix_unitaire: ligne.prix_vente_ht || ligne.prix_unitaire || 0,
                    taux_tva: tauxTVALigne,
                    stock_disponible: 0, // Sera mis à jour après
                    montant_ht: montantHT,
                    montant_tva: montantTVA,
                    montant_precompte: montantPrecompte,
                    montant_ttc: montantTTC,
                    suggestions: [],
                };
            });

            // Charger les stocks réels par agence pour chaque article
            if (formBordereau.agence_id) {
                await chargerStocksParAgence(formBordereau.agence_id);
            }

            // Recalculer les totaux depuis les lignes pour s'assurer de la cohérence
            calculerTotaux();
            
            // Si les totaux calculés sont différents des totaux du document (arrondis à l'entier près),
            // utiliser les totaux calculés pour garantir la cohérence
            const totalHTCalcule = formBordereau.lignes.reduce((sum, ligne) => sum + (parseFloat(ligne.montant_ht) || 0), 0);
            const totalTVACalcule = formBordereau.lignes.reduce((sum, ligne) => sum + (parseFloat(ligne.montant_tva) || 0), 0);
            const totalPrecompteCalcule = formBordereau.lignes.reduce((sum, ligne) => sum + (parseFloat(ligne.montant_precompte) || 0), 0);
            const totalTTCCalcule = formBordereau.lignes.reduce((sum, ligne) => sum + (parseFloat(ligne.montant_ttc) || 0), 0);
            
            // Utiliser les totaux calculés si les lignes ont été correctement calculées
            if (totalHTCalcule > 0) {
                formBordereau.montant_ht = totalHTCalcule;
                formBordereau.montant_tva = totalTVACalcule;
                formBordereau.montant_precompte = totalPrecompteCalcule;
                formBordereau.montant_ttc = totalTTCCalcule;
            } else {
                // Sinon, utiliser les totaux du document
        formBordereau.montant_ht = documentComplet.montant_ht || documentComplet.total_ht || 0;
        formBordereau.montant_tva = documentComplet.montant_tva || documentComplet.tva || 0;
        formBordereau.montant_precompte = documentComplet.montant_precompte || documentComplet.precompte || 0;
        formBordereau.montant_ttc = documentComplet.montant_ttc || documentComplet.total_ttc || 0;
            }
        }

        console.log('💰 Montants récupérés du document:', {
            type: typeDocument,
            ht: formBordereau.montant_ht,
            tva: formBordereau.montant_tva,
            precompte: formBordereau.montant_precompte,
            ttc: formBordereau.montant_ttc,
            total_articles: formBordereau.total_articles,
        });

        afficherSuggestions.value = false;
        suggestionsFactures.value = [];
    } catch (error) {
        console.error('Erreur lors de la sélection du document:', error);
        alert('Erreur lors du chargement des détails du document');
    }
};

const chargerStocksParAgence = async (agenceId) => {
    try {
        console.log("📦 Chargement des stocks pour l'agence:", agenceId);

        // Récupérer les IDs des articles
        const articleIds = formBordereau.lignes.map((ligne) => ligne.article_id).filter((id) => id);

        if (articleIds.length === 0) return;

        // Appeler l'API pour récupérer les stocks
        const response = await axiosInstance.get('/stocks-par-entrepot/par-agence', {
            params: {
                agence_id: agenceId,
                article_ids: articleIds.join(','),
            },
        });

        const stocks = response.data || [];
        console.log('✅ Stocks récupérés:', stocks);

        // Mettre à jour les stocks disponibles
        formBordereau.lignes.forEach((ligne) => {
            const stockInfo = stocks.find((s) => s.article_id == ligne.article_id);
            if (stockInfo) {
                ligne.stock_disponible = stockInfo.stock_actuel || 0;
                console.log(`📊 Article ${ligne.designation}: stock = ${ligne.stock_disponible}`);
            } else {
                ligne.stock_disponible = 0;
                console.log(`⚠️ Article ${ligne.designation}: stock non trouvé`);
            }
        });
    } catch (error) {
        console.error('❌ Erreur lors du chargement des stocks:', error);
        // En cas d'erreur, garder les stocks à 0
    }
};

const ajouterLigne = () => {
    formBordereau.lignes.push({
        article_id: null,
        designation: '',
        code_article: '',
        quantite: 1,
        type_unite: 'pack', // Par défaut pack
        conditionnement: null,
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
        const response = await axiosInstance.get('/articles/recherche', {
            params: {
                recherche: query,
                agence_id: formBordereau.agence_id,
            },
        });

        // Filtrer les articles déjà sélectionnés
        const articlesDejaSelectionnes = formBordereau.lignes
            .filter((l, idx) => idx !== formBordereau.lignes.indeXAF(ligne) && l.designation)
            .map((l) => l.designation);

        const articlesFiltres = response.data.filter((article) => !articlesDejaSelectionnes.includes(article.designation));

        ligne.suggestions = articlesFiltres.slice(0, 10);
    } catch (error) {
        console.error("Erreur lors de la recherche d'articles:", error);
        ligne.suggestions = [];
    }
};

const masquerSuggestions = (ligne) => {
    setTimeout(() => {
        ligne.suggestions = [];
    }, 200);
};

const choisirArticle = (index, article) => {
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
    ligne.conditionnement = article.conditionnement || null;
    ligne.type_unite = article.type_unite || 'pack'; // Par défaut pack
    ligne.suggestions = [];

    calculerMontantLigne(ligne);
    calculerTotaux();
};

const calculerMontantLigne = (ligne) => {
    if (!ligne) return;

    // S'assurer que toutes les valeurs sont des nombres
    const quantite = parseFloat(ligne.quantite) || 0;
    const prixUnitaire = parseFloat(ligne.prix_unitaire) || 0;
    const tauxTVA = parseFloat(ligne.taux_tva) || 0;
    
    const montantHT = quantite * prixUnitaire;
    const montantTVA = montantHT * (tauxTVA / 100);
    const montantPrecompte = parseFloat(ligne.montant_precompte) || 0;
    const montantTTC = montantHT + montantTVA + montantPrecompte;

    ligne.montant_ht = montantHT;
    ligne.montant_tva = montantTVA;
    ligne.montant_ttc = montantTTC;

    calculerTotaux();
};

const formaterPrix = (prix) => {
    // Si c'est déjà une chaîne formatée (contient des espaces), la retourner telle quelle
    if (typeof prix === 'string' && prix.includes(' ')) {
        return prix;
    }

    // Sinon, formater le nombre
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(prix || 0);
};

const formaterHeure = (heure) => {
    if (!heure) return null;

    try {
        // Si c'est un timestamp ISO complet (2025-10-16T15:15:00.000000Z)
        if (typeof heure === 'string' && heure.includes('T')) {
            const date = new Date(heure);
            return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
        }

        // Si c'est déjà une heure formatée (HH:MM)
        if (typeof heure === 'string' && heure.match(/^\d{2}:\d{2}/)) {
            return heure.substring(0, 5); // Garder seulement HH:MM
        }

        return heure;
    } catch (error) {
        console.error('Erreur formatage heure:', error);
        return heure;
    }
};

const calculerMontantHT = (ligne) => {
    const quantite = ligne.quantite_commande || ligne.quantite || 0;
    const prixUnitaire = ligne.prix_unitaire || 0;
    return quantite * prixUnitaire;
};

const calculerMontantTVA = (ligne) => {
    // Si le bordereau a un montant TVA global, calculer la part proportionnelle
    if (bordereauSelectionne.value && bordereauSelectionne.value.montant_tva > 0) {
        const montantHTLigne = calculerMontantHT(ligne);
        const montantHTTotal = bordereauSelectionne.value.montant_ht || 1;
        const proportionTVA = bordereauSelectionne.value.montant_tva;

        // Calculer la TVA proportionnelle pour cette ligne
        return (montantHTLigne / montantHTTotal) * proportionTVA;
    }

    // Sinon utiliser le taux de TVA de la ligne
    const montantHT = calculerMontantHT(ligne);
    const tauxTVA = ligne.taux_tva || ligne.tva || 0;
    return montantHT * (tauxTVA / 100);
};

const calculerMontantTTC = (ligne) => {
    const montantHT = calculerMontantHT(ligne);
    const montantTVA = calculerMontantTVA(ligne);
    return montantHT + montantTVA;
};

const calculerQuantitePieces = (quantitePacks, conditionnement) => {
    if (!conditionnement) return quantitePacks;

    // Parser le conditionnement (ex: P24, P12, etc.)
    const match = conditionnement.match(/P(\d+)/i);
    if (match) {
        const piecesParPack = parseInt(match[1]);
        return quantitePacks * piecesParPack;
    }

    return quantitePacks;
};

const formaterDate = (date) => {
    if (!date) return 'Non spécifiée';

    try {
        // Si c'est déjà une date formatée, la retourner
        if (typeof date === 'string' && date.includes('/')) {
            return date;
        }

        // Convertir en objet Date
        const dateObj = new Date(date);

        // Vérifier si la date est valide
        if (isNaN(dateObj.getTime())) {
            return 'Date invalide';
        }

        // Formater en français
        return dateObj.toLocaleDateString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        });
    } catch (error) {
        return 'Date invalide';
    }
};

const supprimerLigne = (index) => {
    formBordereau.lignes.splice(index, 1);
    calculerTotaux();
};

const calculerTotaux = () => {
    let totalPacks = 0;
    let totalPieces = 0;
    let montantHT = 0;
    let montantTVA = 0;
    let montantTTC = 0;

    formBordereau.lignes.forEach((ligne) => {
        const quantite = parseFloat(ligne.quantite) || 0;
        const typeUnite = ligne.type_unite || 'pack';
        
        if (typeUnite === 'piece') {
            totalPieces += quantite;
        } else {
            // Par défaut, on considère comme pack
            totalPacks += quantite;
        }
        
        montantHT += parseFloat(ligne.montant_ht) || 0;
        montantTVA += parseFloat(ligne.montant_tva) || 0;
        montantTTC += parseFloat(ligne.montant_ttc) || 0;
    });

    formBordereau.total_packs = totalPacks;
    formBordereau.total_pieces = totalPieces;
    formBordereau.total_articles = totalPacks + totalPieces; // Conservé pour compatibilité
    
    // Ne mettre à jour les montants que s'ils ne sont pas déjà définis ou s'ils sont différents
    // Cela permet de préserver les montants globaux du document si ils sont plus précis
    if (montantHT > 0 || !formBordereau.montant_ht) {
    formBordereau.montant_ht = montantHT;
    formBordereau.montant_tva = montantTVA;
        // Calculer le précompte total depuis les lignes
        const totalPrecompte = formBordereau.lignes.reduce((sum, ligne) => sum + (parseFloat(ligne.montant_precompte) || 0), 0);
        formBordereau.montant_precompte = totalPrecompte;
    formBordereau.montant_ttc = montantTTC;
    }
};

const formaterTotalArticles = () => {
    const packs = formBordereau.total_packs || 0;
    const pieces = formBordereau.total_pieces || 0;
    
    if (packs > 0 && pieces > 0) {
        return `${packs.toFixed(0)} pack${packs > 1 ? 's' : ''} + ${pieces.toFixed(0)} pièce${pieces > 1 ? 's' : ''}`;
    } else if (packs > 0) {
        return `${packs.toFixed(0)} pack${packs > 1 ? 's' : ''}`;
    } else if (pieces > 0) {
        return `${pieces.toFixed(0)} pièce${pieces > 1 ? 's' : ''}`;
    } else {
        return '0';
    }
};

// Calculer les totaux pour un bordereau sélectionné
const calculerTotauxBordereauSelectionne = (bordereau) => {
    if (!bordereau || !bordereau.articles) {
        return { totalPacks: 0, totalPieces: 0 };
    }
    
    let totalPacks = 0;
    let totalPieces = 0;
    
    bordereau.articles.forEach((ligne) => {
        const quantite = parseFloat(ligne.quantite_commande || ligne.quantite || 0);
        const typeUnite = ligne.type_unite || 'pack';
        
        if (typeUnite === 'piece') {
            totalPieces += quantite;
        } else {
            totalPacks += quantite;
        }
    });
    
    return { totalPacks, totalPieces };
};

// Formater le total d'un bordereau sélectionné
const formaterTotalBordereauSelectionne = (bordereau) => {
    const { totalPacks, totalPieces } = calculerTotauxBordereauSelectionne(bordereau);
    
    if (totalPacks > 0 && totalPieces > 0) {
        return `${totalPacks.toFixed(0)} pack${totalPacks > 1 ? 's' : ''} + ${totalPieces.toFixed(0)} pièce${totalPieces > 1 ? 's' : ''}`;
    } else if (totalPacks > 0) {
        return `${totalPacks.toFixed(0)} pack${totalPacks > 1 ? 's' : ''}`;
    } else if (totalPieces > 0) {
        return `${totalPieces.toFixed(0)} pièce${totalPieces > 1 ? 's' : ''}`;
    } else {
        return '0';
    }
};

// Formater l'affichage de la quantité d'une ligne (avec type d'unité)
const formaterQuantiteLigne = (ligne) => {
    const quantite = parseFloat(ligne.quantite_commande || ligne.quantite || 0);
    const typeUnite = ligne.type_unite || 'pack';
    // Essayer de récupérer le conditionnement de plusieurs façons
    const conditionnement = ligne.article?.conditionnement || ligne.conditionnement || (ligne.article && typeof ligne.article === 'object' ? ligne.article.conditionnement : null);
    
    if (typeUnite === 'piece') {
        return `${quantite.toFixed(0)} pièce${quantite > 1 ? 's' : ''}`;
    } else {
        // C'est un pack, on peut aussi afficher le nombre de pièces si on a le conditionnement
        let texte = `${quantite.toFixed(0)} pack${quantite > 1 ? 's' : ''}`;
        if (conditionnement) {
            const piecesParPack = calculerQuantitePieces(1, conditionnement);
            if (piecesParPack > 1) {
                const totalPieces = quantite * piecesParPack;
                texte += ` (${totalPieces.toFixed(0)} pièces)`;
            }
        }
        return texte;
    }
};

// Formater l'affichage de la quantité pour les articles dans le formulaire de livraison
const formaterQuantiteArticleLivraison = (quantite, typeUnite, conditionnement) => {
    const qty = parseFloat(quantite || 0);
    const type = typeUnite || 'pack';
    
    if (type === 'piece') {
        return `${qty.toFixed(0)} pièce${qty > 1 ? 's' : ''}`;
    } else {
        // C'est un pack
        let texte = `${qty.toFixed(0)} pack${qty > 1 ? 's' : ''}`;
        if (conditionnement) {
            const piecesParPack = calculerQuantitePieces(1, conditionnement);
            if (piecesParPack > 1) {
                const totalPieces = qty * piecesParPack;
                texte += ` (${totalPieces.toFixed(0)} pièces)`;
            }
        }
        return texte;
    }
};

const creerBordereau = async () => {
    const erreurs = [];

    // Vérifier qu'un document de référence a été sélectionné
    if (!formBordereau.type_document || (!formBordereau.facture_id && !formBordereau.bon_commande_id && !formBordereau.facture_normale_id && !formBordereau.facture_vente_direct_id)) {
        erreurs.push('Veuillez sélectionner un document de référence');
    }

    if (!formBordereau.adresse_livraison || !formBordereau.adresse_livraison.trim()) {
        erreurs.push('L\'adresse de livraison est obligatoire');
    }

    if (formBordereau.lignes.length === 0) {
        erreurs.push('Veuillez ajouter au moins un article');
    }

    const articlesSansNom = formBordereau.lignes.filter((ligne) => !ligne.designation.trim());
    if (articlesSansNom.length > 0) {
        erreurs.push('Tous les articles doivent avoir un nom');
    }

    if (erreurs.length > 0) {
        alert('Erreurs de validation :\n' + erreurs.join('\n'));
        return;
    }

    try {
        // Nettoyer les données avant l'envoi : convertir les chaînes vides en null et s'assurer que les nombres sont bien des nombres
        const donneesNettoyees = {
            ...formBordereau,
            client_id: formBordereau.client_id || null,
            facture_id: formBordereau.facture_id || null,
            bon_commande_id: formBordereau.bon_commande_id || null,
            facture_normale_id: formBordereau.facture_normale_id || null,
            facture_vente_direct_id: formBordereau.facture_vente_direct_id || null,
            transporteur_id: formBordereau.transporteur_id || null,
            date_livraison_prevue: formBordereau.date_livraison_prevue || null,
            heure_livraison: formBordereau.heure_livraison || null,
            observations: formBordereau.observations || null,
            montant_ht: parseFloat(formBordereau.montant_ht) || 0,
            montant_tva: parseFloat(formBordereau.montant_tva) || 0,
            montant_precompte: parseFloat(formBordereau.montant_precompte) || 0,
            montant_ttc: parseFloat(formBordereau.montant_ttc) || 0,
            total_articles: parseInt(formBordereau.total_articles) || 0,
            lignes: formBordereau.lignes.map((ligne) => ({
                ...ligne,
                article_id: parseInt(ligne.article_id),
                quantite: parseFloat(ligne.quantite) || 0,
                prix_unitaire: parseFloat(ligne.prix_unitaire) || 0,
                taux_tva: parseFloat(ligne.taux_tva) || 0,
                montant_ht: parseFloat(ligne.montant_ht) || 0,
                montant_tva: parseFloat(ligne.montant_tva) || 0,
                montant_precompte: parseFloat(ligne.montant_precompte) || 0,
                montant_ttc: parseFloat(ligne.montant_ttc) || 0,
            }))
        };

        const response = await axiosInstance.post('/bordereaux-livraison', donneesNettoyees);
        alert('Bordereau créé avec succès!');
        await chargerDonnees();
        ouvrirModalBordereau();
    } catch (error) {
        console.error('Erreur lors de la création:', error);
        const messageErreur = error.response?.data?.error || error.response?.data?.message || error.message || 'Erreur lors de la création du bordereau';
        alert('Erreur lors de la création du bordereau : ' + messageErreur);
    }
};

const previsualiserBordereau = () => {
    // Vérifier les données obligatoires
    const erreurs = [];

    // Le client_id est optionnel pour les factures vente directe de type comptoir
    if (!formBordereau.client_id && !formBordereau.client_nom) {
        erreurs.push('Client ou nom du client manquant');
    }
    if (!formBordereau.agence_id) erreurs.push('Agence manquante');
    if (!formBordereau.adresse_livraison || !formBordereau.adresse_livraison.trim()) {
        erreurs.push('L\'adresse de livraison est obligatoire');
    }
    if (formBordereau.lignes.length === 0) erreurs.push('Aucun article ajouté');

    if (erreurs.length > 0) {
        alert('Erreurs de validation :\n' + erreurs.join('\n'));
        return;
    }

    console.log('Prévisualisation bordereau:', formBordereau);
    modalPrevisualisation.value = true;
};

const fermerPrevisualisation = () => {
    modalPrevisualisation.value = false;
};

// Méthodes pour livraisons
const ouvrirModalLivraison = async () => {
    // Réinitialiser le formulaire
    Object.assign(formLivraison, {
        bordereau_id: '',
        date_livraison: new Date().toISOString().split('T')[0],
        type_livraison: '',
        transporteur_id: '',
        date_prevue: '',
        heure_prevue: '',
        adresse_livraison: '',
        contact_livraison: '',
        observations: '',
        remarques_livraison: '',
        articles: [],
    });
    detailsBordereau.value = null;

    // Réinitialiser la recherche de bordereau
    rechercheBordereau.value = '';
    suggestionsBordereaux.value = [];
    afficherSuggestionsBordereau.value = false;
};

const chargerDetailsBordereau = async () => {
    if (!formLivraison.bordereau_id) {
        console.warn('⚠️ Aucun ID de bordereau fourni');
        detailsBordereau.value = null;
        return;
    }

    const bordereauId = formLivraison.bordereau_id;
    console.log('🔍 Chargement des détails du bordereau ID:', bordereauId);

    try {
        const response = await axiosInstance.get(`/bordereaux-livraison/${bordereauId}`);
        console.log('✅ Détails du bordereau chargés:', response.data);
        detailsBordereau.value = response.data;

        // Pré-remplir l'adresse et le contact de livraison depuis le bordereau
        if (response.data.adresse_livraison) {
            formLivraison.adresse_livraison = response.data.adresse_livraison;
        }
        if (response.data.contact_livraison) {
            formLivraison.contact_livraison = response.data.contact_livraison;
        }
        
        // Pré-remplir aussi les autres champs si disponibles
        if (response.data.transporteur_id && !formLivraison.transporteur_id) {
            formLivraison.transporteur_id = response.data.transporteur_id;
        }
        if (response.data.date_livraison_prevue && !formLivraison.date_prevue) {
            formLivraison.date_prevue = response.data.date_livraison_prevue;
        }
        if (response.data.heure_livraison && !formLivraison.heure_prevue) {
            formLivraison.heure_prevue = response.data.heure_livraison;
        }
        if (response.data.observations && !formLivraison.observations) {
            formLivraison.observations = response.data.observations;
        }

        // Préparer les articles pour la livraison
        if (response.data.articles && Array.isArray(response.data.articles)) {
        formLivraison.articles = response.data.articles.map((article) => {
            const quantiteCommandee = Number(article.quantite_commande) || 0;
            const montantTtcLigne = Number(article.montant_ttc) || (
                Number(article.montant_ht || 0)
                + Number(article.montant_tva || 0)
                + Number(article.montant_precompte || 0)
            );
            const prixUnitaireTtc = quantiteCommandee > 0
                ? montantTtcLigne / quantiteCommandee
                : Number(article.prix_unitaire || 0);

            return {
            article_id: article.article_id,
            designation: article.article?.nom || article.article?.designation || 'Article non trouvé',
            code_article: article.article?.code || article.article?.code_article || 'N/A',
            quantite_commande: article.quantite_commande,
            quantite_livree: article.quantite_commande, // Par défaut, livrer tout
            ecart: 0,
            prix_unitaire: article.prix_unitaire,
            prix_unitaire_ttc: prixUnitaireTtc,
            taux_tva: article.article?.taux_tva || 0,
            montant_ht: article.montant_ht,
            montant_tva: article.montant_tva,
            montant_ttc: montantTtcLigne,
            type_unite: article.type_unite || 'pack', // Ajouter le type d'unité
            conditionnement: article.article?.conditionnement || article.conditionnement || null, // Ajouter le conditionnement
            };
        });
            console.log('✅ Articles préparés pour la livraison:', formLivraison.articles.length);
        } else {
            console.warn('⚠️ Aucun article trouvé dans le bordereau');
            formLivraison.articles = [];
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des détails:', error);
        console.error('📋 Détails de l\'erreur:', {
            status: error.response?.status,
            statusText: error.response?.statusText,
            data: error.response?.data,
            url: error.config?.url,
            bordereauId: bordereauId
        });
        
        if (error.response?.status === 404) {
            alert(`❌ Bordereau non trouvé (ID: ${bordereauId}). Il a peut-être été supprimé ou n'existe pas.`);
            // Réinitialiser le formulaire de livraison
            formLivraison.bordereau_id = '';
            detailsBordereau.value = null;
            formLivraison.articles = [];
        } else {
            alert('❌ Erreur lors du chargement des détails du bordereau: ' + (error.response?.data?.message || error.message));
        }
        throw error; // Re-throw pour que l'appelant puisse gérer l'erreur
    }
};

const calculerEcart = (article) => {
    article.ecart = article.quantite_livree - article.quantite_commande;
    article.montant_ht = article.quantite_livree * article.prix_unitaire;
    article.montant_tva = article.montant_ht * (article.taux_tva / 100);
    article.montant_ttc = article.quantite_livree * article.prix_unitaire_ttc;
};

const getEcartClass = (ecart) => {
    if (ecart > 0) return 'text-green-600 font-semibold';
    if (ecart < 0) return 'text-red-600 font-semibold';
    return 'text-gray-600';
};

const ajouterArticle = (article) => {
    // Vérifier si l'article existe déjà
    const articleExistant = formLivraison.articles.find((a) => a.article_id === article.article_id);

    if (articleExistant) {
        // Augmenter la quantité si l'article existe déjà
        articleExistant.quantite_livree += 1;
        calculerEcart(articleExistant);
    } else {
        // Ajouter un nouvel article
        const nouvelArticle = {
            article_id: article.article_id,
            designation: article.designation,
            code_article: article.code_article,
            quantite_commande: 0, // Nouvel article ajouté
            quantite_livree: 1,
            ecart: 1,
            prix_unitaire: article.prix_unitaire,
            prix_unitaire_ttc: article.prix_unitaire_ttc || article.prix_unitaire,
            taux_tva: article.taux_tva,
            montant_ht: article.prix_unitaire,
            montant_tva: (article.prix_unitaire * article.taux_tva) / 100,
            montant_ttc: article.prix_unitaire_ttc || article.prix_unitaire,
        };
        formLivraison.articles.push(nouvelArticle);
    }

    console.log('Article ajouté/modifié:', article.designation);
};

const supprimerArticle = (index) => {
    formLivraison.articles.splice(index, 1);
};

const creerLivraison = async () => {
    try {
        // Préparer les données avec tous les champs requis
        const donneesLivraison = {
            ...formLivraison,
            // S'assurer que les champs obligatoires sont présents
            adresse_livraison: formLivraison.adresse_livraison || '',
            contact_livraison: formLivraison.contact_livraison || '',
            remarques_livraison: formLivraison.remarques_livraison || '',
        };

        const response = await axiosInstance.post('/livraisons', donneesLivraison);
        alert('Livraison créée avec succès!');
        await chargerDonnees();
        ouvrirModalLivraison();
    } catch (error) {
        console.error('Erreur lors de la création:', error);
        alert('Erreur lors de la création de la livraison');
    }
};

const previsualiserLivraison = () => {
    console.log('Prévisualisation livraison:', formLivraison);

    // Vérifier les données obligatoires
    const erreurs = [];
    if (!formLivraison.bordereau_id) erreurs.push('Bordereau non sélectionné');
    if (!formLivraison.date_livraison) erreurs.push('Date de livraison manquante');
    if (!formLivraison.type_livraison) erreurs.push('Type de livraison non sélectionné');
    if (!formLivraison.date_prevue) erreurs.push('Date prévue manquante');
    if (!formLivraison.adresse_livraison) erreurs.push('Adresse de livraison manquante');
    if (!formLivraison.contact_livraison) erreurs.push('Contact livraison manquant');
    if (formLivraison.articles.length === 0) erreurs.push('Aucun article à livrer');

    if (erreurs.length > 0) {
        alert('Erreurs de validation :\n' + erreurs.join('\n'));
        return;
    }

    // Calculer les totaux
    const totalArticles = formLivraison.articles.reduce((sum, article) => sum + article.quantite_livree, 0);
    const totalMontant = formLivraison.articles.reduce((sum, article) => sum + article.montant_ttc, 0);

    const message = `📋 Prévisualisation de la livraison

📅 Date: ${formLivraison.date_livraison}
🚚 Type: ${formLivraison.type_livraison}
📦 Articles: ${totalArticles}
💰 Montant total: ${formaterPrix(totalMontant)} FCFA

Articles à livrer:
${formLivraison.articles.map((article) => `• ${article.designation} (${article.code_article}) - Qté: ${article.quantite_livree}`).join('\n')}`;

    alert(message);
};

// Méthodes utilitaires
const getTypeClass = (type) => {
    switch (type) {
        case 'complete':
            return 'bg-green-100 text-green-800';
        case 'partielle':
            return 'bg-blue-100 text-blue-800';
        case 'urgente':
            return 'bg-red-100 text-red-800';
        case 'programmee':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutClass = (statut) => {
    switch (statut) {
        // Statuts des bordereaux
        case 'brouillon':
            return 'bg-gray-100 text-gray-800';
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800';
        case 'valide':
            return 'bg-green-100 text-green-800';
        case 'livre':
            return 'bg-blue-100 text-blue-800';
        case 'annule':
        case 'annulé':
            return 'bg-red-100 text-red-800';
        case 'converti':
            return 'bg-purple-100 text-purple-800';
        // Statuts des livraisons
        case 'terminee':
            return 'bg-green-100 text-green-800';
        case 'en_cours':
            return 'bg-blue-100 text-blue-800';
        case 'en_preparation':
            return 'bg-yellow-100 text-yellow-800';
        case 'annulee':
        case 'annulée':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutLabel = (statut) => {
    switch (statut) {
        case 'brouillon':
            return 'Brouillon';
        case 'en_attente':
            return 'En attente';
        case 'valide':
            return 'Validé';
        case 'livre':
            return 'Livré';
        case 'annule':
        case 'annulé':
            return 'Annulé';
        case 'converti':
            return 'Converti';
        case 'terminee':
            return 'Terminée';
        case 'en_cours':
            return 'En cours';
        case 'en_preparation':
            return 'En préparation';
        case 'annulee':
        case 'annulée':
            return 'Annulée';
        default:
            return statut;
    }
};

const getStatutLivraisonClass = (statut) => {
    switch (statut) {
        case 'en_preparation':
            return 'bg-gradient-to-r from-yellow-100 to-yellow-200 text-yellow-800 border border-yellow-300';
        case 'en_cours':
            return 'bg-gradient-to-r from-blue-100 to-blue-200 text-blue-800 border border-blue-300';
        case 'terminee':
            return 'bg-gradient-to-r from-green-100 to-green-200 text-green-800 border border-green-300';
        case 'annulee':
            return 'bg-gradient-to-r from-red-100 to-red-200 text-red-800 border border-red-300';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutLivraisonLabel = (statut) => {
    switch (statut) {
        case 'en_preparation':
            return '⏳ En préparation';
        case 'en_cours':
            return '🚚 En cours';
        case 'terminee':
            return '✅ Terminée';
        case 'annulee':
            return '❌ Annulée';
        default:
            return statut;
    }
};

const voirDetailsLivraison = async (livraison) => {
    try {
        // Charger les détails complets de la livraison
        const response = await axiosInstance.get(`/livraisons/${livraison.id}`);
        console.log('Détails livraison:', response.data);
        alert(
            `🚚 Livraison: ${livraison.code_livraison}\n📋 Bordereau: ${livraison.bordereau_reference}\n👤 Client: ${livraison.client}\n📊 Statut: ${getStatutLivraisonLabel(livraison.statut)}`,
        );
    } catch (error) {
        console.error('Erreur lors du chargement des détails de la livraison:', error);
        alert('Erreur lors du chargement des détails');
    }
};

const voirDetails = async (bordereau) => {
    try {
        // Charger les détails complets du bordereau
        const response = await axiosInstance.get(`/bordereaux-livraison/${bordereau.id}`);
        console.log('📋 Données du bordereau chargées:', response.data);
        console.log('📦 Articles du bordereau:', response.data.articles);
        // S'assurer que chaque article a bien les données nécessaires
        if (response.data.articles && Array.isArray(response.data.articles)) {
            response.data.articles.forEach((article, index) => {
                console.log(`Article ${index + 1}:`, {
                    type_unite: article.type_unite,
                    conditionnement: article.article?.conditionnement || article.conditionnement,
                    article: article.article
                });
            });
        }
        bordereauSelectionne.value = response.data;
        modalDetailsBordereau.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        alert('Erreur lors du chargement des détails du bordereau');
    }
};

const fermerModalDetails = () => {
    modalDetailsBordereau.value = false;
    bordereauSelectionne.value = null;
};

const imprimerBordereau = async (bordereau) => {
    if (!bordereau || !bordereau.id) {
        console.error('Bordereau invalide');
        return;
    }

    // Charger le commentaire d'impression existant
    try {
        const response = await axiosInstance.get(`/api/bordereaux/${bordereau.id}/commentaire-impression`);
        commentaireBordereauImpression.value = response.data.commentaire_impression || '';
    } catch (error) {
        console.error('Erreur lors du chargement du commentaire:', error);
        commentaireBordereauImpression.value = '';
    }

    // Stocker le bordereau et ouvrir le modal
    bordereauAImprimer.value = bordereau;
    showCommentaireBordereauModal.value = true;
};

const validerBordereau = async (bordereau) => {
    try {
        if (!confirm(`Êtes-vous sûr de vouloir valider le bordereau ${bordereau.numero_bordereau} ?`)) {
            return;
        }

        await axiosInstance.put(`/bordereaux-livraison/${bordereau.id}/valider`);
        await chargerDonnees();
        alert('✅ Bordereau validé avec succès!');

        if (modalDetailsBordereau.value) {
            fermerModalDetails();
        }
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        alert('❌ Erreur lors de la validation du bordereau: ' + (error.response?.data?.message || error.message));
    }
};

const annulerBordereau = async (bordereau) => {
    try {
        const motif = prompt(`Motif d'annulation du bordereau ${bordereau.numero_bordereau} :`);

        if (motif === null) {
            // L'utilisateur a cliqué sur Annuler
            return;
        }

        if (!motif.trim()) {
            alert("⚠️ Veuillez indiquer un motif d'annulation");
            return;
        }

        await axiosInstance.put(`/bordereaux-livraison/${bordereau.id}/annuler`, {
            motif: motif,
        });

        await chargerDonnees();
        alert('✅ Bordereau annulé avec succès!');

        if (modalDetailsBordereau.value) {
            fermerModalDetails();
        }
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);
        alert("❌ Erreur lors de l'annulation du bordereau: " + (error.response?.data?.message || error.message));
    }
};

const creerLivraisonDepuisBordereau = async (bordereau) => {
    // Vérifier que le bordereau a un ID valide
    if (!bordereau || !bordereau.id) {
        console.error('❌ Bordereau invalide:', bordereau);
        alert('❌ Bordereau invalide. Impossible de créer la livraison.');
        return;
    }

    console.log('📋 Création de livraison depuis bordereau:', { id: bordereau.id, numero: bordereau.numero_bordereau });

    // Pré-remplir le formulaire de livraison
    formLivraison.bordereau_id = bordereau.id;
    formLivraison.date_livraison = new Date().toISOString().split('T')[0];
    formLivraison.type_livraison = 'complete';
    formLivraison.transporteur_id = bordereau.transporteur_id || '';
    formLivraison.date_prevue = bordereau.date_livraison_prevue || new Date().toISOString().split('T')[0];
    formLivraison.heure_prevue = bordereau.heure_livraison || '';
    formLivraison.observations = bordereau.observations || '';
    // Charger l'adresse et le contact de livraison depuis le bordereau
    formLivraison.adresse_livraison = bordereau.adresse_livraison || '';
    formLivraison.contact_livraison = bordereau.contact_livraison || '';

    // Charger les articles du bordereau
    try {
        await chargerDetailsBordereau();
        // Après le chargement des détails, mettre à jour l'adresse et le contact si disponibles
        if (bordereauSelectionne.value) {
            if (bordereauSelectionne.value.adresse_livraison && !formLivraison.adresse_livraison) {
                formLivraison.adresse_livraison = bordereauSelectionne.value.adresse_livraison;
            }
            if (bordereauSelectionne.value.contact_livraison && !formLivraison.contact_livraison) {
                formLivraison.contact_livraison = bordereauSelectionne.value.contact_livraison;
            }
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des détails du bordereau:', error);
        // L'alerte sera déjà affichée par chargerDetailsBordereau
        return;
    }

    // Fermer le modal et passer à l'onglet livraisons
    fermerModalDetails();
    ongletActif.value = 'livraisons';
};

const imprimerLivraison = async (livraison) => {
    if (!livraison || !livraison.id) {
        console.error('Livraison invalide');
        return;
    }

    // Charger le commentaire d'impression existant
    try {
        const response = await axiosInstance.get(`/api/livraisons/${livraison.id}/commentaire-impression`);
        commentaireLivraisonImpression.value = response.data.commentaire_impression || '';
    } catch (error) {
        console.error('Erreur lors du chargement du commentaire:', error);
        commentaireLivraisonImpression.value = '';
    }

    // Stocker la livraison et ouvrir le modal
    livraisonAImprimer.value = livraison;
    showCommentaireLivraisonModal.value = true;
};

// Fonctions pour le modal de commentaire d'impression - LIVRAISONS
const appliquerFormatageLivraison = (type) => {
    const textarea = document.getElementById('commentaireLivraisonTextarea');
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = commentaireLivraisonImpression.value.substring(start, end);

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

    commentaireLivraisonImpression.value =
        commentaireLivraisonImpression.value.substring(0, start) + formattedText + commentaireLivraisonImpression.value.substring(end);
};

const insererSautDeLigneLivraison = () => {
    const textarea = document.getElementById('commentaireLivraisonTextarea');
    if (!textarea) return;

    const start = textarea.selectionStart;
    commentaireLivraisonImpression.value =
        commentaireLivraisonImpression.value.substring(0, start) + '<br>' + commentaireLivraisonImpression.value.substring(start);
};

const confirmerEtImprimerLivraison = async () => {
    if (!livraisonAImprimer.value) return;

    try {
        await axiosInstance.put(`/api/livraisons/${livraisonAImprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireLivraisonImpression.value,
        });

        showCommentaireLivraisonModal.value = false;
        window.open(getDownloadUrl(`/livraisons/${livraisonAImprimer.value.id}/pdf`), '_blank');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error);
        alert('Erreur lors de la sauvegarde du commentaire');
    }
};

const imprimerLivraisonSansCommentaire = () => {
    if (!livraisonAImprimer.value) return;

    showCommentaireLivraisonModal.value = false;
    window.open(getDownloadUrl(`/livraisons/${livraisonAImprimer.value.id}/pdf`), '_blank');
};

const fermerModalCommentaireLivraison = () => {
    showCommentaireLivraisonModal.value = false;
    commentaireLivraisonImpression.value = '';
    livraisonAImprimer.value = null;
};

const commencerLivraison = async (livraison) => {
    try {
        // Confirmation avant de démarrer car le stock sera déduit
        const confirmation = confirm(
            `⚠️ ATTENTION ⚠️\n\n` +
                `Vous êtes sur le point de démarrer la livraison ${livraison.code_livraison}.\n\n` +
                `Cette action va :\n` +
                `✓ Déduire le stock de l'agence\n` +
                `✓ Créer des mouvements de sortie de stock\n` +
                `✓ Changer le statut en "En cours"\n\n` +
                `Voulez-vous continuer ?`,
        );

        if (!confirmation) {
            return;
        }

        const response = await axiosInstance.put(`/livraisons/${livraison.id}/commencer`);
        await chargerDonnees();

        alert(
            `✅ Livraison démarrée avec succès !\n\n` +
                `📦 Le stock a été déduit de l'agence\n` +
                `📊 Les mouvements de sortie ont été créés\n` +
                `🚚 Statut : En cours`,
        );
    } catch (error) {
        console.error('Erreur lors du démarrage:', error);
        const errorMsg = error.response?.data?.error || 'Erreur lors du démarrage de la livraison';
        alert(`❌ Erreur !\n\n${errorMsg}`);
    }
};

const terminerLivraison = async (livraison) => {
    try {
        const confirmation = confirm(
            `Confirmer la finalisation de la livraison ${livraison.code_livraison} ?\n\n` +
                `Cette action va marquer tous les articles comme "Livrés".`,
        );

        if (!confirmation) {
            return;
        }

        const response = await axiosInstance.put(`/livraisons/${livraison.id}/terminer`);
        await chargerDonnees();

        alert(`✅ Livraison terminée avec succès !\n\n` + `📦 Tous les articles sont maintenant marqués comme livrés\n` + `✔️ Statut : Terminée`);
    } catch (error) {
        console.error('Erreur lors de la finalisation:', error);
        const errorMsg = error.response?.data?.error || 'Erreur lors de la finalisation de la livraison';
        alert(`❌ Erreur !\n\n${errorMsg}`);
    }
};

const annulerLivraison = async (livraison) => {
    try {
        // Demander le motif d'annulation
        const motif = prompt(`⚠️ ANNULATION DE LA LIVRAISON ${livraison.code_livraison}\n\n` + `Veuillez indiquer le motif de l'annulation :`);

        if (!motif || motif.trim() === '') {
            alert('Annulation abandonnée : un motif est obligatoire');
            return;
        }

        // Confirmation finale
        const confirmation = confirm(
            `Confirmer l'annulation de la livraison ${livraison.code_livraison} ?\n\n` +
                `Motif : ${motif}\n\n` +
                (livraison.statut === 'en_cours'
                    ? `⚠️ Le stock sera restauré car la livraison est en cours.\n`
                    : `Le bordereau sera remis au statut "validé".\n`) +
                `\nCette action est irréversible.`,
        );

        if (!confirmation) {
            return;
        }

        const response = await axiosInstance.put(`/livraisons/${livraison.id}/annuler`, { motif });
        await chargerDonnees();

        alert(
            `✅ Livraison annulée avec succès !\n\n` +
                `📋 Bordereau remis au statut "validé"\n` +
                (response.data.message.includes('stock') ? `📦 Stock restauré\n` : '') +
                `❌ Statut : Annulée`,
        );
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);
        const errorMsg = error.response?.data?.error || error.response?.data?.message?.motif?.[0] || "Erreur lors de l'annulation de la livraison";
        alert(`❌ Erreur !\n\n${errorMsg}`);
    }
};

// Timer pour la recherche dynamique
let searchTimerBordereaux = null;
let searchTimerLivraisons = null;

const rechercheDynamiqueBordereaux = () => {
    if (searchTimerBordereaux) {
        clearTimeout(searchTimerBordereaux);
    }
    searchTimerBordereaux = setTimeout(() => {
        chargerBordereaux();
    }, 300);
};

const rechercheDynamiqueLivraisons = () => {
    if (searchTimerLivraisons) {
        clearTimeout(searchTimerLivraisons);
    }
    searchTimerLivraisons = setTimeout(() => {
        chargerLivraisons();
    }, 300);
};

// Fonction de compatibilité (ancienne)
const rechercheDynamique = () => {
    rechercheDynamiqueBordereaux();
};

// Fonction utilitaire pour extraire les données (gère pagination et tableau direct)
const extraireDonnees = (response) => {
    // Si la réponse est null ou undefined
    if (!response) return [];

    // Si c'est un tableau directement
    if (Array.isArray(response)) {
        return response.filter((item) => item !== null && item !== undefined);
    }

    // Si c'est un objet de pagination (avec data)
    if (response.data && Array.isArray(response.data)) {
        return response.data.filter((item) => item !== null && item !== undefined);
    }

    // Si c'est un tableau
    if (Array.isArray(response)) {
        return response.filter((item) => item !== null && item !== undefined);
    }

    // Sinon retourner un tableau vide
    return [];
};

// Chargement des données
// Charger les bordereaux avec filtres
const chargerBordereaux = async () => {
    try {
        const bordereauxRes = await axiosInstance.get('/bordereaux-livraison', { params: filtresBordereaux });
        bordereaux.value = extraireDonnees(bordereauxRes.data);

        const statsRes = await axiosInstance.get('/bordereaux-livraison/statistiques', { params: filtresBordereaux });
        Object.assign(stats, statsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des bordereaux:', error);
    }
};

// Charger les livraisons avec filtres
const chargerLivraisons = async () => {
    try {
        const livraisonsRes = await axiosInstance.get('/livraisons', { params: filtresLivraisons });
        livraisons.value = extraireDonnees(livraisonsRes.data);

        const statsLivraisonsRes = await axiosInstance.get('/livraisons/statistiques', { params: filtresLivraisons });
        Object.assign(stats, statsLivraisonsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des livraisons:', error);
    }
};

const chargerDonnees = async () => {
    try {
        // Charger les clients
        const clientsRes = await axiosInstance.get('/clients');
        clients.value = extraireDonnees(clientsRes.data);

        // Charger les agences
        const agencesRes = await axiosInstance.get('/agences');
        agences.value = extraireDonnees(agencesRes.data);

        // Charger les transporteurs (paginé)
        const transporteursRes = await axiosInstance.get('/transporteurs');
        transporteurs.value = extraireDonnees(transporteursRes.data);

        // Charger les bordereaux validés
        const bordereauxValidesRes = await axiosInstance.get('/bordereaux-livraison/bordereaux-valides');
        bordereauxValides.value = extraireDonnees(bordereauxValidesRes.data);

        // Charger les bordereaux et livraisons
        await Promise.all([chargerBordereaux(), chargerLivraisons()]);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

// Fonctions pour le modal de commentaire d'impression - BORDEREAUX
const appliquerFormatageBordereau = (type) => {
    const textarea = document.getElementById('commentaireBordereauTextarea');
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = commentaireBordereauImpression.value.substring(start, end);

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

    commentaireBordereauImpression.value =
        commentaireBordereauImpression.value.substring(0, start) + formattedText + commentaireBordereauImpression.value.substring(end);
};

const insererSautDeLigneBordereau = () => {
    const textarea = document.getElementById('commentaireBordereauTextarea');
    if (!textarea) return;

    const start = textarea.selectionStart;
    commentaireBordereauImpression.value =
        commentaireBordereauImpression.value.substring(0, start) + '<br>' + commentaireBordereauImpression.value.substring(start);
};

const confirmerEtImprimerBordereau = async () => {
    if (!bordereauAImprimer.value) return;

    try {
        await axiosInstance.put(`/api/bordereaux/${bordereauAImprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireBordereauImpression.value,
        });

        showCommentaireBordereauModal.value = false;
        imprimerBordereauOriginal(bordereauAImprimer.value);
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error);
        alert('Erreur lors de la sauvegarde du commentaire');
    }
};

const imprimerBordereauSansCommentaire = () => {
    if (!bordereauAImprimer.value) return;
    showCommentaireBordereauModal.value = false;
    imprimerBordereauOriginal(bordereauAImprimer.value);
};

const fermerModalCommentaireBordereau = () => {
    showCommentaireBordereauModal.value = false;
    commentaireBordereauImpression.value = '';
    bordereauAImprimer.value = null;
};

const imprimerBordereauOriginal = async (bordereau) => {
    try {
        console.log('📄 Génération du PDF pour le bordereau:', bordereau.numero_bordereau);

        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #2563eb;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            z-index: 9999;
            font-size: 14px;
        `;
        notification.innerHTML = '🖨️ Génération du PDF en cours...';
        document.body.appendChild(notification);

        const response = await axiosInstance.get(`/bordereaux-livraison/${bordereau.id}/pdf`, {
            responseType: 'blob',
        });

        const blob = new Blob([response.data], { type: 'application/pdf' });
        const url = window.URL.createObjectURL(blob);

        // Créer un lien temporaire pour forcer le téléchargement
        const link = document.createElement('a');
        link.href = url; // Utiliser directement l'URL du blob, pas getDownloadUrl()
        link.download = `BL_${bordereau.numero_bordereau}_${new Date().toISOString().split('T')[0]}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        // Nettoyer l'URL après un délai
        setTimeout(() => {
            window.URL.revokeObjectURL(url);
        }, 1000);

        setTimeout(() => {
            document.body.removeChild(notification);
        }, 2000);
    } catch (error) {
        console.error('Erreur lors de la génération du PDF:', error);
        alert('❌ Erreur lors de la génération du PDF');
    }
};

// Fonctions pour l'impression de la liste des bordereaux
const ouvrirModalNoteListeBordereaux = () => {
    noteListeBordereaux.value = '';
    showNoteListeBordereaux.value = true;
};

const fermerModalNoteListeBordereaux = () => {
    showNoteListeBordereaux.value = false;
    noteListeBordereaux.value = '';
};

const imprimerListeBordereauAvecNote = () => {
    showNoteListeBordereaux.value = false;
    genererPDFListeBordereaux(noteListeBordereaux.value);
};

const imprimerListeBordereauSansNote = () => {
    showNoteListeBordereaux.value = false;
    genererPDFListeBordereaux();
};

const genererPDFListeBordereaux = (note = null) => {
    const params = new URLSearchParams();

    Object.keys(filtresBordereaux).forEach((key) => {
        if (filtresBordereaux[key]) {
            params.append(key, String(filtresBordereaux[key]));
        }
    });

    if (note) {
        params.append('note', note);
    }

    const url = getDownloadUrl(`/bordereaux-livraison/liste/pdf?${params.toString()}`);
    window.open(url, '_blank');
};

// Fonctions pour l'impression de la liste des livraisons
const ouvrirModalNoteListeLivraisons = () => {
    noteListeLivraisons.value = '';
    showNoteListeLivraisons.value = true;
};

const fermerModalNoteListeLivraisons = () => {
    showNoteListeLivraisons.value = false;
    noteListeLivraisons.value = '';
};

const imprimerListeLivraisonAvecNote = () => {
    showNoteListeLivraisons.value = false;
    genererPDFListeLivraisons(noteListeLivraisons.value);
};

const imprimerListeLivraisonSansNote = () => {
    showNoteListeLivraisons.value = false;
    genererPDFListeLivraisons();
};

const genererPDFListeLivraisons = (note = null) => {
    const params = new URLSearchParams();

    Object.keys(filtresLivraisons).forEach((key) => {
        if (filtresLivraisons[key]) {
            params.append(key, String(filtresLivraisons[key]));
        }
    });

    if (note) {
        params.append('note', note);
    }

    const url = getDownloadUrl(`/livraisons/liste/pdf?${params.toString()}`);
    window.open(url, '_blank');
};

onMounted(async () => {
    await chargerDonnees();
});

// Watchers pour les filtres automatiques des BORDEREAUX
watch(
    filtresBordereaux,
    () => {
        console.log('🔍 Filtres bordereaux changés:', filtresBordereaux);
        rechercheDynamiqueBordereaux();
    },
    { deep: true },
);

// Watchers pour les filtres automatiques des LIVRAISONS
watch(
    filtresLivraisons,
    () => {
        console.log('🔍 Filtres livraisons changés:', filtresLivraisons);
        rechercheDynamiqueLivraisons();
    },
    { deep: true },
);
</script>
