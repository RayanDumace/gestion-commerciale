<template>
    <div>
        <DocumentFormLayout
            :title="modeEdition ? 'Modifier le Proforma' : 'Nouveau Proforma'"
            eyebrow="Gestion commerciale · Ventes"
            tone="indigo"
            compact
        >
            <template #icon>
                <FileText class="h-5 w-5" />
            </template>

            <template #actions>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100">
                    {{ modeEdition ? 'Modification' : 'Brouillon' }}
                </span>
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
                        <Building class="h-3.5 w-3.5 text-slate-400" />
                        {{ agenceSelectionnee ? agenceSelectionnee.libelle || agenceSelectionnee.nom : 'Agence non sélectionnée' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Boxes class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.articles.length }} ligne(s)
                    </span>
                </div>
            </template>

            <div
                v-if="isLoading"
                class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white py-10 shadow-sm"
            >
                <div class="h-9 w-9 animate-spin rounded-full border-2 border-indigo-100 border-b-indigo-600"></div>
                <span class="text-sm text-slate-500">Chargement des données…</span>
            </div>

            <template v-else>
                <FormSection title="Client, commercial & agence" tone="indigo" step="1" overflow-visible compact class="relative z-50">
                    <template #actions>
                        <button
                            type="button"
                            @click="ouvrirModal('client-agence')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                        >
                            <Pencil v-if="informationsClientRenseignees" class="h-4 w-4" />
                            <Plus v-else class="h-4 w-4" />
                            {{ informationsClientRenseignees ? 'Modifier' : 'Définir' }}
                        </button>
                    </template>

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                        <section class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                            <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                <User class="h-3.5 w-3.5" />Informations client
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
                                    <p
                                        class="text-[9px] font-bold tracking-wider uppercase"
                                        :class="clientManquant ? 'text-rose-600' : 'text-slate-400'"
                                    >
                                        Client
                                    </p>
                                    <p class="mt-0.5 truncate text-xs font-semibold" :class="clientManquant ? 'text-rose-700' : 'text-slate-800'">
                                        {{ clientPrincipalNom }}
                                    </p>
                                </div>
                                <div
                                    class="min-w-0 rounded-lg border px-2.5 py-2"
                                    :class="!form.acheteur?.trim() ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-slate-100 bg-white'"
                                >
                                    <p
                                        class="text-[9px] font-bold tracking-wider uppercase"
                                        :class="!form.acheteur?.trim() ? 'text-rose-600' : 'text-slate-400'"
                                    >
                                        Acheteur *
                                    </p>
                                    <p
                                        class="mt-0.5 truncate text-xs font-semibold"
                                        :class="!form.acheteur?.trim() ? 'text-rose-700' : 'text-slate-800'"
                                    >
                                        {{ form.acheteur || 'Non renseigné' }}
                                    </p>
                                </div>
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Commercial</p>
                                    <p class="mt-0.5 truncate text-xs font-semibold text-slate-800">{{ commercialNom }}</p>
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
                        </section>

                        <section class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-3">
                            <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-wider text-indigo-500 uppercase">
                                <Building class="h-3.5 w-3.5" />Agence & disponibilité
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
                                <div class="min-w-0 rounded-lg border border-indigo-100/70 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-indigo-400 uppercase">Mode</p>
                                    <p class="mt-0.5 truncate text-xs font-semibold text-indigo-900">
                                        {{ canSelectAgence ? 'Agence sélectionnée' : 'Agence automatique' }}
                                    </p>
                                </div>
                            </div>
                            <p class="mt-2 text-[10px] leading-snug text-indigo-700/70">Articles et disponibilité chargés pour l’agence choisie.</p>
                        </section>
                    </div>
                </FormSection>

                <FormSection title="Articles à facturer & taxes" tone="purple" step="2" overflow-visible compact class="relative z-40">
                    <template #actions>
                        <button
                            type="button"
                            @click="ouvrirModal('articles-taxes')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-purple-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700"
                        >
                            <Pencil v-if="form.articles.length > 0 || taxesRemisesRenseignees" class="h-4 w-4" />
                            <Plus v-else class="h-4 w-4" />
                            {{ form.articles.length > 0 || taxesRemisesRenseignees ? 'Modifier' : 'Définir' }}
                        </button>
                    </template>

                    <div class="space-y-3">
                        <div
                            class="rounded-xl border p-3"
                            :class="
                                articlesObligatoiresManquants
                                    ? 'border-rose-300 bg-rose-50/70 ring-1 ring-rose-200'
                                    : 'border-purple-200 bg-purple-50/40'
                            "
                        >
                            <h3
                                class="mb-2 flex items-center gap-2 text-xs font-bold tracking-wider uppercase"
                                :class="articlesObligatoiresManquants ? 'text-rose-600' : 'text-purple-500'"
                            >
                                <Boxes class="h-4 w-4" /> Articles à facturer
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
                                        !ligne.nom?.trim() || ligne.quantite <= 0 || ligne.prix_vente_ht <= 0
                                            ? 'border-rose-300 bg-rose-50'
                                            : 'border-slate-200 bg-white'
                                    "
                                >
                                    <div class="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-4 gap-y-0.5 text-left">
                                        <p class="min-w-0 truncate text-sm font-semibold text-slate-900">{{ ligne.nom || 'Article sans nom' }}</p>
                                        <p class="text-xs text-slate-500">
                                            <span class="font-semibold">{{ displayNumber(ligne.quantite || 0) }}</span>
                                            {{ ligne.unite || uniteLigne(ligne) || 'unité' }}
                                            · PU {{ formaterPrix(ligne.prix_vente_ht || 0) }} · PT {{ formaterPrix(calculerTotalLigne(ligne)) }} FCFA
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-lg bg-purple-50 px-3 py-1.5 text-sm font-bold text-purple-800">
                                        {{ formaterPrix(calculerTotalLigne(ligne)) }} FCFA
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div
                            class="rounded-xl border p-3"
                            :class="remiseIncomplete ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-amber-100 bg-amber-50/40'"
                        >
                            <h3
                                class="mb-2 flex items-center gap-2 text-xs font-bold tracking-wider uppercase"
                                :class="remiseIncomplete ? 'text-rose-600' : 'text-amber-600'"
                            >
                                <Calculator class="h-4 w-4" /> Taxes & remises
                            </h3>
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-600">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-500">TVA</span>
                                    <span class="font-semibold text-amber-900">{{ tauxTvaFormate }} %</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-500">Précompte</span>
                                    <span class="font-semibold text-amber-900">{{ form.precompte_global || 0 }} %</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-500">Escompte</span>
                                    <span class="font-semibold text-amber-900">{{ form.escompte_global || 0 }} %</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-500">Remise</span>
                                    <span class="font-semibold text-amber-900">{{ remiseTaxeResume }}</span>
                                </div>
                                <p class="text-[11px] text-slate-400">
                                    Section optionnelle. TVA, précompte, escompte et remises restent synchronisés.
                                </p>
                            </div>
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

                        <SummaryRow label="Client" :value="clientPrincipalNom" />
                        <SummaryRow label="Agence" :value="agenceNom" :tone="agenceManquante ? 'warning' : 'success'" />
                        <SummaryRow v-if="form.remise_active" label="Remise" :value="`-${displayNumber(form.remise_global)}%`" tone="danger" />

                        <template #footer>
                            <div
                                v-if="facturationTTC"
                                class="mb-3 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-center text-xs font-semibold text-indigo-700"
                            >
                                Mode TTC activé
                            </div>
                            <dl class="space-y-2 text-sm">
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
                                    <dd class="font-semibold text-slate-800">{{ facturationTTC ? '' : '+' }}{{ totalPrecompteFormate }} FCFA</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-3">
                                    <dt class="text-base font-bold text-slate-900">Total TTC</dt>
                                    <dd class="text-lg font-bold text-indigo-600">{{ totalTTCFormate }} FCFA</dd>
                                </div>
                            </dl>
                        </template>
                    </SummaryPanel>
                </div>
            </template>

            <template #footer>
                <button
                    type="button"
                    @click="demanderReinitialisation"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    Réinitialiser
                </button>
                <button
                    type="button"
                    @click="imprimerProforma"
                    :disabled="!formulaireValide"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Printer class="h-4 w-4" />
                    Imprimer
                </button>
                <button
                    type="button"
                    @click="ouvrirRecapitulatif"
                    :disabled="!formulaireValide"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    <Check class="h-4 w-4" />
                    {{ modeEdition ? 'Mettre à jour le proforma' : 'Créer le proforma' }}
                </button>
            </template>
        </DocumentFormLayout>

        <Teleport to="body">
            <div
                v-if="activeModal === 'client-agence'"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-proforma-client-agence-title"
                @click.self="annulerModal"
                @keydown.esc="annulerModal"
            >
                <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                    <div
                        class="flex shrink-0 items-center justify-between gap-4 border-b border-indigo-100 bg-gradient-to-r from-indigo-50 via-white to-slate-50 px-4 py-3 sm:px-5"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100"
                            >
                                <Users class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold tracking-[0.14em] text-indigo-600 uppercase">Informations client + agence</p>
                                <h2 id="modal-proforma-client-agence-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">
                                    Renseigner le client, le commercial et l’agence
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
                            title="Client, commercial & agence"
                            tone="indigo"
                            step="1"
                            overflow-visible
                            compact
                            class="relative z-50 rounded-2xl border border-slate-200 bg-white shadow-sm"
                        >
                            <div class="space-y-3">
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
                                                    ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300',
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
                                                    ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300',
                                            ]"
                                        >
                                            <FileText class="h-4 w-4" />
                                            Client comptoir
                                        </button>
                                    </div>
                                </div>

                                <div v-if="form.client_type === 'client'" class="min-w-0">
                                    <label class="mb-1 block text-xs font-medium text-slate-700">
                                        <Search class="mr-1 inline h-4 w-4 text-slate-400" />Client enregistré <span class="text-rose-500">*</span>
                                    </label>

                                    <template v-if="!clientSelectionne">
                                        <input
                                            v-model="clientRecherche"
                                            @input="onClientRechercheInput"
                                            @keydown.enter.prevent
                                            @focus="showClientSuggestions = true"
                                            @blur="hideClientSuggestions"
                                            type="text"
                                            aria-label="Rechercher un client"
                                            title="Rechercher un client"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                            placeholder="Rechercher un client…"
                                        />

                                        <div
                                            v-if="showClientSuggestions && filteredClients.length > 0"
                                            class="mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                        >
                                            <div
                                                v-for="client in filteredClients.slice(0, 20)"
                                                :key="client.id"
                                                @mousedown="selectClient(client)"
                                                class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-indigo-50"
                                            >
                                                <div class="font-medium text-slate-900">{{ client.nom || 'Client sans nom' }}</div>
                                                <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                                    <span v-if="client.ville">📍 {{ client.ville }}</span>
                                                    <span v-if="client.type_client" class="rounded bg-indigo-50 px-2 py-0.5 text-indigo-700">
                                                        {{ client.type_client }}
                                                    </span>
                                                    <span v-if="client.telephone">📞 {{ client.telephone }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <p
                                            v-else-if="showClientSuggestions && clientRecherche.trim()"
                                            class="mt-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500"
                                        >
                                            Aucun client trouvé pour « {{ clientRecherche }} ».
                                        </p>
                                    </template>

                                    <div
                                        v-else
                                        class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs text-slate-600"
                                    >
                                        <span class="inline-flex min-w-0 items-center gap-1.5 font-semibold text-emerald-800">
                                            <Check class="h-3.5 w-3.5 shrink-0 text-emerald-600" />
                                            <span class="max-w-[220px] truncate" :title="clientSelectionne.nom">{{ clientSelectionne.nom }}</span>
                                        </span>
                                        <span v-if="clientSelectionne.code"
                                            >Code : <span class="font-medium text-slate-700">{{ clientSelectionne.code }}</span></span
                                        >
                                        <span v-if="clientSelectionne.telephone">
                                            Tél : <span class="font-medium text-slate-700">{{ clientSelectionne.telephone }}</span>
                                        </span>
                                        <span v-if="clientSelectionne.ville"
                                            >Ville : <span class="font-medium text-slate-700">{{ clientSelectionne.ville }}</span></span
                                        >
                                        <span v-if="clientSelectionne.taux_tva">
                                            TVA :
                                            <span class="font-medium text-slate-700">
                                                {{
                                                    typeof clientSelectionne.taux_tva === 'object' && clientSelectionne.taux_tva !== null
                                                        ? `${clientSelectionne.taux_tva.libelle} (${clientSelectionne.taux_tva.taux_tva}%)`
                                                        : `${clientSelectionne.taux_tva}%`
                                                }}
                                            </span>
                                        </span>
                                        <span v-if="clientSelectionne.taux_precompte">
                                            Précompte :
                                            <span class="font-medium text-slate-700">
                                                {{
                                                    typeof clientSelectionne.taux_precompte === 'object' && clientSelectionne.taux_precompte !== null
                                                        ? `${clientSelectionne.taux_precompte.libelle} (${clientSelectionne.taux_precompte.taux_precompte}%)`
                                                        : `${clientSelectionne.taux_precompte}%`
                                                }}
                                            </span>
                                        </span>
                                        <button
                                            type="button"
                                            @click="clearClientSelection"
                                            class="ml-auto shrink-0 font-medium text-rose-600 transition hover:text-rose-800 hover:underline"
                                        >
                                            Changer
                                        </button>
                                    </div>
                                    <input type="hidden" v-model="form.client_id" />
                                </div>

                                <div v-else class="min-w-0">
                                    <label class="mb-1 block text-xs font-medium text-slate-700">
                                        <FileText class="mr-1 inline h-4 w-4 text-slate-400" />Détails du client comptoir
                                        <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.client_detail"
                                        type="text"
                                        aria-label="Détails du client comptoir"
                                        title="Détails du client comptoir"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                        placeholder="Nom, téléphone, adresse…"
                                    />
                                </div>

                                <div class="grid gap-2 sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            <UserCheck class="mr-1 inline h-4 w-4 text-slate-400" />Commercial
                                        </label>

                                        <template v-if="!commercialSelectionne">
                                            <input
                                                v-model="commercialRecherche"
                                                @input="onCommercialRechercheInput"
                                                @focus="showCommercialSuggestions = true"
                                                @blur="hideCommercialSuggestions"
                                                type="text"
                                                aria-label="Rechercher un commercial"
                                                title="Rechercher un commercial"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                                placeholder="Rechercher un commercial…"
                                            />

                                            <div
                                                v-if="showCommercialSuggestions && filteredCommerciaux.length > 0"
                                                class="mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                            >
                                                <div
                                                    v-for="commercial in filteredCommerciaux.slice(0, 20)"
                                                    :key="commercial.id"
                                                    @mousedown="selectCommercial(commercial)"
                                                    class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-indigo-50"
                                                >
                                                    <div class="font-medium text-slate-900">{{ commercial.nom_complet || commercial.nom }}</div>
                                                    <div v-if="commercial.email" class="text-xs text-slate-500">📧 {{ commercial.email }}</div>
                                                </div>
                                            </div>
                                            <p
                                                v-else-if="showCommercialSuggestions && commercialRecherche.trim()"
                                                class="mt-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500"
                                            >
                                                Aucun commercial trouvé pour « {{ commercialRecherche }} ».
                                            </p>
                                        </template>

                                        <div
                                            v-else
                                            class="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5"
                                        >
                                            <span class="min-w-0 truncate text-xs font-medium text-emerald-800">
                                                {{ commercialSelectionne.nom_complet || commercialSelectionne.nom }}
                                            </span>
                                            <button
                                                type="button"
                                                @click="clearCommercialSelection"
                                                class="shrink-0 text-[11px] font-medium text-rose-600 hover:underline"
                                            >
                                                Changer
                                            </button>
                                        </div>
                                        <input type="hidden" v-model="form.commercial_id" />
                                    </div>

                                    <div class="min-w-0">
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            <User class="mr-1 inline h-4 w-4 text-slate-400" />Acheteur <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.acheteur"
                                            type="text"
                                            aria-label="Acheteur"
                                            title="Acheteur"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                            placeholder="Nom complet du client"
                                        />
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <label class="mb-1 block text-xs font-medium text-slate-700">
                                        <Building class="mr-1 inline h-4 w-4 text-slate-400" />Agence / dépôt <span class="text-rose-500">*</span>
                                    </label>

                                    <template v-if="!agenceSelectionnee">
                                        <div class="relative">
                                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                            <input
                                                ref="champAgenceRef"
                                                v-model="agenceRecherche"
                                                @input="onAgenceRechercheInput"
                                                @focus="afficherSuggestionsAgence"
                                                @blur="masquerSuggestionsAgence"
                                                @keydown="onAgenceKeydown"
                                                :disabled="!canSelectAgence"
                                                :readonly="!canSelectAgence"
                                                type="text"
                                                autocomplete="off"
                                                aria-label="Rechercher une agence, dépôt ou entrepôt"
                                                title="Rechercher une agence, dépôt ou entrepôt"
                                                class="w-full rounded-lg border border-slate-300 bg-white py-2 pr-3 pl-9 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                                                placeholder="Rechercher une agence, dépôt ou entrepôt…"
                                            />
                                        </div>

                                        <Teleport to="body">
                                            <div
                                                v-if="showAgenceSuggestions && canSelectAgence"
                                                :style="styleSuggestionsAgence"
                                                class="max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl"
                                            >
                                                <p class="px-2.5 py-1.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                                                    {{ agenceRecherche.trim() ? `${filteredAgences.length} résultat(s)` : 'Agences disponibles' }}
                                                </p>
                                                <template v-if="filteredAgences.length > 0">
                                                    <button
                                                        v-for="agence in filteredAgences"
                                                        :key="agence.id"
                                                        type="button"
                                                        @mousedown.prevent="selectAgence(agence)"
                                                        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left transition hover:bg-indigo-50"
                                                    >
                                                        <span
                                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-base"
                                                        >
                                                            {{ getIconeTypeAgence(agence.type_agence) }}
                                                        </span>
                                                        <span class="min-w-0 flex-1">
                                                            <span class="block truncate text-sm font-medium text-slate-900">
                                                                {{ agence.libelle || agence.nom }}
                                                            </span>
                                                            <span class="block truncate text-xs text-slate-500">
                                                                {{ getLibelleTypeAgence(agence.type_agence) }}
                                                                <template v-if="agence.ville">· {{ agence.ville }}</template>
                                                            </span>
                                                        </span>
                                                        <Check v-if="agenceSelectionnee?.id === agence.id" class="h-4 w-4 shrink-0 text-indigo-600" />
                                                    </button>
                                                </template>
                                                <p v-else class="px-2.5 py-4 text-center text-sm text-slate-500">
                                                    Aucune agence trouvée. Essayez un autre nom ou une autre ville.
                                                </p>
                                            </div>
                                        </Teleport>
                                    </template>

                                    <div
                                        v-else
                                        class="flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs"
                                    >
                                        <Check class="h-4 w-4 shrink-0 text-emerald-600" />
                                        <span class="font-medium text-emerald-800">{{ agenceSelectionnee.libelle || agenceSelectionnee.nom }}</span>
                                        <span class="text-slate-500">
                                            {{ getLibelleTypeAgence(agenceSelectionnee.type_agence) }}
                                            <template v-if="agenceSelectionnee.ville"> · {{ agenceSelectionnee.ville }}</template>
                                        </span>
                                        <button
                                            v-if="canSelectAgence"
                                            type="button"
                                            @click="clearAgenceSelection"
                                            class="shrink-0 font-medium text-rose-600 transition hover:text-rose-800 hover:underline"
                                        >
                                            Changer
                                        </button>
                                    </div>
                                </div>

                                <input type="hidden" v-model="form.vendeur_id" />
                                <input type="hidden" v-model="form.agence_id" />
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
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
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
                aria-labelledby="modal-proforma-articles-taxes-title"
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
                                <p class="text-[10px] font-bold tracking-[0.14em] text-purple-600 uppercase">Articles + taxes & remises</p>
                                <h2 id="modal-proforma-articles-taxes-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">
                                    Composer les lignes du proforma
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
                            title="Articles à facturer"
                            tone="purple"
                            step="2"
                            overflow-visible
                            compact
                            class="relative z-40 rounded-2xl border border-slate-200 bg-white shadow-sm"
                        >
                            <template #actions>
                                <button
                                    type="button"
                                    @click="addArticle"
                                    :disabled="!agenceSelectionnee"
                                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                    :title="!agenceSelectionnee ? 'Veuillez d’abord sélectionner une agence' : 'Ajouter un article'"
                                >
                                    <Plus class="h-4 w-4" />
                                    Ajouter un article
                                </button>
                            </template>

                            <div class="space-y-2">
                                <div
                                    v-for="(ligne, index) in form.articles"
                                    :key="index"
                                    class="rounded-xl border border-slate-200 bg-slate-50/60 p-2"
                                >
                                    <div class="flex flex-wrap items-end gap-2">
                                        <div class="relative min-w-[200px] flex-1">
                                            <input
                                                v-model="ligne.nom"
                                                @input="ouvrirSuggestionsArticle($event, ligne, index)"
                                                @blur="masquerSuggestions(ligne)"
                                                @focus="ouvrirSuggestionsArticle($event, ligne, index)"
                                                type="text"
                                                aria-label="Article"
                                                title="Article"
                                                placeholder="Rechercher un article…"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100"
                                                :disabled="!agenceSelectionnee"
                                            />
                                        </div>

                                        <div class="w-44 shrink-0">
                                            <select
                                                v-model="ligne.type_prix"
                                                @change="onTypePrixChange(ligne)"
                                                aria-label="Tarifs disponibles"
                                                title="Tarifs disponibles"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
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
                                                <option value="personnalise">Prix personnalisé</option>
                                            </select>
                                        </div>

                                        <div v-if="ligne.type !== 'service'" class="w-20 shrink-0">
                                            <input
                                                v-model.number="ligne.quantite"
                                                type="number"
                                                :min="1"
                                                :max="nombreStock(ligne.stock_actuel) ?? 1"
                                                aria-label="Quantité"
                                                title="Quantité"
                                                :class="[
                                                    'w-full rounded-lg border px-2 py-2 text-center text-sm font-semibold shadow-sm transition focus:ring-2 focus:outline-none',
                                                    quantiteDepasseStock(ligne)
                                                        ? 'border-rose-400 bg-rose-50 text-rose-600 focus:border-rose-500 focus:ring-rose-100'
                                                        : 'border-slate-300 bg-white text-slate-800 focus:border-indigo-500 focus:ring-indigo-100',
                                                ]"
                                                @input="verifierStock(ligne)"
                                            />
                                        </div>

                                        <div v-if="ligne.type !== 'service'" class="w-28 shrink-0">
                                            <select
                                                v-model="ligne.prix_pour"
                                                @change="onPrixPourChange(ligne)"
                                                aria-label="Prix pour"
                                                title="Prix pour"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                            >
                                                <option value="piece">🔹 1 {{ conditionnementArticle(ligne).libelle }}</option>
                                                <option
                                                    v-if="
                                                        conditionnementArticle(ligne).conditionnement !== conditionnementArticle(ligne).libelle ||
                                                        Number(conditionnementArticle(ligne).multiplicateur) > 1
                                                    "
                                                    value="pack"
                                                >
                                                    📦 1 {{ conditionnementArticle(ligne).conditionnement }}
                                                </option>
                                            </select>
                                        </div>

                                        <div class="w-28 shrink-0">
                                            <div
                                                class="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-right text-sm font-semibold text-slate-800 shadow-sm"
                                                :title="`Prix unitaire ${facturationTTC ? 'TTC' : 'HT'}`"
                                            >
                                                {{ formaterPrix(ligne.prix_vente_ht || 0) }} FCFA
                                            </div>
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
                                            aria-label="Supprimer cette ligne"
                                            title="Supprimer cette ligne"
                                            class="shrink-0 rounded-lg p-2 text-rose-600 transition hover:bg-rose-50"
                                        >
                                            <Trash class="h-4 w-4" />
                                        </button>
                                    </div>

                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                        <span v-if="ligne.type === 'service'">Service</span>
                                        <span
                                            v-else-if="nombreStock(ligne.stock_actuel) !== null"
                                            :class="quantiteDepasseStock(ligne) ? 'font-semibold text-rose-600' : ''"
                                        >
                                            Stock : {{ libelleStockConditionne(ligne) }}
                                        </span>
                                        <span v-if="ligne.nom && agenceSelectionnee"
                                            >🏢 {{ agenceSelectionnee.libelle || agenceSelectionnee.nom }}</span
                                        >
                                    </div>

                                    <div
                                        v-if="ligne.type_prix === 'personnalise'"
                                        class="mt-2 flex flex-wrap items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50/70 p-2"
                                    >
                                        <label class="shrink-0 text-xs font-medium text-slate-700">Ce prix est pour :</label>
                                        <select
                                            v-model="ligne.prix_personnalise_type"
                                            @change="onPrixPersonnaliseChange(ligne)"
                                            aria-label="Type de prix personnalisé"
                                            class="rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                        >
                                            <option v-if="ligne.type !== 'service'" value="pack">
                                                {{ conditionnementArticle(ligne).conditionnement }}
                                            </option>
                                            <option value="piece">
                                                {{ ligne.type === 'service' ? 'Service' : conditionnementArticle(ligne).libelle }}
                                            </option>
                                        </select>
                                        <input
                                            v-model.number="ligne.prix_personnalise_saisi"
                                            @input="onPrixPersonnaliseChange(ligne)"
                                            type="number"
                                            min="0"
                                            step="1"
                                            aria-label="Prix personnalisé"
                                            placeholder="Entrer le prix"
                                            class="w-32 rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-right text-sm font-semibold shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                        />
                                        <span class="text-xs font-medium text-slate-600">FCFA</span>
                                        <span class="text-xs text-slate-500">
                                            → 1
                                            {{
                                                ligne.prix_pour === 'piece'
                                                    ? conditionnementArticle(ligne).libelle
                                                    : conditionnementArticle(ligne).conditionnement
                                            }}
                                            :
                                            <span class="font-bold text-indigo-700">{{ formaterPrix(ligne.prix_vente_ht || 0) }} FCFA</span>
                                        </span>
                                    </div>
                                </div>

                                <div
                                    v-if="form.articles.length === 0"
                                    class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center text-sm text-slate-500"
                                >
                                    Aucun article ajouté. Utilisez le bouton « Ajouter un article ».
                                </div>
                            </div>
                        </FormSection>

                        <FormSection
                            title="Remises, escompte & TVA"
                            tone="amber"
                            step="3"
                            compact
                            class="mt-3 rounded-2xl border border-slate-200 bg-white shadow-sm"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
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
                                    <span class="font-medium whitespace-nowrap text-slate-600">Escompte</span>
                                    <input
                                        v-model.number="form.escompte_global"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        placeholder="0"
                                        aria-label="Escompte"
                                        class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                    />
                                    <span class="text-slate-500">%</span>
                                </div>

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
                                        aria-label="TVA client"
                                        class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                    />
                                    <input
                                        v-else
                                        :value="tauxTvaFormate"
                                        type="text"
                                        readonly
                                        aria-label="TVA client"
                                        class="w-16 rounded-lg border border-slate-200 bg-slate-100 px-2 py-1 text-center text-sm font-semibold text-slate-600 shadow-sm"
                                    />
                                    <span class="text-slate-500">%</span>
                                </div>
                                <span v-if="form.client_id && clientSelectionne && form.client_type === 'client'" class="text-xs text-slate-500">
                                    {{ clientSelectionne.nom }}
                                    <template v-if="clientSelectionne.taux_tva && typeof clientSelectionne.taux_tva === 'object'">
                                        · TVA : {{ clientSelectionne.taux_tva.libelle }} ({{ displayNumber(clientSelectionne.taux_tva.taux_tva) }}%)
                                    </template>
                                    <template v-if="clientSelectionne.taux_precompte && typeof clientSelectionne.taux_precompte === 'object'">
                                        · Précompte : {{ clientSelectionne.taux_precompte.libelle }} ({{
                                            displayNumber(clientSelectionne.taux_precompte.taux_precompte)
                                        }}%)
                                    </template>
                                </span>
                            </div>

                            <div v-if="form.remise_active" class="mt-2 flex flex-wrap items-center gap-2">
                                <div class="flex min-w-[200px] flex-1 items-center gap-2">
                                    <label class="shrink-0 text-xs font-medium whitespace-nowrap text-slate-600">Type de remise</label>
                                    <select
                                        v-model="form.remise_id"
                                        @change="onRemiseChange"
                                        aria-label="Type de remise"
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
                                        aria-label="Motif de remise"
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
                                    <span
                                        class="min-w-0 flex-1 truncate rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-700"
                                    >
                                        <template v-if="getMotifDescription(motifSelectionne)">{{ getMotifDescription(motifSelectionne) }}</template>
                                        <template v-else-if="form.motif_remise_id">⚠️ Description non disponible pour ce motif</template>
                                        <template v-else>Sélectionnez un motif pour voir sa description…</template>
                                    </span>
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
                    v-for="s in form.articles[articleSuggestionsIndex].suggestions"
                    :key="s?.id"
                    @mousedown.prevent="choisirArticle(articleSuggestionsIndex, s)"
                    :class="[
                        'cursor-pointer border-b border-slate-100 px-3.5 py-2.5 transition-colors last:border-b-0',
                        s?.type === 'service' || (s?.stock_actuel || 0) > 0 ? 'hover:bg-indigo-50' : 'bg-rose-50/60 hover:bg-rose-50',
                    ]"
                >
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900">{{ s?.nom || 'Article sans nom' }}</span>
                            <span
                                :class="[
                                    'rounded-full px-2 py-0.5 text-xs font-bold',
                                    s?.type === 'service'
                                        ? 'bg-indigo-100 text-indigo-700'
                                        : (s?.stock_actuel || 0) > 0
                                          ? 'bg-emerald-100 text-emerald-700'
                                          : 'bg-rose-100 text-rose-700',
                                ]"
                            >
                                {{
                                    s?.type === 'service'
                                        ? 'Service'
                                        : `Stock : ${displayNumber(s?.stock_actuel || 0)} ${conditionnementArticle(s).libelle}`
                                }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                            <span><span class="font-medium text-slate-600">Code :</span> {{ s?.code || 'N/A' }}</span>
                            <span><span class="font-medium text-slate-600">Prix :</span> {{ formaterPrix(s?.prix_vente_ht || 0) }} FCFA</span>
                        </div>
                        <div v-if="s?.type !== 'service' && (s?.stock_actuel || 0) === 0" class="text-xs font-medium text-rose-600">
                            ⚠️ Article non disponible dans cette agence
                        </div>
                    </div>
                </li>
            </ul>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="showRecapModal"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 px-4 py-6"
                @click.self="showRecapModal = false"
            >
                <div class="max-h-[90vh] w-full max-w-5xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Validation</p>
                            <h2 class="mt-0.5 text-xl font-bold text-slate-900">Récapitulatif du proforma</h2>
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
                        <div class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium text-indigo-700">Numéro du proforma</p>
                                    <p class="font-mono text-lg font-bold text-indigo-900">{{ numeroFacture }}</p>
                                </div>
                                <p class="text-sm text-indigo-600">{{ dateActuelle }}</p>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 text-sm text-slate-700">
                            <p class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Client & intervenants</p>
                            <div class="grid grid-cols-1 gap-x-5 gap-y-1 sm:grid-cols-2">
                                <p><span class="font-semibold">Client :</span> {{ recapitulatif.client }}</p>
                                <p><span class="font-semibold">Agence :</span> {{ recapitulatif.agence }}</p>
                                <p><span class="font-semibold">Commercial :</span> {{ recapitulatif.commercial }}</p>
                                <p><span class="font-semibold">Acheteur :</span> {{ recapitulatif.acheteur }}</p>
                                <p><span class="font-semibold">Vendeur :</span> {{ recapitulatif.vendeur }}</p>
                                <p><span class="font-semibold">Mode de paiement :</span> {{ recapitulatif.paiement }}</p>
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
                                    <span class="font-semibold text-slate-800">+{{ totalPrecompteFormate }} FCFA</span>
                                </div>
                                <div class="flex items-center justify-between gap-4 bg-slate-50 px-4 py-3">
                                    <span class="text-base font-bold text-slate-900">Total TTC</span>
                                    <span class="text-lg font-bold text-indigo-600">{{ recapitulatif.ttc }} FCFA</span>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <h3 class="text-sm font-semibold text-slate-900">Articles du proforma</h3>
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
                                                {{
                                                    (art.prix_pour || 'pack') === 'pack'
                                                        ? conditionnementArticle(art.article || art).conditionnement
                                                        : conditionnementArticle(art.article || art).libelle
                                                }}
                                                <span
                                                    v-if="(art.prix_pour || 'pack') === 'pack' && Number(art.multiplicateur) > 1"
                                                    class="block text-xs text-slate-400"
                                                >
                                                    {{ conversionConditionnement(art.article || art, art.quantite, art.multiplicateur) }}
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
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                        >
                            <Check class="h-4 w-4" />
                            {{ modeEdition ? 'Mettre à jour' : 'Créer le proforma' }}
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
import { displayNumber } from '@/lib/numberDisplay';
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { usePermissions } from '../../composables/usePermissions';
import axiosInstance from '../../lib/axios';
import { conditionnementArticle, conversionConditionnement } from '../../lib/conditionnement';

import { Boxes, Building, Calculator, Check, FileText, Pencil, Plus, Printer, Search, Trash, User, UserCheck, Users, X } from 'lucide-vue-next';

// Récupérer les informations de l'utilisateur connecté via Inertia
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// Permissions
const { isSuperAdmin, hasRole, initializeFromProps } = usePermissions();

// Initialiser les permissions depuis les props
if (currentUser.value) {
    initializeFromProps(currentUser.value);
}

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

// Computed properties pour gérer le commercial connecté
const isCurrentUserCommercial = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Commercial';
});

// Computed pour déterminer si l'utilisateur peut choisir une agence
// Les super admins, superviseurs commerciaux et commerciaux peuvent choisir une agence
const canSelectAgence = computed(() => {
    if (isSuperAdmin.value) {
        return true;
    }
    // Vérifier si l'utilisateur est un commercial
    if (isCurrentUserCommercial.value) {
        return true;
    }
    // Vérifier si l'utilisateur a le rôle superviseur_commercial
    if (hasRole('superviseur_commercial')) {
        return true;
    }
    return false;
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

// Nom de l'utilisateur connecté (pour tous les types d'utilisateurs)
const currentUserName = computed(() => {
    if (!currentUser.value) {
        return 'Utilisateur';
    }

    // Si c'est un commercial, utiliser son nom complet
    if (isCurrentUserCommercial.value && currentUser.value.authenticatable) {
        const commercial = currentUser.value.authenticatable;
        return commercial.nom_complet || commercial.nom || currentUser.value.name || 'Commercial';
    }

    // Si c'est un vendeur, utiliser son nom complet
    if (currentUser.value.authenticatable_type === 'App\\Models\\Vendeur' && currentUser.value.authenticatable) {
        const vendeur = currentUser.value.authenticatable;
        const prenom = vendeur.prenom || '';
        const nom = vendeur.nom || '';
        return (prenom + ' ' + nom).trim() || currentUser.value.name || 'Vendeur';
    }

    // Pour les autres types d'utilisateurs, utiliser le nom de base
    return currentUser.value.name || 'Utilisateur';
});

// Computed properties pour l'autocomplétion
const filteredAgences = computed(() => {
    if (!agenceRecherche.value || agenceRecherche.value.trim() === '') {
        // Si pas de recherche, retourner toutes les agences (limitées à 20 pour performance)
        return agences.value.slice(0, 20);
    }
    const searchTerm = agenceRecherche.value.toLowerCase().trim();
    const filtered = agences.value.filter((agence) => {
        const libelle = (agence.libelle || '').toLowerCase();
        const nom = (agence.nom || '').toLowerCase();
        const ville = (agence.ville || '').toLowerCase();
        const typeAgence = (agence.type_agence || '').toLowerCase();
        return libelle.includes(searchTerm) || nom.includes(searchTerm) || ville.includes(searchTerm) || typeAgence.includes(searchTerm);
    });
    return filtered;
});

const filteredCommerciaux = computed(() => {
    if (!commercialRecherche.value) return commerciaux.value;
    const searchTerm = commercialRecherche.value.toLowerCase();
    return commerciaux.value.filter((commercial) => (commercial.nom_complet || commercial.nom || '').toLowerCase().includes(searchTerm));
});

// Computed pour vérifier si le formulaire est valide
const formulaireValide = computed(() => {
    // Vérifier le client
    const clientValide =
        form.value.client_type === 'comptoir' ? form.value.client_detail && form.value.client_detail.trim() !== '' : form.value.client_id !== '';

    // Vérifier l'acheteur
    const acheteurValide = form.value.acheteur && form.value.acheteur.trim() !== '';

    // Vérifier l'agence
    const agenceValide = form.value.agence_id && form.value.agence_id !== '' && form.value.agence_id !== 'INCONNU';

    // Vérifier qu'il y a au moins un article valide
    const articlesValides =
        form.value.articles.length > 0 &&
        form.value.articles.every((article) => {
            return article.nom && article.nom.trim() !== '' && article.quantite > 0 && article.prix_vente_ht > 0;
        });

    // Pour un Proforma, le mode de paiement n'est pas requis car il sera défini lors de la validation
    // Vérifier la remise si activée
    const remiseValide = !form.value.remise_active || (form.value.remise_id && form.value.motif_remise_id);

    return clientValide && acheteurValide && agenceValide && articlesValides && remiseValide;
});

const filteredClients = computed(() => {
    if (!clientRecherche.value) return clients.value;
    const searchTerm = clientRecherche.value.toLowerCase();
    return clients.value.filter(
        (client) =>
            (client.nom || '').toLowerCase().includes(searchTerm) ||
            (client.ville || '').toLowerCase().includes(searchTerm) ||
            (client.type_client || '').toLowerCase().includes(searchTerm) ||
            (client.telephone || '').toLowerCase().includes(searchTerm),
    );
});

const props = defineProps({
    proformaId: { type: [String, Number], default: null },
});
const emit = defineEmits(['fermer', 'updated', 'saved', 'cancel']);

// Récupérer l'ID du proforma depuis l'URL (paramètre de requête)
const urlParams = new URLSearchParams(window.location.search);
const proformaId = ref(props.proformaId || urlParams.get('id') || null);
const modeEdition = ref(!!proformaId.value);

const clients = ref([]); // vide au départ
const commerciaux = ref([]); // liste des commerciaux
const vendeurs = ref([]); // liste des vendeurs
const modesPaiement = ref([]); // liste des modes de paiement
const agences = ref([]); // liste des agences
const remises = ref([]); // liste des remises
const motifsRemise = ref([]); // liste des motifs de remise

// S'assurer que les tableaux sont toujours des tableaux valides
const ensureArray = (value) => {
    return Array.isArray(value) ? value : [];
};

// Liste des articles récupérés à la montée du composant
const tousLesArticles = ref([]);

// Options de recherche d'agence
const agenceRecherche = ref('');
const agenceSelectionnee = ref(null); // Agence sélectionnée
const showAgenceSuggestions = ref(false);
const champAgenceRef = ref(null);
const styleSuggestionsAgence = ref({});
const articleSuggestionsIndex = ref(null);
const articleSuggestionsPosition = ref({ top: 0, left: 0, width: 0, maxHeight: 240 });

// Options de recherche de commercial
const commercialRecherche = ref('');
const commercialSelectionne = ref(null); // Commercial sélectionné
const showCommercialSuggestions = ref(false);

// Options de recherche de client
const clientRecherche = ref('');
const clientSelectionne = ref(null); // Client sélectionné
const showClientSuggestions = ref(false);

// Fonction pour générer le Numéro du proforma
function genererNumeroBonCommande(agenceId = null, villeId = null) {
    const now = new Date();

    // Format: PR + id ville (2) + code agence (2) + année (2) + MM JJ HH MM SS
    const prefix = 'PR';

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

// Génération du Numéro du proforma
const numeroFacture = ref(genererNumeroBonCommande());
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
const activeModal = ref(null);
let modalSnapshot = null;

function clonerEtat(value) {
    return JSON.parse(JSON.stringify(value ?? null));
}

function ouvrirModal(name) {
    modalSnapshot = {
        form: clonerEtat(form.value),
        clientSelectionne: clonerEtat(clientSelectionne.value),
        commercialSelectionne: clonerEtat(commercialSelectionne.value),
        agenceSelectionnee: clonerEtat(agenceSelectionnee.value),
        clientRecherche: clientRecherche.value,
        commercialRecherche: commercialRecherche.value,
        agenceRecherche: agenceRecherche.value,
        numeroFacture: numeroFacture.value,
        tousLesArticles: clonerEtat(tousLesArticles.value),
    };
    activeModal.value = name;

    if (name === 'articles-taxes' && form.value.agence_id && !ensureArray(tousLesArticles.value).length) {
        void chargerArticlesParAgence(form.value.agence_id);
    }
}

function annulerModal() {
    if (modalSnapshot) {
        form.value = modalSnapshot.form;
        clientSelectionne.value = modalSnapshot.clientSelectionne;
        commercialSelectionne.value = modalSnapshot.commercialSelectionne;
        agenceSelectionnee.value = modalSnapshot.agenceSelectionnee;
        clientRecherche.value = modalSnapshot.clientRecherche;
        commercialRecherche.value = modalSnapshot.commercialRecherche;
        agenceRecherche.value = modalSnapshot.agenceRecherche;
        numeroFacture.value = modalSnapshot.numeroFacture;
        tousLesArticles.value = modalSnapshot.tousLesArticles;
    }

    showClientSuggestions.value = false;
    showCommercialSuggestions.value = false;
    showAgenceSuggestions.value = false;
    articleSuggestionsIndex.value = null;
    window.removeEventListener('scroll', suivrePositionSuggestionsAgence, true);
    window.removeEventListener('resize', suivrePositionSuggestionsAgence);
    activeModal.value = null;
    modalSnapshot = null;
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

const showResetConfirm = ref(false);
const recapitulatif = ref(null);
const isLoading = ref(true);

// Computed pour filtrer les vendeurs par agence
const vendeursFiltres = computed(() => {
    if (!form.value.agence_id) {
        return [];
    }
    const vendeursArray = ensureArray(vendeurs.value);
    return vendeursArray.filter((vendeur) => vendeur && vendeur.agence_id === form.value.agence_id);
});

// Fonction pour recharger les données
async function rechargerDonnees() {
    isLoading.value = true;
    try {
        const recupererListe = (url, messageErreur) =>
            axiosInstance
                .get(url)
                .then((response) => (Array.isArray(response.data) ? response.data : []))
                .catch((error) => {
                    console.error(messageErreur, error);
                    return [];
                });

        const recupererAgences = () =>
            axiosInstance
                .get('/api/proformas/agences')
                .then((response) => {
                    if (Array.isArray(response.data)) {
                        return response.data;
                    }
                    if (response.data && Array.isArray(response.data.data)) {
                        return response.data.data;
                    }
                    if (response.data && typeof response.data === 'object') {
                        return Object.values(response.data);
                    }
                    return [];
                })
                .catch((error) => {
                    console.error('❌ Erreur lors du chargement des agences:', error);
                    console.error("❌ Détails de l'erreur:", error.response?.data || error.message);
                    return [];
                });

        const [clientsData, commerciauxData, vendeursData, modesPaiementData, agencesData, remisesData, motifsData] = await Promise.all([
            recupererListe('/api/proformas/clients', 'Erreur lors du chargement des clients:'),
            recupererListe('/api/proformas/commerciaux', 'Erreur lors du chargement des commerciaux:'),
            recupererListe('/api/proformas/vendeurs', 'Erreur lors du chargement des vendeurs:'),
            recupererListe('/api/proformas/modes-paiement', 'Erreur lors du chargement des modes de paiement:'),
            recupererAgences(),
            recupererListe('/remises/actifs', 'Erreur lors du chargement des remises:'),
            recupererListe('/motifs-remise/actifs', 'Erreur lors du chargement des motifs de remise:'),
        ]);

        clients.value = clientsData;
        commerciaux.value = commerciauxData;
        vendeurs.value = vendeursData;
        modesPaiement.value = modesPaiementData;
        agences.value = agencesData;
        remises.value = remisesData;
        motifsRemise.value = motifsData;

        // Les articles seront chargés quand une agence sera sélectionnée
        tousLesArticles.value = [];
    } catch (error) {
        console.error('Erreur générale lors du rechargement des données :', error);
        tousLesArticles.value = [];
        clients.value = [];
        commerciaux.value = [];
        vendeurs.value = [];
        modesPaiement.value = [];
        agences.value = [];
        remises.value = [];
        motifsRemise.value = [];
    } finally {
        isLoading.value = false;
    }
}

// Fonction pour charger les articles d'une agence spécifique
async function chargerArticlesParAgence(agenceId) {
    if (!agenceId) {
        tousLesArticles.value = [];
        return;
    }

    try {
        const response = await axiosInstance.get(`/stock-par-agence/${agenceId}/articles`);
        tousLesArticles.value = Array.isArray(response.data) ? response.data : [];

        if (tousLesArticles.value.length > 0) {
        }
    } catch (error) {
        console.error(`❌ Erreur lors du chargement des articles:`, error);
        tousLesArticles.value = [];

        window.$toast?.error("Erreur lors du chargement des articles de l'agence");
    }
}

// Fonction pour récupérer le nom de l'agence
function getAgenceName(agenceId) {
    if (!agenceId) return null;
    const agence = agences.value.find((a) => a.id === agenceId);
    return agence ? agence.libelle : null;
}

// Fonctions helper pour les types d'agences
function getIconeTypeAgence(type) {
    const icones = {
        agence: '🏢',
        depot: '📦',
        entrepot: '🏭',
    };
    return icones[type?.toLowerCase()] || '🏢';
}

function getLibelleTypeAgence(type) {
    const labels = {
        agence: 'Agence',
        depot: 'Dépôt',
        entrepot: 'Entrepôt',
    };
    return labels[type?.toLowerCase()] || 'Agence';
}

function suivrePositionSuggestionsAgence() {
    const champ = champAgenceRef.value;
    if (!champ) {
        return;
    }

    const rect = champ.getBoundingClientRect();
    styleSuggestionsAgence.value = {
        position: 'fixed',
        top: `${rect.bottom + 4}px`,
        left: `${rect.left}px`,
        width: `${rect.width}px`,
        maxHeight: `${Math.max(120, window.innerHeight - rect.top + 4)}px`,
        zIndex: 1300,
    };
}

function afficherSuggestionsAgence() {
    if (!canSelectAgence.value) {
        return;
    }
    showAgenceSuggestions.value = true;
    suivrePositionSuggestionsAgence();
    window.addEventListener('scroll', suivrePositionSuggestionsAgence, true);
    window.addEventListener('resize', suivrePositionSuggestionsAgence);
}

function masquerSuggestionsAgence() {
    setTimeout(() => {
        showAgenceSuggestions.value = false;
        window.removeEventListener('scroll', suivrePositionSuggestionsAgence, true);
        window.removeEventListener('resize', suivrePositionSuggestionsAgence);
    }, 200);
}

function onAgenceKeydown(event) {
    if (event.key === 'Escape') {
        showAgenceSuggestions.value = false;
        return;
    }
    if (event.key === 'Enter') {
        event.preventDefault();
        if (!showAgenceSuggestions.value) {
            afficherSuggestionsAgence();
            return;
        }
        const premiereAgence = filteredAgences.value[0];
        if (premiereAgence) {
            selectAgence(premiereAgence);
        }
    }
}

// Fonctions pour masquer les suggestions avec délai
function hideCommercialSuggestions() {
    setTimeout(() => {
        showCommercialSuggestions.value = false;
    }, 200);
}

function hideClientSuggestions() {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
}

// Fonction pour sélectionner une agence depuis les suggestions
async function selectAgence(agence) {
    agenceRecherche.value = agence.libelle || agence.nom;
    agenceSelectionnee.value = agence; // Stocker l'agence complète
    form.value.agence_id = agence.id; // Mettre l'ID de l'agence sélectionnée
    showAgenceSuggestions.value = false;

    // Générer le Numéro du proforma avec l'agence et sa ville
    // Le code inclut : PR + ville_id (2) + agence_id (2) + année (2) + MM JJ HH MM SS
    numeroFacture.value = genererNumeroBonCommande(agence.id, agence.ville_id);

    // Charger les articles de cette agence
    await chargerArticlesParAgence(agence.id);

    window.$toast?.success(`Agence "${agence.libelle || agence.nom}" sélectionnée`);
}

// Fonction pour réinitialiser la sélection d'agence
function clearAgenceSelection() {
    // Si l'utilisateur ne peut pas sélectionner d'agence, ne pas permettre la réinitialisation
    if (!canSelectAgence.value) {
        return;
    }

    agenceRecherche.value = '';
    agenceSelectionnee.value = null;
    form.value.agence_id = 'INCONNU';
    form.value.articles = [];
    tousLesArticles.value = [];
    afficherSuggestionsAgence();
    nextTick(() => champAgenceRef.value?.focus());
}

// Fonction pour gérer la saisie de l'agence
function onAgenceRechercheInput() {
    // Si l'utilisateur ne peut pas sélectionner d'agence, ne pas permettre la modification
    if (!canSelectAgence.value) {
        return;
    }

    afficherSuggestionsAgence();

    // Réinitialiser la sélection si l'utilisateur modifie le texte
    if (agenceSelectionnee.value) {
        const nomAgenceSelectionnee = agenceSelectionnee.value.libelle || agenceSelectionnee.value.nom;
        if (agenceRecherche.value !== nomAgenceSelectionnee) {
            agenceSelectionnee.value = null;
            form.value.agence_id = 'INCONNU';
            form.value.articles = [];
            tousLesArticles.value = [];
        }
    }
}

// Fonction pour sélectionner un commercial depuis les suggestions
function selectCommercial(commercial) {
    commercialRecherche.value = commercial.nom_complet || commercial.nom;
    commercialSelectionne.value = commercial;
    form.value.commercial_id = commercial.id;
    showCommercialSuggestions.value = false;
}

// Fonction pour réinitialiser la sélection de commercial
function clearCommercialSelection() {
    commercialRecherche.value = '';
    commercialSelectionne.value = null;
    form.value.commercial_id = '';
}

// Fonction pour gérer la saisie du commercial
function onCommercialRechercheInput() {
    // Réinitialiser la sélection si l'utilisateur modifie le texte
    if (commercialSelectionne.value) {
        const nomCommercialSelectionne = commercialSelectionne.value.nom_complet || commercialSelectionne.value.nom;
        if (commercialRecherche.value !== nomCommercialSelectionne) {
            commercialSelectionne.value = null;
            form.value.commercial_id = '';
        }
    }
}

// Fonction pour sélectionner un client depuis les suggestions
function selectClient(client) {
    clientRecherche.value = client.nom;
    clientSelectionne.value = client;
    form.value.client_id = client.id;
    showClientSuggestions.value = false;

    // Appeler la fonction onClientChange pour appliquer la TVA et le précompte
    onClientChange();
}

// Fonction pour réinitialiser la sélection de client
function clearClientSelection() {
    clientRecherche.value = '';
    clientSelectionne.value = null;
    form.value.client_id = '';
    form.value.tva_global = 0;
    form.value.precompte_global = 0;
}

// Fonction pour gérer la saisie du client
function onClientRechercheInput() {
    // Réinitialiser la sélection si l'utilisateur modifie le texte
    if (clientSelectionne.value) {
        const nomClientSelectionne = clientSelectionne.value.nom;
        if (clientRecherche.value !== nomClientSelectionne) {
            clientSelectionne.value = null;
            form.value.client_id = '';
            form.value.tva_global = 0;
            form.value.precompte_global = 0;
        }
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

// Déclaration du formulaire (doit être avant onMounted)
const form = ref({
    client_type: 'client',
    client_id: '',
    client_uuid: null,
    client_detail: '',
    agence_id: 'INCONNU', // Valeur par défaut pour agence
    commercial_id: '',
    commercial_uuid: null,
    acheteur: '',
    vendeur_id: '', // ID du vendeur sélectionné
    vendeur: '', // Nom du vendeur pour affichage
    remise_active: false, // Nouveau champ pour activer la remise
    remise_id: '', // ID de la remise sélectionnée
    motif_remise_id: '', // ID du motif de remise sélectionné
    remise_global: 0, // Gardé pour compatibilité
    escompte_global: 0,
    tva_global: 0,
    precompte_global: 0, // Précompte du client
    mode_paiement: 'APRES_VALIDATION', // Valeur par défaut pour proforma
    acompte: 0, // Acompte à définir lors de la validation
    commentaire: '',
    articles: [],
});

onMounted(async () => {
    await Promise.all([chargerParametreFacturation(), rechargerDonnees()]);

    // Pré-remplir le commercial si l'utilisateur connecté est un commercial
    if (isCurrentUserCommercial.value && currentCommercialId.value) {
        // Trouver le commercial dans la liste
        const commercial = commerciaux.value.find((c) => c.id === currentCommercialId.value);
        if (commercial) {
            commercialRecherche.value = commercial.nom_complet || commercial.nom;
            commercialSelectionne.value = commercial;
            form.value.commercial_id = commercial.id;
        }
    } else {
        form.value.commercial_id = ''; // Laisser vide pour sélection manuelle
    }

    // Pré-remplir l'agence si l'utilisateur a une agence assignée et ne peut pas choisir
    // Si l'utilisateur peut choisir (commercial, superviseur, super admin), on ne pré-remplit pas automatiquement
    if (!canSelectAgence.value && currentUserAgenceId.value) {
        // Trouver l'agence dans la liste
        const agence = agences.value.find((a) => a.id === currentUserAgenceId.value);
        if (agence) {
            // Utiliser la fonction selectAgence pour pré-remplir correctement
            await selectAgence(agence);
        }
    }

    // Les articles seront chargés quand l'utilisateur sélectionnera une agence

    // Si on est en mode édition, charger les données du proforma
    if (modeEdition.value && proformaId.value) {
        await chargerProforma(proformaId.value);
    }
});

onUnmounted(() => {
    window.removeEventListener('scroll', suivrePositionSuggestionsAgence, true);
    window.removeEventListener('resize', suivrePositionSuggestionsAgence);
});

function addArticle() {
    articleSuggestionsIndex.value = null;
    form.value.articles.push({
        nom: '',
        quantite: 1,
        unite: '',
        type_prix: '',
        prix_pour: 'piece', // 'piece' ou 'pack' - précise pour quoi est le prix
        multiplicateur: 1,
        conditionnement_libelle: 'Pack',
        conditionnement_multiplicateur: 1,
        prix_vente_ht: 0,
        // Prix disponibles
        prix_grossiste: 0,
        prix_detaillant: 0,
        prix_relationnel: 0,
        prix_passager: 0,
        prix_supermarche: 0,
        prix_caviste: 0,
        prix_special: 0,
        // Prix personnalisé
        prix_personnalise_type: 'pack', // Par défaut : pack
        prix_personnalise_saisi: 0,
        stock_actuel: undefined,
        type: undefined, // Type d'article (service, marchandise, etc.)
        suggestions: [],
    });
}

function removeArticle(index) {
    articleSuggestionsIndex.value = null;
    form.value.articles.splice(index, 1);
}

function chercherArticles(query, ligne) {
    const articlesArray = ensureArray(tousLesArticles.value);
    const q = (query || '').toString().trim().toLowerCase();

    if (!q) {
        ligne.suggestions = articlesArray.slice(0, 30);
        return;
    }

    ligne.suggestions = articlesArray.filter((article) => {
        const nom = (article?.nom || '').toString().toLowerCase();
        const code = (article?.code || '').toString().toLowerCase();
        return nom.includes(q) || code.includes(q);
    });
}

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
    const articlesArray = ensureArray(tousLesArticles.value);
    const exactSelected =
        event?.type === 'focus' && q && ligne.stock_actuel !== undefined && articlesArray.some((a) => (a?.nom || '').toString().toLowerCase() === q);

    if (exactSelected) {
        return;
    }

    positionnerSuggestionsArticle(event);
    articleSuggestionsIndex.value = index;
    chercherArticles(ligne.nom || '', ligne);
}

function masquerSuggestions(ligne) {
    setTimeout(() => {
        ligne.suggestions = [];
        const index = articleSuggestionsIndex.value;
        if (index !== null) {
            const current = form.value.articles[index];
            if (!current || current === ligne || !current.suggestions?.length) {
                articleSuggestionsIndex.value = null;
            }
        }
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

// Fonction pour vérifier le stock (ignorer pour les services)
function nombreStock(valeur) {
    if (valeur === null || valeur === undefined || valeur === '') {
        return null;
    }

    const nombre = Number(valeur);

    return Number.isFinite(nombre) ? nombre : null;
}

function quantiteDepasseStock(ligne) {
    if (ligne?.type === 'service') {
        return false;
    }

    const stock = nombreStock(ligne?.stock_actuel);

    return stock !== null && Number(ligne?.quantite) > stock;
}

function verifierStock(ligne) {
    // Les services n'ont pas de stock, donc pas de vérification nécessaire
    if (ligne.type === 'service') {
        return;
    }

    const stock = nombreStock(ligne.stock_actuel);

    if (stock !== null && Number(ligne.quantite) > stock) {
        ligne.quantite = stock;
    }
}

function conditionnementLigne(ligne) {
    const articles = ensureArray(tousLesArticles.value);
    const source = ligne?.article_id ? articles.find((a) => String(a?.id) === String(ligne.article_id)) || null : null;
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
    if (ligne?.type === 'service') return ligne?.unite || 'Service';
    if ((ligne?.prix_pour || 'pack') === 'pack') return cond.conditionnement || 'Pack';
    return (
        cond.sousConditionnement?.libelle ||
        cond.sousConditionnement?.conditionnement ||
        (cond.libelle !== cond.conditionnement ? cond.libelle : '') ||
        'Unité'
    );
}

function aPackDistinct(ligne) {
    const conditionnement = conditionnementLigne(ligne);

    return conditionnement.conditionnement !== conditionnement.libelle || Number(conditionnement.multiplicateur) > 1;
}

function libelleStockConditionne(ligne) {
    const total = Number(ligne?.stock_actuel) || 0;
    const conditionnement = conditionnementLigne(ligne);
    const multiplicateur = Number(conditionnement.multiplicateur) || 1;
    const libelleBase = conditionnement.libelle || conditionnement.conditionnement;

    if (multiplicateur <= 1) {
        return `${displayNumber(total)} ${libelleBase}`;
    }

    const packs = Math.floor(total / multiplicateur);
    const reste = total - packs * multiplicateur;
    const sous = conditionnement.sousConditionnement;
    const multiplicateurSous = Number(sous?.multiplicateur) || 1;
    const parties = [];

    if (packs > 0) {
        parties.push(`${displayNumber(packs)} ${conditionnement.conditionnement}`);
    }

    if (reste > 0) {
        if (sous && multiplicateurSous > 1) {
            const sousPacks = Math.floor(reste / multiplicateurSous);
            const resteFinal = reste - sousPacks * multiplicateurSous;
            if (sousPacks > 0) {
                parties.push(`${displayNumber(sousPacks)} ${sous.conditionnement}`);
            }
            if (resteFinal > 0) {
                parties.push(`${displayNumber(resteFinal)} ${sous.libelle || sous.conditionnement}`);
            }
        } else {
            parties.push(`${displayNumber(reste)} ${sous?.libelle || libelleBase}`);
        }
    }

    if (parties.length === 0) {
        return `0 ${libelleBase}`;
    }

    return `${parties.join(' + ')} (total : ${displayNumber(total)} ${libelleBase})`;
}

function choisirArticle(index, article) {
    if (!article) return;

    const ligne = form.value.articles[index];

    // Stocker le type d'article (important pour les services)
    ligne.type = article.type || 'marchandise';
    ligne.article_id = article.article_id ?? article.id ?? null;

    // Pour les services, pas de vérification de stock
    // Pour les autres articles, vérifier le stock
    if (ligne.type !== 'service') {
        // Bloquer l'ajout si le stock est insuffisant
        if ((nombreStock(article.stock_actuel) ?? 0) <= 0) {
            window.$toast?.error(`❌ Article "${article.nom}" non disponible dans cette agence (Stock: 0)`);
            return;
        }
    }

    ligne.nom = article.nom || '';
    const conditionnement = conditionnementArticle(article);
    ligne.conditionnement_libelle = conditionnement.libelle;
    ligne.conditionnement_multiplicateur = conditionnement.multiplicateur;
    ligne.conditionnement_nom = conditionnement.conditionnement;
    ligne.sous_conditionnement_nom = conditionnement.sousConditionnement?.conditionnement || '';
    ligne.sous_conditionnement_libelle = conditionnement.sousConditionnement?.libelle || '';
    ligne.sous_conditionnement_multiplicateur = conditionnement.sousConditionnement?.multiplicateur ?? null;
    ligne.unite = ligne.type === 'service' ? article.unite || 'Service' : conditionnement.conditionnement;
    const packDistinct = conditionnement.conditionnement !== conditionnement.libelle || Number(conditionnement.multiplicateur) > 1;
    ligne.type_prix = '';
    ligne.prix_pour = ligne.type === 'service' || !packDistinct ? 'piece' : 'pack';
    ligne.multiplicateur = ligne.type === 'service' ? 1 : conditionnement.multiplicateur;
    ligne.prix_vente_ht = article.prix_vente_ht || 0;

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

    // Initialiser les champs de prix personnalisé
    ligne.prix_personnalise_type = ligne.type === 'service' || !packDistinct ? 'piece' : 'pack';
    ligne.prix_personnalise_saisi = 0;

    // Prix par défaut : grossiste > détaillant > 0
    ligne.prix_vente_ht = article.prix_grossiste || article.prix_detailant || 0;
    ligne.unite = uniteLigne(ligne);

    ligne.suggestions = [];
    articleSuggestionsIndex.value = null;

    // Vérifier que la quantité ne dépasse pas le stock (uniquement pour les articles avec stock)
    if (quantiteDepasseStock(ligne)) {
        ligne.quantite = nombreStock(ligne.stock_actuel);
    }

    // Message de confirmation
    const messageStock =
        ligne.type === 'service' ? 'Service' : `Stock disponible: ${displayNumber(ligne.stock_actuel)} ${conditionnementArticle(ligne).libelle}`;
    window.$toast?.success(`✓ Article "${article.nom}" ajouté (${messageStock})`);
}

const onTypePrixChange = (ligne) => {
    // Si c'est un prix personnalisé, initialiser les valeurs par défaut
    if (ligne.type_prix === 'personnalise') {
        if (!ligne.prix_personnalise_type) {
            ligne.prix_personnalise_type = 'pack'; // Par défaut : pack
        }
        if (!ligne.prix_personnalise_saisi) {
            ligne.prix_personnalise_saisi = 0;
        }
        // Le prix_vente_ht sera calculé dans onPrixPersonnaliseChange
        return;
    }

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

    if (ligne.type_prix && prixMap[ligne.type_prix]) {
        ligne.prix_vente_ht = prixMap[ligne.type_prix];
        ligne.prix_pour = ligne.type === 'service' || !aPackDistinct(ligne) || ligne.prix_pour === 'piece' ? 'piece' : 'pack';
        ligne.multiplicateur = ligne.prix_pour === 'piece' ? 1 : Number(conditionnementLigne(ligne).multiplicateur) || 1;
        ligne.unite = uniteLigne(ligne);
        calculerTotaux();
    }
};

// Fonction pour gérer le changement de prix personnalisé
const onPrixPersonnaliseChange = (ligne) => {
    const prixSaisi = ligne.prix_personnalise_saisi || 0;
    const typePrix = ligne.type === 'service' ? 'piece' : ligne.prix_personnalise_type || 'pack';

    // Utiliser le prix saisi tel quel (pas de multiplication par 24)
    // Le prix_vente_ht contient le prix unitaire selon ce que l'utilisateur a choisi
    ligne.prix_vente_ht = prixSaisi;

    // Mettre à jour prix_pour pour correspondre au choix de l'utilisateur
    ligne.prix_pour = typePrix === 'piece' ? 'piece' : 'pack';

    // Réinitialiser le multiplicateur selon le mode
    if (typePrix === 'piece') {
        ligne.multiplicateur = 1;
    } else {
        ligne.multiplicateur = Number(conditionnementLigne(ligne).multiplicateur) || 1;
    }

    ligne.unite = uniteLigne(ligne);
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
    if (ligne.type === 'service') {
        ligne.prix_pour = 'piece';
        ligne.multiplicateur = 1;
        ligne.unite = uniteLigne(ligne);
        calculerTotaux();
        return;
    }

    if (ligne.prix_pour === 'piece') {
        // Mode "Pièce" : mettre le multiplicateur à 1 et désactiver le champ
        ligne.multiplicateur = 1;
    } else if (ligne.prix_pour === 'pack') {
        ligne.multiplicateur = Number(conditionnementLigne(ligne).multiplicateur) || 1;
    }

    // Vérifier et ajuster la quantité si nécessaire (seulement si le multiplicateur est défini en mode pack)
    if (ligne.type !== 'service' && nombreStock(ligne.stock_actuel) !== null) {
        const stock = nombreStock(ligne.stock_actuel);
        const prixPour = ligne.prix_pour || 'piece';
        const multiplicateur = parseFloat(ligne.multiplicateur);

        if (prixPour === 'pack') {
            // Si on passe en pack, vérifier que le multiplicateur est défini
            if (!multiplicateur || multiplicateur <= 0) {
                // Le multiplicateur n'est pas encore défini, ne pas vérifier le stock pour l'instant
                // L'utilisateur doit d'abord saisir le multiplicateur
                ligne.unite = uniteLigne(ligne);
                calculerTotaux();
                return; // Sortir de la fonction, on vérifiera le stock quand le multiplicateur sera saisi
            }

            // Vérifier combien de packs complets on peut facturer
            const packsDisponibles = Math.floor(stock / multiplicateur);
            if (packsDisponibles === 0) {
                // Pas assez de stock pour un pack complet, passer en pièces
                ligne.prix_pour = 'piece';
                ligne.multiplicateur = 1;
                ligne.quantite = Math.min(Number(ligne.quantite) || 0, stock);
                window.$toast?.warning(
                    `⚠️ Stock insuffisant : Vous avez seulement ${displayNumber(stock)} ${conditionnementArticle(ligne).libelle} en stock. Impossible de facturer un ${conditionnementArticle(ligne).conditionnement} complet (${multiplicateur} ${conditionnementArticle(ligne).libelle}). Passage en mode "Pièce".`,
                );
            } else if (Number(ligne.quantite) > packsDisponibles) {
                // Réduire la quantité au nombre de packs disponibles
                ligne.quantite = packsDisponibles;
                window.$toast?.warning(
                    `⚠️ Stock insuffisant : Vous pouvez facturer maximum ${packsDisponibles} ${conditionnementArticle(ligne).conditionnement} (${packsDisponibles * multiplicateur} ${conditionnementArticle(ligne).libelle} sur ${displayNumber(stock)} disponibles).`,
                );
            }
        } else {
            // Si c'est en pièces, s'assurer que la quantité ne dépasse pas le stock
            const quantiteEnPieces = getQuantiteEnPieces(ligne);
            if (quantiteEnPieces > stock) {
                ligne.quantite = stock;
            }
        }
    }
    ligne.unite = uniteLigne(ligne);
    calculerTotaux();
}

// Fonction pour gérer le changement de multiplicateur
function onMultiplicateurChange(ligne) {
    if (ligne.type === 'service') {
        ligne.prix_pour = 'piece';
        ligne.multiplicateur = 1;
        calculerTotaux();
        return;
    }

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
    if (ligne.type !== 'service' && nombreStock(ligne.stock_actuel) !== null) {
        const stock = nombreStock(ligne.stock_actuel);
        const quantiteEnPieces = getQuantiteEnPieces(ligne);
        if (quantiteEnPieces > stock) {
            // Ajuster la quantité selon le prix_pour
            const prixPour = ligne.prix_pour || 'piece';
            const multiplicateur = parseFloat(ligne.multiplicateur) || 1;

            if (prixPour === 'pack') {
                // Si c'est en packs, réduire à la quantité de packs disponibles
                const packsDisponibles = Math.floor(stock / multiplicateur);
                ligne.quantite = Math.max(0, packsDisponibles);
                if (packsDisponibles === 0) {
                    window.$toast?.warning(
                        `⚠️ Stock insuffisant : Vous avez seulement ${displayNumber(stock)} ${conditionnementArticle(ligne).libelle} en stock. Impossible de facturer un ${conditionnementArticle(ligne).conditionnement} complet (${multiplicateur} ${conditionnementArticle(ligne).libelle}).`,
                    );
                }
            } else {
                // Si c'est en pièces, réduire directement
                ligne.quantite = Math.max(0, stock);
            }
        }
    }
    calculerTotaux();
}

// Fonction vide pour calculer les totaux (les totaux sont automatiquement calculés via computed properties)
function calculerTotaux() {
    // Les totaux sont automatiquement recalculés via les computed properties
    // Cette fonction existe pour maintenir la compatibilité avec les @change
}

const calculerTotalLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixVente = ligne.prix_vente_ht || 0;

    // Calcul : Prix unitaire × Quantité
    // Le prix_vente_ht est le prix pour "prix_pour" (1 pièce ou 1 pack)
    // Le multiplicateur est uniquement informatif (conversion pack/pièce) et ne modifie pas le prix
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
    return (calculTotalBrut.value * (form.value.remise_global || 0)) / 100;
});

const calculEscompte = computed(() => {
    const baseApresRemise = calculTotalBrut.value - calculRemise.value;
    return (baseApresRemise * (form.value.escompte_global || 0)) / 100;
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

// Computed property pour le taux de TVA formaté
const tauxTvaFormate = computed(() => {
    if (!form.value.tva_global) return '0';
    return form.value.tva_global.toString();
});

const clientPrincipalNom = computed(() => {
    if (form.value.client_type === 'client') {
        return clientSelectionne.value?.nom || 'Non renseigné';
    }

    return form.value.client_detail?.trim() || 'Client comptoir';
});

const commercialNom = computed(() => {
    const commercial = commerciaux.value.find((item) => String(item?.id) === String(form.value.commercial_id)) || commercialSelectionne.value;
    return commercial?.nom_complet || commercial?.nom || 'Aucun';
});

const agenceNom = computed(() => {
    const agence = agences.value.find((item) => String(item?.id) === String(form.value.agence_id)) || agenceSelectionnee.value;
    return agence?.libelle || agence?.nom || 'Non sélectionnée';
});

const clientManquant = computed(() => (form.value.client_type === 'client' ? !form.value.client_id : !form.value.client_detail?.trim()));

const agenceManquante = computed(() => !form.value.agence_id || form.value.agence_id === 'INCONNU');

const informationsClientRenseignees = computed(() =>
    Boolean(
        (form.value.client_type === 'client' ? form.value.client_id : form.value.client_detail?.trim()) ||
            form.value.acheteur?.trim() ||
            form.value.commercial_id ||
            commercialSelectionne.value ||
            !agenceManquante.value,
    ),
);

const articlesObligatoiresManquants = computed(() => {
    return (
        form.value.articles.length === 0 ||
        form.value.articles.some((article) => !article.nom?.trim() || Number(article.quantite) <= 0 || Number(article.prix_vente_ht) <= 0)
    );
});

const taxesRemisesRenseignees = computed(() =>
    Boolean(
        form.value.remise_active ||
            form.value.remise_id ||
            form.value.motif_remise_id ||
            Number(form.value.tva_global) > 0 ||
            Number(form.value.precompte_global) > 0 ||
            Number(form.value.escompte_global) > 0,
    ),
);

const remiseIncomplete = computed(() => Boolean(form.value.remise_active && (!form.value.remise_id || !form.value.motif_remise_id)));

const remiseTaxeResume = computed(() => {
    if (form.value.remise_active) {
        const libelle = remiseSelectionnee.value?.libelle || 'Remise active';
        const valeur =
            remiseSelectionnee.value?.montant_remise_formate || (form.value.remise_global ? `${displayNumber(form.value.remise_global)}%` : '');
        return valeur ? `${libelle} (${valeur})` : libelle;
    }

    if (Number(form.value.escompte_global) > 0) return `Escompte ${form.value.escompte_global}%`;
    return 'Aucune remise';
});

// Fonction pour gérer le changement de client
function onClientChange() {
    // Ne s'applique que pour les clients enregistrés
    if (form.value.client_type === 'client' && form.value.client_id && clientSelectionne.value) {
        // Appliquer automatiquement la TVA du client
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
        // La TVA et le précompte restent inchangés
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

    // Réinitialiser les variables de recherche
    clientRecherche.value = '';
    clientSelectionne.value = null;

    // Réinitialiser la TVA selon le type de client
    if (form.value.client_type === 'comptoir') {
        // Pour les clients comptoir, laisser la TVA à 0 pour permettre la saisie manuelle
        form.value.tva_global = 0;
    } else {
        // Pour les clients enregistrés, réinitialiser la TVA
        form.value.tva_global = 0;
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
const totalPrecompteFormate = computed(() => formaterPrix(calculPrecompte.value));
const totalTTCFormate = computed(() => formaterPrix(calculTTC.value));
const soldeFormate = computed(() => formaterPrix(calculSolde.value));

function imprimerProforma() {
    if (!formulaireValide.value) {
        window.$toast?.warning('Veuillez compléter le formulaire avant l’impression.');
        return;
    }
    window.print();
}

function ouvrirRecapitulatif() {
    // Validation des champs obligatoires
    const erreurs = [];

    // Vérifier le type de client et les champs associés
    if (form.value.client_type === 'client' && !form.value.client_id) {
        erreurs.push('Veuillez sélectionner un client');
    } else if (form.value.client_type === 'comptoir' && !form.value.client_detail.trim()) {
        erreurs.push('Veuillez saisir les détails du client comptoir');
    }

    // Debug: afficher les valeurs pour vérification

    // Le commercial est maintenant optionnel, pas de validation requise

    // Vérifier l'agence
    if (!form.value.agence_id || form.value.agence_id === 'INCONNU') {
        erreurs.push('Veuillez sélectionner une agence');
    }

    // Vérifier l'acheteur
    if (!form.value.acheteur.trim()) {
        erreurs.push("Veuillez saisir le nom de l'acheteur");
    }

    // Vérifier le vendeur
    // if (!form.value.vendeur_id) {
    //     erreurs.push('Veuillez sélectionner un vendeur');
    // }

    // Pour un Proforma, le mode de paiement n'est pas requis car il sera défini lors de la validation
    // form.value.mode_paiement sera automatiquement défini à "APRES VALIDATION"

    // Vérifier la remise si activée
    if (form.value.remise_active) {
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

    // Afficher les erreurs s'il y en a
    if (erreurs.length > 0) {
        window.$toast?.error('Erreurs de validation du Proforma : ' + erreurs.join(' · '));
        return;
    }

    // Pour un Proforma, on ne vérifie pas le stock car il sera vérifié lors de la validation
    // Le Proforma est juste un devis en attente de confirmation

    recapitulatif.value = {
        client:
            form.value.client_type === 'comptoir'
                ? `Client Comptoir - ${form.value.client_detail}`
                : clients.value.find((c) => c?.id === form.value.client_id)?.nom || 'Non défini',
        agence: agences.value.find((a) => a?.id === form.value.agence_id)?.libelle || 'Non défini',
        commercial: form.value.commercial_id
            ? commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom_complet ||
              commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom ||
              'Non défini'
            : 'Aucun',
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
        paiement: 'APRES VALIDATION',
    };
    showRecapModal.value = true;
}

function demanderReinitialisation() {
    showResetConfirm.value = true;
}

function confirmerReinitialisation() {
    showResetConfirm.value = false;
    resetForm();
    window.$toast?.success('Formulaire réinitialisé.');
}

function resetForm() {
    form.value = {
        client_type: 'client',
        client_id: '',
        client_uuid: null,
        client_detail: '',
        agence_id: '',
        agence_uuid: null,
        commercial_id: '',
        commercial_uuid: null,
        acheteur: '',
        vendeur_id: '',
        vendeur_uuid: null,
        vendeur: '',
        remise_active: false,
        remise_id: '',
        remise_uuid: null,
        motif_remise_id: '',
        motif_remise_uuid: null,
        remise_global: 0,
        escompte_global: 0,
        tva_global: 0,
        precompte_global: 0,
        mode_paiement: 'APRES_VALIDATION', // Maintenir la valeur par défaut pour proforma
        acompte: 0, // Acompte à définir lors de la validation
        articles: [],
    };

    // Régénérer un nouveau Numéro du proforma
    numeroFacture.value = genererNumeroBonCommande();
    dateActuelle.value = new Date().toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });

    // Réinitialiser les sélections d'agence, commercial et client
    agenceRecherche.value = '';
    agenceSelectionnee.value = null;
    commercialRecherche.value = '';
    commercialSelectionne.value = null;
    clientRecherche.value = '';
    clientSelectionne.value = null;

    // Vider la liste des articles
    tousLesArticles.value = [];

    // Recharger les données pour avoir les stocks à jour
    rechargerDonnees();
}

// Fonction pour gérer le changement d'agence
async function onAgenceChange() {
    // Réinitialiser le vendeur sélectionné quand l'agence change
    form.value.vendeur_id = '';
    form.value.vendeur = '';

    // Vider la liste des articles actuels
    form.value.articles = [];

    // Mettre à jour le Numéro du proforma avec les informations de l'agence
    if (form.value.agence_id && form.value.agence_id !== 'INCONNU') {
        const agence = agences.value.find((a) => a.id === form.value.agence_id);

        if (agence) {
            // Déterminer le ville_id
            let villeId = null;

            if (agence.ville_id) {
                villeId = agence.ville_id;
            } else if (agence.ville && typeof agence.ville === 'object' && agence.ville.id) {
                villeId = agence.ville.id;
            }

            numeroFacture.value = genererNumeroBonCommande(form.value.agence_id, villeId);

            // Charger les articles de l'agence sélectionnée
            await chargerArticlesParAgence(form.value.agence_id);
        }
    }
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
            const totalHT = calculTotalBrut.value;
            if (totalHT > 0) {
                form.value.remise_global = (remise.taux_remise / totalHT) * 100;
            }
        }
    } else {
        form.value.remise_global = 0;
    }
}

// Fonction pour récupérer la description d'un motif
function getMotifDescription(motif) {
    if (!motif) return null;
    return motif.description || null;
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
        comptant: 'Comptant',
        credit: 'Crédit',
        non_specifie: 'Non spécifié',
    };
    return labels[libelle] || libelle;
}

// Fonction pour charger un proforma existant
async function chargerProforma(id) {
    try {
        isLoading.value = true;

        const response = await axiosInstance.get(`/proforma/${id}`);
        const data = response.data;

        // Pré-remplir le formulaire avec les données du proforma
        form.value = {
            client_type: data.client_type,
            client_id: data.client_id || '',
            client_uuid: data.client_uuid ?? null,
            client_detail: data.client_detail || '',
            agence_id: data.agence_id,
            agence_uuid: data.agence_uuid ?? null,
            commercial_id: data.commercial_id,
            commercial_uuid: data.commercial_uuid ?? null,
            acheteur: data.acheteur,
            vendeur_id: data.vendeur_id,
            vendeur_uuid: data.vendeur_uuid ?? null,
            vendeur: data.vendeur,
            remise_active: data.remise_global > 0,
            remise_id: data.remise_id || remises.value.find((item) => Number(item.taux_remise) === Number(data.remise_global))?.id || '',
            remise_uuid: data.remise_uuid || remises.value.find((item) => Number(item.taux_remise) === Number(data.remise_global))?.uuid || null,
            motif_remise_id: data.motif_remise_id || '',
            motif_remise_uuid: data.motif_remise_uuid ?? null,
            remise_global: data.remise_global || 0,
            escompte_global: data.escompte_global || 0,
            tva_global: data.tva_global || 0,
            precompte_global: data.precompte_global || 0,
            mode_paiement: data.mode_paiement || 'APRES_VALIDATION',
            acompte: data.acompte || 0,
            commentaire: data.commentaire || '',
            articles: (data.articles || []).map((article) => {
                const typeUnite = article.type === 'service' ? 'piece' : article.type_unite || article.prix_pour || 'piece';
                const multiplicateurLigne = Number(article.multiplicateur);
                const multiplicateur =
                    article.type === 'service'
                        ? 1
                        : multiplicateurLigne > 0
                          ? multiplicateurLigne
                          : typeUnite === 'pack'
                            ? Number(article.conditionnement_multiplicateur) || 1
                            : 1;
                const quantite = Number(article.quantite);

                return {
                    ...article,
                    type: article.type || 'marchandise',
                    quantite: Number.isFinite(quantite) ? quantite : 0,
                    stock_actuel: nombreStock(article.stock_actuel),
                    prix_vente_ht: Number(article.prix_vente_ht) || 0,
                    prix_pour: typeUnite,
                    multiplicateur,
                    prix_personnalise_type: article.type === 'service' ? 'piece' : article.prix_personnalise_type || typeUnite,
                    prix_personnalise_saisi: article.prix_personnalise_saisi || 0,
                    suggestions: [],
                };
            }),
        };

        // Pré-remplir le client si c'est un client enregistré
        if (data.client_type === 'client' && data.client_id) {
            const client = clients.value.find((c) => c.id === data.client_id);
            if (client) {
                clientRecherche.value = client.nom;
                clientSelectionne.value = client;
            }
        }

        const agence = agences.value.find((item) => Number(item.id) === Number(data.agence_id));
        if (agence) {
            agenceRecherche.value = agence.libelle || agence.nom || '';
            agenceSelectionnee.value = agence;
        }
        const commercial = commerciaux.value.find((item) => Number(item.id) === Number(data.commercial_id));
        if (commercial) {
            commercialRecherche.value = commercial.nom_complet || commercial.nom || '';
            commercialSelectionne.value = commercial;
        }

        // Mettre à jour le Numéro du proforma
        numeroFacture.value = data.code_facture;

        // Charger les articles de l'agence sélectionnée
        if (form.value.agence_id) {
            await chargerArticlesParAgence(form.value.agence_id);
        }

        isLoading.value = false;
    } catch (error) {
        console.error('❌ Erreur lors du chargement du proforma:', error);
        window.$toast?.error('Erreur lors du chargement du proforma');
        isLoading.value = false;
    }
}

async function confirmerFacture() {
    try {
        // Créer le payload avec tous les champs nécessaires pour le proforma
        const payload = {
            client_type: form.value.client_type,
            client_id: form.value.client_id,
            client_uuid: form.value.client_uuid ?? null,
            client_detail: form.value.client_detail,
            agence_id: form.value.agence_id,
            agence_uuid: form.value.agence_uuid ?? null,
            commercial_id: form.value.commercial_id, // Sera ignoré et remplacé par l'utilisateur connecté côté backend
            acheteur: form.value.acheteur,
            // vendeur_id et vendeur ne sont plus envoyés, ils seront remplis côté backend avec l'utilisateur connecté
            remise_global: form.value.remise_global,
            remise_id: form.value.remise_id,
            remise_uuid: form.value.remise_uuid ?? null,
            motif_remise_id: form.value.motif_remise_id,
            motif_remise_uuid: form.value.motif_remise_uuid ?? null,
            remise_info: {
                justification: getMotifDescription(motifSelectionne.value) || '',
            },
            escompte_global: form.value.escompte_global,
            tva_global: form.value.tva_global,
            precompte_global: form.value.precompte_global,
            mode_paiement: 'APRES_VALIDATION', // Mode de paiement fixe pour proforma
            acompte: 0, // Acompte à définir lors de la validation
            commentaire: form.value.commentaire || '',
            articles: form.value.articles.map((article) => {
                const typeUnite = article.type === 'service' ? 'piece' : article.prix_pour || 'piece';
                const multiplicateur = Number(article.multiplicateur);

                return {
                    article_id: article.article_id ?? article.id ?? null,
                    article_uuid: article.article_uuid ?? window.$uuid?.uuidForId(tousLesArticles.value, article.article_id ?? article.id) ?? null,
                    nom: article.nom,
                    quantite: article.quantite,
                    unite: uniteLigne(article),
                    prix_pour: typeUnite, // Envoyer prix_pour pour déterminer type_unite côté backend
                    type_unite: typeUnite,
                    multiplicateur:
                        article.type === 'service'
                            ? 1
                            : multiplicateur > 0
                              ? multiplicateur
                              : Number(conditionnementLigne(article).multiplicateur) || 1,
                    prix_vente_ht: article.prix_vente_ht,
                    taux_tva: parseFloat(form.value.tva_global) || 0, // Utiliser le taux TVA global
                    remise: 0, // Pas de remise par ligne pour le proforma
                };
            }),
        };

        // Les clés étrangères UUID sont la source de vérité : les résoudre
        // depuis les listes chargées (y compris les endpoints compact).
        window.$uuid?.resolveUuids(payload, {
            client: clients.value,
            agence: agences.value,
            commercial: commerciaux.value,
            remise: remises.value,
            motif_remise: motifsRemise.value,
        });

        // Validation supplémentaire avant envoi
        if (form.value.client_type === 'comptoir' && !form.value.client_detail.trim()) {
            throw new Error('Les détails du client comptoir sont requis');
        }

        let response;
        if (modeEdition.value && proformaId.value) {
            // Mode édition : mettre à jour le proforma existant
            response = await axiosInstance.put(`/proforma/${proformaId.value}`, payload);

            window.$toast?.success(`Proforma mis à jour avec succès ! Numéro : ${response.data.code_facture}`);
            emit('saved', response.data.proforma || { id: Number(proformaId.value), code_proforma: response.data.code_facture });
            emit('updated', response.data.proforma || response.data);
        } else {
            // Mode création : créer un nouveau proforma
            response = await axiosInstance.post('/proforma', payload);

            window.$toast?.success(`Proforma créé avec succès ! Numéro : ${response.data.code_facture}`);
        }

        if (!modeEdition.value) {
            resetForm();
            await rechargerDonnees(); // Recharger les données après la validation
        }
    } catch (error) {
        console.error("Erreur d'enregistrement :", error);
        window.$toast?.error("Erreur lors de l'enregistrement du Proforma");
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
