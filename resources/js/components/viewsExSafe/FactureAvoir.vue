<template>
    <div>
        <DocumentFormLayout
            :title="modeEdition ? 'Modifier l’avoir' : 'Nouvel avoir client'"
            eyebrow="Gestion commerciale · Avoirs"
            tone="rose"
            compact
        >
            <template #icon>
                <Receipt class="h-5 w-5" />
            </template>

            <template #actions>
                <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 ring-1 ring-rose-100">
                    {{ modeEdition ? 'Modification' : 'Brouillon' }}
                </span>
                <button
                    type="button"
                    @click="demanderReinitialisation"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    Réinitialiser
                </button>
            </template>

            <template #meta>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <Clock class="h-3.5 w-3.5 text-slate-400" />
                        {{ formaterDate(formAvoir.date_avoir) || 'Date non définie' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <FileText class="h-3.5 w-3.5 text-slate-400" />
                        {{ detailsFacture?.code_facture || 'Facture non sélectionnée' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Users class="h-3.5 w-3.5 text-slate-400" />
                        {{
                            (detailsFacture as any)?.client?.nom ||
                            (formAvoir.client_id ? getClientName(formAvoir.client_id) : 'Client non sélectionné')
                        }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <RotateCcw class="h-3.5 w-3.5 text-slate-400" />
                        {{ formAvoir.motif ? getMotifLabel(formAvoir.motif) : 'Motif non défini' }}
                    </span>
                </div>
            </template>

            <form id="avoir-form" @submit.prevent="previsualiserAvoir" class="space-y-4">
                <div
                    v-if="(detailsFacture as any)?.facture_entièrement_avoirisee"
                    class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3"
                >
                    <ShieldAlert class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" />
                    <div>
                        <p class="text-sm font-semibold text-rose-800">Facture entièrement avoirisée</p>
                        <p class="mt-0.5 text-xs leading-5 text-rose-700">
                            Cette facture a déjà été entièrement avoirisée. Il n’est pas possible de créer un nouvel avoir.
                        </p>
                    </div>
                </div>

                <FormSection compact title="Informations de base" tone="rose" step="1" overflow-visible class="relative z-20">
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Date avoir <span class="text-rose-500">*</span></label>
                            <input
                                type="date"
                                v-model="formAvoir.date_avoir"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Client</label>
                            <div v-if="formAvoir.client_id" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5">
                                <p class="text-[11px] font-semibold tracking-wide text-rose-600 uppercase">Client sélectionné</p>
                                <p class="mt-0.5 truncate text-sm font-bold text-rose-900">{{ getClientName(formAvoir.client_id) }}</p>
                            </div>
                            <div v-else class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-500">
                                Le client sera automatiquement sélectionné après le choix d’une facture.
                            </div>
                        </div>

                        <div class="relative">
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                <Search class="mr-1 inline h-4 w-4 text-slate-400" />
                                Facture de référence <span class="text-rose-500">*</span>
                            </label>
                            <input
                                ref="champFactureRef"
                                type="text"
                                v-model="rechercheFacture"
                                @input="rechercherFacturesDiffere"
                                @focus="afficherSuggestionsEtRechercher"
                                @blur="fermerSuggestions"
                                placeholder="Rechercher une facture…"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                            />

                            <Teleport to="body">
                                <div
                                    v-if="afficherSuggestions && suggestionsFactures.length > 0"
                                    :style="styleSuggestions"
                                    class="z-[9999] overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-2xl"
                                >
                                    <div
                                        v-for="facture in suggestionsFactures"
                                        :key="`${facture.type || 'convertie'}-${facture.id}`"
                                        @mousedown.prevent="selectionnerFacture(facture)"
                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                    >
                                        <div class="text-sm font-semibold text-slate-900">{{ facture.code_facture }}</div>
                                        <div class="mt-0.5 flex items-center justify-between gap-2 text-xs text-slate-500">
                                            <span>{{ formaterNombreAvoir(facture.total_ttc, 2) }} FCFA</span>
                                            <span>{{ new Date(facture.date_facture).toLocaleDateString() }}</span>
                                        </div>
                                    </div>
                                </div>
                            </Teleport>
                        </div>
                    </div>
                </FormSection>

                <FormSection compact title="Motif de l’avoir" tone="amber" step="2">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <button
                            type="button"
                            @click="formAvoir.motif = 'retour_article'"
                            :class="[
                                'rounded-xl border px-4 py-3 text-left transition',
                                formAvoir.motif === 'retour_article'
                                    ? 'border-rose-500 bg-rose-50 ring-2 ring-rose-100'
                                    : 'border-slate-200 bg-white hover:border-rose-300 hover:bg-rose-50/40',
                            ]"
                        >
                            <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                <RotateCcw class="h-4 w-4 text-rose-500" />
                                Retour d’article
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">Réintégration au stock</span>
                        </button>

                        <button
                            type="button"
                            @click="formAvoir.motif = 'erreur_facturation'"
                            :class="[
                                'rounded-xl border px-4 py-3 text-left transition',
                                formAvoir.motif === 'erreur_facturation'
                                    ? 'border-rose-500 bg-rose-50 ring-2 ring-rose-100'
                                    : 'border-slate-200 bg-white hover:border-rose-300 hover:bg-rose-50/40',
                            ]"
                        >
                            <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                <AlertTriangle class="h-4 w-4 text-amber-500" />
                                Erreur de facturation
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">Correction de prix ou TVA</span>
                        </button>

                        <button
                            type="button"
                            @click="formAvoir.motif = 'remise_commerciale'"
                            :class="[
                                'rounded-xl border px-4 py-3 text-left transition',
                                formAvoir.motif === 'remise_commerciale'
                                    ? 'border-rose-500 bg-rose-50 ring-2 ring-rose-100'
                                    : 'border-slate-200 bg-white hover:border-rose-300 hover:bg-rose-50/40',
                            ]"
                        >
                            <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                <Percent class="h-4 w-4 text-emerald-500" />
                                Remise commerciale
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">Geste commercial par article</span>
                        </button>

                        <button
                            type="button"
                            @click="formAvoir.motif = 'autre'"
                            :class="[
                                'rounded-xl border px-4 py-3 text-left transition',
                                formAvoir.motif === 'autre'
                                    ? 'border-rose-500 bg-rose-50 ring-2 ring-rose-100'
                                    : 'border-slate-200 bg-white hover:border-rose-300 hover:bg-rose-50/40',
                            ]"
                        >
                            <span class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                <FileText class="h-4 w-4 text-indigo-500" />
                                Autre motif
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">Montant libre et justification</span>
                        </button>
                    </div>
                </FormSection>

                <FormSection
                    compact
                    v-if="formAvoir.motif === 'retour_article' && detailsFacture && detailsFacture.articles"
                    title="Articles à retourner"
                    tone="emerald"
                    step="3"
                >
                    <template #actions>
                        <button
                            type="button"
                            @click="selectionnerTousArticles"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-medium text-emerald-700 transition hover:bg-emerald-100"
                        >
                            <Check class="h-3.5 w-3.5" />
                            Tout sélectionner
                        </button>
                        <button
                            type="button"
                            @click="deselectionnerTousArticles"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50"
                        >
                            <X class="h-3.5 w-3.5" />
                            Tout désélectionner
                        </button>
                    </template>

                    <div
                        v-if="articlesSelectionnes.length > 0"
                        class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800"
                    >
                        <span class="font-semibold">{{ articlesSelectionnes.length }}</span> article(s) sélectionné(s) pour retour.
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-slate-50 text-[11px] tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Article</th>
                                        <th class="px-4 py-3 font-semibold">Quantité</th>
                                        <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                        <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                        <th class="px-4 py-3 font-semibold">Quantité à retourner</th>
                                        <th class="px-4 py-3 font-semibold">Type retour</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="article in detailsFacture.articles"
                                        :key="article.id"
                                        :class="article.selectionne ? 'bg-emerald-50/60' : 'bg-white'"
                                    >
                                        <td class="px-4 py-3">
                                            <div class="flex items-start gap-3">
                                                <input
                                                    type="checkbox"
                                                    :checked="article.selectionne"
                                                    :disabled="getQuantiteMax(article) <= 0"
                                                    @change="toggleArticleSelection(article)"
                                                    :class="[
                                                        'mt-1 h-4 w-4 rounded text-emerald-600 focus:ring-emerald-500',
                                                        getQuantiteMax(article) <= 0 ? 'cursor-not-allowed opacity-60' : '',
                                                    ]"
                                                />
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-slate-900">{{ article.designation }}</p>
                                                    <p class="font-mono text-xs text-slate-500">{{ article.code_article }}</p>
                                                    <p
                                                        class="mt-0.5 text-[11px]"
                                                        :class="article.selectionne ? 'text-emerald-600' : 'text-slate-400'"
                                                    >
                                                        {{
                                                            article.selectionne
                                                                ? 'Sélectionné'
                                                                : getQuantiteMax(article) <= 0
                                                                  ? 'Plus de quantité avoirisable'
                                                                  : 'Cliquez pour sélectionner'
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            <div v-if="article.prix_pour === 'pack'">
                                                {{ formaterNombreAvoir(article.quantite) }} {{ conditionnementArticleLigne(article).conditionnement }}
                                                <span class="block text-[11px] text-slate-400">
                                                    {{
                                                        conversionConditionnement(
                                                            {
                                                                conditionnement: conditionnementArticleLigne(article).conditionnement,
                                                                conditionnement_libelle: conditionnementArticleLigne(article).libelle,
                                                            },
                                                            article.quantite,
                                                            article.multiplicateur,
                                                        )
                                                    }}
                                                </span>
                                            </div>
                                            <div v-else>{{ formaterNombreAvoir(article.quantite) }} pièce(s)</div>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ getPrixUnitaireAffiche(article) }} FCFA/{{
                                                article.type_saisie_retour === 'pack' ? conditionnementArticleLigne(article).conditionnement : 'pièce'
                                            }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-slate-800">
                                            <span v-if="article.quantite_avoir && article.selectionne">
                                                {{ formaterMontant(calculerMontantHTLigne(article)) }} FCFA
                                            </span>
                                            <span v-else>{{ formaterMontant(article.montant_ht) }} FCFA</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                type="number"
                                                v-model="article.quantite_avoir"
                                                :max="getQuantiteMax(article)"
                                                min="0"
                                                step="0.01"
                                                :disabled="getQuantiteMax(article) <= 0"
                                                :class="[
                                                    'w-24 rounded-lg border px-2.5 py-2 text-sm transition focus:ring-2 focus:outline-none',
                                                    getQuantiteMax(article) <= 0 ? 'cursor-not-allowed bg-slate-100 opacity-60' : '',
                                                    article.selectionne
                                                        ? 'border-emerald-400 bg-white focus:border-emerald-500 focus:ring-emerald-100'
                                                        : 'border-slate-300 bg-white focus:border-rose-400 focus:ring-rose-100',
                                                ]"
                                                @input="calculerMontants"
                                            />
                                            <div class="mt-1 text-[11px] text-slate-500">
                                                Max : {{ formaterNombreAvoir(getQuantiteMax(article), 2) }}
                                                {{
                                                    article.type_saisie_retour === 'piece'
                                                        ? 'pièces'
                                                        : conditionnementArticleLigne(article).conditionnement
                                                }}
                                            </div>
                                            <div
                                                v-if="
                                                    typeof article.quantite_restante_avoirisable === 'number' ||
                                                    (article.quantite_restante_avoirisable != null &&
                                                        !isNaN(parseFloat(article.quantite_restante_avoirisable)))
                                                "
                                                class="mt-1 text-[11px] text-amber-600"
                                            >
                                                Reste avoirisable : {{ formatQuantiteRestante(article) }}
                                            </div>
                                            <div
                                                v-if="
                                                    article.quantite_avoir && article.type_saisie_retour === 'pack' && article.multiplicateur_retour
                                                "
                                                class="mt-1 text-[11px] text-indigo-600"
                                            >
                                                {{
                                                    conversionConditionnement(
                                                        {
                                                            conditionnement: conditionnementArticleLigne(article).conditionnement,
                                                            conditionnement_libelle: conditionnementArticleLigne(article).libelle,
                                                        },
                                                        article.quantite_avoir,
                                                        article.multiplicateur_retour,
                                                    )
                                                }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <select
                                                v-model="article.type_saisie_retour"
                                                @change="onTypeSaisieChange(article)"
                                                :class="[
                                                    'w-full rounded-lg border px-2 py-1.5 text-xs transition focus:ring-2 focus:outline-none',
                                                    article.selectionne
                                                        ? 'border-emerald-400 bg-white focus:border-emerald-500 focus:ring-emerald-100'
                                                        : 'border-slate-300 bg-white focus:border-rose-400 focus:ring-rose-100',
                                                ]"
                                            >
                                                <option value="piece">{{ conditionnementArticleLigne(article).libelle }}</option>
                                                <option value="pack">{{ conditionnementArticleLigne(article).conditionnement }}</option>
                                            </select>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div v-if="articlesSelectionnes.length > 0" class="mt-5 overflow-hidden rounded-xl border border-slate-200">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-4 py-3">
                            <h3 class="text-sm font-semibold text-slate-900">Articles sélectionnés pour retour</h3>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                {{ articlesSelectionnes.length }} article(s)
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Article</th>
                                        <th class="px-4 py-3 font-semibold">Quantité originale</th>
                                        <th class="px-4 py-3 font-semibold">Quantité retournée</th>
                                        <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                        <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                        <th class="px-4 py-3 font-semibold">Type retour</th>
                                        <th class="px-4 py-3 font-semibold">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="article in articlesSelectionnes" :key="article.id">
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900">{{ article.designation }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ article.code_article }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            <div v-if="article.prix_pour === 'pack'">
                                                {{ formaterNombreAvoir(article.quantite) }} {{ conditionnementArticleLigne(article).conditionnement }}
                                            </div>
                                            <div v-else>{{ formaterNombreAvoir(article.quantite) }} pièce(s)</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                type="number"
                                                v-model="article.quantite_avoir"
                                                :max="getQuantiteMax(article)"
                                                min="0"
                                                step="0.01"
                                                class="w-24 rounded-lg border border-emerald-400 bg-white px-2.5 py-2 text-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                @input="calculerMontants"
                                            />
                                            <div class="mt-1 text-[11px] text-slate-500">
                                                Max : {{ formaterNombreAvoir(getQuantiteMax(article), 2) }}
                                                {{
                                                    article.type_saisie_retour === 'piece'
                                                        ? 'pièces'
                                                        : conditionnementArticleLigne(article).conditionnement
                                                }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ getPrixUnitaireAffiche(article) }} FCFA/{{
                                                article.type_saisie_retour === 'pack' ? conditionnementArticleLigne(article).conditionnement : 'pièce'
                                            }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-slate-800">
                                            {{ formaterMontant(calculerMontantHTLigne(article)) }} FCFA
                                        </td>
                                        <td class="px-4 py-3">
                                            <select
                                                v-model="article.type_saisie_retour"
                                                @change="onTypeSaisieChange(article)"
                                                class="w-full rounded-lg border border-emerald-400 bg-white px-2 py-1.5 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                            >
                                                <option value="piece">{{ conditionnementArticleLigne(article).libelle }}</option>
                                                <option value="pack">{{ conditionnementArticleLigne(article).conditionnement }}</option>
                                            </select>
                                        </td>
                                        <td class="px-4 py-3">
                                            <button
                                                type="button"
                                                @click="deselectionnerArticle(article)"
                                                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50"
                                            >
                                                <X class="h-3.5 w-3.5" />
                                                Retirer
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    compact
                    v-if="formAvoir.motif === 'erreur_facturation' && detailsFacture && detailsFacture.articles"
                    title="Articles à corriger"
                    tone="amber"
                    step="3"
                >
                    <template #actions>
                        <button
                            type="button"
                            @click="initialiserTauxTVA"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-700 transition hover:bg-amber-100"
                        >
                            <Percent class="h-3.5 w-3.5" />
                            Initialiser TVA
                        </button>
                    </template>

                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-slate-50 text-[11px] tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Article</th>
                                        <th class="px-4 py-3 font-semibold">Quantité</th>
                                        <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                        <th class="px-4 py-3 font-semibold">Taux TVA</th>
                                        <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                        <th class="px-4 py-3 font-semibold">Prix corrigé</th>
                                        <th class="px-4 py-3 font-semibold">TVA corrigée</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="article in detailsFacture.articles" :key="article.id">
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900">{{ article.designation }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ article.code_article }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ formaterNombreAvoir(article.quantite) }} {{ uniteFacturee(article) }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ formaterNombreAvoir(article.prix_unitaire) }} FCFA/{{ uniteFacturee(article) }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">{{ formaterNombreAvoir(article.taux_tva) }}%</td>
                                        <td class="px-4 py-3 text-right text-slate-700">{{ formaterNombreAvoir(article.montant_ht) }} FCFA</td>
                                        <td class="px-4 py-3">
                                            <input
                                                type="number"
                                                v-model="(article as any).prix_unitaire_corrige"
                                                min="0"
                                                step="0.01"
                                                class="w-24 rounded-lg border border-amber-300 bg-white px-2.5 py-2 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                                @input="calculerMontants"
                                            />
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                type="number"
                                                v-model="(article as any).taux_tva_corrige"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                class="w-24 rounded-lg border border-amber-300 bg-white px-2.5 py-2 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                                @input="calculerMontants"
                                            />
                                            <div class="mt-1 text-[11px] text-amber-600">
                                                {{ formaterNombreAvoir((article as any).taux_tva_corrige || 0, 2) }}%
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    compact
                    v-if="formAvoir.motif === 'remise_commerciale' && detailsFacture && detailsFacture.articles"
                    title="Articles pour remise commerciale"
                    tone="emerald"
                    step="3"
                >
                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-slate-50 text-[11px] tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Article</th>
                                        <th class="px-4 py-3 font-semibold">Quantité (fixe)</th>
                                        <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                        <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                        <th class="px-4 py-3 font-semibold">% Remise</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="article in detailsFacture.articles" :key="article.id">
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900">{{ article.designation || `Article #${article.id}` }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ article.code_article || 'Code non défini' }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-slate-500">
                                            {{ formaterNombreAvoir(article.quantite) }} {{ uniteFacturee(article) }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ formaterNombreAvoir(article.prix_unitaire) }} FCFA/{{ uniteFacturee(article) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-slate-700">{{ formaterNombreAvoir(article.montant_ht) }} FCFA</td>
                                        <td class="px-4 py-3">
                                            <input
                                                type="number"
                                                v-model="(article as any).pourcentage_remise"
                                                :max="100"
                                                min="0"
                                                step="0.01"
                                                placeholder="0"
                                                class="w-28 rounded-lg border border-emerald-300 bg-white px-2.5 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                @input="calculerMontants"
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    compact
                    v-if="formAvoir.motif === 'autre' && detailsFacture && detailsFacture.articles"
                    title="Motif spécial"
                    tone="indigo"
                    step="3"
                >
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                <MessageSquare class="mr-1 inline h-4 w-4 text-slate-400" />
                                Motif spécifique
                            </label>
                            <textarea
                                v-model="(formAvoir as any).motif_specifique"
                                rows="4"
                                placeholder="Ex : Ristourne exceptionnelle, compensation pour retard de livraison, bonification client fidèle…"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                            ></textarea>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                <Banknote class="mr-1 inline h-4 w-4 text-slate-400" />
                                Montant de l’avoir (FCFA)
                            </label>
                            <input
                                type="number"
                                v-model="(formAvoir as any).montant_avoir_direct"
                                min="0"
                                step="0.01"
                                placeholder="0"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-right text-lg font-semibold shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                @input="calculerMontants"
                            />
                        </div>
                    </div>

                    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200">
                        <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                            <h3 class="text-sm font-semibold text-slate-900">Articles de la facture (référence)</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Article</th>
                                        <th class="px-4 py-3 font-semibold">Quantité</th>
                                        <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                        <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="article in detailsFacture.articles" :key="article.id">
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900">{{ article.designation }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ article.code_article }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ formaterNombreAvoir(article.quantite) }} {{ uniteFacturee(article) }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ formaterNombreAvoir(article.prix_unitaire) }} FCFA/{{ uniteFacturee(article) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-slate-700">{{ formaterNombreAvoir(article.montant_ht) }} FCFA</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </FormSection>

                <FormSection compact title="Montants de l’avoir" tone="indigo" step="4">
                    <div v-if="detailsFacture" class="mb-5 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="mb-3 flex items-center gap-2">
                            <FileText class="h-4 w-4 text-slate-400" />
                            <h3 class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Facture de référence</h3>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                                <p class="text-[11px] font-medium text-slate-500">Code facture</p>
                                <p class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ detailsFacture.code_facture }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                                <p class="text-[11px] font-medium text-slate-500">Total HT</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">
                                    {{
                                        formaterMontant(
                                            parseNumber((detailsFacture as any).montant_ht_valeur) ||
                                                parseNumber((detailsFacture as any).montant_ht) ||
                                                parseNumber((detailsFacture as any).total_ht) ||
                                                0,
                                        )
                                    }}
                                    FCFA
                                </p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                                <p class="text-[11px] font-medium text-slate-500">Taux TVA</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ getTauxTVA() }}%</p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                                <p class="text-[11px] font-medium text-slate-500">Total TTC</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">
                                    {{
                                        formaterMontant(
                                            parseNumber((detailsFacture as any).montant_ttc_valeur) ||
                                                parseNumber((detailsFacture as any).montant_ttc) ||
                                                parseNumber((detailsFacture as any).total_ttc) ||
                                                0,
                                        )
                                    }}
                                    FCFA
                                </p>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.5">
                                <p class="text-[11px] font-medium text-slate-500">Taux précompte</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ getTauxPrecompte() }}%</p>
                            </div>
                            <div
                                v-if="
                                    (detailsFacture as any).montant_ttc_deja_avoirise != null ||
                                    (detailsFacture as any).montant_ttc_restant_avoirisable != null
                                "
                                class="grid grid-cols-2 gap-3"
                            >
                                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5">
                                    <p class="text-[11px] font-medium text-amber-700">Déjà avoirisé</p>
                                    <p class="mt-0.5 text-sm font-bold text-amber-800">
                                        {{ formaterMontant((detailsFacture as any).montant_ttc_deja_avoirise ?? 0) }} FCFA
                                    </p>
                                </div>
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5">
                                    <p class="text-[11px] font-medium text-emerald-700">Reste avoirisable</p>
                                    <p class="mt-0.5 text-sm font-bold text-emerald-800">
                                        {{ formaterMontant((detailsFacture as any).montant_ttc_restant_avoirisable ?? 0) }} FCFA
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            <p class="text-[11px] font-medium text-slate-500">Montant HT</p>
                            <p class="mt-1 text-lg font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_ht) }} FCFA</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            <p class="text-[11px] font-medium text-slate-500">Montant TVA ({{ getTauxTVA() }}%)</p>
                            <p class="mt-1 text-lg font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_tva) }} FCFA</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                            <p class="text-[11px] font-medium text-slate-500">Montant précompte ({{ getTauxPrecompte() }}%)</p>
                            <p class="mt-1 text-lg font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_precompte) }} FCFA</p>
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
                            <p class="text-[11px] font-medium text-rose-600">Montant TTC</p>
                            <p class="mt-1 text-lg font-bold text-rose-700">{{ formaterMontant(formAvoir.montant_ttc) }} FCFA</p>
                        </div>
                    </div>
                </FormSection>

                <FormSection compact title="Observations" tone="slate" step="5">
                    <label class="mb-1 block text-xs font-medium text-slate-700"> Observations <span class="text-rose-500">*</span> </label>
                    <textarea
                        v-model="formAvoir.observations"
                        required
                        rows="4"
                        placeholder="Observations sur l’avoir… (obligatoire)"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                    ></textarea>
                </FormSection>
            </form>

            <template #summary>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
                        <p class="text-[11px] font-medium text-slate-500">Total avoirs</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ stats.total_avoirs }}</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-3 shadow-sm">
                        <p class="text-[11px] font-medium text-emerald-600">Validés</p>
                        <p class="mt-1 text-xl font-bold text-emerald-700">{{ stats.avoirs_valides }}</p>
                    </div>
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3 shadow-sm">
                        <p class="text-[11px] font-medium text-amber-600">En attente</p>
                        <p class="mt-1 text-xl font-bold text-amber-700">{{ stats.avoirs_en_attente }}</p>
                    </div>
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-3 shadow-sm">
                        <p class="text-[11px] font-medium text-rose-600">Montant total</p>
                        <p class="mt-1 truncate text-sm font-bold text-rose-700">{{ formaterNombreAvoir(stats.montantTTC ?? 0, 2) }} FCFA</p>
                    </div>
                </div>

                <SummaryPanel title="Avoir en cours">
                    <template #actions>
                        <Calculator class="h-4 w-4 text-slate-400" />
                    </template>

                    <SummaryRow label="Date" :value="formaterDate(formAvoir.date_avoir) || 'Non définie'" />
                    <SummaryRow
                        label="Client"
                        :value="
                            (detailsFacture as any)?.client?.nom || (formAvoir.client_id ? getClientName(formAvoir.client_id) : 'Non sélectionné')
                        "
                        :tone="formAvoir.client_id ? 'success' : 'warning'"
                    />
                    <SummaryRow
                        label="Facture"
                        :value="detailsFacture?.code_facture || 'Non sélectionnée'"
                        :tone="detailsFacture ? 'success' : 'warning'"
                    />
                    <SummaryRow label="Motif" :value="formAvoir.motif ? getMotifLabel(formAvoir.motif) : 'Non défini'" />
                    <SummaryRow
                        v-if="formAvoir.motif === 'retour_article'"
                        label="Articles retournés"
                        :value="`${articlesSelectionnes.length} ligne(s)`"
                    />

                    <template #footer>
                        <dl class="space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Total HT</dt>
                                <dd class="font-semibold text-slate-800">{{ formaterMontant(formAvoir.montant_ht) }} FCFA</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">TVA ({{ getTauxTVA() }}%)</dt>
                                <dd class="font-semibold text-slate-800">{{ formaterMontant(formAvoir.montant_tva) }} FCFA</dd>
                            </div>
                            <div v-if="parseNumber(formAvoir.montant_precompte) > 0" class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Précompte ({{ getTauxPrecompte() }}%)</dt>
                                <dd class="font-semibold text-slate-800">{{ formaterMontant(formAvoir.montant_precompte) }} FCFA</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-3">
                                <dt class="text-base font-bold text-slate-900">Total TTC</dt>
                                <dd class="text-lg font-bold text-rose-600">{{ formaterMontant(formAvoir.montant_ttc) }} FCFA</dd>
                            </div>
                        </dl>
                    </template>
                </SummaryPanel>

                <div
                    v-if="(detailsFacture as any)?.facture_entièrement_avoirisee"
                    class="flex items-start gap-2 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700"
                >
                    <ShieldAlert class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>Facture entièrement avoirisée : la création d’un nouvel avoir est bloquée.</p>
                </div>
            </template>

            <template #footer>
                <button
                    type="button"
                    @click="modeEdition ? retourListeAvoirs() : demanderReinitialisation()"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <X class="h-4 w-4" />
                    {{ modeEdition ? 'Annuler et retourner' : 'Réinitialiser' }}
                </button>
                <button
                    type="button"
                    @click="previsualiserAvoir"
                    :disabled="!!(detailsFacture as any)?.facture_entièrement_avoirisee"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Eye class="h-4 w-4" />
                    Prévisualiser
                </button>
                <button
                    type="submit"
                    form="avoir-form"
                    :disabled="!!(detailsFacture as any)?.facture_entièrement_avoirisee"
                    class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    <Save class="h-4 w-4" />
                    {{ modeEdition ? 'Enregistrer les modifications' : 'Créer l’avoir' }}
                </button>
            </template>
        </DocumentFormLayout>

        <div class="mx-auto w-full max-w-[1600px] px-4 pb-8 lg:px-8">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600 ring-1 ring-slate-200 ring-inset"
                        >
                            <FileText class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Avoirs récents</h2>
                        </div>
                    </div>
                </header>

                <div class="grid grid-cols-1 gap-4 border-b border-slate-100 px-5 py-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Recherche</label>
                        <div class="relative">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                type="text"
                                v-model="filtres.recherche"
                                placeholder="Code avoir, client…"
                                class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-3.5 pl-9 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Statut</label>
                        <select
                            v-model="filtres.statut"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="valide">Validé</option>
                            <option value="en_attente">En attente</option>
                            <option value="annule">Annulé</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Date début</label>
                        <input
                            type="date"
                            v-model="filtres.date_debut"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Date fin</label>
                        <input
                            type="date"
                            v-model="filtres.date_fin"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Code avoir</th>
                                <th class="px-5 py-3 font-semibold">Client</th>
                                <th class="px-5 py-3 font-semibold">Date</th>
                                <th class="px-5 py-3 font-semibold">Motif</th>
                                <th class="px-5 py-3 text-right font-semibold">Montant</th>
                                <th class="px-5 py-3 font-semibold">Statut</th>
                                <th class="px-5 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="(avoir, index) in avoirsValides" :key="index" class="transition hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-slate-900">{{ avoir?.code_avoir || avoir?.numero_avoir || 'Code non défini' }}</p>
                                    <p class="text-xs text-slate-500">{{ avoir?.facture?.code_facture || 'Facture non définie' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-700">{{ avoir?.client?.nom || avoir?.client_nom || 'Client inconnu' }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ new Date(avoir?.date_avoir).toLocaleDateString() }}</td>
                                <td class="px-5 py-3">
                                    <span :class="getMotifClass(avoir?.motif)" class="rounded-full px-2.5 py-1 text-xs font-medium">
                                        {{ getMotifLabel(avoir?.motif) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-800">
                                    {{ formaterNombreAvoir(avoir?.montant_ttc, 2) }} FCFA
                                </td>
                                <td class="px-5 py-3">
                                    <span :class="getStatutClass(avoir?.statut)" class="rounded-full px-2.5 py-1 text-xs font-medium">
                                        {{ avoir?.statut }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button
                                            @click="voirDetails(avoir)"
                                            class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                                            title="Voir les détails"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </button>
                                        <button
                                            @click="imprimerAvoir(avoir)"
                                            class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                                            title="Imprimer"
                                        >
                                            <Printer class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="avoir.statut === 'en_attente' && hasPermission('validate.avoirs')"
                                            @click="validerAvoir(avoir)"
                                            class="rounded-lg p-2 text-emerald-600 transition hover:bg-emerald-50"
                                            title="Valider"
                                        >
                                            <Check class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="avoir.statut === 'en_attente'"
                                            @click="annulerAvoir(avoir)"
                                            class="rounded-lg p-2 text-rose-600 transition hover:bg-rose-50"
                                            title="Annuler"
                                        >
                                            <X class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="avoirsValides.length === 0">
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">Aucun avoir enregistré pour le moment.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    class="flex flex-col gap-2 border-t border-slate-100 px-5 py-3 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>Affichage de {{ pageAvoirs.from ?? 0 }} à {{ pageAvoirs.to ?? 0 }} sur {{ pageAvoirs.total }} avoir(s)</div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="pagePrecedenteAvoirs"
                            :disabled="pageAvoirs.current_page === 1"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium transition hover:bg-slate-50 disabled:opacity-40"
                        >
                            ‹ Précédent
                        </button>
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700">
                            {{ pageAvoirs.current_page }} / {{ pageAvoirs.last_page }}
                        </span>
                        <button
                            type="button"
                            @click="pageSuivanteAvoirs"
                            :disabled="pageAvoirs.current_page === pageAvoirs.last_page"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium transition hover:bg-slate-50 disabled:opacity-40"
                        >
                            Suivant ›
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div
                v-if="showResetConfirm"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
                @click.self="showResetConfirm = false"
            >
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-semibold text-slate-900">Réinitialiser le formulaire ?</h3>
                    <p class="mt-2 text-sm text-slate-600">Toutes les saisies non enregistrées seront perdues.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                            @click="showResetConfirm = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
                            @click="confirmerReinitialisation"
                        >
                            Réinitialiser
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="modalAnnulationOuvert"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 px-4"
                @click.self="modalAnnulationOuvert = false"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Avoir</p>
                            <h3 class="mt-0.5 text-lg font-bold text-slate-900">Annuler l’avoir</h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ avoirAAnnuler?.code_avoir || avoirAAnnuler?.numero_avoir || 'Code non défini' }}
                            </p>
                        </div>
                        <button
                            @click="modalAnnulationOuvert = false"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="p-6">
                        <p class="text-sm text-slate-600">Voulez-vous vraiment annuler cet avoir ? Cette action est définitive.</p>
                        <label class="mt-4 mb-1 block text-xs font-medium text-slate-700">Motif d’annulation</label>
                        <textarea
                            v-model="motifAnnulation"
                            rows="3"
                            placeholder="Motif d’annulation…"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                        <button
                            @click="modalAnnulationOuvert = false"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-100"
                        >
                            Annuler
                        </button>
                        <button
                            @click="confirmerAnnulation"
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700"
                        >
                            <Check class="h-4 w-4" />
                            Confirmer
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="modalDetailsOuvert"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 px-4 py-6"
                @click.self="modalDetailsOuvert = false"
            >
                <div class="max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Avoir</p>
                            <h3 class="mt-0.5 text-xl font-bold text-slate-900">Détails de l’avoir</h3>
                        </div>
                        <button
                            @click="modalDetailsOuvert = false"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div v-if="avoirADetails" class="space-y-4 p-5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Code avoir</p>
                                <p class="mt-0.5 font-mono text-sm font-bold text-slate-900">
                                    {{ avoirADetails.code_avoir || avoirADetails.numero_avoir || 'N/A' }}
                                </p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Date</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ new Date(avoirADetails.date_avoir).toLocaleDateString() }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Client</p>
                                <p class="mt-0.5 truncate text-sm font-bold text-slate-900">
                                    {{ avoirADetails.client?.nom || avoirADetails.client_nom || 'Client inconnu' }}
                                </p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Statut</p>
                                <span
                                    :class="getStatutClass(avoirADetails.statut)"
                                    class="mt-1 inline-block rounded-full px-2.5 py-1 text-xs font-medium"
                                >
                                    {{ avoirADetails.statut }}
                                </span>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200">
                            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                <h4 class="text-sm font-semibold text-slate-900">Facture de référence</h4>
                            </div>
                            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-3">
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Code facture</p>
                                    <p class="mt-0.5 font-mono text-sm font-bold text-slate-900">
                                        {{ avoirADetails.facture_details?.code_facture || avoirADetails.facture?.code_facture || 'N/A' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Date facture</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">
                                        {{ avoirADetails.facture_details?.date_facture || avoirADetails.facture?.date_facture || 'N/A' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Montant TTC</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">
                                        {{
                                            formaterNombreAvoir(
                                                avoirADetails.facture_details?.montant_ttc ??
                                                    avoirADetails.facture_details?.total_ttc ??
                                                    avoirADetails.facture?.total_ttc ??
                                                    0,
                                                2,
                                            )
                                        }}
                                        FCFA
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200">
                            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                <h4 class="text-sm font-semibold text-slate-900">Détails de l’avoir</h4>
                            </div>
                            <div class="grid grid-cols-2 gap-4 p-4 lg:grid-cols-4">
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Motif</p>
                                    <span
                                        :class="getMotifClass(avoirADetails.motif)"
                                        class="mt-1 inline-block rounded-full px-2.5 py-1 text-xs font-medium"
                                    >
                                        {{ getMotifLabel(avoirADetails.motif) }}
                                    </span>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Montant HT</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterNombreAvoir(avoirADetails.montant_ht, 2) }} FCFA</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">TVA</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">
                                        {{ formaterNombreAvoir(avoirADetails.montant_tva, 2) }} FCFA
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Précompte</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">
                                        {{ formaterNombreAvoir(avoirADetails.montant_precompte ?? 0, 2) }} FCFA
                                    </p>
                                </div>
                            </div>
                            <div class="border-t border-slate-100 px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm font-semibold text-slate-700">Total TTC</span>
                                    <span class="text-lg font-bold text-rose-600">{{ formaterNombreAvoir(avoirADetails.montant_ttc, 2) }} FCFA</span>
                                </div>
                            </div>
                            <div v-if="avoirADetails.observations" class="border-t border-slate-100 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Observations</p>
                                <p class="mt-1 text-sm text-slate-700">{{ avoirADetails.observations }}</p>
                            </div>
                        </div>

                        <div
                            v-if="avoirADetails.lignes && avoirADetails.lignes.length > 0"
                            class="overflow-hidden rounded-xl border border-slate-200"
                        >
                            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                <h4 class="text-sm font-semibold text-slate-900">Articles de l’avoir</h4>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-left text-sm">
                                    <thead class="bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                        <tr>
                                            <th class="px-4 py-3 font-semibold">Article</th>
                                            <th class="px-4 py-3 font-semibold">Quantité</th>
                                            <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                            <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                            <th class="px-4 py-3 text-right font-semibold">TVA</th>
                                            <th class="px-4 py-3 text-right font-semibold">Précompte</th>
                                            <th class="px-4 py-3 text-right font-semibold">Total TTC</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="ligne in avoirADetails.lignes" :key="ligne.id">
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-slate-900">{{ ligne.article?.nom }}</p>
                                                <p class="font-mono text-xs text-slate-500">{{ ligne.article?.code }}</p>
                                            </td>
                                            <td class="px-4 py-3 text-slate-700">
                                                {{ formaterNombreAvoir(Number(ligne.quantite_avoir)) }}
                                                {{
                                                    ligne.type_saisie_retour === 'pack'
                                                        ? conditionnementArticleLigne(ligne).conditionnement
                                                        : 'pièce(s)'
                                                }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-700">{{ getPrixUnitaireAfficheLigne(ligne) }}</td>
                                            <td class="px-4 py-3 text-right text-slate-700">
                                                {{ formaterNombreAvoir(parseFloat(ligne.montant_ht || 0), 2) }} FCFA
                                            </td>
                                            <td class="px-4 py-3 text-right text-slate-700">
                                                {{ formaterNombreAvoir(calculerMontantTVALigne(ligne), 2) }} FCFA
                                            </td>
                                            <td class="px-4 py-3 text-right text-slate-700">
                                                {{ formaterNombreAvoir(calculerMontantPrecompteLigne(ligne), 2) }} FCFA
                                            </td>
                                            <td class="px-4 py-3 text-right font-semibold text-slate-900">
                                                {{ formaterNombreAvoir(calculerMontantTTCLigne(ligne), 2) }} FCFA
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div v-if="avoirADetails.motif_annulation" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
                            <p class="text-[11px] font-semibold tracking-wide text-rose-600 uppercase">Annulation</p>
                            <p class="mt-1 text-sm text-rose-800">{{ avoirADetails.motif_annulation }}</p>
                        </div>
                    </div>

                    <div class="sticky bottom-0 flex justify-end border-t border-slate-200 bg-white/95 px-6 py-4 backdrop-blur">
                        <button
                            @click="modalDetailsOuvert = false"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="modalPreviewOuvert"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 px-4 py-6"
                @click.self="modalPreviewOuvert = false"
            >
                <div class="max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Validation</p>
                            <h3 class="mt-0.5 text-xl font-bold text-slate-900">Prévisualisation de l’avoir</h3>
                        </div>
                        <button
                            @click="modalPreviewOuvert = false"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="space-y-4 p-5">
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium text-rose-700">Avoir du {{ formaterDate(formAvoir.date_avoir) }}</p>
                                    <p class="mt-0.5 text-sm font-bold text-rose-900">
                                        {{ (detailsFacture as any)?.client?.nom || getClientName(formAvoir.client_id) || 'Client non sélectionné' }}
                                    </p>
                                </div>
                                <span :class="getMotifClass(formAvoir.motif)" class="rounded-full px-3 py-1 text-xs font-medium">
                                    {{ getMotifLabel(formAvoir.motif) }}
                                </span>
                            </div>
                        </div>

                        <div v-if="detailsFacture" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Facture</p>
                                <p class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ detailsFacture.code_facture }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Date facture</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterDate(detailsFacture.date_facture) }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Total facture TTC</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">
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

                        <div class="rounded-xl border border-slate-200">
                            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                <h4 class="text-sm font-semibold text-slate-900">Détails de l’avoir</h4>
                            </div>
                            <div class="grid grid-cols-2 gap-4 p-4 lg:grid-cols-4">
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Montant HT</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_ht) }} FCFA</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">TVA</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_tva) }} FCFA</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Précompte</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_precompte) }} FCFA</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Total TTC</p>
                                    <p class="mt-0.5 text-sm font-bold text-rose-600">{{ formaterMontant(formAvoir.montant_ttc) }} FCFA</p>
                                </div>
                            </div>
                            <div v-if="formAvoir.observations" class="border-t border-slate-100 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Observations</p>
                                <p class="mt-1 text-sm text-slate-700">{{ formAvoir.observations }}</p>
                            </div>
                        </div>

                        <div v-if="articlesSelectionnes.length > 0" class="overflow-hidden rounded-xl border border-slate-200">
                            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                <h4 class="text-sm font-semibold text-slate-900">Articles à retourner ({{ articlesSelectionnes.length }})</h4>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-left text-sm">
                                    <thead class="bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                        <tr>
                                            <th class="px-4 py-3 font-semibold">Article</th>
                                            <th class="px-4 py-3 font-semibold">Quantité originale</th>
                                            <th class="px-4 py-3 font-semibold">Quantité retournée</th>
                                            <th class="px-4 py-3 font-semibold">Type retour</th>
                                            <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                            <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="article in articlesSelectionnes" :key="article.id">
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-slate-900">{{ article.designation || article.nom }}</p>
                                                <p class="font-mono text-xs text-slate-500">{{ article.code_article || article.code }}</p>
                                            </td>
                                            <td class="px-4 py-3 text-slate-700">
                                                <div v-if="article.prix_pour === 'pack'">
                                                    {{ formaterNombreAvoir(article.quantite) }}
                                                    {{ conditionnementArticleLigne(article).conditionnement }}
                                                </div>
                                                <div v-else>{{ formaterNombreAvoir(article.quantite) }} pièce(s)</div>
                                            </td>
                                            <td class="px-4 py-3 text-slate-700">
                                                {{ formaterNombreAvoir(article.quantite_avoir) }}
                                                {{
                                                    article.type_saisie_retour === 'pack'
                                                        ? conditionnementArticleLigne(article).conditionnement
                                                        : 'pièce(s)'
                                                }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <span
                                                    class="rounded-full px-2 py-1 text-xs font-medium"
                                                    :class="
                                                        article.type_saisie_retour === 'pack'
                                                            ? 'bg-indigo-100 text-indigo-800'
                                                            : 'bg-emerald-100 text-emerald-800'
                                                    "
                                                >
                                                    {{
                                                        article.type_saisie_retour === 'pack'
                                                            ? conditionnementArticleLigne(article).conditionnement
                                                            : 'Pièce'
                                                    }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-slate-700">
                                                {{ getPrixUnitaireAffiche(article) }} FCFA/{{
                                                    article.type_saisie_retour === 'pack'
                                                        ? conditionnementArticleLigne(article).conditionnement
                                                        : 'pièce'
                                                }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-semibold text-slate-900">
                                                {{ formaterMontant(calculerMontantHTLigne(article)) }} FCFA
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="sticky bottom-0 flex flex-wrap justify-end gap-3 border-t border-slate-200 bg-white/95 px-6 py-4 backdrop-blur">
                        <button
                            @click="modalPreviewOuvert = false"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                        <button
                            @click="
                                modalPreviewOuvert = false;
                                creerAvoir();
                            "
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700"
                        >
                            <Save class="h-4 w-4" />
                            {{ modeEdition ? 'Enregistrer les modifications' : 'Créer l’avoir' }}
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="modalValidationOuvert"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 px-4 py-6"
                @click.self="modalValidationOuvert = false"
            >
                <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Validation</p>
                            <h3 class="mt-0.5 text-xl font-bold text-slate-900">Confirmer la validation</h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ avoirAValider?.code_avoir || avoirAValider?.numero_avoir }}
                            </p>
                        </div>
                        <button
                            @click="modalValidationOuvert = false"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="space-y-4 p-5">
                        <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                            <p>
                                Cette action est irréversible.
                                <span v-if="avoirAValider?.motif === 'retour_article'" class="mt-1 block">
                                    Les articles retournés seront automatiquement ajoutés au stock.
                                </span>
                            </p>
                        </div>

                        <div v-if="avoirAValider" class="space-y-4">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                    <p class="text-[11px] font-medium text-slate-500">Client</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">
                                        {{ avoirAValider.client?.nom || avoirAValider.client_nom || 'N/A' }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                    <p class="text-[11px] font-medium text-slate-500">Facture de référence</p>
                                    <p class="mt-0.5 font-mono text-sm font-bold text-slate-900">
                                        {{ avoirAValider.facture?.code_facture || 'N/A' }}
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                    <p class="text-[11px] font-medium text-slate-500">Motif</p>
                                    <span
                                        :class="getMotifClass(avoirAValider.motif)"
                                        class="mt-1 inline-block rounded-full px-2.5 py-1 text-xs font-medium"
                                    >
                                        {{ getMotifLabel(avoirAValider.motif) }}
                                    </span>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                    <p class="text-[11px] font-medium text-slate-500">Statut actuel</p>
                                    <span
                                        :class="getStatutClass(avoirAValider.statut)"
                                        class="mt-1 inline-block rounded-full px-2.5 py-1 text-xs font-medium"
                                    >
                                        {{ avoirAValider.statut }}
                                    </span>
                                </div>
                            </div>

                            <div
                                v-if="avoirAValider.lignes && avoirAValider.lignes.length > 0"
                                class="overflow-hidden rounded-xl border border-slate-200"
                            >
                                <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                    <h4 class="text-sm font-semibold text-slate-900">Articles concernés ({{ avoirAValider.lignes.length }})</h4>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-left text-sm">
                                        <thead class="bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                            <tr>
                                                <th class="px-4 py-3 font-semibold">Article</th>
                                                <th class="px-4 py-3 font-semibold">Quantité</th>
                                                <th class="px-4 py-3 font-semibold">Prix unitaire</th>
                                                <th class="px-4 py-3 text-right font-semibold">Montant HT</th>
                                                <th class="px-4 py-3 text-right font-semibold">TVA</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 bg-white">
                                            <tr v-for="ligne in avoirAValider.lignes" :key="ligne.id">
                                                <td class="px-4 py-3">
                                                    <p class="font-semibold text-slate-900">
                                                        {{ ligne.article?.nom || ligne.article?.designation || 'N/A' }}
                                                    </p>
                                                    <p class="font-mono text-xs text-slate-500">
                                                        {{ ligne.article?.code || ligne.article?.code_article || '' }}
                                                    </p>
                                                </td>
                                                <td class="px-4 py-3 text-slate-700">
                                                    {{ formaterNombreAvoir(Number(ligne.quantite_avoir)) }}
                                                    {{
                                                        ligne.type_saisie_retour === 'pack'
                                                            ? conditionnementArticleLigne(ligne).conditionnement
                                                            : 'pièce(s)'
                                                    }}
                                                </td>
                                                <td class="px-4 py-3 text-slate-700">{{ getPrixUnitaireAfficheLigne(ligne) }}</td>
                                                <td class="px-4 py-3 text-right text-slate-700">
                                                    {{ formaterNombreAvoir(parseFloat(ligne.montant_ht || 0), 2) }} FCFA
                                                </td>
                                                <td class="px-4 py-3 text-right text-slate-700">
                                                    {{ formaterNombreAvoir(parseFloat(ligne.taux_tva || 0), 2) }}%
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200">
                                <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                    <h4 class="text-sm font-semibold text-slate-900">Récapitulatif des montants</h4>
                                </div>
                                <div class="space-y-2 p-4 text-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-slate-500">Montant HT</span>
                                        <span class="font-semibold text-slate-800">{{ formaterMontant(avoirAValider.montant_ht) }} FCFA</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-slate-500">Montant TVA</span>
                                        <span class="font-semibold text-slate-800">{{ formaterMontant(avoirAValider.montant_tva) }} FCFA</span>
                                    </div>
                                    <div
                                        v-if="avoirAValider.montant_precompte && parseFloat(avoirAValider.montant_precompte) > 0"
                                        class="flex items-center justify-between gap-3"
                                    >
                                        <span class="text-slate-500">Précompte</span>
                                        <span class="font-semibold text-slate-800">{{ formaterMontant(avoirAValider.montant_precompte) }} FCFA</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-2">
                                        <span class="text-base font-bold text-slate-900">Montant TTC</span>
                                        <span class="text-lg font-bold text-rose-600">{{ formaterMontant(avoirAValider.montant_ttc) }} FCFA</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="avoirAValider.observations" class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                <p class="text-[11px] font-medium text-slate-500">Observations</p>
                                <p class="mt-1 text-sm text-slate-700">{{ avoirAValider.observations }}</p>
                            </div>

                            <div
                                v-if="avoirAValider.motif === 'retour_article'"
                                class="flex items-start gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs text-indigo-700"
                            >
                                <Package class="mt-0.5 h-4 w-4 shrink-0" />
                                <p>Les articles retournés seront automatiquement ajoutés au stock lors de la validation.</p>
                            </div>
                        </div>
                    </div>

                    <div class="sticky bottom-0 flex flex-wrap justify-end gap-3 border-t border-slate-200 bg-white/95 px-6 py-4 backdrop-blur">
                        <button
                            @click="modalValidationOuvert = false"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Annuler
                        </button>
                        <button
                            @click="confirmerValidation"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            <Check class="h-4 w-4" />
                            Confirmer la validation
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import DocumentFormLayout from '@/components/shared/DocumentFormLayout.vue';
import FormSection from '@/components/shared/FormSection.vue';
import SummaryPanel from '@/components/shared/SummaryPanel.vue';
import SummaryRow from '@/components/shared/SummaryRow.vue';
import { conditionnementAvoir, formaterNombreAvoir, prixUnitaireAvoir } from '@/lib/avoirUnits';
import axiosInstance from '@/lib/axios';
import { conversionConditionnement } from '@/lib/conditionnement';
import { getDownloadUrl, getFullUrl } from '@/utils/url';
import {
    AlertTriangle,
    Banknote,
    Calculator,
    Check,
    Clock,
    Eye,
    FileText,
    MessageSquare,
    Package,
    Percent,
    Printer,
    Receipt,
    RotateCcw,
    Save,
    Search,
    ShieldAlert,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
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
const showResetConfirm = ref(false);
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

        if (montantHTTotal > 0 && montantTVATotal > 0) {
            // Calculer proportionnellement
            const proportion = montantHT / montantHTTotal;
            const result = montantTVATotal * proportion;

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
const champFactureRef = ref<HTMLInputElement | null>(null);
const styleSuggestions = ref<Record<string, string>>({});
const clientSelectionneNom = ref('');

const mettreAJourPositionSuggestions = () => {
    const champ = champFactureRef.value;
    if (!champ) return;

    const rect = champ.getBoundingClientRect();
    const hauteurMax = 240;
    const ouvrirAuDessus = window.innerHeight - rect.bottom < hauteurMax + 16 && rect.top > hauteurMax;

    styleSuggestions.value = {
        position: 'fixed',
        left: `${rect.left}px`,
        width: `${rect.width}px`,
        top: ouvrirAuDessus ? `${Math.max(8, rect.top - hauteurMax - 4)}px` : `${rect.bottom + 4}px`,
        maxHeight: `${hauteurMax}px`,
    };
};

const pageAvoirs = reactive({
    current_page: 1,
    last_page: 1,
    total: 0,
    from: null as number | null,
    to: null as number | null,
    per_page: 10,
});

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
    montantTTC: 0,
});

// Formulaire
const formAvoir = reactive({
    date_avoir: '',
    client_id: '',
    client_uuid: null,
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

const demanderReinitialisation = () => {
    showResetConfirm.value = true;
};

const confirmerReinitialisation = () => {
    showResetConfirm.value = false;
    ouvrirModalAvoir();
    window.$toast?.success('Formulaire réinitialisé.');
};

const ouvrirModalAvoir = () => {
    // Réinitialiser le formulaire
    Object.assign(formAvoir, {
        date_avoir: new Date().toISOString().split('T')[0],
        client_id: '',
        client_uuid: null,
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
let timerRechercheFacture: ReturnType<typeof setTimeout> | null = null;
let derniereRechercheFacture = '';
let numeroRequeteFacture = 0;

const rechercherFactures = async () => {
    const query = rechercheFacture.value.trim();

    // Si la recherche est vide, ne rien afficher
    if (query.length < 1) {
        suggestionsFactures.value = [];
        afficherSuggestions.value = false;
        return;
    }

    if (query === derniereRechercheFacture && suggestionsFactures.value.length > 0) {
        afficherSuggestions.value = true;
        await nextTick();
        mettreAJourPositionSuggestions();
        return;
    }

    const numeroRequete = ++numeroRequeteFacture;

    // Toujours utiliser la recherche globale par numéro de facture
    // Le client sera rempli automatiquement quand une facture est sélectionnée
    try {
        const response = await axiosInstance.get(`/factures/recherche?q=${encodeURIComponent(query)}`);

        // Ignorer une réponse obsolète (frappe rapide)
        if (numeroRequete !== numeroRequeteFacture) return;

        derniereRechercheFacture = query;
        suggestionsFactures.value = response.data || [];
        afficherSuggestions.value = suggestionsFactures.value.length > 0;
        await nextTick();
        mettreAJourPositionSuggestions();
    } catch (error) {
        if (numeroRequete !== numeroRequeteFacture) return;
        console.error('Erreur lors de la recherche de factures:', error);
        suggestionsFactures.value = [];
    }
};

const rechercherFacturesDiffere = () => {
    if (timerRechercheFacture) {
        clearTimeout(timerRechercheFacture);
    }
    timerRechercheFacture = setTimeout(() => {
        rechercherFactures();
    }, 300);
};

// Fonction de sélection d'une facture
const selectionnerFacture = async (facture: any) => {
    if (timerRechercheFacture) {
        clearTimeout(timerRechercheFacture);
        timerRechercheFacture = null;
    }

    // Stocker la facture sélectionnée pour pouvoir accéder à son type
    factureSelectionneeCache.value = facture;
    clientSelectionneNom.value = facture.client_nom || facture.acheteur || '';

    formAvoir.facture_reference = facture.id;
    // Le client est rempli automatiquement depuis la facture
    formAvoir.client_id = facture.client_id;
    rechercheFacture.value = facture.code_facture;
    derniereRechercheFacture = facture.code_facture;
    afficherSuggestions.value = false;
    suggestionsFactures.value = [];

    // Charger les détails de la facture
    await chargerDetailsFacture();
};

// Fonction pour afficher les suggestions et rechercher
const afficherSuggestionsEtRechercher = async () => {
    await nextTick();
    mettreAJourPositionSuggestions();

    // Rechercher uniquement si il y a du texte dans le champ
    if (rechercheFacture.value.trim().length > 0) {
        await rechercherFactures();
    } else {
        afficherSuggestions.value = true;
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
    if (client) return `${client.nom} - ${client.code}`;
    return clientSelectionneNom.value || 'Client inconnu';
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
    return formaterNombreAvoir(valeur, 2);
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
            return String(Number(tauxMoyen.toFixed(1)));
        }
    }

    // Priorité 4: Calculer le taux à partir des montants de la facture
    const montantHT = parseFloat(facture.montant_ht_valeur || facture.montant_ht || 0);
    const montantTVA = parseFloat(facture.montant_tva_valeur || facture.montant_tva || 0);

    if (montantHT > 0 && montantTVA > 0) {
        const taux = (montantTVA / montantHT) * 100;
        if (!isNaN(taux)) {
            return String(Number(taux.toFixed(1)));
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
            return String(Number(taux.toFixed(1)));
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
        // Utiliser la facture en cache ou chercher dans les suggestions
        const factureSelectionnee =
            factureSelectionneeCache.value || suggestionsFactures.value.find((f: any) => f.id === formAvoir.facture_reference);
        const typeFacture = factureSelectionnee?.type || null;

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

        const response = await axiosInstance.get(url);
        detailsFacture.value = response.data;

        // Debug: Afficher la structure des données

        if (response.data.client) {
        }
        if (response.data.articles && response.data.articles.length > 0) {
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
    if (!article) return '0';

    const prixUnitaireFacture = parseFloat(article.prix_vente_ht || article.prix_unitaire || 0);
    const typeRetour = article.type_saisie_retour || 'piece';
    let prixPour = article.prix_pour || article.type_unite;

    // Normaliser prix_pour (insensible à la casse)
    if (prixPour) {
        prixPour = String(prixPour).toLowerCase().trim();
    }

    const multiplicateur = multiplicateurArticleLigne(article);

    prixPour = prixPour === 'piece' ? 'piece' : 'pack';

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

    return formaterNombreAvoir(prixUnitaire, 2);
};

// Fonction pour obtenir le prix unitaire par pièce
const getPrixUnitairePiece = (article: any): number => {
    if (!article) return 0;

    const prixUnitaireFacture = parseFloat(article.prix_vente_ht || article.prix_unitaire || 0);
    const prixPour = article.prix_pour || 'pack';
    const multiplicateur = multiplicateurArticleLigne(article);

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
    const multiplicateur = multiplicateurArticleLigne(article);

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
    const multiplicateur = multiplicateurArticleLigne(article);
    if (typeRetour === 'pack') {
        return `${formaterNombreAvoir(qtePieces / multiplicateur)} ${conditionnementArticleLigne(article).conditionnement}`;
    }
    return formaterNombreAvoir(qtePieces) + ' pièce(s)';
};

// Fonction pour calculer le montant HT selon le type de retour
const calculerMontantHTLigne = (article: any): number => {
    if (!article) return 0;

    const quantiteAvoir = parseFloat(article.quantite_avoir || 0);
    if (quantiteAvoir === 0) return 0;

    const typeRetour = article.type_saisie_retour || 'piece';
    const prixUnitaireFacture = parseFloat(article.prix_vente_ht || article.prix_unitaire || 0);
    const prixPour = article.prix_pour || 'pack';
    const multiplicateur = multiplicateurArticleLigne(article);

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
const conditionnementArticleLigne = conditionnementAvoir;
const uniteFacturee = (article: any): string =>
    article.prix_pour === 'piece' ? conditionnementArticleLigne(article).libelle : conditionnementArticleLigne(article).conditionnement;

const multiplicateurArticleLigne = (article: any): number => {
    const multiplicateurEnregistre = Number(article?.multiplicateur || article?.multiplicateur_retour);

    return multiplicateurEnregistre >= 1 ? multiplicateurEnregistre : conditionnementArticleLigne(article).multiplicateur;
};

const initialiserTypeSaisieRetour = (article: any) => {
    if (!article.type_saisie_retour) {
        article.type_saisie_retour = (article.prix_pour || article.type_unite) === 'piece' ? 'piece' : 'pack';
    }
    article.multiplicateur_retour = article.type_saisie_retour === 'pack' ? multiplicateurArticleLigne(article) : 1;
};

// Fonction pour gérer le changement de type de saisie
const onTypeSaisieChange = (article: any) => {
    article.multiplicateur_retour = article.type_saisie_retour === 'pack' ? multiplicateurArticleLigne(article) : 1;

    article.quantite_avoir = Math.min(Number(article.quantite_avoir) || 0, getQuantiteMax(article));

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
            article.quantite_avoir = qteMax;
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
            article.quantite_avoir = maxQte;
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
        window.$toast?.success(`Taux TVA initialisé à ${tauxTVAReference}% pour tous les articles`);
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

            if (quantiteAvoir > 0) {
                const montantLigne = prixUnitaire * quantiteAvoir;
                const tvaLigne = montantLigne * (tauxTVAArticle / 100);
                const precompteLigne = montantLigne * (tauxPrecompte / 100);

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
            window.$toast?.warning("Cette facture a déjà été entièrement avoirisée. Il n'est pas possible de créer un nouvel avoir.");
            return;
        }
        // Validation des observations (obligatoire)
        if (!formAvoir.observations || formAvoir.observations.trim() === '') {
            window.$toast?.warning("Veuillez saisir des observations sur l'avoir. Ce champ est obligatoire.");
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
        }

        // Préparer les données avec les lignes d'articles
        const factureType = (detailsFacture.value as any)?.type || factureSelectionneeCache.value?.type || 'vente_direct';
        const donneesAvoir: any = {
            date_avoir: formAvoir.date_avoir,
            client_id: clientId,
            client_uuid: (detailsFacture.value as any)?.client_uuid ?? window.$uuid?.uuidForId(clients.value, clientId) ?? null,
            facture_uuid:
                (detailsFacture.value as any)?.uuid ??
                facturesClient.value.find((facture) => String(facture?.id) === String(formAvoir.facture_reference))?.uuid ??
                null,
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
                    } else if (formAvoir.motif === 'remise_commerciale') {
                        const pourcentageRemise = (article as any).pourcentage_remise || 0;
                        montantHT = (article.prix_unitaire * article.quantite * pourcentageRemise) / 100;
                        montantTVA = montantHT * (article.taux_tva / 100);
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
                        article_uuid:
                            (article as any).article_uuid ??
                            (article as any).article?.uuid ??
                            window.$uuid?.uuidForId((detailsFacture.value as any)?.articles, articleId) ??
                            null,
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
                        }
                        if ((article as any).taux_tva_corrige !== undefined) {
                            ligneData.taux_tva_corrige = (article as any).taux_tva_corrige;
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
                            ligneData.multiplicateur_retour = multiplicateurArticleLigne(article);
                        } else {
                            ligneData.multiplicateur_retour = 1; // Pour les pièces, multiplicateur = 1
                        }
                    }

                    donneesAvoir.lignes.push(ligneData);
                }
            });
        }

        // Validation selon le motif
        if (donneesAvoir.lignes.length === 0) {
            window.$toast?.warning('Veuillez sélectionner au moins un article');
            return;
        }

        // Note: client_id peut être null pour les ventes comptoir (vente directe sans client enregistré)
        // Le backend gérera ce cas automatiquement

        // Validation spécifique pour remise commerciale
        if (formAvoir.motif === 'remise_commerciale') {
            const aRemise = donneesAvoir.lignes.some((ligne: any) => ligne.pourcentage_remise > 0);
            if (!aRemise) {
                window.$toast?.warning('Veuillez saisir au moins un pourcentage de remise > 0');
                return;
            }
        }

        const response = modeEdition.value
            ? await axiosInstance.put(`/avoirs/${editionAvoirId}`, donneesAvoir)
            : await axiosInstance.post('/avoirs', donneesAvoir);
        window.$toast?.success(modeEdition.value ? 'Avoir modifié avec succès !' : 'Avoir créé avec succès !');
        await chargerDonnees();
        if (modeEdition.value) {
            window.location.href = getFullUrl('/facture-avoir');
        } else {
            ouvrirModalAvoir();
        }
    } catch (error: any) {
        console.error('Erreur lors de la création:', error);
        const messageErreur = error?.response?.data?.error || error?.message || "Erreur lors de la création de l'avoir";
        window.$toast?.error(messageErreur);
    }
};

const annulerAvoir = (avoir: any) => {
    avoirAAnnuler.value = avoir;
    motifAnnulation.value = '';
    modalAnnulationOuvert.value = true;
};

const confirmerAnnulation = async () => {
    if (!motifAnnulation.value.trim()) {
        window.$toast?.warning("Veuillez saisir un motif d'annulation");
        return;
    }

    try {
        await axiosInstance.post(`/avoirs/${avoirAAnnuler.value.id}/annuler`, {
            motif_annulation: motifAnnulation.value,
        });
        await chargerDonnees();
        modalAnnulationOuvert.value = false;
        window.$toast?.success('Avoir annulé avec succès !');
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);
        window.$toast?.error("Erreur lors de l'annulation");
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
        window.$toast?.warning("Cette facture a déjà été entièrement avoirisée. Il n'est pas possible de créer un nouvel avoir.");
        return;
    }
    // Vérifier que les informations minimales sont présentes
    if (!formAvoir.date_avoir) {
        window.$toast?.warning("Veuillez sélectionner une date d'avoir");
        return;
    }
    if (!formAvoir.facture_reference) {
        window.$toast?.warning('Veuillez sélectionner une facture de référence');
        return;
    }
    if (!formAvoir.motif) {
        window.$toast?.warning('Veuillez sélectionner un motif');
        return;
    }
    if (formAvoir.motif === 'retour_article' && articlesSelectionnes.length === 0) {
        window.$toast?.warning('Veuillez sélectionner au moins un article à retourner');
        return;
    }
    // Validation des observations (obligatoire)
    if (!formAvoir.observations || formAvoir.observations.trim() === '') {
        window.$toast?.warning("Veuillez saisir des observations sur l'avoir. Ce champ est obligatoire.");
        return;
    }

    // Ouvrir le modal de prévisualisation
    modalPreviewOuvert.value = true;
};

// Fonction pour obtenir le prix unitaire à afficher pour une ligne d'avoir dans le modal des détails
const getPrixUnitaireAfficheLigne = (ligne: any): string => {
    if (!ligne) return '0 FCFA';
    const unite = ligne.type_saisie_retour === 'pack' ? conditionnementArticleLigne(ligne).conditionnement : 'pièce';
    return `${formaterNombreAvoir(prixUnitaireAvoir(ligne), 2)} FCFA/${unite}`;
};

const voirDetails = async (avoir: any) => {
    try {
        // Charger les détails complets de l'avoir depuis l'API
        const response = await axiosInstance.get(`/avoirs/${avoir.id}`);
        avoirADetails.value = response.data;
        if (avoirADetails.value.facture_type === 'facture') avoirADetails.value.facture = avoirADetails.value.facture_convertie;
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
        window.$toast?.error('Erreur : avoir invalide');
        return;
    }

    try {
        // Construire l'URL pour télécharger le PDF
        const url = getDownloadUrl(`/avoirs/${avoir.id}/pdf`);

        // Ouvrir le PDF dans un nouvel onglet
        window.open(url, '_blank');
    } catch (error) {
        console.error("❌ Erreur lors de l'impression:", error);
        window.$toast?.error("Erreur lors de l'impression de l'avoir");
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
        window.$toast?.error("Erreur lors du chargement des détails de l'avoir");
    }
};

const confirmerValidation = async () => {
    if (!avoirAValider.value) return;

    try {
        await axiosInstance.put(`/avoirs/${avoirAValider.value.id}/valider`);
        await chargerDonnees();
        modalValidationOuvert.value = false;
        avoirAValider.value = null;
        window.$toast?.success('Avoir validé avec succès !');
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        window.$toast?.error('Erreur lors de la validation');
    }
};

let derniereRequeteAvoirs = 0;

const chargerAvoirs = async () => {
    const identifiantRequete = ++derniereRequeteAvoirs;

    try {
        const params: Record<string, string | number> = {
            page: pageAvoirs.current_page,
            per_page: pageAvoirs.per_page,
        };

        if (filtres.recherche.trim()) params.recherche = filtres.recherche.trim();
        if (filtres.statut) params.statut = filtres.statut;
        if (filtres.date_debut) params.dateDebut = filtres.date_debut;
        if (filtres.date_fin) params.dateFin = filtres.date_fin;

        const { data } = await axiosInstance.get('/avoirs', { params });

        if (identifiantRequete !== derniereRequeteAvoirs) {
            return;
        }

        avoirs.value = Array.isArray(data?.data) ? data.data : [];
        Object.assign(pageAvoirs, {
            current_page: data?.pagination?.current_page ?? 1,
            last_page: data?.pagination?.last_page ?? 1,
            total: data?.pagination?.total ?? 0,
            from: data?.pagination?.from ?? null,
            to: data?.pagination?.to ?? null,
        });
    } catch (error) {
        if (identifiantRequete !== derniereRequeteAvoirs) {
            return;
        }
        console.error('Erreur lors du chargement des avoirs:', error);
        avoirs.value = [];
    }
};

const chargerStatistiques = async () => {
    try {
        const { data } = await axiosInstance.get('/avoirs/statistiques');
        Object.assign(stats, {
            total_avoirs: data?.total_avoirs ?? data?.totalAvoirs ?? 0,
            avoirs_valides: data?.avoirs_valides ?? data?.valides ?? 0,
            avoirs_en_attente: data?.avoirs_en_attente ?? data?.enAttente ?? 0,
            montantTTC: Number(data?.montantTTC ?? data?.montantTotal ?? 0),
        });
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques des avoirs:', error);
    }
};

const chargerDonnees = async () => {
    pageAvoirs.current_page = 1;

    const [clientsRes] = await Promise.allSettled([
        axiosInstance.get('/clients', { params: { compact: 1 } }),
        chargerStatistiques(),
        chargerAvoirs(),
    ]);

    if (clientsRes.status === 'fulfilled') {
        clients.value = clientsRes.value.data || [];
    } else {
        console.error('Erreur lors du chargement des clients:', clientsRes.reason);
        clients.value = [];
    }
};

const pagePrecedenteAvoirs = () => {
    if (pageAvoirs.current_page > 1) {
        pageAvoirs.current_page--;
        chargerAvoirs();
    }
};

const pageSuivanteAvoirs = () => {
    if (pageAvoirs.current_page < pageAvoirs.last_page) {
        pageAvoirs.current_page++;
        chargerAvoirs();
    }
};

let timerFiltresAvoirs: ReturnType<typeof setTimeout> | null = null;
watch(
    () => [filtres.recherche, filtres.statut, filtres.date_debut, filtres.date_fin],
    () => {
        pageAvoirs.current_page = 1;
        if (timerFiltresAvoirs) clearTimeout(timerFiltresAvoirs);
        timerFiltresAvoirs = setTimeout(() => {
            chargerAvoirs();
        }, 300);
    },
);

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
    window.addEventListener('scroll', mettreAJourPositionSuggestions, true);
    window.addEventListener('resize', mettreAJourPositionSuggestions);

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
            if (ligne.conditionnement) article.conditionnement = ligne.conditionnement;
            if (ligne.conditionnement_libelle) article.conditionnement_libelle = ligne.conditionnement_libelle;
            if (ligne.type_saisie_retour === 'pack') article.multiplicateur = Number(ligne.multiplicateur_retour) || article.multiplicateur;
        });
        calculerMontants();
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', mettreAJourPositionSuggestions, true);
    window.removeEventListener('resize', mettreAJourPositionSuggestions);

    if (timerRechercheFacture) clearTimeout(timerRechercheFacture);
    if (timerFiltresAvoirs) clearTimeout(timerFiltresAvoirs);
});
</script>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}
</style>
