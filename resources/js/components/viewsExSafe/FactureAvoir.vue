<template>
    <div
        class="mx-auto min-h-screen max-w-7xl bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 p-6"
        :class="{ 'pb-28': modeEdition }"
    >
        <!-- Header avec animation -->
        <div class="mb-8 text-center">
            <div class="inline-flex items-center space-x-3 rounded-2xl border border-white/20 bg-white/80 px-6 py-4 shadow-lg backdrop-blur-sm">
                <div class="text-4xl">📄</div>
                <div>
                    <h1 class="bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-3xl font-bold text-transparent">Gestion des Avoirs</h1>
                    <p class="mt-1 text-gray-600">Créez et gérez les avoirs pour vos clients</p>
                </div>
            </div>
        </div>

        <!-- Statistiques avec animations -->
        <div class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-4">
            <div
                class="group transform rounded-2xl border border-white/20 bg-white/80 p-6 shadow-lg backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-blue-600">{{ stats.total_avoirs }}</div>
                        <div class="text-sm font-medium text-blue-700">Total avoirs</div>
                    </div>
                    <div class="text-2xl text-blue-400 transition-transform group-hover:scale-110">📊</div>
                </div>
            </div>

            <div
                class="group transform rounded-2xl border border-white/20 bg-white/80 p-6 shadow-lg backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-green-600">{{ stats.avoirs_valides }}</div>
                        <div class="text-sm font-medium text-green-700">Avoirs validés</div>
                    </div>
                    <div class="text-2xl text-green-400 transition-transform group-hover:scale-110">✅</div>
                </div>
            </div>

            <div
                class="group transform rounded-2xl border border-white/20 bg-white/80 p-6 shadow-lg backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-yellow-600">{{ stats.avoirs_en_attente }}</div>
                        <div class="text-sm font-medium text-yellow-700">En attente</div>
                    </div>
                    <div class="text-2xl text-yellow-400 transition-transform group-hover:scale-110">⏳</div>
                </div>
            </div>

            <div
                class="group transform rounded-2xl border border-white/20 bg-white/80 p-6 shadow-lg backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-purple-600">{{ stats.montant_total }}</div>
                        <div class="text-sm font-medium text-purple-700">Montant total</div>
                    </div>
                    <div class="text-2xl text-purple-400 transition-transform group-hover:scale-110">💰</div>
                </div>
            </div>
        </div>

        <!-- Interface principale avec design moderne -->
        <div class="mb-8 rounded-3xl border border-white/20 bg-white/90 p-8 shadow-xl backdrop-blur-sm">
            <div class="mb-8 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="text-2xl">✨</div>
                    <h3 class="text-xl font-bold text-gray-800">{{ modeEdition ? "Modification complète de l'Avoir" : "Création d'un Avoir" }}</h3>
                </div>
                <button
                    @click="ouvrirModalAvoir()"
                    class="group flex transform items-center space-x-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:from-blue-700 hover:to-indigo-700 hover:shadow-xl"
                >
                    <span class="text-lg">➕</span>
                    <span class="font-medium">Nouvel avoir</span>
                </button>
            </div>

            <!-- Formulaire de création d'avoir avec étapes -->
            <form @submit.prevent="previsualiserAvoir" class="space-y-8">
                <!-- Étape 1: Informations de base -->
                <div class="rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">1</div>
                        <h4 class="text-lg font-semibold text-gray-800">Informations de base</h4>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="space-y-2">
                            <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                                <span>📅</span>
                                <span>Date avoir</span>
                            </label>
                            <input
                                type="date"
                                v-model="formAvoir.date_avoir"
                                class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                required
                            />
                        </div>

                        <div class="space-y-2">
                            <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                                <span>👤</span>
                                <span>Client</span>
                            </label>
                            <div v-if="formAvoir.client_id" class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                                <div class="text-sm font-medium text-blue-800">Client sélectionné</div>
                                <div class="text-lg font-bold text-blue-900">{{ getClientName(formAvoir.client_id) }}</div>
                            </div>
                            <div v-else class="text-sm text-gray-500 italic">
                                Le client sera automatiquement sélectionné après avoir choisi une facture
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                                <span>📄</span>
                                <span>Facture de référence</span>
                            </label>
                            <div class="relative">
                                <input
                                    type="text"
                                    v-model="rechercheFacture"
                                    @input="rechercherFactures"
                                    @focus="afficherSuggestionsEtRechercher"
                                    @blur="fermerSuggestions"
                                    placeholder="Rechercher une facture..."
                                    class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    required
                                />

                                <!-- Suggestions de factures -->
                                <div
                                    v-if="afficherSuggestions && suggestionsFactures.length > 0"
                                    class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-gray-300 bg-white shadow-lg"
                                >
                                    <div
                                        v-for="facture in suggestionsFactures"
                                        :key="`${facture.type || 'convertie'}-${facture.id}`"
                                        @click="selectionnerFacture(facture)"
                                        class="cursor-pointer border-b border-gray-100 px-4 py-3 last:border-b-0 hover:bg-blue-50"
                                    >
                                        <div class="font-medium text-gray-900">{{ facture.code_facture }}</div>
                                        <div class="text-sm text-gray-600">
                                            {{ facture.total_ttc }} FCFA - {{ new Date(facture.date_facture).toLocaleDateString() }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Étape 2: Motif de l'avoir -->
                <div class="rounded-2xl border border-green-100 bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-600 text-sm font-bold text-white">2</div>
                        <h4 class="text-lg font-semibold text-gray-800">Motif de l'avoir</h4>
                    </div>

                    <div class="space-y-2">
                        <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                            <span>📝</span>
                            <span>Motif de l'avoir</span>
                        </label>
                        <select
                            v-model="formAvoir.motif"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-green-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                            required
                        >
                            <option value="">Sélectionner un motif</option>
                            <option value="retour_article">🔄 Retour d'article</option>
                            <option value="erreur_facturation">⚠️ Erreur de facturation</option>
                            <option value="remise_commerciale">💸 Remise commerciale</option>
                            <option value="autre">📋 Autre</option>
                        </select>
                    </div>
                </div>

                <!-- Bloc pour retour d'articles -->
                <div
                    v-if="formAvoir.motif === 'retour_article' && detailsFacture && detailsFacture.articles"
                    class="rounded-2xl border border-green-100 bg-gradient-to-r from-green-50 to-emerald-50 p-6"
                >
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-600 text-sm font-bold text-white">3</div>
                        <h4 class="text-lg font-semibold text-gray-800">Articles à retourner</h4>
                    </div>

                    <!-- Boutons de sélection rapide -->
                    <div class="mb-4 flex space-x-3">
                        <button
                            type="button"
                            @click="selectionnerTousArticles"
                            class="flex items-center space-x-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white transition-all duration-200 hover:bg-green-700"
                        >
                            <span>✅</span>
                            <span>Sélectionner tous</span>
                        </button>
                        <button
                            type="button"
                            @click="deselectionnerTousArticles"
                            class="flex items-center space-x-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition-all duration-200 hover:bg-red-700"
                        >
                            <span>❌</span>
                            <span>Désélectionner tous</span>
                        </button>
                    </div>

                    <div class="overflow-hidden rounded-xl bg-white/60">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gradient-to-r from-green-100 to-emerald-100">
                                    <tr>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📦 Article</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📊 Quantité</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💰 Prix unitaire</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💵 Montant HT</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">
                                            🔄 Quantité à retourner
                                        </th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📦 Type retour</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr
                                        v-for="article in detailsFacture.articles"
                                        :key="article.id"
                                        :class="[
                                            'transition-colors duration-200 hover:bg-green-50',
                                            article.selectionne ? 'border-l-4 border-green-500 bg-green-50' : '',
                                        ]"
                                    >
                                        <td class="px-6 py-4">
                                            <div class="flex items-center space-x-3">
                                                <div class="flex items-center">
                                                    <input
                                                        type="checkbox"
                                                        :checked="article.selectionne"
                                                        :disabled="getQuantiteMax(article) <= 0"
                                                        @change="toggleArticleSelection(article)"
                                                        :class="[
                                                            'h-4 w-4 rounded text-green-600 focus:ring-green-500',
                                                            getQuantiteMax(article) <= 0
                                                                ? 'cursor-not-allowed border-gray-300 bg-gray-100 opacity-60'
                                                                : 'border-gray-300',
                                                        ]"
                                                    />
                                                </div>
                                                <div class="flex-1">
                                                    <div class="mb-1 text-base font-semibold text-gray-900">{{ article.designation }}</div>
                                                    <div class="font-mono text-sm text-gray-500">{{ article.code_article }}</div>
                                                    <div v-if="formAvoir.motif === 'retour_article'" class="mt-1 text-xs text-blue-600">
                                                        {{
                                                            article.selectionne
                                                                ? '✅ Sélectionné'
                                                                : getQuantiteMax(article) <= 0
                                                                  ? '⛔ Plus de quantité avoirisable'
                                                                  : '⬜ Cliquez pour sélectionner'
                                                        }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <div
                                                v-if="
                                                    (article.prix_pour === 'pack' || article.type_saisie_retour === 'pack') && article.multiplicateur
                                                "
                                            >
                                                {{ article.quantite }} pack(s) = {{ (article.quantite * article.multiplicateur).toFixed(2) }} pièce(s)
                                            </div>
                                            <div v-else>{{ article.quantite }} pièce(s)</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            {{ getPrixUnitaireAffiche(article) }} FCFA{{ article.type_saisie_retour === 'pack' ? '/pack' : '/pièce' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm font-bold text-gray-900">
                                            <span v-if="article.quantite_avoir && article.selectionne">
                                                {{ formaterMontant(calculerMontantHTLigne(article)) }} FCFA
                                            </span>
                                            <span v-else>{{ formaterMontant(article.montant_ht) }} FCFA</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <input
                                                type="number"
                                                v-model="article.quantite_avoir"
                                                :max="getQuantiteMax(article)"
                                                min="0"
                                                step="0.01"
                                                :disabled="getQuantiteMax(article) <= 0"
                                                :class="[
                                                    'w-24 rounded-lg border px-3 py-2 text-sm transition-all duration-200 focus:ring-2 focus:outline-none',
                                                    getQuantiteMax(article) <= 0 ? 'cursor-not-allowed bg-gray-100 opacity-60' : '',
                                                    article.selectionne
                                                        ? 'border-green-500 focus:border-green-500 focus:ring-green-500'
                                                        : 'border-gray-300 focus:border-orange-500 focus:ring-orange-500',
                                                ]"
                                                @input="calculerMontants"
                                            />
                                            <div class="mt-1 text-xs text-gray-500">
                                                Max: {{ getQuantiteMax(article).toFixed(2) }}
                                                {{ article.type_saisie_retour === 'piece' ? 'pièces' : 'packs' }}
                                            </div>
                                            <div
                                                v-if="
                                                    typeof article.quantite_restante_avoirisable === 'number' ||
                                                    (article.quantite_restante_avoirisable != null &&
                                                        !isNaN(parseFloat(article.quantite_restante_avoirisable)))
                                                "
                                                class="mt-1 text-xs text-amber-600"
                                            >
                                                Reste avoirisable : {{ formatQuantiteRestante(article) }}
                                            </div>
                                            <div
                                                v-if="
                                                    article.quantite_avoir && article.type_saisie_retour === 'pack' && article.multiplicateur_retour
                                                "
                                                class="mt-1 text-xs text-blue-600"
                                            >
                                                = {{ (article.quantite_avoir * article.multiplicateur_retour).toFixed(2) }} pièces
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="space-y-2">
                                                <select
                                                    v-model="article.type_saisie_retour"
                                                    @change="onTypeSaisieChange(article)"
                                                    :class="[
                                                        'w-full rounded-lg border px-2 py-1 text-xs transition-all duration-200 focus:ring-2 focus:outline-none',
                                                        article.selectionne
                                                            ? 'border-green-500 focus:border-green-500 focus:ring-green-500'
                                                            : 'border-gray-300 focus:border-orange-500 focus:ring-orange-500',
                                                    ]"
                                                >
                                                    <option value="piece">🔢 Pièce</option>
                                                    <option value="pack">📦 Pack</option>
                                                </select>
                                                <input
                                                    v-if="article.type_saisie_retour === 'pack'"
                                                    v-model.number="article.multiplicateur_retour"
                                                    type="number"
                                                    step="0.01"
                                                    min="0.01"
                                                    placeholder="24"
                                                    class="w-full rounded-lg border border-blue-300 px-2 py-1 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
                                                    @input="calculerMontants"
                                                />
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bloc pour erreur de facturation -->
                <div
                    v-if="formAvoir.motif === 'erreur_facturation' && detailsFacture && detailsFacture.articles"
                    class="rounded-2xl border border-yellow-100 bg-gradient-to-r from-yellow-50 to-orange-50 p-6"
                >
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-yellow-600 text-sm font-bold text-white">3</div>
                        <h4 class="text-lg font-semibold text-gray-800">Articles à corriger (erreur de facturation)</h4>
                    </div>

                    <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 p-3">
                        <div class="flex items-start space-x-2">
                            <span class="text-lg text-yellow-600">⚠️</span>
                            <div class="flex-1 text-sm text-yellow-800">
                                <p class="font-medium">Correction d'erreur de facturation</p>
                                <p>
                                    Corrigez les quantités, prix unitaires, taux TVA ou montants selon les erreurs constatées. Tous les champs sont
                                    modifiables.
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="initialiserTauxTVA"
                                class="rounded bg-yellow-600 px-3 py-1 text-xs font-medium text-white transition-colors duration-200 hover:bg-yellow-700"
                            >
                                Initialiser TVA
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl bg-white/60">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gradient-to-r from-yellow-100 to-orange-100">
                                    <tr>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📦 Article</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📊 Quantité</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💰 Prix unitaire</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📈 Taux TVA</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💵 Montant HT</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💰 Prix corrigé</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📈 TVA corrigée</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr
                                        v-for="article in detailsFacture.articles"
                                        :key="article.id"
                                        class="transition-colors duration-200 hover:bg-yellow-50"
                                    >
                                        <td class="px-6 py-4">
                                            <div class="flex items-center space-x-3">
                                                <div class="flex-1">
                                                    <div class="mb-1 text-base font-semibold text-gray-900">{{ article.designation }}</div>
                                                    <div class="font-mono text-sm text-gray-500">{{ article.code_article }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.quantite }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.prix_unitaire }} FCFA</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.taux_tva }}%</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.montant_ht }} FCFA</td>

                                        <td class="px-6 py-4">
                                            <input
                                                type="number"
                                                v-model="(article as any).prix_unitaire_corrige"
                                                min="0"
                                                step="0.01"
                                                class="w-20 rounded border border-yellow-500 px-2 py-1 text-xs transition-all duration-200 focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500 focus:outline-none"
                                                @input="calculerMontants"
                                            />
                                        </td>
                                        <td class="px-6 py-4">
                                            <input
                                                type="number"
                                                v-model="(article as any).taux_tva_corrige"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                class="w-20 rounded border border-yellow-500 px-2 py-1 text-xs transition-all duration-200 focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500 focus:outline-none"
                                                @input="calculerMontants"
                                            />
                                            <div class="mt-1 text-xs text-yellow-600">Taux: {{ (article as any).taux_tva_corrige || 0 }}%</div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bloc pour remise commerciale -->
                <div
                    v-if="formAvoir.motif === 'remise_commerciale' && detailsFacture && detailsFacture.articles"
                    class="rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 to-indigo-50 p-6"
                >
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">3</div>
                        <h4 class="text-lg font-semibold text-gray-800">Articles pour remise commerciale</h4>
                    </div>

                    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3">
                        <div class="flex items-start space-x-2">
                            <span class="text-lg text-blue-600">💸</span>
                            <div class="text-sm text-blue-800">
                                <p class="font-medium">Remise commerciale</p>
                                <p>
                                    Saisissez le pourcentage de remise pour chaque article. La quantité reste inchangée, seule la remise s'applique.
                                    <strong>Les quantités sont fixes et ne peuvent pas être modifiées.</strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Debug: Nombre d'articles: {{ detailsFacture?.articles?.length }} -->
                    <!-- Debug: Premier article: {{ JSON.stringify(detailsFacture?.articles?.[0]) }} -->
                    <!-- Debug: Articles existent: {{ !!detailsFacture?.articles }} -->
                    <!-- Debug: Motif actuel: {{ formAvoir.motif }} -->

                    <div class="overflow-hidden rounded-xl bg-white/60">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gradient-to-r from-blue-100 to-indigo-100">
                                    <tr>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📦 Article</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">
                                            📊 Quantité (fixe)
                                        </th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💰 Prix unitaire</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💵 Montant HT</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💸 % Remise</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr
                                        v-for="article in detailsFacture.articles"
                                        :key="article.id"
                                        class="transition-colors duration-200 hover:bg-blue-50"
                                    >
                                        <td class="px-6 py-4">
                                            <div class="flex items-center space-x-3">
                                                <div class="flex-1">
                                                    <div class="mb-1 text-base font-semibold text-gray-900">
                                                        {{ article.designation || `Article #${article.id}` }}
                                                    </div>
                                                    <div class="font-mono text-sm text-gray-500">
                                                        {{ article.code_article || 'Code non défini' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500">{{ article.quantite }} (fixe)</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.prix_unitaire }} FCFA</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.montant_ht }} FCFA</td>
                                        <td class="px-6 py-4">
                                            <input
                                                type="number"
                                                v-model="(article as any).pourcentage_remise"
                                                :max="100"
                                                min="0"
                                                step="0.01"
                                                class="w-32 rounded-lg border-2 border-blue-500 bg-blue-50 px-3 py-2 text-sm font-medium transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                                @input="calculerMontants"
                                                placeholder="0.00"
                                            />
                                            <div class="mt-1 text-xs text-blue-600">Saisissez le % de remise</div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bloc pour autres motifs -->
                <div
                    v-if="formAvoir.motif === 'autre' && detailsFacture && detailsFacture.articles"
                    class="rounded-2xl border border-purple-100 bg-gradient-to-r from-purple-50 to-pink-50 p-6"
                >
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-purple-600 text-sm font-bold text-white">3</div>
                        <h4 class="text-lg font-semibold text-gray-800">Motif spécial</h4>
                    </div>

                    <div class="mb-6 rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <div class="flex items-start space-x-3">
                            <span class="text-xl text-purple-600">🎯</span>
                            <div class="flex-1">
                                <p class="mb-2 font-medium text-purple-800">Motif spécial</p>
                                <p class="mb-4 text-sm text-purple-700">
                                    Saisissez directement le montant de l'avoir et précisez le motif spécifique (ristourne exceptionnelle,
                                    compensation, bonification, etc.).
                                </p>

                                <!-- Champ pour le motif spécifique -->
                                <div class="mb-4">
                                    <label class="mb-2 block text-sm font-medium text-purple-800">📝 Motif spécifique</label>
                                    <textarea
                                        v-model="(formAvoir as any).motif_specifique"
                                        placeholder="Ex: Ristourne exceptionnelle de 10%, Compensation pour retard de livraison, Bonification client fidèle..."
                                        class="w-full rounded-lg border border-purple-300 px-3 py-2 text-sm focus:border-purple-500 focus:ring-2 focus:ring-purple-500 focus:outline-none"
                                        rows="3"
                                    ></textarea>
                                </div>

                                <!-- Champ pour le montant de l'avoir -->
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-purple-800">💰 Montant de l'avoir (FCFA)</label>
                                    <input
                                        type="number"
                                        v-model="(formAvoir as any).montant_avoir_direct"
                                        min="0"
                                        step="0.01"
                                        placeholder="0.00"
                                        class="w-full rounded-lg border border-purple-300 px-3 py-2 text-lg font-medium focus:border-purple-500 focus:ring-2 focus:ring-purple-500 focus:outline-none"
                                        @input="calculerMontants"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Affichage des articles pour référence -->
                    <div class="overflow-hidden rounded-xl bg-white/60">
                        <div class="border-b border-gray-200 p-4">
                            <h5 class="mb-2 text-sm font-medium text-gray-700">📋 Articles de la facture (référence)</h5>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gradient-to-r from-purple-100 to-pink-100">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📦 Article</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📊 Quantité</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💰 Prix unitaire</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💵 Montant HT</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr
                                        v-for="article in detailsFacture.articles"
                                        :key="article.id"
                                        class="transition-colors duration-200 hover:bg-purple-50"
                                    >
                                        <td class="px-6 py-4">
                                            <div class="flex items-center space-x-3">
                                                <div class="flex-1">
                                                    <div class="mb-1 text-base font-semibold text-gray-900">{{ article.designation }}</div>
                                                    <div class="font-mono text-sm text-gray-500">{{ article.code_article }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.quantite }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.prix_unitaire }} FCFA</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ article.montant_ht }} FCFA</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Tableau des articles sélectionnés pour retour -->
                <div
                    v-if="formAvoir.motif === 'retour_article' && articlesSelectionnes.length > 0"
                    class="rounded-2xl border border-green-100 bg-gradient-to-r from-green-50 to-emerald-50 p-6"
                >
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-600 text-sm font-bold text-white">📋</div>
                        <h4 class="text-lg font-semibold text-gray-800">Articles sélectionnés pour retour</h4>
                        <span class="rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800">
                            {{ articlesSelectionnes.length }} article(s)
                        </span>
                    </div>

                    <div class="overflow-hidden rounded-xl bg-white/60">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gradient-to-r from-green-100 to-emerald-100">
                                    <tr>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📦 Article</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">
                                            📊 Quantité originale
                                        </th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">
                                            🔄 Quantité retournée
                                        </th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💰 Prix unitaire</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💵 Montant HT</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📦 Type retour</th>
                                        <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">⚠️ Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr
                                        v-for="article in articlesSelectionnes"
                                        :key="article.id"
                                        class="border-l-4 border-green-500 bg-green-50 transition-colors duration-200 hover:bg-green-50"
                                    >
                                        <td class="px-6 py-4">
                                            <div class="flex items-center space-x-3">
                                                <div class="h-2 w-2 rounded-full bg-green-500"></div>
                                                <div class="flex-1">
                                                    <div class="mb-1 text-base font-semibold text-gray-900">{{ article.designation }}</div>
                                                    <div class="font-mono text-sm text-gray-500">{{ article.code_article }}</div>
                                                    <div class="mt-1 text-xs text-green-600">✅ Article sélectionné pour retour</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <div
                                                v-if="
                                                    (article.prix_pour === 'pack' || article.type_saisie_retour === 'pack') && article.multiplicateur
                                                "
                                            >
                                                {{ article.quantite }} pack(s) = {{ (article.quantite * article.multiplicateur).toFixed(2) }} pièce(s)
                                            </div>
                                            <div v-else>{{ article.quantite }} pièce(s)</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <input
                                                type="number"
                                                v-model="article.quantite_avoir"
                                                :max="getQuantiteMax(article)"
                                                min="0"
                                                step="0.01"
                                                class="w-24 rounded-lg border border-green-500 px-3 py-2 text-sm transition-all duration-200 focus:border-green-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                                @input="calculerMontants"
                                            />
                                            <div class="mt-1 text-xs text-gray-500">
                                                Max: {{ getQuantiteMax(article).toFixed(2) }}
                                                {{ article.type_saisie_retour === 'piece' ? 'pièces' : 'packs' }}
                                            </div>
                                            <div
                                                v-if="
                                                    article.quantite_avoir && article.type_saisie_retour === 'pack' && article.multiplicateur_retour
                                                "
                                                class="mt-1 text-xs text-blue-600"
                                            >
                                                = {{ (article.quantite_avoir * article.multiplicateur_retour).toFixed(2) }} pièces
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            {{ getPrixUnitaireAffiche(article) }} FCFA{{ article.type_saisie_retour === 'pack' ? '/pack' : '/pièce' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm font-bold text-gray-900">
                                            {{ formaterMontant(calculerMontantHTLigne(article)) }} FCFA
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="space-y-2">
                                                <select
                                                    v-model="article.type_saisie_retour"
                                                    @change="onTypeSaisieChange(article)"
                                                    class="w-full rounded-lg border border-green-500 px-2 py-1 text-xs transition-all duration-200 focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                                >
                                                    <option value="piece">🔢 Pièce</option>
                                                    <option value="pack">📦 Pack</option>
                                                </select>
                                                <input
                                                    v-if="article.type_saisie_retour === 'pack'"
                                                    v-model.number="article.multiplicateur_retour"
                                                    type="number"
                                                    step="0.01"
                                                    min="0.01"
                                                    placeholder="24"
                                                    class="w-full rounded-lg border border-blue-300 px-2 py-1 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
                                                    @input="calculerMontants"
                                                />
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <button
                                                type="button"
                                                @click="deselectionnerArticle(article)"
                                                class="text-sm font-medium text-red-600 transition-colors duration-200 hover:text-red-800"
                                            >
                                                ❌ Désélectionner
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Étape 4: Montants de l'avoir -->
                <div class="rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50 to-blue-50 p-6">
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">4</div>
                        <h4 class="text-lg font-semibold text-gray-800">Montants de l'avoir</h4>
                    </div>

                    <!-- Affichage des taux de la facture de référence -->
                    <div v-if="detailsFacture" class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <div class="mb-3 flex items-center space-x-2">
                            <span class="text-lg text-blue-600">📋</span>
                            <h5 class="text-sm font-medium text-blue-800">Informations de la facture de référence</h5>
                        </div>
                        <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="rounded-lg bg-white p-3 shadow-sm">
                                <div class="text-xs font-medium text-blue-600">Code Facture</div>
                                <div class="font-mono text-sm font-bold text-blue-800">{{ detailsFacture.code_facture }}</div>
                            </div>
                            <div class="rounded-lg bg-white p-3 shadow-sm">
                                <div class="text-xs font-medium text-blue-600">Montant Total HT</div>
                                <div class="text-lg font-bold text-blue-800">
                                    {{
                                        formaterMontant(
                                            parseNumber((detailsFacture as any).montant_ht_valeur) ||
                                                parseNumber((detailsFacture as any).montant_ht) ||
                                                parseNumber((detailsFacture as any).total_ht) ||
                                                0,
                                        )
                                    }}
                                    FCFA
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div class="rounded-lg bg-white p-3 text-center shadow-sm">
                                <div class="text-xs font-medium text-blue-600">Taux TVA</div>
                                <div class="text-lg font-bold text-blue-800">{{ getTauxTVA() }}%</div>
                            </div>
                            <div class="rounded-lg bg-white p-3 text-center shadow-sm">
                                <div class="text-xs font-medium text-blue-600">Taux Précompte</div>
                                <div class="text-lg font-bold text-blue-800">{{ getTauxPrecompte() }}%</div>
                            </div>
                            <div class="rounded-lg bg-white p-3 text-center shadow-sm">
                                <div class="text-xs font-medium text-blue-600">Montant Total TTC</div>
                                <div class="text-lg font-bold text-blue-800">
                                    {{
                                        formaterMontant(
                                            parseNumber((detailsFacture as any).montant_ttc_valeur) ||
                                                parseNumber((detailsFacture as any).montant_ttc) ||
                                                parseNumber((detailsFacture as any).total_ttc) ||
                                                0,
                                        )
                                    }}
                                    FCFA
                                </div>
                            </div>
                        </div>
                        <div
                            v-if="
                                (detailsFacture as any).montant_ttc_deja_avoirise != null ||
                                (detailsFacture as any).montant_ttc_restant_avoirisable != null
                            "
                            class="mt-3 grid grid-cols-1 gap-3 border-t border-blue-200 pt-3 md:grid-cols-2"
                        >
                            <div class="rounded-lg bg-amber-50 p-3">
                                <div class="text-xs font-medium text-amber-700">Déjà avoirisé</div>
                                <div class="text-lg font-bold text-amber-800">
                                    {{ formaterMontant((detailsFacture as any).montant_ttc_deja_avoirise ?? 0) }} FCFA
                                </div>
                            </div>
                            <div class="rounded-lg bg-green-50 p-3">
                                <div class="text-xs font-medium text-green-700">Reste avoirisable</div>
                                <div class="text-lg font-bold text-green-800">
                                    {{ formaterMontant((detailsFacture as any).montant_ttc_restant_avoirisable ?? 0) }} FCFA
                                </div>
                            </div>
                        </div>
                        <div
                            v-if="(detailsFacture as any).facture_entièrement_avoirisee"
                            class="mt-3 rounded-lg border border-amber-300 bg-amber-50 p-4"
                        >
                            <p class="text-sm font-medium text-amber-800">
                                Cette facture a déjà été entièrement avoirisée. Il n'est pas possible de créer un nouvel avoir.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                        <div class="rounded-xl bg-white/60 p-4">
                            <label class="mb-2 block flex items-center space-x-2 text-sm font-medium text-gray-700">
                                <span>💰</span>
                                <span>Montant HT</span>
                            </label>
                            <input
                                type="text"
                                :value="formaterMontant(formAvoir.montant_ht)"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 font-bold text-gray-700 shadow-sm"
                                readonly
                            />
                        </div>
                        <div class="rounded-xl bg-white/60 p-4">
                            <label class="mb-2 block flex items-center space-x-2 text-sm font-medium text-gray-700">
                                <span>📊</span>
                                <span>Montant TVA</span>
                            </label>
                            <input
                                type="text"
                                :value="formaterMontant(formAvoir.montant_tva)"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 font-bold text-gray-700 shadow-sm"
                                readonly
                            />
                            <div class="mt-1 text-xs text-gray-500">Taux: {{ getTauxTVA() }}%</div>
                        </div>
                        <div class="rounded-xl bg-white/60 p-4">
                            <label class="mb-2 block flex items-center space-x-2 text-sm font-medium text-gray-700">
                                <span>📈</span>
                                <span>Montant Précompte</span>
                            </label>
                            <input
                                type="text"
                                :value="formaterMontant(formAvoir.montant_precompte)"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 font-bold text-gray-700 shadow-sm"
                                readonly
                            />
                            <div class="mt-1 text-xs text-gray-500">Taux: {{ getTauxPrecompte() }}%</div>
                        </div>
                        <div class="rounded-xl bg-white/60 p-4">
                            <label class="mb-2 block flex items-center space-x-2 text-sm font-medium text-gray-700">
                                <span>💵</span>
                                <span>Montant TTC</span>
                            </label>
                            <input
                                type="text"
                                :value="formaterMontant(formAvoir.montant_ttc)"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50 px-4 py-3 font-bold text-gray-700 shadow-sm"
                                readonly
                            />
                        </div>
                    </div>
                </div>

                <!-- Étape 5: Observations -->
                <div class="rounded-2xl border border-teal-100 bg-gradient-to-r from-teal-50 to-cyan-50 p-6">
                    <div class="mb-4 flex items-center space-x-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-teal-600 text-sm font-bold text-white">5</div>
                        <h4 class="text-lg font-semibold text-gray-800">Observations</h4>
                    </div>

                    <div class="space-y-2">
                        <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                            <span>📝</span>
                            <span>Observations sur l'avoir <span class="text-red-500">*</span></span>
                        </label>
                        <textarea
                            v-model="formAvoir.observations"
                            required
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-teal-500 focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            rows="3"
                            placeholder="Observations sur l'avoir... (obligatoire)"
                        ></textarea>
                        <p class="text-xs text-gray-500">Ce champ est obligatoire</p>
                    </div>
                </div>

                <!-- Boutons d'action avec design moderne -->
                <div class="flex justify-end space-x-4 pt-6">
                    <button
                        type="button"
                        @click="ouvrirModalAvoir"
                        class="group flex transform items-center space-x-2 rounded-xl bg-gray-500 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:bg-gray-600 hover:shadow-xl"
                    >
                        <span>❌</span>
                        <span class="font-medium">Annuler</span>
                    </button>
                    <button
                        type="button"
                        @click="previsualiserAvoir"
                        :disabled="!!(detailsFacture as any)?.facture_entièrement_avoirisee"
                        :class="[
                            'group flex transform items-center space-x-2 rounded-xl px-6 py-3 text-white shadow-lg transition-all duration-300',
                            (detailsFacture as any)?.facture_entièrement_avoirisee
                                ? 'cursor-not-allowed bg-gray-400 opacity-60'
                                : 'bg-green-600 hover:scale-105 hover:bg-green-700',
                        ]"
                    >
                        <span>👁️</span>
                        <span class="font-medium">Prévisualiser</span>
                    </button>
                    <button
                        type="submit"
                        :disabled="!!(detailsFacture as any)?.facture_entièrement_avoirisee"
                        :class="[
                            'group flex transform items-center space-x-2 rounded-xl px-8 py-3 text-white shadow-lg transition-all duration-300',
                            (detailsFacture as any)?.facture_entièrement_avoirisee
                                ? 'cursor-not-allowed bg-gray-400 opacity-60'
                                : 'bg-gradient-to-r from-blue-600 to-indigo-600 hover:scale-105 hover:from-blue-700 hover:to-indigo-700',
                        ]"
                    >
                        <span>💾</span>
                        <span class="font-medium">{{ modeEdition ? "Enregistrer les modifications" : "Créer l'avoir" }}</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Liste des avoirs récents avec design moderne -->
        <div class="rounded-3xl border border-white/20 bg-white/90 p-8 shadow-xl backdrop-blur-sm">
            <div class="mb-6 flex items-center space-x-3">
                <div class="text-2xl">📋</div>
                <h3 class="text-xl font-bold text-gray-800">Avoirs récents</h3>
            </div>

            <!-- Filtres avec design moderne -->
            <div class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-4">
                <div class="space-y-2">
                    <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                        <span>🔍</span>
                        <span>Recherche</span>
                    </label>
                    <input
                        type="text"
                        v-model="filtres.recherche"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        placeholder="Code avoir, client..."
                    />
                </div>
                <div class="space-y-2">
                    <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                        <span>📊</span>
                        <span>Statut</span>
                    </label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="valide">✅ Validé</option>
                        <option value="en_attente">⏳ En attente</option>
                        <option value="annule">❌ Annulé</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                        <span>📅</span>
                        <span>Date début</span>
                    </label>
                    <input
                        type="date"
                        v-model="filtres.date_debut"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    />
                </div>
                <div class="space-y-2">
                    <label class="block flex items-center space-x-2 text-sm font-medium text-gray-700">
                        <span>📅</span>
                        <span>Date fin</span>
                    </label>
                    <input
                        type="date"
                        v-model="filtres.date_fin"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    />
                </div>
            </div>

            <!-- Tableau des avoirs avec design moderne -->
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white/60">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gradient-to-r from-blue-100 to-indigo-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📄 Code avoir</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">👤 Client</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📅 Date</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📝 Motif</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">💰 Montant</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">📊 Statut</th>
                                <th class="px-6 py-4 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">⚡ Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="(avoir, index) in avoirsValides" :key="index" class="group transition-all duration-200 hover:bg-blue-50">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-bold text-gray-900">
                                        {{ avoir?.code_avoir || avoir?.numero_avoir || 'Code non défini' }}
                                    </div>
                                    <div class="text-sm text-gray-500">{{ avoir?.facture?.code_facture || 'Facture non  définie' }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ avoir?.client?.nom || avoir?.client_nom || 'Client inconnu' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ new Date(avoir?.date_avoir).toLocaleDateString() }}</td>
                                <td class="px-6 py-4">
                                    <span :class="getMotifClass(avoir?.motif)" class="rounded-full px-3 py-1 text-xs font-medium">
                                        {{ avoir?.motif }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-bold text-green-600">{{ avoir?.montant_ttc }} FCFA</td>
                                <td class="px-6 py-4">
                                    <span :class="getStatutClass(avoir?.statut)" class="rounded-full px-3 py-1 text-xs font-medium">
                                        {{ avoir?.statut }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium">
                                    <div class="flex items-center space-x-2">
                                        <button
                                            @click="voirDetails(avoir)"
                                            class="rounded-lg p-2 text-green-600 transition-all duration-200 group-hover:scale-110 hover:bg-green-100 hover:text-green-900"
                                        >
                                            👁️
                                        </button>
                                        <button
                                            @click="imprimerAvoir(avoir)"
                                            class="rounded-lg p-2 text-blue-600 transition-all duration-200 group-hover:scale-110 hover:bg-blue-100 hover:text-blue-900"
                                        >
                                            🖨️
                                        </button>
                                        <button
                                            @click="validerAvoir(avoir)"
                                            v-if="avoir.statut === 'en_attente' && hasPermission('validate.avoirs')"
                                            class="rounded-lg p-2 text-orange-600 transition-all duration-200 group-hover:scale-110 hover:bg-orange-100 hover:text-orange-900"
                                        >
                                            ✅
                                        </button>
                                        <button
                                            @click="annulerAvoir(avoir)"
                                            v-if="avoir.statut === 'en_attente'"
                                            class="rounded-lg p-2 text-red-600 transition-all duration-200 group-hover:scale-110 hover:bg-red-100 hover:text-red-900"
                                        >
                                            ❌
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modale d'annulation -->
        <div v-if="modalAnnulationOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="rounded-2xl border border-white/20 bg-white p-8 shadow-xl">
                <h3 class="mb-4 text-2xl font-bold text-gray-800">Annuler l'Avoir</h3>
                <p class="mb-4 text-gray-700">
                    Voulez-vous vraiment annuler l'avoir "{{ avoirAAnnuler?.code_avoir || avoirAAnnuler?.numero_avoir || 'Code non défini' }}"?
                </p>
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">Motif d'annulation</label>
                    <textarea
                        v-model="motifAnnulation"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm transition-all duration-200 focus:border-red-500 focus:ring-2 focus:ring-red-500 focus:outline-none"
                        rows="3"
                        placeholder="Motif d'annulation..."
                    ></textarea>
                </div>
                <div class="mt-6 flex justify-end space-x-4">
                    <button
                        @click="modalAnnulationOuvert = false"
                        class="group flex transform items-center space-x-2 rounded-xl bg-gray-500 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:bg-gray-600 hover:shadow-xl"
                    >
                        <span>❌</span>
                        <span class="font-medium">Annuler</span>
                    </button>
                    <button
                        @click="confirmerAnnulation"
                        class="group flex transform items-center space-x-2 rounded-xl bg-red-600 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:bg-red-700 hover:shadow-xl"
                    >
                        <span>✅</span>
                        <span class="font-medium">Confirmer</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modale de détails de l'avoir -->
        <div v-if="modalDetailsOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-2xl border border-white/20 bg-white p-8 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-2xl font-bold text-gray-800">Détails de l'Avoir</h3>
                    <button @click="modalDetailsOuvert = false" class="text-2xl font-bold text-gray-500 hover:text-gray-700">×</button>
                </div>

                <div v-if="avoirADetails" class="space-y-6">
                    <!-- Informations générales -->
                    <div class="rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>📄</span>
                            <span>Informations générales</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Code avoir</label>
                                <p class="text-lg font-bold text-gray-900">
                                    {{ avoirADetails.code_avoir || avoirADetails.numero_avoir || 'Code non défini' }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date avoir</label>
                                <p class="text-lg font-bold text-gray-900">{{ new Date(avoirADetails.date_avoir).toLocaleDateString() }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Client</label>
                                <p class="text-lg font-bold text-gray-900">
                                    {{ avoirADetails.client?.nom || avoirADetails.client_nom || 'Client inconnu' }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Statut</label>
                                <span :class="getStatutClass(avoirADetails.statut)" class="rounded-full px-3 py-1 text-sm font-medium">
                                    {{ avoirADetails.statut }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de la facture -->
                    <div class="rounded-xl bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>📋</span>
                            <span>Facture de référence</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Code facture</label>
                                <p class="text-lg font-bold text-gray-900">
                                    {{ avoirADetails.facture_details?.code_facture || avoirADetails.facture?.code_facture || 'N/A' }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date facture</label>
                                <p class="text-lg font-bold text-gray-900">
                                    {{ avoirADetails.facture_details?.date_facture || avoirADetails.facture?.date_facture || 'N/A' }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant facture</label>
                                <p class="text-lg font-bold text-green-600">
                                    {{
                                        avoirADetails.facture_details?.montant_ttc ||
                                        avoirADetails.facture_details?.total_ttc ||
                                        avoirADetails.facture?.total_ttc ||
                                        'N/A'
                                    }}
                                    FCFA
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Détails de l'avoir -->
                    <div class="rounded-xl bg-gradient-to-r from-purple-50 to-pink-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>💰</span>
                            <span>Détails de l'avoir</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Motif</label>
                                <span :class="getMotifClass(avoirADetails.motif)" class="rounded-full px-3 py-1 text-sm font-medium">
                                    {{ avoirADetails.motif }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant HT</label>
                                <p class="text-lg font-bold text-gray-900">{{ avoirADetails.montant_ht }} FCFA</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant TVA</label>
                                <p class="text-lg font-bold text-blue-600">{{ avoirADetails.montant_tva }} FCFA</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant Précompte</label>
                                <p class="text-lg font-bold text-orange-600">{{ avoirADetails.montant_precompte || '0.00' }} FCFA</p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-600">Montant TTC</label>
                            <p class="text-xl font-bold text-green-600">{{ avoirADetails.montant_ttc }} FCFA</p>
                        </div>
                        <div v-if="avoirADetails.observations" class="mt-4">
                            <label class="block text-sm font-medium text-gray-600">Observations</label>
                            <p class="mt-1 text-gray-900">{{ avoirADetails.observations }}</p>
                        </div>
                    </div>

                    <!-- Lignes de l'avoir -->
                    <div
                        v-if="avoirADetails.lignes && avoirADetails.lignes.length > 0"
                        class="rounded-xl bg-gradient-to-r from-orange-50 to-amber-50 p-6"
                    >
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>📦</span>
                            <span>Articles de l'avoir</span>
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gradient-to-r from-orange-100 to-amber-100">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Article</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Quantité</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Prix unitaire</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Montant HT</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">TVA</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Précompte</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Total TTC</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr
                                        v-for="ligne in avoirADetails.lignes"
                                        :key="ligne.id"
                                        class="transition-colors duration-200 hover:bg-orange-50"
                                    >
                                        <td class="px-4 py-3">
                                            <div class="text-sm font-medium text-gray-900">{{ ligne.article?.nom }}</div>
                                            <div class="text-sm text-gray-500">{{ ligne.article?.code }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <div class="flex items-center space-x-1">
                                                <span class="font-semibold">{{ ligne.quantite_avoir }}</span>
                                                <span class="text-xs text-gray-600">
                                                    {{ ligne.type_saisie_retour === 'pack' ? 'pack(s)' : 'pièce(s)' }}
                                                </span>
                                            </div>
                                            <div
                                                v-if="ligne.type_saisie_retour === 'pack' && ligne.multiplicateur_retour"
                                                class="mt-1 text-xs text-gray-500"
                                            >
                                                = {{ (ligne.quantite_avoir * ligne.multiplicateur_retour).toFixed(2) }} pièces
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ getPrixUnitaireAfficheLigne(ligne) }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ parseFloat(ligne.montant_ht || 0).toFixed(2) }} FCFA</td>
                                        <td class="px-4 py-3 text-sm font-medium text-blue-600">
                                            {{ calculerMontantTVALigne(ligne).toFixed(2) }} FCFA
                                        </td>
                                        <td class="px-4 py-3 text-sm font-medium text-orange-600">
                                            {{ calculerMontantPrecompteLigne(ligne).toFixed(2) }} FCFA
                                        </td>
                                        <td class="px-4 py-3 text-sm font-bold text-green-600">
                                            {{ calculerMontantTTCLigne(ligne).toFixed(2) }} FCFA
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informations d'annulation -->
                    <div v-if="avoirADetails.motif_annulation" class="rounded-xl bg-gradient-to-r from-red-50 to-pink-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>❌</span>
                            <span>Annulation</span>
                        </h4>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Motif d'annulation</label>
                            <p class="mt-1 text-gray-900">{{ avoirADetails.motif_annulation }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button
                        @click="modalDetailsOuvert = false"
                        class="group flex transform items-center space-x-2 rounded-xl bg-gray-500 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:bg-gray-600 hover:shadow-xl"
                    >
                        <span>❌</span>
                        <span class="font-medium">Fermer</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de prévisualisation de l'avoir -->
        <div v-if="modalPreviewOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-2xl border border-white/20 bg-white p-8 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-2xl font-bold text-gray-800">👁️ Prévisualisation de l'Avoir</h3>
                    <button @click="modalPreviewOuvert = false" class="text-2xl font-bold text-gray-500 hover:text-gray-700">×</button>
                </div>

                <div class="space-y-6">
                    <!-- Informations générales -->
                    <div class="rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>📄</span>
                            <span>Informations générales</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date avoir</label>
                                <p class="text-lg font-bold text-gray-900">{{ formaterDate(formAvoir.date_avoir) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Client</label>
                                <p class="text-lg font-bold text-gray-900">
                                    {{ (detailsFacture as any)?.client?.nom || getClientName(formAvoir.client_id) || 'Client non sélectionné' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de la facture -->
                    <div v-if="detailsFacture" class="rounded-xl bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>📋</span>
                            <span>Facture de référence</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Code facture</label>
                                <p class="text-lg font-bold text-gray-900">{{ detailsFacture.code_facture }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date facture</label>
                                <p class="text-lg font-bold text-gray-900">{{ formaterDate(detailsFacture.date_facture) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant Total TTC</label>
                                <p class="text-lg font-bold text-green-600">
                                    {{
                                        formaterMontant(
                                            parseNumber((detailsFacture as any).montant_ttc_valeur) ||
                                                parseNumber((detailsFacture as any).total_ttc) ||
                                                parseNumber((detailsFacture as any).montant_ttc) ||
                                                0,
                                        )
                                    }}
                                    FCFA
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Détails de l'avoir -->
                    <div class="rounded-xl bg-gradient-to-r from-purple-50 to-pink-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>💰</span>
                            <span>Détails de l'avoir</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Motif</label>
                                <span :class="getMotifClass(formAvoir.motif)" class="rounded-full px-3 py-1 text-sm font-medium">
                                    {{ getMotifLabel(formAvoir.motif) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant HT</label>
                                <p class="text-lg font-bold text-gray-900">{{ formaterMontant(formAvoir.montant_ht) }} FCFA</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant TVA</label>
                                <p class="text-lg font-bold text-blue-600">{{ formaterMontant(formAvoir.montant_tva) }} FCFA</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant Précompte</label>
                                <p class="text-lg font-bold text-orange-600">{{ formaterMontant(formAvoir.montant_precompte) }} FCFA</p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-600">Montant TTC</label>
                            <p class="text-xl font-bold text-green-600">{{ formaterMontant(formAvoir.montant_ttc) }} FCFA</p>
                        </div>
                        <div v-if="formAvoir.observations" class="mt-4">
                            <label class="block text-sm font-medium text-gray-600">Observations</label>
                            <p class="mt-1 text-gray-900">{{ formAvoir.observations }}</p>
                        </div>
                    </div>

                    <!-- Articles sélectionnés -->
                    <div v-if="articlesSelectionnes.length > 0" class="rounded-xl bg-gradient-to-r from-orange-50 to-amber-50 p-6">
                        <h4 class="mb-4 flex items-center space-x-2 text-lg font-semibold text-gray-800">
                            <span>📦</span>
                            <span>Articles à retourner ({{ articlesSelectionnes.length }})</span>
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gradient-to-r from-orange-100 to-amber-100">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Article</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">
                                            Quantité originale
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">
                                            Quantité retournée
                                        </th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Type retour</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Prix unitaire</th>
                                        <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Montant HT</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr
                                        v-for="article in articlesSelectionnes"
                                        :key="article.id"
                                        class="transition-colors duration-200 hover:bg-orange-50"
                                    >
                                        <td class="px-4 py-3">
                                            <div class="text-sm font-medium text-gray-900">{{ article.designation || article.nom }}</div>
                                            <div class="text-sm text-gray-500">{{ article.code_article || article.code }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <div
                                                v-if="
                                                    (article.prix_pour === 'pack' || article.type_saisie_retour === 'pack') && article.multiplicateur
                                                "
                                            >
                                                {{ article.quantite }} pack(s) = {{ (article.quantite * article.multiplicateur).toFixed(2) }} pièce(s)
                                            </div>
                                            <div v-else>{{ article.quantite }} pièce(s)</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <div class="flex items-center space-x-1">
                                                <span class="font-semibold">{{ article.quantite_avoir }}</span>
                                                <span class="text-xs text-gray-600">
                                                    {{ article.type_saisie_retour === 'pack' ? 'pack(s)' : 'pièce(s)' }}
                                                </span>
                                            </div>
                                            <div
                                                v-if="article.type_saisie_retour === 'pack' && article.multiplicateur_retour"
                                                class="mt-1 text-xs text-gray-500"
                                            >
                                                = {{ (article.quantite_avoir * article.multiplicateur_retour).toFixed(2) }} pièces
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <span
                                                class="rounded-full px-2 py-1 text-xs font-medium"
                                                :class="
                                                    article.type_saisie_retour === 'pack'
                                                        ? 'bg-blue-100 text-blue-800'
                                                        : 'bg-green-100 text-green-800'
                                                "
                                            >
                                                {{ article.type_saisie_retour === 'pack' ? '📦 Pack' : '🔢 Pièce' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ getPrixUnitaireAffiche(article) }} FCFA{{ article.type_saisie_retour === 'pack' ? '/pack' : '/pièce' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm font-bold text-gray-900">
                                            {{ formaterMontant(calculerMontantHTLigne(article)) }} FCFA
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-4">
                    <button
                        @click="modalPreviewOuvert = false"
                        class="group flex transform items-center space-x-2 rounded-xl bg-gray-500 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:bg-gray-600 hover:shadow-xl"
                    >
                        <span>❌</span>
                        <span class="font-medium">Fermer</span>
                    </button>
                    <button
                        @click="
                            modalPreviewOuvert = false;
                            creerAvoir();
                        "
                        class="group flex transform items-center space-x-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:from-blue-700 hover:to-indigo-700 hover:shadow-xl"
                    >
                        <span>💾</span>
                        <span class="font-medium">{{ modeEdition ? "Enregistrer les modifications" : "Créer l'avoir" }}</span>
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
                                    <span class="font-semibold text-gray-900">{{ formaterDate(avoirAValider.date_avoir) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Client:</span>
                                    <span class="font-semibold text-gray-900">{{
                                        avoirAValider.client?.nom || avoirAValider.client_nom || 'N/A'
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Facture de référence:</span>
                                    <span class="font-semibold text-gray-900">{{ avoirAValider.facture?.code_facture || 'N/A' }}</span>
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
                                        {{ avoirAValider.statut }}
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
                                                    <span class="font-semibold">{{ ligne.quantite_avoir }}</span>
                                                    <span class="text-xs text-gray-600">
                                                        {{ ligne.type_saisie_retour === 'pack' ? 'pack(s)' : 'pièce(s)' }}
                                                    </span>
                                                </div>
                                                <div
                                                    v-if="ligne.type_saisie_retour === 'pack' && ligne.multiplicateur_retour"
                                                    class="mt-1 text-xs text-gray-500"
                                                >
                                                    = {{ (ligne.quantite_avoir * ligne.multiplicateur_retour).toFixed(2) }} pièces
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-900">
                                                {{ parseFloat(ligne.prix_unitaire || 0).toFixed(2) }} FCFA
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-900">{{ parseFloat(ligne.montant_ht || 0).toFixed(2) }} FCFA</td>
                                            <td class="px-4 py-3 text-sm text-gray-900">{{ parseFloat(ligne.taux_tva || 0).toFixed(2) }}%</td>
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
                                    <span class="font-semibold text-gray-900">{{ formaterMontant(avoirAValider.montant_ht) }} FCFA</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Montant TVA:</span>
                                    <span class="font-semibold text-blue-600">{{ formaterMontant(avoirAValider.montant_tva) }} FCFA</span>
                                </div>
                                <div
                                    v-if="avoirAValider.montant_precompte && parseFloat(avoirAValider.montant_precompte) > 0"
                                    class="flex justify-between text-sm"
                                >
                                    <span class="text-gray-600">Précompte:</span>
                                    <span class="font-semibold text-orange-600">{{ formaterMontant(avoirAValider.montant_precompte) }} FCFA</span>
                                </div>
                                <div class="flex justify-between border-t border-gray-300 pt-3 text-base">
                                    <span class="font-bold text-gray-800">Montant TTC:</span>
                                    <span class="text-xl font-bold text-green-600">{{ formaterMontant(avoirAValider.montant_ttc) }} FCFA</span>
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

        <div
            v-if="modeEdition"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-8px_30px_rgba(15,23,42,0.12)] backdrop-blur"
            role="region"
            aria-label="Actions de modification de l'avoir"
        >
            <div class="mx-auto flex max-w-7xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">Modification de l’avoir</p>
                    <p class="text-xs text-slate-500">Avoir n° {{ editionAvoirId }} — vos modifications ne sont enregistrées qu’après confirmation.</p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <button
                        type="button"
                        @click="retourListeAvoirs"
                        class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:ring-2 focus:ring-slate-400 focus:ring-offset-2 focus:outline-none sm:flex-none"
                    >
                        Annuler et retourner
                    </button>
                    <button
                        type="button"
                        @click="previsualiserAvoir"
                        :disabled="!!(detailsFacture as any)?.facture_entièrement_avoirisee"
                        class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-400 sm:flex-none"
                    >
                        Enregistrer les modifications
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { getDownloadUrl, getFullUrl } from '@/utils/url';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePermissions } from '../../composables/usePermissions';

const editionAvoirId = new URLSearchParams(window.location.search).get('edit');
const modeEdition = computed(() => Boolean(editionAvoirId));
const retourListeAvoirs = () => {
    if (window.history.length > 1) {
        window.history.back();
        return;
    }

    window.location.href = getFullUrl('/facture-avoir');
};

// Permissions
const { hasPermission } = usePermissions();

// Types
interface Client {
    id: number;
    nom: string;
    code: string;
}

interface Facture {
    id: number;
    code_facture: string;
    date_facture: string;
    total_ht: number;
    total_ttc: number;
}

interface Article {
    id: number;
    designation: string;
    code_article: string;
    quantite: number;
    prix_unitaire: number;
    montant_ht: number;
    taux_tva: number;
    quantite_avoir?: number;
    selectionne?: boolean;
    type_saisie_retour?: string;
    multiplicateur_retour?: number;
    conditionnement?: string;
    prix_pour?: string;
    multiplicateur?: number;
}

interface LigneAvoir {
    article_id: number;
    quantite_avoir: number;
    prix_unitaire: number;
    montant_ht: number;
    taux_tva: number;
}

interface DetailsFacture {
    id: number;
    code_facture: string;
    date_facture: string;
    montant_ht: number;
    montant_ttc: number;
    articles: Article[];
}

interface Avoir {
    id: number;
    code_avoir?: string;
    numero_avoir?: string;
    date_avoir: string;
    client_id: number;
    facture_reference: number;
    motif: string;
    montant_ht: string;
    montant_tva: string;
    montant_ttc: string;
    observations: string;
    statut: string;
    created_at: string;
    updated_at: string;
    motif_annulation: string | null;
    client_nom?: string;
    client?: {
        id: number;
        code: string;
        nom: string;
        abrege: string;
        type: string;
        remise: number;
        commercial: any;
        transporteur: any;
        adresse: string;
        lieu_de_livraison: string;
        telephone: string;
        NUI: any;
        info_libre_facture: any;
        mode_livraison: any;
        categorie_comptable: string;
        solde: number;
        credit: number;
        plafond_credit: number;
        created_at: string;
        updated_at: string;
        delai_echeance: number;
    };
    facture?: {
        id: number;
        code_facture: string;
        client_id: number;
        client_detail: any;
        commercial_id: number;
        acheteur: string;
        vendeur: string;
        remise: string;
        escompte: string;
        tva: string;
        acompte: string;
        mode_paiement: string;
        total_ht: string;
        total_ttc: string;
        date_facture: string;
        commentaire: any;
        statut: string;
        created_at: string;
        updated_at: string;
        motif_annulation: any;
        date_annulation: any;
        agence_id: number;
        date_echeance: any;
    };
    lignes?: any[];
}

// État réactif
const clients = ref<Client[]>([]);
const facturesClient = ref<Facture[]>([]);
const detailsFacture = ref<DetailsFacture | null>(null);
const avoirs = ref<Avoir[]>([]);

// Variables réactives
const modalAvoirOuvert = ref(false);
const modalAnnulationOuvert = ref(false);
const modalDetailsOuvert = ref(false);
const modalPreviewOuvert = ref(false);
const avoirAAnnuler = ref<any>(null);
const avoirADetails = ref<any>(null);
const modalValidationOuvert = ref(false);
const avoirAValider = ref<any>(null);
const motifAnnulation = ref('');

// Fonction helper pour parser un nombre même s'il est formaté (avec espaces, virgules)
const parseNumber = (value: any): number => {
    if (value === null || value === undefined) return 0;
    if (typeof value === 'number') return value;
    // Remplacer les espaces et virgules par rien, puis parser
    const cleaned = String(value).replace(/[\s,]/g, '').replace(',', '.');
    const parsed = parseFloat(cleaned);
    return isNaN(parsed) ? 0 : parsed;
};

/** Arrondi à 2 décimales (FCFA) pour éviter les écarts HT+TVA+précompte vs total facture. */
const roundMoneyFcfa = (n: number): number => Math.round((n + Number.EPSILON) * 100) / 100;

// Fonction pour calculer le montant TVA par ligne
const calculerMontantTVALigne = (ligne: any): number => {
    if (!ligne || !ligne.montant_ht) return 0;

    const montantHT = parseNumber(ligne.montant_ht);
    if (montantHT === 0) return 0;

    // Si le montant_tva est déjà stocké dans la ligne ET est > 0, l'utiliser directement
    const montantTVAStocke = parseNumber(ligne.montant_tva);
    if (montantTVAStocke > 0) {
        return montantTVAStocke;
    }

    // Sinon, calculer à partir du taux TVA
    let tauxTVA = parseNumber(ligne.taux_tva || ligne.taux_tva_corrige);

    // Si le taux TVA est > 0, utiliser ce taux
    if (tauxTVA > 0) {
        return montantHT * (tauxTVA / 100);
    }

    // Si le taux TVA n'est pas dans la ligne ou est à 0, calculer proportionnellement depuis l'avoir total
    if (avoirADetails.value) {
        const montantHTTotal = parseNumber(avoirADetails.value.montant_ht);
        const montantTVATotal = parseNumber(avoirADetails.value.montant_tva);

        console.log('Calcul TVA proportionnel:', {
            montantHT,
            montantHTTotal,
            montantTVATotal,
            proportion: montantHT / montantHTTotal,
        });

        if (montantHTTotal > 0 && montantTVATotal > 0) {
            // Calculer proportionnellement
            const proportion = montantHT / montantHTTotal;
            const result = montantTVATotal * proportion;
            console.log('Résultat TVA calculé:', result);
            return result;
        }
    }

    return 0;
};

// Fonction pour calculer le montant précompte par ligne
const calculerMontantPrecompteLigne = (ligne: any): number => {
    if (!ligne || !ligne.montant_ht || !avoirADetails.value) return 0;
    const montantHT = parseNumber(ligne.montant_ht);
    const montantHTTotal = parseNumber(avoirADetails.value.montant_ht);
    const montantPrecompteTotal = parseNumber(avoirADetails.value.montant_precompte);

    // Si le montant HT total est 0, retourner 0
    if (montantHTTotal === 0) return 0;

    // Calculer proportionnellement
    const proportion = montantHT / montantHTTotal;
    return montantPrecompteTotal * proportion;
};

// Fonction pour calculer le montant TTC par ligne
const calculerMontantTTCLigne = (ligne: any): number => {
    if (!ligne || !ligne.montant_ht) return 0;
    const montantHT = parseFloat(ligne.montant_ht || 0);
    const montantTVA = calculerMontantTVALigne(ligne);
    const montantPrecompte = calculerMontantPrecompteLigne(ligne);
    return montantHT + montantTVA + montantPrecompte;
};

// Variables pour la recherche de factures
const rechercheFacture = ref('');
const suggestionsFactures = ref<any[]>([]);
const afficherSuggestions = ref(false);
const factureSelectionneeCache = ref<any>(null);

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    date_debut: '',
    date_fin: '',
});

// Statistiques
const stats = reactive({
    total_avoirs: 0,
    avoirs_valides: 0,
    avoirs_en_attente: 0,
    montant_total: '0 FCFA',
});

// Formulaire
const formAvoir = reactive({
    date_avoir: '',
    client_id: '',
    facture_reference: '',
    motif: '',
    montant_ht: 0,
    montant_tva: 0,
    montant_precompte: 0,
    montant_ttc: 0,
    observations: '',
});

// Computed properties
const avoirsValides = computed(() => {
    if (!Array.isArray(avoirs.value)) return [];
    return avoirs.value.filter((avoir) => avoir && avoir.id);
});

// Configuration globale d'Axios pour CSRF
axiosInstance.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
axiosInstance.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axiosInstance.defaults.withCredentials = true;

// Utiliser directement axiosInstance importé qui a déjà le bon baseURL configuré

// Méthodes
const getMotifClass = (motif: string) => {
    switch (motif) {
        case 'retour_article':
            return 'bg-red-100 text-red-800';
        case 'erreur_facturation':
            return 'bg-yellow-100 text-yellow-800';
        case 'remise_commerciale':
            return 'bg-green-100 text-green-800';
        case 'autre':
            return 'bg-gray-100 text-gray-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'valide':
            return 'bg-green-100 text-green-800';
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800';
        case 'annule':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const ouvrirModalAvoir = () => {
    // Réinitialiser le formulaire
    Object.assign(formAvoir, {
        date_avoir: new Date().toISOString().split('T')[0],
        client_id: '',
        facture_reference: '',
        motif: '',
        montant_ht: 0,
        montant_tva: 0,
        montant_precompte: 0,
        montant_ttc: 0,
        observations: '',
    });
    detailsFacture.value = null;
    facturesClient.value = [];
    rechercheFacture.value = '';
    suggestionsFactures.value = [];
};

// Fonction de recherche de factures (recherche globale par numéro de facture)
const rechercherFactures = async () => {
    const query = rechercheFacture.value.trim();

    // Si la recherche est vide, ne rien afficher
    if (query.length < 1) {
        suggestionsFactures.value = [];
        return;
    }

    // Toujours utiliser la recherche globale par numéro de facture
    // Le client sera rempli automatiquement quand une facture est sélectionnée
    try {
        const response = await axiosInstance.get(`/factures/recherche?q=${encodeURIComponent(query)}`);
        suggestionsFactures.value = response.data || [];
        console.log('Factures trouvées:', suggestionsFactures.value.length, suggestionsFactures.value);
    } catch (error) {
        console.error('Erreur lors de la recherche de factures:', error);
        suggestionsFactures.value = [];
    }
};

// Fonction de sélection d'une facture
const selectionnerFacture = async (facture: any) => {
    console.log('📌 Facture sélectionnée:', {
        id: facture.id,
        code_facture: facture.code_facture,
        total_ht: facture.total_ht,
        total_ttc: facture.total_ttc,
        client_id: facture.client_id,
        type: facture.type,
    });

    // Stocker la facture sélectionnée pour pouvoir accéder à son type
    factureSelectionneeCache.value = facture;

    formAvoir.facture_reference = facture.id;
    // Le client est rempli automatiquement depuis la facture
    formAvoir.client_id = facture.client_id;
    rechercheFacture.value = facture.code_facture;
    afficherSuggestions.value = false;

    // Charger les détails de la facture
    await chargerDetailsFacture();
};

// Fonction pour afficher les suggestions et rechercher
const afficherSuggestionsEtRechercher = async () => {
    afficherSuggestions.value = true;
    // Rechercher uniquement si il y a du texte dans le champ
    if (rechercheFacture.value.trim().length > 0) {
        await rechercherFactures();
    }
};

// Fonction pour gérer le blur des suggestions
const fermerSuggestions = () => {
    setTimeout(() => {
        afficherSuggestions.value = false;
    }, 200);
};

// Fonction pour obtenir le nom du client
const getClientName = (clientId: string | number) => {
    const client = clients.value.find((c) => c.id === Number(clientId));
    return client ? `${client.nom} - ${client.code}` : 'Client inconnu';
};

// Fonction pour formater les montants
const formaterMontant = (montant: number | string) => {
    if (montant === null || montant === undefined) return '0';

    let valeur: number;
    if (typeof montant === 'string') {
        // Remplacer la virgule par un point pour parseFloat
        const cleaned = montant.replace(/[\s,]/g, (match, offset) => {
            // Si c'est une virgule et qu'il y a déjà un point avant, garder la virgule comme séparateur de milliers
            if (match === ',' && montant.indexOf('.') !== -1) return '';
            // Sinon remplacer la virgule par un point
            return match === ',' ? '.' : '';
        });
        valeur = parseFloat(cleaned);
    } else {
        valeur = montant;
    }

    if (isNaN(valeur)) return '0';
    return valeur.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

// Fonction pour obtenir le taux de TVA de la facture de référence
const getTauxTVA = () => {
    if (!detailsFacture.value) return '0';

    const facture = detailsFacture.value as any;

    // Priorité 1: Récupérer directement depuis la facture (champ taux_tva ou tva qui est un pourcentage)
    if (facture.taux_tva !== undefined && facture.taux_tva !== null) {
        const taux = parseFloat(facture.taux_tva);
        if (!isNaN(taux) && taux >= 0 && taux <= 100) {
            return taux.toString();
        }
    }
    // Vérifier aussi le champ tva (mais seulement si c'est un pourcentage raisonnable)
    if (facture.tva !== undefined && facture.tva !== null) {
        const taux = parseFloat(facture.tva);
        // Si le taux est entre 0 et 100, c'est probablement un pourcentage
        if (!isNaN(taux) && taux >= 0 && taux <= 100) {
            return taux.toString();
        }
    }

    // Priorité 2: Récupérer depuis le client de la facture (relations chargées)
    if (facture.client) {
        // Vérifier tauxTva (relation Laravel avec majuscule)
        if (facture.client.tauxTva && typeof facture.client.tauxTva === 'object') {
            const taux = parseFloat(facture.client.tauxTva.taux_tva);
            if (!isNaN(taux)) {
                return taux.toString();
            }
        }
        // Vérifier taux_tva (snake_case)
        if (facture.client.taux_tva) {
            if (typeof facture.client.taux_tva === 'object') {
                const taux = parseFloat(facture.client.taux_tva.taux_tva);
                if (!isNaN(taux)) {
                    return taux.toString();
                }
            } else {
                const taux = parseFloat(facture.client.taux_tva);
                if (!isNaN(taux)) {
                    return taux.toString();
                }
            }
        }
    }

    // Priorité 3: Récupérer depuis les articles (taux moyen)
    if (facture.articles && facture.articles.length > 0) {
        const tauxMoyen =
            facture.articles.reduce((sum: number, article: any) => sum + (parseFloat(article.taux_tva) || 0), 0) / facture.articles.length;
        if (!isNaN(tauxMoyen)) {
            return tauxMoyen.toFixed(1);
        }
    }

    // Priorité 4: Calculer le taux à partir des montants de la facture
    const montantHT = parseFloat(facture.montant_ht_valeur || facture.montant_ht || 0);
    const montantTVA = parseFloat(facture.montant_tva_valeur || facture.montant_tva || 0);

    if (montantHT > 0 && montantTVA > 0) {
        const taux = (montantTVA / montantHT) * 100;
        if (!isNaN(taux)) {
            return taux.toFixed(1);
        }
    }

    return '0';
};

// Fonction pour obtenir le taux de précompte de la facture de référence
const getTauxPrecompte = () => {
    if (!detailsFacture.value) return '0';

    const facture = detailsFacture.value as any;

    // Priorité 1: Récupérer directement depuis la facture (champ taux_precompte ou precompte qui est un pourcentage)
    if (facture.taux_precompte !== undefined && facture.taux_precompte !== null) {
        const taux = parseFloat(facture.taux_precompte);
        if (!isNaN(taux) && taux >= 0 && taux <= 100) {
            return taux.toString();
        }
    }
    // Vérifier aussi le champ precompte (mais seulement si c'est un pourcentage raisonnable)
    if (facture.precompte !== undefined && facture.precompte !== null) {
        const taux = parseFloat(facture.precompte);
        // Si le taux est entre 0 et 100, c'est probablement un pourcentage
        if (!isNaN(taux) && taux >= 0 && taux <= 100) {
            return taux.toString();
        }
    }

    // Priorité 2: Récupérer depuis le client de la facture (relations chargées)
    if (facture.client) {
        // Vérifier tauxPrecompte (relation Laravel avec majuscule)
        if (facture.client.tauxPrecompte && typeof facture.client.tauxPrecompte === 'object') {
            const taux = parseFloat(facture.client.tauxPrecompte.taux_precompte);
            if (!isNaN(taux)) {
                return taux.toString();
            }
        }
        // Vérifier taux_precompte (snake_case)
        if (facture.client.taux_precompte) {
            if (typeof facture.client.taux_precompte === 'object') {
                const taux = parseFloat(facture.client.taux_precompte.taux_precompte);
                if (!isNaN(taux)) {
                    return taux.toString();
                }
            } else {
                const taux = parseFloat(facture.client.taux_precompte);
                if (!isNaN(taux)) {
                    return taux.toString();
                }
            }
        }
    }

    // Priorité 3: Calculer le taux à partir des montants de la facture
    const montantHT = parseFloat(facture.montant_ht_valeur || facture.montant_ht || 0);
    const montantPrecompte = parseFloat(facture.montant_precompte_valeur || facture.montant_precompte || 0);

    if (montantHT > 0 && montantPrecompte > 0) {
        const taux = (montantPrecompte / montantHT) * 100;
        if (!isNaN(taux)) {
            return taux.toFixed(1);
        }
    }

    return '0';
};

const chargerFacturesClient = async () => {
    if (!formAvoir.client_id) {
        facturesClient.value = [];
        return;
    }

    try {
        const response = await axiosInstance.get(`/avoirs/clients/${formAvoir.client_id}/factures`);
        facturesClient.value = response.data || [];
        console.log('Factures chargées:', facturesClient.value.length, facturesClient.value);
    } catch (error) {
        console.error('Erreur lors du chargement des factures:', error);
        facturesClient.value = [];
    }
};

const chargerDetailsFacture = async () => {
    if (!formAvoir.facture_reference) {
        detailsFacture.value = null;
        return;
    }

    try {
        console.log('🔍 Chargement des détails de la facture ID:', formAvoir.facture_reference);
        console.log('🔍 Code facture recherché:', rechercheFacture.value);

        // Utiliser la facture en cache ou chercher dans les suggestions
        const factureSelectionnee =
            factureSelectionneeCache.value || suggestionsFactures.value.find((f: any) => f.id === formAvoir.facture_reference);
        const typeFacture = factureSelectionnee?.type || null;

        console.log('📋 Type de facture:', typeFacture);
        console.log('📋 Facture sélectionnée complète:', factureSelectionnee);

        // Construire l'URL avec les paramètres de type et code facture
        let url = `/avoirs/factures/${formAvoir.facture_reference}`;
        const params = new URLSearchParams();
        if (typeFacture) {
            params.append('type', typeFacture);
        }
        if (rechercheFacture.value) {
            params.append('code_facture', rechercheFacture.value);
        }
        if (params.toString()) {
            url += '?' + params.toString();
        }

        console.log('🔗 URL de chargement:', url);

        const response = await axiosInstance.get(url);
        detailsFacture.value = response.data;

        // Debug: Afficher la structure des données
        console.log('✅ Structure des données de la facture:', response.data);
        console.log('📊 Code facture reçu:', response.data.code_facture);
        console.log('💰 Montants de la facture:', {
            montant_ht_formaté: response.data.montant_ht,
            montant_ht_valeur: response.data.montant_ht_valeur,
            montant_ttc_formaté: response.data.montant_ttc,
            montant_ttc_valeur: response.data.montant_ttc_valeur,
            montant_tva_formaté: response.data.montant_tva,
            montant_tva_valeur: response.data.montant_tva_valeur,
            montant_precompte_formaté: response.data.montant_precompte,
            montant_precompte_valeur: response.data.montant_precompte_valeur,
            total_ht: response.data.total_ht,
            total_ttc: response.data.total_ttc,
        });
        console.log('Client de la facture:', response.data.client);
        if (response.data.client) {
            console.log('Taux TVA du client:', response.data.client.taux_tva);
            console.log('Taux Précompte du client:', response.data.client.taux_precompte);
        }
        if (response.data.articles && response.data.articles.length > 0) {
            console.log('Premier article:', response.data.articles[0]);
        }

        // Initialiser les quantités selon le motif actuel
        if (detailsFacture.value?.articles) {
            detailsFacture.value.articles.forEach((article) => {
                if (formAvoir.motif === 'retour_article') {
                    const restant =
                        typeof article.quantite_restante_avoirisable === 'number'
                            ? article.quantite_restante_avoirisable
                            : parseFloat(article.quantite_restante_avoirisable);
                    const restantOk = restant != null && !isNaN(restant) && restant > 0;
                    article.quantite_avoir = restantOk ? 0 : 0;
                    article.selectionne = false; // Toujours false au chargement ; l'utilisateur sélectionne
                } else {
                    article.quantite_avoir = article.quantite;
                    article.selectionne = true;
                }

                initialiserTypeSaisieRetour(article);
            });
        }

        // Recalculer les montants
        calculerMontants();
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
    }
};

// Fonction pour obtenir le prix unitaire à afficher pour un article du formulaire
const getPrixUnitaireAffiche = (article: any): string => {
    if (!article) return '0.00';

    const prixUnitaireFacture = parseFloat(article.prix_vente_ht || article.prix_unitaire || 0);
    const typeRetour = article.type_saisie_retour || 'piece';
    let prixPour = article.prix_pour || article.type_unite;

    // Normaliser prix_pour (insensible à la casse)
    if (prixPour) {
        prixPour = String(prixPour).toLowerCase().trim();
    }

    const multiplicateur = parseFloat(article.multiplicateur || article.multiplicateur_retour || 24);

    // Si prix_pour n'est pas défini, essayer de le déduire du prix unitaire
    // Si le prix est élevé et que divisé par le multiplicateur donne un prix raisonnable, c'est un pack
    if (!prixPour || (prixPour !== 'pack' && prixPour !== 'piece')) {
        if (prixUnitaireFacture > 1000 && multiplicateur > 1) {
            const prixParPiece = prixUnitaireFacture / multiplicateur;
            // Si le prix par pièce calculé est raisonnable (entre 100 et 2000 FCFA), c'est un pack
            if (prixParPiece >= 100 && prixParPiece <= 2000) {
                prixPour = 'pack';
            } else {
                prixPour = 'piece';
            }
        } else {
            prixPour = 'piece';
        }
    }

    let prixUnitaire: number;

    if (typeRetour === 'piece') {
        // Retour en pièce
        if (prixPour === 'pack') {
            // Le prix de la facture est par pack, convertir en prix par pièce
            prixUnitaire = prixUnitaireFacture / multiplicateur;
        } else {
            // Le prix de la facture est déjà par pièce
            prixUnitaire = prixUnitaireFacture;
        }
    } else {
        // Retour en pack
        if (prixPour === 'pack') {
            // Le prix de la facture est déjà par pack
            prixUnitaire = prixUnitaireFacture;
        } else {
            // Le prix de la facture est par pièce, convertir en prix par pack
            prixUnitaire = prixUnitaireFacture * multiplicateur;
        }
    }

    return prixUnitaire.toFixed(2);
};

// Fonction pour obtenir le prix unitaire par pièce
const getPrixUnitairePiece = (article: any): number => {
    if (!article) return 0;

    const prixUnitaireFacture = parseFloat(article.prix_vente_ht || article.prix_unitaire || 0);
    const prixPour = article.prix_pour || 'pack';
    const multiplicateur = parseFloat(article.multiplicateur || article.multiplicateur_retour || 24);

    // Si le prix de la facture est par pack, convertir en prix par pièce
    if (prixPour === 'pack' && multiplicateur > 1) {
        return prixUnitaireFacture / multiplicateur;
    } else {
        // Le prix est déjà par pièce
        return prixUnitaireFacture;
    }
};

// Fonction pour obtenir la quantité maximale (limité au reste avoirisable si fourni par le backend)
const getQuantiteMax = (article: any): number => {
    if (!article) return 0;

    const typeRetour = article.type_saisie_retour || 'piece';
    const multiplicateur = parseFloat(article.multiplicateur || article.multiplicateur_retour || 24);

    // Si le backend fournit le reste avoirisable en pièces, l'utiliser en priorité
    const rawRestant = article.quantite_restante_avoirisable;
    if (rawRestant != null && rawRestant !== '') {
        const qteRestantePieces = typeof rawRestant === 'number' ? rawRestant : parseFloat(rawRestant);
        if (!isNaN(qteRestantePieces) && qteRestantePieces >= 0) {
            if (typeRetour === 'piece') {
                return Math.max(0, qteRestantePieces);
            }
            return Math.max(0, qteRestantePieces / multiplicateur);
        }
    }

    // Comportement par défaut : quantité sur la facture
    if (!article.type_saisie_retour) {
        const quantite = parseFloat(article.quantite || 0);
        return isNaN(quantite) ? 0 : quantite;
    }

    const quantiteOriginale = parseFloat(article.quantite || 0);
    if (isNaN(quantiteOriginale)) return 0;

    const prixPour = article.prix_pour || 'pack';

    if (typeRetour === 'piece') {
        if (prixPour === 'pack') {
            return quantiteOriginale * multiplicateur;
        }
        return quantiteOriginale;
    }
    if (prixPour === 'pack') {
        return quantiteOriginale;
    }
    return quantiteOriginale / multiplicateur;
};

// Afficher la quantité restante avoirisable (en pièces ou packs selon le type de retour)
const formatQuantiteRestante = (article: any): string => {
    if (!article) return '0 pièce(s)';
    const raw = article.quantite_restante_avoirisable;
    const qtePieces = typeof raw === 'number' ? raw : parseFloat(raw);
    if (raw == null || raw === '' || isNaN(qtePieces) || qtePieces < 0) {
        return '0 pièce(s)';
    }
    const typeRetour = article.type_saisie_retour || 'piece';
    const multiplicateur = parseFloat(article.multiplicateur || article.multiplicateur_retour || 24);
    if (typeRetour === 'pack') {
        return (qtePieces / multiplicateur).toFixed(2) + ' pack(s)';
    }
    return qtePieces.toFixed(2) + ' pièce(s)';
};

// Fonction pour calculer le montant HT selon le type de retour
const calculerMontantHTLigne = (article: any): number => {
    if (!article) return 0;

    const quantiteAvoir = parseFloat(article.quantite_avoir || 0);
    if (quantiteAvoir === 0) return 0;

    const typeRetour = article.type_saisie_retour || 'piece';
    const prixUnitaireFacture = parseFloat(article.prix_vente_ht || article.prix_unitaire || 0);
    const prixPour = article.prix_pour || 'pack';
    const multiplicateur = parseFloat(article.multiplicateur || article.multiplicateur_retour || 24);

    let prixUnitaire: number;

    if (typeRetour === 'piece') {
        // Retour en pièce
        if (prixPour === 'pack') {
            // Le prix de la facture est par pack, convertir en prix par pièce
            prixUnitaire = prixUnitaireFacture / multiplicateur;
        } else {
            // Le prix de la facture est déjà par pièce
            prixUnitaire = prixUnitaireFacture;
        }
    } else {
        // Retour en pack
        if (prixPour === 'pack') {
            // Le prix de la facture est déjà par pack
            prixUnitaire = prixUnitaireFacture;
        } else {
            // Le prix de la facture est par pièce, convertir en prix par pack
            prixUnitaire = prixUnitaireFacture * multiplicateur;
        }
    }

    return quantiteAvoir * prixUnitaire;
};

// Fonction pour initialiser le type de saisie et le multiplicateur pour le retour
const initialiserTypeSaisieRetour = (article: any) => {
    // Si type_saisie_retour n'est pas défini, le déterminer selon prix_pour
    if (!article.type_saisie_retour) {
        // Déterminer le type selon prix_pour ou type_unite
        let prixPour = article.prix_pour || article.type_unite;

        // Normaliser la valeur (insensible à la casse)
        if (prixPour) {
            prixPour = String(prixPour).toLowerCase().trim();
        }

        // Si prix_pour n'est pas défini ou n'est pas 'pack', essayer de le déduire du prix unitaire
        // Si le prix unitaire est élevé (supérieur à 1000), c'est probablement un pack
        if (!prixPour || (prixPour !== 'pack' && prixPour !== 'piece')) {
            const prixUnitaire = parseFloat(article.prix_vente_ht || article.prix_unitaire || 0);
            const multiplicateur = parseFloat(article.multiplicateur || 24);

            // Si le prix est supérieur à 1000 FCFA, c'est probablement un pack
            // (les prix par pièce sont généralement inférieurs à 1000 FCFA)
            // Vérifier aussi si le prix divisé par le multiplicateur donne un prix raisonnable par pièce
            if (prixUnitaire > 1000) {
                const prixParPiece = prixUnitaire / multiplicateur;
                // Si le prix par pièce calculé est raisonnable (entre 100 et 2000 FCFA), c'est un pack
                if (prixParPiece >= 100 && prixParPiece <= 2000) {
                    prixPour = 'pack';
                } else {
                    prixPour = 'piece';
                }
            } else {
                prixPour = 'piece';
            }
        }

        // Initialiser le type de retour selon prix_pour
        article.type_saisie_retour = prixPour === 'pack' ? 'pack' : 'piece';
    }

    // Si pas de multiplicateur défini, essayer de l'extraire du conditionnement ou utiliser celui de la facture
    if (!article.multiplicateur_retour || article.multiplicateur_retour === 1) {
        // D'abord essayer d'utiliser le multiplicateur de la facture
        if (article.multiplicateur) {
            article.multiplicateur_retour = parseFloat(article.multiplicateur);
        } else {
            // Sinon, essayer de l'extraire du conditionnement
            const conditionnement = article.conditionnement || article.article?.conditionnement || '';
            // Parser le conditionnement (ex: P24, P12, etc.)
            const match = conditionnement.match(/P(\d+)/i);
            if (match) {
                article.multiplicateur_retour = parseInt(match[1]);
            } else {
                // Par défaut, 24 pièces par pack
                article.multiplicateur_retour = 24;
            }
        }
    }
};

// Fonction pour gérer le changement de type de saisie
const onTypeSaisieChange = (article: any) => {
    // Initialiser le multiplicateur depuis la facture si nécessaire
    if (!article.multiplicateur_retour || article.multiplicateur_retour === 1) {
        const multiplicateurFacture = parseFloat(article.multiplicateur || 24);
        article.multiplicateur_retour = multiplicateurFacture;
    }

    // Recalculer les montants après changement de type
    calculerMontants();
};

const toggleArticleSelection = (article: any) => {
    if (formAvoir.motif === 'retour_article') {
        const maxQte = getQuantiteMax(article);
        if (maxQte <= 0) {
            // Ne pas autoriser la sélection si plus de quantité avoirisable
            article.selectionne = false;
            article.quantite_avoir = 0;
            return;
        }
        article.selectionne = !article.selectionne;
        if (article.selectionne) {
            // Pré-remplir avec le minimum entre quantité complète et reste avoirisable
            const qteMax = getQuantiteMax(article);
            const typeRetour = article.type_saisie_retour || 'piece';
            if (typeRetour === 'piece') {
                article.quantite_avoir = Math.min(parseFloat(article.quantite) || 0, qteMax);
            } else {
                const multiplicateur = parseFloat(article.multiplicateur || article.multiplicateur_retour || 24);
                article.quantite_avoir = Math.min(parseFloat(article.quantite) || 0, qteMax);
            }
            initialiserTypeSaisieRetour(article);
        } else {
            article.quantite_avoir = 0;
        }
        calculerMontants();
    }
};

// Fonction pour sélectionner tous les articles (uniquement ceux avec reste avoirisable > 0)
const selectionnerTousArticles = () => {
    if (detailsFacture.value?.articles && formAvoir.motif === 'retour_article') {
        detailsFacture.value.articles.forEach((article) => {
            const maxQte = getQuantiteMax(article);
            if (maxQte <= 0) {
                article.selectionne = false;
                article.quantite_avoir = 0;
                return;
            }
            article.selectionne = true;
            article.quantite_avoir = Math.min(parseFloat(article.quantite) || 0, maxQte);
            initialiserTypeSaisieRetour(article);
        });
        calculerMontants();
    }
};

// Fonction pour désélectionner tous les articles
const deselectionnerTousArticles = () => {
    if (detailsFacture.value?.articles && formAvoir.motif === 'retour_article') {
        detailsFacture.value.articles.forEach((article) => {
            article.selectionne = false;
            article.quantite_avoir = 0;
        });
        calculerMontants();
    }
};

// Fonction pour désélectionner un article spécifique
const deselectionnerArticle = (article: any) => {
    if (formAvoir.motif === 'retour_article') {
        article.selectionne = false;
        article.quantite_avoir = 0;
        calculerMontants();
    }
};

// Fonction pour initialiser les taux TVA avec la valeur de la facture de référence
const initialiserTauxTVA = () => {
    if (detailsFacture.value?.articles && formAvoir.motif === 'erreur_facturation') {
        const tauxTVAReference = parseFloat(getTauxTVA());
        detailsFacture.value.articles.forEach((article) => {
            (article as any).taux_tva_corrige = tauxTVAReference;
        });
        calculerMontants();
        alert(`Taux TVA initialisé à ${tauxTVAReference}% pour tous les articles`);
    }
};

// Propriété computed pour les articles sélectionnés (uniquement ceux avec reste avoirisable > 0)
const articlesSelectionnes = computed(() => {
    if (!detailsFacture.value?.articles || formAvoir.motif !== 'retour_article') {
        return [];
    }
    return detailsFacture.value.articles.filter((article) => article.selectionne && getQuantiteMax(article) > 0);
});

const calculerMontants = () => {
    if (!detailsFacture.value?.articles) return;

    let montantHT = 0;
    let montantTVA = 0;
    let montantPrecompte = 0;

    // Récupérer les taux de la facture de référence
    let tauxPrecompte = parseFloat(getTauxPrecompte());
    let tauxTVA = parseFloat(getTauxTVA());

    // Debug: Afficher les taux utilisés
    console.log('Taux utilisés pour le calcul:', {
        tauxTVA: tauxTVA,
        tauxPrecompte: tauxPrecompte,
    });

    detailsFacture.value.articles.forEach((article) => {
        let quantiteAvoir = 0;

        if (formAvoir.motif === 'retour_article') {
            // Pour le retour de marchandise, utiliser la quantité saisie
            quantiteAvoir = article.quantite_avoir || 0;

            // Convertir en pièces si c'est un pack
            let quantiteEnPieces = quantiteAvoir;
            if (article.type_saisie_retour === 'pack' && article.multiplicateur_retour) {
                quantiteEnPieces = quantiteAvoir * article.multiplicateur_retour;
            }

            // Calculer les montants pour les articles sélectionnés uniquement
            if (quantiteAvoir > 0 && article.selectionne) {
                // Utiliser la fonction de calcul qui tient compte du type de retour (pack/pièce)
                const montantLigne = calculerMontantHTLigne(article);
                const tvaLigne = montantLigne * (tauxTVA / 100);
                const precompteLigne = montantLigne * (tauxPrecompte / 100);

                montantHT += montantLigne;
                montantTVA += tvaLigne;
                montantPrecompte += precompteLigne;
            }
        } else if (formAvoir.motif === 'erreur_facturation') {
            // Pour l'erreur de facturation, utiliser les valeurs corrigées
            if (article.quantite_avoir === undefined || article.quantite_avoir === null) {
                article.quantite_avoir = article.quantite;
            }
            quantiteAvoir = article.quantite_avoir || 0;

            // Utiliser les prix et taux TVA corrigés s'ils existent
            const prixUnitaire =
                (article as any).prix_unitaire_corrige !== undefined ? (article as any).prix_unitaire_corrige : article.prix_unitaire;
            const tauxTVAArticle = (article as any).taux_tva_corrige !== undefined ? (article as any).taux_tva_corrige : tauxTVA;

            console.log('Calcul erreur facturation pour article:', {
                article: article.nom,
                quantiteAvoir,
                prixUnitaire,
                tauxTVAArticle,
                tauxPrecompte,
            });

            if (quantiteAvoir > 0) {
                const montantLigne = prixUnitaire * quantiteAvoir;
                const tvaLigne = montantLigne * (tauxTVAArticle / 100);
                const precompteLigne = montantLigne * (tauxPrecompte / 100);

                console.log('Calculs ligne:', {
                    montantLigne,
                    tvaLigne,
                    precompteLigne,
                });

                montantHT += montantLigne;
                montantTVA += tvaLigne;
                montantPrecompte += precompteLigne;
            }
        } else if (formAvoir.motif === 'remise_commerciale') {
            // Pour la remise commerciale, calculer le montant de remise
            const pourcentageRemise = (article as any).pourcentage_remise || 0;
            const montantRemise = (article.prix_unitaire * article.quantite * pourcentageRemise) / 100;
            montantHT += montantRemise;
            montantTVA += montantRemise * (tauxTVA / 100);
            montantPrecompte += montantRemise * (tauxPrecompte / 100);
        } else if (formAvoir.motif === 'autre') {
            // Pour autre, utiliser le montant direct saisi
            const montantDirect = (formAvoir as any).montant_avoir_direct || 0;
            if (montantDirect > 0 && detailsFacture.value?.articles) {
                // Répartir le montant proportionnellement selon les montants HT des articles
                const totalHT = detailsFacture.value.articles.reduce((sum, art) => sum + art.montant_ht, 0);
                if (totalHT > 0) {
                    const proportion = article.montant_ht / totalHT;
                    const montantLigne = montantDirect * proportion;
                    montantHT += montantLigne;
                    montantTVA += montantLigne * (tauxTVA / 100);
                    montantPrecompte += montantLigne * (tauxPrecompte / 100);
                }
            }
        }

        // Cette section n'est plus nécessaire car chaque motif est géré dans sa propre condition ci-dessus
    });

    let ht = roundMoneyFcfa(montantHT);
    let tva = roundMoneyFcfa(montantTVA);
    let pre = roundMoneyFcfa(montantPrecompte);
    let ttc = roundMoneyFcfa(ht + tva + pre);

    const resteAvoirisable = parseNumber((detailsFacture.value as any)?.montant_ttc_restant_avoirisable);
    if (resteAvoirisable > 0 && ttc > resteAvoirisable) {
        const ecart = roundMoneyFcfa(ttc - resteAvoirisable);
        // Le total stocké sur la facture reste la référence. La somme de plusieurs
        // lignes calculées depuis des prix unitaires arrondis peut dériver de quelques centimes.
        if (ecart > 0 && ecart <= 0.05) {
            tva = roundMoneyFcfa(tva - ecart);
            ttc = roundMoneyFcfa(resteAvoirisable);
        }
    }

    formAvoir.montant_ht = ht;
    formAvoir.montant_tva = tva;
    formAvoir.montant_precompte = pre;
    formAvoir.montant_ttc = ttc;
};

const creerAvoir = async () => {
    try {
        if ((detailsFacture.value as any)?.facture_entièrement_avoirisee) {
            alert("Cette facture a déjà été entièrement avoirisée. Il n'est pas possible de créer un nouvel avoir.");
            return;
        }
        // Validation des observations (obligatoire)
        if (!formAvoir.observations || formAvoir.observations.trim() === '') {
            alert("Veuillez saisir des observations sur l'avoir. Ce champ est obligatoire.");
            return;
        }

        calculerMontants();

        // Récupérer le taux de précompte de la facture de référence
        let tauxPrecompte = parseFloat(getTauxPrecompte());

        // Récupérer le client_id depuis la facture de référence si non défini dans formAvoir
        let clientId = formAvoir.client_id;
        if (!clientId && detailsFacture.value) {
            const facture = detailsFacture.value as any;
            clientId = facture.client_id;
            console.log('client_id récupéré depuis la facture:', clientId);
        }

        // Préparer les données avec les lignes d'articles
        const factureType = (detailsFacture.value as any)?.type || factureSelectionneeCache.value?.type || 'vente_direct';
        const donneesAvoir: any = {
            date_avoir: formAvoir.date_avoir,
            client_id: clientId,
            facture_reference: formAvoir.facture_reference,
            facture_type: factureType,
            motif: formAvoir.motif,
            motif_specifique: (formAvoir as any).motif_specifique || null,
            montant_ht: formAvoir.montant_ht,
            montant_tva: formAvoir.montant_tva,
            montant_precompte: formAvoir.montant_precompte,
            montant_ttc: formAvoir.montant_ttc,
            observations: formAvoir.observations.trim(),
            lignes: [] as LigneAvoir[],
        };

        // Ajouter montant_avoir_direct si présent
        if ((formAvoir as any).montant_avoir_direct) {
            donneesAvoir.montant_avoir_direct = (formAvoir as any).montant_avoir_direct;
        }

        // Debug: Vérifier que client_id est bien présent
        console.log('Données avoir avant envoi:', {
            client_id: donneesAvoir.client_id,
            facture_reference: donneesAvoir.facture_reference,
            nombre_lignes: donneesAvoir.lignes.length,
            formAvoir_client_id: formAvoir.client_id,
            detailsFacture_client_id: (detailsFacture.value as any)?.client_id,
        });

        // Ajouter les articles selon le motif
        if (detailsFacture.value?.articles) {
            detailsFacture.value.articles.forEach((article) => {
                const quantiteAvoir = article.quantite_avoir || 0;

                // Pour les motifs "autre" et "remise_commerciale", inclure tous les articles même avec quantité 0
                // Pour les autres motifs, seulement les articles avec quantité > 0
                if (formAvoir.motif === 'autre' || formAvoir.motif === 'remise_commerciale' || quantiteAvoir > 0) {
                    let montantHT = 0;
                    let montantTVA = 0;

                    // Calculer les montants selon le motif
                    if (formAvoir.motif === 'erreur_facturation') {
                        const prixUnitaire =
                            (article as any).prix_unitaire_corrige !== undefined ? (article as any).prix_unitaire_corrige : article.prix_unitaire;
                        const tauxTVA = (article as any).taux_tva_corrige !== undefined ? (article as any).taux_tva_corrige : article.taux_tva;
                        montantHT = prixUnitaire * quantiteAvoir;
                        montantTVA = montantHT * (tauxTVA / 100);
                        console.log(
                            'Erreur facturation - Article:',
                            article.designation,
                            'Quantité:',
                            quantiteAvoir,
                            'Prix:',
                            prixUnitaire,
                            'MontantHT:',
                            montantHT,
                        );
                    } else if (formAvoir.motif === 'remise_commerciale') {
                        const pourcentageRemise = (article as any).pourcentage_remise || 0;
                        montantHT = (article.prix_unitaire * article.quantite * pourcentageRemise) / 100;
                        montantTVA = montantHT * (article.taux_tva / 100);
                        console.log('Remise commerciale - Article:', article.designation, 'Pourcentage:', pourcentageRemise, 'MontantHT:', montantHT);
                    } else if (formAvoir.motif === 'autre') {
                        // Pour autre, répartir le montant direct proportionnellement
                        const montantDirect = (formAvoir as any).montant_avoir_direct || 0;
                        if (montantDirect > 0 && detailsFacture.value?.articles) {
                            const totalHT = detailsFacture.value.articles.reduce((sum, art) => sum + art.montant_ht, 0);
                            if (totalHT > 0) {
                                const proportion = article.montant_ht / totalHT;
                                montantHT = montantDirect * proportion;
                                montantTVA = montantHT * (article.taux_tva / 100);
                            }
                        }
                    } else {
                        // Retour d'articles - utiliser la fonction de calcul qui tient compte du type (pack/pièce)
                        montantHT = calculerMontantHTLigne(article);
                        // Utiliser le taux TVA de la facture de référence si le taux de l'article n'est pas disponible
                        const tauxTVAArticle = parseFloat(article.taux_tva || getTauxTVA() || '0');
                        montantTVA = montantHT * (tauxTVAArticle / 100);
                    }

                    // Récupérer l'ID de l'article depuis l'objet article ou depuis article.article
                    const articleId = (article as any).article_id || (article as any).article?.id || article.id;

                    // Récupérer le taux TVA pour la ligne (utiliser celui de l'article ou celui de la facture)
                    const tauxTVALigne = parseFloat(article.taux_tva || getTauxTVA() || '0');

                    const ligneData: any = {
                        article_id: articleId,
                        quantite_avoir: quantiteAvoir,
                        prix_unitaire: article.prix_unitaire,
                        montant_ht: montantHT,
                        taux_tva: tauxTVALigne,
                        montant_tva: montantTVA,
                        taux_precompte: tauxPrecompte,
                        montant_precompte: montantHT * (tauxPrecompte / 100),
                    };

                    // Ajouter les champs selon le motif
                    if (formAvoir.motif === 'erreur_facturation') {
                        if ((article as any).prix_unitaire_corrige !== undefined) {
                            ligneData.prix_unitaire_corrige = (article as any).prix_unitaire_corrige;
                            console.log('Prix corrigé:', (article as any).prix_unitaire_corrige);
                        }
                        if ((article as any).taux_tva_corrige !== undefined) {
                            ligneData.taux_tva_corrige = (article as any).taux_tva_corrige;
                            console.log('TVA corrigée:', (article as any).taux_tva_corrige);
                        }
                    } else if (formAvoir.motif === 'remise_commerciale') {
                        if ((article as any).pourcentage_remise !== undefined) {
                            ligneData.pourcentage_remise = (article as any).pourcentage_remise;
                        }
                    } else if (formAvoir.motif === 'retour_article') {
                        ligneData.selectionne = article.selectionne;
                        // Ajouter les champs pour le type de retour (pack/pièce)
                        // IMPORTANT: Ne pas utiliser || 'piece' car cela masquerait une valeur undefined
                        // Vérifier explicitement si la valeur existe
                        if (article.type_saisie_retour !== undefined && article.type_saisie_retour !== null && article.type_saisie_retour !== '') {
                            ligneData.type_saisie_retour = article.type_saisie_retour;
                        } else {
                            ligneData.type_saisie_retour = 'piece'; // Valeur par défaut seulement si vraiment non défini
                        }

                        // Pour le multiplicateur, utiliser la valeur de l'article ou calculer selon le type
                        if (article.multiplicateur_retour !== undefined && article.multiplicateur_retour !== null) {
                            ligneData.multiplicateur_retour = article.multiplicateur_retour;
                        } else if (ligneData.type_saisie_retour === 'pack') {
                            // Si c'est un pack, utiliser le multiplicateur de l'article ou 24 par défaut
                            ligneData.multiplicateur_retour = article.multiplicateur || 24;
                        } else {
                            ligneData.multiplicateur_retour = 1; // Pour les pièces, multiplicateur = 1
                        }

                        console.log('Article avant envoi:', {
                            id: article.id,
                            type_saisie_retour: article.type_saisie_retour,
                            multiplicateur_retour: article.multiplicateur_retour,
                            quantite_avoir: quantiteAvoir,
                        });
                    }

                    donneesAvoir.lignes.push(ligneData);
                    console.log('Ligne ajoutée:', ligneData);
                }
            });
        }

        // Validation selon le motif
        if (donneesAvoir.lignes.length === 0) {
            alert('Veuillez sélectionner au moins un article');
            return;
        }

        // Note: client_id peut être null pour les ventes comptoir (vente directe sans client enregistré)
        // Le backend gérera ce cas automatiquement

        // Validation spécifique pour remise commerciale
        if (formAvoir.motif === 'remise_commerciale') {
            const aRemise = donneesAvoir.lignes.some((ligne: any) => ligne.pourcentage_remise > 0);
            if (!aRemise) {
                alert('Veuillez saisir au moins un pourcentage de remise > 0');
                return;
            }
        }

        console.log('Envoi des données avoir:', donneesAvoir);
        const response = modeEdition.value
            ? await axiosInstance.put(`/avoirs/${editionAvoirId}`, donneesAvoir)
            : await axiosInstance.post('/avoirs', donneesAvoir);
        alert(modeEdition.value ? 'Avoir modifié avec succès !' : 'Avoir créé avec succès!');
        await chargerDonnees();
        if (modeEdition.value) {
            window.location.href = getFullUrl('/facture-avoir');
        } else {
            ouvrirModalAvoir();
        }
    } catch (error: any) {
        console.error('Erreur lors de la création:', error);
        const messageErreur = error?.response?.data?.error || error?.message || "Erreur lors de la création de l'avoir";
        alert(messageErreur);
    }
};

const annulerAvoir = (avoir: any) => {
    avoirAAnnuler.value = avoir;
    motifAnnulation.value = '';
    modalAnnulationOuvert.value = true;
};

const confirmerAnnulation = async () => {
    if (!motifAnnulation.value.trim()) {
        alert("Veuillez saisir un motif d'annulation");
        return;
    }

    try {
        await axiosInstance.post(`/avoirs/${avoirAAnnuler.value.id}/annuler`, {
            motif_annulation: motifAnnulation.value,
        });
        await chargerDonnees();
        modalAnnulationOuvert.value = false;
        alert('Avoir annulé avec succès!');
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);
        alert("Erreur lors de l'annulation");
    }
};

// Fonction pour formater une date
const formaterDate = (date: string | null | undefined): string => {
    if (!date) return 'Non définie';
    try {
        const d = new Date(date);
        return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
    } catch {
        return date;
    }
};

// Fonction pour obtenir le label du motif
const getMotifLabel = (motif: string): string => {
    const labels: { [key: string]: string } = {
        retour_article: "🔄 Retour d'article",
        erreur_facturation: '❌ Erreur de facturation',
        remise_commerciale: '💰 Remise commerciale',
        autre: '📝 Autre',
    };
    return labels[motif] || motif;
};

const previsualiserAvoir = () => {
    if ((detailsFacture as any)?.facture_entièrement_avoirisee) {
        alert("Cette facture a déjà été entièrement avoirisée. Il n'est pas possible de créer un nouvel avoir.");
        return;
    }
    // Vérifier que les informations minimales sont présentes
    if (!formAvoir.date_avoir) {
        alert("Veuillez sélectionner une date d'avoir");
        return;
    }
    if (!formAvoir.facture_reference) {
        alert('Veuillez sélectionner une facture de référence');
        return;
    }
    if (!formAvoir.motif) {
        alert('Veuillez sélectionner un motif');
        return;
    }
    if (formAvoir.motif === 'retour_article' && articlesSelectionnes.length === 0) {
        alert('Veuillez sélectionner au moins un article à retourner');
        return;
    }
    // Validation des observations (obligatoire)
    if (!formAvoir.observations || formAvoir.observations.trim() === '') {
        alert("Veuillez saisir des observations sur l'avoir. Ce champ est obligatoire.");
        return;
    }

    // Ouvrir le modal de prévisualisation
    modalPreviewOuvert.value = true;
};

// Fonction pour déterminer le type de retour si non défini
const determinerTypeRetour = (ligne: any, factureDetails: any): { type: string; multiplicateur: number } => {
    // Si le type est déjà défini (même 'piece'), l'utiliser tel quel
    // Ne pas essayer de le déterminer si c'est déjà défini
    if (ligne.type_saisie_retour && (ligne.type_saisie_retour === 'piece' || ligne.type_saisie_retour === 'pack')) {
        return {
            type: ligne.type_saisie_retour,
            multiplicateur: parseFloat(ligne.multiplicateur_retour || (ligne.type_saisie_retour === 'pack' ? 24 : 1)),
        };
    }

    // Essayer de déterminer à partir de la facture de référence seulement si vraiment non défini
    if (factureDetails?.articles) {
        const articleFacture = factureDetails.articles.find((a: any) => a.id === ligne.article_id || a.article_id === ligne.article_id);

        if (articleFacture) {
            const prixPour = articleFacture.prix_pour || 'pack';
            const multiplicateur = parseFloat(articleFacture.multiplicateur || 24);

            // Si le prix unitaire de l'avoir correspond au prix par pack de la facture
            const prixUnitaireAvoir = parseFloat(ligne.prix_unitaire || 0);
            const prixUnitaireFacture = parseFloat(articleFacture.prix_unitaire || 0);

            // Si les prix sont très proches (tolérance de 0.01), c'est probablement un pack
            if (Math.abs(prixUnitaireAvoir - prixUnitaireFacture) < 0.01 && prixPour === 'pack') {
                return {
                    type: 'pack',
                    multiplicateur: multiplicateur,
                };
            }

            // Si le prix unitaire de l'avoir correspond au prix par pièce, c'est une pièce
            const prixParPiece = prixUnitaireFacture / (multiplicateur === 1 ? 24 : multiplicateur);
            if (Math.abs(prixUnitaireAvoir - prixParPiece) < 0.01) {
                return {
                    type: 'piece',
                    multiplicateur: 1,
                };
            }
        }
    }

    // Par défaut, considérer comme pièce
    return {
        type: 'piece',
        multiplicateur: 1,
    };
};

// Fonction pour obtenir le prix unitaire à afficher pour une ligne d'avoir dans le modal des détails
const getPrixUnitaireAfficheLigne = (ligne: any): string => {
    if (!ligne) return '0.00 FCFA';

    const prixUnitaire = parseFloat(ligne.prix_unitaire || 0);
    const typeRetour = ligne.type_saisie_retour || 'piece';
    const multiplicateur = parseFloat(ligne.multiplicateur_retour || 1);

    // Essayer de récupérer les informations de la facture pour déterminer le prix_pour
    const factureDetails = avoirADetails.value?.facture_details;
    let prixPour: string | null = null; // Ne pas utiliser de valeur par défaut
    let multiplicateurFacture = multiplicateur;
    let prixVenteHTFacture = prixUnitaire;

    if (factureDetails?.articles) {
        const articleFacture = factureDetails.articles.find((a: any) => a.id === ligne.article_id || a.article_id === ligne.article_id);
        if (articleFacture) {
            prixPour = articleFacture.prix_pour || null;
            multiplicateurFacture = parseFloat(articleFacture.multiplicateur || 24);
            prixVenteHTFacture = parseFloat(articleFacture.prix_vente_ht || articleFacture.prix_unitaire || prixUnitaire);
        }
    }

    // Si c'est un retour en pièce
    if (typeRetour === 'piece') {
        // Si le prix de la facture est explicitement par pack, diviser par le multiplicateur
        if (prixPour === 'pack' && multiplicateurFacture > 1) {
            const prixParPiece = prixVenteHTFacture / multiplicateurFacture;
            return `${prixParPiece.toFixed(2)} FCFA/pièce`;
        } else {
            // Si prix_pour est 'piece' ou non défini, le prix est déjà par pièce
            return `${prixVenteHTFacture.toFixed(2)} FCFA/pièce`;
        }
    } else if (typeRetour === 'pack') {
        // Si c'est un pack, retourner le prix par pack
        // Si le prix de la facture est par pièce, multiplier par le multiplicateur
        if (prixPour === 'piece' && multiplicateurFacture > 1) {
            const prixParPack = prixVenteHTFacture * multiplicateurFacture;
            return `${prixParPack.toFixed(2)} FCFA/pack`;
        } else {
            // Le prix est déjà par pack
            return `${prixVenteHTFacture.toFixed(2)} FCFA/pack`;
        }
    } else {
        // Par défaut, considérer que c'est déjà le prix par pièce
        return `${prixVenteHTFacture.toFixed(2)} FCFA/pièce`;
    }
};

const voirDetails = async (avoir: any) => {
    try {
        // Charger les détails complets de l'avoir depuis l'API
        const response = await axiosInstance.get(`/avoirs/${avoir.id}`);
        avoirADetails.value = response.data;

        console.log("Détails de l'avoir chargés:", avoirADetails.value);
        console.log('Montant TVA total:', avoirADetails.value.montant_tva);
        console.log('Lignes:', avoirADetails.value.lignes);

        // Charger les détails de la facture de référence si nécessaire
        if (avoirADetails.value.facture?.id) {
            try {
                const factureResponse = await axiosInstance.get(`/factures/${avoirADetails.value.facture.id}`);
                avoirADetails.value.facture_details = factureResponse.data;

                // Si les lignes n'ont pas de type_saisie_retour, essayer de le déterminer
                // MAIS seulement si vraiment NULL ou undefined (pas si c'est 'piece' car c'est une valeur valide)
                if (avoirADetails.value.lignes) {
                    avoirADetails.value.lignes.forEach((ligne: any) => {
                        // Ne déterminer le type que si type_saisie_retour est vraiment NULL ou undefined
                        // Si c'est 'piece' ou 'pack', c'est déjà une valeur valide, ne pas la changer
                        if (ligne.type_saisie_retour === null || ligne.type_saisie_retour === undefined || ligne.type_saisie_retour === '') {
                            const typeRetour = determinerTypeRetour(ligne, avoirADetails.value.facture_details);
                            ligne.type_saisie_retour = typeRetour.type;
                            ligne.multiplicateur_retour = typeRetour.multiplicateur;
                        }
                    });
                }
            } catch (error) {
                console.error('Erreur lors du chargement des détails de la facture:', error);
            }
        }
    } catch (error) {
        console.error("Erreur lors du chargement des détails de l'avoir:", error);
        // En cas d'erreur, utiliser les données de la liste
        avoirADetails.value = avoir;
    }

    modalDetailsOuvert.value = true;
};

const imprimerAvoir = (avoir: any) => {
    if (!avoir || !avoir.id) {
        console.error('Avoir invalide');
        alert('Erreur: Avoir invalide');
        return;
    }

    try {
        console.log('Imprimer avoir:', avoir);

        // Construire l'URL pour télécharger le PDF
        const url = getDownloadUrl(`/avoirs/${avoir.id}/pdf`);

        // Ouvrir le PDF dans un nouvel onglet
        window.open(url, '_blank');

        console.log('✅ PDF ouvert avec succès');
    } catch (error) {
        console.error("❌ Erreur lors de l'impression:", error);
        alert("Erreur lors de l'impression de l'avoir");
    }
};

const validerAvoir = async (avoir: any) => {
    try {
        // Charger les détails complets de l'avoir avec les lignes
        const response = await axiosInstance.get(`/avoirs/${avoir.id}`);
        avoirAValider.value = response.data;
        modalValidationOuvert.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        alert("Erreur lors du chargement des détails de l'avoir");
    }
};

const confirmerValidation = async () => {
    if (!avoirAValider.value) return;

    try {
        await axiosInstance.put(`/avoirs/${avoirAValider.value.id}/valider`);
        await chargerDonnees();
        modalValidationOuvert.value = false;
        avoirAValider.value = null;
        alert('Avoir validé avec succès!');
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        alert('Erreur lors de la validation');
    }
};

const chargerDonnees = async () => {
    try {
        // Charger les clients
        const clientsRes = await axiosInstance.get('/clients');
        clients.value = clientsRes.data || [];

        // Charger les avoirs
        const avoirsRes = await axiosInstance.get('/avoirs');
        console.log("Données reçues de l'API avoirs dans FactureAvoir:", avoirsRes.data);
        avoirs.value = avoirsRes.data.data || [];

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/avoirs/statistiques');
        Object.assign(stats, statsRes.data || {});
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        // Initialiser avec des valeurs par défaut en cas d'erreur
        clients.value = [];
        avoirs.value = [];
        Object.assign(stats, {
            total_avoirs: 0,
            avoirs_valides: 0,
            avoirs_en_attente: 0,
            montant_total: '0 FCFA',
        });
    }
};

// Watcher pour recalculer les montants quand le motif change
watch(
    () => formAvoir.motif,
    () => {
        if (detailsFacture.value?.articles) {
            // Initialiser les quantités d'avoir selon le motif
            if (formAvoir.motif === 'erreur_facturation') {
                detailsFacture.value.articles.forEach((article) => {
                    // Initialiser avec la quantité complète pour permettre la correction
                    article.quantite_avoir = article.quantite;
                    // Initialiser les valeurs de correction seulement si elles n'existent pas déjà
                    if ((article as any).prix_unitaire_corrige === undefined) {
                        (article as any).prix_unitaire_corrige = article.prix_unitaire;
                    }
                    if ((article as any).taux_tva_corrige === undefined) {
                        (article as any).taux_tva_corrige = parseFloat(getTauxTVA());
                    }
                });
            } else if (formAvoir.motif === 'retour_article') {
                // Réinitialiser les sélections pour le retour d'articles
                detailsFacture.value.articles.forEach((article) => {
                    article.selectionne = false;
                    article.quantite_avoir = 0;
                    (article as any).pourcentage_remise = 0;
                });
            } else if (formAvoir.motif === 'remise_commerciale') {
                // Initialiser les pourcentages de remise
                detailsFacture.value.articles.forEach((article) => {
                    (article as any).pourcentage_remise = 0;
                    article.quantite_avoir = 0;
                });
            } else if (formAvoir.motif === 'autre') {
                // Initialiser pour motif spécial
                (formAvoir as any).motif_specifique = '';
                (formAvoir as any).montant_avoir_direct = 0;
            }
            calculerMontants();
        }
    },
);

// Le client est rempli automatiquement quand une facture est sélectionnée
// Pas besoin de watch sur client_id car la recherche se fait par numéro de facture

// Chargement initial
onMounted(async () => {
    await chargerDonnees();
    if (modeEdition.value) {
        const { data: avoir } = await axiosInstance.get(`/avoirs/${editionAvoirId}`);
        formAvoir.date_avoir = String(avoir.date_avoir || '').slice(0, 10);
        formAvoir.client_id = avoir.client_id || '';
        formAvoir.facture_reference = avoir.facture_reference;
        formAvoir.motif = avoir.motif || '';
        formAvoir.observations = avoir.observations || '';
        factureSelectionneeCache.value = {
            id: avoir.facture_reference,
            type: avoir.facture_type === 'facture' ? 'convertie' : 'vente_direct',
            code_facture: avoir.facture?.code_facture || avoir.facture_convertie?.code_facture,
        };
        rechercheFacture.value = factureSelectionneeCache.value.code_facture || '';
        await chargerDetailsFacture();
        const lignesParArticle = new Map((avoir.lignes || []).map((ligne: any) => [Number(ligne.article_id), ligne]));
        detailsFacture.value?.articles?.forEach((article: any) => {
            const ligne = lignesParArticle.get(Number(article.id || article.article_id));
            if (!ligne) return;
            article.quantite_avoir = Number(ligne.quantite_avoir) || 0;
            article.prix_unitaire_corrige = ligne.prix_unitaire_corrige;
            article.taux_tva_corrige = ligne.taux_tva_corrige;
            article.pourcentage_remise = Number(ligne.pourcentage_remise) || 0;
            article.selectionne = Boolean(ligne.selectionne) || Number(ligne.quantite_avoir) > 0;
            article.type_saisie_retour = ligne.type_saisie_retour || 'piece';
            article.multiplicateur_retour = Number(ligne.multiplicateur_retour) || 1;
        });
        calculerMontants();
    }
});
</script>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}
</style>
