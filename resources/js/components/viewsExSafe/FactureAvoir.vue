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

            <div class="space-y-4">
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

                <FormSection title="Informations, facture & motif" tone="rose" step="1" overflow-visible compact class="relative z-50">
                    <template #actions>
                        <button
                            type="button"
                            @click="ouvrirModal('informations')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700"
                        >
                            <Pencil v-if="informationsAvoirRenseignees" class="h-4 w-4" />
                            <Plus v-else class="h-4 w-4" />
                            {{ informationsAvoirRenseignees ? 'Modifier' : 'Définir' }}
                        </button>
                    </template>

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                        <section class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                            <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                <FileText class="h-3.5 w-3.5" />Facture de référence
                            </h3>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div
                                    class="min-w-0 rounded-lg border px-2.5 py-2"
                                    :class="dateAvoirManquante ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-slate-100 bg-white'"
                                >
                                    <p
                                        class="text-[9px] font-bold tracking-wider uppercase"
                                        :class="dateAvoirManquante ? 'text-rose-600' : 'text-slate-400'"
                                    >
                                        Date avoir *
                                    </p>
                                    <p class="mt-0.5 truncate text-xs font-semibold" :class="dateAvoirManquante ? 'text-rose-700' : 'text-slate-800'">
                                        {{ formaterDate(formAvoir.date_avoir) }}
                                    </p>
                                </div>
                                <div
                                    class="min-w-0 rounded-lg border px-2.5 py-2"
                                    :class="factureAvoirManquante ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-slate-100 bg-white'"
                                >
                                    <p
                                        class="text-[9px] font-bold tracking-wider uppercase"
                                        :class="factureAvoirManquante ? 'text-rose-600' : 'text-slate-400'"
                                    >
                                        Facture *
                                    </p>
                                    <p
                                        class="mt-0.5 truncate font-mono text-xs font-semibold"
                                        :class="factureAvoirManquante ? 'text-rose-700' : 'text-slate-800'"
                                    >
                                        {{ detailsFacture?.code_facture || 'Non sélectionnée' }}
                                    </p>
                                </div>
                                <div
                                    class="min-w-0 rounded-lg border px-2.5 py-2 sm:col-span-2"
                                    :class="formAvoir.client_id ? 'border-slate-100 bg-white' : 'border-rose-300 bg-rose-50 ring-1 ring-rose-200'"
                                >
                                    <p
                                        class="text-[9px] font-bold tracking-wider uppercase"
                                        :class="formAvoir.client_id ? 'text-slate-400' : 'text-rose-600'"
                                    >
                                        Client
                                    </p>
                                    <p
                                        class="mt-0.5 truncate text-xs font-semibold"
                                        :class="formAvoir.client_id ? 'text-slate-800' : 'text-rose-700'"
                                    >
                                        {{ clientAvoirNom }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-xl border border-amber-100 bg-amber-50/50 p-3">
                            <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-wider text-amber-600 uppercase">
                                <RotateCcw class="h-3.5 w-3.5" />Motif de l’avoir
                            </h3>
                            <div
                                class="min-w-0 rounded-lg border px-2.5 py-2"
                                :class="motifAvoirManquant ? 'border-rose-300 bg-rose-50 ring-1 ring-rose-200' : 'border-amber-100/70 bg-white'"
                            >
                                <p
                                    class="text-[9px] font-bold tracking-wider uppercase"
                                    :class="motifAvoirManquant ? 'text-rose-600' : 'text-amber-500'"
                                >
                                    Motif *
                                </p>
                                <p class="mt-0.5 truncate text-xs font-semibold" :class="motifAvoirManquant ? 'text-rose-700' : 'text-slate-800'">
                                    {{ formAvoir.motif ? getMotifLabel(formAvoir.motif) : 'Non défini' }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500">{{ motifAvoirDescription }}</p>
                            </div>

                            <div v-if="formAvoir.motif === 'autre'" class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Motif spécifique</p>
                                    <p class="mt-0.5 truncate text-xs font-semibold text-slate-800">
                                        {{ (formAvoir as any).motif_specifique || 'Non renseigné' }}
                                    </p>
                                </div>
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Montant direct</p>
                                    <p class="mt-0.5 truncate text-xs font-semibold text-slate-800">
                                        {{ formaterMontant((formAvoir as any).montant_avoir_direct || 0) }} FCFA
                                    </p>
                                </div>
                            </div>
                        </section>
                    </div>
                </FormSection>

                <FormSection title="Articles, montants & observations" tone="indigo" step="2" overflow-visible compact class="relative z-40">
                    <template #actions>
                        <button
                            type="button"
                            @click="ouvrirModal('articles')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                        >
                            <Pencil v-if="articlesAvoirRenseignes || montantsAvoirRenseignes" class="h-4 w-4" />
                            <Plus v-else class="h-4 w-4" />
                            {{ articlesAvoirRenseignes || montantsAvoirRenseignes ? 'Modifier' : 'Définir' }}
                        </button>
                    </template>

                    <div class="space-y-3">
                        <section
                            class="rounded-xl border p-3"
                            :class="articlesAvoirRenseignes ? 'border-indigo-200 bg-indigo-50/40' : 'border-rose-200 bg-rose-50/40'"
                        >
                            <h3
                                class="mb-2 flex items-center gap-2 text-xs font-bold tracking-wider uppercase"
                                :class="articlesAvoirRenseignes ? 'text-indigo-500' : 'text-rose-500'"
                            >
                                <Package class="h-4 w-4" /> Articles concernés
                            </h3>

                            <div
                                v-if="!detailsFacture"
                                class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-slate-500"
                            >
                                Sélectionnez une facture de référence pour afficher les articles.
                            </div>
                            <template v-else>
                                <div v-if="formAvoir.motif === 'retour_article'">
                                    <div
                                        v-if="articlesSelectionnes.length === 0"
                                        class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-slate-500"
                                    >
                                        Aucun article sélectionné pour retour.
                                    </div>
                                    <div v-else class="space-y-2">
                                        <div
                                            v-for="article in articlesSelectionnes"
                                            :key="article.id"
                                            class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 sm:gap-5"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ article.designation }}</p>
                                                <p class="text-xs text-slate-500">
                                                    <span class="font-semibold">{{ formaterNombreAvoir(article.quantite_avoir || 0) }}</span>
                                                    {{
                                                        article.type_saisie_retour === 'pack'
                                                            ? conditionnementArticleLigne(article).conditionnement
                                                            : conditionnementArticleLigne(article).libelle
                                                    }}
                                                    · {{ getPrixUnitaireAffiche(article) }} FCFA
                                                </p>
                                            </div>
                                            <span class="shrink-0 rounded-lg bg-emerald-50 px-3 py-1.5 text-sm font-bold text-emerald-800">
                                                {{ formaterMontant(calculerMontantHTLigne(article)) }} FCFA
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div v-else-if="formAvoir.motif === 'erreur_facturation'">
                                    <div
                                        v-if="!detailsFacture.articles?.length"
                                        class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-slate-500"
                                    >
                                        Aucun article disponible.
                                    </div>
                                    <div v-else class="space-y-2">
                                        <div
                                            v-for="article in detailsFacture.articles"
                                            :key="article.id"
                                            class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ article.designation }}</p>
                                                <p class="text-xs text-slate-500">
                                                    {{ formaterNombreAvoir(article.quantite) }} {{ uniteFacturee(article) }} · PU
                                                    {{ formaterNombreAvoir((article as any).prix_unitaire_corrige ?? article.prix_unitaire) }}
                                                    FCFA · TVA
                                                    {{ formaterNombreAvoir((article as any).taux_tva_corrige ?? article.taux_tva) }}%
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div v-else-if="formAvoir.motif === 'remise_commerciale'">
                                    <div
                                        v-if="!detailsFacture.articles?.length"
                                        class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-slate-500"
                                    >
                                        Aucun article disponible.
                                    </div>
                                    <div v-else class="space-y-2">
                                        <div
                                            v-for="article in detailsFacture.articles"
                                            :key="article.id"
                                            class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ article.designation }}</p>
                                                <p class="text-xs text-slate-500">
                                                    {{ formaterNombreAvoir(article.quantite) }} {{ uniteFacturee(article) }} · remise
                                                    <span class="font-semibold text-emerald-700">
                                                        {{ formaterNombreAvoir((article as any).pourcentage_remise || 0) }} %
                                                    </span>
                                                </p>
                                            </div>
                                            <span class="shrink-0 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">
                                                {{
                                                    formaterMontant(
                                                        (article.prix_unitaire * article.quantite * ((article as any).pourcentage_remise || 0)) / 100,
                                                    )
                                                }}
                                                FCFA
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div v-else-if="formAvoir.motif === 'autre'" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <div class="min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-2">
                                        <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Motif spécifique</p>
                                        <p class="mt-0.5 truncate text-xs font-semibold text-slate-800">
                                            {{ (formAvoir as any).motif_specifique || 'Non renseigné' }}
                                        </p>
                                    </div>
                                    <div class="min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-2">
                                        <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Montant direct</p>
                                        <p class="mt-0.5 truncate text-xs font-semibold text-slate-800">
                                            {{ formaterMontant((formAvoir as any).montant_avoir_direct || 0) }} FCFA
                                        </p>
                                    </div>
                                </div>

                                <div
                                    v-else
                                    class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-slate-500"
                                >
                                    Choisissez un motif pour préparer l’avoir.
                                </div>
                            </template>
                        </section>

                        <section
                            class="rounded-xl border p-3"
                            :class="montantsAvoirRenseignes ? 'border-indigo-200 bg-indigo-50/40' : 'border-slate-200 bg-slate-50/70'"
                        >
                            <h3 class="mb-2 flex items-center gap-2 text-xs font-bold tracking-wider text-indigo-500 uppercase">
                                <Calculator class="h-4 w-4" /> Montants de l’avoir
                            </h3>
                            <div class="grid grid-cols-2 gap-2 xl:grid-cols-4">
                                <div class="rounded-lg border border-indigo-100/70 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Montant HT</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_ht) }} FCFA</p>
                                </div>
                                <div class="rounded-lg border border-indigo-100/70 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">TVA ({{ getTauxTVA() }} %)</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_tva) }} FCFA</p>
                                </div>
                                <div class="rounded-lg border border-indigo-100/70 bg-white px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-slate-400 uppercase">Précompte ({{ getTauxPrecompte() }} %)</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ formaterMontant(formAvoir.montant_precompte) }} FCFA</p>
                                </div>
                                <div class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2">
                                    <p class="text-[9px] font-bold tracking-wider text-rose-500 uppercase">Montant TTC</p>
                                    <p class="mt-0.5 text-sm font-bold text-rose-700">{{ formaterMontant(formAvoir.montant_ttc) }} FCFA</p>
                                </div>
                            </div>

                            <div
                                v-if="dejaAvoiriseAffiche !== null || resteAvoirisableAffiche !== null"
                                class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-500"
                            >
                                <span v-if="dejaAvoiriseAffiche !== null">
                                    Déjà avoirisé :
                                    <strong class="font-semibold text-amber-700">{{ formaterMontant(dejaAvoiriseAffiche) }} FCFA</strong>
                                </span>
                                <span v-if="resteAvoirisableAffiche !== null">
                                    Reste avoirisable :
                                    <strong class="font-semibold text-emerald-700">{{ formaterMontant(resteAvoirisableAffiche) }} FCFA</strong>
                                </span>
                            </div>

                            <div
                                class="mt-2 rounded-lg border px-2.5 py-1.5 text-[11px]"
                                :class="
                                    observationsAvoirManquantes
                                        ? 'border-rose-300 bg-rose-50 text-rose-700'
                                        : 'border-slate-200 bg-white text-slate-500'
                                "
                            >
                                <span class="font-semibold">Observations * :</span>
                                {{ formAvoir.observations?.trim() || 'Non renseignées' }}
                            </div>
                        </section>
                    </div>
                </FormSection>
            </div>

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
                    type="button"
                    @click="previsualiserAvoir"
                    :disabled="!!(detailsFacture as any)?.facture_entièrement_avoirisee"
                    class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    <Save class="h-4 w-4" />
                    {{ modeEdition ? 'Enregistrer les modifications' : 'Créer l’avoir' }}
                </button>
            </template>
        </DocumentFormLayout>

        <Teleport to="body">
            <div
                v-if="activeModal === 'informations'"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-avoir-informations-title"
                @click.self="annulerModal"
                @keydown.esc="annulerModal"
            >
                <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                    <div
                        class="flex shrink-0 items-center justify-between gap-4 border-b border-rose-100 bg-gradient-to-r from-rose-50 via-white to-amber-50 px-4 py-3 sm:px-5"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-rose-600 shadow-sm ring-1 ring-rose-100"
                            >
                                <Receipt class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold tracking-[0.14em] text-rose-600 uppercase">Facture, client & motif</p>
                                <h2 id="modal-avoir-informations-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">
                                    Renseigner les informations de l’avoir
                                </h2>
                                <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">
                                    Les données sont récapitulées sur la fiche principale après validation.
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
                        <div class="space-y-3">
                            <FormSection compact title="Informations de base" tone="rose" step="1" overflow-visible class="relative z-20">
                                <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700"
                                            >Date avoir <span class="text-rose-500">*</span></label
                                        >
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
                                        <div
                                            v-else
                                            class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-500"
                                        >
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
                        </div>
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
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700"
                        >
                            <Check class="h-4 w-4" />Valider
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="activeModal === 'articles'"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-avoir-articles-title"
                @click.self="annulerModal"
                @keydown.esc="annulerModal"
            >
                <div class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                    <div
                        class="flex shrink-0 items-center justify-between gap-4 border-b border-indigo-100 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 px-4 py-3 sm:px-5"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100"
                            >
                                <Package class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold tracking-[0.14em] text-indigo-600 uppercase">Articles, montants & observations</p>
                                <h2 id="modal-avoir-articles-title" class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">Composer l’avoir</h2>
                                <p class="mt-0.5 hidden text-xs text-slate-500 sm:block">
                                    Articles, montants et observations sont validés ensemble avant de revenir à la fiche.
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
                        <div class="space-y-3">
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
                                                            {{ formaterNombreAvoir(article.quantite) }}
                                                            {{ conditionnementArticleLigne(article).conditionnement }}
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
                                                            article.type_saisie_retour === 'pack'
                                                                ? conditionnementArticleLigne(article).conditionnement
                                                                : 'pièce'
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
                                                                article.quantite_avoir &&
                                                                article.type_saisie_retour === 'pack' &&
                                                                article.multiplicateur_retour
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
                                                            {{ formaterNombreAvoir(article.quantite) }}
                                                            {{ conditionnementArticleLigne(article).conditionnement }}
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
                                                            article.type_saisie_retour === 'pack'
                                                                ? conditionnementArticleLigne(article).conditionnement
                                                                : 'pièce'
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
                                                    <td class="px-4 py-3 text-right text-slate-700">
                                                        {{ formaterNombreAvoir(article.montant_ht) }} FCFA
                                                    </td>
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
                                                        <p class="font-semibold text-slate-900">
                                                            {{ article.designation || `Article #${article.id}` }}
                                                        </p>
                                                        <p class="font-mono text-xs text-slate-500">
                                                            {{ article.code_article || 'Code non défini' }}
                                                        </p>
                                                    </td>
                                                    <td class="px-4 py-3 text-slate-500">
                                                        {{ formaterNombreAvoir(article.quantite) }} {{ uniteFacturee(article) }}
                                                    </td>
                                                    <td class="px-4 py-3 text-slate-700">
                                                        {{ formaterNombreAvoir(article.prix_unitaire) }} FCFA/{{ uniteFacturee(article) }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right text-slate-700">
                                                        {{ formaterNombreAvoir(article.montant_ht) }} FCFA
                                                    </td>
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
                                                    <td class="px-4 py-3 text-right text-slate-700">
                                                        {{ formaterNombreAvoir(article.montant_ht) }} FCFA
                                                    </td>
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
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    Observations <span class="text-rose-500">*</span>
                                </label>
                                <textarea
                                    v-model="formAvoir.observations"
                                    required
                                    rows="4"
                                    placeholder="Observations sur l’avoir… (obligatoire)"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                ></textarea>
                            </FormSection>
                        </div>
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
                            <Check class="h-4 w-4" />Valider articles & montants
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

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
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import DocumentFormLayout from '@/components/shared/DocumentFormLayout.vue';
import FormSection from '@/components/shared/FormSection.vue';
import SummaryPanel from '@/components/shared/SummaryPanel.vue';
import SummaryRow from '@/components/shared/SummaryRow.vue';
import { conditionnementAvoir, formaterNombreAvoir } from '@/lib/avoirUnits';
import axiosInstance from '@/lib/axios';
import { conversionConditionnement } from '@/lib/conditionnement';
import { getFullUrl } from '@/utils/url';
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
    Pencil,
    Percent,
    Plus,
    Receipt,
    RotateCcw,
    Save,
    Search,
    ShieldAlert,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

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

// État réactif
const clients = ref<Client[]>([]);
const facturesClient = ref<Facture[]>([]);
const detailsFacture = ref<DetailsFacture | null>(null);

// Variables réactives
const showResetConfirm = ref(false);
const modalPreviewOuvert = ref(false);
const activeModal = ref<'informations' | 'articles' | null>(null);
let modalSnapshot: any = null;
let ignorerWatchMotif = false;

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

const clientAvoirNom = computed(
    () => (detailsFacture.value as any)?.client?.nom || (formAvoir.client_id ? getClientName(formAvoir.client_id) : 'Non sélectionné'),
);

const dateAvoirManquante = computed(() => !formAvoir.date_avoir);

const factureAvoirManquante = computed(() => !formAvoir.facture_reference);

const motifAvoirManquant = computed(() => !formAvoir.motif);

const observationsAvoirManquantes = computed(() => !formAvoir.observations?.trim());

const informationsAvoirRenseignees = computed(() => Boolean(formAvoir.date_avoir && formAvoir.facture_reference && formAvoir.motif));

const articlesAvoirRenseignes = computed(() => {
    if (!detailsFacture.value?.articles?.length) return false;
    if (formAvoir.motif === 'retour_article') return articlesSelectionnes.value.length > 0;
    if (formAvoir.motif === 'remise_commerciale') {
        return detailsFacture.value.articles.some((article) => Number((article as any).pourcentage_remise) > 0);
    }
    if (formAvoir.motif === 'autre') {
        return Number((formAvoir as any).montant_avoir_direct) > 0 || Boolean((formAvoir as any).motif_specifique?.trim());
    }
    return formAvoir.motif === 'erreur_facturation';
});

const montantsAvoirRenseignes = computed(() => Number(formAvoir.montant_ttc) > 0 || Boolean(formAvoir.observations?.trim()));

const motifAvoirDescription = computed(() => {
    switch (formAvoir.motif) {
        case 'retour_article':
            return 'Réintégration des articles au stock';
        case 'erreur_facturation':
            return 'Correction de prix ou de TVA';
        case 'remise_commerciale':
            return 'Geste commercial appliqué par article';
        case 'autre':
            return 'Montant libre et justification';
        default:
            return 'Aucun motif sélectionné';
    }
});

const dejaAvoiriseAffiche = computed(() => {
    const brut = (detailsFacture.value as any)?.montant_ttc_deja_avoirise;
    if (brut === null || brut === undefined || brut === '') return null;
    return parseNumber(brut);
});

const resteAvoirisableAffiche = computed(() => {
    const brut = (detailsFacture.value as any)?.montant_ttc_restant_avoirisable;
    if (brut === null || brut === undefined || brut === '') return null;
    return parseNumber(brut);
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

function clonerEtatModal(value: any) {
    return JSON.parse(JSON.stringify(value ?? null));
}

function ouvrirModal(name: 'informations' | 'articles') {
    modalSnapshot = {
        formAvoir: clonerEtatModal(formAvoir),
        detailsFacture: clonerEtatModal(detailsFacture.value),
        rechercheFacture: rechercheFacture.value,
        derniereRechercheFacture,
        suggestionsFactures: clonerEtatModal(suggestionsFactures.value),
        factureSelectionneeCache: clonerEtatModal(factureSelectionneeCache.value),
        clientSelectionneNom: clientSelectionneNom.value,
    };

    afficherSuggestions.value = false;
    activeModal.value = name;
}

function annulerModal() {
    ignorerWatchMotif = true;

    if (modalSnapshot) {
        Object.keys(formAvoir).forEach((cle) => {
            if (!(cle in modalSnapshot.formAvoir)) {
                delete (formAvoir as any)[cle];
            }
        });

        Object.assign(formAvoir, modalSnapshot.formAvoir);
        detailsFacture.value = modalSnapshot.detailsFacture;
        rechercheFacture.value = modalSnapshot.rechercheFacture;
        derniereRechercheFacture = modalSnapshot.derniereRechercheFacture;
        suggestionsFactures.value = modalSnapshot.suggestionsFactures;
        factureSelectionneeCache.value = modalSnapshot.factureSelectionneeCache;
        clientSelectionneNom.value = modalSnapshot.clientSelectionneNom;
    }

    afficherSuggestions.value = false;
    activeModal.value = null;
    modalSnapshot = null;
    calculerMontants();

    void nextTick(() => {
        ignorerWatchMotif = false;
    });
}

function validerModal() {
    calculerMontants();
    afficherSuggestions.value = false;
    activeModal.value = null;
    modalSnapshot = null;
}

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
    if (formAvoir.motif === 'retour_article' && articlesSelectionnes.value.length === 0) {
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
    const [clientsRes] = await Promise.allSettled([axiosInstance.get('/clients', { params: { compact: 1 } }), chargerStatistiques()]);

    if (clientsRes.status === 'fulfilled') {
        clients.value = clientsRes.value.data || [];
    } else {
        console.error('Erreur lors du chargement des clients:', clientsRes.reason);
        clients.value = [];
    }
};

// Watcher pour recalculer les montants quand le motif change
watch(
    () => formAvoir.motif,
    () => {
        if (ignorerWatchMotif) return;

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
});
</script>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}
</style>
