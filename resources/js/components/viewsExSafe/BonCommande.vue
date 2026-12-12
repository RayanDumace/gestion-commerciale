<template>
    <DocumentFormLayout
        :title="isEditMode ? 'Modifier le Bon de Commande' : 'Nouveau Bon de Commande'"
        eyebrow="Gestion commerciale · Ventes"
        tone="emerald"
        compact
    >
        <template #icon>
            <FileText class="h-5 w-5" />
        </template>

        <template #actions>
            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                {{ isEditMode ? 'Modification' : 'Brouillon' }}
            </span>
            <button
                type="button"
                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                @click="demanderReinitialisation"
            >
                Réinitialiser
            </button>
        </template>

        <template #meta>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                    <Hash class="h-3.5 w-3.5 text-slate-400" />
                    <span class="font-mono font-semibold text-slate-700">{{ numeroBonCommande }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <FileText class="h-3.5 w-3.5 text-slate-400" />
                    {{ dateActuelle }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <Boxes class="h-3.5 w-3.5 text-slate-400" />
                    {{ form.articles.length }} ligne(s)
                </span>
            </div>
        </template>

        <div v-if="isLoading" class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white py-16 shadow-sm">
            <div class="h-9 w-9 animate-spin rounded-full border-2 border-emerald-100 border-b-emerald-600"></div>
            <span class="text-sm text-slate-500">Chargement des données…</span>
        </div>

        <template v-else>
            <FormSection title="Informations, client & agence" tone="emerald" step="1" overflow-visible compact class="relative z-50">
                <template #actions>
                    <button
                        type="button"
                        @click="ouvrirModal('informations')"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                    >
                        <Pencil v-if="informationsRenseignees" class="h-4 w-4" />
                        <Plus v-else class="h-4 w-4" />
                        {{ informationsRenseignees ? 'Modifier' : 'Définir' }}
                    </button>
                </template>

                <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                    <section class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                            <Users class="h-3.5 w-3.5" />Client & commercial
                        </h3>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-white px-2.5 py-2">
                                <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Type</p>
                                <p class="mt-0.5 truncate text-xs font-semibold text-slate-800">
                                    {{ form.client_type === 'client' ? 'Client enregistré' : 'Client comptoir' }}
                                </p>
                            </div>
                            <div
                                class="min-w-0 rounded-lg border px-2.5 py-2"
                                :class="clientManquant ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-slate-100 bg-white'"
                            >
                                <p class="text-[9px] font-bold tracking-wider uppercase" :class="clientManquant ? 'text-rose-600' : 'text-slate-400'">
                                    Client
                                </p>
                                <p class="mt-0.5 truncate text-xs font-semibold" :class="clientManquant ? 'text-rose-700' : 'text-slate-800'">
                                    {{ clientPrincipalNom }}
                                </p>
                            </div>
                            <div
                                class="min-w-0 rounded-lg border px-2.5 py-2"
                                :class="acheteurManquant ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-slate-100 bg-white'"
                            >
                                <p
                                    class="text-[9px] font-bold tracking-wider uppercase"
                                    :class="acheteurManquant ? 'text-rose-600' : 'text-slate-400'"
                                >
                                    Acheteur *
                                </p>
                                <p class="mt-0.5 truncate text-xs font-semibold" :class="acheteurManquant ? 'text-rose-700' : 'text-slate-800'">
                                    {{ form.acheteur || 'Non renseigné' }}
                                </p>
                            </div>
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-white px-2.5 py-2">
                                <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Commercial</p>
                                <p class="mt-0.5 truncate text-xs font-semibold text-slate-800">{{ currentUserName || 'Non renseigné' }}</p>
                            </div>
                        </div>
                        <div
                            v-if="form.client_type === 'comptoir' && form.client_detail"
                            class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs text-slate-600"
                        >
                            <span class="inline-flex min-w-0 items-center gap-1.5 font-semibold text-emerald-800">
                                <Check class="h-3.5 w-3.5 shrink-0 text-emerald-600" />
                                <span class="max-w-[180px] truncate" :title="form.client_detail">{{ form.client_detail }}</span>
                            </span>
                        </div>
                        <p v-if="form.reference_externe" class="mt-2 text-[11px] text-slate-500">
                            Proforma de référence :
                            <span class="font-mono font-semibold text-slate-700">{{ form.reference_externe }}</span>
                        </p>
                    </section>

                    <section class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-3">
                        <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-wider text-indigo-500 uppercase">
                            <Building class="h-3.5 w-3.5" />Agence, paiement & livraison
                        </h3>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div
                                class="min-w-0 rounded-lg border px-2.5 py-2"
                                :class="agenceManquante ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-indigo-100/70 bg-white'"
                            >
                                <p
                                    class="text-[9px] font-bold tracking-wider uppercase"
                                    :class="agenceManquante ? 'text-rose-600' : 'text-indigo-400'"
                                >
                                    Agence / magasin / dépôt
                                </p>
                                <p class="mt-0.5 truncate text-xs font-semibold" :class="agenceManquante ? 'text-rose-700' : 'text-indigo-900'">
                                    {{ agenceNom }}
                                </p>
                            </div>
                            <div
                                class="min-w-0 rounded-lg border px-2.5 py-2"
                                :class="modePaiementManquant ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-indigo-100/70 bg-white'"
                            >
                                <p
                                    class="text-[9px] font-bold tracking-wider uppercase"
                                    :class="modePaiementManquant ? 'text-rose-600' : 'text-indigo-400'"
                                >
                                    Mode de paiement *
                                </p>
                                <p class="mt-0.5 truncate text-xs font-semibold" :class="modePaiementManquant ? 'text-rose-700' : 'text-indigo-900'">
                                    {{ modePaiementNom }}
                                </p>
                            </div>
                            <div class="min-w-0 rounded-lg border border-indigo-100/70 bg-white px-2.5 py-2">
                                <p class="text-[9px] font-bold tracking-wider text-indigo-400 uppercase">Livraison souhaitée</p>
                                <p class="mt-0.5 truncate text-xs font-semibold text-indigo-900">
                                    {{ form.date_livraison_souhaitee ? formaterDate(form.date_livraison_souhaitee) : 'Non définie' }}
                                </p>
                            </div>
                        </div>
                    </section>
                </div>
            </FormSection>

            <FormSection title="Articles, taxes & commentaire" tone="purple" step="2" overflow-visible compact class="relative z-40">
                <template #actions>
                    <button
                        type="button"
                        @click="ouvrirModal('articles-taxes')"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-purple-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700"
                    >
                        <Pencil v-if="form.articles.length > 0 || taxesRenseignees" class="h-4 w-4" />
                        <Plus v-else class="h-4 w-4" />
                        {{ form.articles.length > 0 || taxesRenseignees ? 'Modifier' : 'Définir' }}
                    </button>
                </template>

                <div class="space-y-3">
                    <div
                        class="rounded-xl border p-3"
                        :class="
                            articlesObligatoiresManquants ? 'border-rose-300 bg-rose-50/70 ring-1 ring-rose-200' : 'border-purple-200 bg-purple-50/40'
                        "
                    >
                        <h3
                            class="mb-2 flex items-center gap-2 text-xs font-bold tracking-wider uppercase"
                            :class="articlesObligatoiresManquants ? 'text-rose-600' : 'text-purple-500'"
                        >
                            <Boxes class="h-4 w-4" /> Articles commandés
                        </h3>
                        <div
                            v-if="form.articles.length === 0"
                            class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-slate-500"
                        >
                            Aucun article.
                        </div>
                        <div v-else class="space-y-2">
                            <div
                                v-for="(ligne, index) in form.articles"
                                :key="index"
                                class="flex min-w-0 items-center gap-3 rounded-xl border px-3 py-2.5 sm:gap-5"
                                :class="
                                    !ligne.nom?.trim() || Number(ligne.quantite) <= 0 || Number(ligne.prix_vente_ht) <= 0
                                        ? 'border-rose-300 bg-rose-50'
                                        : 'border-slate-200 bg-white'
                                "
                            >
                                <div class="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-4 gap-y-0.5 text-left">
                                    <p class="min-w-0 truncate text-sm font-semibold text-slate-900">{{ ligne.nom || 'Article sans nom' }}</p>
                                    <p class="text-xs text-slate-500">
                                        <span class="font-semibold">{{ displayNumber(ligne.quantite || 0) }}</span>
                                        {{ ligne.unite || uniteLigne(ligne) || 'unité' }}
                                        · PU {{ formatMontant(ligne.prix_vente_ht || 0) }} · PT
                                        {{ formatMontant(facturationTTC ? ligne.total_ligne_ttc || 0 : ligne.total_ligne_ht || 0) }} FCFA
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-purple-50 px-3 py-1.5 text-sm font-bold text-purple-800">
                                    {{ formatMontant(facturationTTC ? ligne.total_ligne_ttc || 0 : ligne.total_ligne_ht || 0) }} FCFA
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-100 bg-amber-50/40 p-3">
                        <h3 class="mb-2 flex items-center gap-2 text-xs font-bold tracking-wider text-amber-600 uppercase">
                            <Calculator class="h-4 w-4" /> Taxes & conditions
                        </h3>
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-600">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-slate-500">Remise</span>
                                <span class="font-semibold text-amber-900">{{ displayNumber(form.remise || 0) }} %</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-slate-500">Escompte</span>
                                <span class="font-semibold text-amber-900">{{ displayNumber(form.escompte || 0) }} %</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-slate-500">TVA</span>
                                <span class="font-semibold text-amber-900">{{ displayNumber(form.tva || 0) }} %</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-slate-500">Précompte</span>
                                <span class="font-semibold text-amber-900">{{ displayNumber(form.precompte || 0) }} %</span>
                            </div>
                        </div>
                        <p v-if="form.commentaire?.trim()" class="mt-2 line-clamp-2 text-[11px] text-slate-500">
                            <span class="font-semibold text-slate-600">Commentaire :</span> {{ form.commentaire }}
                        </p>
                        <p v-else class="mt-2 text-[11px] text-slate-400">Section optionnelle. Remises, taxes et commentaire.</p>
                    </div>
                </div>
            </FormSection>
        </template>

        <template #summary>
            <SummaryPanel title="Récapitulatif">
                <SummaryRow label="Numéro" :value="numeroBonCommande" tone="strong" />
                <SummaryRow label="Date" :value="dateActuelle" />
                <SummaryRow label="Client" :value="clientSelectionne?.nom || form.client_detail || 'Non sélectionné'" />
                <SummaryRow label="Agence" :value="agenceNom" :tone="form.agence_id ? 'success' : 'warning'" />
                <SummaryRow label="Articles" :value="`${form.articles.length} ligne(s)`" />
                <template #footer>
                    <SalesDocumentFilledFields :document="form" class="mb-4" />
                    <div
                        v-if="facturationTTC"
                        class="mb-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-center text-xs font-semibold text-blue-700"
                    >
                        Mode TTC activé
                    </div>
                    <dl class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">{{ facturationTTC ? 'Total HT (calculé)' : 'Total HT' }}</dt>
                            <dd class="font-semibold text-slate-800">{{ formatMontant(totaux.total_ht) }} FCFA</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">TVA ({{ facturationTTC ? 'incluse' : '+' }}{{ form.tva }}%)</dt>
                            <dd class="font-semibold text-slate-800">{{ facturationTTC ? '' : '+' }}{{ formatMontant(totaux.montant_tva) }} FCFA</dd>
                        </div>
                        <div v-if="form.precompte > 0" class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Précompte ({{ facturationTTC ? 'inclus' : '+' }}{{ displayNumber(form.precompte) }}%)</dt>
                            <dd class="font-semibold text-slate-800">
                                {{ facturationTTC ? '' : '+' }}{{ formatMontant(totaux.montant_precompte) }} FCFA
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-3">
                            <dt class="text-base font-bold text-slate-900">Total TTC</dt>
                            <dd class="text-lg font-bold text-emerald-600">{{ formatMontant(totaux.total_ttc) }} FCFA</dd>
                        </div>
                    </dl>
                </template>
            </SummaryPanel>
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
                :disabled="isSaving || !isFormValid"
                class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
            >
                {{ isSaving ? 'Enregistrement…' : isEditMode ? 'Enregistrer les modifications' : 'Enregistrer en brouillon' }}
            </button>
        </template>
    </DocumentFormLayout>

    <Teleport to="body">
        <div
            v-if="activeModal === 'informations'"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-bc-informations-title"
            @click.self="annulerModal"
            @keydown.esc="annulerModal"
        >
            <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                <div
                    class="flex shrink-0 items-center justify-between gap-4 border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-slate-50 px-4 py-3 sm:px-5"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-emerald-100"
                        >
                            <Users class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold tracking-[0.14em] text-emerald-600 uppercase">Référence, client & agence</p>
                            <h2 id="modal-bc-informations-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">
                                Renseigner les informations du bon de commande
                            </h2>
                            <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">
                                Toutes les données sont récapitulées sur la fiche principale après validation.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="annulerModal"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-slate-700"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="overflow-y-auto bg-slate-50/80 p-3 sm:p-4">
                    <FormSection
                        title="Document de référence"
                        tone="slate"
                        step="1"
                        overflow-visible
                        compact
                        class="rounded-2xl border border-slate-200 bg-white shadow-sm"
                    >
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Proforma de référence</label>
                            <input
                                v-model="form.reference_externe"
                                @input="rechercherProformas"
                                @focus="showProformaSuggestions = true"
                                @blur="masquerSuggestionsProforma"
                                type="text"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                placeholder="Ex : PR0102251012143025"
                            />
                            <div
                                v-if="showProformaSuggestions && proformaSuggestions.length > 0"
                                class="mt-2 max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg ring-1 ring-slate-100"
                            >
                                <div
                                    v-for="proforma in proformaSuggestions"
                                    :key="proforma.id"
                                    @mousedown="selectionnerProforma(proforma)"
                                    class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-emerald-50"
                                >
                                    <div class="font-medium text-slate-900">{{ proforma.code_proforma || proforma.code_facture }}</div>
                                    <div class="text-xs text-slate-500">
                                        Client : {{ proforma.client?.nom || proforma.client_detail || 'N/A' }} ·
                                        {{ formatMontant(proforma.total_ttc) }} FCFA
                                    </div>
                                </div>
                            </div>
                        </div>
                    </FormSection>

                    <FormSection
                        title="Client & commercial"
                        tone="emerald"
                        step="2"
                        overflow-visible
                        compact
                        class="mt-3 rounded-2xl border border-slate-200 bg-white shadow-sm"
                    >
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Type de client</label>
                                <select
                                    v-model="form.client_type"
                                    @change="onClientTypeChange"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                >
                                    <option value="client">Client enregistré</option>
                                    <option value="comptoir">Client comptoir</option>
                                </select>
                            </div>

                            <div v-if="form.client_type === 'client'" class="sm:col-span-2 xl:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Client</label>
                                <input
                                    v-model="rechercheClient"
                                    @input="rechercherClients"
                                    @focus="
                                        showClientSuggestions = true;
                                        rechercherClients();
                                    "
                                    @blur="masquerSuggestionsClient"
                                    type="text"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                    placeholder="Rechercher un client…"
                                />
                                <div
                                    v-if="showClientSuggestions && clientSuggestions.length > 0"
                                    class="mt-2 max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg ring-1 ring-slate-100"
                                >
                                    <div
                                        v-for="client in clientSuggestions"
                                        :key="client.id"
                                        @mousedown="selectionnerClient(client)"
                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-emerald-50"
                                    >
                                        <div class="font-medium text-slate-900">{{ client.nom }}</div>
                                        <div class="text-xs text-slate-500">
                                            Code : {{ client.code }}
                                            <span v-if="client.taux_tva" class="ml-2">· TVA : {{ displayNumber(client.taux_tva.taux_tva) }}%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <span v-if="clients.length === 0" class="text-[11px] text-rose-500">Aucun client chargé.</span>
                                    <span v-else class="text-[11px] text-emerald-600">{{ clients.length }} client(s) disponible(s)</span>
                                    <div
                                        v-if="clientSelectionne"
                                        class="inline-flex max-w-full min-w-0 items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs"
                                    >
                                        <span class="shrink-0 font-semibold text-emerald-800">Sélectionné :</span>
                                        <span class="truncate text-emerald-700" :title="clientSelectionne.nom">{{ clientSelectionne.nom }}</span>
                                        <button
                                            type="button"
                                            @click="clearClientSelection"
                                            class="shrink-0 font-medium text-rose-600 hover:text-rose-800 hover:underline"
                                        >
                                            Changer
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="sm:col-span-2 xl:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Détails du client comptoir</label>
                                <textarea
                                    v-model="form.client_detail"
                                    rows="3"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                    placeholder="Nom, téléphone, adresse…"
                                ></textarea>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Commercial</label>
                                <select
                                    v-model="form.commercial_id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                >
                                    <option :value="null">— Sélectionner un commercial —</option>
                                    <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                                        {{ commercial.nom_complet || commercial.nom || commercial.name || `Commercial #${commercial.id}` }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Acheteur <span class="text-rose-500">*</span></label>
                                <input
                                    type="text"
                                    v-model="form.acheteur"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                    placeholder="Nom de l’acheteur"
                                />
                            </div>
                        </div>
                    </FormSection>

                    <FormSection
                        title="Agence, paiement & livraison"
                        tone="indigo"
                        step="3"
                        compact
                        class="mt-3 rounded-2xl border border-slate-200 bg-white shadow-sm"
                    >
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Agence <span class="text-rose-500">*</span></label>
                                <select
                                    v-model="form.agence_id"
                                    @change="onAgenceChange"
                                    :disabled="!isSuperAdmin && !isVendeur"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                                >
                                    <option disabled value="">— Choisissez une agence —</option>
                                    <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                        {{ agence.libelle || agence.nom }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700"
                                    >Mode de paiement <span class="text-rose-500">*</span></label
                                >
                                <select
                                    v-model="form.mode_paiement_id"
                                    @change="onModePaiementChange"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                >
                                    <option disabled value="">— Choisissez un mode de paiement —</option>
                                    <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">{{ mode.libelle }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Date de livraison souhaitée</label>
                                <input
                                    v-model="form.date_livraison_souhaitee"
                                    type="date"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                            </div>
                        </div>
                    </FormSection>
                </div>

                <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                    <button
                        type="button"
                        @click="annulerModal"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="validerModal"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                    >
                        <Check class="h-4 w-4" />Valider
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="activeModal === 'articles-taxes'"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-bc-articles-taxes-title"
            @click.self="annulerModal"
            @keydown.esc="annulerModal"
        >
            <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                <div
                    class="flex shrink-0 items-center justify-between gap-4 border-b border-purple-100 bg-gradient-to-r from-purple-50 via-white to-indigo-50 px-4 py-3 sm:px-5"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-purple-600 shadow-sm ring-1 ring-purple-100"
                        >
                            <Boxes class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold tracking-[0.14em] text-purple-600 uppercase">Articles, taxes & commentaire</p>
                            <h2 id="modal-bc-articles-taxes-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">
                                Composer les lignes du bon de commande
                            </h2>
                            <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">
                                Les articles, remises et taxes sont validés ensemble avant de revenir à la fiche.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="annulerModal"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-slate-700"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="overflow-y-auto bg-slate-50/80 p-3 sm:p-4">
                    <FormSection
                        title="Articles commandés"
                        tone="purple"
                        step="4"
                        overflow-visible
                        compact
                        class="relative z-40 rounded-2xl border border-slate-200 bg-white shadow-sm"
                    >
                        <template #actions>
                            <button
                                type="button"
                                @click="addArticle"
                                :disabled="!form.agence_id"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                            >
                                <Plus class="h-4 w-4" />
                                Ajouter un article
                            </button>
                        </template>

                        <div
                            v-if="!form.agence_id && form.articles.length === 0"
                            class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
                        >
                            Sélectionnez d'abord une agence pour ajouter des articles.
                        </div>

                        <div v-else class="space-y-4">
                            <div v-for="(ligne, index) in form.articles" :key="index" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                <div
                                    class="grid grid-cols-12 items-end gap-2"
                                    :title="
                                        form.agence_id && articlesParAgence.length > 0
                                            ? articlesParAgence.length + ' article(s) disponible(s) dans cette agence'
                                            : ''
                                    "
                                >
                                    <div class="relative col-span-12 sm:col-span-3" :title="'Article ' + (index + 1)">
                                        <input
                                            v-model="ligne.nom"
                                            @input="ouvrirSuggestionsArticle($event, ligne, index)"
                                            @focus="ouvrirSuggestionsArticle($event, ligne, index)"
                                            @blur="masquerSuggestionsArticle(ligne)"
                                            type="text"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                            :disabled="!form.agence_id"
                                            :aria-label="'Article ' + (index + 1) + ' : rechercher un article'"
                                            placeholder="Rechercher un article…"
                                        />
                                    </div>

                                    <div class="col-span-6 sm:col-span-1">
                                        <input
                                            v-model.number="ligne.quantite"
                                            @input="calculerLigne(ligne)"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            aria-label="Quantité"
                                            placeholder="Qté"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                        />
                                    </div>

                                    <div class="col-span-6 sm:col-span-2">
                                        <select
                                            v-model="ligne.prix_pour"
                                            @change="onPrixPourChange(ligne)"
                                            aria-label="Prix pour"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                        >
                                            <option value="piece">
                                                1
                                                {{
                                                    conditionnementArticle(ligne).sousConditionnement?.libelle ||
                                                    (conditionnementArticle(ligne).multiplicateur > 1
                                                        ? 'Pièce'
                                                        : conditionnementArticle(ligne).libelle || 'Pièce')
                                                }}
                                            </option>
                                            <option value="pack">1 {{ conditionnementArticle(ligne).conditionnement }}</option>
                                        </select>
                                    </div>

                                    <div class="col-span-8 sm:col-span-3">
                                        <div class="flex gap-1">
                                            <select
                                                v-model="ligne.type_prix"
                                                @change="onTypePrixChange(ligne)"
                                                aria-label="Type de prix"
                                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                            >
                                                <option value="">Type de prix</option>
                                                <option v-if="ligne.prix_grossiste" value="grossiste">
                                                    Grossiste · {{ formatMontant(ligne.prix_grossiste) }}
                                                </option>
                                                <option v-if="ligne.prix_detailant" value="detailant">
                                                    Détaillant · {{ formatMontant(ligne.prix_detailant) }}
                                                </option>
                                                <option v-if="ligne.prix_relationnel" value="relationnel">
                                                    Relationnel · {{ formatMontant(ligne.prix_relationnel) }}
                                                </option>
                                                <option v-if="ligne.prix_passager" value="passager">
                                                    Passager · {{ formatMontant(ligne.prix_passager) }}
                                                </option>
                                                <option v-if="ligne.prix_supermarche" value="supermarche">
                                                    Supermarché · {{ formatMontant(ligne.prix_supermarche) }}
                                                </option>
                                                <option v-if="ligne.prix_caviste" value="caviste">
                                                    Caviste · {{ formatMontant(ligne.prix_caviste) }}
                                                </option>
                                                <option v-if="ligne.prix_special" value="special">
                                                    Spécial · {{ formatMontant(ligne.prix_special) }}
                                                </option>
                                                <option value="personnalise">Personnalisé</option>
                                            </select>
                                            <input
                                                v-model.number="ligne.prix_vente_ht"
                                                @input="onPrixManuelInput(ligne)"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                :placeholder="facturationTTC ? 'Prix TTC' : 'Prix HT'"
                                                :aria-label="facturationTTC ? 'Prix TTC' : 'Prix HT'"
                                                class="w-20 rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none sm:w-24"
                                            />
                                        </div>
                                    </div>

                                    <div class="col-span-4 sm:col-span-2">
                                        <input
                                            :value="formatMontant(facturationTTC ? ligne.total_ligne_ttc || 0 : ligne.total_ligne_ht || 0)"
                                            type="text"
                                            :aria-label="facturationTTC ? 'Total TTC' : 'Total HT'"
                                            class="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-sm font-semibold text-slate-800 shadow-sm"
                                            readonly
                                        />
                                    </div>

                                    <div class="col-span-12 flex justify-end sm:col-span-1 sm:justify-center">
                                        <button
                                            type="button"
                                            @click="removeArticle(index)"
                                            class="rounded-lg px-2 py-2 text-rose-600 transition hover:bg-rose-50"
                                            :title="'Supprimer l’article ' + (index + 1)"
                                            :aria-label="'Supprimer l’article ' + (index + 1)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="form.articles.length === 0"
                                class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500"
                            >
                                Aucun article ajouté. Utilisez le bouton « Ajouter un article ».
                            </div>
                        </div>
                    </FormSection>

                    <FormSection
                        title="Remises, taxes & commentaire"
                        tone="amber"
                        step="5"
                        compact
                        class="mt-3 rounded-2xl border border-slate-200 bg-white shadow-sm"
                    >
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Type de remise</label>
                                <select
                                    v-model="remiseSelectionneeId"
                                    @change="onRemiseTypeChange"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                >
                                    <option value="">Aucune remise</option>
                                    <option v-for="remise in remises" :key="remise.id" :value="String(remise.id)">
                                        {{ remise.libelle || remise.nom || 'Remise' }}
                                        ({{ remise.montant_remise_formate || libelleTypeRemise(remise) }})
                                    </option>
                                </select>
                                <p class="mt-1 text-[11px] text-slate-500">
                                    Remise globale : <span class="font-semibold text-slate-700">{{ displayNumber(form.remise || 0) }} %</span>
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Escompte (%)</label>
                                <input
                                    v-model.number="form.escompte"
                                    @input="calculerTotaux"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">TVA globale (%)</label>
                                <input
                                    v-model.number="form.tva"
                                    @input="calculerTotaux"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Précompte (%)</label>
                                <input
                                    v-model.number="form.precompte"
                                    @input="calculerTotaux"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="mt-5">
                            <label class="mb-1 block text-xs font-medium text-slate-700">Commentaire</label>
                            <textarea
                                v-model="form.commentaire"
                                rows="3"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                placeholder="Commentaires ou notes internes…"
                            ></textarea>
                        </div>
                    </FormSection>
                </div>

                <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                    <button
                        type="button"
                        @click="annulerModal"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="validerModal"
                        class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700"
                    >
                        <Check class="h-4 w-4" />Valider articles & taxes
                    </button>
                </div>
            </div>
        </div>

        <ul
            v-if="articleSuggestionsIndex !== null && form.articles[articleSuggestionsIndex]?.suggestions?.length"
            class="fixed z-[2000] overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-2xl ring-1 ring-slate-900/10"
            :style="{
                top: `${articleSuggestionsPosition.top}px`,
                left: `${articleSuggestionsPosition.left}px`,
                width: `${articleSuggestionsPosition.width}px`,
                maxHeight: `${articleSuggestionsPosition.maxHeight}px`,
            }"
        >
            <li
                v-for="article in form.articles[articleSuggestionsIndex].suggestions"
                :key="article?.id"
                @mousedown.prevent="selectionnerArticle(form.articles[articleSuggestionsIndex], article)"
                class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 transition-colors last:border-b-0 hover:bg-emerald-50"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="truncate font-medium text-slate-900">{{ article?.nom || 'Article sans nom' }}</div>
                        <div class="text-xs text-slate-500">{{ article?.code || 'N/A' }} · {{ formatMontant(article?.prix_vente_ht) }} FCFA</div>
                    </div>
                    <div class="shrink-0 rounded-lg bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">
                        📦 {{ displayNumber(article?.stock_actuel || 0) }} {{ article?.unite || '' }}
                    </div>
                </div>
            </li>
        </ul>
    </Teleport>

    <Teleport to="body">
        <div
            v-if="showRecapModal"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
            @click.self="showRecapModal = false"
        >
            <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="border-b border-slate-200 bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-4 text-white">
                    <h3 class="text-lg font-semibold">Récapitulatif du bon de commande</h3>
                    <p class="mt-1 text-xs text-emerald-50">Vérifiez les informations avant enregistrement.</p>
                </div>
                <div class="max-h-[65vh] space-y-4 overflow-y-auto px-6 py-5 text-sm">
                    <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4">
                        <div>
                            <p class="text-xs text-slate-500">Numéro</p>
                            <p class="font-semibold text-slate-900">{{ numeroBonCommande }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Date</p>
                            <p class="font-semibold text-slate-900">{{ dateActuelle }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Client</p>
                            <p class="font-semibold text-slate-900">{{ clientSelectionne?.nom || form.client_detail || 'Non sélectionné' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Agence</p>
                            <p class="font-semibold text-slate-900">
                                {{ agenceSelectionnee?.libelle || agenceSelectionnee?.nom || 'Non sélectionnée' }}
                            </p>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200">
                        <p class="border-b border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Articles ({{ form.articles.length }})</p>
                        <div
                            v-for="(ligne, index) in form.articles"
                            :key="index"
                            class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2 last:border-b-0"
                        >
                            <span class="min-w-0 truncate text-slate-700">{{ ligne.nom || ligne.article?.nom || 'Article' }}</span>
                            <span class="shrink-0 text-slate-500">
                                {{ ligne.quantite }} {{ ligne.unite || uniteLigne(ligne) || '' }} × {{ formatMontant(ligne.prix_vente_ht) }} FCFA
                            </span>
                        </div>
                    </div>
                    <div class="space-y-2 rounded-xl bg-emerald-50 p-4">
                        <div class="flex justify-between text-slate-700">
                            <span>Total HT</span><span>{{ formatMontant(totaux.total_ht) }} FCFA</span>
                        </div>
                        <div class="flex justify-between text-slate-700">
                            <span>TVA</span><span>{{ formatMontant(totaux.montant_tva) }} FCFA</span>
                        </div>
                        <div class="flex justify-between text-slate-700">
                            <span>Précompte</span><span>{{ formatMontant(totaux.montant_precompte) }} FCFA</span>
                        </div>
                        <div class="flex justify-between border-t border-emerald-200 pt-2 text-base font-bold text-emerald-700">
                            <span>Total TTC</span><span>{{ formatMontant(totaux.total_ttc) }} FCFA</span>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="showRecapModal = false"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                        @click="confirmerEnregistrement"
                    >
                        Confirmer et enregistrer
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
</template>

<script setup>
import DocumentFormLayout from '@/components/shared/DocumentFormLayout.vue';
import FormSection from '@/components/shared/FormSection.vue';
import SummaryPanel from '@/components/shared/SummaryPanel.vue';
import SummaryRow from '@/components/shared/SummaryRow.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import { usePage } from '@inertiajs/vue3';
import { Boxes, Building, Calculator, Check, FileText, Hash, Pencil, Plus, Trash2, Users, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    initialDocument: { type: Object, default: null },
    editMode: { type: Boolean, default: false },
    title: { type: String, default: undefined },
});
const emit = defineEmits(['saved', 'updated', 'cancel', 'fermer']);
const isEditMode = computed(() => props.editMode && Boolean(props.initialDocument?.id));

// Récupérer les informations de l'utilisateur connecté via Inertia
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// Permissions
const { isSuperAdmin, initializeFromProps } = usePermissions();

// Initialiser les permissions depuis les props
if (currentUser.value) {
    initializeFromProps(currentUser.value);
}

// Computed pour vérifier si l'utilisateur est un vendeur
const isVendeur = computed(() => {
    if (!currentUser.value) {
        return false;
    }
    // Vérifier si l'utilisateur est un vendeur via authenticatable_type
    const authenticatableType = currentUser.value.authenticatable_type;
    return authenticatableType === 'App\\Models\\Vendeur' || authenticatableType === 'Vendeur';
});

// Computed pour récupérer l'agence_id de l'utilisateur connecté
const currentUserAgenceId = computed(() => {
    if (!currentUser.value?.authenticatable) {
        return null;
    }
    // Vérifier si le modèle authenticatable a un champ agence_id
    if (currentUser.value.authenticatable.agence_id) {
        return currentUser.value.authenticatable.agence_id;
    }
    return null;
});

// États
const isLoading = ref(true);
const isSaving = ref(false);
const showRecapModal = ref(false);
const showResetConfirm = ref(false);
const activeModal = ref(null);
let modalSnapshot = null;
const articleSuggestionsIndex = ref(null);
const articleSuggestionsPosition = ref({ top: 0, left: 0, width: 0, maxHeight: 240 });
const clients = ref([]);
const agences = ref([]);
const articles = ref([]);
const articlesParAgence = ref([]);
const modesPaiement = ref([]);
const remises = ref([]);
const remiseSelectionneeId = ref('');
const commerciaux = ref([]);
const currentUserName = ref('');
const showProformaSuggestions = ref(false);
const proformaSuggestions = ref([]);
const proformas = ref([]);
let proformaSearchTimer = null;
let proformaSearchRequest = 0;
const showClientSuggestions = ref(false);
const clientSuggestions = ref([]);
const rechercheClient = ref('');
const clientSelectionne = ref(null);

// Formulaire
const form = ref({
    client_type: 'client',
    client_id: '',
    client_uuid: null,
    client_detail: '',
    agence_id: '',
    agence_uuid: null,
    commercial_id: null,
    commercial_uuid: null,
    acheteur: '',
    vendeur_id: null,
    vendeur_uuid: null,
    mode_paiement: '',
    mode_paiement_id: '',
    mode_paiement_uuid: null,
    remise: 0,
    escompte: 0,
    tva: 0,
    precompte: 0,
    acompte: 0,
    date_livraison_souhaitee: null,
    commentaire: '',
    reference_externe: '',
    articles: [],
});

// Numéro et date
const numeroBonCommande = computed(() => {
    if (isEditMode.value && props.initialDocument?.code_bon_commande) {
        return props.initialDocument.code_bon_commande;
    }

    if (form.value.reference_externe) {
        return 'BC' + form.value.reference_externe.substring(2);
    }

    // Générer un aperçu du numéro basé sur l'agence sélectionnée
    if (form.value.agence_id) {
        const agence = agences.value.find((a) => a.id === parseInt(form.value.agence_id));
        if (agence) {
            const now = new Date();
            const villeId = String(agence.ville_id || '00').padStart(2, '0');
            const agenceId = String(agence.id).padStart(2, '0');
            const annee = String(now.getFullYear()).slice(-2);
            const mois = String(now.getMonth() + 1).padStart(2, '0');
            const jour = String(now.getDate()).padStart(2, '0');
            const heure = String(now.getHours()).padStart(2, '0');
            const minute = String(now.getMinutes()).padStart(2, '0');
            const seconde = String(now.getSeconds()).padStart(2, '0');

            return `BC${villeId}${agenceId}${annee}${mois}${jour}${heure}${minute}${seconde}`;
        }
    }

    return 'BC... (sélectionnez une agence)';
});

const dateActuelle = computed(() => {
    if (isEditMode.value && props.initialDocument?.date_bon_commande) {
        return new Date(props.initialDocument.date_bon_commande).toLocaleDateString('fr-FR');
    }
    return new Date().toLocaleDateString('fr-FR');
});

const agenceSelectionnee = computed(() => agences.value.find((agence) => String(agence.id) === String(form.value.agence_id)) || null);

const clientPrincipalNom = computed(() => {
    if (form.value.client_type === 'client') {
        return clientSelectionne.value?.nom || 'Non renseigné';
    }

    return form.value.client_detail?.trim() || 'Client comptoir';
});

const agenceNom = computed(() => {
    const agence = agenceSelectionnee.value;
    return agence?.libelle || agence?.nom || 'Non sélectionnée';
});

const modePaiementNom = computed(() => {
    const mode = modesPaiement.value.find((item) => String(item?.id) === String(form.value.mode_paiement_id));
    return mode?.libelle || mode?.nom || form.value.mode_paiement || 'Non renseigné';
});

const clientManquant = computed(() => (form.value.client_type === 'client' ? !clientSelectionne.value : !form.value.client_detail?.trim()));

const acheteurManquant = computed(() => !form.value.acheteur?.trim());

const agenceManquante = computed(() => !form.value.agence_id);

const modePaiementManquant = computed(() => !form.value.mode_paiement_id);

const informationsRenseignees = computed(() =>
    Boolean(
        !clientManquant.value || form.value.acheteur?.trim() || form.value.agence_id || form.value.mode_paiement_id || form.value.reference_externe,
    ),
);

const articlesObligatoiresManquants = computed(
    () =>
        form.value.articles.length === 0 ||
        form.value.articles.some((article) => !article.nom?.trim() || Number(article.quantite) <= 0 || Number(article.prix_vente_ht) <= 0),
);

const taxesRenseignees = computed(() =>
    Boolean(
        Number(form.value.remise) > 0 ||
            Number(form.value.escompte) > 0 ||
            Number(form.value.tva) > 0 ||
            Number(form.value.precompte) > 0 ||
            form.value.commentaire?.trim(),
    ),
);

function formaterDate(date) {
    if (!date) {
        return 'Non définie';
    }
    const valeur = new Date(date);
    return Number.isNaN(valeur.getTime()) ? String(date) : valeur.toLocaleDateString('fr-FR');
}

// Totaux
const totaux = ref({
    total_ht: 0,
    montant_tva: 0,
    montant_precompte: 0,
    total_ttc: 0,
});

// Validation
const isFormValid = computed(() => {
    if (!form.value.agence_id) return false;
    if (form.value.client_type === 'client' && !clientSelectionne.value) return false;
    if (form.value.client_type === 'comptoir' && !form.value.client_detail) return false;
    if (!form.value.acheteur) return false;
    if (!form.value.mode_paiement_id) return false;
    if (form.value.articles.length === 0) return false;
    return true;
});

// Fonctions
function clonerEtat(value) {
    return JSON.parse(JSON.stringify(value ?? null));
}

function ouvrirModal(name) {
    modalSnapshot = {
        form: clonerEtat(form.value),
        clientSelectionne: clonerEtat(clientSelectionne.value),
        rechercheClient: rechercheClient.value,
        articlesParAgence: clonerEtat(articlesParAgence.value),
    };
    activeModal.value = name;

    if (name === 'articles-taxes' && form.value.agence_id && articlesParAgence.value.length === 0) {
        void onAgenceChange();
    }
}

function annulerModal() {
    if (modalSnapshot) {
        form.value = modalSnapshot.form;
        clientSelectionne.value = modalSnapshot.clientSelectionne;
        rechercheClient.value = modalSnapshot.rechercheClient;
        articlesParAgence.value = modalSnapshot.articlesParAgence;
    }

    showClientSuggestions.value = false;
    showProformaSuggestions.value = false;
    articleSuggestionsIndex.value = null;
    activeModal.value = null;
    modalSnapshot = null;
    calculerTotaux();
}

function normaliserUnitesArticles() {
    form.value.articles.forEach((ligne) => {
        ligne.unite = uniteLigne(ligne);
    });
}

function validerModal() {
    normaliserUnitesArticles();
    calculerTotaux();
    articleSuggestionsIndex.value = null;
    activeModal.value = null;
    modalSnapshot = null;
}

const onClientTypeChange = () => {
    form.value.client_id = '';
    form.value.client_detail = '';
    clientSelectionne.value = null;
    rechercheClient.value = '';
};

const rechercherClients = () => {
    const terme = rechercheClient.value;

    // Si pas de terme, afficher tous les clients
    if (!terme || terme.length === 0) {
        clientSuggestions.value = clients.value.slice(0, 20);
        return;
    }

    // Filtrer dès le 1er caractère
    clientSuggestions.value = clients.value
        .filter(
            (client) =>
                (client.nom && client.nom.toLowerCase().includes(terme.toLowerCase())) ||
                (client.code && client.code.toLowerCase().includes(terme.toLowerCase())),
        )
        .slice(0, 20);
};

const selectionnerClient = (client) => {
    clientSelectionne.value = client;
    form.value.client_id = client.id;
    rechercheClient.value = client.nom;
    showClientSuggestions.value = false;

    // Charger automatiquement les taux du client
    onClientChange();
};

const clearClientSelection = () => {
    clientSelectionne.value = null;
    form.value.client_id = '';
    rechercheClient.value = '';
    form.value.tva = 0;
    form.value.precompte = 0;
    calculerTotaux();
};

const masquerSuggestionsClient = () => {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
};

const onClientChange = async () => {
    const client = clients.value.find((c) => c.id === form.value.client_id);
    if (client) {
        // Remplir l'acheteur si vide
        if (!form.value.acheteur) {
            form.value.acheteur = client.nom;
        }

        // Récupérer le taux TVA depuis la relation
        if (client.taux_tva && typeof client.taux_tva === 'object') {
            form.value.tva = client.taux_tva.taux_tva || 19.25;
        } else if (client.taux_tva_id) {
            // Si la relation n'est pas chargée, utiliser une valeur par défaut
            console.warn('⚠️ Relation taux_tva non chargée, utilisation de 19.25%');
            form.value.tva = 19.25;
        } else {
            form.value.tva = 19.25; // TVA par défaut
        }

        // Récupérer le taux précompte depuis la relation
        if (client.taux_precompte && typeof client.taux_precompte === 'object') {
            form.value.precompte = client.taux_precompte.taux_precompte || 0;
        } else if (client.taux_precompte_id) {
            console.warn('⚠️ Relation taux_precompte non chargée, utilisation de 0%');
            form.value.precompte = 0;
        } else {
            form.value.precompte = 0;
        }

        // Recalculer les totaux avec les nouveaux taux
        calculerTotaux();
    }
};

const onAgenceChange = async () => {
    // Réinitialiser les articles par agence
    articlesParAgence.value = [];

    // Charger les articles disponibles pour cette agence
    if (form.value.agence_id) {
        const agenceDemandee = String(form.value.agence_id);
        try {
            // Charger les articles avec leur stock pour cette agence
            const response = await axiosInstance.get(`/api/bons-commande/articles-par-agence`, {
                params: { agence_id: form.value.agence_id },
            });

            if (String(form.value.agence_id) !== agenceDemandee) {
                return;
            }

            articlesParAgence.value = response.data;

            if (articlesParAgence.value.length === 0) {
                console.warn('⚠️ Aucun article en stock pour cette agence');
                window.$toast?.warning('Aucun article en stock pour cette agence. Vérifiez le stock ou choisissez une autre agence.');
            }
        } catch (error) {
            console.error('❌ Erreur lors du chargement des articles par agence:', error);
            console.error('Détails erreur:', error.response?.data || error.message);
            window.$toast?.error('Erreur lors du chargement des articles. Les articles généraux seront utilisés.');
            articlesParAgence.value = []; // Ne pas utiliser de fallback, forcer l'agence
        }
    }
};

const rechercherProformas = () => {
    const terme = (form.value.reference_externe || '').trim();

    if (proformaSearchTimer) {
        clearTimeout(proformaSearchTimer);
        proformaSearchTimer = null;
    }

    // Sans terme, réutiliser les proformas déjà chargés
    if (terme.length === 0) {
        proformaSuggestions.value = proformas.value.slice(0, 10);
        return;
    }

    // Recherche serveur : la liste paginée ne contient plus les lignes des proformas
    proformaSearchTimer = setTimeout(async () => {
        const requestId = ++proformaSearchRequest;

        try {
            const response = await axiosInstance.get('/api/proformas/consultation', {
                params: { code_facture: terme, per_page: 20 },
            });

            if (requestId !== proformaSearchRequest) {
                return;
            }

            const resultats = Array.isArray(response.data) ? response.data : response.data?.data || [];

            proformaSuggestions.value = resultats.slice(0, 10);
        } catch (error) {
            console.error('Erreur lors de la recherche de proformas:', error);

            if (requestId === proformaSearchRequest) {
                proformaSuggestions.value = [];
            }
        }
    }, 300);
};

const selectionnerProforma = async (proforma) => {
    // Remplir le champ de référence
    form.value.reference_externe = proforma.code_proforma || proforma.code_facture;
    showProformaSuggestions.value = false;

    // Charger les détails complets du proforma (les lignes ne sont plus dans la liste)
    try {
        let proformaComplet = proforma;

        try {
            const response = await axiosInstance.get(`/api/proformas/${proforma.id}/details`);
            proformaComplet = response.data;
        } catch (e) {
            console.warn('⚠️ Impossible de charger le détail du proforma, utilisation des données de la liste');
            proformaComplet = proforma;
        }

        // Remplir automatiquement tous les champs du formulaire

        // 1. Client
        if (proformaComplet.client_id) {
            form.value.client_type = 'client';
            form.value.client_id = proformaComplet.client_id;
            form.value.client_detail = '';

            // Mettre à jour le client sélectionné pour l'autocomplétion
            const client = clients.value.find((c) => c.id === proformaComplet.client_id);
            if (client) {
                clientSelectionne.value = client;
                rechercheClient.value = client.nom;
            }
        } else if (proformaComplet.client_detail) {
            form.value.client_type = 'comptoir';
            form.value.client_id = '';
            form.value.client_detail = proformaComplet.client_detail;
            clientSelectionne.value = null;
            rechercheClient.value = '';
        }

        // 2. Agence
        if (proformaComplet.agence_id) {
            form.value.agence_id = proformaComplet.agence_id;
            // Charger les articles pour cette agence
            await onAgenceChange();
        }

        // 3. Commercial et acheteur
        form.value.commercial_id = proformaComplet.commercial_id || form.value.commercial_id;
        form.value.acheteur = proformaComplet.acheteur || '';

        // 4. Vendeur
        form.value.vendeur_id = proformaComplet.vendeur_id || form.value.vendeur_id;

        // 5. Mode de paiement
        if (proformaComplet.mode_paiement_id) {
            form.value.mode_paiement_id = proformaComplet.mode_paiement_id;
            form.value.mode_paiement = proformaComplet.mode_paiement;
        }

        // 6. Remises et taxes
        form.value.remise = proformaComplet.remise || 0;
        form.value.escompte = proformaComplet.escompte || 0;
        form.value.tva = proformaComplet.tva || 0;
        form.value.precompte = proformaComplet.precompte || 0;
        form.value.acompte = proformaComplet.acompte || 0;

        // 7. Commentaire
        form.value.commentaire = proformaComplet.commentaire || '';

        // 8. Articles (sans remise ni TVA individuelles)
        if (proformaComplet.lignes && proformaComplet.lignes.length > 0) {
            form.value.articles = proformaComplet.lignes.map((ligne) => {
                const quantite = Number(ligne.quantite) || 0;
                const totalTtcLigne = Number(ligne.total_ligne_ttc) || 0;
                const totalHtLigne = Number(ligne.total_ligne_ht) || 0;
                const prixHt = Number(ligne.prix_vente_ht) || 0;
                const coefficientTaxes =
                    1 + (Number(proformaComplet.tva) || Number(ligne.taux_tva) || 0) / 100 + (Number(proformaComplet.precompte) || 0) / 100;
                const prixTtc = quantite > 0 && totalTtcLigne > 0 ? totalTtcLigne / quantite : prixHt * coefficientTaxes;
                const conditionnement = conditionnementArticle(ligne.article || ligne);

                return {
                    article_id: ligne.article_id,
                    article_uuid: ligne.article_uuid ?? null,
                    nom: ligne.nom,
                    quantite: ligne.quantite,
                    unite: ligne.unite || '',
                    conditionnement_libelle: ligne.article?.conditionnement_libelle || conditionnement.libelle || ligne.unite || 'Pack',
                    conditionnement_multiplicateur: Number(ligne.article?.conditionnement_multiplicateur) || conditionnement.multiplicateur || 1,
                    conditionnement_nom: ligne.article?.conditionnement_nom || conditionnement.conditionnement || '',
                    sous_conditionnement_nom: ligne.article?.sous_conditionnement_nom || conditionnement.sousConditionnement?.conditionnement || '',
                    sous_conditionnement_libelle: ligne.article?.sous_conditionnement_libelle || conditionnement.sousConditionnement?.libelle || '',
                    sous_conditionnement_multiplicateur:
                        ligne.article?.sous_conditionnement_multiplicateur ?? conditionnement.sousConditionnement?.multiplicateur ?? null,
                    prix_pour: ligne.prix_pour || ligne.type_unite || 'piece',
                    type_unite: ligne.type_unite || ligne.prix_pour || 'piece',
                    multiplicateur: Number(ligne.multiplicateur) || 1,
                    // En mode TTC, le champ prix_vente_ht porte le prix TTC saisi ; en mode HT, le prix HT.
                    prix_vente_ht: facturationTTC.value ? prixTtc : prixHt,
                    total_ligne_ht: totalHtLigne,
                    total_ligne_ttc: totalTtcLigne,
                    taux_tva: Number(ligne.taux_tva) || Number(proformaComplet.tva) || 0,
                    remise: Number(ligne.remise) || 0,
                    description: ligne.description || '',
                    showSuggestions: false,
                    suggestions: [],
                };
            });
            form.value.articles.forEach((ligne) => calculerLigne(ligne));
        }

        // Recalculer les totaux
        calculerTotaux();

        window.$toast?.success(`Données importées depuis le proforma ${form.value.reference_externe}.`);
    } catch (error) {
        console.error('❌ Erreur lors du chargement du proforma:', error);
        window.$toast?.warning('Impossible de charger les détails du proforma. Seul le numéro a été importé.');
    }
};

const masquerSuggestionsProforma = () => {
    setTimeout(() => {
        showProformaSuggestions.value = false;
    }, 200);
};

const rechercherArticles = async (ligne) => {
    const terme = ligne.nom;

    // Utiliser UNIQUEMENT les articles de l'agence sélectionnée
    const listeArticles = articlesParAgence.value;

    // Si pas d'articles pour cette agence, ne rien afficher
    if (listeArticles.length === 0) {
        ligne.suggestions = [];
        ligne.showSuggestions = false;
        console.warn('⚠️ Aucun article disponible pour cette agence');
        return;
    }

    // Si pas de terme, afficher tous les articles de l'agence
    if (!terme || terme.length === 0) {
        ligne.suggestions = listeArticles.slice(0, 20); // Afficher les 20 premiers
        ligne.showSuggestions = true;
        return;
    }

    // Sinon, filtrer dès le premier caractère
    ligne.suggestions = listeArticles
        .filter(
            (article) =>
                (article.nom && article.nom.toLowerCase().includes(terme.toLowerCase())) ||
                (article.code && article.code.toLowerCase().includes(terme.toLowerCase())),
        )
        .slice(0, 20);
    ligne.showSuggestions = true;
};

function conditionnementLigne(ligne) {
    const source = ligne?.article_id ? articlesParAgence.value.find((article) => String(article?.id) === String(ligne.article_id)) || null : null;
    const merged = {
        ...(source || {}),
        ...(ligne || {}),
        sous_conditionnement_nom: ligne?.sous_conditionnement_nom || source?.sous_conditionnement_nom || '',
        sous_conditionnement_libelle: ligne?.sous_conditionnement_libelle || source?.sous_conditionnement_libelle || '',
        sous_conditionnement_multiplicateur: ligne?.sous_conditionnement_multiplicateur ?? source?.sous_conditionnement_multiplicateur ?? null,
        conditionnement_nom: ligne?.conditionnement_nom || source?.conditionnement_nom || '',
        conditionnement_libelle: ligne?.conditionnement_libelle || source?.conditionnement_libelle || '',
        conditionnement_multiplicateur: ligne?.conditionnement_multiplicateur ?? source?.conditionnement_multiplicateur ?? null,
    };
    return conditionnementArticle(merged);
}

function uniteLigne(ligne) {
    const cond = conditionnementLigne(ligne);
    if (ligne?.type === 'service') {
        return ligne?.unite || 'Service';
    }
    if ((ligne?.prix_pour || 'pack') === 'pack') {
        return cond.conditionnement || 'Pack';
    }
    return (
        cond.sousConditionnement?.libelle ||
        cond.sousConditionnement?.conditionnement ||
        (cond.libelle !== cond.conditionnement ? cond.libelle : '') ||
        'Unité'
    );
}

const selectionnerArticle = (ligne, article) => {
    ligne.article_id = article.id;
    ligne.nom = article.nom;
    ligne.type = article.type || 'marchandise';
    const conditionnement = conditionnementArticle(article);
    ligne.conditionnement_nom = conditionnement.conditionnement;
    ligne.conditionnement_libelle = conditionnement.libelle;
    ligne.conditionnement_multiplicateur = conditionnement.multiplicateur;
    ligne.sous_conditionnement_nom = conditionnement.sousConditionnement?.conditionnement || article.sous_conditionnement_nom || '';
    ligne.sous_conditionnement_libelle = conditionnement.sousConditionnement?.libelle || article.sous_conditionnement_libelle || '';
    ligne.sous_conditionnement_multiplicateur =
        conditionnement.sousConditionnement?.multiplicateur ?? article.sous_conditionnement_multiplicateur ?? null;
    ligne.type_prix = ''; // Pas de type de prix sélectionné par défaut
    ligne.prix_pour = ligne.type === 'service' ? 'piece' : 'pack';
    ligne.multiplicateur = ligne.type === 'service' ? 1 : conditionnement.multiplicateur;
    ligne.unite = uniteLigne(ligne);

    // Charger tous les prix disponibles pour cet article
    ligne.prix_grossiste = article.prix_grossiste || 0;
    ligne.prix_detailant = article.prix_detailant || 0;
    ligne.prix_relationnel = article.prix_relationnel || 0;
    ligne.prix_passager = article.prix_passager || 0;
    ligne.prix_supermarche = article.prix_supermarche || 0;
    ligne.prix_caviste = article.prix_caviste || 0;
    ligne.prix_special = article.prix_special || 0;

    // Initialiser les taux de TVA et précompte
    ligne.taux_tva = article.taux_tva || 0;
    ligne.precompte = 0; // Pas de précompte par défaut au niveau ligne

    // Prix par défaut : essayer grossiste, sinon détaillant, sinon 0
    ligne.prix_vente_ht = article.prix_grossiste || article.prix_detailant || 0;

    ligne.showSuggestions = false;
    ligne.suggestions = [];
    articleSuggestionsIndex.value = null;
    calculerLigne(ligne);
};

const masquerSuggestionsArticle = (ligne) => {
    setTimeout(() => {
        ligne.showSuggestions = false;
        ligne.suggestions = [];
        const index = articleSuggestionsIndex.value;
        if (index !== null) {
            const current = form.value.articles[index];
            if (!current || current === ligne || !current.suggestions?.length) {
                articleSuggestionsIndex.value = null;
            }
        }
    }, 200);
};

function positionnerSuggestionsArticle(event) {
    const input = event?.target;
    if (!input || !input.getBoundingClientRect) {
        return;
    }

    const rect = input.getBoundingClientRect();
    const spaceBelow = window.innerHeight - rect.bottom - 8;
    const spaceAbove = rect.top - 8;
    const openUp = spaceBelow < 180 && spaceAbove > spaceBelow;
    const maxHeight = Math.max(160, Math.min(320, openUp ? spaceAbove : spaceBelow));
    const width = Math.min(Math.max(rect.width, 280), window.innerWidth - 16);

    articleSuggestionsPosition.value = {
        top: openUp ? Math.max(8, rect.top - maxHeight - 4) : rect.bottom + 4,
        left: Math.min(Math.max(rect.left, 8), window.innerWidth - width - 8),
        width,
        maxHeight,
    };
}

function ouvrirSuggestionsArticle(event, ligne, index) {
    const q = (ligne.nom || '').toString().trim().toLowerCase();
    const exactSelected =
        event?.type === 'focus' &&
        q &&
        ligne.article_id &&
        articlesParAgence.value.some((article) => String(article?.id) === String(ligne.article_id));

    if (exactSelected) {
        return;
    }

    positionnerSuggestionsArticle(event);
    articleSuggestionsIndex.value = index;
    void rechercherArticles(ligne);
}

const onTypePrixChange = (ligne) => {
    // Remplir automatiquement le champ de saisie selon le type de prix sélectionné
    const prixMap = {
        grossiste: ligne.prix_grossiste,
        detailant: ligne.prix_detailant,
        relationnel: ligne.prix_relationnel,
        passager: ligne.prix_passager,
        supermarche: ligne.prix_supermarche,
        caviste: ligne.prix_caviste,
        special: ligne.prix_special,
    };

    if (ligne.type_prix === 'personnalise') {
        calculerLigne(ligne);
        return;
    }

    if (ligne.type_prix && prixMap[ligne.type_prix]) {
        ligne.prix_vente_ht = prixMap[ligne.type_prix];
        ligne.prix_pour = 'pack'; // Les prix prédéfinis sont pour un pack
        ligne.multiplicateur = Number(ligne.conditionnement_multiplicateur) || 1;
        ligne.unite = uniteLigne(ligne);
        calculerLigne(ligne);
    }
};

const onPrixManuelInput = (ligne) => {
    if (ligne.type_prix && ligne.type_prix !== 'personnalise') {
        const prixMap = {
            grossiste: ligne.prix_grossiste,
            detailant: ligne.prix_detailant,
            relationnel: ligne.prix_relationnel,
            passager: ligne.prix_passager,
            supermarche: ligne.prix_supermarche,
            caviste: ligne.prix_caviste,
            special: ligne.prix_special,
        };
        const prixType = Number(prixMap[ligne.type_prix]);
        const prixSaisi = Number(ligne.prix_vente_ht);
        if (!Number.isFinite(prixType) || Math.abs(prixType - prixSaisi) > 0.0001) {
            ligne.type_prix = 'personnalise';
        }
    }
    calculerLigne(ligne);
};

const onModePaiementChange = () => {
    if (!form.value.mode_paiement_id) {
        form.value.mode_paiement = '';
        return;
    }

    const modeId = parseInt(form.value.mode_paiement_id);
    const mode = modesPaiement.value.find((m) => m.id === modeId);
    if (mode) {
        form.value.mode_paiement = mode.libelle || mode.nom || '';
    } else {
        form.value.mode_paiement = '';
    }
};

const addArticle = () => {
    articleSuggestionsIndex.value = null;
    form.value.articles.push({
        article_id: '',
        article_uuid: null,
        nom: '',
        quantite: 1,
        unite: '',
        type_prix: '', // Pas de type de prix sélectionné par défaut
        prix_pour: 'piece', // 'piece' ou 'pack' - précise pour quoi est le prix
        multiplicateur: 1,
        conditionnement_libelle: 'Pack',
        conditionnement_multiplicateur: 1,
        conditionnement_nom: '',
        sous_conditionnement_nom: '',
        sous_conditionnement_libelle: '',
        sous_conditionnement_multiplicateur: null,
        prix_vente_ht: 0,
        // Prix disponibles
        prix_grossiste: 0,
        prix_detailant: 0,
        prix_relationnel: 0,
        prix_passager: 0,
        prix_supermarche: 0,
        prix_caviste: 0,
        prix_special: 0,
        // Taux et montants
        taux_tva: 0,
        precompte: 0,
        total_ligne_ht: 0,
        total_ligne_ttc: 0,
        description: '',
        type: undefined, // Type d'article (service, marchandise, etc.)
        showSuggestions: false,
        suggestions: [],
    });
};

const removeArticle = (index) => {
    articleSuggestionsIndex.value = null;
    form.value.articles.splice(index, 1);
    calculerTotaux();
};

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

// Fonction pour gérer le changement de prix_pour
function onPrixPourChange(ligne) {
    if (ligne.prix_pour === 'piece') {
        // Mode "Pièce" : mettre le multiplicateur à 1 et désactiver le champ
        ligne.multiplicateur = 1;
    } else if (ligne.prix_pour === 'pack') {
        ligne.multiplicateur = Number(ligne.conditionnement_multiplicateur) || 1;
    }
    ligne.unite = uniteLigne(ligne);
    calculerLigne(ligne);
}

// Fonction pour gérer le changement de multiplicateur
function onMultiplicateurChange(ligne) {
    // Si on est en mode "Pièce", forcer le multiplicateur à 1
    if (ligne.prix_pour === 'piece') {
        ligne.multiplicateur = 1;
        calculerLigne(ligne);
        return;
    }
    calculerLigne(ligne);
}

const calculerLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixSaisi = ligne.prix_vente_ht || 0; // Peut être HT ou TTC selon le paramètre
    const tauxTVA = ligne.taux_tva || form.value.tva || 0;
    const tauxPrecompte = ligne.precompte || form.value.precompte || 0;

    if (facturationTTC.value) {
        // Mode TTC : le prix saisi est TTC (inclut HT + TVA + Précompte)
        const totalTTCBrut = quantite * prixSaisi;

        // Calculer le HT à partir du TTC
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVAValue = tauxTVA / 100;
        const tauxPrecompteValue = tauxPrecompte / 100;
        const tauxTotal = 1 + tauxTVAValue + tauxPrecompteValue;

        let totalHT = 0;
        if (tauxTotal > 1) {
            totalHT = totalTTCBrut / tauxTotal;
        } else {
            totalHT = totalTTCBrut;
        }

        ligne.total_ligne_ht = totalHT;
        // En mode TTC, le total TTC de la ligne est le prix saisi (déjà TTC complet)
        ligne.total_ligne_ttc = totalTTCBrut;
    } else {
        // Mode HT : le prix saisi est HT (comportement actuel)
        const totalHT = quantite * prixSaisi;
        ligne.total_ligne_ht = totalHT;

        // Calculer le TTC de la ligne (avec TVA et précompte de la ligne)
        const montantTVA = totalHT * (tauxTVA / 100);
        const montantPrecompte = totalHT * (tauxPrecompte / 100);
        ligne.total_ligne_ttc = totalHT + montantTVA + montantPrecompte;
    }

    calculerTotaux();
};

const libelleTypeRemise = (remise) => {
    const type = remise?.type_remise;
    const valeur = Number(remise?.taux_remise ?? 0) || 0;
    if (type === 'montant_fixe') return `${displayNumber(valeur)} FCFA`;
    if (type === 'quantite') return `${displayNumber(valeur)} FCFA/unité`;
    return `${displayNumber(valeur)} %`;
};

const onRemiseTypeChange = () => {
    const remise = remises.value.find((r) => String(r?.id) === String(remiseSelectionneeId.value));
    if (!remise) {
        form.value.remise = 0;
        calculerTotaux();
        return;
    }

    if (remise.type_remise && remise.type_remise !== 'pourcentage') {
        form.value.remise = 0;
        remiseSelectionneeId.value = '';
        window.$toast?.warning(
            `La remise « ${remise.libelle || 'sélectionnée'} » est un montant fixe (${libelleTypeRemise(remise)}). La remise globale du bon de commande accepte uniquement un pourcentage.`,
        );
        calculerTotaux();
        return;
    }

    form.value.remise = Number(remise.taux_remise ?? 0) || 0;
    calculerTotaux();
};

const calculerTotaux = () => {
    if (facturationTTC.value) {
        // Mode TTC : calculer depuis les totaux TTC des lignes
        let totalTTCBrut = 0;

        form.value.articles.forEach((ligne) => {
            totalTTCBrut += ligne.total_ligne_ttc || 0;
        });

        // Appliquer remise et escompte sur le TTC
        const remiseGlobale = totalTTCBrut * ((form.value.remise || 0) / 100);
        const totalApresRemiseTTC = totalTTCBrut - remiseGlobale;
        const escompteGlobal = totalApresRemiseTTC * ((form.value.escompte || 0) / 100);
        const totalTTCNet = totalApresRemiseTTC + escompteGlobal;

        // Calculer le HT à partir du TTC net
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : TTC = HT * (1 + tauxTVA + tauxPrecompte)
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVA = (form.value.tva || 0) / 100;
        const tauxPrecompte = (form.value.precompte || 0) / 100;
        const tauxTotal = 1 + tauxTVA + tauxPrecompte;

        let montantHT = 0;
        if (tauxTotal > 1) {
            montantHT = totalTTCNet / tauxTotal;
        } else {
            montantHT = totalTTCNet;
        }

        // Calculer TVA et précompte sur le HT (pour affichage)
        const montantTVA = montantHT * tauxTVA;
        const montantPrecompte = montantHT * tauxPrecompte;

        totaux.value = {
            total_ht: montantHT,
            montant_tva: montantTVA,
            montant_precompte: montantPrecompte,
            total_ttc: totalTTCNet, // TTC net (prix saisi après remise/escompte)
        };
    } else {
        // Mode HT : comportement actuel
        let totalHT = 0;

        form.value.articles.forEach((ligne) => {
            totalHT += ligne.total_ligne_ht || 0;
        });

        // Appliquer remise et escompte globaux
        const remiseGlobale = totalHT * ((form.value.remise || 0) / 100);
        const totalApresRemise = totalHT - remiseGlobale;
        const escompteGlobal = totalApresRemise * ((form.value.escompte || 0) / 100);
        const montantHT = totalApresRemise - escompteGlobal;

        // Calculer TVA et précompte (précompte AJOUTÉ, pas soustrait)
        const montantTVA = montantHT * ((form.value.tva || 0) / 100);
        const montantPrecompte = montantHT * ((form.value.precompte || 0) / 100);
        const totalTTC = montantHT + montantTVA + montantPrecompte; // Précompte ajouté

        totaux.value = {
            total_ht: montantHT,
            montant_tva: montantTVA,
            montant_precompte: montantPrecompte,
            total_ttc: totalTTC,
        };
    }
};

const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(montant || 0);
};

const ouvrirRecapitulatif = () => {
    if (!isFormValid.value || isSaving.value) {
        window.$toast?.warning('Veuillez renseigner tous les champs obligatoires avant de continuer.');
        return;
    }
    showRecapModal.value = true;
};

const confirmerEnregistrement = async () => {
    showRecapModal.value = false;
    await saveBonCommande();
};

const demanderReinitialisation = () => {
    showResetConfirm.value = true;
};

const confirmerReinitialisation = () => {
    showResetConfirm.value = false;
    resetForm();
};

const saveBonCommande = async () => {
    if (!isFormValid.value || isSaving.value) return;

    isSaving.value = true;
    try {
        // Préparer les données à envoyer
        const dataToSend = { ...form.value };

        // Convertir mode_paiement_id en nombre d'abord
        let modePaiementIdNum = null;
        if (dataToSend.mode_paiement_id) {
            modePaiementIdNum = parseInt(dataToSend.mode_paiement_id);
            dataToSend.mode_paiement_id = modePaiementIdNum;
        }

        // S'assurer que mode_paiement est rempli si mode_paiement_id est sélectionné
        if (modePaiementIdNum && !dataToSend.mode_paiement) {
            const mode = modesPaiement.value.find((m) => m.id === modePaiementIdNum);
            if (mode) {
                dataToSend.mode_paiement = mode.libelle || mode.nom || '';
            } else {
                console.warn('⚠️ Mode de paiement non trouvé pour ID:', modePaiementIdNum);
                console.warn('📋 Modes disponibles:', modesPaiement.value);
            }
        }

        // S'assurer que mode_paiement est toujours rempli (requis par le backend)
        if (!dataToSend.mode_paiement && modePaiementIdNum) {
            console.error('❌ mode_paiement est vide mais mode_paiement_id est défini:', modePaiementIdNum);
            throw new Error('Le mode de paiement est requis');
        }

        // Formater client_id : convertir chaîne vide en null pour client_type = 'client'
        if (dataToSend.client_type === 'client') {
            dataToSend.client_id = dataToSend.client_id ? parseInt(dataToSend.client_id) : null;
            dataToSend.client_detail = null;
        } else {
            // Pour comptoir, client_id doit être null
            dataToSend.client_id = null;
        }

        // Convertir les IDs en nombres si nécessaire
        if (dataToSend.agence_id) {
            dataToSend.agence_id = parseInt(dataToSend.agence_id);
        }

        // Convertir commercial_id et vendeur_id en null si vides ou en nombres
        dataToSend.commercial_id = dataToSend.commercial_id ? parseInt(dataToSend.commercial_id) : null;
        // Pour vendeur_id, vérifier qu'il est valide avant de l'envoyer
        // Si vendeur_id est 0 ou invalide, le mettre à null pour éviter l'erreur de validation
        if (dataToSend.vendeur_id) {
            const vendeurIdNum = parseInt(dataToSend.vendeur_id);
            dataToSend.vendeur_id = vendeurIdNum > 0 ? vendeurIdNum : null;
        } else {
            dataToSend.vendeur_id = null;
        }

        // Convertir les valeurs numériques en nombres (pas de chaînes)
        dataToSend.remise = parseFloat(dataToSend.remise) || 0;
        dataToSend.escompte = parseFloat(dataToSend.escompte) || 0;
        dataToSend.tva = parseFloat(dataToSend.tva) || 0;
        dataToSend.precompte = parseFloat(dataToSend.precompte) || 0;
        dataToSend.acompte = parseFloat(dataToSend.acompte) || 0;

        // Préparer les articles avec les nouveaux champs
        dataToSend.articles = form.value.articles.map((article) => {
            return {
                article_id: article.article_id ? parseInt(article.article_id) : null,
                article_uuid: article.article_uuid ?? null,
                nom: article.nom || '',
                quantite: parseFloat(article.quantite) || 0,
                unite: uniteLigne(article),
                prix_pour: article.prix_pour || 'pack',
                multiplicateur: parseFloat(article.multiplicateur) || 1,
                prix_vente_ht: parseFloat(article.prix_vente_ht) || 0,
                description: article.description || null,
            };
        });

        // Les clés étrangères UUID sont la source de vérité : les résoudre
        // depuis les listes chargées (y compris les endpoints compact).
        window.$uuid?.resolveUuids(dataToSend, {
            client: clients.value,
            agence: agences.value,
            mode_paiement: modesPaiement.value,
            article: articlesParAgence.value,
        });
        dataToSend.articles = dataToSend.articles.map((article) => window.$uuid?.withUuids(article, { article: articlesParAgence.value }) ?? article);

        if (isEditMode.value) {
            dataToSend.date_bon_commande = props.initialDocument.date_bon_commande;
        }
        const response = isEditMode.value
            ? await axiosInstance.put(`/api/bons-commande/${props.initialDocument.id}`, dataToSend)
            : await axiosInstance.post('/api/bons-commande', dataToSend);

        window.$toast?.success(isEditMode.value ? 'Bon de commande modifié avec succès.' : 'Bon de commande créé avec succès en brouillon.');
        if (isEditMode.value) {
            emit('saved', response.data.bon_commande);
            emit('updated', response.data.bon_commande);
        } else {
            resetForm();
        }
    } catch (error) {
        console.error('❌ Erreur lors de la création du bon de commande:', error);
        console.error('📋 Réponse erreur complète:', error.response?.data);

        const errorMessage =
            error.response?.data?.message || error.response?.data?.error || error.message || 'Erreur lors de la création du bon de commande';

        // Formater les erreurs de validation de manière lisible
        let errorDetails = '';
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            errorDetails = '\n\n❌ Erreurs de validation:\n';
            Object.keys(errors).forEach((key) => {
                errorDetails += `\n• ${key}: ${Array.isArray(errors[key]) ? errors[key].join(', ') : errors[key]}`;
            });
            // Logger aussi dans la console pour debug
            console.error('❌ Erreurs de validation détaillées:', errors);
        }

        window.$toast?.error(`${errorMessage}${errorDetails}`);
    } finally {
        isSaving.value = false;
    }
};

const resetForm = () => {
    form.value = {
        client_type: 'client',
        client_id: '',
        client_uuid: null,
        client_detail: '',
        agence_id: '',
        agence_uuid: null,
        commercial_id: null,
        commercial_uuid: null,
        acheteur: '',
        vendeur_id: null,
        vendeur_uuid: null,
        mode_paiement: '',
        mode_paiement_id: '',
        mode_paiement_uuid: null,
        remise: 0,
        escompte: 0,
        tva: 0,
        precompte: 0,
        acompte: 0,
        date_livraison_souhaitee: null,
        commentaire: '',
        reference_externe: '',
        articles: [],
    };
    remiseSelectionneeId.value = '';
    totaux.value = {
        total_ht: 0,
        montant_tva: 0,
        montant_precompte: 0,
        total_ttc: 0,
    };
    clientSelectionne.value = null;
    rechercheClient.value = '';
    articlesParAgence.value = [];
};

const chargerDonnees = async () => {
    isLoading.value = true;
    try {
        // Lancer le chargement des proformas en parallèle des données principales
        const proformasPromise = axiosInstance
            .get('/api/proformas/consultation', {
                params: { per_page: 20 },
            })
            .then((proformasResponse) => {
                if (Array.isArray(proformasResponse.data)) {
                    return proformasResponse.data;
                }
                if (Array.isArray(proformasResponse.data?.data)) {
                    return proformasResponse.data.data;
                }
                return [];
            })
            .catch((error) => {
                console.warn('⚠️ Impossible de charger les proformas:', error.message);
                console.error('Détails erreur:', error);
                return [];
            });

        const remisesPromise = axiosInstance
            .get('/remises/actifs')
            .then((res) => (Array.isArray(res.data) ? res.data : []))
            .catch((error) => {
                console.warn('Erreur lors du chargement des remises:', error);
                return [];
            });
        const commerciauxPromise = axiosInstance
            .get('/api/proformas/commerciaux')
            .then((res) => (Array.isArray(res.data) ? res.data : []))
            .catch((error) => {
                console.warn('Erreur lors du chargement des commerciaux:', error);
                return [];
            });

        const [bcDataResponse, userResponse, remisesData, commerciauxData] = await Promise.all([
            axiosInstance.get('/api/bons-commande/data'),
            axiosInstance.get('/api/user'),
            remisesPromise,
            commerciauxPromise,
        ]);

        clients.value = bcDataResponse.data.clients || [];
        agences.value = bcDataResponse.data.agences || [];
        articles.value = bcDataResponse.data.articles || [];
        modesPaiement.value = bcDataResponse.data.modes_paiement || [];
        remises.value = Array.isArray(remisesData) ? remisesData : [];
        commerciaux.value = Array.isArray(commerciauxData) ? commerciauxData : [];

        proformas.value = await proformasPromise;

        // Récupérer l'utilisateur connecté
        currentUserName.value = userResponse.data.name || 'Utilisateur';
        // Définir commercial_id si l'utilisateur est un commercial
        if (userResponse.data.authenticatable_type === 'App\\Models\\Commercial') {
            form.value.commercial_id = userResponse.data.authenticatable_id;
        }
        // Ne pas définir vendeur_id automatiquement car il doit correspondre à un vendeur valide
        // vendeur_id reste null par défaut et doit être sélectionné manuellement si nécessaire

        // Pré-remplir l'agence si l'utilisateur n'est pas super admin et n'est pas un vendeur
        // Les vendeurs doivent pouvoir choisir leur agence manuellement
        if (!isSuperAdmin.value && !isVendeur.value && currentUserAgenceId.value) {
            // Trouver l'agence dans la liste
            const agence = agences.value.find((a) => a.id === currentUserAgenceId.value);
            if (agence) {
                form.value.agence_id = agence.id;
                // Appeler onAgenceChange pour charger les articles
                await onAgenceChange();
            } else {
            }
        } else if (isSuperAdmin.value) {
        } else if (isVendeur.value) {
        } else {
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des données:', error);
        window.$toast?.error('Erreur lors du chargement des données. Veuillez rafraîchir la page.');
    } finally {
        isLoading.value = false;
    }
};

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

onBeforeUnmount(() => {
    if (proformaSearchTimer) {
        clearTimeout(proformaSearchTimer);
        proformaSearchTimer = null;
    }
});

onMounted(async () => {
    await Promise.all([chargerParametreFacturation(), chargerDonnees()]);
    if (isEditMode.value) {
        const data = props.initialDocument;
        const prixTtcEnregistre = (ligne) => {
            const quantite = Number(ligne.quantite) || 0;
            if (quantite <= 0) return 0;

            const totalTtcLigne = Number(ligne.total_ligne_ttc || 0);
            const totalHtLigne = Number(ligne.total_ligne_ht || 0);
            if (totalTtcLigne > totalHtLigne) return totalTtcLigne / quantite;

            const prixHt = Number(ligne.prix_vente_ht) || 0;
            const coefficientTaxes = 1 + (Number(data.tva) || 0) / 100 + (Number(data.precompte) || 0) / 100;
            return prixHt * coefficientTaxes;
        };
        const retrouverMultiplicateur = (ligne) => {
            const typePrix = ligne.prix_pour || ligne.type_unite || 'piece';
            const multiplicateurEnregistre = Number(ligne.multiplicateur) || 0;
            if (typePrix !== 'pack') return 1;
            if (multiplicateurEnregistre > 1) return multiplicateurEnregistre;

            const nomArticle = ligne.nom || ligne.article?.nom || '';
            const conditionnement = String(nomArticle).match(/(?:^|\s)(\d+)\s*[*xX×]/);
            return Number(conditionnement?.[1] || multiplicateurEnregistre || 1);
        };
        form.value = {
            ...form.value,
            client_type: data.client_id ? 'client' : 'comptoir',
            client_id: data.client_id || '',
            client_uuid: data.client_uuid ?? null,
            client_detail: data.client_detail || '',
            agence_id: data.agence_id || '',
            agence_uuid: data.agence_uuid ?? null,
            commercial_id: data.commercial_id || null,
            commercial_uuid: data.commercial_uuid || null,
            acheteur: data.acheteur || '',
            vendeur_id: data.vendeur_id || null,
            vendeur_uuid: data.vendeur_uuid || null,
            mode_paiement: typeof data.mode_paiement === 'string' ? data.mode_paiement : data.mode_paiement?.libelle || '',
            mode_paiement_id: data.mode_paiement_id || '',
            mode_paiement_uuid: data.mode_paiement_uuid ?? null,
            remise: Number(data.remise) || 0,
            escompte: Number(data.escompte) || 0,
            tva: Number(data.tva) || 0,
            precompte: Number(data.precompte) || 0,
            acompte: Number(data.acompte) || 0,
            date_livraison_souhaitee: data.date_livraison_souhaitee ? String(data.date_livraison_souhaitee).slice(0, 10) : null,
            commentaire: data.commentaire || '',
            reference_externe: data.reference_externe || '',
            articles: (data.lignes || []).map((ligne) => {
                const conditionnement = conditionnementArticle(ligne.article || ligne);
                return {
                    article_id: ligne.article_id || null,
                    article_uuid: ligne.article_uuid || null,
                    nom: ligne.nom || ligne.article?.nom || '',
                    description: ligne.description || '',
                    quantite: Number(ligne.quantite) || 1,
                    type: ligne.article?.type || 'marchandise',
                    unite: ligne.unite || '',
                    conditionnement_nom: conditionnement.conditionnement,
                    conditionnement_libelle: conditionnement.libelle,
                    conditionnement_multiplicateur: conditionnement.multiplicateur,
                    sous_conditionnement_nom: conditionnement.sousConditionnement?.conditionnement || ligne.article?.sous_conditionnement_nom || '',
                    sous_conditionnement_libelle: conditionnement.sousConditionnement?.libelle || ligne.article?.sous_conditionnement_libelle || '',
                    sous_conditionnement_multiplicateur:
                        conditionnement.sousConditionnement?.multiplicateur ?? ligne.article?.sous_conditionnement_multiplicateur ?? null,
                    prix_pour: ligne.prix_pour || ligne.type_unite || 'piece',
                    multiplicateur: retrouverMultiplicateur(ligne),
                    prix_vente_ht: facturationTTC.value ? prixTtcEnregistre(ligne) : Number(ligne.prix_vente_ht) || 0,
                    total_ligne_ht: Number(ligne.total_ligne_ht) || 0,
                    total_ligne_ttc: Number(ligne.total_ligne_ttc) || 0,
                };
            }),
        };
        if (!form.value.mode_paiement_id && form.value.mode_paiement) {
            const modeExistant = modesPaiement.value.find((mode) =>
                [mode.libelle, mode.nom, mode.code]
                    .filter(Boolean)
                    .some((valeur) => String(valeur).trim().toLowerCase() === String(form.value.mode_paiement).trim().toLowerCase()),
            );
            form.value.mode_paiement_id = modeExistant?.id || '';
        }
        form.value.articles.forEach((ligne) => calculerLigne(ligne));
        calculerTotaux();
        rechercheClient.value = data.client?.nom || data.client_detail || '';
        clientSelectionne.value = data.client || null;
    }
});
</script>
