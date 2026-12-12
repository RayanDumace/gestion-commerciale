<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-slate-50 p-3 sm:p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-2xl shadow-lg shadow-blue-200">
                    📄
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-[0.18em] text-blue-600 uppercase">Facturation</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Conversion bordereau → facture</h1>
                    <p class="mt-1 text-sm text-slate-500">Transformez les bordereaux livrés en factures et suivez les conversions.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    {{ stats.total_bordereaux }} bordereau(x)
                </span>
                <span class="inline-flex items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                    {{ stats.bordereaux_en_attente }} en attente
                </span>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
            <div class="rounded-xl border border-blue-200/70 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Bordereaux livrés</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-sm">📦</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.total_bordereaux }}</p>
            </div>
            <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/50 p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase">Conversions réussies</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-sm">✅</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ stats.conversions_reussies }}</p>
            </div>
            <div class="rounded-xl border border-amber-200/70 bg-amber-50/50 p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-amber-700 uppercase">À convertir</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-sm">⏳</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-amber-700 tabular-nums">{{ stats.bordereaux_en_attente }}</p>
            </div>
            <div class="rounded-xl border border-violet-200/70 bg-violet-50/50 p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-violet-700 uppercase">Taux de conversion</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-sm">📊</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-violet-700 tabular-nums">{{ displayNumber(stats.taux_conversion) }}%</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Montant (page)</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-sm">💰</span>
                </div>
                <p class="mt-2 text-lg font-bold text-slate-900 tabular-nums">{{ formatMontant(montantTotalConversionsAffiche) }} <span class="text-xs font-semibold text-slate-400">FCFA</span></p>
            </div>
            <div class="rounded-xl border border-emerald-200/70 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Déjà payé (page)</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-sm">💳</span>
                </div>
                <p class="mt-2 text-lg font-bold text-emerald-700 tabular-nums">{{ formatMontant(montantTotalPayeConversionsAffiche) }} <span class="text-xs font-semibold text-emerald-400">FCFA</span></p>
            </div>
        </div>

        <!-- Navigation -->
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row">
                <button
                    type="button"
                    @click="ongletActif = 'a_convertir'"
                    :class="[
                        'flex flex-1 items-center justify-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-all',
                        ongletActif === 'a_convertir'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                    ]"
                >
                    <span class="text-base">📦</span>
                    <span>BL en attente de conversion</span>
                    <span
                        :class="[
                            'rounded-full px-2 py-0.5 text-[11px] font-bold',
                            ongletActif === 'a_convertir' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700',
                        ]"
                    >
                        {{ paginationBordereaux.total }}
                    </span>
                </button>
                <button
                    type="button"
                    @click="ongletActif = 'convertis'"
                    :class="[
                        'flex flex-1 items-center justify-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-all',
                        ongletActif === 'convertis'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                    ]"
                >
                    <span class="text-base">✅</span>
                    <span>BL convertis en facture</span>
                    <span
                        :class="[
                            'rounded-full px-2 py-0.5 text-[11px] font-bold',
                            ongletActif === 'convertis' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700',
                        ]"
                    >
                        {{ paginationConversions.total }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Onglet : À convertir -->
        <div v-if="ongletActif === 'a_convertir'" class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-lg text-amber-600 ring-1 ring-amber-100">📦</span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Bordereaux en attente de conversion</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Sélectionnez un bordereau livré pour le convertir en facture.</p>
                        </div>
                    </div>
                    <button
                        @click="ouvrirModalNoteListeBordereaux"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <span>🖨️</span>
                        <span>Imprimer la liste</span>
                    </button>
                </div>

                <div class="border-b border-slate-100 px-5 py-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Recherche</label>
                            <input type="text" v-model="filtresBordereaux.recherche" class="input" placeholder="Numéro, client..." />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Agence</label>
                            <select v-model="filtresBordereaux.agence_id" class="input">
                                <option value="">Toutes les agences</option>
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                    {{ agence.libelle }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date début</label>
                            <input type="date" v-model="filtresBordereaux.date_debut" class="input" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date fin</label>
                            <input type="date" v-model="filtresBordereaux.date_fin" class="input" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Statut</label>
                            <select v-model="filtresBordereaux.statut_bordereau" class="input">
                                <option value="">Tous les statuts</option>
                                <option value="converti">Déjà converti</option>
                                <option value="annule">Annulé</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Bordereau</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Client</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date livraison</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Montant TTC</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Statut</th>
                                <th class="px-5 py-3 text-right text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="bordereau in bordereaux" :key="bordereau.id" class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-slate-900">{{ bordereau.numero_bordereau }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">{{ bordereau.date_bordereau }}</div>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">{{ bordereau.client }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">{{ bordereau.date_livraison }}</td>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-900 whitespace-nowrap">{{ displayNumber(bordereau.montant_ttc) }} FCFA</td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span :class="getStatutBordereauClass(getStatutReel(bordereau))" class="rounded-full px-2.5 py-1 text-xs font-medium">
                                        {{ getStatutBordereauLabel(getStatutReel(bordereau)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right text-sm font-medium whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button @click="voirDetailsBordereau(bordereau)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-blue-50 hover:text-blue-600" title="Voir détails">
                                            👁️
                                        </button>
                                        <button
                                            v-if="bordereau.statut === 'brouillon' || bordereau.statut === 'valide'"
                                            @click="marquerLivre(bordereau)"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-600"
                                            title="Marquer comme livré"
                                        >
                                            📦
                                        </button>
                                        <button
                                            v-if="peutEtreConverti(bordereau)"
                                            @click="convertirBordereauDirect(bordereau)"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
                                            title="Convertir en facture"
                                        >
                                            <span>📄</span>
                                            <span>Convertir</span>
                                        </button>
                                        <button
                                            v-if="peutEtreConverti(bordereau)"
                                            @click="ouvrirModalParametres(bordereau)"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-amber-50 hover:text-amber-600"
                                            title="Paramètres avancés"
                                        >
                                            ⚙️
                                        </button>
                                        <button
                                            v-if="bordereau.facture_id"
                                            @click="voirFacture(bordereau.facture_id)"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-violet-200 bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700 transition hover:bg-violet-100"
                                            title="Voir facture"
                                        >
                                            Voir facture
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="bordereaux.length === 0">
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-2xl">📦</span>
                                        <p class="mt-3 text-sm font-medium text-slate-900">Aucun bordereau en attente</p>
                                        <p class="mt-1 text-sm text-slate-500">Les bordereaux livrés prêts à être convertis apparaîtront ici.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-2 border-t border-slate-100 px-5 py-4 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        Affichage de {{ paginationBordereaux.from ?? 0 }} à {{ paginationBordereaux.to ?? 0 }} sur
                        {{ paginationBordereaux.total }} bordereau(x)
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            @click="pagePrecedenteBordereaux"
                            :disabled="paginationBordereaux.current_page === 1"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium transition hover:bg-slate-50 disabled:opacity-40"
                        >
                            ‹ Précédent
                        </button>
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700">
                            {{ paginationBordereaux.current_page }} / {{ paginationBordereaux.last_page }}
                        </span>
                        <button
                            @click="pageSuivanteBordereaux"
                            :disabled="paginationBordereaux.current_page === paginationBordereaux.last_page"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium transition hover:bg-slate-50 disabled:opacity-40"
                        >
                            Suivant ›
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Onglet : Convertis -->
        <div v-if="ongletActif === 'convertis'" class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg text-emerald-600 ring-1 ring-emerald-100">✅</span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Bordereaux convertis en facture</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Historique des conversions réalisées et factures générées.</p>
                        </div>
                    </div>
                    <button
                        @click="ouvrirModalNoteListeConversions"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <span>🖨️</span>
                        <span>Imprimer la liste</span>
                    </button>
                </div>

                <div class="border-b border-slate-100 px-5 py-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Recherche</label>
                            <input type="text" v-model="filtresConversions.recherche" class="input" placeholder="Bordereau, facture, client..." />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Agence</label>
                            <select v-model="filtresConversions.agence_id" class="input">
                                <option value="">Toutes les agences</option>
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                    {{ agence.libelle }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Statut</label>
                            <select v-model="filtresConversions.statut" class="input">
                                <option value="">Tous les statuts</option>
                                <option value="reussie">Conversion réussie</option>
                                <option value="en_cours">En cours</option>
                                <option value="echouee">Échouée</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date début</label>
                            <input type="date" v-model="filtresConversions.date_debut" class="input" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date fin</label>
                            <input type="date" v-model="filtresConversions.date_fin" class="input" />
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto" :class="{ 'min-h-96': conversions.length > 0 && conversions.length <= 3 }">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Bordereau</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Facture créée</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Client</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date conversion</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Montant</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Payé</th>
                                <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Statut</th>
                                <th class="px-5 py-3 text-right text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="conversion in conversions" :key="conversion.id" class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-slate-900">{{ conversion.bordereau }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">{{ conversion.date_bordereau }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-slate-900">{{ conversion.facture_creee }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">{{ conversion.date_facture }}</div>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">{{ conversion.client }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700 whitespace-nowrap">{{ conversion.date_conversion }}</td>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-900 whitespace-nowrap">{{ displayNumber(conversion.montant_ttc) }} FCFA</td>
                                <td class="px-5 py-4 text-sm font-semibold whitespace-nowrap text-emerald-700">
                                    {{ displayNumber(conversion.montant_paye || '0') }} FCFA
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(conversion.statut)" class="rounded-full px-2.5 py-1 text-xs font-medium">
                                        {{ conversion.statut }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right text-sm font-medium whitespace-nowrap">
                                    <DocumentActionsMenu
                                        document-type="bordereau"
                                        :document-id="conversion.id"
                                        :label="conversion.bordereau || conversion.facture_creee || 'conversion'"
                                        :show-duplicate="false"
                                    >
                                        <template #default="{ itemClass, close }">
                                            <button
                                                type="button"
                                                :class="itemClass"
                                                @click="
                                                    voirDetails(conversion);
                                                    close();
                                                "
                                            >
                                                <span aria-hidden="true">👁️</span><span>Voir les détails</span>
                                            </button>
                                            <button
                                                type="button"
                                                :class="itemClass"
                                                @click="
                                                    imprimerFacture(conversion);
                                                    close();
                                                "
                                            >
                                                <span aria-hidden="true">🖨️</span><span>Imprimer la facture</span>
                                            </button>
                                            <button
                                                type="button"
                                                :class="itemClass"
                                                @click="
                                                    voirBordereau(conversion);
                                                    close();
                                                "
                                            >
                                                <span aria-hidden="true">📋</span><span>Voir le bordereau</span>
                                            </button>
                                        </template>
                                    </DocumentActionsMenu>
                                </td>
                            </tr>
                            <tr v-if="conversions.length === 0">
                                <td colspan="8" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-2xl">✅</span>
                                        <p class="mt-3 text-sm font-medium text-slate-900">Aucune conversion trouvée</p>
                                        <p class="mt-1 text-sm text-slate-500">Les bordereaux convertis en facture apparaîtront ici.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-2 border-t border-slate-100 px-5 py-4 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        Affichage de {{ paginationConversions.from ?? 0 }} à {{ paginationConversions.to ?? 0 }} sur
                        {{ paginationConversions.total }} conversion(s)
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            @click="pagePrecedenteConversions"
                            :disabled="paginationConversions.current_page === 1"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium transition hover:bg-slate-50 disabled:opacity-40"
                        >
                            ‹ Précédent
                        </button>
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700">
                            {{ paginationConversions.current_page }} / {{ paginationConversions.last_page }}
                        </span>
                        <button
                            @click="pageSuivanteConversions"
                            :disabled="paginationConversions.current_page === paginationConversions.last_page"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium transition hover:bg-slate-50 disabled:opacity-40"
                        >
                            Suivant ›
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Modal de paramètres avancés -->
        <div v-if="showModalParametres" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-blue-700">⚙️ Paramètres de conversion avancés</h3>
                        <button @click="fermerModalParametres" class="text-gray-400 hover:text-gray-600">
                            <span class="text-2xl">&times;</span>
                        </button>
                    </div>

                    <div v-if="loadingModal" class="flex items-center justify-center py-8">
                        <div class="h-8 w-8 animate-spin rounded-full border-b-2 border-blue-600"></div>
                        <span class="ml-2 text-gray-600">Chargement des données...</span>
                    </div>

                    <div v-else-if="bordereauSelectionne" class="space-y-6">
                        <SalesDocumentFilledFields :document="{ ...bordereauSelectionne, ...formConversion }" />
                        <!-- Informations du bordereau -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-3 font-semibold text-gray-800">📋 Bordereau sélectionné</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Numéro</label>
                                    <div class="text-sm font-medium">{{ bordereauSelectionne.numero_bordereau }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Client</label>
                                    <div class="text-sm font-medium">{{ bordereauSelectionne.client }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Agence</label>
                                    <div class="text-sm font-medium">{{ bordereauSelectionne.agence_nom || 'N/A' }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Montant TTC</label>
                                    <div class="text-sm font-medium">{{ displayNumber(bordereauSelectionne.montant_ttc) }} FCFA</div>
                                </div>
                            </div>
                        </div>

                        <!-- Formulaire de paramètres -->
                        <form @submit.prevent="convertirAvecParametres" class="space-y-4">
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date facture</label>
                                    <input type="date" v-model="formConversion.date_facture" class="input" required />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date échéance</label>
                                    <input type="date" v-model="formConversion.date_echeance" class="input" required />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">👨‍💼 Vendeur ({{ vendeurs.length }})</label>
                                    <select v-model="formConversion.vendeur_id" class="input" required>
                                        <option value="">Sélectionner un vendeur</option>
                                        <option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">
                                            {{ vendeur.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">💳 Mode paiement ({{ modesPaiement.length }})</label>
                                    <select v-model="formConversion.mode_paiement_id" class="input" required>
                                        <option value="">Sélectionner un mode</option>
                                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">
                                            {{ mode.libelle }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"
                                        >🏢 Agence ({{ agences.length }})
                                        <span v-if="bordereauSelectionne?.agence_id" class="text-xs text-green-600">(Pré-sélectionnée)</span></label
                                    >
                                    <select v-model="formConversion.agence_id" class="input" required>
                                        <option value="">Sélectionner une agence</option>
                                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                            {{ agence.libelle }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">💰 Remise</label>
                                    <input type="number" v-model="formConversion.remise" @input="calculerMontants" class="input" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">💰 Montant TTC final</label>
                                    <input type="number" v-model="formConversion.montant_ttc" class="input" readonly />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">📝 Conditions de paiement</label>
                                    <textarea
                                        v-model="formConversion.conditions_paiement"
                                        class="input"
                                        rows="3"
                                        placeholder="Conditions de paiement..."
                                    ></textarea>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">📝 Observations</label>
                                    <textarea v-model="formConversion.observations" class="input" rows="3" placeholder="Observations..."></textarea>
                                </div>
                            </div>

                            <!-- Boutons d'action -->
                            <div class="flex justify-end space-x-3 pt-4">
                                <button
                                    type="button"
                                    @click="fermerModalParametres"
                                    class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600"
                                >
                                    ❌ Annuler
                                </button>
                                <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                                    💾 Convertir avec paramètres
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de facture -->
    <div v-if="showModalFacture" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
        <div class="relative top-10 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-4/5 lg:w-3/4">
            <div class="mt-3">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-blue-700">📄 Détails de la Facture</h3>
                    <button @click="fermerModalFacture" class="text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">&times;</span>
                    </button>
                </div>

                <div v-if="loadingFacture" class="flex items-center justify-center py-8">
                    <div class="h-8 w-8 animate-spin rounded-full border-b-2 border-blue-600"></div>
                    <span class="ml-2 text-gray-600">Chargement de la facture...</span>
                </div>

                <div v-else-if="factureSelectionnee" class="space-y-6">
                    <!-- En-tête de la facture -->
                    <div class="rounded-lg bg-gray-50 p-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro de facture</label>
                                <div class="text-lg font-bold text-blue-600">{{ factureSelectionnee.code_facture || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date de facture</label>
                                <div class="text-sm font-medium">{{ factureSelectionnee.date_facture || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Statut</label>
                                <span
                                    :class="getStatutFactureClass(factureSelectionnee.statut || 'brouillon')"
                                    class="rounded-full px-2 py-1 text-xs font-medium"
                                >
                                    {{ factureSelectionnee.statut || 'Brouillon' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations client -->
                    <div class="rounded-lg bg-blue-50 p-4">
                        <h4 class="mb-3 font-semibold text-blue-800">👤 Informations client</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Client</label>
                                <div class="text-sm font-medium">{{ factureSelectionnee.client?.nom || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Code client</label>
                                <div class="text-sm font-medium">{{ factureSelectionnee.client?.code || 'N/A' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Montants -->
                    <div class="rounded-lg bg-green-50 p-4">
                        <h4 class="mb-3 font-semibold text-green-800">💰 Montants</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Total HT</label>
                                <div class="text-lg font-bold text-green-600">{{ displayNumber(factureSelectionnee.montant_ht || '0') }} FCFA</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">TVA</label>
                                <div class="text-sm font-medium">{{ displayNumber(factureSelectionnee.montant_tva || '0') }} FCFA</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Total TTC</label>
                                <div class="text-lg font-bold text-green-600">{{ displayNumber(factureSelectionnee.montant_ttc || '0') }} FCFA</div>
                            </div>
                        </div>
                    </div>

                    <!-- Lignes de facture -->
                    <div v-if="factureSelectionnee.articles && factureSelectionnee.articles.length > 0">
                        <h4 class="mb-3 font-semibold text-gray-800">📋 Articles</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Article</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Quantité</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Prix unitaire</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Total HT</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Total TTC</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="article in factureSelectionnee.articles" :key="article.id" class="hover:bg-gray-50">
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ article.code_article || 'N/A' }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ article.designation || 'Article' }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ formaterQuantiteArticle(article, false) }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ displayNumber(article.prix_unitaire || '0') }} FCFA</td>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ displayNumber(article.montant_ht || 0) }} FCFA</td>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ displayNumber(article.montant_ttc || 0) }} FCFA</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 border-t pt-4">
                        <button @click="fermerModalFacture" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">
                            ❌ Fermer
                        </button>
                        <button
                            @click="imprimerFacture(factureSelectionnee)"
                            class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700"
                        >
                            🖨️ Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de détails du bordereau -->
    <div v-if="showModalDetailsBordereau" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
        <div class="relative top-10 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-4/5 lg:w-3/4">
            <div class="mt-3">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-blue-700">📦 Détails du Bordereau de Livraison</h3>
                    <button @click="fermerModalDetailsBordereau" class="text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">&times;</span>
                    </button>
                </div>

                <div v-if="loadingBordereau" class="flex items-center justify-center py-8">
                    <div class="h-8 w-8 animate-spin rounded-full border-b-2 border-blue-600"></div>
                    <span class="ml-2 text-gray-600">Chargement des détails...</span>
                </div>

                <div v-else-if="bordereauDetailsSelectionne" class="space-y-6">
                    <!-- En-tête du bordereau -->
                    <div class="rounded-lg border-l-4 border-purple-600 bg-gradient-to-r from-purple-50 to-blue-50 p-6">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">🏷️ Numéro</label>
                                <div class="text-lg font-bold text-purple-600">{{ bordereauDetailsSelectionne.numero_bordereau }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">📅 Date bordereau</label>
                                <div class="text-sm font-medium">{{ formatDate(bordereauDetailsSelectionne.date_bordereau) }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">📅 Date livraison prévue</label>
                                <div class="text-sm font-medium">{{ formatDate(bordereauDetailsSelectionne.date_livraison_prevue) || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">📊 Statut</label>
                                <span
                                    :class="getStatutBordereauClass(bordereauDetailsSelectionne.statut || 'brouillon')"
                                    class="rounded-full px-3 py-1 text-xs font-semibold"
                                >
                                    {{ getStatutBordereauLabel(bordereauDetailsSelectionne.statut || 'Brouillon') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations client -->
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <h4 class="mb-3 flex items-center font-semibold text-blue-800"><span class="mr-2 text-xl">👤</span> Informations client</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Client</label>
                                <div class="text-sm font-bold text-blue-700">{{ getClientName(bordereauDetailsSelectionne.client) }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Agence</label>
                                <div class="text-sm font-medium">
                                    {{
                                        bordereauDetailsSelectionne.agence?.libelle ||
                                        bordereauDetailsSelectionne.agence?.nom ||
                                        bordereauDetailsSelectionne.agence_nom ||
                                        'N/A'
                                    }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">
                                    {{ bordereauDetailsSelectionne.converti ? '✅ Facture créée' : '📄 Document source' }}
                                </label>
                                <div
                                    :class="[
                                        'text-sm font-medium',
                                        bordereauDetailsSelectionne.converti ? 'font-bold text-green-700' : 'text-gray-700',
                                    ]"
                                >
                                    {{
                                        bordereauDetailsSelectionne.converti
                                            ? bordereauDetailsSelectionne.facture_normale?.code_facture ||
                                              bordereauDetailsSelectionne.facture?.code_facture ||
                                              'N/A'
                                            : bordereauDetailsSelectionne.bon_commande?.code_bon_commande ||
                                              bordereauDetailsSelectionne.facture?.code_facture ||
                                              bordereauDetailsSelectionne.facture_reference ||
                                              'N/A'
                                    }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Montants -->
                    <div class="rounded-lg border-l-4 border-green-600 bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                        <h4 class="mb-4 flex items-center font-semibold text-green-800"><span class="mr-2 text-xl">💰</span> Détails des montants</h4>
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                            <div class="text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600">Montant HT</label>
                                <div class="text-lg font-bold text-gray-700">
                                    {{ formatMontant(bordereauDetailsSelectionne.montant_ht || 0) }} FCFA
                                </div>
                            </div>
                            <div class="text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600">TVA</label>
                                <div class="text-lg font-bold text-blue-600">
                                    {{ formatMontant(bordereauDetailsSelectionne.montant_tva || 0) }} FCFA
                                </div>
                            </div>
                            <div class="text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600">Précompte</label>
                                <div class="text-lg font-bold text-orange-600">
                                    {{ formatMontant(bordereauDetailsSelectionne.montant_precompte || 0) }} FCFA
                                </div>
                            </div>
                            <div class="rounded-lg bg-green-100 p-3 text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600">Montant TTC</label>
                                <div class="text-2xl font-bold text-green-600">
                                    {{ formatMontant(bordereauDetailsSelectionne.montant_ttc || 0) }} FCFA
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Articles livrés -->
                    <div
                        v-if="bordereauDetailsSelectionne.articles && bordereauDetailsSelectionne.articles.length > 0"
                        class="rounded-lg border border-gray-200 bg-white"
                    >
                        <h4 class="flex items-center border-b bg-gray-50 p-4 font-semibold text-gray-800">
                            <span class="mr-2 text-xl">📦</span> Articles livrés ({{ bordereauDetailsSelectionne.articles.length }})
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Code</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Désignation</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Qté commandée</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Qté livrée</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Prix unitaire</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Total HT</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Total TTC</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="(article, index) in bordereauDetailsSelectionne.articles" :key="index" class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                            {{ article.code_article || article.article?.code || 'N/A' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ article.designation || article.article?.nom || 'Article' }}
                                        </td>
                                        <td class="px-4 py-3 text-center text-sm text-gray-900">
                                            {{ formaterQuantiteArticle(article) }}
                                        </td>
                                        <td class="px-4 py-3 text-center text-sm font-semibold text-green-600">
                                            {{ formaterQuantiteArticle(article, false) }}
                                            <span class="ml-1 text-xs text-green-600">✓</span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatMontant(article.prix_unitaire || 0) }} FCFA</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatMontant(article.montant_ht || 0) }} FCFA</td>
                                        <td class="px-4 py-3 text-sm font-semibold text-green-600">
                                            {{ formatMontant(article.montant_ttc || calculerMontantTTCLigne(article, bordereauDetailsSelectionne)) }}
                                            FCFA
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informations de livraison -->
                    <div
                        v-if="
                            bordereauDetailsSelectionne.transporteur ||
                            bordereauDetailsSelectionne.adresse_livraison ||
                            bordereauDetailsSelectionne.contact_livraison ||
                            bordereauDetailsSelectionne.observations_livraison ||
                            bordereauDetailsSelectionne.date_livraison_prevue
                        "
                        class="rounded-lg border border-orange-200 bg-orange-50 p-4"
                    >
                        <h4 class="mb-3 flex items-center font-semibold text-orange-800">
                            <span class="mr-2 text-xl">🚚</span> Informations de livraison
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div v-if="bordereauDetailsSelectionne.adresse_livraison">
                                <label class="block text-sm font-medium text-gray-600">📍 Adresse de livraison</label>
                                <div class="text-sm font-medium text-gray-900">{{ bordereauDetailsSelectionne.adresse_livraison }}</div>
                            </div>
                            <div v-if="bordereauDetailsSelectionne.contact_livraison">
                                <label class="block text-sm font-medium text-gray-600">📞 Contact livraison</label>
                                <div class="text-sm font-medium text-gray-900">{{ bordereauDetailsSelectionne.contact_livraison }}</div>
                            </div>
                            <div v-if="bordereauDetailsSelectionne.transporteur">
                                <label class="block text-sm font-medium text-gray-600">🚛 Transporteur</label>
                                <div class="text-sm font-medium">{{ getTransporteurName(bordereauDetailsSelectionne.transporteur) }}</div>
                                <div
                                    v-if="
                                        typeof bordereauDetailsSelectionne.transporteur === 'object' &&
                                        bordereauDetailsSelectionne.transporteur.telephone
                                    "
                                    class="mt-1 text-xs text-gray-500"
                                >
                                    📞 {{ bordereauDetailsSelectionne.transporteur.telephone }}
                                </div>
                            </div>
                            <div v-if="bordereauDetailsSelectionne.date_livraison_prevue">
                                <label class="block text-sm font-medium text-gray-600">📅 Date de livraison prévue</label>
                                <div class="text-sm font-medium">{{ formatDate(bordereauDetailsSelectionne.date_livraison_prevue) }}</div>
                            </div>
                            <div v-if="bordereauDetailsSelectionne.observations_livraison" class="md:col-span-2">
                                <label class="mb-2 block text-sm font-semibold text-gray-700">📝 Observations</label>
                                <div class="rounded border bg-white p-3 text-sm text-gray-600">
                                    {{ bordereauDetailsSelectionne.observations_livraison }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statut de conversion -->
                    <div v-if="bordereauDetailsSelectionne.converti" class="rounded-lg border border-green-200 bg-green-50 p-4">
                        <h4 class="mb-3 flex items-center font-semibold text-green-800"><span class="mr-2 text-xl">✅</span> Statut de conversion</h4>
                        <div class="text-sm text-green-700">
                            Ce bordereau a déjà été converti en facture.
                            <span v-if="bordereauDetailsSelectionne.facture_id" class="font-semibold">
                                (Facture #{{ bordereauDetailsSelectionne.facture_id }})
                            </span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-between border-t pt-4">
                        <button
                            @click="fermerModalDetailsBordereau"
                            class="flex items-center rounded-lg bg-gray-500 px-6 py-2 text-white transition hover:bg-gray-600"
                        >
                            <span class="mr-2">❌</span> Fermer
                        </button>
                        <div class="flex space-x-3">
                            <button
                                v-if="!bordereauDetailsSelectionne.converti"
                                @click="convertirBordereauDirect(bordereauDetailsSelectionne)"
                                class="flex items-center rounded-lg bg-green-600 px-6 py-2 text-white transition hover:bg-green-700"
                            >
                                <span class="mr-2">🔄</span> Convertir en facture
                            </button>
                            <button
                                v-if="bordereauDetailsSelectionne.converti && bordereauDetailsSelectionne.facture_normale_id"
                                @click="voirFactureNormale(bordereauDetailsSelectionne.facture_normale_id)"
                                class="flex items-center rounded-lg bg-purple-600 px-6 py-2 text-white transition hover:bg-purple-700"
                            >
                                <span class="mr-2">📄</span> Voir facture créée
                            </button>
                            <button
                                @click="exporterPDFBordereau(bordereauDetailsSelectionne.id)"
                                class="flex items-center rounded-lg bg-red-600 px-6 py-2 text-white transition hover:bg-red-700"
                            >
                                <span class="mr-2">📄</span> Export PDF
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de détails de conversion -->
    <div v-if="showModalDetailsConversion" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
        <div class="relative top-10 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-4/5 lg:w-3/4">
            <div class="mt-3">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-blue-700">📋 Détails de la Conversion</h3>
                    <button @click="fermerModalDetailsConversion" class="text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">&times;</span>
                    </button>
                </div>

                <div v-if="loadingConversion" class="flex items-center justify-center py-8">
                    <div class="h-8 w-8 animate-spin rounded-full border-b-2 border-blue-600"></div>
                    <span class="ml-2 text-gray-600">Chargement des détails...</span>
                </div>

                <div v-else-if="conversionSelectionnee" class="space-y-6">
                    <!-- En-tête de la conversion -->
                    <div class="rounded-lg border-l-4 border-blue-600 bg-gradient-to-r from-blue-50 to-green-50 p-6">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">🏷️ ID Conversion</label>
                                <div class="text-lg font-bold text-blue-600">#{{ conversionSelectionnee.id }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">📅 Date conversion</label>
                                <div class="text-sm font-medium">{{ formatDate(conversionSelectionnee.date_conversion) }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">⏰ Heure</label>
                                <div class="text-sm font-medium">{{ conversionSelectionnee.heure_conversion || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-600">📊 Statut</label>
                                <span
                                    :class="getStatutClass(conversionSelectionnee.statut || 'reussie')"
                                    class="rounded-full px-3 py-1 text-xs font-semibold"
                                >
                                    {{ conversionSelectionnee.statut || 'Réussie' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations Bordereau -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <h4 class="mb-3 flex items-center font-semibold text-purple-800">
                            <span class="mr-2 text-xl">📦</span> Bordereau de livraison source
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro bordereau</label>
                                <div class="text-sm font-bold text-purple-700">{{ conversionSelectionnee.bordereau || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date bordereau</label>
                                <div class="text-sm font-medium">{{ formatDate(conversionSelectionnee.date_bordereau) }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date livraison</label>
                                <div class="text-sm font-medium">{{ formatDate(conversionSelectionnee.date_livraison) }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Informations Facture créée -->
                    <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                        <h4 class="mb-3 flex items-center font-semibold text-green-800"><span class="mr-2 text-xl">📄</span> Facture générée</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro facture</label>
                                <div class="text-sm font-bold text-green-700">{{ conversionSelectionnee.facture_creee || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date facture</label>
                                <div class="text-sm font-medium">{{ formatDate(conversionSelectionnee.date_facture) }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date échéance</label>
                                <div class="text-sm font-medium">{{ formatDate(conversionSelectionnee.date_echeance) }}</div>
                            </div>
                        </div>
                    </div>

                    <SalesDocumentFilledFields :document="conversionSelectionnee" />

                    <!-- Informations client -->
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <h4 class="mb-3 flex items-center font-semibold text-blue-800"><span class="mr-2 text-xl">👤</span> Informations client</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Client</label>
                                <div class="text-sm font-bold text-blue-700">{{ getClientName(conversionSelectionnee.client) }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Code client</label>
                                <div class="text-sm font-medium">{{ conversionSelectionnee.code_client || 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Contact</label>
                                <div class="text-sm font-medium">{{ conversionSelectionnee.telephone_client || 'N/A' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Détails commerciaux -->
                    <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                        <h4 class="mb-3 flex items-center font-semibold text-orange-800">
                            <span class="mr-2 text-xl">🏢</span> Informations commerciales
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Agence</label>
                                <div class="text-sm font-medium">{{ conversionSelectionnee.agence || 'N/A' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Montants -->
                    <div class="rounded-lg border-l-4 border-green-600 bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                        <h4 class="mb-4 flex items-center font-semibold text-green-800"><span class="mr-2 text-xl">💰</span> Détails des montants</h4>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div
                                v-if="Number(conversionSelectionnee.remise || 0) > 0 || Number(conversionSelectionnee.escompte || 0) > 0"
                                class="text-center"
                            >
                                <label class="mb-2 block text-xs font-medium text-gray-600">Total TTC brut</label>
                                <div class="text-lg font-bold text-gray-700">
                                    {{ formatMontant(totalTtcBrutConversion(conversionSelectionnee)) }} FCFA
                                </div>
                            </div>
                            <div v-if="Number(conversionSelectionnee.remise || 0) > 0" class="rounded-lg bg-red-50 p-3 text-center">
                                <label class="mb-2 block text-xs font-medium text-red-700"
                                    >Remise (-{{ displayNumber(conversionSelectionnee.remise) }}%)</label
                                >
                                <div class="text-lg font-bold text-red-700">
                                    -{{ formatMontant(montantRemiseConversion(conversionSelectionnee)) }} FCFA
                                </div>
                            </div>
                            <div v-if="Number(conversionSelectionnee.escompte || 0) > 0" class="rounded-lg bg-orange-50 p-3 text-center">
                                <label class="mb-2 block text-xs font-medium text-orange-700"
                                    >Escompte (+{{ conversionSelectionnee.escompte }}%)</label
                                >
                                <div class="text-lg font-bold text-orange-700">
                                    +{{ formatMontant(montantEscompteConversion(conversionSelectionnee)) }} FCFA
                                </div>
                            </div>
                            <div class="text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600">Montant HT net</label>
                                <div class="text-lg font-bold text-gray-700">{{ formatMontant(conversionSelectionnee.montant_ht || 0) }} FCFA</div>
                            </div>
                            <div class="text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600">TVA ({{ conversionSelectionnee.tva || 0 }}%)</label>
                                <div class="text-lg font-bold text-gray-700">{{ formatMontant(conversionSelectionnee.montant_tva || 0) }} FCFA</div>
                            </div>
                            <div class="text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600"
                                    >Précompte ({{ displayNumber(conversionSelectionnee.precompte || 0) }}%)</label
                                >
                                <div class="text-lg font-bold text-orange-600">
                                    {{ formatMontant(conversionSelectionnee.montant_precompte || 0) }} FCFA
                                </div>
                            </div>
                            <div class="rounded-lg bg-green-100 p-3 text-center">
                                <label class="mb-2 block text-xs font-medium text-gray-600">Montant TTC</label>
                                <div class="text-2xl font-bold text-green-600">{{ formatMontant(conversionSelectionnee.montant_ttc || 0) }} FCFA</div>
                            </div>
                        </div>
                    </div>

                    <!-- Articles si disponibles -->
                    <div
                        v-if="conversionSelectionnee.articles && conversionSelectionnee.articles.length > 0"
                        class="rounded-lg border border-gray-200 bg-white"
                    >
                        <h4 class="flex items-center border-b bg-gray-50 p-4 font-semibold text-gray-800">
                            <span class="mr-2 text-xl">📦</span> Articles convertis ({{ conversionSelectionnee.articles.length }})
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Code</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Désignation</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Quantité</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Prix unitaire</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Total HT</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">TVA</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase">Total TTC</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="(article, index) in conversionSelectionnee.articles" :key="index" class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ article.code_article || 'N/A' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ article.designation || 'Article' }}</td>
                                        <td class="px-4 py-3 text-center text-sm text-gray-900">
                                            {{ formaterQuantiteArticle(article, false) }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatMontant(article.prix_unitaire || 0) }} FCFA</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatMontant(article.montant_ht || 0) }} FCFA</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatMontant(article.montant_tva || 0) }} FCFA</td>
                                        <td class="px-4 py-3 text-sm font-semibold text-green-600">
                                            {{ formatMontant(article.montant_ttc || 0) }} FCFA
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Observations -->
                    <div v-if="conversionSelectionnee.observations || conversionSelectionnee.conditions_paiement" class="rounded-lg bg-gray-50 p-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div v-if="conversionSelectionnee.conditions_paiement">
                                <label class="mb-2 block text-sm font-semibold text-gray-700">📝 Conditions de paiement</label>
                                <div class="rounded border bg-white p-3 text-sm text-gray-600">{{ conversionSelectionnee.conditions_paiement }}</div>
                            </div>
                            <div v-if="conversionSelectionnee.observations">
                                <label class="mb-2 block text-sm font-semibold text-gray-700">📝 Observations</label>
                                <div class="rounded border bg-white p-3 text-sm text-gray-600">{{ conversionSelectionnee.observations }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Métadonnées -->
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <div class="grid grid-cols-1 gap-4 text-xs text-gray-500 md:grid-cols-3">
                            <div>
                                <label class="mb-1 block font-medium">👤 Créé par</label>
                                <div>{{ conversionSelectionnee.utilisateur_creation || 'Système' }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block font-medium">📅 Date création</label>
                                <div>{{ conversionSelectionnee.created_at ? formatDate(conversionSelectionnee.created_at) : 'N/A' }}</div>
                            </div>
                            <div>
                                <label class="mb-1 block font-medium">🔄 Dernière mise à jour</label>
                                <div>{{ conversionSelectionnee.updated_at ? formatDate(conversionSelectionnee.updated_at) : 'N/A' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-between border-t pt-4">
                        <button
                            @click="fermerModalDetailsConversion"
                            class="flex items-center rounded-lg bg-gray-500 px-6 py-2 text-white transition hover:bg-gray-600"
                        >
                            <span class="mr-2">❌</span> Fermer
                        </button>
                        <div class="flex space-x-3">
                            <button
                                @click="exporterConversion(conversionSelectionnee, 'pdf')"
                                class="flex items-center rounded-lg bg-red-600 px-6 py-2 text-white transition hover:bg-red-700"
                            >
                                <span class="mr-2">📄</span> Export PDF
                            </button>
                            <button
                                @click="exporterConversion(conversionSelectionnee, 'excel')"
                                class="flex items-center rounded-lg bg-green-600 px-6 py-2 text-white transition hover:bg-green-700"
                            >
                                <span class="mr-2">📊</span> Export Excel
                            </button>
                            <button
                                @click="imprimerFacture(conversionSelectionnee)"
                                class="flex items-center rounded-lg bg-blue-600 px-6 py-2 text-white transition hover:bg-blue-700"
                            >
                                <span class="mr-2">🖨️</span> Imprimer facture
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Note Liste Bordereaux -->
    <div v-if="showNoteListeBordereaux" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
        <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
            <h3 class="mb-4 text-lg font-bold text-gray-800">📝 Note pour l'impression</h3>
            <textarea
                v-model="noteListeBordereaux"
                class="w-full rounded border border-gray-300 p-3"
                rows="4"
                placeholder="Ajoutez une note temporaire qui apparaîtra sur le PDF (optionnel)..."
            ></textarea>
            <div class="mt-4 flex justify-end space-x-3">
                <button @click="fermerModalNoteListeBordereaux" class="rounded bg-gray-300 px-4 py-2 hover:bg-gray-400">Annuler</button>
                <button @click="imprimerListeBordereauxSansNote" class="rounded bg-blue-500 px-4 py-2 text-white hover:bg-blue-600">
                    Imprimer sans note
                </button>
                <button @click="imprimerListeBordereauxAvecNote" class="rounded bg-green-500 px-4 py-2 text-white hover:bg-green-600">
                    Imprimer avec note
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Note Liste Conversions -->
    <div v-if="showNoteListeConversions" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
        <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
            <h3 class="mb-4 text-lg font-bold text-gray-800">📝 Note pour l'impression</h3>
            <textarea
                v-model="noteListeConversions"
                class="w-full rounded border border-gray-300 p-3"
                rows="4"
                placeholder="Ajoutez une note temporaire qui apparaîtra sur le PDF (optionnel)..."
            ></textarea>
            <div class="mt-4 flex justify-end space-x-3">
                <button @click="fermerModalNoteListeConversions" class="rounded bg-gray-300 px-4 py-2 hover:bg-gray-400">Annuler</button>
                <button @click="imprimerListeConversionsSansNote" class="rounded bg-blue-500 px-4 py-2 text-white hover:bg-blue-600">
                    Imprimer sans note
                </button>
                <button @click="imprimerListeConversionsAvecNote" class="rounded bg-green-500 px-4 py-2 text-white hover:bg-green-600">
                    Imprimer avec note
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Note pour Facture -->
    <div v-if="showCommentaireFactureModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
        <div class="w-full max-w-2xl rounded-lg bg-white p-6 shadow-xl">
            <h3 class="mb-4 text-lg font-bold text-gray-800">📝 Note pour impression</h3>
            <p class="mb-4 text-sm text-gray-600">
                Ajoutez une note formatée qui sera affichée en haut de la facture. Cette note sera enregistrée et réutilisable.
            </p>

            <div v-if="billingFormatsFacture.length > 0" class="mb-4">
                <label class="mb-2 block text-sm font-medium text-gray-700">Format d'export</label>
                <select v-model="selectedFormatIdFacture" class="w-full rounded border border-gray-300 px-3 py-2 text-sm">
                    <option v-for="f in billingFormatsFacture" :key="f.id" :value="f.id">
                        {{ f.name }} ({{ f.code }}){{ f.is_default ? ' — défaut' : '' }}
                    </option>
                </select>
            </div>

            <!-- Barre d'outils de formatage -->
            <div class="mb-2 flex space-x-2 rounded border border-gray-300 bg-gray-50 p-2">
                <button @click="appliquerFormatageFacture('bold')" class="rounded bg-white px-3 py-1 font-bold hover:bg-gray-200" title="Gras">
                    B
                </button>
                <button @click="appliquerFormatageFacture('italic')" class="rounded bg-white px-3 py-1 italic hover:bg-gray-200" title="Italique">
                    I
                </button>
                <button
                    @click="appliquerFormatageFacture('underline')"
                    class="rounded bg-white px-3 py-1 underline hover:bg-gray-200"
                    title="Souligné"
                >
                    U
                </button>
                <button @click="insererSautDeLigneFacture" class="rounded bg-white px-3 py-1 hover:bg-gray-200" title="Saut de ligne">↵</button>
            </div>

            <textarea
                ref="textareaFacture"
                v-model="commentaireFactureImpression"
                class="w-full rounded border border-gray-300 p-3"
                rows="6"
                placeholder="Ajoutez votre note ici..."
            ></textarea>

            <div class="mt-4 flex justify-end space-x-3">
                <button @click="fermerModalCommentaireFacture" class="rounded bg-gray-300 px-4 py-2 hover:bg-gray-400">Annuler</button>
                <button @click="imprimerFactureSansCommentaire" class="rounded bg-blue-500 px-4 py-2 text-white hover:bg-blue-600">
                    Imprimer sans note
                </button>
                <button @click="confirmerEtImprimerFacture" class="rounded bg-green-500 px-4 py-2 text-white hover:bg-green-600">
                    Enregistrer et imprimer
                </button>
            </div>
        </div>
    </div>

    <!-- Modal confirmation -->
    <div v-if="modalConfirmation.visible" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="repondreConfirmation(false)">
        <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
            <div
                class="relative overflow-hidden px-6 py-5 text-white"
                :class="{
                    'bg-gradient-to-br from-emerald-600 to-teal-700': modalConfirmation.variante === 'success',
                    'bg-gradient-to-br from-rose-600 to-red-700': modalConfirmation.variante === 'danger',
                    'bg-gradient-to-br from-blue-600 to-indigo-700': modalConfirmation.variante === 'primary',
                }"
            >
                <div class="pointer-events-none absolute -top-10 -right-8 h-32 w-32 rounded-full bg-white/10 blur-2xl"></div>
                <div class="relative flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-xl ring-1 ring-white/20">
                        {{ modalConfirmation.variante === 'danger' ? '⚠️' : modalConfirmation.variante === 'success' ? '✅' : '❓' }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold tracking-wide uppercase opacity-90">Confirmation</p>
                        <h3 class="mt-1 text-lg font-bold tracking-tight">{{ modalConfirmation.titre }}</h3>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <p class="text-sm leading-relaxed text-slate-700">{{ modalConfirmation.message }}</p>
                <p v-if="modalConfirmation.details" class="mt-3 whitespace-pre-line rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">{{ modalConfirmation.details }}</p>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" @click="repondreConfirmation(false)" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50">
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="repondreConfirmation(true)"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                        :class="{
                            'bg-emerald-600 hover:bg-emerald-700': modalConfirmation.variante === 'success',
                            'bg-rose-600 hover:bg-rose-700': modalConfirmation.variante === 'danger',
                            'bg-blue-600 hover:bg-blue-700': modalConfirmation.variante === 'primary',
                        }"
                    >
                        {{ modalConfirmation.libelleConfirmer }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal message -->
    <div v-if="modalMessage.visible" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="fermerMessage">
        <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
            <div
                class="relative overflow-hidden px-6 py-5 text-white"
                :class="{
                    'bg-gradient-to-br from-emerald-600 to-teal-700': modalMessage.type === 'success',
                    'bg-gradient-to-br from-rose-600 to-red-700': modalMessage.type === 'error',
                    'bg-gradient-to-br from-amber-500 to-orange-600': modalMessage.type === 'warning',
                    'bg-gradient-to-br from-blue-600 to-indigo-700': modalMessage.type === 'info',
                }"
            >
                <div class="pointer-events-none absolute -top-10 -right-8 h-32 w-32 rounded-full bg-white/10 blur-2xl"></div>
                <div class="relative flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-xl ring-1 ring-white/20">
                        {{ modalMessage.type === 'success' ? '✅' : modalMessage.type === 'error' ? '❌' : modalMessage.type === 'warning' ? '⚠️' : 'ℹ️' }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold tracking-wide uppercase opacity-90">
                            {{ modalMessage.type === 'success' ? 'Succès' : modalMessage.type === 'error' ? 'Erreur' : modalMessage.type === 'warning' ? 'Attention' : 'Information' }}
                        </p>
                        <h3 class="mt-1 text-lg font-bold tracking-tight">{{ modalMessage.titre }}</h3>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <p class="text-sm leading-relaxed text-slate-700">{{ modalMessage.message }}</p>
                <div v-if="modalMessage.details" class="mt-4 whitespace-pre-line rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">{{ modalMessage.details }}</div>
                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        @click="fermerMessage"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                        :class="{
                            'bg-emerald-600 hover:bg-emerald-700': modalMessage.type === 'success',
                            'bg-rose-600 hover:bg-rose-700': modalMessage.type === 'error',
                            'bg-amber-500 hover:bg-amber-600': modalMessage.type === 'warning',
                            'bg-blue-600 hover:bg-blue-700': modalMessage.type === 'info',
                        }"
                    >
                        Compris
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle, conversionConditionnement } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { computed, defineEmits, onMounted, reactive, ref, watch } from 'vue';

withDefaults(defineProps<{ title?: string }>(), {
    title: 'Conversion Bordereau → Facture',
});

// Déclarer les événements émis par ce composant
const emit = defineEmits(['fermer', 'updated']);

// Types
interface Livraison {
    id: number;
    statut: string;
    code_livraison: string;
}

interface Bordereau {
    id: number;
    numero_bordereau: string;
    client: string;
    date_bordereau: string;
    date_livraison: string;
    montant_ttc: number;
    statut: string;
    converti: boolean;
    facture_id?: number;
    agence_id?: number;
    agence_nom?: string;
    articles?: Article[];
    livraisons?: Livraison[];
}

interface Article {
    id: number;
    designation: string;
    code_article: string;
    quantite_livree: number;
    prix_unitaire: number;
    montant_ht: number;
    montant_tva: number;
    montant_ttc: number;
}

interface Vendeur {
    id: number;
    nom: string;
}

interface ModePaiement {
    id: number;
    libelle: string;
}

interface Agence {
    id: number;
    libelle: string;
}

interface Conversion {
    id: number;
    bordereau: string;
    facture_creee: string;
    client: string;
    date_bordereau: string;
    date_facture: string;
    date_conversion: string;
    montant_ttc: number;
    montant_paye: number | string;
    statut: string;
}

interface FormConversion {
    bordereau_id: string;
    date_conversion: string;
    code_facture: string;
    date_facture: string;
    date_echeance: string;
    vendeur_id: string;
    mode_paiement_id: string;
    agence_id: string;
    montant_ht: number;
    montant_tva: number;
    montant_ttc: number;
    remise: number;
    conditions_paiement: string;
    observations: string;
}

interface Filtres {
    recherche: string;
    statut: string;
    statut_bordereau: string;
    date_debut: string;
    date_fin: string;
    agence_id: string | number;
}

interface Stats {
    total_bordereaux: number;
    conversions_reussies: number;
    bordereaux_en_attente: number;
    taux_conversion: number;
}

interface Pagination {
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    per_page: number;
}

// État réactif
const bordereaux = ref<Bordereau[]>([]);
const detailsBordereau = ref<Bordereau | null>(null);
const vendeurs = ref<Vendeur[]>([]);
const modesPaiement = ref<ModePaiement[]>([]);
const agences = ref<Agence[]>([]);
const conversions = ref<Conversion[]>([]);

const paginationBordereaux = reactive<Pagination>({
    current_page: 1,
    last_page: 1,
    total: 0,
    from: null,
    to: null,
    per_page: 10,
});

const paginationConversions = reactive<Pagination>({
    current_page: 1,
    last_page: 1,
    total: 0,
    from: null,
    to: null,
    per_page: 10,
});

// Navigation
const ongletActif = ref<'a_convertir' | 'convertis'>('a_convertir');

// Modal de paramètres avancés
const showModalParametres = ref(false);
const bordereauSelectionne = ref<Bordereau | null>(null);
const loadingModal = ref(false);

// Modal de facture
const showModalFacture = ref(false);
const factureSelectionnee = ref<any>(null);
const loadingFacture = ref(false);

// Variables pour l'impression de la liste - Bordereaux disponibles
const showNoteListeBordereaux = ref(false);
const noteListeBordereaux = ref('');

// Variables pour l'impression de la liste - Historique conversions
const showNoteListeConversions = ref(false);
const noteListeConversions = ref('');

// Variables pour le modal de commentaire d'impression - Factures
const showCommentaireFactureModal = ref(false);
const commentaireFactureImpression = ref('');
const factureAImprimer = ref<any>(null);
const billingFormatsFacture = ref<{ id: number; name: string; code: string; is_default: boolean }[]>([]);
const selectedFormatIdFacture = ref<number | null>(null);
const textareaFacture = ref<HTMLTextAreaElement | null>(null);

// Modal de détails de conversion
const showModalDetailsConversion = ref(false);
const conversionSelectionnee = ref<any>(null);
const loadingConversion = ref(false);

// Modal de détails bordereau
const showModalDetailsBordereau = ref(false);
const bordereauDetailsSelectionne = ref<any>(null);
const loadingBordereau = ref(false);

// Confirmation / messages
const modalConfirmation = ref({
    visible: false,
    titre: '',
    message: '',
    details: '',
    libelleConfirmer: 'Confirmer',
    variante: 'primary' as 'primary' | 'danger' | 'success',
});
const resolveConfirmation = ref<((value: boolean) => void) | null>(null);

const demanderConfirmation = (options: {
    titre: string;
    message: string;
    details?: string;
    libelleConfirmer?: string;
    variante?: 'primary' | 'danger' | 'success';
}) => {
    modalConfirmation.value = {
        visible: true,
        titre: options.titre,
        message: options.message,
        details: options.details || '',
        libelleConfirmer: options.libelleConfirmer || 'Confirmer',
        variante: options.variante || 'primary',
    };

    return new Promise<boolean>((resolve) => {
        resolveConfirmation.value = resolve;
    });
};

const repondreConfirmation = (value: boolean) => {
    modalConfirmation.value.visible = false;
    const resolver = resolveConfirmation.value;
    resolveConfirmation.value = null;
    resolver?.(value);
};

const modalMessage = ref({
    visible: false,
    type: 'info' as 'info' | 'success' | 'error' | 'warning',
    titre: '',
    message: '',
    details: '',
});

const afficherMessage = (type: 'info' | 'success' | 'error' | 'warning', titre: string, message: string, details = '') => {
    modalMessage.value = { visible: true, type, titre, message, details };

    const toast = (window as any).$toast;
    if (toast && typeof toast[type] === 'function') {
        toast[type](message);
    }
};

const fermerMessage = () => {
    modalMessage.value.visible = false;
};

// Filtres
// Filtres séparés pour bordereaux et conversions
const filtresBordereaux = reactive<Filtres>({
    recherche: '',
    statut: '',
    statut_bordereau: '',
    date_debut: '',
    date_fin: '',
    agence_id: '',
    agence_uuid: null,
});

const filtresConversions = reactive<Filtres>({
    recherche: '',
    statut: '',
    statut_bordereau: '',
    date_debut: '',
    date_fin: '',
    agence_id: '',
    agence_uuid: null,
});

// Statistiques
const stats = reactive<Stats>({
    total_bordereaux: 0,
    conversions_reussies: 0,
    bordereaux_en_attente: 0,
    taux_conversion: 0,
});

// Formulaire
const formConversion = reactive<FormConversion>({
    bordereau_id: '',
    date_conversion: '',
    code_facture: '',
    date_facture: '',
    date_echeance: '',
    vendeur_id: '',
    vendeur_uuid: null,
    mode_paiement_id: '',
    mode_paiement_uuid: null,
    agence_id: '',
    agence_uuid: null,
    montant_ht: 0,
    montant_tva: 0,
    montant_ttc: 0,
    remise: 0,
    conditions_paiement: '',
    observations: '',
});

// Fonction helper pour vérifier si un bordereau a une livraison en cours
const aUneLivraisonEnCours = (bordereau: Bordereau): boolean => {
    if (!bordereau.livraisons || !Array.isArray(bordereau.livraisons)) {
        return false;
    }
    return bordereau.livraisons.some((liv: any) => liv.statut === 'en_cours');
};

// Fonction helper pour obtenir le statut réel d'un bordereau (basé sur la livraison si elle existe)
const getStatutReel = (bordereau: Bordereau): string => {
    // Si le bordereau a une livraison en cours, afficher "en_cours"
    if (aUneLivraisonEnCours(bordereau)) {
        return 'en_cours';
    }
    // Sinon, utiliser le statut du bordereau
    return bordereau.statut || 'brouillon';
};

// Fonction helper pour vérifier si un bordereau peut être converti
const peutEtreConverti = (bordereau: Bordereau): boolean => {
    if (bordereau.converti) {
        return false;
    }
    const estLivre = bordereau.statut === 'livre';
    const aLivraisonEnCours = aUneLivraisonEnCours(bordereau);
    return estLivre || aLivraisonEnCours;
};

// Computed properties
const bordereauxNonConvertis = computed(() => {
    // Inclure les bordereaux livrés OU ayant une livraison en cours non convertis
    return bordereaux.value.filter((b: Bordereau) => peutEtreConverti(b));
});

// Méthodes
const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'reussie':
            return 'bg-green-100 text-green-800';
        case 'en_cours':
            return 'bg-yellow-100 text-yellow-800';
        case 'echouee':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutBordereauClass = (statut: string) => {
    switch (statut) {
        case 'livre':
            return 'bg-green-100 text-green-800';
        case 'converti':
            return 'bg-blue-100 text-blue-800';
        case 'en_cours':
            return 'bg-yellow-100 text-yellow-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutBordereauLabel = (statut: string) => {
    switch (statut) {
        case 'livre':
            return 'Livré';
        case 'converti':
            return 'Converti';
        case 'en_cours':
            return 'En cours';
        default:
            return statut;
    }
};

const getStatutFactureClass = (statut: string) => {
    switch (statut) {
        case 'validee':
        case 'validée':
            return 'bg-green-100 text-green-800';
        case 'brouillon':
            return 'bg-yellow-100 text-yellow-800';
        case 'annulee':
        case 'annulée':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const parseMontant = (montant: number | string | null | undefined) => {
    if (!montant) return 0;
    if (typeof montant === 'number') return montant;

    const normalise = String(montant)
        .replace(/\s/g, '')
        .replace(/[^\d,.-]/g, '')
        .replace(',', '.');

    return Number.parseFloat(normalise) || 0;
};

const formatMontant = (montant: number | string) => {
    const num = parseMontant(montant);
    return num.toLocaleString('fr-FR');
};

const totalTtcBrutConversion = (conversion: any) => {
    const remise = Number(conversion?.remise || 0) / 100;
    const escompte = Number(conversion?.escompte || 0) / 100;
    const coefficientNet = (1 - remise) * (1 + escompte);
    return coefficientNet > 0 ? Number(conversion?.montant_ttc || 0) / coefficientNet : Number(conversion?.montant_ttc || 0);
};

const montantRemiseConversion = (conversion: any) => totalTtcBrutConversion(conversion) * (Number(conversion?.remise || 0) / 100);

const montantEscompteConversion = (conversion: any) =>
    (totalTtcBrutConversion(conversion) - montantRemiseConversion(conversion)) * (Number(conversion?.escompte || 0) / 100);

const montantTotalConversionsAffiche = computed(() =>
    conversions.value.reduce((total, conversion) => total + parseMontant(conversion.montant_ttc), 0),
);

const montantTotalPayeConversionsAffiche = computed(() =>
    conversions.value.reduce((total, conversion) => total + parseMontant(conversion.montant_paye), 0),
);

// Calculer le montant TTC d'une ligne en fonction des montants globaux du bordereau
const calculerMontantTTCLigne = (article: any, bordereau: any) => {
    if (!bordereau || !article) return 0;

    // Si le montant TTC est déjà stocké dans la ligne, l'utiliser directement
    if (article.montant_ttc !== undefined && article.montant_ttc !== null && parseFloat(article.montant_ttc) > 0) {
        return parseFloat(article.montant_ttc);
    }

    const montantHTGlobal = parseFloat(bordereau.montant_ht || 0);
    const montantTVAGlobal = parseFloat(bordereau.montant_tva || 0);
    const montantPrecompteGlobal = parseFloat(bordereau.montant_precompte || 0);
    const montantHTLigne = parseFloat(article.montant_ht || 0);

    if (montantHTGlobal === 0) {
        // Si pas de HT global, utiliser directement le montant HT de la ligne
        const montantTVALigne = parseFloat(article.montant_tva || 0);
        const montantPrecompteLigne = parseFloat(article.montant_precompte || 0);
        return montantHTLigne + montantTVALigne + montantPrecompteLigne;
    }

    // Calculer les proportions pour cette ligne
    const proportion = montantHTLigne / montantHTGlobal;
    const proportionTVA = montantTVAGlobal * proportion;
    const proportionPrecompte = montantPrecompteGlobal * proportion;

    // Montant TTC = Montant HT + Proportion TVA + Proportion Précompte
    return montantHTLigne + proportionTVA + proportionPrecompte;
};

// Fonction pour formater l'affichage de la quantité d'un article
const formaterQuantiteArticle = (article: any, avecConversion: boolean = true): string => {
    // Utiliser quantite_livree si disponible (pour les articles de conversion), sinon quantite_commande, puis quantite
    const quantite = parseFloat(article.quantite_livree || article.quantite_commande || article.quantite_commandee || article.quantite || 0);
    // Déterminer le type d'unité: utiliser type_unite si disponible, sinon prix_pour, sinon 'piece' par défaut
    const typeUnite = article.type_unite || article.prix_pour || 'piece';

    if (typeUnite === 'piece') {
        return `${quantite.toFixed(0)} pièce${quantite > 1 ? 's' : ''}`;
    } else {
        // C'est un pack
        const conditionnement = conditionnementArticle(article.article || article);
        let texte = `${quantite.toFixed(0)} ${conditionnement.conditionnement}`;

        if (avecConversion) {
            // Utiliser le multiplicateur si disponible, sinon calculer à partir du conditionnement
            const piecesParPack = parseFloat(article.multiplicateur) || conditionnement.multiplicateur;

            if (piecesParPack > 1) {
                texte += ` ${conversionConditionnement(article.article || article, quantite, piecesParPack)}`;
            }
        }

        return texte;
    }
};

const formatDate = (date: string | null | undefined) => {
    if (!date) return 'N/A';
    try {
        // Si c'est déjà au format DD/MM/YYYY
        if (/^\d{2}\/\d{2}\/\d{4}$/.test(date)) {
            return date;
        }
        // Si c'est au format ISO
        const d = new Date(date);
        if (isNaN(d.getTime())) return date;
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${day}/${month}/${year}`;
    } catch (error) {
        return date;
    }
};

const getClientName = (client: any) => {
    if (!client) return 'N/A';
    if (typeof client === 'string') return client;
    if (typeof client === 'object' && client.nom) return client.nom;
    return 'N/A';
};

const getTransporteurName = (transporteur: any) => {
    if (!transporteur) return 'N/A';
    if (typeof transporteur === 'string') return transporteur;
    if (typeof transporteur === 'object' && transporteur.nom) return transporteur.nom;
    return 'N/A';
};

const ouvrirModalConversion = () => {
    // Réinitialiser le formulaire
    Object.assign(formConversion, {
        bordereau_id: '',
        date_conversion: new Date().toISOString().split('T')[0],
        code_facture: '',
        date_facture: new Date().toISOString().split('T')[0],
        date_echeance: '',
        vendeur_id: '',
        vendeur_uuid: null,
        mode_paiement_id: '',
        mode_paiement_uuid: null,
        agence_id: '',
        agence_uuid: null,
        montant_ht: 0,
        montant_tva: 0,
        montant_ttc: 0,
        remise: 0,
        conditions_paiement: '',
        observations: '',
    });
    detailsBordereau.value = null;
    genererCodeFacture();
};

const genererCodeFacture = async () => {
    try {
        const response = await axiosInstance.get('/factures/generer-code');
        formConversion.code_facture = response.data.code;
    } catch (error) {
        console.error('Erreur lors de la génération du code:', error);
        formConversion.code_facture = 'FACT-' + Date.now();
    }
};

const chargerDetailsBordereau = async () => {
    if (!formConversion.bordereau_id) {
        detailsBordereau.value = null;
        return;
    }

    try {
        const response = await axiosInstance.get(`/bordereaux-livraison/${formConversion.bordereau_id}`);
        detailsBordereau.value = response.data;

        // Calculer les montants automatiquement
        calculerMontants();
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
    }
};

const calculerMontants = () => {
    if (!detailsBordereau.value) return;

    // Utiliser les montants globaux du bordereau au lieu de les calculer ligne par ligne
    // car les lignes peuvent avoir des montants TVA incorrects
    const montantHT = parseFloat(detailsBordereau.value.montant_ht || 0);
    const montantTVA = parseFloat(detailsBordereau.value.montant_tva || 0);
    const montantTTC = parseFloat(detailsBordereau.value.montant_ttc || 0);

    formConversion.montant_ht = montantHT;
    formConversion.montant_tva = montantTVA;
    formConversion.montant_ttc = montantTTC;
};

const convertirBordereau = async () => {
    try {
        // Convertir les montants en nombres
        const dataToSend = {
            ...formConversion,
            montant_ht: parseFloat(formConversion.montant_ht.toString()) || 0,
            montant_tva: parseFloat(formConversion.montant_tva.toString()) || 0,
            montant_ttc: parseFloat(formConversion.montant_ttc.toString()) || 0,
            remise: parseFloat(formConversion.remise.toString()) || 0,
        };

        window.$uuid?.resolveUuids(dataToSend, {
            vendeur: vendeurs.value,
            mode_paiement: modesPaiement.value,
            agence: agences.value,
        });

        const response = await axiosInstance.post('/conversions-bordereau-facture', dataToSend);

        if (response.data.success || response.data.facture_id) {
            const codeFacture = response.data.code_facture || 'N/A';
            afficherMessage('success', 'Conversion réussie', response.data.message || 'Bordereau converti avec succès.', `Facture créée : ${codeFacture}`);
            await chargerDonnees();
            fermerModalParametres();
        } else {
            afficherMessage('error', 'Conversion impossible', 'Erreur lors de la conversion.', response.data.message || 'Erreur inconnue');
        }
    } catch (error) {
        console.error('Erreur lors de la conversion:', error);
        const errorMsg = error.response?.data?.error || error.response?.data?.message || 'Erreur lors de la conversion';
        afficherMessage('error', 'Conversion impossible', errorMsg);
    }
};

const convertirBordereauDirect = async (bordereau: Bordereau) => {
    try {
        // Vérifier que le bordereau est valide
        if (!bordereau || !bordereau.id) {
            console.error('❌ Bordereau invalide:', bordereau);
            afficherMessage('warning', 'Bordereau invalide', 'Bordereau invalide. Veuillez réessayer.');
            return;
        }

        // Vérifier si on a au moins un vendeur et un mode de paiement
        if (vendeurs.value.length === 0) {
            afficherMessage('warning', 'Vendeur manquant', "Aucun vendeur disponible. Veuillez d'abord créer un vendeur.");
            return;
        }
        if (modesPaiement.value.length === 0) {
            afficherMessage('warning', 'Mode de paiement manquant', "Aucun mode de paiement disponible. Veuillez d'abord créer un mode de paiement.");
            return;
        }

        // Pré-remplir le formulaire avec les données du bordereau
        formConversion.bordereau_id = bordereau.id.toString();
        formConversion.date_conversion = new Date().toISOString().split('T')[0];
        formConversion.date_facture = new Date().toISOString().split('T')[0];

        // Calculer la date d'échéance (30 jours par défaut)
        const dateEcheance = new Date();
        dateEcheance.setDate(dateEcheance.getDate() + 30);
        formConversion.date_echeance = dateEcheance.toISOString().split('T')[0];

        // Utiliser l'agence par défaut du bordereau
        if (bordereau.agence_id) {
            formConversion.agence_id = bordereau.agence_id.toString();
        }

        // Définir des valeurs par défaut pour vendeur et mode de paiement
        if (!formConversion.vendeur_id && vendeurs.value.length > 0) {
            formConversion.vendeur_id = vendeurs.value[0].id.toString();
        }
        if (!formConversion.mode_paiement_id && modesPaiement.value.length > 0) {
            formConversion.mode_paiement_id = modesPaiement.value[0].id.toString();
        }

        // Charger les détails du bordereau
        await chargerDetailsBordereau();

        // Le code facture sera généré automatiquement à partir du code BL (BL -> FA)
        // Pas besoin de générer un nouveau code
        formConversion.code_facture = '';

        // Demander confirmation avant la conversion
        const codeFacture = bordereau.numero_bordereau.replace('BL', 'FA');
        const nomClient = typeof bordereau.client === 'object' && bordereau.client ? (bordereau.client as any).nom : bordereau.client || 'N/A';
        const confirmation = await demanderConfirmation({
            titre: 'Convertir le bordereau en facture',
            message: `Confirmer la conversion du bordereau ${bordereau.numero_bordereau} en facture ?`,
            details:
                `Bordereau : ${bordereau.numero_bordereau}\n` +
                `Facture à créer : ${codeFacture}\n` +
                `Client : ${nomClient}\n` +
                `Montant TTC : ${formatMontant(bordereau.montant_ttc || 0)} FCFA\n\n` +
                `Cette action est irréversible.`,
            libelleConfirmer: 'Convertir en facture',
            variante: 'primary',
        });

        if (!confirmation) {
            return;
        }

        // Conversion directe avec paramètres par défaut
        await convertirBordereau();

        // Fermer le modal des détails si ouvert
        if (showModalDetailsBordereau.value) {
            fermerModalDetailsBordereau();
        }

        // Recharger les données pour afficher la facture créée
        await chargerDonnees();
    } catch (error) {
        console.error('Erreur lors de la conversion directe:', error);
        afficherMessage('error', 'Conversion impossible', 'Erreur lors de la conversion du bordereau.');
    }
};

const ouvrirModalParametres = async (bordereau: Bordereau) => {
    try {
        loadingModal.value = true;
        bordereauSelectionne.value = bordereau;

        // Pré-remplir le formulaire avec les données du bordereau
        formConversion.bordereau_id = bordereau.id.toString();
        formConversion.date_conversion = new Date().toISOString().split('T')[0];
        formConversion.date_facture = new Date().toISOString().split('T')[0];
        formConversion.date_echeance = new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0]; // +30 jours

        // Utiliser l'agence par défaut du bordereau
        if (bordereau.agence_id) {
            formConversion.agence_id = bordereau.agence_id.toString();
        }

        // Charger les détails du bordereau
        await chargerDetailsBordereau();

        // S'assurer que les données de référence sont chargées
        await chargerDonneesReference();

        // Le code facture sera généré automatiquement à partir du code BL (BL -> FA)
        formConversion.code_facture = '';

        // Afficher le modal
        showModalParametres.value = true;
    } catch (error) {
        console.error("Erreur lors de l'ouverture du modal:", error);
        afficherMessage('error', 'Ouverture impossible', "Erreur lors de l'ouverture du modal.");
    } finally {
        loadingModal.value = false;
    }
};

const fermerModalParametres = () => {
    showModalParametres.value = false;
    bordereauSelectionne.value = null;
};

const fermerModalFacture = () => {
    showModalFacture.value = false;
    factureSelectionnee.value = null;
};

const fermerModalDetailsConversion = () => {
    showModalDetailsConversion.value = false;
    conversionSelectionnee.value = null;
};

const exporterConversion = async (conversion: any, format: 'pdf' | 'excel' = 'pdf') => {
    try {
        if (format === 'pdf') {
            // Export PDF
            window.open(getDownloadUrl(`/conversions-bordereau-facture/${conversion.id}/export-pdf`), '_blank');
        } else {
            // Export Excel
            const response = await axiosInstance.get(`/conversions-bordereau-facture/${conversion.id}/export-excel`, {
                responseType: 'blob',
            });

            // Créer un lien de téléchargement
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url; // Utiliser directement l'URL du blob, pas getDownloadUrl()
            link.setAttribute('download', `conversion_${conversion.bordereau}_${new Date().toISOString().split('T')[0]}.xlsx`);
            document.body.appendChild(link);
            link.click();
            link.remove();
        }
    } catch (error) {
        console.error("Erreur lors de l'export:", error);
        afficherMessage('error', 'Export impossible', "Erreur lors de l'export.");
    }
};

const marquerLivre = async (bordereau: Bordereau) => {
    const confirmation = await demanderConfirmation({
        titre: 'Marquer comme livré',
        message: `Voulez-vous marquer le bordereau ${bordereau.numero_bordereau} comme livré ?`,
        libelleConfirmer: 'Marquer comme livré',
        variante: 'success',
    });

    if (!confirmation) {
        return;
    }

    try {
        await axiosInstance.put(`/bordereaux-livraison/${bordereau.id}/marquer-livre`);
        afficherMessage('success', 'Bordereau livré', 'Bordereau marqué comme livré avec succès.');
        await chargerDonnees();
    } catch (err: any) {
        console.error('Erreur lors du marquage comme livré:', err);
        if (err.response?.data?.error) {
            afficherMessage('error', 'Mise à jour impossible', err.response.data.error);
        } else {
            afficherMessage('error', 'Mise à jour impossible', 'Erreur lors de la mise à jour du statut.');
        }
    }
};

const convertirAvecParametres = async () => {
    try {
        await convertirBordereau();
        fermerModalParametres();
    } catch (error) {
        console.error('Erreur lors de la conversion avec paramètres:', error);
        afficherMessage('error', 'Conversion impossible', 'Erreur lors de la conversion avec paramètres.');
    }
};

const previsualiserFacture = () => {
    afficherMessage('info', 'Prévisualisation', 'Prévisualisation en cours...');
};

const voirDetails = async (conversion: Conversion) => {
    try {
        showModalDetailsConversion.value = true;
        loadingConversion.value = true;

        // Essayer de charger les détails complets de la conversion
        try {
            const response = await axiosInstance.get(`/conversions-bordereau-facture/${conversion.id}`);
            conversionSelectionnee.value = response.data;
        } catch (apiError) {
            // Si l'API n'est pas disponible, utiliser les données déjà présentes
            conversionSelectionnee.value = conversion;
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des détails de conversion:', error);
        afficherMessage('error', 'Chargement impossible', 'Erreur lors du chargement des détails.');
        showModalDetailsConversion.value = false;
    } finally {
        loadingConversion.value = false;
    }
};

const voirDetailsBordereau = async (bordereau: Bordereau) => {
    try {
        showModalDetailsBordereau.value = true;
        loadingBordereau.value = true;

        // Essayer de charger les détails complets du bordereau
        try {
            const response = await axiosInstance.get(`/bordereaux-livraison/${bordereau.id}`);
            bordereauDetailsSelectionne.value = response.data;
        } catch (apiError) {
            // Si l'API n'est pas disponible, utiliser les données déjà présentes
            bordereauDetailsSelectionne.value = bordereau;
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des détails du bordereau:', error);
        afficherMessage('error', 'Chargement impossible', 'Erreur lors du chargement des détails.');
        showModalDetailsBordereau.value = false;
    } finally {
        loadingBordereau.value = false;
    }
};

const fermerModalDetailsBordereau = () => {
    showModalDetailsBordereau.value = false;
    bordereauDetailsSelectionne.value = null;
};

const exporterPDFBordereau = (bordereauId: number) => {
    try {
        window.open(getDownloadUrl(`/bordereaux-livraison/${bordereauId}/pdf`), '_blank');
    } catch (error) {
        console.error("Erreur lors de l'export PDF:", error);
        afficherMessage('error', 'Export impossible', "Erreur lors de l'export du PDF.");
    }
};

const voirFactureNormale = async (factureId: number) => {
    try {
        // Rediriger vers la page de visualisation de la facture normale
        // Ou ouvrir le PDF de la facture
        window.open(getDownloadUrl(`/api/new-factures/${factureId}/pdf`), '_blank');
    } catch (error) {
        console.error('Erreur lors de la visualisation de la facture:', error);
        afficherMessage('error', 'Ouverture impossible', 'Erreur lors de la visualisation de la facture.');
    }
};

const voirFacture = async (factureId: number) => {
    try {
        loadingFacture.value = true;
        showModalFacture.value = true;

        // Charger les détails de la facture
        const response = await axiosInstance.get(`/factures/${factureId}`);
        factureSelectionnee.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement de la facture:', error);
        afficherMessage('error', 'Chargement impossible', 'Erreur lors du chargement de la facture.');
        showModalFacture.value = false;
    } finally {
        loadingFacture.value = false;
    }
};

const imprimerFacture = async (item: any) => {
    // Déterminer l'ID de la facture à imprimer
    const factureId = item.facture_normale_id || item.facture_id;

    if (!factureId) {
        afficherMessage('warning', 'Facture introuvable', 'Aucune facture associée à cet élément.');
        return;
    }

    try {
        const response = await axiosInstance.get(`/api/new-factures/${factureId}/commentaire-impression`);
        commentaireFactureImpression.value = response.data.commentaire_impression || '';
    } catch (error) {
        console.error('Erreur lors du chargement de la note:', error);
        commentaireFactureImpression.value = '';
    }

    try {
        const res = await axiosInstance.get('/api/billing-formats');
        billingFormatsFacture.value = res.data.formats || [];
        const defaultF = billingFormatsFacture.value.find((f: { is_default: boolean }) => f.is_default);
        selectedFormatIdFacture.value = defaultF ? defaultF.id : (billingFormatsFacture.value[0]?.id ?? null);
    } catch (_) {
        billingFormatsFacture.value = [];
        selectedFormatIdFacture.value = null;
    }

    factureAImprimer.value = { ...item, id: factureId };
    showCommentaireFactureModal.value = true;
};

// Fonctions pour le modal de commentaire d'impression - Factures
const appliquerFormatageFacture = (type: string) => {
    if (!textareaFacture.value) return;

    const start = textareaFacture.value.selectionStart;
    const end = textareaFacture.value.selectionEnd;
    const selectedText = commentaireFactureImpression.value.substring(start, end);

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

    commentaireFactureImpression.value =
        commentaireFactureImpression.value.substring(0, start) + formattedText + commentaireFactureImpression.value.substring(end);

    // Repositionner le curseur après le texte formaté
    setTimeout(() => {
        if (textareaFacture.value) {
            textareaFacture.value.focus();
            textareaFacture.value.setSelectionRange(start + formattedText.length, start + formattedText.length);
        }
    }, 0);
};

const insererSautDeLigneFacture = () => {
    if (!textareaFacture.value) return;

    const start = textareaFacture.value.selectionStart;
    commentaireFactureImpression.value =
        commentaireFactureImpression.value.substring(0, start) + '<br>' + commentaireFactureImpression.value.substring(start);

    // Repositionner le curseur après le saut de ligne
    setTimeout(() => {
        if (textareaFacture.value) {
            textareaFacture.value.focus();
            textareaFacture.value.setSelectionRange(start + 4, start + 4); // 4 = longueur de '<br>'
        }
    }, 0);
};

const confirmerEtImprimerFacture = async () => {
    if (!factureAImprimer.value) return;

    try {
        await axiosInstance.put(`/api/new-factures/${factureAImprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireFactureImpression.value,
        });

        showCommentaireFactureModal.value = false;
        const base = getDownloadUrl(`/api/new-factures/${factureAImprimer.value.id}/pdf`);
        const url = selectedFormatIdFacture.value ? `${base}${base.includes('?') ? '&' : '?'}format_id=${selectedFormatIdFacture.value}` : base;
        window.open(url, '_blank');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde de la note:', error);
        afficherMessage('error', 'Sauvegarde impossible', 'Erreur lors de la sauvegarde de la note.');
    }
};

const imprimerFactureSansCommentaire = () => {
    if (!factureAImprimer.value) return;
    showCommentaireFactureModal.value = false;
    const base = getDownloadUrl(`/api/new-factures/${factureAImprimer.value.id}/pdf`);
    const url = selectedFormatIdFacture.value ? `${base}${base.includes('?') ? '&' : '?'}format_id=${selectedFormatIdFacture.value}` : base;
    window.open(url, '_blank');
};

const fermerModalCommentaireFacture = () => {
    showCommentaireFactureModal.value = false;
    commentaireFactureImpression.value = '';
    factureAImprimer.value = null;
};

const voirBordereau = (conversion: Conversion) => {};

// Recherche dynamique pour bordereaux
let searchTimerBordereaux: number | null = null;
const rechercheDynamiqueBordereaux = () => {
    paginationBordereaux.current_page = 1;

    if (searchTimerBordereaux) {
        clearTimeout(searchTimerBordereaux);
    }
    searchTimerBordereaux = setTimeout(() => {
        chargerBordereaux();
    }, 300);
};

// Recherche dynamique pour conversions
let searchTimerConversions: number | null = null;
const rechercheDynamiqueConversions = () => {
    paginationConversions.current_page = 1;

    if (searchTimerConversions) {
        clearTimeout(searchTimerConversions);
    }
    searchTimerConversions = setTimeout(() => {
        chargerConversions();
    }, 300);
};

const chargerDonneesReference = async () => {
    const [vendeursRes, modesRes, agencesRes] = await Promise.allSettled([
        axiosInstance.get('/vendeurs'),
        axiosInstance.get('/mode-paiements'),
        axiosInstance.get('/agences'),
    ]);

    if (vendeursRes.status === 'fulfilled') {
        vendeurs.value = vendeursRes.value.data;
    }
    if (modesRes.status === 'fulfilled') {
        modesPaiement.value = modesRes.value.data;
    }
    if (agencesRes.status === 'fulfilled') {
        agences.value = agencesRes.value.data;
    }

    [vendeursRes, modesRes, agencesRes].forEach((resultat) => {
        if (resultat.status === 'rejected') {
            console.error('Erreur lors du chargement des données de référence:', resultat.reason);
        }
    });
};

// Charger les bordereaux disponibles
let derniereRequeteBordereaux = 0;

const chargerBordereaux = async () => {
    const identifiantRequete = ++derniereRequeteBordereaux;

    try {
        const params = {
            recherche: filtresBordereaux.recherche,
            // Par défaut "livre" qui inclut maintenant aussi "en_preparation" dans le backend
            statut_bordereau: filtresBordereaux.statut_bordereau || 'livre',
            date_debut: filtresBordereaux.date_debut,
            date_fin: filtresBordereaux.date_fin,
            agence_id: filtresBordereaux.agence_id,
            agence_uuid: filtresBordereaux.agence_uuid ?? null,
            paginate: 1,
            page: paginationBordereaux.current_page,
            per_page: paginationBordereaux.per_page,
        };

        const bordereauxRes = await axiosInstance.get('/bordereaux-livraison', { params });

        if (identifiantRequete !== derniereRequeteBordereaux) {
            return;
        }

        const payload = bordereauxRes.data;

        if (Array.isArray(payload)) {
            bordereaux.value = payload;
            Object.assign(paginationBordereaux, {
                current_page: 1,
                last_page: 1,
                total: payload.length,
                from: payload.length > 0 ? 1 : null,
                to: payload.length > 0 ? payload.length : null,
            });
        } else {
            bordereaux.value = Array.isArray(payload?.data) ? payload.data : [];
            Object.assign(paginationBordereaux, {
                current_page: payload?.current_page ?? 1,
                last_page: payload?.last_page ?? 1,
                total: payload?.total ?? 0,
                from: payload?.from ?? null,
                to: payload?.to ?? null,
            });
        }
    } catch (error) {
        if (identifiantRequete !== derniereRequeteBordereaux) {
            return;
        }
        console.error('Erreur lors du chargement des bordereaux:', error);
        bordereaux.value = [];
    }
};

// Charger les conversions
let derniereRequeteConversions = 0;

const chargerConversions = async () => {
    const identifiantRequete = ++derniereRequeteConversions;

    try {
        const params = {
            recherche: filtresConversions.recherche,
            statut: filtresConversions.statut,
            date_debut: filtresConversions.date_debut,
            date_fin: filtresConversions.date_fin,
            agence_id: filtresConversions.agence_id,
            agence_uuid: filtresConversions.agence_uuid ?? null,
            paginate: 1,
            page: paginationConversions.current_page,
            per_page: paginationConversions.per_page,
        };

        const conversionsRes = await axiosInstance.get('/conversions-bordereau-facture', { params });

        if (identifiantRequete !== derniereRequeteConversions) {
            return;
        }

        const payload = conversionsRes.data;

        // Gérer à la fois les réponses paginées et les tableaux simples
        if (Array.isArray(payload)) {
            conversions.value = payload;
            Object.assign(paginationConversions, {
                current_page: 1,
                last_page: 1,
                total: payload.length,
                from: payload.length > 0 ? 1 : null,
                to: payload.length > 0 ? payload.length : null,
            });
        } else if (Array.isArray(payload?.data)) {
            conversions.value = payload.data;
            Object.assign(paginationConversions, {
                current_page: payload.current_page ?? 1,
                last_page: payload.last_page ?? 1,
                total: payload.total ?? 0,
                from: payload.from ?? null,
                to: payload.to ?? null,
            });
        } else {
            conversions.value = [];
        }
    } catch (error) {
        if (identifiantRequete !== derniereRequeteConversions) {
            return;
        }
        console.error('Erreur lors du chargement des conversions:', error);
        conversions.value = [];
    }
};

const pagePrecedenteBordereaux = () => {
    if (paginationBordereaux.current_page > 1) {
        paginationBordereaux.current_page--;
        chargerBordereaux();
    }
};

const pageSuivanteBordereaux = () => {
    if (paginationBordereaux.current_page < paginationBordereaux.last_page) {
        paginationBordereaux.current_page++;
        chargerBordereaux();
    }
};

const pagePrecedenteConversions = () => {
    if (paginationConversions.current_page > 1) {
        paginationConversions.current_page--;
        chargerConversions();
    }
};

const pageSuivanteConversions = () => {
    if (paginationConversions.current_page < paginationConversions.last_page) {
        paginationConversions.current_page++;
        chargerConversions();
    }
};

// Charger toutes les données
const chargerStatistiques = async () => {
    try {
        const params = {
            agence_id: filtresConversions.agence_id || filtresBordereaux.agence_id,
            agence_uuid: (filtresConversions.agence_uuid || filtresBordereaux.agence_uuid) ?? null,
        };

        const statsRes = await axiosInstance.get('/conversions-bordereau-facture/statistiques', { params });
        Object.assign(stats, statsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
};

const chargerDonnees = async () => {
    try {
        paginationBordereaux.current_page = 1;
        paginationConversions.current_page = 1;

        // Les quatre appels sont indépendants : les lancer en parallèle
        await Promise.all([chargerBordereaux(), chargerDonneesReference(), chargerConversions(), chargerStatistiques()]);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

// Chargement initial
// Fonctions pour l'impression de la liste des bordereaux disponibles
const ouvrirModalNoteListeBordereaux = () => {
    noteListeBordereaux.value = '';
    showNoteListeBordereaux.value = true;
};

const fermerModalNoteListeBordereaux = () => {
    showNoteListeBordereaux.value = false;
    noteListeBordereaux.value = '';
};

const imprimerListeBordereauxAvecNote = () => {
    showNoteListeBordereaux.value = false;
    genererPDFListeBordereaux(noteListeBordereaux.value);
};

const imprimerListeBordereauxSansNote = () => {
    showNoteListeBordereaux.value = false;
    genererPDFListeBordereaux();
};

const genererPDFListeBordereaux = (note: string | null = null) => {
    const params = new URLSearchParams();

    Object.keys(filtresBordereaux).forEach((key) => {
        const value = filtresBordereaux[key as keyof typeof filtresBordereaux];
        if (value) {
            params.append(key, String(value));
        }
    });

    if (note) {
        params.append('note', note);
    }

    const url = getDownloadUrl(`/conversions-bordereau-facture/bordereaux/pdf?${params.toString()}`);
    window.open(url, '_blank');
};

// Fonctions pour l'impression de la liste de l'historique des conversions
const ouvrirModalNoteListeConversions = () => {
    noteListeConversions.value = '';
    showNoteListeConversions.value = true;
};

const fermerModalNoteListeConversions = () => {
    showNoteListeConversions.value = false;
    noteListeConversions.value = '';
};

const imprimerListeConversionsAvecNote = () => {
    showNoteListeConversions.value = false;
    genererPDFListeConversions(noteListeConversions.value);
};

const imprimerListeConversionsSansNote = () => {
    showNoteListeConversions.value = false;
    genererPDFListeConversions();
};

const genererPDFListeConversions = (note: string | null = null) => {
    const params = new URLSearchParams();

    Object.keys(filtresConversions).forEach((key) => {
        const value = filtresConversions[key as keyof typeof filtresConversions];
        if (value) {
            params.append(key, String(value));
        }
    });

    if (note) {
        params.append('note', note);
    }

    const url = getDownloadUrl(`/conversions-bordereau-facture/liste/pdf?${params.toString()}`);
    window.open(url, '_blank');
};

useDataRefresh(
    [
        'bordereaux',
        'livraisons',
        'factures',
        'clients',
        'stock',
        'articles',
        'vendeurs',
        'modes-paiement',
        'agences',
        'conditionnements',
        'comptabilite',
    ],
    async () => {
        await chargerDonnees();
    },
);

onMounted(async () => {
    await chargerDonnees();
});

watch(
    () => filtresBordereaux.agence_id,
    (agenceId) => {
        if (filtresConversions.agence_id !== agenceId) {
            filtresConversions.agence_id = agenceId;
        }
    },
);

watch(
    () => filtresConversions.agence_id,
    (agenceId) => {
        if (filtresBordereaux.agence_id !== agenceId) {
            filtresBordereaux.agence_id = agenceId;
        }
    },
);

// Watchers pour rendre les filtres automatiques
// Seuls les champs réellement utilisés par chaque liste déclenchent un rechargement.
watch(
    () => [
        filtresBordereaux.recherche,
        filtresBordereaux.statut_bordereau,
        filtresBordereaux.date_debut,
        filtresBordereaux.date_fin,
        filtresBordereaux.agence_id,
    ],
    () => {
        rechercheDynamiqueBordereaux();
    },
);

watch(
    () => [
        filtresConversions.recherche,
        filtresConversions.statut,
        filtresConversions.date_debut,
        filtresConversions.date_fin,
        filtresConversions.agence_id,
    ],
    () => {
        rechercheDynamiqueConversions();
    },
);

// Les statistiques ne dépendent que de l'agence : un seul appel, débouncé,
// au lieu d'un appel à chaque frappe dans les filtres.
let statsTimer: number | null = null;
const rechercheDynamiqueStatistiques = () => {
    if (statsTimer) {
        clearTimeout(statsTimer);
    }
    statsTimer = setTimeout(() => {
        chargerStatistiques();
    }, 300);
};

watch(
    () => [filtresBordereaux.agence_id, filtresConversions.agence_id],
    () => rechercheDynamiqueStatistiques(),
);
</script>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}
</style>
