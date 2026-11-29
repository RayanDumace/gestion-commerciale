<template>
    <div>
        <DocumentFormLayout
            :title="isEditMode ? 'Modifier la facture de vente directe' : 'Nouvelle facture de vente directe'"
            eyebrow="Gestion commerciale · Ventes"
            tone="blue"
            compact
        >
            <template #icon>
                <FileText class="h-5 w-5" />
            </template>

            <template #actions>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-100">
                    {{ isEditMode ? 'Modification' : 'Brouillon' }}
                </span>
                <button
                    type="button"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                    @click="demanderReinitialisation"
                >
                    Réinitialiser
                </button>
            </template>

            <template #meta>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <FileText class="h-3.5 w-3.5 text-slate-400" />
                        <span class="font-mono font-semibold text-slate-700">{{ numeroFacture }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Calculator class="h-3.5 w-3.5 text-slate-400" />
                        {{ dateActuelle }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Users class="h-3.5 w-3.5 text-slate-400" />
                        {{ clientSelectionne?.nom || form.client_detail || 'Client non sélectionné' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Boxes class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.articles.length }} ligne(s)
                    </span>
                </div>
            </template>

            <div
                v-if="isLoading"
                class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white py-16 shadow-sm"
            >
                <div class="h-9 w-9 animate-spin rounded-full border-2 border-blue-100 border-b-blue-600"></div>
                <span class="text-sm text-slate-500">Chargement des données…</span>
            </div>

            <template v-else>
                <FormSection title="Informations client" tone="blue" step="1" overflow-visible compact class="relative z-50">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-700">Type de client</label>
                        <div class="flex shrink-0 items-center gap-2">
                            <button
                                type="button"
                                @click="
                                    form.client_type = 'client';
                                    onClientTypeChange();
                                "
                                :class="[
                                    'flex items-center justify-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium transition',
                                    form.client_type === 'client'
                                        ? 'border-blue-500 bg-blue-50 text-blue-700'
                                        : 'border-slate-200 bg-white text-slate-600 hover:border-blue-300',
                                ]"
                            >
                                <Users class="h-4 w-4" />
                                Client enregistré
                            </button>
                            <button
                                type="button"
                                @click="
                                    form.client_type = 'comptoir';
                                    onClientTypeChange();
                                "
                                :class="[
                                    'flex items-center justify-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium transition',
                                    form.client_type === 'comptoir'
                                        ? 'border-blue-500 bg-blue-50 text-blue-700'
                                        : 'border-slate-200 bg-white text-slate-600 hover:border-blue-300',
                                ]"
                            >
                                <FileText class="h-4 w-4" />
                                Client comptoir
                            </button>
                        </div>

                        <div
                            v-if="form.client_type === 'client'"
                            class="relative flex min-w-[240px] flex-1 flex-wrap items-center gap-2"
                            style="z-index: 50"
                        >
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-700">
                                <Search class="mr-1 inline h-4 w-4 text-slate-400" />Client enregistré <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="rechercheClient"
                                @input="rechercherClients"
                                @focus="
                                    showClientSuggestions = true;
                                    rechercherClients();
                                "
                                @blur="masquerSuggestionsClient"
                                type="text"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                placeholder="Rechercher un client…"
                            />

                            <div
                                v-if="clientSelectionne && !showClientSuggestions"
                                class="mt-1.5 flex w-full items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5"
                            >
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <Check class="h-4 w-4 shrink-0 text-emerald-600" />
                                    <span class="truncate text-xs font-semibold text-emerald-800">{{ clientSelectionne.nom }}</span>
                                </div>
                                <button
                                    type="button"
                                    @click="clearClientSelection"
                                    class="shrink-0 text-[11px] font-medium text-rose-600 hover:underline"
                                >
                                    Changer
                                </button>
                            </div>

                            <div
                                v-if="showClientSuggestions && clientSuggestions.length > 0"
                                class="absolute top-full left-0 z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-2xl"
                            >
                                <div
                                    v-for="client in clientSuggestions"
                                    :key="client.id"
                                    @mousedown="selectionnerClient(client)"
                                    class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-blue-50"
                                >
                                    <div class="font-semibold text-slate-900">{{ client.nom }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        <span class="rounded bg-slate-100 px-2 py-0.5">{{ client.code }}</span>
                                        <span v-if="client.taux_tva" class="rounded bg-blue-50 px-2 py-0.5 font-medium text-blue-700">
                                            TVA :
                                            {{
                                                typeof client.taux_tva === 'object' && client.taux_tva !== null
                                                    ? client.taux_tva.taux_tva
                                                    : client.taux_tva
                                            }}%
                                        </span>
                                        <span v-if="client.taux_precompte" class="rounded bg-indigo-50 px-2 py-0.5 font-medium text-indigo-700">
                                            Précompte :
                                            {{
                                                typeof client.taux_precompte === 'object' && client.taux_precompte !== null
                                                    ? client.taux_precompte.taux_precompte
                                                    : client.taux_precompte
                                            }}%
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="flex min-w-[260px] flex-1 items-center gap-2">
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-700">
                                <FileText class="mr-1 inline h-4 w-4 text-slate-400" />Détails du client comptoir
                                <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.client_detail"
                                type="text"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                placeholder="Ex : Jean Dupont — Tél. +237 690 123 456 — Douala, Bépanda"
                            />
                        </div>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <div class="relative flex min-w-[220px] flex-1 items-center gap-2" style="z-index: 40">
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-700">
                                <UserCheck class="mr-1 inline h-4 w-4 text-slate-400" />Commercial
                            </label>
                            <input
                                v-if="!isCurrentUserCommercial"
                                v-model="rechercheCommercial"
                                @input="rechercherCommerciaux"
                                @focus="
                                    showCommercialSuggestions = true;
                                    rechercherCommerciaux();
                                "
                                @keydown="handleCommercialKeydown"
                                @blur="masquerSuggestionsCommercial"
                                type="text"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                placeholder="Rechercher un commercial…"
                            />
                            <span v-else class="min-w-0 flex-1 truncate text-xs font-medium text-blue-900">
                                {{ currentCommercialName }}
                            </span>
                            <input type="hidden" v-model="form.commercial_id" />
                            <div
                                v-if="showCommercialSuggestions && commercialSuggestions.length > 0"
                                class="absolute top-full left-0 z-[100] mt-1 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-2xl"
                            >
                                <div
                                    v-for="commercial in commercialSuggestions"
                                    :key="commercial.id"
                                    @mousedown="selectionnerCommercial(commercial)"
                                    class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-blue-50"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="text-sm font-medium text-slate-900">{{ commercial.nom }} {{ commercial.prenom }}</div>
                                        <div v-if="commercial.code" class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                            {{ commercial.code }}
                                        </div>
                                    </div>
                                    <div v-if="commercial.email" class="mt-0.5 text-xs text-slate-500">{{ commercial.email }}</div>
                                </div>
                            </div>
                            <div
                                v-if="showCommercialSuggestions && commercialSuggestions.length === 0 && rechercheCommercial.length > 0"
                                class="absolute top-full left-0 z-[100] mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500 shadow-2xl"
                            >
                                Aucun commercial trouvé pour « {{ rechercheCommercial }} »
                            </div>
                            <div
                                v-if="commercialSelectionne && !showCommercialSuggestions"
                                class="absolute top-full left-0 z-[100] mt-1 flex w-full items-center justify-between gap-2 rounded-xl border border-blue-200 bg-blue-50 px-2.5 py-1.5 shadow-lg"
                            >
                                <span class="truncate text-xs font-medium text-blue-800">
                                    {{ commercialSelectionne.nom }} {{ commercialSelectionne.prenom }}
                                </span>
                                <button
                                    type="button"
                                    @click="clearCommercialSelection"
                                    class="shrink-0 text-[11px] font-medium text-rose-600 hover:underline"
                                >
                                    Changer
                                </button>
                            </div>
                        </div>

                        <div class="flex min-w-[240px] flex-1 items-center gap-2">
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-700">
                                <User class="mr-1 inline h-4 w-4 text-slate-400" />Acheteur <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.acheteur"
                                type="text"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                placeholder="Nom complet du client"
                            />
                        </div>

                        <input type="hidden" v-model="form.agence_id" />
                        <input type="hidden" v-model="form.vendeur_id" />
                    </div>
                </FormSection>

                <FormSection title="Agence & disponibilité" tone="indigo" step="2" overflow-visible compact class="relative z-[45]">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="flex shrink-0 items-center gap-2 text-xs font-medium text-slate-700">
                            <input
                                id="autresAgences"
                                v-model="autresAgencesActive"
                                @change="onAutresAgencesChange"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            <span>Rechercher dans d’autres agences</span>
                        </label>

                        <div
                            v-if="!autresAgencesActive"
                            class="flex shrink-0 items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs"
                        >
                            <Building class="h-4 w-4 text-indigo-500" />
                            <span class="font-medium text-slate-600">Agence :</span>
                            <span class="font-semibold text-indigo-700">{{ agenceVendeurNom || 'Chargement…' }}</span>
                        </div>

                        <template v-else>
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-700">
                                Sélectionner une agence <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex min-w-[220px] flex-1 items-center" style="z-index: 50">
                                <input
                                    v-model="rechercheAgence"
                                    @input="rechercherAgences"
                                    @focus="
                                        showAgenceSuggestions = true;
                                        rechercherAgences();
                                    "
                                    @blur="masquerSuggestionsAgence"
                                    @keydown="handleAgenceKeydown"
                                    type="text"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                    placeholder="Rechercher une agence, magasin, dépôt ou entrepôt…"
                                />
                                <div
                                    v-if="showAgenceSuggestions && agenceSuggestions.length > 0"
                                    class="absolute top-full left-0 z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-2xl"
                                >
                                    <div
                                        v-for="agence in agenceSuggestions"
                                        :key="agence.id"
                                        @mousedown="selectionnerAgence(agence)"
                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-indigo-50"
                                    >
                                        <div class="font-medium text-slate-900">{{ agence.libelle || agence.nom }}</div>
                                        <div class="flex items-center gap-2 text-xs text-slate-500">
                                            <span>Code : {{ agence.code || 'N/A' }}</span>
                                            <span v-if="agence.type_agence" class="rounded bg-indigo-50 px-2 py-0.5 text-indigo-700">
                                                {{
                                                    agence.type_agence === 'agence'
                                                        ? 'Agence'
                                                        : agence.type_agence === 'magasin'
                                                          ? 'Magasin'
                                                          : agence.type_agence === 'depot'
                                                            ? 'Dépôt'
                                                            : agence.type_agence === 'entrepot'
                                                              ? 'Entrepôt'
                                                              : agence.type_agence
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    v-if="showAgenceSuggestions && agenceSuggestions.length === 0 && rechercheAgence.length > 0"
                                    class="absolute top-full left-0 z-[100] mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500 shadow-2xl"
                                >
                                    Aucune agence trouvée pour « {{ rechercheAgence }} »
                                </div>
                            </div>
                            <div
                                v-if="agenceManuelleSelectionnee"
                                class="flex shrink-0 items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-2 py-1.5 text-xs"
                            >
                                <span class="font-semibold text-indigo-800">Agence :</span>
                                <span class="font-medium text-indigo-700">{{
                                    agenceManuelleSelectionnee.libelle || agenceManuelleSelectionnee.nom
                                }}</span>
                                <button
                                    type="button"
                                    @click="clearAgenceSelection"
                                    class="shrink-0 rounded px-1.5 py-0.5 font-medium text-rose-600 transition hover:bg-rose-50"
                                >
                                    Changer
                                </button>
                            </div>
                        </template>
                    </div>
                </FormSection>

                <FormSection title="Articles à facturer" tone="purple" step="3" overflow-visible compact class="relative z-40">
                    <template #actions>
                        <button
                            type="button"
                            @click="addArticle"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700"
                        >
                            <Plus class="h-4 w-4" />
                            Ajouter un article
                        </button>
                    </template>

                    <div
                        v-if="form.articles.length === 0"
                        class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-4 text-center text-sm text-slate-500"
                    >
                        Aucun article ajouté. Utilisez le bouton « Ajouter un article ».
                    </div>

                    <div v-else class="space-y-2">
                        <div v-for="(ligne, index) in form.articles" :key="index" class="rounded-xl border border-slate-200 bg-slate-50/60 p-2">
                            <div class="flex flex-wrap items-end gap-2">
                                <div class="relative min-w-[200px] flex-1" style="z-index: 30">
                                    <input
                                        v-model="ligne.nom"
                                        @input="chercherArticles(ligne.nom, ligne)"
                                        @blur="masquerSuggestions(ligne)"
                                        @focus="chercherArticles(ligne.nom, ligne)"
                                        type="text"
                                        aria-label="Article"
                                        title="Article"
                                        placeholder="Rechercher un article…"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
                                    />
                                    <ul
                                        v-if="ligne.suggestions?.length"
                                        class="absolute top-full left-0 z-[100] mt-1 max-h-48 w-full overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-2xl"
                                    >
                                        <li
                                            v-for="s in ligne.suggestions"
                                            :key="s?.id"
                                            @click="choisirArticle(index, s)"
                                            class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-purple-50"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-semibold text-slate-900">{{ s?.nom || 'Article sans nom' }}</span>
                                                <span class="text-xs font-bold text-purple-600"
                                                    >Stock : {{ displayNumber(s?.stock_actuel || 0) }}</span
                                                >
                                            </div>
                                            <div class="mt-0.5 flex items-center justify-between gap-2 text-xs text-slate-500">
                                                <span class="flex items-center gap-1">
                                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                                    {{ getAgenceName(s?.agence_id) || 'Agence inconnue' }}
                                                </span>
                                                <span>{{ s?.code || 'Code : N/A' }}</span>
                                            </div>
                                        </li>
                                    </ul>
                                </div>

                                <div class="w-44 shrink-0">
                                    <select
                                        v-model="ligne.type_prix"
                                        @change="onTypePrixChange(ligne)"
                                        aria-label="Tarifs disponibles"
                                        title="Tarifs disponibles"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                    >
                                        <option value="">Tarifs disponibles</option>
                                        <option v-if="ligne.prix_grossiste" value="grossiste">
                                            Grossiste — {{ formaterPrix(ligne.prix_grossiste) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_detaillant" value="detailant">
                                            Détaillant — {{ formaterPrix(ligne.prix_detaillant) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_relationnel" value="relationnel">
                                            Relationnel — {{ formaterPrix(ligne.prix_relationnel) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_passager" value="passager">
                                            Passager — {{ formaterPrix(ligne.prix_passager) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_supermarche" value="supermarche">
                                            Supermarché — {{ formaterPrix(ligne.prix_supermarche) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_caviste" value="caviste">
                                            Caviste — {{ formaterPrix(ligne.prix_caviste) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_special" value="special">
                                            Spécial — {{ formaterPrix(ligne.prix_special) }} FCFA
                                        </option>
                                    </select>
                                </div>

                                <div class="w-20 shrink-0">
                                    <input
                                        v-model.number="ligne.quantite"
                                        type="number"
                                        aria-label="Quantité"
                                        title="Quantité"
                                        :min="ligne.type === 'service' ? 0 : 1"
                                        :max="ligne.type === 'service' ? undefined : ligne.stock_actuel || 1"
                                        @input="calculerTotaux"
                                        :class="[
                                            'w-full rounded-lg border px-2 py-2 text-center text-sm font-semibold shadow-sm transition focus:ring-2 focus:outline-none',
                                            ligne.type !== 'service' &&
                                            ligne.stock_actuel !== null &&
                                            ligne.stock_actuel !== undefined &&
                                            getQuantiteEnPieces(ligne) > ligne.stock_actuel
                                                ? 'border-rose-400 bg-rose-50 text-rose-600 focus:border-rose-500 focus:ring-rose-100'
                                                : 'border-slate-300 bg-white text-slate-800 focus:border-blue-500 focus:ring-blue-100',
                                        ]"
                                    />
                                </div>

                                <div class="w-28 shrink-0">
                                    <select
                                        v-model="ligne.prix_pour"
                                        @change="onPrixPourChange(ligne)"
                                        aria-label="Prix pour"
                                        title="Prix pour"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                    >
                                        <option value="piece">🔹 1 {{ conditionnementArticle(ligne).libelle }}</option>
                                        <option value="pack">📦 1 {{ conditionnementArticle(ligne).conditionnement }}</option>
                                    </select>
                                </div>

                                <div class="w-28 shrink-0">
                                    <input
                                        :value="ligne.prix_vente_ht || ''"
                                        @input="onPrixManuelChange(ligne, $event)"
                                        type="text"
                                        aria-label="Prix unitaire"
                                        :title="`Prix unitaire ${facturationTTC ? 'TTC' : 'HT'}`"
                                        placeholder="0"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-right text-sm font-semibold text-slate-800 shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                    />
                                </div>

                                <div class="w-28 shrink-0">
                                    <div
                                        class="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-right text-sm font-semibold text-slate-800 shadow-sm"
                                        :title="`Total ${facturationTTC ? 'TTC' : 'HT'}`"
                                    >
                                        {{ formaterPrix(calculerTotalLigne(ligne)) }} FCFA
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="removeArticle(index)"
                                    class="flex h-[38px] w-9 shrink-0 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-50"
                                    title="Supprimer cette ligne"
                                >
                                    <Trash class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </FormSection>

                <FormSection title="Taxes & remises" tone="amber" step="4" compact>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="flex shrink-0 items-center gap-2 text-xs font-medium text-slate-700">
                            <input
                                id="activerRemise"
                                v-model="form.remise_active"
                                @change="onRemiseActiveChange"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                            />
                            <span>Activer la remise</span>
                        </label>

                        <div class="flex shrink-0 items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs">
                            <span class="font-medium whitespace-nowrap text-slate-600">TVA client</span>
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-normal text-slate-500">
                                {{ form.client_type === 'comptoir' ? 'Manuel' : 'Auto' }}
                            </span>
                            <input
                                v-if="form.client_type === 'comptoir'"
                                v-model.number="form.tva_global"
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            />
                            <input
                                v-else
                                :value="tauxTvaFormate"
                                type="text"
                                readonly
                                class="w-16 rounded-lg border border-slate-200 bg-slate-100 px-2 py-1 text-center text-sm font-semibold text-slate-600 shadow-sm"
                            />
                            <span class="text-slate-500">%</span>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs">
                            <span class="font-medium whitespace-nowrap text-slate-600">Précompte</span>
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-normal text-slate-500">
                                {{ form.client_type === 'comptoir' ? 'Manuel' : 'Auto' }}
                            </span>
                            <input
                                v-if="form.client_type === 'comptoir'"
                                v-model.number="form.precompte_global"
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            />
                            <input
                                v-else
                                :value="form.precompte_global"
                                type="text"
                                readonly
                                class="w-16 rounded-lg border border-slate-200 bg-slate-100 px-2 py-1 text-center text-sm font-semibold text-slate-600 shadow-sm"
                            />
                            <span class="text-slate-500">%</span>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs">
                            <span class="font-medium whitespace-nowrap text-slate-600">Escompte</span>
                            <input
                                v-model.number="form.escompte_global"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="0"
                                class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            />
                            <span class="text-slate-500">%</span>
                        </div>
                    </div>

                    <div v-if="form.remise_active" class="mt-2 flex flex-wrap items-center gap-2">
                        <div class="flex min-w-[200px] flex-1 items-center gap-2">
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-600">Type de remise</label>
                            <select
                                v-model="form.remise_id"
                                @change="onRemiseChange"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            >
                                <option value="">— Choisir une remise —</option>
                                <option v-for="remise in remises" :key="remise?.id" :value="remise?.id">
                                    {{ remise?.libelle || 'Remise sans nom' }} ({{ remise?.montant_remise_formate || '0%' }})
                                </option>
                            </select>
                        </div>
                        <div class="flex min-w-[200px] flex-1 items-center gap-2">
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-600">Motif de remise</label>
                            <select
                                v-model="form.motif_remise_id"
                                @change="onMotifRemiseChange"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            >
                                <option value="">— Choisir un motif —</option>
                                <option v-for="motif in motifsRemise" :key="motif?.id" :value="motif?.id">
                                    {{ motif?.icone || '' }} {{ motif?.libelle || 'Motif sans nom' }}
                                </option>
                            </select>
                        </div>
                        <div class="flex min-w-[220px] flex-1 items-center gap-2">
                            <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-600">Justification</label>
                            <span class="min-w-0 flex-1 truncate rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-700">
                                <template v-if="getMotifDescription(motifSelectionne)">{{ getMotifDescription(motifSelectionne) }}</template>
                                <template v-else-if="form.motif_remise_id">⚠️ Description non disponible pour ce motif</template>
                                <template v-else>Sélectionnez un motif pour voir sa description…</template>
                            </span>
                        </div>
                    </div>
                </FormSection>

                <FormSection title="Paiement & commentaire" tone="emerald" step="5" compact>
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Mode de paiement <span class="text-rose-500">*</span></label>
                            <select
                                v-model="form.mode_paiement"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            >
                                <option value="">— Sélectionner —</option>
                                <option v-for="mode in modesPaiement" :key="mode?.id" :value="mode?.libelle">
                                    {{ getModePaiementLabel(mode?.libelle) }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Acompte versé</label>
                            <div class="flex items-center gap-2">
                                <input
                                    :value="formaterPrix(form.acompte || 0)"
                                    @input="form.acompte = parseFloat($event.target.value.replace(/\./g, '')) || 0"
                                    type="text"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-right text-sm font-semibold shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                    placeholder="0"
                                />
                                <span class="text-sm text-slate-500">FCFA</span>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Solde à payer</label>
                            <div class="flex items-center gap-2">
                                <output
                                    class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-right text-sm font-semibold text-slate-700"
                                >
                                    {{ soldeFormate }}
                                </output>
                                <span class="text-sm text-slate-500">FCFA</span>
                            </div>
                        </div>

                        <div class="md:col-span-3">
                            <label class="mb-1 flex items-center gap-1 text-xs font-medium text-slate-700">
                                <MessageSquare class="h-4 w-4 text-slate-400" />
                                Commentaire
                            </label>
                            <textarea
                                v-model="form.commentaire"
                                rows="2"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                placeholder="Notes ou instructions particulières…"
                            ></textarea>
                        </div>
                    </div>
                </FormSection>
            </template>

            <template #summary>
                <div v-if="!isLoading" class="space-y-4">
                    <SummaryPanel title="Récapitulatif">
                        <template #actions>
                            <Calculator class="h-4 w-4 text-slate-400" />
                        </template>

                        <SummaryRow label="Numéro" :value="numeroFacture" tone="strong" />
                        <SummaryRow label="Date" :value="dateActuelle" />
                        <SummaryRow label="Client" :value="clientSelectionne?.nom || form.client_detail || 'Non sélectionné'" />
                        <SummaryRow
                            label="Agence"
                            :value="agenceManuelleSelectionnee?.libelle || agenceManuelleSelectionnee?.nom || agenceVendeurNom || 'Non définie'"
                            :tone="agenceManuelleSelectionnee || agenceVendeurNom ? 'success' : 'warning'"
                        />
                        <SummaryRow label="Articles" :value="`${form.articles.length} ligne(s)`" />

                        <template #footer>
                            <div
                                v-if="facturationTTC"
                                class="mb-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-center text-xs font-semibold text-blue-700"
                            >
                                Mode TTC activé
                            </div>
                            <dl class="space-y-2 text-sm">
                                <div v-if="form.remise_active && form.remise_global > 0" class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Remise ({{ displayNumber(form.remise_global) }}%)</dt>
                                    <dd class="font-semibold text-rose-600">-{{ formaterPrix(calculRemise) }} FCFA</dd>
                                </div>
                                <div v-if="form.escompte_global > 0" class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Escompte ({{ form.escompte_global }}%)</dt>
                                    <dd class="font-semibold text-slate-800">+{{ formaterPrix(calculEscompte) }} FCFA</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">{{ facturationTTC ? 'Total HT net (calculé)' : 'Total HT net' }}</dt>
                                    <dd class="font-semibold text-slate-800">{{ totalHTFormate }} FCFA</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">TVA ({{ facturationTTC ? 'incluse' : '+' }}{{ tauxTvaFormate }}%)</dt>
                                    <dd class="font-semibold text-slate-800">{{ facturationTTC ? '' : '+' }}{{ totalTVAFormate }} FCFA</dd>
                                </div>
                                <div v-if="form.precompte_global > 0" class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">
                                        Précompte ({{ facturationTTC ? 'inclus' : '+' }}{{ displayNumber(form.precompte_global) }}%)
                                    </dt>
                                    <dd class="font-semibold text-slate-800">
                                        {{ facturationTTC ? '' : '+' }}{{ formaterPrix(calculPrecompte) }} FCFA
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-3">
                                    <dt class="text-base font-bold text-slate-900">Total TTC</dt>
                                    <dd class="text-lg font-bold text-blue-600">{{ totalTTCFormate }} FCFA</dd>
                                </div>
                                <div v-if="form.acompte > 0" class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Acompte versé</dt>
                                    <dd class="font-semibold text-emerald-600">-{{ formaterPrix(form.acompte) }} FCFA</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-2 py-2">
                                    <dt class="text-sm font-semibold text-slate-700">Solde à payer</dt>
                                    <dd class="text-base font-bold text-rose-600">{{ soldeFormate }} FCFA</dd>
                                </div>
                            </dl>
                        </template>
                    </SummaryPanel>

                    <div v-if="!formulaireValide && champsManquants.length > 0" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
                        <p class="flex items-center gap-2 text-sm font-semibold text-amber-800">
                            <span>⚠️</span>
                            Champs à compléter
                        </p>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-amber-700">
                            <li v-for="(champ, index) in champsManquants" :key="index">{{ champ }}</li>
                        </ul>
                    </div>
                </div>
            </template>

            <template #footer>
                <button
                    type="button"
                    @click="demanderReinitialisation"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    Réinitialiser
                </button>
                <button
                    type="button"
                    @click="ouvrirRecapitulatif"
                    :disabled="!formulaireValide"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    <Check class="h-4 w-4" />
                    {{ isEditMode ? 'Enregistrer les modifications' : 'Valider la facture' }}
                </button>
            </template>
        </DocumentFormLayout>

        <Teleport to="body">
            <div
                v-if="showRecapModal"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-900/60 px-4 py-6"
                @click.self="showRecapModal = false"
            >
                <div class="max-h-[90vh] w-full max-w-5xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Validation</p>
                            <h2 class="mt-0.5 text-xl font-bold text-slate-900">Récapitulatif de la facture</h2>
                        </div>
                        <button
                            @click="showRecapModal = false"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="space-y-4 p-5">
                        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium text-blue-700">Numéro de facture</p>
                                    <p class="font-mono text-lg font-bold text-blue-900">{{ numeroFacture }}</p>
                                </div>
                                <p class="text-sm text-blue-600">{{ dateActuelle }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 text-sm text-slate-700 sm:grid-cols-2">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                <p class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Client & intervenants</p>
                                <div class="space-y-1.5">
                                    <p><span class="font-semibold">Client :</span> {{ recapitulatif.client }}</p>
                                    <p><span class="font-semibold">Agence :</span> {{ recapitulatif.agence }}</p>
                                    <p><span class="font-semibold">Commercial :</span> {{ recapitulatif.commercial }}</p>
                                    <p><span class="font-semibold">Acheteur :</span> {{ recapitulatif.acheteur }}</p>
                                    <p><span class="font-semibold">Vendeur :</span> {{ recapitulatif.vendeur }}</p>
                                </div>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                <p class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Paiement</p>
                                <div class="space-y-1.5">
                                    <p><span class="font-semibold">Mode de paiement :</span> {{ recapitulatif.paiement }}</p>
                                    <p><span class="font-semibold">Acompte :</span> {{ recapitulatif.acompte }} FCFA</p>
                                    <p><span class="font-semibold">Solde à payer :</span> {{ displayNumber(recapitulatif.solde) }} FCFA</p>
                                </div>
                            </div>
                        </div>

                        <SalesDocumentFilledFields
                            :document="{
                                ...form,
                                ...recapitulatif,
                                remise_type: remiseSelectionnee?.libelle,
                                motif_remise: motifSelectionne?.libelle,
                                justification_remise: getMotifDescription(motifSelectionne),
                            }"
                        />

                        <div class="rounded-xl border border-slate-200">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <h3 class="text-sm font-semibold text-slate-900">Détails financiers</h3>
                            </div>
                            <div class="divide-y divide-slate-100">
                                <div class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm">
                                    <span class="text-slate-500">Total {{ facturationTTC ? 'TTC' : 'HT' }} brut</span>
                                    <span class="font-semibold text-slate-800">{{ formaterPrix(calculTotalBrut) }} FCFA</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm">
                                    <span class="text-slate-500">
                                        Remise
                                        <template v-if="form.remise_active">(-{{ displayNumber(form.remise_global) }}%)</template>
                                    </span>
                                    <span v-if="form.remise_active" class="font-semibold text-rose-600">-{{ formaterPrix(calculRemise) }} FCFA</span>
                                    <span v-else class="text-slate-400">Aucune</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm">
                                    <span class="text-slate-500">Escompte (+{{ form.escompte_global }}%)</span>
                                    <span class="font-semibold text-slate-800">+{{ formaterPrix(calculEscompte) }} FCFA</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm">
                                    <span class="text-slate-500">Total HT net</span>
                                    <span class="font-semibold text-slate-800">{{ displayNumber(recapitulatif.totalHT) }} FCFA</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm">
                                    <span class="text-slate-500">TVA (+{{ tauxTvaFormate }}%)</span>
                                    <span class="font-semibold text-slate-800">+{{ recapitulatif.tva }} FCFA</span>
                                </div>
                                <div v-if="form.precompte_global > 0" class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm">
                                    <span class="text-slate-500">Précompte (+{{ displayNumber(form.precompte_global) }}%)</span>
                                    <span class="font-semibold text-slate-800">+{{ formaterPrix(calculPrecompte) }} FCFA</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 bg-slate-50 px-4 py-3">
                                    <span class="text-base font-bold text-slate-900">Total TTC</span>
                                    <span class="text-lg font-bold text-blue-600">{{ recapitulatif.ttc }} FCFA</span>
                                </div>
                                <div v-if="form.acompte > 0" class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm">
                                    <span class="text-slate-500">Acompte versé</span>
                                    <span class="font-semibold text-emerald-600">-{{ formaterPrix(form.acompte || 0) }} FCFA</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 bg-slate-50 px-4 py-3">
                                    <span class="text-base font-bold text-slate-900">Solde à payer</span>
                                    <span class="text-lg font-bold text-rose-600">{{ displayNumber(recapitulatif.solde) }} FCFA</span>
                                </div>
                            </div>
                        </div>

                        <div v-if="form.remise_active" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <h4 class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Détails de la remise</h4>
                            <div class="space-y-1 text-xs text-slate-600">
                                <div><strong>Type :</strong> {{ remiseSelectionnee?.libelle || 'Non défini' }}</div>
                                <div>
                                    <strong>Motif :</strong> {{ motifSelectionne?.icone || '' }} {{ motifSelectionne?.libelle || 'Non défini' }}
                                </div>
                                <div><strong>Justification :</strong> {{ getMotifDescription(motifSelectionne) || 'Aucune description' }}</div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <h3 class="text-sm font-semibold text-slate-900">Articles facturés</h3>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                                    <thead>
                                        <tr class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                                            <th class="px-4 py-2.5 font-semibold">#</th>
                                            <th class="px-4 py-2.5 font-semibold">Article</th>
                                            <th class="px-4 py-2.5 text-center font-semibold">Quantité</th>
                                            <th class="px-4 py-2.5 text-center font-semibold">Unité</th>
                                            <th class="px-4 py-2.5 text-right font-semibold">Prix unitaire {{ facturationTTC ? 'TTC' : 'HT' }}</th>
                                            <th class="px-4 py-2.5 text-right font-semibold">Montant HT</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(art, i) in recapitulatif.articles" :key="i" class="border-t border-slate-100">
                                            <td class="px-4 py-2.5 text-slate-500">{{ i + 1 }}</td>
                                            <td class="px-4 py-2.5 font-medium text-slate-800">{{ art.nom }}</td>
                                            <td class="px-4 py-2.5 text-center text-slate-700">
                                                {{ displayNumber(art.quantite) }}
                                                <span class="text-xs text-slate-500">
                                                    {{
                                                        (art.prix_pour || 'pack') === 'pack'
                                                            ? conditionnementArticle(art.article || art).conditionnement
                                                            : conditionnementArticle(art.article || art).libelle
                                                    }}
                                                    <span v-if="(art.prix_pour || 'pack') === 'pack'" class="text-slate-400">
                                                        {{ totalConditionnement(art.article || art, art.quantite, art.multiplicateur) }}
                                                    </span>
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5 text-center text-slate-700">
                                                {{
                                                    (art.prix_pour || 'pack') === 'pack'
                                                        ? conditionnementArticle(art.article || art).conditionnement
                                                        : conditionnementArticle(art.article || art).libelle
                                                }}
                                            </td>
                                            <td class="px-4 py-2.5 text-right text-slate-700">{{ formaterPrix(art.prix_vente_ht) }} FCFA</td>
                                            <td class="px-4 py-2.5 text-right font-semibold text-slate-800">
                                                {{ formaterPrix(calculerMontantHTLigne(art)) }} FCFA
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="sticky bottom-0 flex flex-wrap justify-end gap-3 border-t border-slate-200 bg-white/95 px-6 py-4 backdrop-blur">
                        <button
                            @click="showRecapModal = false"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Annuler
                        </button>
                        <button
                            @click="confirmerFacture"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                        >
                            <Check class="h-4 w-4" />
                            {{ isEditMode ? 'Confirmer les modifications' : 'Confirmer et enregistrer' }}
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="showCaisseModal" class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-900/60 px-4">
                <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Encaissement</p>
                            <h3 class="mt-0.5 text-lg font-bold text-slate-900">Sélectionner une caisse</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Choisissez la caisse qui enregistrera cette vente.</p>
                        </div>
                        <button
                            @click="fermerModalCaisse"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="p-6">
                        <label class="mb-1 block text-xs font-medium text-slate-700">
                            <Search class="mr-1 inline h-4 w-4 text-slate-400" />
                            Rechercher une caisse
                        </label>
                        <input
                            v-model="rechercheCaisse"
                            @input="rechercherCaisses"
                            @focus="rechercherCaisses"
                            type="text"
                            placeholder="Nom de la caisse, agence…"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            autofocus
                        />

                        <div
                            v-if="showCaisseSuggestions && caisseSuggestions.length > 0"
                            class="mt-3 max-h-64 overflow-y-auto rounded-xl border border-slate-200"
                        >
                            <button
                                v-for="caisse in caisseSuggestions"
                                :key="caisse.id"
                                @click="selectionnerCaisseModal(caisse)"
                                class="w-full border-b border-slate-100 p-3 text-left transition last:border-b-0 hover:bg-emerald-50 focus:bg-emerald-100"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                                            <span
                                                :class="
                                                    caisse.statut === 'active'
                                                        ? 'h-2 w-2 rounded-full bg-emerald-500'
                                                        : 'h-2 w-2 rounded-full bg-rose-500'
                                                "
                                            ></span>
                                            {{ caisse.nom || caisse.nom_caisse }}
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                            <span v-if="caisse.agence">🏢 {{ caisse.agence }}</span>
                                            <span v-if="caisse.caissier">👤 {{ caisse.caissier }}</span>
                                            <span class="font-semibold text-emerald-600">💰 {{ displayNumber(caisse.solde) }}</span>
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-emerald-500">→</span>
                                </div>
                            </button>
                        </div>

                        <div
                            v-else-if="showCaisseSuggestions && caisseSuggestions.length === 0"
                            class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-center text-sm text-slate-500"
                        >
                            Aucune caisse active trouvée
                        </div>
                    </div>

                    <div class="border-t border-slate-200 bg-slate-50 px-6 py-4">
                        <button
                            @click="fermerModalCaisse"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-100"
                        >
                            Annuler
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="showVendeurModal"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-900/60 px-4"
                @click.self="fermerModalVendeur"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Vente</p>
                            <h3 class="mt-0.5 flex items-center gap-2 text-lg font-bold text-slate-900">
                                <UserCheck class="h-5 w-5 text-slate-400" />
                                Sélectionner un vendeur
                            </h3>
                            <p class="mt-0.5 text-xs text-slate-500">Choisissez le vendeur associé à cette facture.</p>
                        </div>
                        <button
                            @click="fermerModalVendeur"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="p-6">
                        <label class="mb-1 block text-xs font-medium text-slate-700">
                            <Search class="mr-1 inline h-4 w-4 text-slate-400" />
                            Rechercher un vendeur
                        </label>
                        <input
                            v-model="rechercheVendeur"
                            @input="rechercherVendeurs"
                            @focus="rechercherVendeurs"
                            type="text"
                            placeholder="Nom, code ou email du vendeur…"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                            autofocus
                        />

                        <div
                            v-if="showVendeurSuggestions && vendeurSuggestions.length > 0"
                            class="mt-3 max-h-64 overflow-y-auto rounded-xl border border-slate-200"
                        >
                            <button
                                v-for="vendeur in vendeurSuggestions"
                                :key="vendeur.id"
                                @click="selectionnerVendeurModal(vendeur)"
                                class="w-full border-b border-slate-100 p-3 text-left transition last:border-b-0 hover:bg-blue-50 focus:bg-blue-100"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-semibold text-slate-800">
                                            {{ vendeur.nom_complet || `${vendeur.nom || ''} ${vendeur.prenom || ''}`.trim() }}
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                            <span class="font-mono font-medium text-blue-600">{{ vendeur.code }}</span>
                                            <span v-if="vendeur.email">📧 {{ vendeur.email }}</span>
                                            <span v-if="vendeur.agence">🏢 {{ vendeur.agence.libelle || vendeur.agence.nom }}</span>
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-blue-500">→</span>
                                </div>
                            </button>
                        </div>

                        <div
                            v-if="showVendeurSuggestions && vendeurSuggestions.length === 0"
                            class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-center text-sm"
                        >
                            <div v-if="!Array.isArray(vendeurs) || vendeurs.length === 0" class="text-amber-600">
                                ⚠️ Aucun vendeur disponible. Veuillez contacter l'administrateur.
                            </div>
                            <div v-else-if="rechercheVendeur && rechercheVendeur.trim().length > 0" class="text-slate-500">
                                Aucun vendeur trouvé pour « {{ rechercheVendeur }} »
                            </div>
                            <div v-else class="text-slate-500">Aucun vendeur disponible</div>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 bg-slate-50 px-6 py-4">
                        <button
                            @click="fermerModalVendeur"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-100"
                        >
                            Annuler
                        </button>
                    </div>
                </div>
            </div>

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
        </Teleport>
    </div>
</template>

<script setup>
import DocumentFormLayout from '@/components/shared/DocumentFormLayout.vue';
import FormSection from '@/components/shared/FormSection.vue';
import SummaryPanel from '@/components/shared/SummaryPanel.vue';
import SummaryRow from '@/components/shared/SummaryRow.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle, totalConditionnement } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

import { Boxes, Building, Calculator, Check, FileText, MessageSquare, Plus, Search, Trash, User, UserCheck, Users } from 'lucide-vue-next';

const props = defineProps({
    initialDocument: { type: Object, default: null },
    editMode: { type: Boolean, default: false },
});
const emit = defineEmits(['fermer', 'updated', 'cancel', 'saved']);
const isEditMode = computed(() => props.editMode && Boolean(props.initialDocument?.id));

// Récupérer les informations de l'utilisateur connecté via Inertia
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// Computed properties pour gérer le commercial connecté
const isCurrentUserCommercial = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Commercial';
});

const currentCommercialId = computed(() => {
    return currentUser.value?.authenticatable_id || null;
});

const currentCommercialName = computed(() => {
    if (!isCurrentUserCommercial.value) {
        return '';
    }

    if (!currentUser.value?.authenticatable) {
        return currentUser.value?.name || 'Commercial';
    }

    const commercial = currentUser.value.authenticatable;
    const name = commercial.nom_complet || commercial.nom || currentUser.value.name || 'Commercial';
    return name;
});

// Computed properties pour gérer le vendeur connecté
const isCurrentUserVendeur = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Vendeur';
});

const currentVendeurId = computed(() => {
    if (isCurrentUserVendeur.value) {
        return currentUser.value?.authenticatable_id || null;
    }
    return null;
});

// Computed properties pour gérer le caissier connecté
const isCurrentUserCaissier = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Caissier';
});

const currentCaissierId = computed(() => {
    if (isCurrentUserCaissier.value) {
        return currentUser.value?.authenticatable_id || null;
    }
    return null;
});

const currentCaissierCaisseId = computed(() => {
    if (isCurrentUserCaissier.value && currentUser.value?.authenticatable) {
        // Si le caissier a une caisse directement accessible
        if (currentUser.value.authenticatable.caisse) {
            return currentUser.value.authenticatable.caisse.id || null;
        }
        // Sinon, essayer d'accéder via caisse_id (au cas où c'est chargé différemment)
        return currentUser.value.authenticatable.caisse_id || null;
    }
    return null;
});

const currentVendeurAgenceId = computed(() => {
    if (isCurrentUserVendeur.value && currentUser.value?.authenticatable) {
        return currentUser.value.authenticatable.agence_id || null;
    }
    return null;
});

// Nom complet du vendeur connecté
const currentVendeurName = computed(() => {
    if (!isCurrentUserVendeur.value) {
        return '';
    }

    if (!currentUser.value?.authenticatable) {
        return currentUser.value?.name || 'Vendeur';
    }

    const vendeur = currentUser.value.authenticatable;
    const prenom = vendeur.prenom || '';
    const nom = vendeur.nom || '';
    const fullName = (prenom + ' ' + nom).trim() || currentUser.value?.name || 'Vendeur';
    return fullName;
});

// Nom de l'agence du vendeur
const agenceVendeurNom = ref('');

// Computed property to get seller's agency name
const getSellerAgencyName = computed(() => {
    if (currentVendeurAgenceId.value) {
        const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
        return agence ? agence.libelle || agence.nom : 'Agence non trouvée';
    }
    return 'Aucune agence associée';
});

// Computed pour vérifier si le formulaire est valide
const formulaireValide = computed(() => {
    // Vérifier le client
    const clientValide =
        form.value.client_type === 'comptoir' ? form.value.client_detail && form.value.client_detail.trim() !== '' : form.value.client_id !== '';

    // Vérifier l'acheteur
    const acheteurValide = form.value.acheteur && form.value.acheteur.trim() !== '';

    // Vérifier l'agence : si "Autres agences" est cochée, une agence doit être sélectionnée
    const agenceValide = autresAgencesActive.value ? agenceManuelleSelectionnee.value !== null : true; // Si non cochée, la validation passe (agence automatique)

    // Vérifier qu'il y a au moins un article valide
    const articlesValides =
        form.value.articles.length > 0 &&
        form.value.articles.every((article) => {
            return article.nom && article.nom.trim() !== '' && article.quantite > 0 && article.prix_vente_ht > 0;
        });

    // Vérifier le mode de paiement
    const modePaiementValide = form.value.mode_paiement && form.value.mode_paiement !== '';

    return clientValide && acheteurValide && agenceValide && articlesValides && modePaiementValide;
});

// Computed pour lister les champs manquants
const champsManquants = computed(() => {
    const manquants = [];

    // Vérifier le client
    if (form.value.client_type === 'comptoir') {
        if (!form.value.client_detail || form.value.client_detail.trim() === '') {
            manquants.push('Détails du client comptoir');
        }
    } else {
        if (!form.value.client_id || form.value.client_id === '') {
            manquants.push('Client');
        }
    }

    // Vérifier l'acheteur
    if (!form.value.acheteur || form.value.acheteur.trim() === '') {
        manquants.push("Nom de l'acheteur");
    }

    // Vérifier l'agence
    if (autresAgencesActive.value && !agenceManuelleSelectionnee.value) {
        manquants.push('Agence');
    }

    // Vérifier les articles
    if (form.value.articles.length === 0) {
        manquants.push('Au moins un article');
    } else {
        const articlesInvalides = form.value.articles.filter((article) => {
            return !article.nom || article.nom.trim() === '' || article.quantite <= 0 || article.prix_vente_ht <= 0;
        });
        if (articlesInvalides.length > 0) {
            manquants.push('Articles valides (nom, quantité et prix requis)');
        }
    }

    // Vérifier le mode de paiement
    if (!form.value.mode_paiement || form.value.mode_paiement === '') {
        manquants.push('Mode de paiement');
    }

    return manquants;
});

const clients = ref([]); // vide au départ
const commerciaux = ref([]); // liste des commerciaux
const vendeurs = ref([]); // liste des vendeurs
const modesPaiement = ref([]); // liste des modes de paiement
const agences = ref([]); // liste des agences
const remises = ref([]); // liste des remises
const motifsRemise = ref([]); // liste des motifs de remise
const justificationRemiseInitiale = ref('');

// Variables pour autocomplétion
const showClientSuggestions = ref(false);
const clientSuggestions = ref([]);
const rechercheClient = ref('');
const showCommercialSuggestions = ref(false);
const commercialSuggestions = ref([]);
const rechercheCommercial = ref('');
const commercialSelectionne = ref(null);

// Variables pour le modal de sélection de vendeur
const showVendeurModal = ref(false);
const rechercheVendeur = ref('');
const vendeurSuggestions = ref([]);
const showVendeurSuggestions = ref(false);

// Variables pour le modal de sélection de caisse
const showCaisseModal = ref(false);
const rechercheCaisse = ref('');
const caisseSuggestions = ref([]);
const showCaisseSuggestions = ref(false);
const caisseSelectionnee = ref(null);
const caisses = ref([]);
const caissesAgenceSelectionnee = computed(() => {
    const agenceId = form.value.agence_id;
    if (!agenceId) return [];

    return caisses.value.filter((caisse) => caisse.statut === 'active' && String(caisse.agence_id) === String(agenceId));
});

// Variables pour la sélection d'agence
const autresAgencesActive = ref(false);
const showAgenceSuggestions = ref(false);
const agenceSuggestions = ref([]);
const rechercheAgence = ref('');
const agenceManuelleSelectionnee = ref(null);

// S'assurer que les tableaux sont toujours des tableaux valides
const ensureArray = (value) => {
    return Array.isArray(value) ? value : [];
};

// Liste des articles récupérés à la montée du composant
const tousLesArticles = ref([]);

// Fonction pour générer le numéro de facture selon le nouveau format
function genererNumeroFacture(agenceId = null, villeId = null) {
    const now = new Date();

    // Format: FV + id ville (2) + code agence (2) + année (2) + MM JJ HH MM SS
    const prefix = 'FV';

    // ID ville (2 caractères)
    const villeIdStr = villeId ? villeId.toString().padStart(2, '0') : '00';

    // Code agence (2 caractères)
    const codeAgence = agenceId ? agenceId.toString().padStart(2, '0') : '00';

    // Année (2 caractères)
    const annee = now.getFullYear().toString().slice(-2);

    // Date et heure: MM JJ HH MM SS
    const mois = (now.getMonth() + 1).toString().padStart(2, '0');
    const jour = now.getDate().toString().padStart(2, '0');
    const heure = now.getHours().toString().padStart(2, '0');
    const minute = now.getMinutes().toString().padStart(2, '0');
    const seconde = now.getSeconds().toString().padStart(2, '0');

    return prefix + villeIdStr + codeAgence + annee + mois + jour + heure + minute + seconde;
}

// Génération du numéro de facture selon le nouveau format
const numeroFacture = ref(genererNumeroFacture());
const dateActuelle = ref(
    new Date().toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }),
);

const showRecapModal = ref(false);
const showResetConfirm = ref(false);
const recapitulatif = ref(null);
const isLoading = ref(true);

// Computed pour filtrer les vendeurs par agence
const vendeursFiltres = computed(() => {
    if (!form.value.agence_id) {
        return [];
    }
    const vendeursArray = ensureArray(vendeurs.value);
    const filtres = vendeursArray.filter((vendeur) => vendeur && vendeur.agence_id === form.value.agence_id);
    return filtres;
});

// Fonction pour recharger les données en parallèle
async function rechargerDonnees() {
    isLoading.value = true;
    try {
        const recupererListe = (url, config, messageErreur) =>
            axiosInstance
                .get(url, config)
                .then((response) => (Array.isArray(response.data) ? response.data : []))
                .catch((error) => {
                    console.error(messageErreur, error);
                    return [];
                });

        const [clientsData, commerciauxData, vendeursData, modesPaiementData, agencesData, remisesData, motifsData, caissesData] = await Promise.all([
            recupererListe('/clients', { params: { compact: 1 } }, 'Erreur lors du chargement des clients:'),
            recupererListe('/commerciaux', { params: { all: true, compact: 1 } }, 'Erreur lors du chargement des commerciaux:'),
            recupererListe('/vendeurs', { params: { all: true, compact: 1 } }, 'Erreur lors du chargement des vendeurs:'),
            recupererListe('/mode-paiements', undefined, 'Erreur lors du chargement des modes de paiement:'),
            recupererListe('/agences', { params: { all: true, tous_types: 1 } }, 'Erreur lors du chargement des agences:'),
            recupererListe('/remises/actifs', undefined, 'Erreur lors du chargement des remises:'),
            recupererListe('/motifs-remise/actifs', undefined, 'Erreur lors du chargement des motifs de remise:'),
            recupererListe('/caisses', { params: { statut: 'active' } }, 'Erreur lors du chargement des caisses:'),
        ]);

        clients.value = clientsData;
        commerciaux.value = commerciauxData;
        vendeurs.value = vendeursData;
        modesPaiement.value = modesPaiementData;
        agences.value = agencesData;
        remises.value = remisesData;
        motifsRemise.value = motifsData;
        caisses.value = caissesData;

        // Ne pas charger tous les articles ici, ils seront chargés selon l'agence du vendeur
        tousLesArticles.value = [];
    } finally {
        isLoading.value = false;
    }
}

let chargementArticlesPromise = null;
let chargementArticlesAgenceId = null;

// Nouvelle fonction pour charger les articles de l'agence du vendeur
async function chargerArticlesParAgence(agenceId = null) {
    // Utiliser l'agence du vendeur connecté si disponible
    const agenceAUtiliser = agenceId || currentVendeurAgenceId.value;

    if (!agenceAUtiliser) {
        // Pas d'agence disponible
        console.warn('⚠️ Aucune agence disponible pour charger les articles');
        tousLesArticles.value = [];
        return;
    }

    // Éviter les requêtes en doublon pour la même agence
    if (chargementArticlesPromise && chargementArticlesAgenceId === agenceAUtiliser) {
        return chargementArticlesPromise;
    }

    chargementArticlesAgenceId = agenceAUtiliser;
    chargementArticlesPromise = axiosInstance
        .get(`/stock-par-agence/${agenceAUtiliser}/articles`)
        .then((response) => {
            tousLesArticles.value = Array.isArray(response.data) ? response.data : [];
        })
        .catch((error) => {
            console.error(`❌ Erreur lors du chargement des articles:`, error);
            tousLesArticles.value = [];
        })
        .finally(() => {
            chargementArticlesPromise = null;
            chargementArticlesAgenceId = null;
        });

    return chargementArticlesPromise;
}

// Fonction pour récupérer le nom de l'agence
function getAgenceName(agenceId) {
    if (!agenceId) return null;
    const agence = agences.value.find((a) => a.id === agenceId);
    return agence ? agence.libelle : null;
}

// Fonction pour obtenir le nom de l'agence d'un article
function getAgenceArticle(ligne) {
    // Retourner le nom de l'agence du vendeur
    return agenceVendeurNom.value || 'Non définie';
}

// Fonction pour initialiser l'agence du vendeur
async function initialiserAgenceVendeur() {
    if (currentVendeurAgenceId.value) {
        // Mettre à jour le nom de l'agence
        const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
        if (agence) {
            agenceVendeurNom.value = agence.libelle || agence.nom;
            form.value.agence_id = currentVendeurAgenceId.value;

            // Générer le numéro de facture avec l'agence et la ville du vendeur
            numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);

            // Charger les articles de cette agence
            await chargerArticlesParAgence(currentVendeurAgenceId.value);
        }
    } else {
        agenceVendeurNom.value = 'Aucune agence associée';
        console.warn('⚠️ Vendeur sans agence associée');
    }
}

// Fonction pour remplir le nom du vendeur
function remplirNomVendeur() {
    if (form.value.vendeur_id) {
        const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
        if (vendeur) {
            const prenom = vendeur.prenom || '';
            const nom = vendeur.nom || '';
            form.value.vendeur = (prenom + ' ' + nom).trim();
        } else {
            form.value.vendeur = '';
        }
    } else {
        form.value.vendeur = '';
    }
}

// Paramètre de facturation TTC
const facturationTTC = ref(false);

// Charger le paramètre de facturation
const chargerParametreFacturation = async () => {
    try {
        const response = await axiosInstance.get('/api/parametres-facturation');
        if (response.data.success && response.data.data) {
            facturationTTC.value = response.data.data.facturation_ttc || false;
        }
    } catch (error) {
        console.error('Erreur lors du chargement du paramètre de facturation:', error);
        facturationTTC.value = false; // Par défaut, mode HT
    }
};

onMounted(async () => {
    await Promise.all([chargerParametreFacturation(), rechargerDonnees()]);

    if (isEditMode.value) {
        initialiserDepuisFacture(props.initialDocument);
        return;
    }

    // Si l'utilisateur connecté est un commercial, pré-remplir automatiquement
    if (isCurrentUserCommercial.value && currentCommercialId.value) {
        form.value.commercial_id = currentCommercialId.value;
    }

    // Si l'utilisateur connecté est un vendeur, pré-remplir automatiquement
    if (isCurrentUserVendeur.value && currentVendeurId.value) {
        form.value.vendeur_id = currentVendeurId.value;
        form.value.vendeur = currentVendeurName.value; // Remplir le nom du vendeur

        // Initialiser l'agence du vendeur et charger les articles
        await initialiserAgenceVendeur();
    }
});

// État des sections accordion
const sectionsExpanded = ref({
    client: true, // Ouvert par défaut
    articles: true, // Ouvert par défaut
    taxes: false, // Fermé par défaut
    paiement: true, // Ouvert par défaut
});

// Fonction pour basculer une section
function toggleSection(section) {
    sectionsExpanded.value[section] = !sectionsExpanded.value[section];
}

const form = ref({
    client_type: 'client',
    client_id: '',
    client_detail: '',
    agence_id: '', // Sera rempli automatiquement avec l'agence du vendeur
    commercial_id: '',
    acheteur: '',
    vendeur_id: '', // Sera rempli automatiquement si l'utilisateur est un vendeur
    vendeur: '', // Gardé pour compatibilité avec le backend
    remise_active: false, // Nouveau champ pour activer la remise
    remise_id: '', // ID de la remise sélectionnée
    motif_remise_id: '', // ID du motif de remise sélectionné
    remise_global: 0, // Gardé pour compatibilité
    escompte_global: 0,
    tva_global: 0,
    precompte_global: 0, // Nouveau champ pour le précompte
    mode_paiement: '',
    acompte: 0,
    commentaire: '',
    articles: [],
});

function nomPersonne(personne) {
    if (!personne || typeof personne !== 'object') return '';
    return personne.nom_complet || [personne.prenom, personne.nom].filter(Boolean).join(' ') || personne.name || '';
}

function initialiserDepuisFacture(facture) {
    if (!facture) return;
    const client = facture.client;
    const agence = facture.agence || agences.value.find((item) => Number(item.id) === Number(facture.agence_id));
    const commercial = facture.commercial || commerciaux.value.find((item) => Number(item.id) === Number(facture.commercial_id));
    const vendeur =
        facture.vendeur && typeof facture.vendeur === 'object'
            ? facture.vendeur
            : vendeurs.value.find((item) => Number(item.id) === Number(facture.vendeur_id));
    const remiseHistorique =
        facture.remise_selectionnee ||
        remises.value.find((item) => Number(item.id) === Number(facture.remise_id)) ||
        remises.value.find((item) => Number(item.taux_remise) === Number(facture.remise));
    const motifsCompatibles = remiseHistorique
        ? motifsRemise.value.filter((motif) => remiseHistorique.motifs?.some((item) => Number(item.id) === Number(motif.id)))
        : [];
    const motifHistorique =
        facture.motif_remise ||
        motifsRemise.value.find((item) => Number(item.id) === Number(facture.motif_remise_id)) ||
        (motifsCompatibles.length === 1 ? motifsCompatibles[0] : null);

    form.value = {
        ...form.value,
        client_type: facture.client_id ? 'client' : 'comptoir',
        client_id: facture.client_id || '',
        client_detail: facture.client_detail || '',
        agence_id: facture.agence_id || '',
        commercial_id: facture.commercial_id || '',
        acheteur: facture.acheteur || '',
        vendeur_id: facture.vendeur_id || '',
        vendeur: nomPersonne(vendeur) || (typeof facture.vendeur === 'string' ? facture.vendeur : ''),
        remise_active: Number(facture.remise || 0) > 0,
        remise_id: remiseHistorique?.id || '',
        motif_remise_id: motifHistorique?.id || '',
        remise_global: Number(facture.remise || 0),
        escompte_global: Number(facture.escompte || 0),
        tva_global: Number(facture.tva || 0),
        precompte_global: Number(facture.precompte || 0),
        mode_paiement: facture.mode_paiement || '',
        acompte: Number(facture.acompte || 0),
        commentaire: facture.commentaire || '',
        articles: ensureArray(facture.lignes).map((ligne) => {
            const source = ligne.article || tousLesArticles.value.find((item) => Number(item.id) === Number(ligne.article_id)) || {};
            const quantite = Number(ligne.quantite || 0);
            return {
                ...source,
                nom: ligne.designation || source.nom || '',
                quantite,
                unite: ligne.unite || source.unite || '',
                type_prix: '',
                prix_vente_ht:
                    facturationTTC.value && quantite > 0
                        ? Number(ligne.montant_ttc || ligne.total_ligne_ttc || 0) / quantite
                        : Number(ligne.prix_vente_ht || 0),
                prix_pour: ligne.prix_pour || 'piece',
                multiplicateur: Number(ligne.multiplicateur || 1),
                remise: Number(ligne.remise || 0),
                taux_tva: Number(ligne.tva || facture.tva || 0),
                prix_detaillant: Number(source.prix_detailant || 0),
                stock_actuel: source.stock_actuel,
                stocks_par_agence: source.stocks_par_agence || [],
                suggestions: [],
            };
        }),
    };
    numeroFacture.value = facture.code_facture || numeroFacture.value;
    if (facture.date_facture || facture.created_at) {
        dateActuelle.value = new Date(facture.date_facture || facture.created_at).toLocaleString('fr-FR');
    }
    rechercheClient.value = client?.nom || facture.client_detail || '';
    rechercheCommercial.value = nomPersonne(commercial);
    commercialSelectionne.value = commercial || null;
    rechercheAgence.value = agence?.libelle || agence?.nom || '';
    agenceManuelleSelectionnee.value = agence || null;
    autresAgencesActive.value = Boolean(agence);
    rechercheVendeur.value = nomPersonne(vendeur);
    justificationRemiseInitiale.value = facture.justification_remise || motifHistorique?.description || '';
    calculerTotaux();
}

function addArticle() {
    form.value.articles.push({
        nom: '',
        quantite: 1,
        unite: '',
        type_prix: '',
        prix_vente_ht: 0,
        prix_pour: 'piece', // 'piece' ou 'pack' - précise pour quoi est le prix
        multiplicateur: 1,
        conditionnement_libelle: 'Pack',
        conditionnement_multiplicateur: 1,
        // Prix disponibles
        prix_grossiste: 0,
        prix_detaillant: 0,
        prix_relationnel: 0,
        prix_passager: 0,
        prix_supermarche: 0,
        prix_caviste: 0,
        prix_special: 0,
        stock_actuel: undefined,
        type: undefined, // Type d'article (service, marchandise, etc.)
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

    const articlesArray = ensureArray(tousLesArticles.value);
    ligne.suggestions = articlesArray.filter((article) => article && article.nom && article.nom.toLowerCase().includes(query.toLowerCase()));
}

function masquerSuggestions(ligne) {
    setTimeout(() => {
        ligne.suggestions = [];
    }, 200);
}

// Fonction pour formater les prix
function formaterPrix(prix) {
    if (prix === null || prix === undefined || isNaN(prix)) {
        return '0';
    }
    return Math.round(prix)
        .toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        })
        .replace(/\s/g, '.');
}

// Fonction pour calculer la quantité en pièces selon le prix_pour et le multiplicateur
function getQuantiteEnPieces(ligne) {
    if (!ligne || ligne.type === 'service') {
        return 0;
    }
    const quantite = parseFloat(ligne.quantite) || 0;
    const prixPour = ligne.prix_pour || 'piece';

    // Le stock est toujours en pièces dans la base de données
    // Si prix_pour = 'piece', la quantité est déjà en pièces (multiplicateur = 1, ignoré)
    // Si prix_pour = 'pack', il faut multiplier par le multiplicateur pour obtenir les pièces
    if (prixPour === 'pack') {
        const multiplicateur = parseFloat(ligne.multiplicateur);
        // Si le multiplicateur n'est pas défini ou est 0 en mode pack, retourner 0 pour éviter les calculs erronés
        if (!multiplicateur || multiplicateur <= 0) {
            return 0;
        }
        return quantite * multiplicateur;
    }
    // prix_pour = 'piece', la quantité est déjà en pièces (multiplicateur toujours = 1)
    return quantite;
}

// Fonction pour formater un nombre
function formatNombre(nombre) {
    if (nombre === null || nombre === undefined || isNaN(nombre)) {
        return '0';
    }
    return parseFloat(nombre).toLocaleString('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    });
}

// Fonction pour vérifier le stock (ignorer pour les services)
function verifierStock(ligne) {
    // Les services n'ont pas de stock, donc pas de vérification nécessaire
    if (ligne.type === 'service') {
        return;
    }

    // Calculer la quantité en pièces
    const quantiteEnPieces = getQuantiteEnPieces(ligne);

    // Le stock est toujours en pièces
    if (ligne.stock_actuel !== undefined && ligne.stock_actuel !== null && quantiteEnPieces > ligne.stock_actuel) {
        // Ajuster la quantité selon le prix_pour
        const prixPour = ligne.prix_pour || 'piece';
        const multiplicateur = parseFloat(ligne.multiplicateur) || 1;

        if (prixPour === 'pack') {
            // Si c'est en packs, réduire à la quantité de packs disponibles
            ligne.quantite = Math.floor(ligne.stock_actuel / multiplicateur);
        } else {
            // Si c'est en pièces, réduire directement
            ligne.quantite = ligne.stock_actuel;
        }
    }
    calculerTotaux();
}

function choisirArticle(index, article) {
    if (!article) return;

    const ligne = form.value.articles[index];
    ligne.nom = article.nom || '';
    ligne.type = article.type || 'marchandise';
    const conditionnement = conditionnementArticle(article);
    ligne.conditionnement = conditionnement.conditionnement;
    ligne.conditionnement_nom = conditionnement.conditionnement;
    ligne.conditionnement_libelle = conditionnement.libelle;
    ligne.conditionnement_multiplicateur = conditionnement.multiplicateur;
    ligne.unite = conditionnement.conditionnement;
    ligne.type_prix = '';
    ligne.prix_vente_ht = article.prix_vente_ht || 0;
    ligne.prix_pour = ligne.type === 'service' ? 'piece' : 'pack';

    ligne.multiplicateur = ligne.type === 'service' ? 1 : conditionnement.multiplicateur;
    ligne.unite = ligne.type === 'service' ? article.unite || 'Service' : conditionnement.libelle;

    // Pour les services, stock_actuel est null/undefined
    // Pour les autres articles, utiliser le stock réel
    ligne.stock_actuel =
        article.stock_actuel !== null && article.stock_actuel !== undefined ? article.stock_actuel : ligne.type === 'service' ? null : 0;
    ligne.stocks_par_agence = article.stocks_par_agence || []; // Copier les détails des stocks par agence

    // Copier tous les types de prix de l'article
    ligne.prix_achat = article.prix_achat || 0;
    ligne.prix_grossiste = article.prix_grossiste || 0;
    ligne.prix_detaillant = article.prix_detailant || 0;
    ligne.prix_relationnel = article.prix_relationnel || 0;
    ligne.prix_passager = article.prix_passager || 0;
    ligne.prix_supermarche = article.prix_supermarche || 0;
    ligne.prix_caviste = article.prix_caviste || 0;
    ligne.prix_special = article.prix_special || 0;

    // Prix par défaut : grossiste > détaillant > 0
    // Définir aussi le type_prix pour que la carte correspondante soit mise en évidence
    if (article.prix_grossiste && article.prix_grossiste > 0) {
        ligne.type_prix = 'grossiste';
        ligne.prix_vente_ht = article.prix_grossiste;
        ligne.prix_pour = 'pack'; // Les prix prédéfinis sont pour un pack
    } else if (article.prix_detailant && article.prix_detailant > 0) {
        ligne.type_prix = 'detailant';
        ligne.prix_vente_ht = article.prix_detailant;
        ligne.prix_pour = 'pack'; // Les prix prédéfinis sont pour un pack
    } else {
        ligne.type_prix = '';
        ligne.prix_vente_ht = 0;
    }

    ligne.suggestions = [];

    // Vérifier que la quantité ne dépasse pas le stock (uniquement pour les articles avec stock)
    // Le stock est toujours en pièces, donc on doit convertir la quantité en pièces
    if (ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined) {
        const prixPour = ligne.prix_pour || 'pack';
        const multiplicateur = parseFloat(ligne.multiplicateur) || Number(ligne.conditionnement_multiplicateur) || 1;

        if (prixPour === 'pack') {
            // Si on facture en packs, vérifier combien de packs complets on peut facturer
            const packsDisponibles = Math.floor(ligne.stock_actuel / multiplicateur);
            if (packsDisponibles === 0) {
                // Pas assez de stock pour un pack complet, passer en pièces
                ligne.prix_pour = 'piece';
                ligne.multiplicateur = 1;
                ligne.quantite = Math.min(ligne.quantite || 1, ligne.stock_actuel);
                console.warn(
                    `⚠️ Stock insuffisant pour un pack complet. Stock: ${ligne.stock_actuel} pièces, Pack requis: ${multiplicateur} pièces. Passage en mode "Pièce".`,
                );
            } else {
                // Limiter la quantité au nombre de packs disponibles
                ligne.quantite = Math.min(ligne.quantite || 1, packsDisponibles);
            }
        } else {
            // Si c'est en pièces, s'assurer que la quantité ne dépasse pas le stock
            const quantiteEnPieces = getQuantiteEnPieces(ligne);
            if (quantiteEnPieces > ligne.stock_actuel) {
                ligne.quantite = ligne.stock_actuel;
            }
        }
    }
}

const onTypePrixChange = (ligne) => {
    // Remplir automatiquement le champ de saisie selon le type de prix sélectionné
    const prixMap = {
        grossiste: ligne.prix_grossiste,
        detailant: ligne.prix_detaillant,
        relationnel: ligne.prix_relationnel,
        passager: ligne.prix_passager,
        supermarche: ligne.prix_supermarche,
        caviste: ligne.prix_caviste,
        special: ligne.prix_special,
    };

    if (ligne.type_prix && prixMap[ligne.type_prix] !== undefined && prixMap[ligne.type_prix] !== null) {
        ligne.prix_vente_ht = prixMap[ligne.type_prix];
        // Les prix prédéfinis sont toujours pour un pack
        ligne.prix_pour = 'pack';
        ligne.multiplicateur = Number(ligne.conditionnement_multiplicateur) || 1;
        calculerTotaux();
    }
};

// Fonction pour gérer le changement de prix_pour
function onPrixPourChange(ligne) {
    if (ligne.prix_pour === 'piece') {
        // Mode "Pièce" : mettre le multiplicateur à 1 et désactiver le champ
        ligne.multiplicateur = 1;
    } else if (ligne.prix_pour === 'pack') {
        ligne.multiplicateur = Number(ligne.conditionnement_multiplicateur) || 1;
    }

    // Vérifier et ajuster la quantité si nécessaire (seulement si le multiplicateur est défini en mode pack)
    if (ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined) {
        const prixPour = ligne.prix_pour || 'piece';
        const multiplicateur = parseFloat(ligne.multiplicateur);

        if (prixPour === 'pack') {
            // Si on passe en pack, vérifier que le multiplicateur est défini
            if (!multiplicateur || multiplicateur <= 0) {
                // Le multiplicateur n'est pas encore défini, ne pas vérifier le stock pour l'instant
                // L'utilisateur doit d'abord saisir le multiplicateur
                calculerTotaux();
                return; // Sortir de la fonction, on vérifiera le stock quand le multiplicateur sera saisi
            }

            // Vérifier combien de packs complets on peut facturer
            const packsDisponibles = Math.floor(ligne.stock_actuel / multiplicateur);
            if (packsDisponibles === 0) {
                // Pas assez de stock pour un pack complet, passer en pièces
                ligne.prix_pour = 'piece';
                ligne.multiplicateur = 1;
                ligne.quantite = Math.min(ligne.quantite, ligne.stock_actuel);
                window.$toast?.warning(
                    `Stock insuffisant : Vous avez seulement ${ligne.stock_actuel} ${conditionnementArticle(ligne).libelle} en stock. Impossible de facturer un ${conditionnementArticle(ligne).conditionnement} complet (${multiplicateur} ${conditionnementArticle(ligne).libelle}). Passage en mode "Pièce".`,
                );
            } else if (ligne.quantite > packsDisponibles) {
                // Réduire la quantité au nombre de packs disponibles
                ligne.quantite = packsDisponibles;
                window.$toast?.warning(
                    `Stock insuffisant : Vous pouvez facturer maximum ${packsDisponibles} ${conditionnementArticle(ligne).conditionnement} (${packsDisponibles * multiplicateur} ${conditionnementArticle(ligne).libelle} sur ${ligne.stock_actuel} disponibles).`,
                );
            }
        } else {
            // Si c'est en pièces, s'assurer que la quantité ne dépasse pas le stock
            const quantiteEnPieces = getQuantiteEnPieces(ligne);
            if (quantiteEnPieces > ligne.stock_actuel) {
                ligne.quantite = ligne.stock_actuel;
            }
        }
    }
    calculerTotaux();
}

// Fonction pour gérer le changement de multiplicateur
function onMultiplicateurChange(ligne) {
    // Si on est en mode "Pièce", forcer le multiplicateur à 1
    if (ligne.prix_pour === 'piece') {
        ligne.multiplicateur = 1;
        calculerTotaux();
        return;
    }

    // Vérifier que le multiplicateur est valide en mode "Pack"
    if (ligne.prix_pour === 'pack') {
        const multiplicateur = parseFloat(ligne.multiplicateur);
        if (!multiplicateur || multiplicateur <= 0) {
            // Multiplicateur invalide, ne pas continuer
            return;
        }
    }

    // Vérifier et ajuster la quantité si nécessaire
    if (ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined) {
        const quantiteEnPieces = getQuantiteEnPieces(ligne);
        if (quantiteEnPieces > ligne.stock_actuel) {
            // Ajuster la quantité selon le prix_pour
            const prixPour = ligne.prix_pour || 'piece';
            const multiplicateur = parseFloat(ligne.multiplicateur) || 1;

            if (prixPour === 'pack') {
                // Si c'est en packs, réduire à la quantité de packs disponibles
                const packsDisponibles = Math.floor(ligne.stock_actuel / multiplicateur);
                ligne.quantite = Math.max(0, packsDisponibles);
                if (packsDisponibles === 0) {
                    window.$toast?.warning(
                        `Stock insuffisant : Vous avez seulement ${ligne.stock_actuel} ${conditionnementArticle(ligne).libelle} en stock. Impossible de facturer un ${conditionnementArticle(ligne).conditionnement} complet (${multiplicateur} ${conditionnementArticle(ligne).libelle}).`,
                    );
                }
            } else {
                // Si c'est en pièces, réduire directement
                ligne.quantite = Math.max(0, ligne.stock_actuel);
            }
        }
    }
    calculerTotaux();
}

// Fonction pour gérer le changement de prix manuel
const onPrixManuelChange = (ligne, event) => {
    let valeur = event.target.value;

    // Remplacer les virgules par des points pour la conversion
    valeur = valeur.replace(/,/g, '.');

    // Enlever les espaces (séparateurs de milliers)
    valeur = valeur.replace(/\s/g, '');

    // Enlever les points utilisés comme séparateurs de milliers (conserver le dernier point comme décimal)
    // Si plusieurs points, garder le dernier comme séparateur décimal
    const pointCount = (valeur.match(/\./g) || []).length;
    if (pointCount > 1) {
        // Garder seulement le dernier point comme séparateur décimal
        const parts = valeur.split('.');
        const decimale = parts.pop();
        valeur = parts.join('') + '.' + decimale;
    }

    ligne.prix_vente_ht = parseFloat(valeur) || 0;
    // Réinitialiser le type de prix prédéfini quand on saisit manuellement
    ligne.type_prix = '';
    calculerTotaux();
};

const calculerTotalLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixVente = ligne.prix_vente_ht || 0;
    const prixPour = ligne.prix_pour || 'piece';
    const multiplicateur = parseFloat(ligne.multiplicateur) || 1;

    // Calcul : Le prix est déjà pour "prix_pour" (1 pièce ou 1 pack)
    // Le multiplicateur sert uniquement à connaître le nombre de pièces dans un pack (pour le stock)
    // Il ne doit PAS multiplier le montant
    // Si prix_pour = "pack" : Total = Quantité × Prix (prix pour 1 pack)
    // Si prix_pour = "piece" : Total = Quantité × Prix (prix pour 1 pièce)
    return quantite * prixVente;
};

// Fonction pour calculer le montant HT d'une ligne d'article
const calculerMontantHTLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixVente = ligne.prix_vente_ht || 0;
    const totalTTCBrut = quantite * prixVente;

    if (facturationTTC.value) {
        // Mode TTC : calculer le HT à partir du TTC
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVA = (form.value.tva_global || 0) / 100;
        const tauxPrecompte = (form.value.precompte_global || 0) / 100;
        const tauxTotal = 1 + tauxTVA + tauxPrecompte;

        if (tauxTotal > 1) {
            return totalTTCBrut / tauxTotal;
        } else {
            return totalTTCBrut;
        }
    } else {
        // Mode HT : le montant est déjà HT
        return totalTTCBrut;
    }
};

// Calcul du total brut selon le mode de facturation
const calculTotalBrut = computed(() => {
    return form.value.articles.reduce((total, art) => {
        return total + calculerTotalLigne(art);
    }, 0);
});

const calculRemise = computed(() => {
    if (facturationTTC.value) {
        // En mode TTC, la remise est calculée sur le TTC brut
        return (calculTotalBrut.value * (form.value.remise_global || 0)) / 100;
    } else {
        // En mode HT, la remise est calculée sur le HT brut
        return (calculTotalBrut.value * (form.value.remise_global || 0)) / 100;
    }
});

const calculEscompte = computed(() => {
    if (facturationTTC.value) {
        // En mode TTC, l'escompte est calculé sur le TTC après remise
        const baseApresRemise = calculTotalBrut.value - calculRemise.value;
        return (baseApresRemise * (form.value.escompte_global || 0)) / 100;
    } else {
        // En mode HT, l'escompte est calculé sur le HT après remise
        const baseApresRemise = calculTotalBrut.value - calculRemise.value;
        return (baseApresRemise * (form.value.escompte_global || 0)) / 100;
    }
});

// Calcul selon le mode de facturation (HT ou TTC)
const calculTotalHT = computed(() => {
    if (facturationTTC.value) {
        // Mode TTC : le total brut est TTC, on calcule le HT
        const totalTTCBrut = calculTotalBrut.value;
        // Appliquer remise et escompte sur le TTC
        const remiseTTC = (totalTTCBrut * (form.value.remise_global || 0)) / 100;
        const baseApresRemiseTTC = totalTTCBrut - remiseTTC;
        const escompteTTC = (baseApresRemiseTTC * (form.value.escompte_global || 0)) / 100;
        const totalTTCNet = baseApresRemiseTTC + escompteTTC;

        // Calculer le HT à partir du TTC net
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : TTC = HT * (1 + tauxTVA + tauxPrecompte)
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVA = (form.value.tva_global || 0) / 100;
        const tauxPrecompte = (form.value.precompte_global || 0) / 100;
        const tauxTotal = 1 + tauxTVA + tauxPrecompte;

        if (tauxTotal > 1) {
            return totalTTCNet / tauxTotal;
        } else {
            return totalTTCNet;
        }
    } else {
        // Mode HT : le total brut est HT (comportement actuel)
        return calculTotalBrut.value - calculRemise.value + calculEscompte.value;
    }
});

const calculTVA = computed(() => {
    return (calculTotalHT.value * (form.value.tva_global || 0)) / 100;
});

const calculPrecompte = computed(() => {
    return (calculTotalHT.value * (form.value.precompte_global || 0)) / 100;
});

const calculTTC = computed(() => {
    if (facturationTTC.value) {
        // Mode TTC : le total brut est déjà TTC (inclut HT + TVA + Précompte)
        // On applique remise et escompte sur le TTC
        const totalTTCBrut = calculTotalBrut.value;
        const totalTTCNet = totalTTCBrut - calculRemise.value + calculEscompte.value;
        // En mode TTC, le prix saisi est déjà TTC complet (inclut précompte), donc on retourne directement le TTC net
        return totalTTCNet;
    } else {
        // Mode HT : on ajoute TVA et précompte
        return calculTotalHT.value + calculTVA.value + calculPrecompte.value;
    }
});

const calculSolde = computed(() => calculTTC.value - (form.value.acompte || 0));

// Fonction vide pour compatibilité avec les événements @change dans le template
// Les computed properties se mettent à jour automatiquement
function calculerTotaux() {
    // Les computed properties (calculTotalHTBrut, calculRemise, calculTVA, etc.)
    // se recalculent automatiquement quand les données changent
    // Cette fonction est appelée pour forcer la réactivité si nécessaire
}

// Computed property pour le client sélectionné
const clientSelectionne = computed(() => {
    if (!form.value.client_id) return null;
    return clients.value.find((c) => c?.id === form.value.client_id);
});

// Computed property pour le taux de TVA formaté
const tauxTvaFormate = computed(() => {
    if (!form.value.tva_global) return '0';
    return form.value.tva_global.toString();
});

// Fonction pour gérer le changement de client
function onClientChange() {
    // Ne s'applique que pour les clients enregistrés
    if (form.value.client_type === 'client' && form.value.client_id && clientSelectionne.value) {
        // Appliquer automatiquement la TVA et le précompte du client
        const client = clientSelectionne.value;

        // Gérer le cas où taux_tva est un objet ou une valeur simple
        if (typeof client.taux_tva === 'object' && client.taux_tva !== null) {
            // Si c'est un objet, extraire le taux
            form.value.tva_global = parseFloat(client.taux_tva.taux_tva) || 0;
        } else {
            // Si c'est une valeur simple
            form.value.tva_global = parseFloat(client.taux_tva) || 0;
        }

        // Gérer le cas où taux_precompte est un objet ou une valeur simple
        if (typeof client.taux_precompte === 'object' && client.taux_precompte !== null) {
            // Si c'est un objet, extraire le taux
            form.value.precompte_global = parseFloat(client.taux_precompte.taux_precompte) || 0;
        } else {
            // Si c'est une valeur simple
            form.value.precompte_global = parseFloat(client.taux_precompte) || 0;
        }
    } else if (form.value.client_type === 'comptoir') {
        // Pour les clients comptoir, ne pas modifier la TVA et précompte (saisie manuelle)
        // Les taux restent inchangés
    } else {
        // Réinitialiser la TVA et le précompte si aucun client n'est sélectionné
        form.value.tva_global = 0;
        form.value.precompte_global = 0;
    }
}

// Fonction pour gérer le changement de type de client
function onClientTypeChange() {
    // Réinitialiser la sélection du client et la TVA
    form.value.client_id = '';
    form.value.client_detail = '';
    rechercheClient.value = '';

    // Réinitialiser la TVA selon le type de client
    if (form.value.client_type === 'comptoir') {
        // Pour les clients comptoir, laisser la TVA à 0 pour permettre la saisie manuelle
        form.value.tva_global = 0;
    } else {
        // Pour les clients enregistrés, réinitialiser la TVA
        form.value.tva_global = 0;
    }
}

// Autocomplétion des clients
function rechercherClients() {
    const terme = rechercheClient.value;

    if (!terme || terme.length === 0) {
        clientSuggestions.value = clients.value.slice(0, 20);
        return;
    }

    clientSuggestions.value = clients.value
        .filter(
            (client) =>
                (client.nom && client.nom.toLowerCase().includes(terme.toLowerCase())) ||
                (client.code && client.code.toLowerCase().includes(terme.toLowerCase())),
        )
        .slice(0, 20);
}

function selectionnerClient(client) {
    form.value.client_id = client.id;
    rechercheClient.value = client.nom;
    showClientSuggestions.value = false;
    onClientChange(); // clientSelectionne sera mis à jour automatiquement via le computed
}

function clearClientSelection() {
    form.value.client_id = '';
    rechercheClient.value = '';
    form.value.client_detail = ''; // Vider les précisions complémentaires
    form.value.tva_global = 0;
    form.value.precompte_global = 0;
}

function masquerSuggestionsClient() {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
}

// Autocomplétion des commerciaux
function rechercherCommerciaux() {
    const terme = rechercheCommercial.value?.trim() || '';

    // Toujours afficher les suggestions quand on tape
    showCommercialSuggestions.value = true;

    // Si pas de terme, afficher tous les commerciaux
    if (terme.length === 0) {
        commercialSuggestions.value = commerciaux.value;
        return;
    }

    // Filtrer dès la première lettre
    commercialSuggestions.value = commerciaux.value.filter((commercial) => {
        const nom = (commercial.nom || '').toLowerCase();
        const prenom = (commercial.prenom || '').toLowerCase();
        const nomComplet = `${nom} ${prenom}`.trim();
        const code = (commercial.code || '').toLowerCase();
        const email = (commercial.email || '').toLowerCase();
        const telephone = (commercial.telephone || '').toLowerCase();
        const telephonePortable = (commercial.telephone_portable || '').toLowerCase();
        const matricule = (commercial.matricule || '').toLowerCase();
        const termeLower = terme.toLowerCase();

        // Recherche dans le nom, prénom, nom complet, code, email, téléphone ou matricule
        return (
            nom.includes(termeLower) ||
            prenom.includes(termeLower) ||
            nomComplet.includes(termeLower) ||
            code.includes(termeLower) ||
            email.includes(termeLower) ||
            telephone.includes(termeLower) ||
            telephonePortable.includes(termeLower) ||
            matricule.includes(termeLower)
        );
    });
}

// Gérer les touches du clavier pour la navigation dans les suggestions
function handleCommercialKeydown(event) {
    if (event.key === 'Escape') {
        showCommercialSuggestions.value = false;
    }
    // Les autres touches (Enter, ArrowDown, ArrowUp) peuvent être gérées ici si nécessaire
}

function selectionnerCommercial(commercial) {
    commercialSelectionne.value = commercial;
    form.value.commercial_id = commercial.id;
    rechercheCommercial.value = `${commercial.nom} ${commercial.prenom}`;
    showCommercialSuggestions.value = false;
}

function clearCommercialSelection() {
    commercialSelectionne.value = null;
    form.value.commercial_id = '';
    rechercheCommercial.value = '';
}

function masquerSuggestionsCommercial() {
    setTimeout(() => {
        showCommercialSuggestions.value = false;
    }, 200);
}

// Autocomplétion des vendeurs (pour le modal)
function rechercherVendeurs() {
    const terme = (rechercheVendeur.value || '').trim();

    // Vérifier que vendeurs.value est bien un tableau
    if (!Array.isArray(vendeurs.value) || vendeurs.value.length === 0) {
        console.warn('Aucun vendeur disponible dans vendeurs.value:', vendeurs.value);
        vendeurSuggestions.value = [];
        showVendeurSuggestions.value = true;
        return;
    }

    // Si pas de terme, afficher tous les vendeurs (limités à 20)
    if (!terme || terme.length === 0) {
        vendeurSuggestions.value = vendeurs.value.slice(0, 20);
        showVendeurSuggestions.value = true;
        return;
    }

    // Filtrer les vendeurs selon le terme de recherche
    const termeLower = terme.toLowerCase();
    vendeurSuggestions.value = vendeurs.value
        .filter((vendeur) => {
            if (!vendeur) return false;

            // Construire le nom complet
            const nom = (vendeur.nom || '').trim();
            const prenom = (vendeur.prenom || '').trim();
            const nomComplet = vendeur.nom_complet || `${nom} ${prenom}`.trim();

            // Récupérer les autres champs de recherche
            const code = (vendeur.code || '').trim();
            const email = (vendeur.email || '').trim();

            // Recherche dans le nom, prénom, nom complet, code ou email
            return (
                nom.toLowerCase().includes(termeLower) ||
                prenom.toLowerCase().includes(termeLower) ||
                nomComplet.toLowerCase().includes(termeLower) ||
                code.toLowerCase().includes(termeLower) ||
                email.toLowerCase().includes(termeLower)
            );
        })
        .slice(0, 20);

    showVendeurSuggestions.value = true;
}

function selectionnerVendeurModal(vendeur) {
    form.value.vendeur_id = vendeur.id;
    const nomComplet = vendeur.nom_complet || `${vendeur.nom || ''} ${vendeur.prenom || ''}`.trim();
    form.value.vendeur = nomComplet;
    rechercheVendeur.value = nomComplet;

    // Fermer le modal
    showVendeurModal.value = false;
    showVendeurSuggestions.value = false;

    // Continuer avec la validation
    continuerValidation();
}

function fermerModalVendeur() {
    showVendeurModal.value = false;
    rechercheVendeur.value = '';
    vendeurSuggestions.value = [];
    showVendeurSuggestions.value = false;
}

// Fonction pour ouvrir le modal et charger les vendeurs
async function ouvrirModalVendeur() {
    showVendeurModal.value = true;
    rechercheVendeur.value = '';

    // Si la liste des vendeurs est vide, les recharger depuis l'API
    if (!Array.isArray(vendeurs.value) || vendeurs.value.length === 0) {
        try {
            const vendeursRes = await axiosInstance.get('/vendeurs', { params: { all: true } });
            vendeurs.value = Array.isArray(vendeursRes.data) ? vendeursRes.data : [];
        } catch (error) {
            console.error('Erreur lors du rechargement des vendeurs:', error);
            vendeurs.value = [];
        }
    }

    // Attendre que le modal soit rendu avant de rechercher les vendeurs
    setTimeout(() => {
        rechercherVendeurs();
    }, 100);
}

// Autocomplétion des caisses (pour le modal)
function rechercherCaisses() {
    const terme = rechercheCaisse.value;
    const caissesDisponibles = caissesAgenceSelectionnee.value;

    if (!terme || terme.length === 0) {
        caisseSuggestions.value = caissesDisponibles.slice(0, 20);
        showCaisseSuggestions.value = true;
        return;
    }

    caisseSuggestions.value = caissesDisponibles
        .filter((caisse) => {
            const nom = caisse.nom || caisse.nom_caisse || '';
            const agence = caisse.agence || '';
            const caissier = caisse.caissier || '';

            return (
                (nom.toLowerCase().includes(terme.toLowerCase()) ||
                    agence.toLowerCase().includes(terme.toLowerCase()) ||
                    caissier.toLowerCase().includes(terme.toLowerCase())) &&
                caisse.statut === 'active'
            );
        })
        .slice(0, 20);

    showCaisseSuggestions.value = true;
}

function selectionnerCaisseModal(caisse) {
    caisseSelectionnee.value = caisse;
    rechercheCaisse.value = caisse.nom || caisse.nom_caisse;

    // Fermer le modal
    showCaisseModal.value = false;
    showCaisseSuggestions.value = false;

    // Continuer avec la validation de la facture
    procederEnregistrementFacture();
}

function fermerModalCaisse() {
    showCaisseModal.value = false;
    rechercheCaisse.value = '';
    caisseSuggestions.value = [];
    showCaisseSuggestions.value = false;
}

// Fonction pour continuer la validation après sélection du vendeur
function continuerValidation() {
    // Remplir le nom du vendeur
    remplirNomVendeur();

    // Continuer avec le reste de la validation (récapitulatif)
    recapitulatif.value = {
        client:
            form.value.client_type === 'comptoir'
                ? `Client Comptoir - ${form.value.client_detail}`
                : clients.value.find((c) => c?.id === form.value.client_id)?.nom || 'Non défini',
        agence:
            autresAgencesActive.value && agenceManuelleSelectionnee.value
                ? agenceManuelleSelectionnee.value.libelle || agenceManuelleSelectionnee.value.nom
                : agences.value.find((a) => a?.id === form.value.agence_id)?.libelle || agenceVendeurNom.value || 'Non défini',
        commercial: commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom || 'Non défini',
        acheteur: form.value.acheteur,
        vendeur: (() => {
            const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
            return vendeur ? vendeur.nom_complet || (vendeur.prenom || '') + ' ' + (vendeur.nom || '') : 'Non défini';
        })(),
        totalHT: totalHTFormate.value,
        tva: totalTVAFormate.value,
        ttc: totalTTCFormate.value,
        acompte: formaterPrix(form.value.acompte || 0),
        solde: soldeFormate.value,
        articles: form.value.articles,
        paiement: getModePaiementLabel(form.value.mode_paiement),
    };
    showRecapModal.value = true;
}

// Autocomplétion des agences
function rechercherAgences() {
    const terme = rechercheAgence.value?.trim() || '';

    // Toujours afficher les suggestions quand on tape
    showAgenceSuggestions.value = true;

    // Si pas de terme, afficher toutes les agences (limitées à 20)
    if (terme.length === 0) {
        agenceSuggestions.value = agences.value.slice(0, 20);
        return;
    }

    // Filtrer dès la première lettre - inclure tous les types (agences, magasins, dépôts, entrepôts)
    agenceSuggestions.value = agences.value
        .filter((agence) => {
            const libelle = (agence.libelle || '').toLowerCase();
            const nom = (agence.nom || '').toLowerCase();
            const code = (agence.code || '').toLowerCase();
            const typeAgence = (agence.type_agence || '').toLowerCase();
            const termeLower = terme.toLowerCase();

            // Recherche dans le libellé, nom, code ou type d'agence
            return libelle.includes(termeLower) || nom.includes(termeLower) || code.includes(termeLower) || typeAgence.includes(termeLower);
        })
        .slice(0, 20);
}

async function selectionnerAgence(agence) {
    agenceManuelleSelectionnee.value = agence;
    rechercheAgence.value = agence.libelle || agence.nom;
    showAgenceSuggestions.value = false;

    // Mettre à jour l'agence dans le formulaire
    form.value.agence_id = agence.id;
    caisseSelectionnee.value = null;
    rechercheCaisse.value = '';
    caisseSuggestions.value = [];

    // Régénérer le numéro de facture avec l'agence et la ville sélectionnées
    numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);

    // Charger les articles de cette agence
    await chargerArticlesParAgence(agence.id);
}

function clearAgenceSelection() {
    agenceManuelleSelectionnee.value = null;
    rechercheAgence.value = '';

    // Revenir à l'agence automatique du vendeur
    if (currentVendeurAgenceId.value) {
        form.value.agence_id = currentVendeurAgenceId.value;

        // Régénérer le numéro de facture avec l'agence du vendeur
        const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
        if (agence) {
            numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);
        }

        chargerArticlesParAgence(currentVendeurAgenceId.value);
    } else {
        form.value.agence_id = '';
        tousLesArticles.value = [];
    }
}

function masquerSuggestionsAgence() {
    setTimeout(() => {
        showAgenceSuggestions.value = false;
    }, 200);
}

// Gérer les touches du clavier pour la navigation dans les suggestions d'agences
function handleAgenceKeydown(event) {
    if (event.key === 'Escape') {
        showAgenceSuggestions.value = false;
    }
    // Les autres touches (Enter, ArrowDown, ArrowUp) peuvent être gérées ici si nécessaire
}

// Fonction pour gérer le changement de l'état de la checkbox "Autres agences"
async function onAutresAgencesChange() {
    if (autresAgencesActive.value) {
        // Case cochée : permettre la sélection manuelle
        // Réinitialiser la sélection manuelle
        agenceManuelleSelectionnee.value = null;
        rechercheAgence.value = '';
        // Vider les articles en attendant la sélection d'une agence
        tousLesArticles.value = [];
    } else {
        // Case décochée : revenir à l'agence automatique
        agenceManuelleSelectionnee.value = null;
        rechercheAgence.value = '';

        // Réinitialiser à l'agence du vendeur
        if (currentVendeurAgenceId.value) {
            form.value.agence_id = currentVendeurAgenceId.value;

            // Régénérer le numéro de facture avec l'agence du vendeur
            const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
            if (agence) {
                numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);
            }

            await chargerArticlesParAgence(currentVendeurAgenceId.value);
        }
    }
}

// Computed properties pour les remises
const remiseSelectionnee = computed(() => {
    if (!form.value.remise_id) return null;
    return remises.value.find((r) => r.id === form.value.remise_id);
});

const motifSelectionne = computed(() => {
    if (!form.value.motif_remise_id) return null;
    return motifsRemise.value.find((m) => m.id === form.value.motif_remise_id);
});

// Computed properties pour formater les prix
const totalHTFormate = computed(() => formaterPrix(calculTotalHT.value));
const totalTVAFormate = computed(() => formaterPrix(calculTVA.value));
const totalTTCFormate = computed(() => formaterPrix(calculTTC.value));
const soldeFormate = computed(() => formaterPrix(calculSolde.value));

function ouvrirRecapitulatif() {
    // Validation des champs obligatoires
    const erreurs = [];

    // Vérifier le type de client et les champs associés
    if (form.value.client_type === 'client' && !form.value.client_id) {
        erreurs.push('Veuillez sélectionner un client');
    } else if (form.value.client_type === 'comptoir' && !form.value.client_detail.trim()) {
        erreurs.push('Veuillez saisir les détails du client comptoir');
    }

    // Le commercial est maintenant optionnel, donc pas de vérification

    // Vérifier l'agence
    if (!form.value.agence_id) {
        erreurs.push('Veuillez sélectionner une agence');
    }

    // Vérifier l'acheteur
    if (!form.value.acheteur.trim()) {
        erreurs.push("Veuillez saisir le nom de l'acheteur");
    }

    // Vérifier le vendeur - Si l'utilisateur n'est pas un vendeur et qu'aucun vendeur n'est sélectionné
    if (!form.value.vendeur_id) {
        // Si l'utilisateur n'est pas un vendeur, ouvrir le modal de sélection
        if (!isCurrentUserVendeur.value) {
            // Ne pas ajouter à erreurs, on va ouvrir le modal
            // On valide d'abord les autres champs
        } else {
            // Si c'est un vendeur mais que vendeur_id n'est pas rempli (cas anormal)
            erreurs.push('Veuillez sélectionner un vendeur');
        }
    } else {
        // Remplir le nom du vendeur avant validation
        remplirNomVendeur();
    }

    // Vérifier le mode de paiement
    if (!form.value.mode_paiement) {
        erreurs.push('Veuillez sélectionner un mode de paiement');
    }

    // Vérifier la remise si activée
    if (form.value.remise_active && !isEditMode.value) {
        if (!form.value.remise_id) {
            erreurs.push('Veuillez sélectionner un type de remise');
        }
        if (!form.value.motif_remise_id) {
            erreurs.push('Veuillez sélectionner un motif de remise');
        }
        // La justification est automatiquement remplie avec la description du motif
    }

    // Vérifier qu'il y a au moins un article
    if (form.value.articles.length === 0) {
        erreurs.push('Veuillez ajouter au moins un article');
    }

    // Vérifier que tous les articles ont un nom
    const articlesSansNom = form.value.articles.filter((art) => !art.nom.trim());
    if (articlesSansNom.length > 0) {
        erreurs.push('Tous les articles doivent avoir un nom');
    }

    // Vérifier que les articles en mode "Pack" ont un multiplicateur valide (> 0 et > 1)
    const articlesAvecMultiplicateurInvalide = form.value.articles.filter(
        (art) =>
            art.nom &&
            art.type !== 'service' &&
            art.prix_pour === 'pack' &&
            (!art.multiplicateur || art.multiplicateur === 0 || art.multiplicateur === 1),
    );
    if (articlesAvecMultiplicateurInvalide.length > 0) {
        const nomsArticles = articlesAvecMultiplicateurInvalide.map((art) => art.nom).join(', ');
        erreurs.push(`Les articles suivants facturés en "Pack" doivent avoir un multiplicateur valide (> 1) : ${nomsArticles}`);
    }

    // Afficher les erreurs s'il y en a
    if (erreurs.length > 0) {
        window.$toast?.error('Erreurs de validation : ' + erreurs.join(' · '));
        return;
    }

    // Vérifier si tous les articles ont un stock suffisant (exclure les services)
    const articlesSansStock = form.value.articles.filter(
        (art) =>
            art.nom &&
            art.type !== 'service' && // Exclure les services de la vérification de stock
            art.stock_actuel !== null &&
            art.stock_actuel !== undefined &&
            getQuantiteEnPieces(art) > art.stock_actuel,
    );

    if (articlesSansStock.length > 0) {
        const nomsArticles = articlesSansStock.map((art) => art.nom).join(', ');
        window.$toast?.error(`Impossible de valider la facture. Les articles suivants dépassent le stock disponible : ${nomsArticles}`);
        return;
    }

    // Si aucun vendeur n'est sélectionné et que l'utilisateur n'est pas un vendeur, ouvrir le modal
    if (!form.value.vendeur_id && !isCurrentUserVendeur.value) {
        ouvrirModalVendeur();
        return;
    }

    recapitulatif.value = {
        client:
            form.value.client_type === 'comptoir'
                ? `Client Comptoir - ${form.value.client_detail}`
                : clients.value.find((c) => c?.id === form.value.client_id)?.nom || 'Non défini',
        agence:
            autresAgencesActive.value && agenceManuelleSelectionnee.value
                ? agenceManuelleSelectionnee.value.libelle || agenceManuelleSelectionnee.value.nom
                : agences.value.find((a) => a?.id === form.value.agence_id)?.libelle || agenceVendeurNom.value || 'Non défini',
        commercial: commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom || 'Non défini',
        acheteur: form.value.acheteur,
        vendeur: (() => {
            const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
            return vendeur ? (vendeur.prenom || '') + ' ' + (vendeur.nom || '') : 'Non défini';
        })(),
        totalHT: totalHTFormate.value,
        tva: totalTVAFormate.value,
        ttc: totalTTCFormate.value,
        acompte: formaterPrix(form.value.acompte || 0),
        solde: soldeFormate.value,
        articles: form.value.articles,
        paiement: getModePaiementLabel(form.value.mode_paiement),
    };
    showRecapModal.value = true;
}

function resetForm() {
    form.value = {
        client_type: 'client',
        client_id: '',
        client_detail: '',
        agence_id: '',
        commercial_id: '',
        acheteur: '',
        vendeur_id: '',
        vendeur: '',
        remise_active: false,
        remise_id: '',
        motif_remise_id: '',
        remise_global: 0,
        escompte_global: 0,
        tva_global: 0,
        precompte_global: 0,
        mode_paiement: '',
        acompte: 0,
        articles: [],
    };

    // Réinitialiser aussi la sélection de caisse
    caisseSelectionnee.value = null;

    // Réinitialiser les variables de sélection d'agence
    autresAgencesActive.value = false;
    agenceManuelleSelectionnee.value = null;
    rechercheAgence.value = '';
    showAgenceSuggestions.value = false;

    // Mettre à jour la date actuelle
    dateActuelle.value = new Date().toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });

    // Vider la liste des articles
    tousLesArticles.value = [];

    // Recharger les données et réinitialiser l'agence du vendeur
    rechargerDonnees().then(() => {
        // Réinitialiser l'agence du vendeur et le numéro de facture
        if (isCurrentUserVendeur.value && currentVendeurId.value) {
            // Remettre le vendeur automatiquement
            form.value.vendeur_id = currentVendeurId.value;
            form.value.vendeur = currentVendeurName.value;

            // Réinitialiser l'agence
            initialiserAgenceVendeur();
        } else {
            // Si ce n'est pas un vendeur, générer un numéro de facture par défaut
            numeroFacture.value = genererNumeroFacture();
        }
    });
}

function demanderReinitialisation() {
    showResetConfirm.value = true;
}

function confirmerReinitialisation() {
    showResetConfirm.value = false;
    resetForm();
    window.$toast?.success('Formulaire réinitialisé.');
}

// Fonction pour gérer le changement de vendeur
function onVendeurChange() {
    if (form.value.vendeur_id) {
        const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
        if (vendeur) {
            form.value.vendeur = (vendeur.prenom || '') + ' ' + (vendeur.nom || '');
        }
    } else {
        form.value.vendeur = '';
    }
}

// Fonction pour gérer l'activation/désactivation de la remise
function onRemiseActiveChange() {
    if (!form.value.remise_active) {
        // Réinitialiser les champs de remise
        form.value.remise_id = '';
        form.value.motif_remise_id = '';
        form.value.remise_global = 0;
    }
}

// Fonction pour gérer le changement de remise
function onRemiseChange() {
    if (form.value.remise_id && remiseSelectionnee.value) {
        // Appliquer le taux de remise automatiquement
        const remise = remiseSelectionnee.value;
        if (remise.type_remise === 'pourcentage') {
            form.value.remise_global = remise.taux_remise;
        } else if (remise.type_remise === 'montant_fixe') {
            // Pour les montants fixes, calculer le pourcentage équivalent
            const totalBrut = calculTotalBrut.value;
            if (totalBrut > 0) {
                form.value.remise_global = (remise.taux_remise / totalBrut) * 100;
            }
        }
    } else {
        form.value.remise_global = 0;
    }
}

// Fonction pour récupérer la description d'un motif
function getMotifDescription(motif) {
    return motif?.description || justificationRemiseInitiale.value || null;
}

// Fonction pour gérer le changement de motif de remise
function onMotifRemiseChange() {
    // Cette fonction peut être utilisée pour des validations ou actions supplémentaires
}

// Fonction pour formater les labels des modes de paiement
function getModePaiementLabel(libelle) {
    if (!libelle) return 'Non spécifié';

    const labels = {
        espece: 'Espèces',
        cheque: 'Chèque',
        virement: 'Virement',
        mobile: 'Mobile Money',
        non_specifie: 'Non spécifié',
    };
    return labels[libelle] || libelle;
}

async function confirmerFacture() {
    try {
        // Créer le payload avec tous les champs nécessaires
        // Note: La sélection de caisse se fera lors de la VALIDATION de la facture, pas à sa création en brouillon
        const selectedClient = clients.value?.find((c) => String(c?.id) === String(form.value.client_id));
        const selectedAgence = agences.value?.find((a) => String(a?.id) === String(form.value.agence_id));
        const selectedCommercial = commerciaux.value?.find((c) => String(c?.id) === String(form.value.commercial_id));
        const selectedVendeur = vendeurs.value?.find((v) => String(v?.id) === String(form.value.vendeur_id));
        const selectedRemise = remises.value?.find((r) => String(r?.id) === String(form.value.remise_id));
        const selectedMotifRemise = motifsRemise.value?.find((m) => String(m?.id) === String(form.value.motif_remise_id));
        const payload = {
            client_type: form.value.client_type,
            client_id: form.value.client_id,
            client_uuid: selectedClient?.uuid ?? form.value.client_uuid ?? null,
            client_detail: form.value.client_detail,
            agence_id: form.value.agence_id,
            agence_uuid: selectedAgence?.uuid ?? form.value.agence_uuid ?? null,
            commercial_id: form.value.commercial_id,
            commercial_uuid: selectedCommercial?.uuid ?? null,
            acheteur: form.value.acheteur,
            vendeur_id: form.value.vendeur_id,
            vendeur_uuid: selectedVendeur?.uuid ?? null,
            vendeur: form.value.vendeur,
            type_document: 'bon_livraison', // Définir explicitement le type de document
            remise_active: form.value.remise_active,
            remise_id: form.value.remise_id,
            remise_uuid: selectedRemise?.uuid ?? null,
            motif_remise_id: form.value.motif_remise_id,
            motif_remise_uuid: selectedMotifRemise?.uuid ?? null,
            remise_global: form.value.remise_global,
            escompte_global: form.value.escompte_global,
            tva_global: form.value.tva_global,
            precompte_global: form.value.precompte_global,
            mode_paiement: form.value.mode_paiement,
            acompte: form.value.acompte,
            commentaire: form.value.commentaire,
            articles: form.value.articles.map((a) => ({
                ...a,
                article_uuid: a.article_uuid ?? articlesDisponibles.value?.find((art) => String(art?.id) === String(a.article_id))?.uuid ?? null,
            })),
        };

        // Ajouter les informations de remise si activée
        if (form.value.remise_active) {
            payload.remise_info = {
                remise_id: form.value.remise_id,
                remise_uuid: selectedRemise?.uuid ?? null,
                motif_remise_id: form.value.motif_remise_id,
                motif_remise_uuid: selectedMotifRemise?.uuid ?? null,
                justification: getMotifDescription(motifSelectionne.value) || '',
                remise_selectionnee: remiseSelectionnee.value,
                motif_selectionne: motifSelectionne.value,
            };
        }

        // Validation supplémentaire avant envoi
        if (form.value.client_type === 'comptoir' && !form.value.client_detail.trim()) {
            throw new Error('Les détails du client comptoir sont requis');
        }

        const response = isEditMode.value
            ? await axiosInstance.put(`/factures/${props.initialDocument.id}/modifier-brouillon`, payload)
            : await axiosInstance.post('/vente-articles', payload);

        window.$toast?.success(
            isEditMode.value
                ? response.data.message || 'Facture modifiée avec succès.'
                : `Facture enregistrée en brouillon ! Numéro : ${response.data.code_facture} — Brouillon (en attente de validation)`,
        );
        if (isEditMode.value) {
            emit('saved', response.data.facture);
            emit('updated', response.data.facture);
        } else {
            resetForm();
            await rechargerDonnees(); // Recharger les données après la validation
        }
    } catch (error) {
        console.error("Erreur d'enregistrement :", error);
        window.$toast?.error("Erreur lors de l'enregistrement de la facture");
    } finally {
        showRecapModal.value = false;
    }
}
</script>

<style scoped>
input:read-only {
    background-color: #f3f4f6;
}
</style>
