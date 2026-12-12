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
                        {{ clientPrincipalNom }}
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
                <FormSection title="Informations client & agence" tone="blue" step="1" overflow-visible compact class="relative z-50">
                    <template #actions>
                        <button
                            type="button"
                            @click="ouvrirModal('client-agence')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                        >
                            <Plus v-if="!informationsClientRemplies && !agenceRenseignee" class="h-4 w-4" />
                            <Pencil v-else class="h-4 w-4" />
                            {{ informationsClientRemplies || agenceRenseignee ? 'Modifier' : 'Définir' }}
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
                                    :class="
                                        form.client_type === 'client' && !form.client_id
                                            ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200'
                                            : 'border-slate-100 bg-white'
                                    "
                                >
                                    <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Client</p>
                                    <p
                                        class="mt-0.5 truncate text-xs font-semibold"
                                        :class="form.client_type === 'client' && !form.client_id ? 'text-rose-700' : 'text-slate-800'"
                                    >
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
                                v-if="
                                    form.client_type === 'comptoir' &&
                                    (form.client_comptoir_telephone || form.client_comptoir_adresse || form.client_comptoir_email)
                                "
                                class="mt-2 space-y-0.5 text-[11px] text-slate-500"
                            >
                                <p v-if="form.client_comptoir_telephone">
                                    <span class="font-semibold text-slate-700">Téléphone :</span> {{ form.client_comptoir_telephone }}
                                </p>
                                <p v-if="form.client_comptoir_adresse">
                                    <span class="font-semibold text-slate-700">Adresse :</span> {{ form.client_comptoir_adresse }}
                                </p>
                                <p v-if="form.client_comptoir_email">
                                    <span class="font-semibold text-slate-700">E-mail :</span> {{ form.client_comptoir_email }}
                                </p>
                            </div>
                        </section>

                        <section class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-3">
                            <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-wider text-indigo-500 uppercase">
                                <Building class="h-3.5 w-3.5" />Agence & disponibilité
                            </h3>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div
                                    class="min-w-0 rounded-lg border px-2.5 py-2"
                                    :class="!form.agence_id ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-indigo-100/70 bg-white'"
                                >
                                    <p
                                        class="text-[9px] font-bold tracking-wider uppercase"
                                        :class="!form.agence_id ? 'text-rose-600' : 'text-indigo-400'"
                                    >
                                        Agence / magasin / dépôt
                                    </p>
                                    <p class="mt-0.5 truncate text-xs font-semibold" :class="!form.agence_id ? 'text-rose-700' : 'text-indigo-900'">
                                        {{ agenceNom }}
                                    </p>
                                </div>
                                <div class="min-w-0 rounded-lg border border-indigo-100/70 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-indigo-400 uppercase">Mode</p>
                                    <p class="mt-0.5 truncate text-xs font-semibold text-indigo-900">
                                        {{ autresAgencesActive ? 'Agence sélectionnée' : 'Agence automatique' }}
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
                            <Pencil v-if="form.articles.length > 0 || taxesRemisesRemplies" class="h-4 w-4" />
                            <Plus v-else class="h-4 w-4" />
                            {{ form.articles.length > 0 || taxesRemisesRemplies ? 'Modifier' : 'Définir' }}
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
                                <Tag class="h-4 w-4" /> Articles à facturer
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
                            :class="
                                form.remise_active && !isEditMode && (!form.remise_id || !form.motif_remise_id)
                                    ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200'
                                    : 'border-amber-100 bg-amber-50/40'
                            "
                        >
                            <h3
                                class="mb-2 flex items-center gap-2 text-xs font-bold tracking-wider uppercase"
                                :class="
                                    form.remise_active && !isEditMode && (!form.remise_id || !form.motif_remise_id)
                                        ? 'text-rose-600'
                                        : 'text-amber-600'
                                "
                            >
                                <Scale class="h-4 w-4" /> Taxes & remises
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
                    </div> </FormSection
                ><FormSection title="Paiement & commentaire" tone="emerald" step="3" compact>
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium" :class="!form.mode_paiement ? 'text-rose-700' : 'text-slate-700'">
                                Mode de paiement <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.mode_paiement"
                                class="w-full rounded-xl border px-3 py-2 text-sm shadow-sm transition focus:ring-2 focus:outline-none"
                                :class="
                                    !form.mode_paiement
                                        ? 'border-rose-400 bg-rose-50 focus:border-rose-500 focus:ring-rose-100'
                                        : 'border-slate-300 bg-white focus:border-emerald-500 focus:ring-emerald-100'
                                "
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
                        <SummaryRow label="Client" :value="clientPrincipalNom" />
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
                                <div
                                    v-if="(form.remise_active && form.remise_global > 0) || Number(form.escompte_global) > 0"
                                    class="flex items-center justify-between gap-3"
                                >
                                    <dt class="text-slate-500">Montant {{ facturationTTC ? 'TTC' : 'HT' }} brut</dt>
                                    <dd class="font-semibold text-slate-800">{{ formaterPrix(calculTotalBrut) }} FCFA</dd>
                                </div>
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
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="recap-facture-title"
                @click.self="showRecapModal = false"
                @keydown.esc="showRecapModal = false"
            >
                <div class="flex max-h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70">
                    <div class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Validation</p>
                            <h2 id="recap-facture-title" class="mt-0.5 text-xl font-bold text-slate-900">Récapitulatif de la facture</h2>
                        </div>
                        <button
                            @click="showRecapModal = false"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto p-4 sm:p-5">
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
                                    <p><span class="font-semibold">Solde à payer :</span> {{ recapitulatif.solde }} FCFA</p>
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
                                    <span class="font-semibold text-slate-800">{{ recapitulatif.totalHT }} FCFA</span>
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
                                    <span class="text-lg font-bold text-rose-600">{{ recapitulatif.solde }} FCFA</span>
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
                                                            ? conditionnementLigne(art).conditionnement
                                                            : conditionnementLigne(art).sousConditionnement?.libelle ||
                                                              conditionnementLigne(art).sousConditionnement?.conditionnement ||
                                                              (conditionnementLigne(art).libelle !== conditionnementLigne(art).conditionnement
                                                                  ? conditionnementLigne(art).libelle
                                                                  : 'unité')
                                                    }}
                                                    <span v-if="(art.prix_pour || 'pack') === 'pack'" class="text-slate-400">
                                                        {{ totalConditionnement(art.article || art, art.quantite, art.multiplicateur) }}
                                                    </span>
                                                </span>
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

                    <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-5 py-3 sm:px-6">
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

            <div
                v-if="showCaisseModal"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-labelledby="select-caisse-title"
                @click.self="fermerModalCaisse"
                @keydown.esc="fermerModalCaisse"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Encaissement</p>
                            <h3 id="select-caisse-title" class="mt-0.5 text-lg font-bold text-slate-900">Sélectionner une caisse</h3>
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
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-labelledby="select-vendeur-title"
                @click.self="fermerModalVendeur"
                @keydown.esc="fermerModalVendeur"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Vente</p>
                            <h3 id="select-vendeur-title" class="mt-0.5 flex items-center gap-2 text-lg font-bold text-slate-900">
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
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-labelledby="reset-facture-title"
                @click.self="showResetConfirm = false"
                @keydown.esc="showResetConfirm = false"
            >
                <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70">
                    <div class="border-b border-slate-100 px-6 py-5">
                        <span class="mb-3 flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-50 text-rose-600"
                            ><X class="h-5 w-5"
                        /></span>
                        <h3 id="reset-facture-title" class="text-lg font-bold text-slate-900">Réinitialiser le formulaire ?</h3>
                        <p class="mt-2 text-sm text-slate-500">Toutes les saisies non enregistrées seront perdues.</p>
                    </div>
                    <div class="flex justify-end gap-3 bg-slate-50 px-6 py-4">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                            @click="showResetConfirm = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700"
                            @click="confirmerReinitialisation"
                        >
                            Réinitialiser
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
        <Teleport to="body">
            <div
                v-if="activeModal === 'client-agence'"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-client-agence-title"
                @click.self="annulerModal"
                @keydown.esc="annulerModal"
            >
                <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                    <!-- En-tête -->
                    <div
                        class="flex shrink-0 items-center justify-between gap-4 border-b border-blue-100 bg-gradient-to-r from-blue-50 via-white to-indigo-50 px-4 py-3 sm:px-5"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600 shadow-sm ring-1 ring-blue-100"
                            >
                                <Users class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold tracking-[0.14em] text-blue-600 uppercase">Informations client + agence</p>
                                <h2 id="modal-client-agence-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">
                                    Renseigner les informations du client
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

                    <!-- Corps -->
                    <div class="overflow-y-auto bg-slate-50/80 p-3 sm:p-4">
                        <div class="space-y-3">
                            <!-- Section Informations client -->
                            <FormSection
                                title="Informations client"
                                tone="blue"
                                step="1"
                                overflow-visible
                                compact
                                class="relative z-50 rounded-2xl border border-slate-200 bg-white shadow-sm"
                            >
                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                    <!-- Type de client -->
                                    <div class="grid min-w-0 grid-cols-1 gap-4 lg:col-span-2 lg:grid-cols-2">
                                        <div class="space-y-2">
                                            <label class="block text-xs font-semibold text-slate-700">Type de client</label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <button
                                                    type="button"
                                                    @click="
                                                        form.client_type = 'client';
                                                        onClientTypeChange();
                                                    "
                                                    :class="[
                                                        'flex min-h-10 items-center justify-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition sm:text-sm',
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
                                                        'flex min-h-10 items-center justify-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition sm:text-sm',
                                                        form.client_type === 'comptoir'
                                                            ? 'border-blue-500 bg-blue-50 text-blue-700'
                                                            : 'border-slate-200 bg-white text-slate-600 hover:border-blue-300',
                                                    ]"
                                                >
                                                    <FileText class="h-4 w-4" />
                                                    Client comptoir
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Client enregistré -->
                                        <div v-if="form.client_type === 'client'" class="relative mt-1 min-w-0 space-y-2" style="z-index: 50">
                                            <label class="block text-xs font-semibold text-slate-700">
                                                <Search class="mr-1 inline h-4 w-4 text-slate-400" />Client enregistré
                                                <span class="text-rose-500">*</span>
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
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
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
                                                class="relative z-10 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"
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
                                                        <span
                                                            v-if="client.taux_precompte"
                                                            class="rounded bg-indigo-50 px-2 py-0.5 font-medium text-indigo-700"
                                                        >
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

                                        <!-- Client comptoir -->
                                        <div v-else class="mt-1 grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700"
                                                    >Nom du client comptoir <span class="font-normal text-slate-400">(facultatif)</span></label
                                                >
                                                <input
                                                    v-model="form.client_comptoir_nom"
                                                    type="text"
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                                    placeholder="comptoir"
                                                />
                                                <p class="mt-1 text-[11px] text-slate-400">Facultatif. Valeur initiale : comptoir.</p>
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700"
                                                    >Téléphone <span class="font-normal text-slate-400">(facultatif)</span></label
                                                >
                                                <input
                                                    v-model="form.client_comptoir_telephone"
                                                    type="tel"
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                                    placeholder="Ex : +237 690 123 456"
                                                />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700"
                                                    >Adresse <span class="font-normal text-slate-400">(facultative)</span></label
                                                >
                                                <input
                                                    v-model="form.client_comptoir_adresse"
                                                    type="text"
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                                    placeholder="Douala, Bépanda..."
                                                />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700"
                                                    >E-mail <span class="font-normal text-slate-400">(facultatif)</span></label
                                                >
                                                <input
                                                    v-model="form.client_comptoir_email"
                                                    type="email"
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                                    placeholder="client@exemple.com"
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Acheteur et commercial à droite -->
                                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:col-span-2">
                                        <div class="relative min-w-0 space-y-2" style="z-index: 40">
                                            <label class="block text-xs font-semibold text-slate-700">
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
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                                placeholder="Rechercher un commercial…"
                                            />
                                            <span v-else class="min-w-0 flex-1 truncate text-xs font-medium text-blue-900">
                                                {{ currentCommercialName }}
                                            </span>
                                            <input type="hidden" v-model="form.commercial_id" />
                                            <div
                                                v-if="showCommercialSuggestions && commercialSuggestions.length > 0"
                                                class="relative z-10 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"
                                            >
                                                <div
                                                    v-for="commercial in commercialSuggestions"
                                                    :key="commercial.id"
                                                    @mousedown="selectionnerCommercial(commercial)"
                                                    class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-blue-50"
                                                >
                                                    <div class="flex items-center justify-between gap-2">
                                                        <div class="text-sm font-medium text-slate-900">{{ nomPersonne(commercial) }}</div>
                                                        <div
                                                            v-if="commercial.code"
                                                            class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600"
                                                        >
                                                            {{ commercial.code }}
                                                        </div>
                                                    </div>
                                                    <div v-if="commercial.email" class="mt-0.5 text-xs text-slate-500">{{ commercial.email }}</div>
                                                </div>
                                            </div>
                                            <div
                                                v-if="
                                                    showCommercialSuggestions && commercialSuggestions.length === 0 && rechercheCommercial.length > 0
                                                "
                                                class="relative z-10 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500 shadow-sm"
                                            >
                                                Aucun commercial trouvé pour « {{ rechercheCommercial }} »
                                            </div>
                                            <div
                                                v-if="commercialSelectionne && !showCommercialSuggestions"
                                                class="relative z-10 flex w-full items-center justify-between gap-2 rounded-xl border border-blue-200 bg-blue-50 px-2.5 py-1.5"
                                            >
                                                <span class="truncate text-xs font-medium text-blue-800">
                                                    {{ nomPersonne(commercialSelectionne) }}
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

                                        <div class="min-w-0 space-y-2">
                                            <label class="block text-xs font-semibold text-slate-700">
                                                <User class="mr-1 inline h-4 w-4 text-slate-400" />Acheteur <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                v-model="form.acheteur"
                                                type="text"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                                placeholder="Nom complet du client"
                                            />
                                        </div>

                                        <input type="hidden" v-model="form.agence_id" />
                                        <input type="hidden" v-model="form.vendeur_id" />
                                    </div>
                                </div>
                            </FormSection>

                            <!-- Section Agence & disponibilité -->
                            <FormSection
                                title="Agence & disponibilité"
                                tone="indigo"
                                step="2"
                                overflow-visible
                                compact
                                class="relative z-10 rounded-2xl border border-indigo-100 bg-white shadow-sm"
                            >
                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
                                    <div>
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
                                            class="mt-3 flex min-w-0 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
                                        >
                                            <Building class="h-4 w-4 text-indigo-500" />
                                            <span class="font-medium text-slate-600">Agence :</span>
                                            <span class="font-semibold text-indigo-700">{{ agenceVendeurNom || 'Chargement…' }}</span>
                                        </div>

                                        <template v-else>
                                            <div class="mt-3 space-y-2">
                                                <label class="block text-xs font-semibold text-slate-700">
                                                    Sélectionner une agence <span class="text-rose-500">*</span>
                                                </label>
                                                <div class="relative min-w-0 space-y-2" style="z-index: 50">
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
                                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                                                        placeholder="Rechercher une agence, magasin, dépôt ou entrepôt…"
                                                    />
                                                    <div
                                                        v-if="showAgenceSuggestions && agenceSuggestions.length > 0"
                                                        class="relative z-10 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"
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
                                                                <span
                                                                    v-if="agence.type_agence"
                                                                    class="rounded bg-indigo-50 px-2 py-0.5 text-indigo-700"
                                                                >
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
                                                        class="relative z-10 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500 shadow-sm"
                                                    >
                                                        Aucune agence trouvée pour « {{ rechercheAgence }} »
                                                    </div>
                                                    <div
                                                        v-if="agenceManuelleSelectionnee"
                                                        class="flex min-w-0 items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs"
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
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-3 sm:col-span-2">
                                        <p class="text-xs font-semibold tracking-wider text-indigo-600 uppercase">Disponibilité</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Les articles et la disponibilité sont chargés pour l’agence choisie.
                                            <span v-if="agenceVendeurNom"
                                                >L’agence automatique est <strong>{{ agenceVendeurNom }}</strong
                                                >.</span
                                            >
                                        </p>
                                    </div>
                                </div>
                            </FormSection>
                        </div>
                    </div>

                    <!-- Pied -->
                    <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                        <p class="hidden text-xs text-slate-400 sm:block">Les champs marqués * sont obligatoires.</p>
                        <div class="ml-auto flex gap-2">
                            <button
                                type="button"
                                @click="annulerModal"
                                class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                @click="validerModal"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                            >
                                <Check class="h-4 w-4" />Valider
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="activeModal === 'articles-taxes'"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-articles-taxes-title"
                @click.self="annulerModal"
                @keydown.esc="annulerModal"
            >
                <div class="flex max-h-[94vh] w-full max-w-[96vw] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                    <!-- En-tête -->
                    <div
                        class="flex shrink-0 items-center justify-between gap-4 border-b border-purple-100 bg-gradient-to-r from-purple-50 via-white to-fuchsia-50 px-4 py-3 sm:px-6"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-purple-600 shadow-sm ring-1 ring-purple-100"
                            >
                                <Tag class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold tracking-[0.14em] text-purple-600 uppercase">Configuration de la facture · Étape 2</p>
                                <h2 id="modal-articles-taxes-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">
                                    Articles à facturer, taxes & remises
                                </h2>
                                <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">
                                    Saisissez les lignes et ajustez les taxes. Section facultative sauf les articles.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="annulerModal"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Corps -->
                    <div class="overflow-auto bg-slate-50/80 p-3 sm:p-4">
                        <div class="space-y-3">
                            <!-- Articles -->
                            <FormSection
                                title="Articles à facturer"
                                tone="purple"
                                step="2"
                                overflow-visible
                                compact
                                class="relative z-40 rounded-2xl border border-purple-100 bg-white shadow-sm"
                            >
                                <template #actions>
                                    <button
                                        type="button"
                                        @click="addArticle"
                                        class="inline-flex items-center gap-2 rounded-lg bg-purple-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700"
                                    >
                                        <Plus class="h-4 w-4" />
                                        Ajouter un article
                                    </button>
                                </template>

                                <div
                                    v-if="form.articles.length === 0"
                                    class="rounded-xl border border-dashed border-purple-200 bg-purple-50/50 px-4 py-8 text-center text-sm text-slate-500"
                                >
                                    Aucun article ajouté. Utilisez le bouton « Ajouter un article ».
                                </div>

                                <div v-else class="space-y-3">
                                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                                        <table class="w-full min-w-[1180px] table-fixed border-collapse text-left text-sm">
                                            <colgroup>
                                                <col class="w-[30%]" />
                                                <col class="w-[25%]" />
                                                <col class="w-[9%]" />
                                                <col class="w-[17%]" />
                                                <col class="w-[14%]" />
                                                <col class="w-[5%]" />
                                            </colgroup>
                                            <thead>
                                                <tr class="border-b border-slate-200 bg-slate-50">
                                                    <th class="px-4 py-3 text-xs font-bold tracking-wide text-slate-600 uppercase">Article</th>
                                                    <th class="px-3 py-3 text-xs font-bold tracking-wide text-slate-600 uppercase">Tarif unitaire</th>
                                                    <th class="px-3 py-3 text-center text-xs font-bold tracking-wide text-slate-600 uppercase">
                                                        Quantité
                                                    </th>
                                                    <th class="px-3 py-3 text-xs font-bold tracking-wide text-slate-600 uppercase">
                                                        Conditionnement
                                                    </th>
                                                    <th class="px-3 py-3 text-right text-xs font-bold tracking-wide text-slate-600 uppercase">
                                                        Total ligne
                                                    </th>
                                                    <th class="px-2 py-3"></th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <tr
                                                    v-for="(ligne, index) in form.articles"
                                                    :key="index"
                                                    class="group border-b border-slate-100 bg-white transition-colors hover:bg-purple-50/30"
                                                >
                                                    <td class="px-4 py-3 align-top">
                                                        <div class="relative min-w-0">
                                                            <input
                                                                v-model="ligne.nom"
                                                                @input="ouvrirSuggestionsArticle($event, ligne, index)"
                                                                @blur="masquerSuggestions(ligne)"
                                                                @focus="ouvrirSuggestionsArticle($event, ligne, index)"
                                                                type="text"
                                                                aria-label="Article"
                                                                title="Article"
                                                                placeholder="Rechercher un article…"
                                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition placeholder:text-slate-400 focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
                                                            />
                                                            <div
                                                                v-if="ligne.nom && (ligne.stock_actuel !== undefined || ligne.type)"
                                                                class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500"
                                                            >
                                                                <span
                                                                    v-if="ligne.type === 'service'"
                                                                    class="rounded bg-sky-50 px-1.5 py-0.5 text-sky-700"
                                                                    >Service</span
                                                                >
                                                                <template v-else>
                                                                    <span>
                                                                        Stock :
                                                                        <span class="font-semibold text-slate-700">{{
                                                                            displayNumber(ligne.stock_actuel ?? 0)
                                                                        }}</span>
                                                                    </span>
                                                                    <span class="rounded bg-slate-100 px-1.5 py-0.5">
                                                                        Cond. :
                                                                        {{
                                                                            displayNumber(
                                                                                conditionnementLigne(ligne).multiplicateur > 1
                                                                                    ? Math.floor(
                                                                                          Number(ligne.stock_actuel || 0) /
                                                                                              conditionnementLigne(ligne).multiplicateur,
                                                                                      )
                                                                                    : Number(ligne.stock_actuel || 0),
                                                                            )
                                                                        }}
                                                                        {{ conditionnementLigne(ligne).conditionnement || '' }}
                                                                    </span>
                                                                    <span
                                                                        v-if="conditionnementLigne(ligne).sousConditionnement"
                                                                        class="rounded bg-amber-50 px-1.5 py-0.5 text-amber-700"
                                                                    >
                                                                        Sous-cond. :
                                                                        {{
                                                                            displayNumber(
                                                                                conditionnementLigne(ligne).multiplicateur > 1
                                                                                    ? Number(ligne.stock_actuel || 0) %
                                                                                          conditionnementLigne(ligne).multiplicateur
                                                                                    : Number(ligne.stock_actuel || 0),
                                                                            )
                                                                        }}
                                                                        {{
                                                                            conditionnementLigne(ligne).sousConditionnement.libelle ||
                                                                            conditionnementLigne(ligne).sousConditionnement.conditionnement
                                                                        }}
                                                                    </span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <div class="space-y-1.5">
                                                            <select
                                                                v-model="ligne.type_prix"
                                                                @change="onTypePrixChange(ligne)"
                                                                aria-label="Tarifs disponibles"
                                                                title="Tarifs disponibles"
                                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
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
                                                            <input
                                                                v-model.number="ligne.prix_vente_ht"
                                                                type="number"
                                                                min="0"
                                                                step="1"
                                                                aria-label="Prix unitaire"
                                                                title="Prix unitaire (personnalisable)"
                                                                placeholder="Prix unitaire"
                                                                @input="onPrixManuelChange(ligne)"
                                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm shadow-sm transition placeholder:text-slate-400 focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
                                                            />
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <input
                                                            v-model.number="ligne.quantite"
                                                            type="number"
                                                            aria-label="Quantité"
                                                            title="Quantité"
                                                            :min="ligne.type === 'service' ? 0 : 1"
                                                            :max="ligne.type === 'service' ? undefined : ligne.stock_actuel || 1"
                                                            @input="calculerTotaux"
                                                            :class="[
                                                                'w-full rounded-lg border px-2 py-2.5 text-center text-sm font-semibold shadow-sm transition focus:ring-2 focus:outline-none',
                                                                ligne.type !== 'service' &&
                                                                ligne.stock_actuel !== null &&
                                                                ligne.stock_actuel !== undefined &&
                                                                getQuantiteEnPieces(ligne) > ligne.stock_actuel
                                                                    ? 'border-rose-400 bg-rose-50 text-rose-600 focus:border-rose-500 focus:ring-rose-100'
                                                                    : 'border-slate-300 bg-white text-slate-800 focus:border-blue-500 focus:ring-blue-100',
                                                            ]"
                                                        />
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <select
                                                            v-model="ligne.prix_pour"
                                                            @change="onPrixPourChange(ligne)"
                                                            aria-label="Prix pour"
                                                            title="Prix pour"
                                                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
                                                        >
                                                            <option value="piece">
                                                                🔹 1
                                                                {{
                                                                    conditionnementLigne(ligne).sousConditionnement?.libelle ||
                                                                    conditionnementLigne(ligne).sousConditionnement?.conditionnement ||
                                                                    (conditionnementLigne(ligne).libelle &&
                                                                    conditionnementLigne(ligne).libelle !==
                                                                        conditionnementLigne(ligne).conditionnement
                                                                        ? conditionnementLigne(ligne).libelle
                                                                        : 'Pièce')
                                                                }}
                                                            </option>
                                                            <option value="pack">
                                                                📦 1 {{ conditionnementLigne(ligne).conditionnement || 'Pack' }}
                                                            </option>
                                                        </select>
                                                        <p v-if="ligne.type !== 'service' && ligne.quantite" class="mt-1 text-[11px] text-slate-500">
                                                            Total :
                                                            <span class="font-semibold text-slate-700">{{
                                                                displayNumber(getQuantiteEnPieces(ligne))
                                                            }}</span>
                                                            {{
                                                                ligne.sous_conditionnement_libelle ||
                                                                ligne.sous_conditionnement_nom ||
                                                                conditionnementLigne(ligne).sousConditionnement?.libelle ||
                                                                'pièce(s)'
                                                            }}
                                                        </p>
                                                    </td>
                                                    <td class="px-3 py-3 text-right align-top">
                                                        <span
                                                            class="inline-block rounded-lg bg-purple-50 px-2.5 py-2 text-sm font-bold text-purple-800"
                                                        >
                                                            {{ formaterPrix(calculerTotalLigne(ligne)) }} FCFA
                                                        </span>
                                                    </td>
                                                    <td class="px-2 py-3 text-right align-top">
                                                        <button
                                                            type="button"
                                                            @click="removeArticle(index)"
                                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-50"
                                                            title="Supprimer cette ligne"
                                                        >
                                                            <Trash class="h-4 w-4" />
                                                        </button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                            <tfoot v-if="form.articles.length">
                                                <tr class="bg-slate-100 font-semibold text-slate-900">
                                                    <td class="px-4 py-3 text-sm" colspan="4">Total des articles</td>
                                                    <td class="px-3 py-3 text-right text-sm">
                                                        {{ formaterPrix(form.articles.reduce((s, l) => s + calculerTotalLigne(l), 0)) }} FCFA
                                                    </td>
                                                    <td class="px-2 py-3" colspan="2"></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </FormSection>

                            <!-- Taxes & remises -->
                            <FormSection
                                title="Taxes & remises"
                                tone="amber"
                                step="3"
                                compact
                                class="rounded-2xl border border-amber-100 bg-white shadow-sm"
                            >
                                <div class="mb-3 flex flex-wrap items-center gap-2">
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
                                </div>
                                <div class="grid grid-cols-2 gap-2 md:grid-cols-4 md:gap-3">
                                    <div class="flex flex-col rounded-xl border border-amber-100 bg-amber-50/80 p-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold tracking-wide text-amber-700 uppercase">TVA</span>
                                            <span class="text-[11px] font-medium text-slate-600">TVA client</span>
                                        </div>
                                        <p class="mt-1.5 text-base font-bold text-amber-900">{{ tauxTvaFormate }} %</p>
                                    </div>
                                    <div class="rounded-xl border border-amber-100 bg-amber-50/80 p-3">
                                        <p class="text-xs font-bold tracking-wide text-amber-700 uppercase">Précompte</p>
                                        <p class="mt-1.5 text-base font-bold text-amber-900">{{ form.precompte_global || 0 }} %</p>
                                    </div>
                                    <div class="rounded-xl border border-amber-100 bg-amber-50/80 p-3">
                                        <p class="text-xs font-bold tracking-wide text-amber-700 uppercase">Escompte</p>
                                        <p class="mt-1.5 text-base font-bold text-amber-900">{{ form.escompte_global || 0 }} %</p>
                                    </div>
                                    <div class="min-w-0 rounded-xl border border-amber-100 bg-amber-50/80 p-3">
                                        <p class="text-xs font-bold tracking-wide text-amber-700 uppercase">Remise</p>
                                        <p class="mt-1.5 truncate text-sm font-bold text-amber-900">{{ remiseTaxeResume }}</p>
                                    </div>
                                </div>

                                <div v-if="form.remise_active" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                    <div class="min-w-0 space-y-1.5">
                                        <label class="block text-xs font-semibold text-slate-700">Type de remise</label>
                                        <select
                                            v-model="form.remise_id"
                                            @change="onRemiseChange"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option value="">— Choisir une remise —</option>
                                            <option v-for="remise in remises" :key="remise?.id" :value="remise?.id">
                                                {{ remise?.libelle || 'Remise sans nom' }} ({{ remise?.montant_remise_formate || '0%' }})
                                            </option>
                                        </select>
                                    </div>
                                    <div class="min-w-0 space-y-1.5">
                                        <label class="block text-xs font-semibold text-slate-700">Motif de remise</label>
                                        <select
                                            v-model="form.motif_remise_id"
                                            @change="onMotifRemiseChange"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option value="">— Choisir un motif —</option>
                                            <option v-for="motif in motifsRemise" :key="motif?.id" :value="motif?.id">
                                                {{ motif?.icone || '' }} {{ motif?.libelle || 'Motif sans nom' }}
                                            </option>
                                        </select>
                                    </div>
                                    <div class="min-w-0 space-y-1.5">
                                        <label class="block text-xs font-semibold text-slate-700">Justification</label>
                                        <span
                                            class="block min-h-11 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm leading-relaxed text-slate-700"
                                        >
                                            <template v-if="getMotifDescription(motifSelectionne)">{{
                                                getMotifDescription(motifSelectionne)
                                            }}</template>
                                            <template v-else-if="form.motif_remise_id">⚠️ Description non disponible pour ce motif</template>
                                            <template v-else>Sélectionnez un motif pour voir sa description…</template>
                                        </span>
                                    </div>
                                </div>

                                <p v-if="!form.remise_active" class="mt-3 text-[10px] leading-none text-slate-400">
                                    Section optionnelle. TVA, précompte, escompte et remises restent synchronisés.
                                </p>
                            </FormSection>
                        </div>
                    </div>

                    <Teleport to="body">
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
                                @mousedown.prevent="choisirArticle(articleSuggestionsIndex, article)"
                                class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-purple-50"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-900">{{ article?.nom || 'Article sans nom' }}</span>
                                    <span class="shrink-0 text-xs font-bold text-purple-600">
                                        Stock : {{ displayNumber(article?.stock_actuel || 0) }}
                                    </span>
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                    <span class="flex min-w-0 items-center gap-1 truncate">
                                        <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                                        {{ getAgenceName(article?.agence_id) || 'Agence inconnue' }}
                                    </span>
                                    <span class="shrink-0">{{ article?.code || 'Code : N/A' }}</span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-600">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5">
                                        Cond. :
                                        {{
                                            displayNumber(
                                                conditionnementArticle(article).multiplicateur > 1
                                                    ? Math.floor(Number(article?.stock_actuel || 0) / conditionnementArticle(article).multiplicateur)
                                                    : Number(article?.stock_actuel || 0),
                                            )
                                        }}
                                        {{ conditionnementArticle(article).conditionnement || '' }}
                                        <template v-if="conditionnementArticle(article).multiplicateur > 1">
                                            (x{{ displayNumber(conditionnementArticle(article).multiplicateur) }})
                                        </template>
                                    </span>
                                    <span
                                        v-if="conditionnementArticle(article).sousConditionnement"
                                        class="rounded bg-amber-50 px-1.5 py-0.5 text-amber-700"
                                    >
                                        Sous-cond. :
                                        {{
                                            displayNumber(
                                                conditionnementArticle(article).multiplicateur > 1
                                                    ? Number(article?.stock_actuel || 0) % conditionnementArticle(article).multiplicateur
                                                    : Number(article?.stock_actuel || 0),
                                            )
                                        }}
                                        {{
                                            conditionnementArticle(article).sousConditionnement.libelle ||
                                            conditionnementArticle(article).sousConditionnement.conditionnement
                                        }}
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </Teleport>

                    <!-- Pied -->
                    <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-6">
                        <p class="hidden text-xs text-slate-400 sm:block">Les articles sont obligatoires pour valider la facture.</p>
                        <div class="ml-auto flex gap-2">
                            <button
                                type="button"
                                @click="annulerModal"
                                class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                @click="validerModal"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700"
                            >
                                <Check class="h-4 w-4" />Valider articles & taxes
                            </button>
                        </div>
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
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle, totalConditionnement } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

import {
    Boxes,
    Building,
    Calculator,
    Check,
    FileText,
    MessageSquare,
    Pencil,
    Plus,
    Scale,
    Search,
    Tag,
    Trash,
    User,
    UserCheck,
    Users,
    X,
} from 'lucide-vue-next';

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
    const clientValide = form.value.client_type === 'comptoir' ? true : form.value.client_id !== '';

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
        // Nom, téléphone, adresse et e-mail du client comptoir sont facultatifs.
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
            enrichirLignesAvecArticles();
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

const activeModal = ref(null);
let modalSnapshot = null;

function clonerEtat(value) {
    return JSON.parse(JSON.stringify(value));
}

function ouvrirModal(name) {
    modalSnapshot = {
        form: clonerEtat(form.value),
        commercialSelectionne: clonerEtat(commercialSelectionne.value),
        rechercheCommercial: rechercheCommercial.value,
        rechercheClient: rechercheClient.value,
        agenceManuelleSelectionnee: clonerEtat(agenceManuelleSelectionnee.value),
        autresAgencesActive: autresAgencesActive.value,
        rechercheAgence: rechercheAgence.value,
        tousLesArticles: clonerEtat(tousLesArticles.value),
        numeroFacture: numeroFacture.value,
    };
    activeModal.value = name;

    if (name === 'articles-taxes') {
        const agenceId = form.value.agence_id || currentVendeurAgenceId.value || null;
        if (agenceId && (!Array.isArray(tousLesArticles.value) || tousLesArticles.value.length === 0)) {
            void chargerArticlesParAgence(agenceId);
        }
    }
}

function annulerModal() {
    if (modalSnapshot) {
        form.value = modalSnapshot.form;
        commercialSelectionne.value = modalSnapshot.commercialSelectionne;
        rechercheCommercial.value = modalSnapshot.rechercheCommercial;
        rechercheClient.value = modalSnapshot.rechercheClient;
        agenceManuelleSelectionnee.value = modalSnapshot.agenceManuelleSelectionnee;
        autresAgencesActive.value = modalSnapshot.autresAgencesActive;
        rechercheAgence.value = modalSnapshot.rechercheAgence;
        tousLesArticles.value = modalSnapshot.tousLesArticles;
        numeroFacture.value = modalSnapshot.numeroFacture;
    }

    showClientSuggestions.value = false;
    showCommercialSuggestions.value = false;
    showAgenceSuggestions.value = false;
    activeModal.value = null;
    modalSnapshot = null;
}

function validerModal() {
    if (form.value.client_type === 'comptoir') {
        synchroniserClientComptoir();
    }

    calculerTotaux();
    articleSuggestionsIndex.value = null;
    activeModal.value = null;
    modalSnapshot = null;
}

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
    client_comptoir_nom: '',
    client_comptoir_telephone: '',
    client_comptoir_adresse: '',
    client_comptoir_email: '',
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

function synchroniserClientComptoir() {
    if (form.value.client_type !== 'comptoir') return;

    const nom = String(form.value.client_comptoir_nom || '').trim() || 'comptoir';
    const telephone = String(form.value.client_comptoir_telephone || '').trim();
    const adresse = String(form.value.client_comptoir_adresse || '').trim();
    const email = String(form.value.client_comptoir_email || '').trim();

    form.value.client_detail = [nom, telephone ? `Tél. ${telephone}` : '', adresse, email ? `E-mail : ${email}` : ''].filter(Boolean).join(' — ');
}

watch(
    () => [
        form.value.client_type,
        form.value.client_comptoir_nom,
        form.value.client_comptoir_telephone,
        form.value.client_comptoir_adresse,
        form.value.client_comptoir_email,
    ],
    () => synchroniserClientComptoir(),
);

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
        client_comptoir_nom: facture.client_id ? '' : String(facture.client_detail || '').split(' — ')[0] || 'comptoir',
        client_comptoir_telephone: '',
        client_comptoir_adresse: '',
        client_comptoir_email: '',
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
            const merged = { ...source, ...ligne };
            const cond = conditionnementArticle({
                ...source,
                ...ligne,
                sous_conditionnement_nom: ligne.sous_conditionnement_nom || source.sous_conditionnement_nom || '',
                sous_conditionnement_libelle: ligne.sous_conditionnement_libelle || source.sous_conditionnement_libelle || '',
                sous_conditionnement_multiplicateur: ligne.sous_conditionnement_multiplicateur ?? source.sous_conditionnement_multiplicateur ?? null,
                conditionnement_nom: ligne.conditionnement_nom || source.conditionnement_nom || source.conditionnement || '',
                conditionnement_libelle: ligne.conditionnement_libelle || source.conditionnement_libelle || '',
                conditionnement_multiplicateur: ligne.conditionnement_multiplicateur ?? source.conditionnement_multiplicateur ?? null,
            });
            return {
                ...source,
                ...ligne,
                article_id: ligne.article_id || source.id || null,
                nom: ligne.designation || ligne.nom || source.nom || '',
                quantite,
                type_prix: '',
                prix_vente_ht:
                    facturationTTC.value && quantite > 0
                        ? Number(ligne.montant_ttc || ligne.total_ligne_ttc || 0) / quantite
                        : Number(ligne.prix_vente_ht || 0),
                prix_pour: ligne.prix_pour || 'piece',
                multiplicateur: Number(ligne.multiplicateur || cond.multiplicateur || 1),
                remise: Number(ligne.remise || 0),
                taux_tva: Number(ligne.tva || facture.tva || 0),
                prix_detaillant: Number(source.prix_detailant || ligne.prix_detaillant || 0),
                conditionnement: cond.conditionnement,
                conditionnement_nom: cond.conditionnement,
                conditionnement_libelle: cond.libelle,
                conditionnement_multiplicateur: cond.multiplicateur,
                sous_conditionnement_nom:
                    cond.sousConditionnement?.conditionnement || ligne.sous_conditionnement_nom || source.sous_conditionnement_nom || '',
                sous_conditionnement_libelle:
                    cond.sousConditionnement?.libelle || ligne.sous_conditionnement_libelle || source.sous_conditionnement_libelle || '',
                sous_conditionnement_multiplicateur:
                    cond.sousConditionnement?.multiplicateur ??
                    ligne.sous_conditionnement_multiplicateur ??
                    source.sous_conditionnement_multiplicateur ??
                    null,
                unite: ligne.unite || (() => {
                    const prixPour = ligne.prix_pour || 'piece';
                    if (prixPour === 'pack') {
                        return cond.conditionnement || ligne.unite || source.unite || '';
                    }
                    return (
                        cond.sousConditionnement?.libelle ||
                        cond.sousConditionnement?.conditionnement ||
                        (cond.libelle && cond.libelle !== cond.conditionnement ? cond.libelle : '') ||
                        cond.conditionnement ||
                        ligne.unite ||
                        source.unite ||
                        ''
                    );
                })(),
                stock_actuel: source.stock_actuel ?? ligne.stock_actuel,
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
    enrichirLignesAvecArticles();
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
        sous_conditionnement_nom: '',
        sous_conditionnement_libelle: '',
        sous_conditionnement_multiplicateur: null,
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

const articleSuggestionsIndex = ref(null);
const articleSuggestionsPosition = ref({ top: 0, left: 0, width: 0, maxHeight: 240 });

function ouvrirSuggestionsArticle(event, ligne, index) {
    const input = event?.target;
    const q = (ligne.nom || '').toString().trim().toLowerCase();
    const articlesArray = ensureArray(tousLesArticles.value);
    const exactSelected =
        event?.type === 'focus' && q && ligne.stock_actuel !== undefined && articlesArray.some((a) => (a?.nom || '').toString().toLowerCase() === q);
    if (exactSelected) {
        return;
    }
    if (input && input.getBoundingClientRect) {
        const rect = input.getBoundingClientRect();
        const spaceBelow = window.innerHeight - rect.bottom - 8;
        const spaceAbove = rect.top - 8;
        const openUp = spaceBelow < 180 && spaceAbove > spaceBelow;
        const maxHeight = Math.max(160, Math.min(320, openUp ? spaceAbove : spaceBelow));
        const top = openUp ? Math.max(8, rect.top - maxHeight - 4) : rect.bottom + 4;
        const width = Math.min(Math.max(rect.width, 280), window.innerWidth - 16);
        articleSuggestionsPosition.value = {
            top,
            left: Math.min(Math.max(rect.left, 8), window.innerWidth - width - 8),
            width,
            maxHeight,
        };
    }
    articleSuggestionsIndex.value = index;
    chercherArticles(ligne.nom || '', ligne);
}

function chercherArticles(query, ligne) {
    const articlesArray = ensureArray(tousLesArticles.value);
    const q = (query || '').toString().trim().toLowerCase();
    if (!q) {
        // Afficher un aperçu pour confirmer que la liste fonctionne.
        ligne.suggestions = articlesArray.slice(0, 30);
        return;
    }

    ligne.suggestions = articlesArray
        .filter((article) => {
            const nom = (article?.nom || '').toString().toLowerCase();
            const code = (article?.code || '').toString().toLowerCase();
            return nom.includes(q) || code.includes(q);
        })
        .slice(0, 50);
}

function masquerSuggestions(ligne) {
    setTimeout(() => {
        ligne.suggestions = [];
        if (articleSuggestionsIndex.value !== null) {
            const current = form.value.articles[articleSuggestionsIndex.value];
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

function enrichirLignesAvecArticles() {
    const articles = ensureArray(tousLesArticles?.value);
    if (!articles.length || !Array.isArray(form.value?.articles)) return;
    form.value.articles = form.value.articles.map((ligne) => {
        const source = ligne?.article_id ? articles.find((a) => String(a?.id) === String(ligne.article_id)) : null;
        if (!source) return ligne;
        const cond = conditionnementArticle({
            ...source,
            ...ligne,
            sous_conditionnement_nom: ligne?.sous_conditionnement_nom || source?.sous_conditionnement_nom || '',
            sous_conditionnement_libelle: ligne?.sous_conditionnement_libelle || source?.sous_conditionnement_libelle || '',
            sous_conditionnement_multiplicateur: ligne?.sous_conditionnement_multiplicateur ?? source?.sous_conditionnement_multiplicateur ?? null,
            conditionnement_nom: ligne?.conditionnement_nom || source?.conditionnement_nom || source?.conditionnement || '',
            conditionnement_libelle: ligne?.conditionnement_libelle || source?.conditionnement_libelle || '',
            conditionnement_multiplicateur: ligne?.conditionnement_multiplicateur ?? source?.conditionnement_multiplicateur ?? null,
        });
        return {
            ...ligne,
            article_id: ligne.article_id || source.id || null,
            conditionnement: ligne.conditionnement || cond.conditionnement,
            conditionnement_nom: ligne.conditionnement_nom || cond.conditionnement,
            conditionnement_libelle: ligne.conditionnement_libelle || cond.libelle,
            conditionnement_multiplicateur: ligne.conditionnement_multiplicateur ?? cond.multiplicateur,
            sous_conditionnement_nom: ligne.sous_conditionnement_nom || cond.sousConditionnement?.conditionnement || '',
            sous_conditionnement_libelle: ligne.sous_conditionnement_libelle || cond.sousConditionnement?.libelle || '',
            sous_conditionnement_multiplicateur: ligne.sous_conditionnement_multiplicateur ?? cond.sousConditionnement?.multiplicateur ?? null,
            unite: ligne.unite || (() => {
                const prixPour = ligne.prix_pour || 'piece';
                if (prixPour === 'pack') {
                    return cond.conditionnement || ligne.unite || '';
                }
                return (
                    cond.sousConditionnement?.libelle ||
                    cond.sousConditionnement?.conditionnement ||
                    (cond.libelle && cond.libelle !== cond.conditionnement ? cond.libelle : '') ||
                    cond.conditionnement ||
                    ligne.unite ||
                    ''
                );
            })(),
        };
    });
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

function conditionnementLigne(ligne) {
    const articles = ensureArray(tousLesArticles?.value);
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
    ligne.sous_conditionnement_nom = conditionnement.sousConditionnement?.conditionnement || article.sous_conditionnement_nom || '';
    ligne.sous_conditionnement_libelle = conditionnement.sousConditionnement?.libelle || article.sous_conditionnement_libelle || '';
    ligne.sous_conditionnement_multiplicateur =
        conditionnement.sousConditionnement?.multiplicateur ?? article.sous_conditionnement_multiplicateur ?? null;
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

    ligne.unite = uniteLigne(ligne);
    ligne.suggestions = [];
    articleSuggestionsIndex.value = null;
    if (document?.activeElement instanceof HTMLElement) {
        document.activeElement.blur();
    }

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

    if (ligne.type_prix === 'personnalise') {
        // Laisser le prix saisi manuellement.
        calculerTotaux();
        return;
    }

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
    ligne.unite = uniteLigne(ligne);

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
                ligne.unite = uniteLigne(ligne);
                window.$toast?.warning(
                    `Stock insuffisant : Vous avez seulement ${ligne.stock_actuel} ${conditionnementLigne(ligne).libelle} en stock. Impossible de facturer un ${conditionnementLigne(ligne).conditionnement} complet (${multiplicateur} ${conditionnementLigne(ligne).libelle}). Passage en mode "Pièce".`,
                );
            } else if (ligne.quantite > packsDisponibles) {
                // Réduire la quantité au nombre de packs disponibles
                ligne.quantite = packsDisponibles;
                window.$toast?.warning(
                    `Stock insuffisant : Vous pouvez facturer maximum ${packsDisponibles} ${conditionnementLigne(ligne).conditionnement} (${packsDisponibles * multiplicateur} ${conditionnementLigne(ligne).libelle} sur ${ligne.stock_actuel} disponibles).`,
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
                        `Stock insuffisant : Vous avez seulement ${ligne.stock_actuel} ${conditionnementLigne(ligne).libelle} en stock. Impossible de facturer un ${conditionnementLigne(ligne).conditionnement} complet (${multiplicateur} ${conditionnementLigne(ligne).libelle}).`,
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
    if (event?.target) {
        let valeur = String(event.target.value ?? '');
        valeur = valeur.replace(/,/g, '.').replace(/\s/g, '');
        const pointCount = (valeur.match(/\./g) || []).length;
        if (pointCount > 1) {
            const parts = valeur.split('.');
            const decimale = parts.pop();
            valeur = parts.join('') + '.' + decimale;
        }
        ligne.prix_vente_ht = parseFloat(valeur) || 0;
    }
    // Saisie manuelle => prix personnalisé
    ligne.type_prix = 'personnalise';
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

const clientPrincipalNom = computed(() => {
    if (form.value.client_type === 'client') {
        return clientSelectionne.value?.nom || 'Non renseigné';
    }

    return form.value.client_comptoir_nom || form.value.client_detail || 'comptoir';
});

const commercialNom = computed(() => {
    const commercial = commerciaux.value.find((item) => String(item?.id) === String(form.value.commercial_id));
    return nomPersonne(commercial || commercialSelectionne.value) || currentCommercialName.value || 'Non renseigné';
});

const agenceNom = computed(() => {
    const agence = agences.value.find((item) => String(item?.id) === String(form.value.agence_id));
    return (
        agence?.libelle ||
        agence?.nom ||
        agenceManuelleSelectionnee.value?.libelle ||
        agenceManuelleSelectionnee.value?.nom ||
        agenceVendeurNom.value ||
        'Non définie'
    );
});

const agenceRenseignee = computed(() =>
    Boolean(form.value.agence_id || agenceVendeurNom.value || agenceManuelleSelectionnee.value || autresAgencesActive.value),
);

const informationsClientRemplies = computed(() => {
    const clientRenseigne =
        form.value.client_type === 'client'
            ? Boolean(form.value.client_id)
            : Boolean(
                  form.value.client_comptoir_nom ||
                      form.value.client_comptoir_telephone ||
                      form.value.client_comptoir_adresse ||
                      form.value.client_comptoir_email ||
                      form.value.client_detail,
              );

    return Boolean(clientRenseigne || form.value.acheteur || form.value.commercial_id || commercialSelectionne.value);
});

const articlesObligatoiresManquants = computed(() => {
    return (
        form.value.articles.length === 0 ||
        form.value.articles.some((article) => !article.nom?.trim() || Number(article.quantite) <= 0 || Number(article.prix_vente_ht) <= 0)
    );
});

const taxesRemisesRemplies = computed(() => {
    return Boolean(
        form.value.remise_active ||
            form.value.remise_id ||
            form.value.motif_remise_id ||
            Number(form.value.tva_global) > 0 ||
            Number(form.value.precompte_global) > 0 ||
            Number(form.value.escompte_global) > 0,
    );
});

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
    form.value.client_id = '';
    rechercheClient.value = '';

    if (form.value.client_type === 'comptoir') {
        form.value.client_comptoir_nom = form.value.client_comptoir_nom || 'comptoir';
        synchroniserClientComptoir();
    } else {
        form.value.client_detail = '';
    }

    form.value.tva_global = 0;
    form.value.precompte_global = 0;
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
    rechercheCommercial.value = nomPersonne(commercial);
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
                ? form.value.client_comptoir_nom || form.value.client_detail || 'comptoir'
                : clients.value.find((c) => c?.id === form.value.client_id)?.nom || 'Non défini',
        agence:
            autresAgencesActive.value && agenceManuelleSelectionnee.value
                ? agenceManuelleSelectionnee.value.libelle || agenceManuelleSelectionnee.value.nom
                : agences.value.find((a) => a?.id === form.value.agence_id)?.libelle || agenceVendeurNom.value || 'Non défini',
        commercial: commercialNom.value,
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

    if (form.value.client_type === 'comptoir') {
        synchroniserClientComptoir();
    }

    if (form.value.client_type === 'client' && !form.value.client_id) {
        erreurs.push('Veuillez sélectionner un client');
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
        client_comptoir_nom: '',
        client_comptoir_telephone: '',
        client_comptoir_adresse: '',
        client_comptoir_email: '',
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
        if (form.value.client_type === 'comptoir') {
            synchroniserClientComptoir();
        }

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
                unite: uniteLigne(a),
                article_uuid: a.article_uuid ?? tousLesArticles.value?.find((art) => String(art?.id) === String(a.article_id))?.uuid ?? null,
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

        // Le client comptoir peut rester entièrement anonyme ; son nom d'affichage par défaut est `comptoir`.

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
