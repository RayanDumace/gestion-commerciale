<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-slate-50 p-3 sm:p-6">
        <!-- En-tête -->
        <div
            class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="flex items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 text-2xl text-white shadow-sm"
                >
                    🚚
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Gestion des livraisons</h1>
                    <p class="mt-0.5 text-sm text-slate-500">Bordereaux, expéditions et suivi logistique</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                    {{ stats.total_bordereaux }} bordereau{{ stats.total_bordereaux > 1 ? 'x' : '' }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1.5 text-sky-700 ring-1 ring-sky-100 ring-inset">
                    <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                    {{ stats.livraisons_en_preparation || 0 }} en préparation
                </span>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1.5 text-indigo-700 ring-1 ring-indigo-100 ring-inset"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                    {{ stats.livraisons_assignees || 0 }} affectée{{ (stats.livraisons_assignees || 0) > 1 ? 's' : '' }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-amber-700 ring-1 ring-amber-100 ring-inset">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    {{ stats.livraisons_en_cours || 0 }} en cours
                </span>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-emerald-700 ring-1 ring-emerald-100 ring-inset"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ stats.livraisons_terminees || 0 }} terminée{{ stats.livraisons_terminees > 1 ? 's' : '' }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 text-rose-700 ring-1 ring-rose-100 ring-inset">
                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                    {{ stats.livraisons_annulees || 0 }} annulée{{ (stats.livraisons_annulees || 0) > 1 ? 's' : '' }}
                </span>
            </div>
        </div>

        <!-- Onglets + statistiques -->
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <nav class="grid grid-cols-1 gap-1.5 rounded-xl bg-slate-100/80 p-1.5 sm:grid-cols-3">
                <button
                    @click="changerOnglet('bordereaux')"
                    :class="[
                        'flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition-all',
                        ongletActif === 'bordereaux'
                            ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200'
                            : 'text-slate-500 hover:text-slate-800',
                    ]"
                >
                    <span aria-hidden="true">📋</span>
                    <span>Bordereaux</span>
                    <span
                        :class="[
                            'rounded-full px-2 py-0.5 text-[11px] font-bold',
                            ongletActif === 'bordereaux' ? 'bg-blue-50 text-blue-700' : 'bg-slate-200 text-slate-600',
                        ]"
                        >{{ stats.total_bordereaux }}</span
                    >
                </button>
                <button
                    @click="changerOnglet('livraisons')"
                    :class="[
                        'flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition-all',
                        ongletActif === 'livraisons'
                            ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200'
                            : 'text-slate-500 hover:text-slate-800',
                    ]"
                >
                    <span aria-hidden="true">🚚</span>
                    <span>Livraisons</span>
                    <span
                        :class="[
                            'rounded-full px-2 py-0.5 text-[11px] font-bold',
                            ongletActif === 'livraisons' ? 'bg-blue-50 text-blue-700' : 'bg-slate-200 text-slate-600',
                        ]"
                        >{{ stats.total_livraisons || 0 }}</span
                    >
                </button>
                <button
                    @click="changerOnglet('tournees')"
                    :class="[
                        'flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition-all',
                        ongletActif === 'tournees'
                            ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200'
                            : 'text-slate-500 hover:text-slate-800',
                    ]"
                >
                    <span aria-hidden="true">🧭</span>
                    <span>Tournées</span>
                    <span
                        :class="[
                            'rounded-full px-2 py-0.5 text-[11px] font-bold',
                            ongletActif === 'tournees' ? 'bg-blue-50 text-blue-700' : 'bg-slate-200 text-slate-600',
                        ]"
                        >{{ statsTournees.total_tournees || 0 }}</span
                    >
                </button>
            </nav>

            <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Total bordereaux</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-sm">📋</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.total_bordereaux }}</div>
                </div>
                <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/60 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase">Prêts à livrer</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-sm">✅</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-emerald-800 tabular-nums">{{ stats.bordereaux_valides }}</div>
                </div>
                <div class="rounded-xl border border-sky-200/70 bg-sky-50/60 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold tracking-wide text-sky-700 uppercase">En préparation</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sm">📝</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-sky-800 tabular-nums">{{ stats.livraisons_en_preparation || 0 }}</div>
                </div>
                <div class="rounded-xl border border-indigo-200/70 bg-indigo-50/60 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold tracking-wide text-indigo-700 uppercase">Affectées</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm">📌</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-indigo-800 tabular-nums">{{ stats.livraisons_assignees || 0 }}</div>
                </div>
                <div class="rounded-xl border border-amber-200/70 bg-amber-50/60 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold tracking-wide text-amber-700 uppercase">En cours</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-sm">🚚</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-amber-800 tabular-nums">{{ stats.livraisons_en_cours || 0 }}</div>
                </div>
                <div class="rounded-xl border border-violet-200/70 bg-violet-50/60 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold tracking-wide text-violet-700 uppercase">Terminées</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-sm">🏁</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-violet-800 tabular-nums">{{ stats.livraisons_terminees || 0 }}</div>
                </div>
                <div class="rounded-xl border border-rose-200/70 bg-rose-50/60 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold tracking-wide text-rose-700 uppercase">Annulées</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-sm">🚫</span>
                    </div>
                    <div class="mt-2 text-2xl font-bold text-rose-800 tabular-nums">{{ stats.livraisons_annulees || 0 }}</div>
                </div>
            </div>
        </div>

        <!-- Contenu des onglets -->
        <div v-if="ongletActif === 'bordereaux'">
            <!-- Interface Bordereaux -->
            <div class="space-y-6">
                <div
                    class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-xl text-white shadow-sm">📋</div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Bordereaux de livraison</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Créez un bordereau ou consultez l'historique.</p>
                        </div>
                    </div>
                    <button
                        @click="ouvrirModalBordereau()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700"
                    >
                        <span class="text-base leading-none">＋</span>
                        <span>Nouveau bordereau</span>
                    </button>
                </div>

                <!-- Modal de création de bordereau -->
                <div v-if="afficherFormulaireBordereau" class="fixed inset-0 z-[70] overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6">
                    <div class="mx-auto my-4 w-full max-w-6xl rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5 sm:my-8">
                        <div
                            class="sticky top-0 z-20 flex flex-col gap-3 rounded-t-3xl border-b border-slate-100 bg-white/95 px-5 py-4 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6"
                        >
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-lg text-white shadow-sm">
                                    📋
                                </span>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-lg font-bold text-slate-900">Nouveau bordereau</h3>
                                        <span
                                            class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-amber-100"
                                        >
                                            Brouillon
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-sm text-slate-500">
                                        Sélectionnez un document de référence, puis composez les articles à livrer.
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="fermerFormulaireBordereau"
                                class="inline-flex h-10 w-10 shrink-0 items-center justify-center self-start rounded-xl border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700"
                                title="Fermer"
                                aria-label="Fermer"
                            >
                                ✕
                            </button>
                        </div>

                        <form @submit.prevent="creerBordereau" class="space-y-6 p-5 sm:p-6">
                            <!-- Informations de base -->
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                        >1</span
                                    >
                                    <h4 class="text-sm font-semibold text-slate-900">Informations générales</h4>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Date bordereau <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="date" v-model="formBordereau.date_bordereau" class="input" required />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Document de référence <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <input
                                                type="text"
                                                v-model="rechercheFacture"
                                                @input="rechercherFactures"
                                                @blur="fermerSuggestions"
                                                class="input pr-10"
                                                placeholder="Rechercher un document…"
                                                autocomplete="off"
                                                required
                                            />

                                            <!-- Suggestions de documents -->
                                            <div
                                                v-if="afficherSuggestions && suggestionsFactures.length > 0"
                                                class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"
                                            >
                                                <div
                                                    v-for="doc in suggestionsFactures"
                                                    :key="doc.id"
                                                    @mousedown="
                                                        doc.type_document === 'bon_commande' &&
                                                        (doc.statut === 'en_attente' || doc.statut === 'brouillon')
                                                            ? null
                                                            : selectionnerFacture(doc)
                                                    "
                                                    :class="[
                                                        'border-b border-slate-100 px-4 py-2 last:border-b-0',
                                                        doc.type_document === 'bon_commande' &&
                                                        (doc.statut === 'en_attente' || doc.statut === 'brouillon')
                                                            ? 'cursor-not-allowed opacity-70'
                                                            : 'cursor-pointer hover:bg-slate-50',
                                                        doc.bordereau_existant
                                                            ? 'bg-rose-50'
                                                            : doc.type_document === 'bon_commande' &&
                                                                (doc.statut === 'en_attente' || doc.statut === 'brouillon')
                                                              ? 'bg-slate-50'
                                                              : 'bg-white',
                                                    ]"
                                                >
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            :class="[
                                                                'font-medium',
                                                                doc.bordereau_existant
                                                                    ? 'text-rose-700'
                                                                    : doc.type_document === 'bon_commande' &&
                                                                        (doc.statut === 'en_attente' || doc.statut === 'brouillon')
                                                                      ? 'text-slate-700'
                                                                      : 'text-blue-700',
                                                            ]"
                                                            >{{ doc.code_facture }}</span
                                                        >
                                                        <span
                                                            v-if="doc.type_document === 'facture_vente_directe'"
                                                            class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 ring-inset"
                                                            >FVD</span
                                                        >
                                                        <span
                                                            v-else-if="doc.type_document === 'facture'"
                                                            class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-blue-200 ring-inset"
                                                            >FA</span
                                                        >
                                                        <span
                                                            v-else-if="doc.type_document === 'bon_commande'"
                                                            :class="[
                                                                'rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset',
                                                                doc.statut === 'en_attente' || doc.statut === 'brouillon'
                                                                    ? 'bg-slate-100 text-slate-600 ring-slate-200'
                                                                    : 'bg-violet-50 text-violet-700 ring-violet-200',
                                                            ]"
                                                            >BC</span
                                                        >
                                                        <span
                                                            v-if="doc.bordereau_existant"
                                                            class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-rose-200 ring-inset"
                                                        >
                                                            Bon existant
                                                        </span>
                                                        <span
                                                            v-else-if="
                                                                doc.type_document === 'bon_commande' &&
                                                                (doc.statut === 'en_attente' || doc.statut === 'brouillon')
                                                            "
                                                            class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 ring-inset"
                                                        >
                                                            {{ doc.statut === 'brouillon' ? 'Brouillon' : 'En attente' }} — à confirmer
                                                        </span>
                                                    </div>
                                                    <div
                                                        :class="[
                                                            'text-sm',
                                                            doc.bordereau_existant
                                                                ? 'text-rose-500'
                                                                : doc.type_document === 'bon_commande' &&
                                                                    (doc.statut === 'en_attente' || doc.statut === 'brouillon')
                                                                  ? 'text-slate-600'
                                                                  : 'text-slate-500',
                                                        ]"
                                                    >
                                                        Client : {{ doc.client?.nom || doc.acheteur }}
                                                    </div>
                                                    <div
                                                        :class="[
                                                            'text-sm',
                                                            doc.bordereau_existant
                                                                ? 'text-rose-600'
                                                                : doc.type_document === 'bon_commande' &&
                                                                    (doc.statut === 'en_attente' || doc.statut === 'brouillon')
                                                                  ? 'text-slate-600'
                                                                  : 'text-slate-600',
                                                        ]"
                                                    >
                                                        {{ formaterPrix(doc.total_ttc || doc.montant_ttc) }} FCFA
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Message si aucun résultat -->
                                            <div
                                                v-if="afficherSuggestions && rechercheFacture.length >= 1 && suggestionsFactures.length === 0"
                                                class="absolute z-50 mt-1 w-full rounded-xl border border-slate-200 bg-white p-4 shadow-lg"
                                            >
                                                <p class="text-center text-sm text-slate-500">Aucun document trouvé</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Client</label>
                                        <input type="text" v-model="formBordereau.client_nom" class="input bg-slate-100" readonly />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Agence</label>
                                        <input type="text" v-model="formBordereau.agence_nom" class="input bg-slate-100" readonly />
                                    </div>
                                </div>
                            </div>

                            <!-- Informations de livraison -->
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                        >2</span
                                    >
                                    <h4 class="text-sm font-semibold text-slate-900">Informations de livraison</h4>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase"
                                            >Numéro bordereau</label
                                        >
                                        <input type="text" v-model="formBordereau.numero_bordereau" class="input bg-slate-100" readonly />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Adresse de livraison <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            v-model="formBordereau.adresse_livraison"
                                            class="input"
                                            placeholder="Adresse complète…"
                                            required
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Contact livraison <span class="font-normal text-slate-400 normal-case">(optionnel)</span>
                                        </label>
                                        <input type="text" v-model="formBordereau.contact_livraison" class="input" placeholder="Nom et téléphone…" />
                                    </div>
                                </div>
                            </div>

                            <!-- Articles du bordereau -->
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                            >3</span
                                        >
                                        <h4 class="text-sm font-semibold text-slate-900">
                                            Articles du bordereau <span class="text-rose-500">*</span>
                                        </h4>
                                    </div>
                                    <button
                                        type="button"
                                        @click="ajouterLigne"
                                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-blue-700"
                                    >
                                        ＋ Ajouter un article
                                    </button>
                                </div>

                                <div v-if="formBordereau.lignes.length === 0" class="px-4 py-10 text-center">
                                    <p class="text-sm font-medium text-slate-600">Aucun article ajouté</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Sélectionnez un document de référence ou ajoutez une ligne manuellement.
                                    </p>
                                </div>

                                <div
                                    v-for="(ligne, index) in formBordereau.lignes"
                                    :key="index"
                                    class="grid grid-cols-1 items-end gap-4 border-b border-slate-100 px-4 py-4 transition-colors last:border-b-0 hover:bg-slate-50/70 md:grid-cols-12"
                                >
                                    <!-- Recherche d'article -->
                                    <div class="relative md:col-span-7">
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Article</label>
                                        <input
                                            v-model="ligne.designation"
                                            @input="chercherArticles(ligne.designation, ligne)"
                                            @blur="masquerSuggestions(ligne)"
                                            @focus="chercherArticles(ligne.designation, ligne)"
                                            placeholder="Nom de l'article"
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                        />
                                        <ul
                                            v-if="ligne.suggestions?.length"
                                            class="absolute z-10 mt-1 max-h-48 w-full overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-lg"
                                        >
                                            <li
                                                v-for="s in ligne.suggestions"
                                                :key="s.id"
                                                @click="choisirArticle(index, s)"
                                                :class="[
                                                    'cursor-pointer px-3 py-2',
                                                    s.stock > 0 ? 'hover:bg-slate-50' : 'opacity-60 hover:bg-rose-50',
                                                ]"
                                            >
                                                <div class="flex items-center justify-between gap-3">
                                                    <span class="text-slate-700">{{ s.designation }}</span>
                                                    <span :class="['text-xs', s.stock > 0 ? 'text-slate-500' : 'font-semibold text-rose-600']">
                                                        Stock : {{ displayNumber(s.stock || 0) }}
                                                        <span v-if="s.stock <= 0" class="ml-1">(rupture)</span>
                                                    </span>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="md:col-span-4">
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase"
                                            >Quantité à livrer</label
                                        >
                                        <div class="flex items-center gap-2">
                                            <input
                                                v-model.number="ligne.quantite"
                                                type="number"
                                                min="1"
                                                :max="nombreStock(ligne.stock_disponible) ?? 1"
                                                :class="[
                                                    'w-full flex-1 rounded-lg border px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-blue-100 focus:outline-none',
                                                    quantiteDepasseStock(ligne)
                                                        ? 'border-rose-400 bg-rose-50'
                                                        : 'border-slate-300 focus:border-blue-500',
                                                ]"
                                                @input="
                                                    calculerMontantLigne(ligne);
                                                    calculerTotaux();
                                                "
                                            />
                                            <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold whitespace-nowrap text-slate-700">
                                                {{ libelleUniteLigne(ligne) }}
                                            </span>
                                        </div>
                                        <div v-if="ligne.stock_disponible !== undefined" class="mt-1 text-[11px]">
                                            <span :class="quantiteDepasseStock(ligne) ? 'font-semibold text-rose-600' : 'text-slate-500'">
                                                Stock : {{ libelleStockConditionne(ligne) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-center md:col-span-1">
                                        <button
                                            type="button"
                                            @click="supprimerLigne(index)"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-rose-600 transition-colors hover:bg-rose-50"
                                            title="Supprimer la ligne"
                                        >
                                            🗑️
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Total du bordereau -->
                            <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                                    <div>
                                        <p class="text-[11px] font-semibold tracking-wide text-blue-700 uppercase">Total articles à livrer</p>
                                        <p class="mt-1 text-2xl font-bold text-blue-900 tabular-nums">{{ formaterTotalArticles() }}</p>
                                    </div>
                                    <div
                                        v-if="(formBordereau.total_packs || 0) > 0 && (formBordereau.total_pieces || 0) > 0"
                                        class="text-xs text-slate-600"
                                    >
                                        Détail : {{ (formBordereau.total_packs || 0).toFixed(0) }}
                                        {{ libelleUnitePack(formBordereau.lignes || []) }}
                                        et {{ (formBordereau.total_pieces || 0).toFixed(0) }}
                                        {{ libelleUniteBase(formBordereau.lignes || []) }}
                                    </div>
                                </div>
                            </div>

                            <!-- Informations logistiques -->
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                        >4</span
                                    >
                                    <h4 class="text-sm font-semibold text-slate-900">Logistique</h4>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Transporteur <span class="font-normal text-slate-400 normal-case">(optionnel)</span>
                                        </label>
                                        <select v-model="formBordereau.transporteur_id" class="input">
                                            <option value="">Sélectionner un transporteur</option>
                                            <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.id">
                                                {{ transporteur.nom }}
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Date de livraison prévue <span class="font-normal text-slate-400 normal-case">(optionnel)</span>
                                        </label>
                                        <input type="date" v-model="formBordereau.date_livraison_prevue" class="input" />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Heure de livraison <span class="font-normal text-slate-400 normal-case">(optionnel)</span>
                                        </label>
                                        <input type="time" v-model="formBordereau.heure_livraison" class="input" />
                                    </div>
                                </div>
                            </div>

                            <!-- Observations -->
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                                <label class="mb-2 block text-[11px] font-semibold tracking-wide text-amber-700 uppercase">Observations</label>
                                <textarea
                                    v-model="formBordereau.observations"
                                    class="input"
                                    rows="3"
                                    placeholder="Instructions spéciales, accès, horaires…"
                                ></textarea>
                            </div>

                            <!-- Boutons d'action -->
                            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
                                <button
                                    type="button"
                                    @click="fermerFormulaireBordereau"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                                >
                                    <span class="text-base leading-none">✕</span>
                                    Fermer
                                </button>
                                <button
                                    type="button"
                                    @click="previsualiserBordereau"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                                >
                                    Prévisualiser
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700"
                                >
                                    Créer le bordereau
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Liste des bordereaux -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100"
                            >
                                📋
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold text-slate-900">Bordereaux récents</h3>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                        {{ paginationBordereaux.total }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">Recherchez, filtrez et gérez vos bordereaux.</p>
                            </div>
                        </div>
                        <button
                            @click="ouvrirModalNoteListeBordereaux"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            🖨️ Imprimer la liste
                        </button>
                    </div>

                    <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <!-- Filtres rapides -->
                        <div class="mb-3 flex flex-wrap items-center gap-1.5">
                            <button
                                v-for="option in [
                                    { value: '', label: 'Tous' },
                                    { value: 'brouillon', label: 'Brouillons' },
                                    { value: 'en_attente', label: 'En attente' },
                                    { value: 'valide', label: 'Validés' },
                                    { value: 'converti', label: 'Convertis' },
                                    { value: 'annule', label: 'Annulés' },
                                ]"
                                :key="option.value"
                                type="button"
                                @click="filtresBordereaux.statut = option.value"
                                :class="[
                                    'rounded-full px-3 py-1.5 text-xs font-semibold transition-colors',
                                    filtresBordereaux.statut === option.value
                                        ? 'bg-blue-600 text-white shadow-sm'
                                        : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100',
                                ]"
                            >
                                {{ option.label }}
                            </button>
                        </div>
                        <!-- Filtres -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Recherche</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">🔍</span>
                                    <input
                                        type="text"
                                        v-model="filtresBordereaux.recherche"
                                        @input="rechercheDynamiqueBordereaux"
                                        class="input pl-9"
                                        placeholder="Numéro, client…"
                                    />
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Statut</label>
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
                                <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Type de document</label>
                                <select v-model="filtresBordereaux.type_document" class="input">
                                    <option value="">Tous les types</option>
                                    <option value="bon_commande">Bon de Commande</option>
                                    <option value="facture_vente_directe">Facture Vente Directe</option>
                                    <option value="facture_normale">Facture Normale</option>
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
                        </div>
                    </div>

                    <!-- Tableau des bordereaux -->
                    <div class="w-full overflow-x-auto" :class="{ 'min-h-96': bordereaux.length > 0 && bordereaux.length <= 3 }">
                        <table class="min-w-full text-left text-sm">
                            <thead class="border-b border-slate-100 bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th class="px-5 py-3 font-semibold">Bordereau</th>
                                    <th class="px-4 py-3 font-semibold">Client</th>
                                    <th class="hidden px-4 py-3 font-semibold sm:table-cell">Articles</th>
                                    <th class="px-4 py-3 font-semibold">Statut</th>
                                    <th class="hidden px-4 py-3 font-semibold lg:table-cell">Créé par</th>
                                    <th class="px-5 py-3 text-right font-semibold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-if="chargementBordereaux">
                                    <td colspan="6" class="px-4 py-10 text-center">
                                        <div class="flex items-center justify-center gap-3 text-sm font-medium text-slate-500">
                                            <span class="h-5 w-5 animate-spin rounded-full border-2 border-blue-600 border-t-transparent"></span>
                                            Chargement des bordereaux…
                                        </div>
                                    </td>
                                </tr>
                                <tr v-else-if="bordereaux.length === 0">
                                    <td colspan="6" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center gap-3">
                                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-3xl">📋</span>
                                            <p class="text-base font-semibold text-slate-700">Aucun bordereau trouvé</p>
                                            <p class="text-sm text-slate-500">Modifiez vos filtres ou créez un nouveau bordereau.</p>
                                        </div>
                                    </td>
                                </tr>
                                <tr
                                    v-for="bordereau in bordereaux"
                                    :key="bordereau.id"
                                    :class="[
                                        'transition-colors',
                                        bordereau.statut === 'annule' || bordereau.statut === 'annulé'
                                            ? 'bg-rose-50/40 hover:bg-rose-50'
                                            : 'hover:bg-slate-50/80',
                                    ]"
                                >
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span
                                                :class="[
                                                    'font-semibold break-all',
                                                    bordereau.statut === 'annule' || bordereau.statut === 'annulé'
                                                        ? 'text-rose-700'
                                                        : 'text-slate-900',
                                                ]"
                                            >
                                                {{ bordereau.numero_bordereau }}
                                            </span>
                                            <!-- Badge type de document -->
                                            <span
                                                v-if="bordereau.type_document === 'facture_vente_directe'"
                                                class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 ring-inset"
                                                title="Bordereau créé depuis une Facture Vente Directe"
                                            >
                                                FVD
                                            </span>
                                            <span
                                                v-else-if="bordereau.type_document === 'bon_commande'"
                                                class="rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700 ring-1 ring-violet-200 ring-inset"
                                                title="Bordereau créé depuis un Bon de Commande"
                                            >
                                                BC
                                            </span>
                                            <span
                                                v-else-if="bordereau.type_document === 'facture_normale'"
                                                class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-blue-200 ring-inset"
                                                title="Bordereau créé depuis une Facture Normale"
                                            >
                                                FA
                                            </span>
                                        </div>
                                        <div class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                                            📅 {{ formaterDate(bordereau.date_bordereau) }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div
                                            :class="[
                                                'font-medium break-words',
                                                bordereau.statut === 'annule' || bordereau.statut === 'annulé' ? 'text-rose-700' : 'text-slate-800',
                                            ]"
                                        >
                                            {{ bordereau.client }}
                                        </div>
                                    </td>
                                    <td class="hidden px-4 py-3.5 align-top sm:table-cell">
                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold',
                                                bordereau.statut === 'annule' || bordereau.statut === 'annulé'
                                                    ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 ring-inset'
                                                    : 'bg-slate-100 text-slate-600',
                                            ]"
                                        >
                                            {{ bordereau.nombre_articles }} article{{ bordereau.nombre_articles > 1 ? 's' : '' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="flex flex-col gap-1.5">
                                            <span
                                                :class="getStatutClass(bordereau.statut)"
                                                class="inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
                                                {{ getStatutLabel(bordereau.statut) }}
                                            </span>
                                            <span
                                                v-if="bordereau.action_par && bordereau.action_label"
                                                :class="[
                                                    'text-[11px] italic',
                                                    bordereau.statut === 'annule' || bordereau.statut === 'annulé'
                                                        ? 'text-rose-400'
                                                        : 'text-slate-400',
                                                ]"
                                            >
                                                {{ bordereau.action_label }} : {{ bordereau.action_par }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="hidden px-4 py-3.5 align-top lg:table-cell">
                                        <div
                                            :class="[
                                                'text-sm',
                                                bordereau.statut === 'annule' || bordereau.statut === 'annulé' ? 'text-rose-600' : 'text-slate-600',
                                            ]"
                                        >
                                            {{ bordereau.cree_par || 'N/A' }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-right align-top">
                                        <DocumentActionsMenu
                                            document-type="bordereau"
                                            :document-id="bordereau.id"
                                            :label="bordereau.numero_bordereau || 'bordereau'"
                                            :show-duplicate="false"
                                        >
                                            <template #default="{ itemClass, close }">
                                                <button
                                                    type="button"
                                                    :class="itemClass"
                                                    @click="
                                                        voirDetails(bordereau);
                                                        close();
                                                    "
                                                >
                                                    <span aria-hidden="true">👁️</span><span>Voir les détails</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    :class="itemClass"
                                                    @click="
                                                        imprimerBordereau(bordereau);
                                                        close();
                                                    "
                                                >
                                                    <span aria-hidden="true">🖨️</span><span>Imprimer</span>
                                                </button>
                                                <button
                                                    v-if="bordereau.statut === 'brouillon' || bordereau.statut === 'en_attente'"
                                                    type="button"
                                                    :class="itemClass"
                                                    @click="
                                                        validerBordereau(bordereau);
                                                        close();
                                                    "
                                                >
                                                    <span aria-hidden="true">✅</span><span>Valider</span>
                                                </button>
                                                <button
                                                    v-if="bordereau.statut === 'brouillon' || bordereau.statut === 'en_attente'"
                                                    type="button"
                                                    :class="itemClass"
                                                    @click="
                                                        annulerBordereau(bordereau);
                                                        close();
                                                    "
                                                >
                                                    <span aria-hidden="true">❌</span><span>Annuler</span>
                                                </button>
                                                <button
                                                    v-if="bordereau.statut === 'valide'"
                                                    type="button"
                                                    :class="itemClass"
                                                    @click="
                                                        creerLivraisonDepuisBordereau(bordereau);
                                                        close();
                                                    "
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

                    <!-- Pagination -->
                    <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3 sm:flex-row">
                        <p class="text-xs text-slate-500">
                            Affichage de
                            <span class="font-semibold text-slate-700">
                                {{ paginationBordereaux.total === 0 ? 0 : (paginationBordereaux.page - 1) * paginationBordereaux.per_page + 1 }}–{{
                                    (paginationBordereaux.page - 1) * paginationBordereaux.per_page + bordereaux.length
                                }}
                            </span>
                            sur <span class="font-semibold text-slate-700">{{ paginationBordereaux.total }}</span> bordereau{{
                                paginationBordereaux.total > 1 ? 'x' : ''
                            }}
                        </p>
                        <div class="flex flex-wrap items-center justify-center gap-2">
                            <select
                                v-model.number="paginationBordereaux.per_page"
                                @change="changerTaillePageBordereaux"
                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                            >
                                <option :value="10">10 / page</option>
                                <option :value="25">25 / page</option>
                                <option :value="50">50 / page</option>
                            </select>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="changerPageBordereaux(paginationBordereaux.page - 1)"
                                    :disabled="paginationBordereaux.page <= 1"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm transition-colors hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    aria-label="Page précédente"
                                >
                                    ‹
                                </button>
                                <button
                                    v-for="page in pagesPagination(paginationBordereaux)"
                                    :key="page"
                                    type="button"
                                    @click="changerPageBordereaux(page)"
                                    :class="[
                                        'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition-colors',
                                        page === paginationBordereaux.page
                                            ? 'bg-blue-600 text-white shadow-sm'
                                            : 'border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-slate-100',
                                    ]"
                                >
                                    {{ page }}
                                </button>
                                <button
                                    type="button"
                                    @click="changerPageBordereaux(paginationBordereaux.page + 1)"
                                    :disabled="paginationBordereaux.page >= paginationBordereaux.last_page"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm transition-colors hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    aria-label="Page suivante"
                                >
                                    ›
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenu Livraisons -->
        <div v-if="ongletActif === 'livraisons'">
            <!-- Interface Livraisons améliorée -->
            <div class="space-y-6">
                <div
                    class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-xl text-white shadow-sm">🚚</div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Livraisons</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Préparez une expédition ou suivez les livraisons en cours.</p>
                        </div>
                    </div>
                    <button
                        @click="ouvrirModalLivraison()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700"
                    >
                        <span class="text-base leading-none">＋</span>
                        <span>Nouvelle livraison</span>
                    </button>
                </div>

                <!-- Modal de création de livraison -->
                <div
                    v-if="afficherFormulaireLivraison"
                    class="fixed inset-0 z-[70] overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
                >
                    <div class="mx-auto my-4 w-full max-w-6xl rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5 sm:my-8">
                        <div
                            class="sticky top-0 z-20 flex flex-col gap-3 rounded-t-3xl border-b border-slate-100 bg-white/95 px-5 py-4 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6"
                        >
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-lg text-white shadow-sm">
                                    🚚
                                </span>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-lg font-bold text-slate-900">Nouvelle livraison</h3>
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-amber-100">
                                            Brouillon
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-sm text-slate-500">Sélectionnez un bordereau validé, puis ajustez les quantités à livrer.</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="fermerFormulaireLivraison"
                                class="inline-flex h-10 w-10 shrink-0 items-center justify-center self-start rounded-xl border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700"
                                title="Fermer"
                                aria-label="Fermer"
                            >
                                ✕
                            </button>
                        </div>

                        <form @submit.prevent="demanderConfirmationCreationLivraison" class="space-y-6 p-5 sm:p-6">
                        <!-- Sélection du bordereau avec recherche intelligente -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                    >1</span
                                >
                                <h4 class="text-sm font-semibold text-slate-900">Référence de la livraison</h4>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                        Bordereau de référence <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            type="text"
                                            v-model="rechercheBordereau"
                                            @input="rechercherBordereaux"
                                            @focus="afficherSuggestionsBordereau = true"
                                            @blur="fermerSuggestionsBordereau"
                                            class="input pr-10"
                                            placeholder="Rechercher un bordereau validé…"
                                            required
                                            autocomplete="off"
                                        />

                                        <!-- Icône de recherche -->
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <span class="text-sm text-slate-400">🔍</span>
                                        </div>

                                        <!-- Suggestions de bordereaux -->
                                        <div
                                            v-if="afficherSuggestionsBordereau && suggestionsBordereaux.length > 0"
                                            class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"
                                        >
                                            <div
                                                v-for="bl in suggestionsBordereaux"
                                                :key="bl.id"
                                                @mousedown="selectionnerBordereau(bl)"
                                                class="cursor-pointer border-b border-slate-100 px-4 py-3 last:border-b-0 hover:bg-slate-50"
                                            >
                                                <div class="flex items-center gap-2">
                                                    <span class="font-semibold text-slate-900">{{ bl.numero_bordereau }}</span>
                                                    <span
                                                        class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200 ring-inset"
                                                    >
                                                        Validé
                                                    </span>
                                                </div>
                                                <div class="mt-1 text-sm text-slate-600">Client : {{ bl.client }}</div>
                                                <div class="text-sm text-slate-600">{{ displayNumber(bl.montant_ttc) }} FCFA</div>
                                                <div class="mt-1 text-xs text-slate-500">{{ bl.date_bordereau }}</div>
                                            </div>
                                        </div>

                                        <!-- Message si aucun résultat -->
                                        <div
                                            v-if="
                                                afficherSuggestionsBordereau && rechercheBordereau.length >= 2 && suggestionsBordereaux.length === 0
                                            "
                                            class="absolute z-50 mt-1 w-full rounded-xl border border-slate-200 bg-white p-4 shadow-lg"
                                        >
                                            <p class="text-center text-sm text-slate-500">Aucun bordereau validé trouvé</p>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase"
                                        >Date livraison</label
                                    >
                                    <input type="date" v-model="formLivraison.date_livraison" class="input" required />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase"
                                        >Type de livraison</label
                                    >
                                    <select v-model="formLivraison.type_livraison" class="input" required>
                                        <option value="">Sélectionner un type</option>
                                        <option value="complete">Livraison complète</option>
                                        <option value="partielle">Livraison partielle</option>
                                        <option value="urgente">Livraison urgente</option>
                                        <option value="programmee">Livraison programmée</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Détails du bordereau sélectionné -->
                        <div v-if="detailsBordereau" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="mb-3 flex items-center gap-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                    >2</span
                                >
                                <h4 class="text-sm font-semibold text-slate-900">Détails du bordereau sélectionné</h4>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                                <div>
                                    <label class="block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Numéro bordereau</label>
                                    <div class="mt-0.5 text-sm font-medium text-slate-900">{{ detailsBordereau.numero_bordereau }}</div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Client</label>
                                    <div class="mt-0.5 text-sm font-medium text-slate-900">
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
                                    <label class="block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date bordereau</label>
                                    <div class="mt-0.5 text-sm font-medium text-slate-900">{{ formaterDate(detailsBordereau.date_bordereau) }}</div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Montant TTC</label>
                                    <div class="mt-0.5 text-sm font-semibold text-slate-900">
                                        {{ formaterPrix(detailsBordereau.montant_ttc) }} FCFA
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Articles à livrer avec modifications possibles -->
                        <div v-if="detailsBordereau && detailsBordereau.articles" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                    >3</span
                                >
                                <h4 class="text-sm font-semibold text-slate-900">
                                    Articles à livrer <span class="font-normal text-slate-500">(quantités modifiables)</span>
                                </h4>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-left text-sm">
                                    <thead class="border-b border-slate-100 bg-slate-50 text-[11px] tracking-wide text-slate-500 uppercase">
                                        <tr>
                                            <th class="px-4 py-3 font-semibold">Article</th>
                                            <th class="px-4 py-3 font-semibold">Qté commandée</th>
                                            <th class="px-4 py-3 font-semibold">Qté à livrer</th>
                                            <th class="px-4 py-3 font-semibold">Écart</th>
                                            <th class="px-4 py-3 font-semibold">Prix unitaire TTC</th>
                                            <th class="px-4 py-3 font-semibold">Montant TTC</th>
                                            <th class="px-4 py-3 text-right font-semibold">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr
                                            v-for="(article, index) in formLivraison.articles"
                                            :key="index"
                                            class="transition-colors hover:bg-slate-50/70"
                                        >
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900">
                                                    {{ article.designation || 'Article non trouvé' }}
                                                </div>
                                                <div class="text-xs text-slate-500">{{ article.code_article || 'N/A' }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                                <div class="flex flex-col gap-1">
                                                    <span class="font-semibold text-slate-900">{{ displayNumber(article.quantite_commande) }}</span>
                                                    <span
                                                        class="inline-flex w-fit items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                        :class="
                                                            (article.type_unite || 'pack') === 'pack'
                                                                ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200 ring-inset'
                                                                : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 ring-inset'
                                                        "
                                                    >
                                                        {{
                                                            formaterQuantiteArticleLivraison(
                                                                article.quantite_commande,
                                                                article.type_unite,
                                                                article.conditionnement,
                                                                article.article?.conditionnement_multiplicateur ||
                                                                    article.conditionnement_multiplicateur,
                                                                article.article?.conditionnement_libelle,
                                                            )
                                                        }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex flex-col gap-1">
                                                    <input
                                                        v-model.number="article.quantite_livree"
                                                        type="number"
                                                        min="0"
                                                        :max="article.quantite_commande + 10"
                                                        class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                                        @input="calculerEcart(article)"
                                                    />
                                                    <span
                                                        class="inline-flex w-fit items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                        :class="
                                                            (article.type_unite || 'pack') === 'pack'
                                                                ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200 ring-inset'
                                                                : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 ring-inset'
                                                        "
                                                    >
                                                        {{
                                                            formaterQuantiteArticleLivraison(
                                                                article.quantite_livree || 0,
                                                                article.type_unite,
                                                                article.conditionnement,
                                                                article.article?.conditionnement_multiplicateur ||
                                                                    article.conditionnement_multiplicateur,
                                                                article.article?.conditionnement_libelle,
                                                            )
                                                        }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span :class="getEcartClass(article.ecart)" class="text-sm font-semibold">
                                                    {{ article.ecart > 0 ? '+' : '' }}{{ article.ecart }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-sm whitespace-nowrap text-slate-700">
                                                {{ formaterPrix(article.prix_unitaire_ttc) }} FCFA
                                            </td>
                                            <td class="px-4 py-3 text-sm font-semibold whitespace-nowrap text-blue-700">
                                                {{ formaterPrix(article.montant_ttc) }} FCFA
                                            </td>
                                            <td class="px-4 py-3 text-sm font-medium whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click="ajouterArticle(article)"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-emerald-600 transition-colors hover:bg-emerald-50"
                                                        title="Ajouter une ligne"
                                                    >
                                                        ➕
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="supprimerArticle(index)"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-rose-600 transition-colors hover:bg-rose-50"
                                                        title="Supprimer la ligne"
                                                    >
                                                        🗑️
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Informations logistiques -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white"
                                    >4</span
                                >
                                <h4 class="text-sm font-semibold text-slate-900">Informations logistiques</h4>
                            </div>
                            <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Transporteur</label>
                                    <select v-model="formLivraison.transporteur_id" class="input">
                                        <option value="">Sélectionner un transporteur</option>
                                        <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.id">
                                            {{ transporteur.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                        Date prévue <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date" v-model="formLivraison.date_prevue" class="input" required />
                                </div>
                            </div>
                            <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Heure prévue</label>
                                    <input type="time" v-model="formLivraison.heure_prevue" class="input" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                        Adresse de livraison <span class="text-rose-500">*</span>
                                    </label>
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
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                        Contact livraison <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        v-model="formLivraison.contact_livraison"
                                        class="input"
                                        placeholder="Nom et téléphone du contact"
                                        required
                                    />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Observations</label>
                                    <input
                                        type="text"
                                        v-model="formLivraison.observations"
                                        class="input"
                                        placeholder="Instructions spéciales, accès…"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Remarques livraison -->
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                            <label class="mb-2 block text-[11px] font-semibold tracking-wide text-amber-700 uppercase">Remarques livraison</label>
                            <textarea
                                v-model="formLivraison.remarques_livraison"
                                class="input"
                                rows="3"
                                placeholder="Remarques spécifiques pour le livreur, conditions particulières…"
                            ></textarea>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
                            <button
                                type="button"
                                @click="fermerFormulaireLivraison"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                            >
                                <span class="text-base leading-none">✕</span>
                                Fermer
                            </button>
                            <button
                                type="button"
                                @click="previsualiserLivraison"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                            >
                                Prévisualiser
                            </button>
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700"
                            >
                                Créer la livraison
                            </button>
                        </div>
                    </form>
                    </div>
                </div>

                <!-- Liste des livraisons -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100"
                            >
                                🚚
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold text-slate-900">Livraisons en cours et terminées</h3>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                        {{ paginationLivraisons.total }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">Suivez l'état et l'avancement de vos expéditions.</p>
                            </div>
                        </div>
                        <button
                            @click="ouvrirModalNoteListeLivraisons"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            🖨️ Imprimer la liste
                        </button>
                    </div>

                    <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <!-- Filtres rapides -->
                        <div class="mb-3 flex flex-wrap items-center gap-1.5">
                            <button
                                v-for="option in [
                                    { value: '', label: 'Toutes' },
                                    { value: 'en_preparation', label: 'En préparation' },
                                    { value: 'en_cours', label: 'En cours' },
                                    { value: 'terminee', label: 'Terminées' },
                                    { value: 'annulee', label: 'Annulées' },
                                ]"
                                :key="option.value"
                                type="button"
                                @click="filtresLivraisons.statut = option.value"
                                :class="[
                                    'rounded-full px-3 py-1.5 text-xs font-semibold transition-colors',
                                    filtresLivraisons.statut === option.value
                                        ? 'bg-blue-600 text-white shadow-sm'
                                        : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100',
                                ]"
                            >
                                {{ option.label }}
                            </button>
                        </div>
                        <!-- Filtres -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Recherche</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">🔍</span>
                                    <input
                                        type="text"
                                        v-model="filtresLivraisons.recherche"
                                        @input="rechercheDynamiqueLivraisons"
                                        class="input pl-9"
                                        placeholder="Code, client, bordereau…"
                                    />
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Statut</label>
                                <select v-model="filtresLivraisons.statut" class="input">
                                    <option value="">Tous les statuts</option>
                                    <option value="en_preparation">En préparation</option>
                                    <option value="en_cours">En cours</option>
                                    <option value="terminee">Terminée</option>
                                    <option value="annulee">Annulée</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date début</label>
                                <input type="date" v-model="filtresLivraisons.date_debut" class="input" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date fin</label>
                                <input type="date" v-model="filtresLivraisons.date_fin" class="input" />
                            </div>
                        </div>
                    </div>

                    <div class="p-0">
                        <!-- Tableau des livraisons amélioré -->
                        <div class="w-full overflow-x-auto" :class="{ 'min-h-96': livraisons.length > 0 && livraisons.length <= 3 }">
                            <table class="min-w-full text-left text-sm">
                                <thead class="border-b border-slate-100 bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-5 py-3 font-semibold">Livraison</th>
                                        <th class="px-4 py-3 font-semibold">Client</th>
                                        <th class="px-4 py-3 font-semibold">Bordereau</th>
                                        <th class="hidden px-4 py-3 font-semibold md:table-cell">Transporteur</th>
                                        <th class="hidden px-4 py-3 font-semibold lg:table-cell">Prévue</th>
                                        <th class="px-4 py-3 font-semibold">Statut</th>
                                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-if="chargementLivraisons">
                                        <td colspan="7" class="px-4 py-10 text-center">
                                            <div class="flex items-center justify-center gap-3 text-sm font-medium text-slate-500">
                                                <span class="h-5 w-5 animate-spin rounded-full border-2 border-blue-600 border-t-transparent"></span>
                                                Chargement des livraisons…
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-else-if="livraisons.length === 0">
                                        <td colspan="7" class="px-4 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center gap-3">
                                                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-3xl">🚚</span>
                                                <p class="text-base font-semibold text-slate-700">Aucune livraison trouvée</p>
                                                <p class="text-sm text-slate-500">Modifiez vos filtres ou créez une nouvelle livraison.</p>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-for="livraison in livraisons" :key="livraison.id" class="group transition-colors hover:bg-slate-50/80">
                                        <td class="px-5 py-3.5 align-top">
                                            <div class="font-semibold break-all text-slate-900">{{ livraison.code_livraison }}</div>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                                <span>📅 {{ livraison.date_livraison }}</span>
                                                <span
                                                    v-if="livraison.type && livraison.type !== 'complete'"
                                                    :class="getTypeClass(livraison.type)"
                                                    class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                >
                                                    {{ getTypeLabel(livraison.type) }}
                                                </span>
                                                <button
                                                    v-if="livraison.tournee_id || livraison.code_tournee"
                                                    type="button"
                                                    class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-indigo-200 transition ring-inset hover:bg-indigo-100"
                                                    title="Voir les livraisons de la tournée"
                                                    @click.stop="ouvrirDetailTourneeDepuisLivraison(livraison)"
                                                >
                                                    🧭 Tournée {{ livraison.code_tournee || '' }}
                                                    <template v-if="livraison.ordre_tournee"> · arrêt {{ livraison.ordre_tournee }}</template>
                                                </button>
                                                <span
                                                    v-else
                                                    class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 ring-inset"
                                                >
                                                    🚚 Individuelle
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-4 py-3.5 align-top">
                                            <div class="font-medium break-words text-slate-800">{{ livraison.client }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 align-top">
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-medium text-slate-700"
                                            >
                                                📋 {{ livraison.bordereau_reference || 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="hidden px-4 py-3.5 align-top md:table-cell">
                                            <div v-if="livraison.transporteur" class="flex items-center gap-2 text-sm text-slate-700">
                                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-50 text-xs">🚛</span>
                                                <span class="break-words">{{ livraison.transporteur }}</span>
                                            </div>
                                            <span v-else class="text-xs font-medium text-slate-400 italic">Non affecté</span>
                                        </td>
                                        <td class="hidden px-4 py-3.5 align-top lg:table-cell">
                                            <div class="text-sm text-slate-700">{{ formaterDate(livraison.date_prevue) }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 align-top">
                                            <div class="flex flex-col gap-1.5">
                                                <span
                                                    :class="getStatutLivraisonClass(livraison.statut)"
                                                    class="inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                                >
                                                    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
                                                    {{ getStatutLivraisonLabel(livraison.statut) }}
                                                </span>
                                                <div v-if="livraison.progression > 0 && livraison.statut !== 'terminee'" class="w-28">
                                                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                        <div
                                                            class="h-full rounded-full bg-blue-500 transition-all"
                                                            :style="{ width: `${livraison.progression}%` }"
                                                        ></div>
                                                    </div>
                                                    <p class="mt-1 text-[11px] font-medium text-slate-500">{{ livraison.progression }}% effectué</p>
                                                </div>
                                                <span
                                                    v-if="livraison.action_par && livraison.action_label"
                                                    :class="[
                                                        'text-[11px] italic',
                                                        livraison.statut === 'annulee' || livraison.statut === 'annulée'
                                                            ? 'text-rose-400'
                                                            : 'text-slate-400',
                                                    ]"
                                                >
                                                    {{ livraison.action_label }} : {{ livraison.action_par }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 text-right align-top">
                                            <DocumentActionsMenu
                                                document-type="bordereau"
                                                :document-id="livraison.id"
                                                :label="livraison.code_livraison || 'livraison'"
                                                :show-duplicate="false"
                                            >
                                                <template #default="{ itemClass, close }">
                                                    <button
                                                        type="button"
                                                        :class="itemClass"
                                                        @click="
                                                            voirDetailsLivraison(livraison);
                                                            close();
                                                        "
                                                    >
                                                        <span aria-hidden="true">👁️</span><span>Voir les détails</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        :class="itemClass"
                                                        @click="
                                                            imprimerLivraison(livraison);
                                                            close();
                                                        "
                                                    >
                                                        <span aria-hidden="true">🖨️</span><span>Imprimer</span>
                                                    </button>
                                                    <button
                                                        v-if="livraison.statut === 'en_preparation' || livraison.statut === 'assignee'"
                                                        type="button"
                                                        :class="itemClass"
                                                        @click="
                                                            ouvrirConfigurationLivraison(livraison);
                                                            close();
                                                        "
                                                    >
                                                        <span aria-hidden="true">⚙️</span><span>Configurer / Affecter</span>
                                                    </button>
                                                    <button
                                                        v-if="livraison.statut === 'en_cours'"
                                                        type="button"
                                                        :class="itemClass"
                                                        @click="
                                                            terminerLivraison(livraison);
                                                            close();
                                                        "
                                                    >
                                                        <span aria-hidden="true">✅</span><span>Terminer la livraison</span>
                                                    </button>
                                                    <button
                                                        v-if="livraison.statut !== 'terminee' && livraison.statut !== 'annulee'"
                                                        type="button"
                                                        :class="itemClass"
                                                        @click="
                                                            ouvrirModalAnnulationLivraison(livraison);
                                                            close();
                                                        "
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

                        <!-- Pagination -->
                        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3 sm:flex-row">
                            <p class="text-xs text-slate-500">
                                Affichage de
                                <span class="font-semibold text-slate-700">
                                    {{
                                        paginationLivraisons.total === 0 ? 0 : (paginationLivraisons.page - 1) * paginationLivraisons.per_page + 1
                                    }}–{{ (paginationLivraisons.page - 1) * paginationLivraisons.per_page + livraisons.length }}
                                </span>
                                sur <span class="font-semibold text-slate-700">{{ paginationLivraisons.total }}</span> livraison{{
                                    paginationLivraisons.total > 1 ? 's' : ''
                                }}
                            </p>
                            <div class="flex flex-wrap items-center justify-center gap-2">
                                <select
                                    v-model.number="paginationLivraisons.per_page"
                                    @change="changerTaillePageLivraisons"
                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                                >
                                    <option :value="10">10 / page</option>
                                    <option :value="25">25 / page</option>
                                    <option :value="50">50 / page</option>
                                </select>
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        @click="changerPageLivraisons(paginationLivraisons.page - 1)"
                                        :disabled="paginationLivraisons.page <= 1"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm transition-colors hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                        aria-label="Page précédente"
                                    >
                                        ‹
                                    </button>
                                    <button
                                        v-for="page in pagesPagination(paginationLivraisons)"
                                        :key="page"
                                        type="button"
                                        @click="changerPageLivraisons(page)"
                                        :class="[
                                            'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition-colors',
                                            page === paginationLivraisons.page
                                                ? 'bg-blue-600 text-white shadow-sm'
                                                : 'border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-slate-100',
                                        ]"
                                    >
                                        {{ page }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="changerPageLivraisons(paginationLivraisons.page + 1)"
                                        :disabled="paginationLivraisons.page >= paginationLivraisons.last_page"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm transition-colors hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                        aria-label="Page suivante"
                                    >
                                        ›
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenu Tournées -->
        <div v-if="ongletActif === 'tournees'">
            <div class="space-y-6">
                <div
                    class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-xl text-white shadow-sm">
                            🧭
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Tournées de livraison</h2>
                            <p class="mt-0.5 text-sm text-slate-500">
                                Regroupez plusieurs bordereaux dans une tournée : chaque arrêt reste une livraison avec son propre BL.
                            </p>
                        </div>
                    </div>
                    <button
                        @click="afficherFormulaireTournee ? fermerFormulaireTournee() : ouvrirNouvelleTournee()"
                        :class="[
                            'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold shadow-sm transition-colors',
                            afficherFormulaireTournee
                                ? 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                                : 'bg-indigo-600 text-white hover:bg-indigo-700',
                        ]"
                    >
                        <span aria-hidden="true">{{ afficherFormulaireTournee ? '✕' : '＋' }}</span>
                        <span>{{ afficherFormulaireTournee ? 'Fermer' : 'Nouvelle tournée' }}</span>
                    </button>
                </div>

                <!-- Formulaire de création de tournée -->
                <form
                    v-if="afficherFormulaireTournee"
                    @submit.prevent="creerTournee"
                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Planifier une tournée</h3>
                            <p class="text-sm text-slate-500">Ajoutez un arrêt par bordereau à livrer.</p>
                        </div>
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100 ring-inset">
                            {{ formTournee.arrets.length }} arrêt{{ formTournee.arrets.length > 1 ? 's' : '' }}
                        </span>
                    </div>

                    <div class="space-y-5 p-5">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Date de la tournée</label>
                                <input v-model="formTournee.date_tournee" type="date" class="input" required />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Livreur / transporteur</label>
                                <select v-model="formTournee.transporteur_id" class="input">
                                    <option value="">Non affecté</option>
                                    <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.id">
                                        {{ transporteur.nom }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Observations</label>
                                <input v-model="formTournee.observations" type="text" class="input" placeholder="Consignes, horaires…" />
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Ajouter un arrêt (bordereau validé)</label>
                            <div class="relative">
                                <input
                                    v-model="rechercheBordereauArret"
                                    type="text"
                                    class="input"
                                    placeholder="Rechercher un numéro de bordereau ou un client…"
                                    @input="rechercherBordereauxArret"
                                    @focus="afficherSuggestionsBordereauArret = suggestionsBordereauxArret.length > 0"
                                />
                                <div
                                    v-if="afficherSuggestionsBordereauArret && suggestionsBordereauxArret.length > 0"
                                    class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg"
                                >
                                    <button
                                        v-for="bl in suggestionsBordereauxArret"
                                        :key="bl.id"
                                        type="button"
                                        class="flex w-full items-start justify-between gap-3 border-b border-slate-100 px-4 py-3 text-left transition-colors last:border-0 hover:bg-indigo-50"
                                        @mousedown.prevent="ajouterArret(bl)"
                                    >
                                        <div>
                                            <div class="text-sm font-semibold text-slate-900">{{ bl.numero_bordereau }}</div>
                                            <div class="text-xs text-slate-500">{{ bl.client }}</div>
                                        </div>
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Validé</span>
                                    </button>
                                </div>
                                <p
                                    v-if="rechercheBordereauArret.length >= 2 && suggestionsBordereauxArret.length === 0"
                                    class="mt-2 text-xs font-medium text-slate-500"
                                >
                                    Aucun bordereau validé disponible pour cette recherche.
                                </p>
                            </div>

                            <div v-if="formTournee.arrets.length > 0" class="mt-4 space-y-2">
                                <div
                                    v-for="(arret, index) in formTournee.arrets"
                                    :key="arret.bordereau_id"
                                    class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3"
                                >
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white"
                                        >
                                            {{ index + 1 }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-slate-900">{{ arret.numero_bordereau }}</div>
                                            <div class="truncate text-xs text-slate-500">{{ arret.client }}</div>
                                            <div v-if="arret.adresse_livraison" class="truncate text-xs text-slate-400">
                                                📍 {{ arret.adresse_livraison }}
                                            </div>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
                                        title="Retirer cet arrêt"
                                        @click="retirerArret(index)"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>
                            <p v-else class="mt-3 rounded-lg bg-white px-3 py-2 text-xs text-slate-500 ring-1 ring-slate-200 ring-inset">
                                Aucun arrêt ajouté pour le moment.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                            @click="fermerFormulaireTournee"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            :disabled="enregistrementTournee || formTournee.arrets.length === 0"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span
                                v-if="enregistrementTournee"
                                class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                            ></span>
                            {{ enregistrementTournee ? 'Création…' : 'Créer la tournée' }}
                        </button>
                    </div>
                </form>

                <!-- Statistiques tournées -->
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Total</div>
                        <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ statsTournees.total_tournees || 0 }}</div>
                    </div>
                    <div class="rounded-xl border border-amber-200/70 bg-amber-50/60 p-4">
                        <div class="text-[11px] font-semibold tracking-wide text-amber-700 uppercase">Planifiées</div>
                        <div class="mt-2 text-2xl font-bold text-amber-800 tabular-nums">{{ statsTournees.tournees_planifiees || 0 }}</div>
                    </div>
                    <div class="rounded-xl border border-blue-200/70 bg-blue-50/60 p-4">
                        <div class="text-[11px] font-semibold tracking-wide text-blue-700 uppercase">En cours</div>
                        <div class="mt-2 text-2xl font-bold text-blue-800 tabular-nums">{{ statsTournees.tournees_en_cours || 0 }}</div>
                    </div>
                    <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/60 p-4">
                        <div class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase">Terminées</div>
                        <div class="mt-2 text-2xl font-bold text-emerald-800 tabular-nums">{{ statsTournees.tournees_terminees || 0 }}</div>
                    </div>
                    <div class="rounded-xl border border-rose-200/70 bg-rose-50/60 p-4">
                        <div class="text-[11px] font-semibold tracking-wide text-rose-700 uppercase">Annulées</div>
                        <div class="mt-2 text-2xl font-bold text-rose-800 tabular-nums">{{ statsTournees.tournees_annulees || 0 }}</div>
                    </div>
                </div>

                <!-- Liste des tournées -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Tournées</h3>
                            <p class="text-xs text-slate-500">{{ paginationTournees.total }} tournée{{ paginationTournees.total > 1 ? 's' : '' }}</p>
                        </div>
                        <div class="flex flex-1 flex-wrap items-center justify-end gap-2">
                            <input
                                v-model="filtresTournees.recherche"
                                type="search"
                                class="input w-full sm:w-56"
                                placeholder="Code, livreur ou client…"
                            />
                            <select v-model="filtresTournees.statut" class="input w-full sm:w-44">
                                <option value="">Tous les statuts</option>
                                <option value="brouillon">Brouillon</option>
                                <option value="planifiee">Planifiée</option>
                                <option value="en_cours">En cours</option>
                                <option value="terminee">Terminée</option>
                                <option value="annulee">Annulée</option>
                            </select>
                            <input v-model="filtresTournees.date_debut" type="date" class="input w-full sm:w-40" />
                            <input v-model="filtresTournees.date_fin" type="date" class="input w-full sm:w-40" />
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th class="px-5 py-3 font-semibold">Tournée</th>
                                    <th class="px-4 py-3 font-semibold">Livreur</th>
                                    <th class="hidden px-4 py-3 font-semibold md:table-cell">Arrêts</th>
                                    <th class="px-4 py-3 font-semibold">Progression</th>
                                    <th class="px-4 py-3 font-semibold">Statut</th>
                                    <th class="px-5 py-3 text-right font-semibold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-if="chargementTournees">
                                    <td colspan="6" class="px-4 py-10 text-center">
                                        <div class="flex items-center justify-center gap-3 text-sm font-medium text-slate-500">
                                            <span class="h-5 w-5 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent"></span>
                                            Chargement des tournées…
                                        </div>
                                    </td>
                                </tr>
                                <tr v-else-if="tournees.length === 0">
                                    <td colspan="6" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center gap-3">
                                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-3xl">🧭</span>
                                            <p class="text-base font-semibold text-slate-700">Aucune tournée trouvée</p>
                                            <p class="text-sm text-slate-500">Créez une tournée pour regrouper plusieurs livraisons.</p>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-for="tournee in tournees" :key="tournee.id" class="transition-colors hover:bg-slate-50/80">
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="font-semibold text-slate-900">{{ tournee.code_tournee }}</div>
                                        <div class="mt-1 text-xs text-slate-500">📅 {{ tournee.date_tournee }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div v-if="tournee.transporteur" class="flex items-center gap-2 text-sm text-slate-700">
                                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-50 text-xs">🚛</span>
                                            <span>{{ tournee.transporteur }}</span>
                                        </div>
                                        <span v-else class="text-xs font-medium text-slate-400 italic">Non affecté</span>
                                    </td>
                                    <td class="hidden px-4 py-3.5 align-top md:table-cell">
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                            {{ tournee.arrets_termines }}/{{ tournee.nombre_arrets }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="w-32">
                                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                <div
                                                    class="h-full rounded-full bg-indigo-500 transition-all"
                                                    :style="{ width: `${tournee.progression}%` }"
                                                ></div>
                                            </div>
                                            <p class="mt-1 text-[11px] font-medium text-slate-500">{{ tournee.progression }}%</p>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <span
                                            :class="getStatutTourneeClass(tournee.statut)"
                                            class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        >
                                            {{ getStatutTourneeLabel(tournee.statut) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right align-top">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                                                @click="voirDetailTournee(tournee)"
                                            >
                                                👁️ Détail
                                            </button>
                                            <button
                                                v-if="tournee.statut === 'brouillon' || tournee.statut === 'planifiee'"
                                                type="button"
                                                class="rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-indigo-700"
                                                @click="demarrerTournee(tournee)"
                                            >
                                                ▶️ Démarrer
                                            </button>
                                            <button
                                                v-if="tournee.statut === 'en_cours'"
                                                type="button"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                                                @click="terminerTournee(tournee)"
                                            >
                                                🏁 Terminer
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                                                @click="telechargerFeuilleRoute(tournee)"
                                            >
                                                🖨️ PDF
                                            </button>
                                            <button
                                                v-if="tournee.statut !== 'terminee' && tournee.statut !== 'annulee'"
                                                type="button"
                                                class="rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-50"
                                                @click="annulerTournee(tournee)"
                                            >
                                                ✕ Annuler
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3 sm:flex-row">
                        <p class="text-xs text-slate-500">
                            Affichage de
                            <span class="font-semibold text-slate-700">
                                {{ paginationTournees.total === 0 ? 0 : (paginationTournees.page - 1) * paginationTournees.per_page + 1 }}–{{
                                    Math.min(paginationTournees.page * paginationTournees.per_page, paginationTournees.total)
                                }}
                            </span>
                            sur <span class="font-semibold text-slate-700">{{ paginationTournees.total }}</span> tournée{{
                                paginationTournees.total > 1 ? 's' : ''
                            }}
                        </p>
                        <div class="flex items-center gap-2">
                            <select
                                v-model.number="paginationTournees.per_page"
                                class="input h-8 w-20 py-1 text-xs"
                                @change="changerTaillePageTournees"
                            >
                                <option :value="5">5</option>
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                            </select>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm transition-colors hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                :disabled="paginationTournees.page <= 1"
                                @click="changerPageTournees(paginationTournees.page - 1)"
                            >
                                ‹
                            </button>
                            <button
                                v-for="page in pagesPagination(paginationTournees)"
                                :key="page"
                                type="button"
                                :class="[
                                    'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition-colors',
                                    page === paginationTournees.page
                                        ? 'bg-indigo-600 text-white shadow-sm'
                                        : 'border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-slate-100',
                                ]"
                                @click="changerPageTournees(page)"
                            >
                                {{ page }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm transition-colors hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                :disabled="paginationTournees.page >= paginationTournees.last_page"
                                @click="changerPageTournees(paginationTournees.page + 1)"
                            >
                                ›
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Détails Tournée -->
        <div v-if="modalDetailTournee" class="fixed inset-0 z-[90] h-full w-full overflow-y-auto bg-gray-900/60 p-3 sm:p-6">
            <div class="mx-auto w-full max-w-5xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="text-lg font-bold text-indigo-700">🧭 {{ tourneeDetaillee?.code_tournee }}</h3>
                        <p class="text-sm text-gray-500">
                            {{ tourneeDetaillee?.date_tournee }} · {{ tourneeDetaillee?.transporteur || 'Aucun livreur affecté' }} ·
                            {{ tourneeDetaillee?.nombre_arrets || 0 }} arrêt(s)
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span :class="getStatutTourneeClass(tourneeDetaillee?.statut)" class="rounded-full px-3 py-1 text-xs font-semibold">
                            {{ getStatutTourneeLabel(tourneeDetaillee?.statut) }}
                        </span>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                            @click="fermerDetailTournee"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <div class="max-h-[70vh] overflow-y-auto p-5">
                    <div v-if="chargementTourneeDetaillee" class="flex items-center justify-center gap-3 py-10 text-sm font-medium text-slate-500">
                        <span class="h-5 w-5 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent"></span>
                        Chargement du détail…
                    </div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="arret in tourneeDetaillee?.arrets || []"
                            :key="arret.id"
                            class="rounded-xl border border-slate-200 bg-slate-50/60 p-4"
                        >
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex items-start gap-3">
                                    <span
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white"
                                    >
                                        {{ arret.ordre_tournee }}
                                    </span>
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ arret.code_livraison }} · {{ arret.bordereau }}</div>
                                        <div class="text-sm text-slate-600">{{ arret.client }}</div>
                                        <div v-if="arret.adresse_livraison" class="text-xs text-slate-500">📍 {{ arret.adresse_livraison }}</div>
                                        <div v-if="arret.contact_livraison" class="text-xs text-slate-500">📞 {{ arret.contact_livraison }}</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span :class="getStatutArretClass(arret.statut)" class="rounded-full px-2.5 py-1 text-[11px] font-semibold">
                                        {{ getStatutArretLabel(arret.statut) }}
                                    </span>
                                    <button
                                        v-if="
                                            tourneeDetaillee?.statut === 'en_cours' &&
                                            ['en_preparation', 'assignee', 'en_cours'].includes(arret.statut)
                                        "
                                        type="button"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                                        @click="ouvrirClotureArret(tourneeDetaillee, arret)"
                                    >
                                        Clôturer l'arrêt
                                    </button>
                                </div>
                            </div>
                            <div
                                v-if="arret.articles && arret.articles.length > 0"
                                class="mt-3 overflow-hidden rounded-lg border border-slate-200 bg-white"
                            >
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 tracking-wide text-slate-500 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 font-semibold">Article</th>
                                            <th class="px-3 py-2 text-center font-semibold">Prévu</th>
                                            <th class="px-3 py-2 text-center font-semibold">Livré</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="ligne in arret.articles" :key="ligne.id">
                                            <td class="px-3 py-2 text-slate-700">{{ ligne.article || 'N/A' }}</td>
                                            <td class="px-3 py-2 text-center font-semibold text-slate-700">{{ ligne.quantite }}</td>
                                            <td class="px-3 py-2 text-center text-slate-600">{{ ligne.quantite_livree }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div
                                v-if="arret.rapport_livraison"
                                class="mt-3 rounded-lg bg-white px-3 py-2 text-xs text-slate-600 ring-1 ring-slate-200 ring-inset"
                            >
                                <strong>Rapport :</strong> {{ arret.rapport_livraison }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        @click="fermerDetailTournee"
                    >
                        Fermer
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-indigo-700"
                        @click="telechargerFeuilleRoute(tourneeDetaillee)"
                    >
                        🖨️ Feuille de route
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Confirmation Démarrage Tournée -->
        <div
            v-if="modalDemarrageTournee"
            class="fixed inset-0 z-[95] flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
            @click.self="fermerDemarrageTournee"
        >
            <div class="mx-auto my-4 w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <div class="relative overflow-hidden bg-gradient-to-br from-emerald-600 via-teal-600 to-emerald-700 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-6 h-40 w-40 rounded-full bg-emerald-300/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                ▶️
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold tracking-tight sm:text-xl">Démarrer la tournée</h3>
                                <p class="mt-1 text-sm text-emerald-100">Le stock sera déduit pour chaque bordereau de la tournée.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white disabled:opacity-50"
                            aria-label="Fermer"
                            :disabled="enregistrementDemarrageTournee"
                            @click="fermerDemarrageTournee"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Tournée</p>
                            <p class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ tourneeADemarrer?.code_tournee }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">📅 {{ tourneeADemarrer?.date_tournee }}</p>
                        </div>
                        <span
                            class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 ring-1 ring-indigo-200 ring-inset"
                        >
                            {{ tourneeADemarrer?.nombre_arrets || 0 }} arrêt{{ (tourneeADemarrer?.nombre_arrets || 0) > 1 ? 's' : '' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Livreur</p>
                            <p class="mt-1 truncate text-sm font-semibold text-slate-900">
                                {{ tourneeADemarrer?.transporteur || 'Non affecté' }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Statut actuel</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900">
                                {{ getStatutTourneeLabel(tourneeADemarrer?.statut) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                        <span class="text-lg" aria-hidden="true">⚠️</span>
                        <p class="text-sm text-amber-900">
                            En confirmant, la tournée passera en <span class="font-semibold">En cours</span> et le stock sera déduit pour chaque
                            bordereau. Cette action ne peut pas être annulée sans annuler la tournée.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <button
                        type="button"
                        :disabled="enregistrementDemarrageTournee"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                        @click="fermerDemarrageTournee"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        :disabled="enregistrementDemarrageTournee"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-700 hover:to-teal-700 disabled:cursor-not-allowed disabled:opacity-70"
                        @click="confirmerDemarrageTournee"
                    >
                        <span
                            v-if="enregistrementDemarrageTournee"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                        ></span>
                        <span v-else aria-hidden="true">▶️</span>
                        {{ enregistrementDemarrageTournee ? 'Démarrage…' : 'Démarrer la tournée' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Annulation Tournée -->
        <div
            v-if="modalAnnulationTournee"
            class="fixed inset-0 z-[95] flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
            @click.self="fermerAnnulationTournee"
        >
            <div class="mx-auto my-4 w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <div class="relative overflow-hidden bg-gradient-to-br from-rose-600 via-red-600 to-rose-700 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-6 h-40 w-40 rounded-full bg-rose-300/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                ✕
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold tracking-tight sm:text-xl">Annuler la tournée</h3>
                                <p class="mt-1 text-sm text-rose-100">Les livraisons seront annulées et les bordereaux remis en validé.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white disabled:opacity-50"
                            aria-label="Fermer"
                            :disabled="enregistrementAnnulationTournee"
                            @click="fermerAnnulationTournee"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Tournée</p>
                            <p class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ tourneeAAnnuler?.code_tournee }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">📅 {{ tourneeAAnnuler?.date_tournee }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 ring-inset">
                            {{ tourneeAAnnuler?.nombre_arrets || 0 }} arrêt{{ (tourneeAAnnuler?.nombre_arrets || 0) > 1 ? 's' : '' }}
                        </span>
                    </div>

                    <div>
                        <label for="motif-annulation-tournee" class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Motif d'annulation <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="motif-annulation-tournee"
                            v-model="motifAnnulationTournee"
                            rows="4"
                            maxlength="1000"
                            placeholder="Expliquez la raison de l'annulation (camion immobilisé, client absent, erreur de planification…)"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 focus:outline-none"
                        ></textarea>
                        <div class="mt-1 flex items-center justify-between text-[11px] text-slate-400">
                            <span>Ce motif sera conservé dans l'historique de la tournée.</span>
                            <span class="shrink-0 font-medium">{{ motifAnnulationTournee.length }}/1000</span>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50/70 p-4">
                        <span class="text-lg" aria-hidden="true">⚠️</span>
                        <p class="text-sm text-rose-900">
                            Cette action est irréversible. Le stock déjà déduit sera restauré et les bordereaux redeviendront disponibles pour une
                            nouvelle tournée.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <button
                        type="button"
                        :disabled="enregistrementAnnulationTournee"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                        @click="fermerAnnulationTournee"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        :disabled="enregistrementAnnulationTournee || !motifAnnulationTournee.trim()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-rose-700 hover:to-red-700 disabled:cursor-not-allowed disabled:opacity-70"
                        @click="confirmerAnnulationTournee"
                    >
                        <span
                            v-if="enregistrementAnnulationTournee"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                        ></span>
                        <span v-else aria-hidden="true">✕</span>
                        {{ enregistrementAnnulationTournee ? 'Annulation…' : "Confirmer l'annulation" }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Clôture d'un arrêt -->
        <div v-if="modalClotureArret" class="fixed inset-0 z-[60] h-full w-full overflow-y-auto bg-gray-900/70 p-3 sm:p-6">
            <div class="mx-auto w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="text-lg font-bold text-emerald-700">✅ Clôturer l'arrêt</h3>
                        <p class="text-sm text-gray-500">
                            {{ arretACloturer?.code_livraison }} · {{ arretACloturer?.bordereau }} — {{ arretACloturer?.client }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                        @click="fermerModalClotureArret"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="confirmerClotureArret" class="space-y-4 p-5">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Résultat de la livraison</label>
                        <select v-model="clotureArret.resultat" class="input">
                            <option value="livre">Livré — tout est remis au client</option>
                            <option value="partiel">Partiel — une partie seulement est remise</option>
                            <option value="echec">Échec — rien n'a été livré</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Rapport de livraison</label>
                        <textarea
                            v-model="clotureArret.rapport"
                            class="input min-h-24"
                            required
                            placeholder="Décrivez la livraison, les écarts, l'absence du client…"
                        ></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Réceptionnaire</label>
                        <input v-model="clotureArret.receptionnaire" type="text" class="input" placeholder="Nom de la personne qui réceptionne" />
                    </div>

                    <div
                        v-if="clotureArret.resultat === 'partiel' && clotureArret.articles.length > 0"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 p-4"
                    >
                        <p class="mb-2 text-xs font-semibold text-slate-700">Quantités réellement livrées</p>
                        <div class="space-y-2">
                            <div
                                v-for="ligne in clotureArret.articles"
                                :key="ligne.id"
                                class="flex items-center justify-between gap-3 rounded-lg bg-white px-3 py-2 ring-1 ring-slate-200 ring-inset"
                            >
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-slate-800">{{ ligne.article || 'Article' }}</div>
                                    <div class="text-xs text-slate-500">Prévu : {{ ligne.quantite_prevue }}</div>
                                </div>
                                <input
                                    v-model.number="ligne.quantite_livree"
                                    type="number"
                                    min="0"
                                    :max="ligne.quantite_prevue"
                                    class="input w-24 text-center"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-4 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                            @click="fermerModalClotureArret"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            :disabled="enregistrementClotureArret || !clotureArret.rapport"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span
                                v-if="enregistrementClotureArret"
                                class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                            ></span>
                            {{ enregistrementClotureArret ? 'Clôture…' : "Clôturer l'arrêt" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Configuration / Affectation Livraison -->
        <div
            v-if="modalConfigurationLivraison"
            class="fixed inset-0 z-50 flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
        >
            <div class="mx-auto my-4 w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5 sm:my-8">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-blue-900 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-48 w-48 rounded-full bg-blue-500/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 left-10 h-48 w-48 rounded-full bg-indigo-500/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                🚚
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-bold tracking-tight sm:text-xl">Configurer la livraison</h3>
                                    <span
                                        class="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-blue-100 uppercase ring-1 ring-white/15"
                                    >
                                        Affectation
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-slate-300">Choisissez le livreur et définissez le parcours de remise.</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-mono font-semibold text-white ring-1 ring-white/15"
                                    >
                                        {{ livraisonAConfigurer?.code_livraison || '—' }}
                                    </span>
                                    <span
                                        class="inline-flex min-w-0 items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-slate-100 ring-1 ring-white/15"
                                    >
                                        <span aria-hidden="true">👤</span>
                                        <span class="truncate">{{
                                            livraisonAConfigurer?.client?.nom ||
                                            (typeof livraisonAConfigurer?.client === 'string' ? livraisonAConfigurer.client : 'Client')
                                        }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            aria-label="Fermer"
                            @click="fermerConfigurationLivraison"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Contenu -->
                <div class="max-h-[calc(100vh-15rem)] overflow-y-auto bg-slate-50/70 px-5 py-6 sm:px-6">
                    <!-- Chargement -->
                    <div v-if="chargementConfiguration" class="space-y-5">
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 animate-pulse rounded-xl bg-slate-200"></span>
                                <div class="flex-1 space-y-2">
                                    <div class="h-3 w-40 animate-pulse rounded-full bg-slate-200"></div>
                                    <div class="h-2.5 w-64 max-w-full animate-pulse rounded-full bg-slate-100"></div>
                                </div>
                            </div>
                            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="h-11 animate-pulse rounded-xl bg-slate-100"></div>
                                <div class="h-11 animate-pulse rounded-xl bg-slate-100"></div>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="h-3 w-48 animate-pulse rounded-full bg-slate-200"></div>
                            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="h-28 animate-pulse rounded-2xl bg-slate-100"></div>
                                <div class="h-28 animate-pulse rounded-2xl bg-slate-100"></div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="space-y-5">
                        <!-- Affectation -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <header class="mb-4 flex items-start gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-lg text-blue-600 ring-1 ring-blue-100"
                                >
                                    🚛
                                </span>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">Affectation au livreur</h4>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Le livreur doit disposer d'un compte de connexion créé dans « Transporteurs ».
                                    </p>
                                </div>
                            </header>

                            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                <div>
                                    <label
                                        for="configuration-livreur"
                                        class="mb-1.5 flex items-center gap-1 text-xs font-semibold tracking-wide text-slate-600 uppercase"
                                    >
                                        Livreur <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <select
                                            id="configuration-livreur"
                                            v-model.number="configurationLivraison.transporteur_id"
                                            class="w-full appearance-none rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 pr-10 text-sm font-medium text-slate-800 shadow-sm transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 focus:outline-none"
                                        >
                                            <option value="">Sélectionner un livreur…</option>
                                            <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.id">
                                                {{ transporteur.nom }}
                                            </option>
                                        </select>
                                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-slate-400">▾</span>
                                    </div>
                                    <p
                                        v-if="transporteurSelectionne"
                                        class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700"
                                    >
                                        <span aria-hidden="true">✓</span> {{ transporteurSelectionne.nom }} affecté
                                    </p>
                                    <p v-else class="mt-2 text-xs text-slate-400">Aucun livreur sélectionné.</p>
                                </div>

                                <div>
                                    <span class="mb-1.5 flex items-center gap-1 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                                        Géolocalisation
                                    </span>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="configurationLivraison.geolocalisation = true"
                                            :class="[
                                                'flex items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-sm font-semibold transition',
                                                configurationLivraison.geolocalisation
                                                    ? 'border-blue-600 bg-blue-50 text-blue-700 ring-1 ring-blue-600/20'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50',
                                            ]"
                                        >
                                            <span aria-hidden="true">📍</span> Obligatoire
                                        </button>
                                        <button
                                            type="button"
                                            @click="configurationLivraison.geolocalisation = false"
                                            :class="[
                                                'flex items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-sm font-semibold transition',
                                                !configurationLivraison.geolocalisation
                                                    ? 'border-blue-600 bg-blue-50 text-blue-700 ring-1 ring-blue-600/20'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50',
                                            ]"
                                        >
                                            <span aria-hidden="true">🛰️</span> Non
                                        </button>
                                    </div>
                                    <p class="mt-2 text-xs text-slate-400">La position GPS sera exigée à chaque étape si activée.</p>
                                </div>
                            </div>
                        </section>

                        <!-- Mode de livraison -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <header class="mb-4 flex items-start gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-lg text-indigo-600 ring-1 ring-indigo-100"
                                >
                                    🗺️
                                </span>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">Mode de livraison <span class="text-rose-500">*</span></h4>
                                    <p class="mt-0.5 text-xs text-slate-500">Un point unique ou un parcours en plusieurs étapes.</p>
                                </div>
                            </header>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <button
                                    type="button"
                                    @click="
                                        configurationLivraison.mode_livraison = 'directe';
                                        changerModeConfiguration();
                                    "
                                    :class="[
                                        'group relative flex items-start gap-3 rounded-2xl border p-4 text-left transition',
                                        configurationLivraison.mode_livraison === 'directe'
                                            ? 'border-blue-500 bg-blue-50/70 ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50',
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg transition',
                                            configurationLivraison.mode_livraison === 'directe'
                                                ? 'bg-blue-600 text-white shadow-sm'
                                                : 'bg-slate-100 text-slate-500',
                                        ]"
                                    >
                                        📍
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2">
                                            <span class="font-semibold text-slate-900">Directe</span>
                                            <span
                                                v-if="configurationLivraison.mode_livraison === 'directe'"
                                                class="rounded-full bg-blue-600 px-1.5 py-0.5 text-[10px] font-bold text-white"
                                            >
                                                ✓
                                            </span>
                                        </span>
                                        <span class="mt-1 block text-xs leading-relaxed text-slate-500">
                                            Un seul point de livraison, tous les articles y sont rattachés.
                                        </span>
                                    </span>
                                </button>

                                <button
                                    type="button"
                                    @click="
                                        configurationLivraison.mode_livraison = 'multi_points';
                                        changerModeConfiguration();
                                    "
                                    :class="[
                                        'group relative flex items-start gap-3 rounded-2xl border p-4 text-left transition',
                                        configurationLivraison.mode_livraison === 'multi_points'
                                            ? 'border-blue-500 bg-blue-50/70 ring-2 ring-blue-500/20'
                                            : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50',
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg transition',
                                            configurationLivraison.mode_livraison === 'multi_points'
                                                ? 'bg-blue-600 text-white shadow-sm'
                                                : 'bg-slate-100 text-slate-500',
                                        ]"
                                    >
                                        🗂️
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2">
                                            <span class="font-semibold text-slate-900">Multi-points</span>
                                            <span
                                                v-if="configurationLivraison.mode_livraison === 'multi_points'"
                                                class="rounded-full bg-blue-600 px-1.5 py-0.5 text-[10px] font-bold text-white"
                                            >
                                                ✓
                                            </span>
                                        </span>
                                        <span class="mt-1 block text-xs leading-relaxed text-slate-500">
                                            Plusieurs livraisons existantes regroupées dans une tournée ordonnée.
                                        </span>
                                    </span>
                                </button>
                            </div>
                        </section>

                        <!-- Mode directe -->
                        <section
                            v-if="configurationLivraison.mode_livraison === 'directe'"
                            class="overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-indigo-50/60 shadow-sm"
                        >
                            <div class="flex items-start gap-3 p-5">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-lg text-blue-600 shadow-sm ring-1 ring-blue-100"
                                >
                                    ✨
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-blue-900">Livraison directe</p>
                                        <span class="rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">Point unique</span>
                                    </div>
                                    <p class="mt-1 text-sm text-blue-700">
                                        Tous les articles seront automatiquement regroupés dans un point unique à l'adresse de livraison.
                                    </p>
                                    <div class="mt-3 flex flex-wrap gap-2 text-xs">
                                        <span class="rounded-lg bg-white/70 px-2.5 py-1 font-medium text-blue-700 ring-1 ring-blue-100">
                                            {{ lignesConfiguration.length }} article{{ lignesConfiguration.length > 1 ? 's' : '' }}
                                        </span>
                                        <span class="rounded-lg bg-white/70 px-2.5 py-1 font-medium text-blue-700 ring-1 ring-blue-100">
                                            {{ displayNumber(quantiteTotaleConfiguration) }} unité{{ quantiteTotaleConfiguration > 1 ? 's' : '' }}
                                        </span>
                                        <span class="rounded-lg bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                            ✓ Prêt à affecter
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Détails de la livraison -->
                            <div class="space-y-4 border-t border-blue-100/70 bg-white/60 p-5">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    <div class="rounded-xl bg-white p-3.5 ring-1 ring-blue-100">
                                        <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Client</p>
                                        <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ clientConfiguration }}</p>
                                    </div>
                                    <div class="rounded-xl bg-white p-3.5 ring-1 ring-blue-100">
                                        <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Bordereau</p>
                                        <p class="mt-1 truncate font-mono text-sm font-semibold text-slate-900">
                                            {{ referenceBordereauConfiguration }}
                                        </p>
                                    </div>
                                    <div class="rounded-xl bg-white p-3.5 ring-1 ring-blue-100">
                                        <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Statut</p>
                                        <p class="mt-1">
                                            <span
                                                :class="[
                                                    'inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                                    getStatutLivraisonClass(livraisonAConfigurer?.statut),
                                                ]"
                                            >
                                                {{ getStatutLivraisonLabel(livraisonAConfigurer?.statut) }}
                                            </span>
                                        </p>
                                    </div>
                                    <div class="rounded-xl bg-white p-3.5 ring-1 ring-blue-100">
                                        <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Date de livraison</p>
                                        <p class="mt-1 text-sm font-semibold text-slate-900">
                                            {{ formaterDate(livraisonAConfigurer?.date_livraison) }}
                                        </p>
                                    </div>
                                    <div class="rounded-xl bg-white p-3.5 ring-1 ring-blue-100">
                                        <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Date prévue</p>
                                        <p class="mt-1 text-sm font-semibold text-slate-900">
                                            {{ formaterDate(livraisonAConfigurer?.date_prevue) }}
                                        </p>
                                    </div>
                                    <div class="rounded-xl bg-white p-3.5 ring-1 ring-blue-100">
                                        <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Type</p>
                                        <p class="mt-1 text-sm font-semibold text-slate-900">
                                            {{ getTypeLabel(livraisonAConfigurer?.type_livraison) || '—' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="rounded-xl bg-white p-3.5 ring-1 ring-blue-100">
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Adresse de livraison</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">
                                        {{ livraisonAConfigurer?.adresse_livraison || 'Non renseignée' }}
                                    </p>
                                    <p v-if="livraisonAConfigurer?.contact_livraison" class="mt-1 text-xs text-slate-500">
                                        Contact : {{ livraisonAConfigurer.contact_livraison }}
                                    </p>
                                    <p v-if="livraisonAConfigurer?.remarques_livraison" class="mt-2 text-xs text-amber-700">
                                        📝 {{ livraisonAConfigurer.remarques_livraison }}
                                    </p>
                                </div>

                                <div class="overflow-hidden rounded-xl border border-blue-100 bg-white">
                                    <div class="flex items-center justify-between gap-3 border-b border-blue-100 bg-blue-50/60 px-4 py-3">
                                        <h5 class="text-sm font-semibold text-slate-800">Articles à livrer</h5>
                                        <span class="rounded-full bg-blue-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                                            {{ lignesConfiguration.length }}
                                        </span>
                                    </div>
                                    <div class="max-h-64 overflow-y-auto">
                                        <table class="min-w-full text-left text-sm">
                                            <thead
                                                class="sticky top-0 border-b border-slate-200 bg-white text-[10px] tracking-wide text-slate-500 uppercase"
                                            >
                                                <tr>
                                                    <th class="px-4 py-2.5 font-semibold">Article</th>
                                                    <th class="px-4 py-2.5 text-center font-semibold">Qté commandée</th>
                                                    <th class="px-4 py-2.5 text-center font-semibold">Qté livrée</th>
                                                    <th class="px-4 py-2.5 text-right font-semibold">Statut</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 bg-white">
                                                <tr
                                                    v-for="ligne in lignesConfiguration"
                                                    :key="ligne.id"
                                                    class="transition-colors hover:bg-blue-50/40"
                                                >
                                                    <td class="px-4 py-2.5">
                                                        <div class="text-sm font-medium text-slate-900">
                                                            {{ ligne.article?.nom || ligne.article?.designation || ligne.designation || ligne.article_nom || 'Article non trouvé' }}
                                                        </div>
                                                        <div class="text-xs text-slate-500">
                                                            {{ ligne.article?.code || ligne.article?.code_article || ligne.code_article || ligne.article_code || 'N/A' }}
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-2.5 text-center text-sm whitespace-nowrap text-slate-700">
                                                        {{
                                                            formaterQuantiteArticleLivraison(
                                                                ligne.quantite,
                                                                ligne.type_unite || ligne.article?.type_unite,
                                                                ligne.conditionnement || ligne.article?.conditionnement_nom || ligne.article?.conditionnement || ligne.article?.conditionnement_libelle,
                                                                ligne.article?.conditionnement_multiplicateur || ligne.conditionnement_multiplicateur || ligne.multiplicateur,
                                                                ligne.conditionnement_libelle || ligne.conditionnement || ligne.article?.conditionnement_libelle || ligne.article?.conditionnement_nom || ligne.article?.conditionnement,
                                                            )
                                                        }}
                                                    </td>
                                                    <td class="px-4 py-2.5 text-center text-sm font-semibold whitespace-nowrap text-slate-900">
                                                        {{
                                                            formaterQuantiteArticleLivraison(
                                                                ligne.quantite_livree || ligne.quantite,
                                                                ligne.type_unite || ligne.article?.type_unite,
                                                                ligne.conditionnement || ligne.article?.conditionnement_nom || ligne.article?.conditionnement || ligne.article?.conditionnement_libelle,
                                                                ligne.article?.conditionnement_multiplicateur || ligne.conditionnement_multiplicateur || ligne.multiplicateur,
                                                                ligne.conditionnement_libelle || ligne.conditionnement || ligne.article?.conditionnement_libelle || ligne.article?.conditionnement_nom || ligne.article?.conditionnement,
                                                            )
                                                        }}
                                                    </td>
                                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                                        <span
                                                            class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600"
                                                        >
                                                            {{ getStatutLabel(ligne.statut) || '—' }}
                                                        </span>
                                                    </td>
                                                </tr>
                                                <tr v-if="lignesConfiguration.length === 0">
                                                    <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-500">
                                                        Aucun article dans cette livraison.
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Mode multi-points : tournée -->
                        <section v-else class="space-y-4">
                            <div
                                class="relative overflow-hidden rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-blue-50 to-white p-5 shadow-sm"
                            >
                                <div class="pointer-events-none absolute -top-12 -right-10 h-32 w-32 rounded-full bg-indigo-200/40 blur-3xl"></div>

                                <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="flex items-start gap-3">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white text-xl shadow-sm ring-1 ring-indigo-100"
                                        >
                                            🧭
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-bold text-slate-900">Parcours de la tournée</h4>
                                                <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-semibold text-white">
                                                    {{ configurationLivraison.points.length }} arrêt{{
                                                        configurationLivraison.points.length > 1 ? 's' : ''
                                                    }}
                                                </span>
                                            </div>
                                            <p class="mt-1 max-w-xl text-xs leading-relaxed text-slate-600">
                                                Chaque point correspond à une livraison existante. Cliquez sur un point pour consulter, remplacer ou
                                                retirer la livraison associée.
                                            </p>
                                            <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-medium">
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-lg bg-white/80 px-2.5 py-1 text-slate-600 ring-1 ring-slate-200"
                                                >
                                                    📦 {{ nombreArticlesTournee }} article{{ nombreArticlesTournee > 1 ? 's' : '' }}
                                                </span>
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-lg bg-white/80 px-2.5 py-1 text-slate-600 ring-1 ring-slate-200"
                                                >
                                                    📊 {{ displayNumber(quantiteTotaleTournee) }} unité{{ quantiteTotaleTournee > 1 ? 's' : '' }}
                                                </span>
                                                <span
                                                    v-if="transporteurSelectionne"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 ring-1 ring-emerald-100"
                                                >
                                                    🧑‍✈️ {{ transporteurSelectionne.nom }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        @click="ouvrirAjoutPointTournee"
                                        class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700"
                                    >
                                        <span aria-hidden="true">＋</span> Ajouter un point
                                    </button>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-stretch overflow-x-auto pb-2">
                                    <template v-for="(point, pointIndex) in configurationLivraison.points" :key="point.id">
                                        <div class="flex items-center">
                                            <button
                                                type="button"
                                                @click="ouvrirModalPointTournee(pointIndex)"
                                                class="group relative flex w-60 shrink-0 flex-col rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md"
                                            >
                                                <div class="flex items-start justify-between gap-2">
                                                    <span
                                                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-sm font-bold text-white shadow-sm"
                                                    >
                                                        {{ pointIndex + 1 }}
                                                    </span>
                                                    <span
                                                        :class="getStatutLivraisonClass(point.statut)"
                                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                    >
                                                        {{ getStatutLivraisonLabel(point.statut) }}
                                                    </span>
                                                </div>
                                                <p class="mt-3 truncate text-sm font-semibold text-slate-900">{{ point.client_nom }}</p>
                                                <p class="mt-0.5 truncate font-mono text-xs text-slate-500">{{ point.code_livraison }}</p>
                                                <div class="mt-2 space-y-1 text-[11px]">
                                                    <p class="flex items-start gap-1.5 text-slate-600">
                                                        <span class="shrink-0" aria-hidden="true">📍</span>
                                                        <span class="line-clamp-2 min-w-0">
                                                            {{ point.adresse_livraison || 'Lieu non renseigné' }}
                                                        </span>
                                                    </p>
                                                    <p class="flex items-start gap-1.5 text-slate-500">
                                                        <span class="shrink-0" aria-hidden="true">📞</span>
                                                        <span class="min-w-0 truncate">
                                                            {{ point.contact_livraison || 'Contact non renseigné' }}
                                                        </span>
                                                    </p>
                                                </div>
                                                <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-[11px]">
                                                    <span class="text-slate-500">
                                                        📦 {{ point.nombre_articles }} article{{ point.nombre_articles > 1 ? 's' : '' }}
                                                    </span>
                                                    <span class="font-semibold text-indigo-600 group-hover:underline">Voir</span>
                                                </div>
                                            </button>

                                            <div
                                                v-if="pointIndex < configurationLivraison.points.length - 1"
                                                class="mx-1 flex w-8 shrink-0 items-center justify-center"
                                            >
                                                <span class="h-0.5 w-full rounded-full bg-gradient-to-r from-blue-300 to-indigo-300"></span>
                                            </div>
                                        </div>
                                    </template>

                                    <div v-if="configurationLivraison.points.length" class="mx-1 flex w-6 shrink-0 items-center justify-center">
                                        <span class="h-0.5 w-full rounded-full bg-gradient-to-r from-indigo-300 to-slate-200"></span>
                                    </div>

                                    <button
                                        type="button"
                                        @click="ouvrirAjoutPointTournee"
                                        class="flex w-44 shrink-0 flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/60 px-4 py-5 text-center transition hover:border-indigo-300 hover:bg-indigo-50/50"
                                    >
                                        <span
                                            class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-lg text-indigo-600 shadow-sm ring-1 ring-slate-200"
                                        >
                                            ＋
                                        </span>
                                        <span class="text-xs font-semibold text-slate-600">Ajouter un point</span>
                                        <span class="text-[10px] text-slate-400">Livraison en préparation</span>
                                    </button>
                                </div>

                                <div
                                    v-if="!configurationLivraison.points.length"
                                    class="mt-3 rounded-xl bg-slate-50 px-4 py-3 text-center text-xs text-slate-500"
                                >
                                    Aucun point pour le moment. Ajoutez une livraison en préparation pour démarrer la tournée.
                                </div>
                                <p v-else class="mt-2 text-[11px] text-slate-400">
                                    Astuce : cliquez sur un point pour consulter la livraison, la remplacer ou la retirer du parcours.
                                </p>
                            </div>
                        </section>
                    </div>
                </div>

                <!-- Pied de page -->
                <div class="border-t border-slate-200 bg-white px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-xs text-slate-500">
                            <span
                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[11px] text-blue-600 ring-1 ring-blue-100"
                            >
                                ℹ️
                            </span>
                            <span v-if="configurationLivraison.mode_livraison === 'multi_points'">
                                {{ configurationLivraison.points.length }} arrêt{{ configurationLivraison.points.length > 1 ? 's' : '' }} ·
                                {{ nombreArticlesTournee }} article{{ nombreArticlesTournee > 1 ? 's' : '' }} ·
                                {{ displayNumber(quantiteTotaleTournee) }} unité{{ quantiteTotaleTournee > 1 ? 's' : '' }}
                            </span>
                            <span v-else>
                                Livraison directe · {{ lignesConfiguration.length }} article{{ lignesConfiguration.length > 1 ? 's' : '' }}
                            </span>
                        </p>
                        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
                            <button
                                type="button"
                                @click="fermerConfigurationLivraison"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                @click="soumettreConfiguration"
                                :disabled="enregistrementConfiguration || chargementConfiguration"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span
                                    v-if="enregistrementConfiguration"
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                                ></span>
                                {{ libelleActionConfiguration }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Point de Tournée -->
        <div
            v-if="modalPointTournee"
            class="fixed inset-0 z-[70] flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
            @click.self="fermerModalPointTournee"
        >
            <div class="mx-auto my-4 w-full max-w-2xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-blue-600 via-indigo-600 to-indigo-700 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-6 h-40 w-40 rounded-full bg-indigo-300/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                {{ pointTourneeEnCours ? '📝' : modeRecherchePointTournee ? '🔎' : '📍' }}
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-bold tracking-tight sm:text-xl">
                                        {{ titreModalPointTournee }}
                                    </h3>
                                    <span
                                        class="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-blue-100 uppercase ring-1 ring-white/15"
                                    >
                                        {{ modeRecherchePointTournee ? 'Sélection' : 'Arrêt de tournée' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-blue-100">
                                    {{ sousTitreModalPointTournee }}
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            aria-label="Fermer"
                            @click="fermerModalPointTournee"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Contenu -->
                <div class="max-h-[calc(100vh-15rem)] overflow-y-auto bg-slate-50/70 px-5 py-5 sm:px-6">
                    <!-- Mode recherche -->
                    <div v-if="modeRecherchePointTournee" class="space-y-4">
                        <template v-if="pointTourneeEnCours">
                            <div class="rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-blue-50 to-white p-4 shadow-sm">
                                <div class="flex items-start gap-3">
                                    <span
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-xl shadow-sm ring-1 ring-indigo-100"
                                    >
                                        🚚
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="truncate text-sm font-bold text-slate-900">{{ pointTourneeEnCours.client_nom }}</p>
                                            <span
                                                :class="getStatutLivraisonClass(pointTourneeEnCours.statut)"
                                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                            >
                                                {{ getStatutLivraisonLabel(pointTourneeEnCours.statut) }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 font-mono text-xs text-slate-500">
                                            {{ pointTourneeEnCours.code_livraison }} · {{ pointTourneeEnCours.bordereau_reference }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            📦 {{ pointTourneeEnCours.nombre_articles }} article{{
                                                pointTourneeEnCours.nombre_articles > 1 ? 's' : ''
                                            }}
                                            · {{ displayNumber(pointTourneeEnCours.quantite_totale) }} unité{{
                                                pointTourneeEnCours.quantite_totale > 1 ? 's' : ''
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 ring-1 ring-blue-100"
                                    >
                                        📍
                                    </span>
                                    <p class="text-xs font-bold text-slate-800">Lieu et contact de livraison</p>
                                </div>
                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="adresse-point-tournee" class="mb-1.5 block text-xs font-semibold text-slate-600">
                                            Lieu de livraison <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            id="adresse-point-tournee"
                                            v-model="adressePointTournee"
                                            type="text"
                                            placeholder="Ex : Dépôt Douala, Rue 12"
                                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label for="contact-point-tournee" class="mb-1.5 block text-xs font-semibold text-slate-600">
                                            Contact de livraison <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            id="contact-point-tournee"
                                            v-model="contactPointTournee"
                                            type="text"
                                            placeholder="Ex : M. Ngono — 6 99 00 00 00"
                                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 focus:outline-none"
                                        />
                                    </div>
                                </div>
                                <p class="mt-2 text-[11px] text-slate-400">
                                    Ces informations seront enregistrées sur la livraison et reprises sur la feuille de route.
                                </p>
                            </div>

                            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <button
                                    type="button"
                                    @click="annulerSelectionPointTournee"
                                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                >
                                    ← Retour à la recherche
                                </button>
                                <button
                                    type="button"
                                    @click="confirmerPointTournee"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700"
                                >
                                    {{ pointTourneeActif === null ? 'Ajouter ce point' : 'Remplacer ce point' }}
                                </button>
                            </div>
                        </template>

                        <template v-else>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600"> Rechercher une livraison en préparation </label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400" aria-hidden="true">
                                        🔎
                                    </span>
                                    <input
                                        ref="champRecherchePointTournee"
                                        v-model="recherchePointTournee"
                                        type="search"
                                        placeholder="Code livraison, client ou bordereau…"
                                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 focus:outline-none"
                                    />
                                </div>
                                <p class="mt-2 text-[11px] text-slate-400">
                                    Les livraisons déjà présentes dans le parcours ou rattachées à une tournée sont masquées.
                                </p>
                            </div>

                            <div v-if="chargementRecherchePointTournee" class="space-y-2">
                                <div v-for="i in 3" :key="i" class="h-20 animate-pulse rounded-2xl bg-white ring-1 ring-slate-100"></div>
                            </div>

                            <div
                                v-else-if="recherchePointTournee.trim().length < 2"
                                class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-10 text-center"
                            >
                                <span class="text-3xl" aria-hidden="true">🔎</span>
                                <p class="mt-2 text-sm font-semibold text-slate-700">Saisissez au moins 2 caractères</p>
                                <p class="mt-1 text-xs text-slate-500">La recherche porte sur le code de livraison et le nom du client.</p>
                            </div>

                            <div
                                v-else-if="!resultatsRecherchePointTournee.length"
                                class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-10 text-center"
                            >
                                <span class="text-3xl" aria-hidden="true">📭</span>
                                <p class="mt-2 text-sm font-semibold text-slate-700">Aucune livraison trouvée</p>
                                <p class="mt-1 text-xs text-slate-500">Essayez un autre code ou vérifiez que la livraison est bien en préparation.</p>
                            </div>

                            <div v-else class="space-y-2">
                                <p class="px-1 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                    {{ resultatsRecherchePointTournee.length }} résultat{{ resultatsRecherchePointTournee.length > 1 ? 's' : '' }}
                                </p>
                                <button
                                    v-for="resultat in resultatsRecherchePointTournee"
                                    :key="resultat.id"
                                    type="button"
                                    :disabled="chargementDetailPointTournee"
                                    class="group flex w-full items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50/40 disabled:cursor-not-allowed disabled:opacity-60"
                                    @click="selectionnerLivraisonPointTournee(resultat)"
                                >
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-lg text-indigo-600 ring-1 ring-indigo-100"
                                    >
                                        🚚
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="truncate text-sm font-semibold text-slate-900">{{ resultat.code_livraison }}</span>
                                            <span
                                                :class="getStatutLivraisonClass(resultat.statut)"
                                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                            >
                                                {{ getStatutLivraisonLabel(resultat.statut) }}
                                            </span>
                                        </span>
                                        <span class="mt-1 block truncate text-xs text-slate-500">
                                            {{ resultat.client }} · {{ resultat.bordereau_reference }}
                                        </span>
                                        <span class="mt-1 block text-[11px] text-slate-400">
                                            📅 {{ resultat.date_prevue || resultat.date_livraison || '—' }}
                                        </span>
                                    </span>
                                    <span
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400 transition group-hover:bg-indigo-600 group-hover:text-white"
                                    >
                                        <span
                                            v-if="chargementDetailPointTournee && livraisonEnCoursSelection === resultat.id"
                                            class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"
                                        ></span>
                                        <span v-else>→</span>
                                    </span>
                                </button>
                            </div>
                        </template>
                    </div>

                    <!-- Mode détails -->
                    <div v-else-if="pointTourneeSelectionne" class="space-y-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-sm font-bold text-white shadow-sm"
                                    >
                                        {{ pointTourneeActif + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-base font-bold text-slate-900">{{ pointTourneeSelectionne.client_nom }}</p>
                                        <p class="mt-0.5 font-mono text-xs text-slate-500">
                                            {{ pointTourneeSelectionne.code_livraison }}
                                        </p>
                                    </div>
                                </div>
                                <span
                                    :class="getStatutLivraisonClass(pointTourneeSelectionne.statut)"
                                    class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                >
                                    {{ getStatutLivraisonLabel(pointTourneeSelectionne.statut) }}
                                </span>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Bordereau</p>
                                    <p class="mt-1 truncate font-mono text-sm font-semibold text-slate-900">
                                        {{ pointTourneeSelectionne.bordereau_reference }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Articles</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">{{ pointTourneeSelectionne.nombre_articles }}</p>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Quantité</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">
                                        {{ displayNumber(pointTourneeSelectionne.quantite_totale) }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Date prévue</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-900">
                                        {{ formaterDate(pointTourneeSelectionne.date_prevue) }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3 sm:col-span-2">
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Contact</p>
                                    <p class="mt-1 truncate text-sm font-semibold text-slate-900">
                                        {{ pointTourneeSelectionne.contact_livraison || '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center gap-2">
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-sm text-blue-600 ring-1 ring-blue-100"
                                >
                                    📍
                                </span>
                                <p class="text-xs font-bold text-slate-800">Lieu et contact de livraison</p>
                            </div>
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="adresse-point-detail" class="mb-1.5 block text-xs font-semibold text-slate-600">
                                        Lieu de livraison <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        id="adresse-point-detail"
                                        v-model="pointTourneeSelectionne.adresse_livraison"
                                        type="text"
                                        placeholder="Ex : Dépôt Douala, Rue 12"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact-point-detail" class="mb-1.5 block text-xs font-semibold text-slate-600">
                                        Contact de livraison <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        id="contact-point-detail"
                                        v-model="pointTourneeSelectionne.contact_livraison"
                                        type="text"
                                        placeholder="Ex : M. Ngono — 6 99 00 00 00"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 focus:outline-none"
                                    />
                                </div>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-400">
                                Ces informations seront enregistrées sur la livraison et reprises sur la feuille de route.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <button
                                type="button"
                                @click="retirerPointTournee"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-100 bg-white px-4 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50"
                            >
                                🗑️ Retirer du parcours
                            </button>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <button
                                    type="button"
                                    @click="activerRecherchePointTournee"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                >
                                    🔄 Changer ce point
                                </button>
                                <button
                                    type="button"
                                    @click="enregistrerCoordonneesPointTournee"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700"
                                >
                                    💾 Enregistrer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pied de page -->
                <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:px-6">
                    <p class="hidden text-xs text-slate-400 sm:block">Les points suivent l'ordre du parcours.</p>
                    <button
                        type="button"
                        @click="fermerModalPointTournee"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Fermer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Confirmation Création Tournée -->
        <div
            v-if="modalConfirmationTournee"
            class="fixed inset-0 z-[80] flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
            @click.self="fermerConfirmationTournee"
        >
            <div class="mx-auto my-4 w-full max-w-3xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5 sm:my-8">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-900 to-blue-900 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-48 w-48 rounded-full bg-indigo-500/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 left-10 h-48 w-48 rounded-full bg-blue-500/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                🧭
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-bold tracking-tight sm:text-xl">Confirmer la création de la tournée</h3>
                                    <span
                                        class="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-indigo-100 uppercase ring-1 ring-white/15"
                                    >
                                        {{ confirmationTournee.source === 'bordereaux' ? 'Bordereaux' : 'Livraisons' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-indigo-100">Vérifiez le parcours et les coordonnées de chaque arrêt avant de valider.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white disabled:opacity-50"
                            aria-label="Fermer"
                            :disabled="enregistrementTournee"
                            @click="fermerConfirmationTournee"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="relative mt-4 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                        <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                            <p class="text-[10px] font-semibold tracking-wide text-indigo-200 uppercase">Date</p>
                            <p class="mt-0.5 font-semibold text-white">{{ formaterDate(confirmationTournee.date_tournee) }}</p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                            <p class="text-[10px] font-semibold tracking-wide text-indigo-200 uppercase">Livreur</p>
                            <p class="mt-0.5 truncate font-semibold text-white">
                                {{ confirmationTournee.transporteur_nom || 'Non affecté' }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                            <p class="text-[10px] font-semibold tracking-wide text-indigo-200 uppercase">Arrêts</p>
                            <p class="mt-0.5 font-semibold text-white">{{ confirmationTournee.points.length }}</p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                            <p class="text-[10px] font-semibold tracking-wide text-indigo-200 uppercase">Géolocalisation</p>
                            <p class="mt-0.5 font-semibold text-white">
                                {{ confirmationTournee.geolocalisation ? 'Activée' : 'Désactivée' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Contenu -->
                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div class="flex items-start gap-3 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4">
                        <span class="text-lg" aria-hidden="true">💡</span>
                        <p class="text-sm text-indigo-900">
                            Chaque arrêt reste une livraison distincte avec son propre bordereau. La tournée sera créée au statut
                            <span class="font-semibold">planifiée</span> et le livreur affecté à tous les arrêts.
                        </p>
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3">
                            <h4 class="text-sm font-semibold text-slate-800">Parcours de la tournée</h4>
                            <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                                {{ confirmationTournee.points.length }} arrêt{{ confirmationTournee.points.length > 1 ? 's' : '' }}
                            </span>
                        </div>
                        <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                            <div v-for="point in confirmationTournee.points" :key="point.ordre" class="flex items-start gap-3 px-4 py-3.5">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-xs font-bold text-white shadow-sm"
                                >
                                    {{ point.ordre }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ point.client_nom || 'Client inconnu' }}</p>
                                        <span
                                            class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600 ring-1 ring-slate-200"
                                        >
                                            {{ point.bordereau_reference || point.code_livraison || '—' }}
                                        </span>
                                    </div>
                                    <p class="mt-1 flex items-start gap-1.5 text-xs text-slate-600">
                                        <span aria-hidden="true">📍</span>
                                        <span class="min-w-0">{{ point.adresse_livraison || 'Lieu non renseigné' }}</span>
                                    </p>
                                    <p class="mt-0.5 flex items-start gap-1.5 text-xs text-slate-500">
                                        <span aria-hidden="true">📞</span>
                                        <span class="min-w-0">{{ point.contact_livraison || 'Contact non renseigné' }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="confirmationTournee.observations" class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                        <p class="text-[11px] font-semibold tracking-wide text-amber-700 uppercase">Observations</p>
                        <p class="mt-1 text-sm whitespace-pre-line text-amber-900">{{ confirmationTournee.observations }}</p>
                    </div>
                </div>

                <!-- Pied de page -->
                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                >
                    <p class="text-xs text-slate-500">La tournée ne pourra être modifiée qu'en annulant les livraisons concernées.</p>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button
                            type="button"
                            :disabled="enregistrementTournee"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                            @click="fermerConfirmationTournee"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            :disabled="enregistrementTournee"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700 disabled:cursor-not-allowed disabled:opacity-70"
                            @click="confirmerCreationTournee"
                        >
                            <span
                                v-if="enregistrementTournee"
                                class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                            ></span>
                            <span v-else aria-hidden="true">✅</span>
                            {{ enregistrementTournee ? 'Création…' : 'Confirmer la tournée' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Confirmation Création Livraison -->
        <div
            v-if="modalConfirmationCreationLivraison"
            class="fixed inset-0 z-[80] flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
        >
            <div class="mx-auto my-4 w-full max-w-2xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-blue-600 via-indigo-600 to-indigo-700 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-6 h-40 w-40 rounded-full bg-indigo-300/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                🚚
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold tracking-tight sm:text-xl">Confirmer la création</h3>
                                <p class="mt-1 text-sm text-blue-100">Vérifiez les informations avant de créer la livraison.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            aria-label="Fermer"
                            @click="fermerModalConfirmationCreationLivraison"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="relative mt-4 flex flex-wrap items-center gap-2 text-xs">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-mono font-semibold text-white ring-1 ring-white/15"
                        >
                            {{ detailsBordereau?.numero_bordereau || '—' }}
                        </span>
                        <span class="inline-flex min-w-0 items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-blue-50 ring-1 ring-white/15">
                            <span aria-hidden="true">👤</span>
                            <span class="truncate">{{ clientCreationLivraison }}</span>
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-400/20 px-2.5 py-1 font-semibold text-amber-50 ring-1 ring-amber-200/30"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                            En préparation
                        </span>
                    </div>
                </div>

                <!-- Contenu -->
                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date de livraison</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ formaterDate(formLivraison.date_livraison) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Type de livraison</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ formLivraison.type_livraison || '—' }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date prévue</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900">
                                {{ formaterDate(formLivraison.date_prevue) }}
                                <span v-if="formLivraison.heure_prevue" class="font-normal text-slate-500">· {{ formLivraison.heure_prevue }}</span>
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Transporteur</p>
                            <p class="mt-1 truncate text-sm font-semibold text-slate-900">
                                {{ transporteurCreationLivraison?.nom || transporteurCreationLivraison?.libelle || 'Non affecté' }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="flex items-start gap-3">
                            <span class="text-lg" aria-hidden="true">📍</span>
                            <div class="min-w-0 text-sm">
                                <p class="font-semibold text-slate-800">Adresse de livraison</p>
                                <p class="mt-0.5 text-slate-600">{{ formLivraison.adresse_livraison || '—' }}</p>
                                <p v-if="formLivraison.contact_livraison" class="mt-1 text-xs text-slate-500">
                                    Contact : {{ formLivraison.contact_livraison }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-2xl border border-blue-100 bg-blue-50/70 p-4 text-center">
                            <p class="text-[11px] font-semibold tracking-wide text-blue-700 uppercase">Articles</p>
                            <p class="mt-1 text-xl font-bold text-blue-900 tabular-nums">{{ formLivraison.articles.length }}</p>
                        </div>
                        <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 text-center">
                            <p class="text-[11px] font-semibold tracking-wide text-indigo-700 uppercase">Quantité</p>
                            <p class="mt-1 text-xl font-bold text-indigo-900 tabular-nums">{{ displayNumber(totalArticlesLivraison) }}</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4 text-center">
                            <p class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase">Montant TTC</p>
                            <p class="mt-1 text-lg font-bold text-emerald-900 tabular-nums">{{ formaterPrix(montantTotalLivraison) }} FCFA</p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3">
                            <h4 class="text-sm font-semibold text-slate-800">Articles à vérifier</h4>
                            <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                                {{ formLivraison.articles.length }}
                            </span>
                        </div>
                        <div class="max-h-64 overflow-y-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="sticky top-0 border-b border-slate-200 bg-white text-[11px] tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-2.5 font-semibold">Article</th>
                                        <th class="px-4 py-2.5 text-center font-semibold">Qté</th>
                                        <th class="px-4 py-2.5 text-center font-semibold">Conditionnement</th>
                                        <th class="px-4 py-2.5 text-right font-semibold">P.U. TTC</th>
                                        <th class="px-4 py-2.5 text-right font-semibold">Montant TTC</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="(article, index) in formLivraison.articles" :key="index" class="hover:bg-slate-50/70">
                                        <td class="px-4 py-2.5">
                                            <div class="text-sm font-medium text-slate-900">{{ article.designation || 'Article non trouvé' }}</div>
                                            <div class="text-xs text-slate-500">{{ article.code_article || 'N/A' }}</div>
                                        </td>
                                        <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                            <span class="inline-flex min-w-[2.5rem] items-center justify-center rounded-full bg-blue-50 px-2.5 py-1 text-sm font-semibold text-blue-700 ring-1 ring-blue-100">
                                                {{ displayNumber(article.quantite_livree || 0) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-center text-sm text-slate-600">
                                            <span class="inline-flex rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">
                                                {{ article.conditionnement || (article.type_unite === 'piece' ? 'Pièce' : 'Pack') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right text-sm whitespace-nowrap text-slate-700">
                                            {{ formaterPrix(article.prix_unitaire_ttc) }} FCFA
                                        </td>
                                        <td class="px-4 py-2.5 text-right text-sm font-semibold whitespace-nowrap text-emerald-700">
                                            {{ formaterPrix(article.montant_ttc) }} FCFA
                                        </td>
                                    </tr>
                                    <tr v-if="formLivraison.articles.length === 0">
                                        <td colspan="5" class="px-4 py-6 text-center text-sm text-slate-500">Aucun article à livrer.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                        <span class="text-lg" aria-hidden="true">ℹ️</span>
                        <p class="text-xs leading-relaxed text-amber-800">
                            La livraison sera créée au statut <span class="font-semibold">« En préparation »</span>. Vous pourrez ensuite l'affecter à
                            un transporteur et la démarrer.
                        </p>
                    </div>
                </div>

                <!-- Pied de page -->
                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6"
                >
                    <button
                        type="button"
                        @click="fermerModalConfirmationCreationLivraison"
                        :disabled="enregistrementLivraison"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        @click="confirmerCreationLivraison"
                        :disabled="enregistrementLivraison"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span v-if="enregistrementLivraison" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        {{ enregistrementLivraison ? 'Création…' : 'Créer la livraison' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Annulation Livraison -->
        <div
            v-if="modalAnnulationLivraison"
            class="fixed inset-0 z-[60] flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
        >
            <div class="mx-auto my-4 w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-rose-600 to-red-700 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-6 h-40 w-40 rounded-full bg-rose-300/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                ⚠️
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold tracking-tight sm:text-xl">Annuler la livraison</h3>
                                <p class="mt-1 text-sm text-rose-100">Cette action est définitive et ne peut pas être annulée.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            aria-label="Fermer"
                            @click="fermerModalAnnulationLivraison"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="relative mt-4 flex flex-wrap items-center gap-2 text-xs">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-mono font-semibold text-white ring-1 ring-white/15"
                        >
                            {{ livraisonAAnnuler?.code_livraison || '—' }}
                        </span>
                        <span class="inline-flex min-w-0 items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-rose-50 ring-1 ring-white/15">
                            <span aria-hidden="true">👤</span>
                            <span class="truncate">{{
                                livraisonAAnnuler?.client?.nom ||
                                (typeof livraisonAAnnuler?.client === 'string' ? livraisonAAnnuler.client : 'Client')
                            }}</span>
                        </span>
                    </div>
                </div>

                <!-- Contenu -->
                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div
                        :class="[
                            'flex items-start gap-3 rounded-2xl border p-4',
                            livraisonAAnnuler?.statut === 'en_cours' ? 'border-amber-200 bg-amber-50/70' : 'border-blue-100 bg-blue-50/70',
                        ]"
                    >
                        <span class="text-lg" aria-hidden="true">
                            {{ livraisonAAnnuler?.statut === 'en_cours' ? '📦' : '📋' }}
                        </span>
                        <div class="min-w-0 text-sm">
                            <p :class="['font-semibold', livraisonAAnnuler?.statut === 'en_cours' ? 'text-amber-800' : 'text-blue-800']">
                                {{ livraisonAAnnuler?.statut === 'en_cours' ? 'Stock restauré automatiquement' : 'Bordereau remis en validé' }}
                            </p>
                            <p
                                :class="[
                                    'mt-1 text-xs leading-relaxed',
                                    livraisonAAnnuler?.statut === 'en_cours' ? 'text-amber-700' : 'text-blue-700',
                                ]"
                            >
                                {{
                                    livraisonAAnnuler?.statut === 'en_cours'
                                        ? 'La livraison étant en cours, les quantités déjà sorties seront réintégrées au stock.'
                                        : 'Le bordereau associé sera automatiquement replacé au statut « validé ».'
                                }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <label for="motif-annulation-livraison" class="mb-1.5 block text-sm font-semibold text-slate-700">
                            Motif de l'annulation <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="motif-annulation-livraison"
                            v-model="motifAnnulationLivraison"
                            rows="4"
                            maxlength="1000"
                            placeholder="Précisez la raison de l'annulation (obligatoire)…"
                            class="w-full resize-none rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 focus:outline-none"
                        ></textarea>
                        <div class="mt-1 flex items-center justify-between gap-3 text-xs">
                            <span class="text-slate-400">Ce motif sera enregistré pour la traçabilité.</span>
                            <span class="shrink-0 font-medium text-slate-400">{{ motifAnnulationLivraison.length }}/1000</span>
                        </div>
                    </div>
                </div>

                <!-- Pied de page -->
                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6"
                >
                    <button
                        type="button"
                        @click="fermerModalAnnulationLivraison"
                        :disabled="enregistrementAnnulationLivraison"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        @click="confirmerAnnulationLivraison"
                        :disabled="enregistrementAnnulationLivraison || !motifAnnulationLivraison.trim()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-rose-700 hover:to-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span
                            v-if="enregistrementAnnulationLivraison"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                        ></span>
                        {{ enregistrementAnnulationLivraison ? 'Annulation…' : "Confirmer l'annulation" }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Détails Livraison -->
        <div
            v-if="modalDetailsLivraison"
            class="fixed inset-0 z-[60] flex h-full w-full items-start justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
        >
            <div class="mx-auto my-4 w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-blue-600 via-indigo-600 to-indigo-700 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-6 h-40 w-40 rounded-full bg-indigo-300/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                🚚
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-bold tracking-tight sm:text-xl">Détails de la livraison</h3>
                                    <span
                                        class="rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-blue-100 uppercase ring-1 ring-white/15"
                                    >
                                        Suivi
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-blue-100">Informations, articles et progression de la livraison.</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-mono font-semibold text-white ring-1 ring-white/15"
                                    >
                                        {{ livraisonDetaillee?.code_livraison || 'Chargement…' }}
                                    </span>
                                    <span
                                        class="inline-flex min-w-0 items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-blue-50 ring-1 ring-white/15"
                                    >
                                        <span aria-hidden="true">👤</span>
                                        <span class="truncate">{{ livraisonDetaillee?.client?.nom || 'Client' }}</span>
                                    </span>
                                    <span
                                        v-if="livraisonDetaillee"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-semibold text-white ring-1 ring-white/15"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                        {{ getStatutLivraisonLabel(livraisonDetaillee.statut) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            aria-label="Fermer"
                            @click="fermerDetailsLivraison"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Contenu -->
                <div class="max-h-[calc(100vh-15rem)] overflow-y-auto bg-slate-50/70 px-5 py-6 sm:px-6">
                    <!-- Chargement -->
                    <div v-if="chargementDetailsLivraison" class="space-y-5">
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 animate-pulse rounded-xl bg-slate-200"></span>
                                <div class="flex-1 space-y-2">
                                    <div class="h-3 w-40 animate-pulse rounded-full bg-slate-200"></div>
                                    <div class="h-2.5 w-64 max-w-full animate-pulse rounded-full bg-slate-100"></div>
                                </div>
                            </div>
                            <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
                                <div class="h-20 animate-pulse rounded-xl bg-slate-100"></div>
                                <div class="h-20 animate-pulse rounded-xl bg-slate-100"></div>
                                <div class="h-20 animate-pulse rounded-xl bg-slate-100"></div>
                                <div class="h-20 animate-pulse rounded-xl bg-slate-100"></div>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="h-3 w-48 animate-pulse rounded-full bg-slate-200"></div>
                            <div class="mt-4 h-32 animate-pulse rounded-xl bg-slate-100"></div>
                        </div>
                    </div>

                    <div v-else-if="livraisonDetaillee" class="space-y-5">
                        <!-- Informations principales -->
                        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Statut</span>
                                    <span class="text-sm" aria-hidden="true">🚦</span>
                                </div>
                                <div class="mt-2">
                                    <span
                                        :class="[
                                            getStatutLivraisonClass(livraisonDetaillee.statut),
                                            'inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                        ]"
                                    >
                                        {{ getStatutLivraisonLabel(livraisonDetaillee.statut) }}
                                    </span>
                                </div>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Livreur</span>
                                    <span class="text-sm" aria-hidden="true">🧑‍✈️</span>
                                </div>
                                <p class="mt-2 truncate text-sm font-semibold text-slate-900">
                                    {{ livraisonDetaillee.transporteur?.nom || 'Non affecté' }}
                                </p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Mode</span>
                                    <span class="text-sm" aria-hidden="true">🗺️</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900">
                                    {{ livraisonDetaillee.tournee_id ? 'Tournée' : 'Individuelle (directe)' }}
                                </p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Géolocalisation</span>
                                    <span class="text-sm" aria-hidden="true">🛰️</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900">
                                    {{ livraisonDetaillee.geolocalisation ? 'Obligatoire' : 'Non' }}
                                </p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Client</span>
                                    <span class="text-sm" aria-hidden="true">👤</span>
                                </div>
                                <p class="mt-2 truncate text-sm font-semibold text-slate-900">{{ livraisonDetaillee.client?.nom || '—' }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Bordereau</span>
                                    <span class="text-sm" aria-hidden="true">📋</span>
                                </div>
                                <p class="mt-2 truncate font-mono text-sm font-semibold text-slate-900">
                                    {{ livraisonDetaillee.bordereau?.numero_bordereau || '—' }}
                                </p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Date prévue</span>
                                    <span class="text-sm" aria-hidden="true">📅</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900">{{ formaterDate(livraisonDetaillee.date_prevue) }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Date de livraison</span>
                                    <span class="text-sm" aria-hidden="true">📆</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900">{{ formaterDate(livraisonDetaillee.date_livraison) }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Type</span>
                                    <span class="text-sm" aria-hidden="true">🏷️</span>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-slate-900">{{ getTypeLabel(livraisonDetaillee.type_livraison) || '—' }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Progression</span>
                                    <span class="text-sm font-bold text-blue-700 tabular-nums">{{ livraisonDetaillee.progression || 0 }}%</span>
                                </div>
                                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        class="h-2 rounded-full bg-gradient-to-r from-blue-500 to-indigo-500 transition-all duration-300"
                                        :style="{ width: (livraisonDetaillee.progression || 0) + '%' }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Rattachement tournée / livraison individuelle -->
                        <button
                            v-if="livraisonDetaillee.tournee_id"
                            type="button"
                            class="group flex w-full flex-col gap-3 rounded-2xl border border-indigo-200 bg-gradient-to-br from-indigo-50 via-blue-50 to-white p-5 text-left shadow-sm transition hover:border-indigo-300 hover:shadow-md sm:flex-row sm:items-center sm:justify-between"
                            @click="ouvrirDetailTourneeDepuisLivraison(livraisonDetaillee)"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white text-xl shadow-sm ring-1 ring-indigo-100"
                                >
                                    🧭
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold text-slate-900">Livraison rattachée à une tournée</p>
                                        <span class="rounded-full bg-indigo-600 px-2 py-0.5 font-mono text-[11px] font-semibold text-white">
                                            {{ livraisonDetaillee.tournee?.code_tournee || livraisonDetaillee.code_tournee }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600">
                                        Cette livraison fait partie d'un parcours de
                                        {{ livraisonDetaillee.tournee?.livraisons_count || 'plusieurs' }} livraison{{
                                            (livraisonDetaillee.tournee?.livraisons_count || 2) > 1 ? 's' : ''
                                        }}. Cliquez pour voir les différents arrêts de la tournée.
                                    </p>
                                </div>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200 transition group-hover:bg-indigo-600 group-hover:text-white"
                            >
                                Voir les livraisons de la tournée →
                            </span>
                        </button>

                        <div v-else class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-600">
                                🚚
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-slate-900">Livraison individuelle</p>
                                    <span
                                        class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200"
                                    >
                                        Directe
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-600">
                                    Cette livraison se fait en un seul point et ne fait pas partie d'une tournée.
                                </p>
                            </div>
                        </div>

                        <!-- Adresse et remarques -->
                        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                            <div class="flex items-start gap-3 rounded-2xl border border-blue-100 bg-blue-50/70 p-4">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-lg text-blue-600 shadow-sm ring-1 ring-blue-100"
                                >
                                    📍
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-semibold tracking-wide text-blue-700 uppercase">Adresse de livraison</p>
                                    <p class="mt-1 text-sm font-semibold text-blue-900">
                                        {{ livraisonDetaillee.adresse_livraison || 'Adresse non renseignée' }}
                                    </p>
                                    <p v-if="livraisonDetaillee.contact_livraison" class="mt-1 text-xs text-blue-700">
                                        📞 {{ livraisonDetaillee.contact_livraison }}
                                    </p>
                                </div>
                            </div>
                            <div
                                class="flex items-start gap-3 rounded-2xl border p-4"
                                :class="livraisonDetaillee.remarques_livraison ? 'border-amber-200 bg-amber-50/70' : 'border-slate-200 bg-white'"
                            >
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg shadow-sm ring-1"
                                    :class="
                                        livraisonDetaillee.remarques_livraison
                                            ? 'bg-white text-amber-600 ring-amber-100'
                                            : 'bg-slate-50 text-slate-400 ring-slate-100'
                                    "
                                >
                                    📝
                                </span>
                                <div class="min-w-0">
                                    <p
                                        class="text-[10px] font-semibold tracking-wide uppercase"
                                        :class="livraisonDetaillee.remarques_livraison ? 'text-amber-700' : 'text-slate-500'"
                                    >
                                        Remarques
                                    </p>
                                    <p class="mt-1 text-sm" :class="livraisonDetaillee.remarques_livraison ? 'text-amber-900' : 'text-slate-400'">
                                        {{ livraisonDetaillee.remarques_livraison || 'Aucune remarque pour cette livraison.' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Articles -->
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-lg text-indigo-600 ring-1 ring-indigo-100"
                                    >
                                        📦
                                    </span>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-sm font-bold text-slate-900">Articles de la livraison</h4>
                                            <span
                                                class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-indigo-100"
                                            >
                                                {{ (livraisonDetaillee.articles || []).length }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-slate-500">Vérifiez les quantités commandées et livrées.</p>
                                    </div>
                                </div>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"
                                >
                                    Total : {{ displayNumber(quantiteTotaleDetailLivraison) }} unité{{ quantiteTotaleDetailLivraison > 1 ? 's' : '' }}
                                </span>
                            </div>
                            <div v-if="!(livraisonDetaillee.articles || []).length" class="px-5 py-8 text-center text-sm text-slate-500">
                                Aucun article dans cette livraison.
                            </div>
                            <div v-else class="max-h-80 overflow-y-auto">
                                <table class="min-w-full text-left text-sm">
                                    <thead
                                        class="sticky top-0 border-b border-slate-100 bg-slate-50 text-[10px] tracking-wide text-slate-500 uppercase"
                                    >
                                        <tr>
                                            <th class="px-5 py-3 font-semibold">Article</th>
                                            <th class="px-4 py-3 text-center font-semibold">Qté commandée</th>
                                            <th class="px-4 py-3 text-center font-semibold">Qté livrée</th>
                                            <th class="px-5 py-3 text-right font-semibold">Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr
                                            v-for="ligne in livraisonDetaillee.articles"
                                            :key="ligne.id"
                                            class="transition-colors hover:bg-indigo-50/40"
                                        >
                                            <td class="px-5 py-3">
                                                <div class="text-sm font-medium text-slate-900">
                                                    {{ ligne.article?.nom || ligne.article?.designation || ligne.designation || ligne.article_nom || 'Article #' + ligne.article_id }}
                                                </div>
                                                <div class="text-xs text-slate-500">{{ ligne.article?.code || ligne.article?.code_article || ligne.code_article || ligne.article_code || 'N/A' }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-center text-sm whitespace-nowrap text-slate-600">
                                                {{
                                                    formaterQuantiteArticleLivraison(
                                                        ligne.quantite,
                                                        ligne.type_unite || ligne.article?.type_unite,
                                                        ligne.conditionnement || ligne.article?.conditionnement_nom || ligne.article?.conditionnement || ligne.article?.conditionnement_libelle,
                                                        ligne.article?.conditionnement_multiplicateur || ligne.conditionnement_multiplicateur || ligne.multiplicateur,
                                                        ligne.conditionnement_libelle || ligne.conditionnement || ligne.article?.conditionnement_libelle || ligne.article?.conditionnement_nom || ligne.article?.conditionnement,
                                                    )
                                                }}
                                            </td>
                                            <td class="px-4 py-3 text-center text-sm font-semibold whitespace-nowrap text-slate-900">
                                                {{
                                                    formaterQuantiteArticleLivraison(
                                                        ligne.quantite_livree ?? ligne.quantite,
                                                        ligne.type_unite || ligne.article?.type_unite,
                                                        ligne.conditionnement || ligne.article?.conditionnement_nom || ligne.article?.conditionnement || ligne.article?.conditionnement_libelle,
                                                        ligne.article?.conditionnement_multiplicateur || ligne.conditionnement_multiplicateur || ligne.multiplicateur,
                                                        ligne.conditionnement_libelle || ligne.conditionnement || ligne.article?.conditionnement_libelle || ligne.article?.conditionnement_nom || ligne.article?.conditionnement,
                                                    )
                                                }}
                                            </td>
                                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                                <span
                                                    class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 ring-inset"
                                                >
                                                    {{ getStatutLabel(ligne.statut) || '—' }}
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Points d'étape -->
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-lg text-violet-600 ring-1 ring-violet-100"
                                >
                                    🗂️
                                </span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-bold text-slate-900">Points d'étape</h4>
                                        <span
                                            class="rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700 ring-1 ring-violet-100"
                                        >
                                            {{ (livraisonDetaillee.points || []).length }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">Parcours et validations de la livraison.</p>
                                </div>
                            </div>

                            <div v-if="!(livraisonDetaillee.points || []).length" class="px-5 py-8 text-center text-sm text-slate-500">
                                Aucun point configuré.
                            </div>
                            <div v-else class="space-y-3 p-4">
                                <div
                                    v-for="point in livraisonDetaillee.points"
                                    :key="point.id"
                                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:border-slate-300"
                                >
                                    <div
                                        class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-4 py-3.5"
                                    >
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-indigo-600 text-sm font-bold text-white shadow-sm"
                                            >
                                                {{ point.ordre }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">
                                                    {{ point.libelle || 'Point de livraison' }}
                                                </p>
                                                <p class="truncate text-xs text-slate-500">
                                                    {{ point.adresse || 'Adresse non renseignée' }}
                                                    <span v-if="point.contact"> — 📞 {{ point.contact }}</span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span
                                                :class="getStatutPointClass(point.statut)"
                                                class="rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                            >
                                                {{ getStatutPointLabel(point.statut) }}
                                            </span>
                                            <a
                                                v-if="lienItineraire(point)"
                                                :href="lienItineraire(point)"
                                                target="_blank"
                                                rel="noopener"
                                                class="rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700"
                                            >
                                                🧭 Itinéraire
                                            </a>
                                        </div>
                                    </div>

                                    <div
                                        v-if="point.rapport"
                                        class="m-4 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3.5 text-sm text-emerald-900"
                                    >
                                        <p class="font-semibold">Rapport de livraison</p>
                                        <p class="mt-1 whitespace-pre-line">{{ point.rapport }}</p>
                                        <p class="mt-2 text-xs text-emerald-700">
                                            Réceptionnaire : {{ point.receptionnaire || '—' }}
                                            <span v-if="point.valideur"> — Validé par {{ point.valideur.name }}</span>
                                            <span v-if="point.date_validation"> le {{ formaterDate(point.date_validation) }}</span>
                                        </p>
                                    </div>

                                    <div v-if="(point.articles || []).length" class="overflow-x-auto px-4 pb-4">
                                        <table class="min-w-full text-left text-sm">
                                            <thead>
                                                <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-500 uppercase">
                                                    <th class="px-2 py-2 font-semibold">Article</th>
                                                    <th class="px-2 py-2 text-center font-semibold">Quantité prévue</th>
                                                    <th class="px-2 py-2 text-center font-semibold">Quantité livrée</th>
                                                    <th class="px-2 py-2 font-semibold">Remarques</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <tr v-for="allocation in point.articles" :key="allocation.id">
                                                    <td class="px-2 py-2 text-slate-800">
                                                        {{ allocation.article?.nom || 'Article #' + allocation.article_id }}
                                                    </td>
                                                    <td class="px-2 py-2 text-center text-slate-600">
                                                        {{ allocation.quantite }} {{ allocation.type_unite || '' }}
                                                    </td>
                                                    <td class="px-2 py-2 text-center font-semibold text-slate-900">
                                                        {{ allocation.quantite_livree ?? '—' }}
                                                    </td>
                                                    <td class="px-2 py-2 text-slate-600">{{ allocation.remarques || '—' }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Journal GPS -->
                        <div
                            v-if="(livraisonDetaillee.positions || []).length"
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                        >
                            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-lg text-emerald-600 ring-1 ring-emerald-100"
                                >
                                    📡
                                </span>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">Journal GPS</h4>
                                    <p class="mt-0.5 text-xs text-slate-500">Historique des positions enregistrées.</p>
                                </div>
                            </div>
                            <div class="space-y-2 p-4">
                                <div
                                    v-for="position in livraisonDetaillee.positions"
                                    :key="position.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-sm"
                                >
                                    <div class="min-w-0">
                                        <span class="font-semibold text-slate-800">{{ getActionPositionLabel(position.action) }}</span>
                                        <span class="text-slate-500"> — {{ formaterDate(position.created_at) }}</span>
                                        <span
                                            v-if="position.derogation"
                                            class="ml-2 rounded-full bg-orange-100 px-2 py-0.5 text-[11px] font-semibold text-orange-800"
                                        >
                                            Dérogation
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a
                                            v-if="lienGoogleMaps(position.latitude, position.longitude)"
                                            :href="lienGoogleMaps(position.latitude, position.longitude)"
                                            target="_blank"
                                            rel="noopener"
                                            class="text-xs font-semibold text-blue-600 hover:underline"
                                        >
                                            Ouvrir dans Google Maps
                                        </a>
                                        <span v-else class="text-xs text-slate-400">Aucune coordonnée</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pied de page -->
                <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:px-6">
                    <p class="hidden text-xs text-slate-400 sm:block">
                        {{ livraisonDetaillee?.updated_at ? 'Dernière mise à jour : ' + formaterDate(livraisonDetaillee.updated_at) : '' }}
                    </p>
                    <button
                        type="button"
                        @click="fermerDetailsLivraison"
                        class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-blue-700 hover:to-indigo-700"
                    >
                        Fermer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Détails Bordereau -->
        <div
            v-if="modalDetailsBordereau"
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6"
        >
            <div class="mx-auto my-4 w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5 sm:my-8">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-900 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-48 w-48 rounded-full bg-blue-400/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-12 h-40 w-40 rounded-full bg-indigo-400/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur">
                                📋
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-bold tracking-tight sm:text-xl">Détails du bordereau</h3>
                                    <span
                                        v-if="bordereauSelectionne?.statut"
                                        :class="getStatutClass(bordereauSelectionne.statut)"
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold tracking-wide uppercase"
                                    >
                                        {{ bordereauSelectionne.statut }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-slate-300">Consultez les informations, les articles et le statut de ce bordereau.</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-mono font-semibold text-white ring-1 ring-white/15">
                                        {{ bordereauSelectionne?.numero_bordereau || '—' }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-medium text-slate-200 ring-1 ring-white/10">
                                        📅 {{ formaterDate(bordereauSelectionne?.date_bordereau) || 'Date non définie' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <button
                            @click="fermerModalDetails"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            title="Fermer"
                            aria-label="Fermer"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <div v-if="bordereauSelectionne" class="space-y-5 p-5 sm:p-6">
                    <SalesDocumentFilledFields :document="bordereauSelectionne" />

                    <!-- Résumé -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Client</p>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">
                                {{
                                    bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                        ? bordereauSelectionne.client.nom
                                        : typeof bordereauSelectionne.client === 'string'
                                          ? bordereauSelectionne.client
                                          : 'Client comptoir'
                                }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{
                                    bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                        ? bordereauSelectionne.client.code || 'Code non renseigné'
                                        : bordereauSelectionne.client_code || 'Code non renseigné'
                                }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Document de référence</p>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">
                                <span v-if="bordereauSelectionne.bon_commande">Bon de commande · {{ bordereauSelectionne.bon_commande.code_bon_commande }}</span>
                                <span v-else-if="bordereauSelectionne.facture">Facture · {{ bordereauSelectionne.facture.code_facture }}</span>
                                <span v-else-if="bordereauSelectionne.facture_normale">Facture · {{ bordereauSelectionne.facture_normale.code_facture }}</span>
                                <span v-else class="font-medium text-slate-500">N/A</span>
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Livraison prévue</p>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ formaterDate(bordereauSelectionne.date_livraison_prevue) || '—' }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ formaterHeure(bordereauSelectionne.heure_livraison) || 'Heure non définie' }}</p>
                        </div>
                        <div class="rounded-2xl border border-blue-200 bg-blue-50/60 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-blue-700 uppercase">Total à livrer</p>
                            <p class="mt-1.5 text-xl font-bold text-blue-700">{{ formaterTotalBordereauSelectionne(bordereauSelectionne) }}</p>
                            <p class="mt-0.5 text-xs text-blue-600/80">{{ (bordereauSelectionne.articles || []).length }} article{{ (bordereauSelectionne.articles || []).length > 1 ? 's' : '' }}</p>
                        </div>
                    </div>

                    <!-- Client / Logistique -->
                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">👤</span>
                                <h4 class="text-sm font-semibold text-slate-900">Informations client</h4>
                            </div>
                            <dl class="space-y-3">
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Client</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.nom
                                                : typeof bordereauSelectionne.client === 'string'
                                                  ? bordereauSelectionne.client
                                                  : 'Client comptoir'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Code client</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.code || 'N/A'
                                                : bordereauSelectionne.client_code || 'N/A'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Type</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.type || '—'
                                                : 'Comptoir'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Téléphone</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.telephone || 'Non spécifié'
                                                : bordereauSelectionne.contact_livraison || 'Non spécifié'
                                        }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Adresse</dt>
                                    <dd class="max-w-[70%] text-right text-sm font-medium text-slate-900">
                                        {{
                                            bordereauSelectionne.client && typeof bordereauSelectionne.client === 'object'
                                                ? bordereauSelectionne.client.adresse || 'Non spécifiée'
                                                : bordereauSelectionne.adresse_livraison || 'Non spécifiée'
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-blue-100">🚚</span>
                                <h4 class="text-sm font-semibold text-slate-900">Informations logistiques</h4>
                            </div>
                            <dl class="space-y-3">
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Adresse de livraison</dt>
                                    <dd class="max-w-[70%] text-right text-sm font-medium text-slate-900">{{ bordereauSelectionne.adresse_livraison || 'Non spécifiée' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Contact livraison</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ bordereauSelectionne.contact_livraison || 'Non spécifié' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Transporteur</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ bordereauSelectionne.transporteur?.nom || bordereauSelectionne.transporteur || 'Non spécifié' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Date prévue</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ formaterDate(bordereauSelectionne.date_livraison_prevue) || '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Heure</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ formaterHeure(bordereauSelectionne.heure_livraison) || 'Non spécifiée' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Articles -->
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">📦</span>
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-900">Articles à livrer</h4>
                                    <p class="text-xs text-slate-500">{{ (bordereauSelectionne.articles || []).length }} article{{ (bordereauSelectionne.articles || []).length > 1 ? 's' : '' }}</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-100">
                                Total : {{ formaterTotalBordereauSelectionne(bordereauSelectionne) }}
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="w-16 px-5 py-3 text-center text-[11px] font-semibold tracking-wide text-slate-500 uppercase">#</th>
                                        <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Article</th>
                                        <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Code</th>
                                        <th class="px-5 py-3 text-center text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Quantité</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="(ligne, index) in bordereauSelectionne.articles" :key="ligne.id" class="transition-colors hover:bg-slate-50/70">
                                        <td class="px-5 py-3.5 text-center text-sm font-medium text-slate-400">{{ index + 1 }}</td>
                                        <td class="px-5 py-3.5 text-sm font-medium text-slate-900">{{ ligne.article?.nom || ligne.designation || 'Article non trouvé' }}</td>
                                        <td class="px-5 py-3.5">
                                            <span class="inline-flex rounded-md bg-slate-100 px-2 py-1 font-mono text-xs text-slate-600">
                                                {{ ligne.article?.code || ligne.code_article || 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-center">
                                            <span
                                                class="inline-flex min-w-[3rem] items-center justify-center rounded-full px-3 py-1 text-sm font-semibold ring-1"
                                                :class="
                                                    (ligne.type_unite || 'pack') === 'pack'
                                                        ? 'bg-blue-50 text-blue-700 ring-blue-100'
                                                        : 'bg-emerald-50 text-emerald-700 ring-emerald-100'
                                                "
                                            >
                                                {{ formaterQuantiteLigne(ligne) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr v-if="!(bordereauSelectionne.articles || []).length">
                                        <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Aucun article.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Observations / Total -->
                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_320px]">
                        <div class="rounded-2xl border border-amber-200/80 bg-amber-50/60 p-5">
                            <div class="mb-2 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">📝</span>
                                <h4 class="text-sm font-semibold text-slate-900">Observations</h4>
                            </div>
                            <p class="text-sm leading-relaxed whitespace-pre-line text-slate-700">
                                {{ bordereauSelectionne.observations || 'Aucune observation renseignée.' }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-blue-200 bg-gradient-to-br from-blue-600 to-indigo-700 p-5 text-white shadow-sm">
                            <p class="text-[11px] font-semibold tracking-wide text-blue-100 uppercase">Total à livrer</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight">{{ formaterTotalBordereauSelectionne(bordereauSelectionne) }}</p>
                            <p class="mt-2 text-sm text-blue-100/90">Quantité totale des articles du bordereau.</p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex flex-col-reverse gap-3 border-t border-slate-200/80 bg-slate-50/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <button
                        @click="fermerModalDetails"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        Fermer
                    </button>
                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            @click="imprimerBordereau(bordereauSelectionne)"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition-colors hover:bg-blue-100"
                        >
                            <span>🖨️</span>
                            Imprimer
                        </button>
                        <button
                            v-if="bordereauSelectionne?.statut === 'brouillon' || bordereauSelectionne?.statut === 'en_attente'"
                            @click="validerBordereau(bordereauSelectionne)"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                        >
                            <span>✅</span>
                            Valider
                        </button>
                        <button
                            v-if="bordereauSelectionne?.statut === 'brouillon' || bordereauSelectionne?.statut === 'en_attente'"
                            @click="annulerBordereau(bordereauSelectionne)"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-rose-700"
                        >
                            <span>🚫</span>
                            Annuler
                        </button>
                        <button
                            v-if="bordereauSelectionne?.statut === 'valide'"
                            @click="creerLivraisonDepuisBordereau(bordereauSelectionne)"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-violet-700"
                        >
                            <span>🚚</span>
                            Créer la livraison
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Prévisualisation Bordereau -->
        <div v-if="modalPrevisualisation" class="fixed inset-0 z-[80] overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6">
            <div class="mx-auto my-4 w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5 sm:my-8">
                <!-- En-tête -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-900 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-48 w-48 rounded-full bg-blue-400/20 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-12 h-40 w-40 rounded-full bg-indigo-400/20 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                👁️
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-bold tracking-tight sm:text-xl">Prévisualisation du bordereau</h3>
                                    <span
                                        class="rounded-full bg-amber-400/20 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-amber-100 uppercase ring-1 ring-amber-300/30"
                                    >
                                        Brouillon
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-slate-300">Vérifiez les informations avant de créer le bordereau de livraison.</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-mono font-semibold text-white ring-1 ring-white/15"
                                    >
                                        {{ formBordereau.numero_bordereau || 'N° non généré' }}
                                    </span>
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 font-medium text-slate-200 ring-1 ring-white/10"
                                    >
                                        📅 {{ formaterDate(formBordereau.date_bordereau) || 'Date non définie' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <button
                            @click="fermerPrevisualisation"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white/80 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            title="Fermer"
                            aria-label="Fermer"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <div class="space-y-5 p-5 sm:p-6">
                    <!-- Résumé rapide -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Client</p>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ formBordereau.client_nom || '—' }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ formBordereau.agence_nom || 'Agence non renseignée' }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Document source</p>
                            <div class="mt-1.5">
                                <span
                                    v-if="formBordereau.type_document === 'facture_vente_directe'"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200"
                                >
                                    🟢 Facture vente directe
                                </span>
                                <span
                                    v-else-if="formBordereau.type_document === 'bon_commande'"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-200"
                                >
                                    🔵 Bon de commande
                                </span>
                                <span
                                    v-else-if="formBordereau.type_document === 'facture_normale'"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-200"
                                >
                                    🟣 Facture normale
                                </span>
                                <span v-else class="text-sm font-medium text-slate-500">—</span>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Livraison prévue</p>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ formaterDate(formBordereau.date_livraison_prevue) || '—' }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ formBordereau.heure_livraison ? `À ${formBordereau.heure_livraison}` : 'Heure non définie' }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-blue-200 bg-blue-50/60 p-4">
                            <p class="text-[11px] font-semibold tracking-wide text-blue-700 uppercase">Articles à livrer</p>
                            <p class="mt-1.5 text-xl font-bold text-blue-700">{{ formaterTotalArticles() || '0' }}</p>
                            <p class="mt-0.5 text-xs text-blue-600/80">
                                {{ formBordereau.lignes.length }} ligne{{ formBordereau.lignes.length > 1 ? 's' : '' }}
                            </p>
                        </div>
                    </div>

                    <!-- Détails -->
                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                    >👤</span
                                >
                                <h4 class="text-sm font-semibold text-slate-900">Destinataire</h4>
                            </div>
                            <dl class="space-y-3">
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Client</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ formBordereau.client_nom || '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Agence</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ formBordereau.agence_nom || '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Contact</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ formBordereau.contact_livraison || '—' }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-blue-100"
                                    >🚚</span
                                >
                                <h4 class="text-sm font-semibold text-slate-900">Livraison</h4>
                            </div>
                            <dl class="space-y-3">
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Adresse</dt>
                                    <dd class="max-w-[70%] text-right text-sm font-medium text-slate-900">
                                        {{ formBordereau.adresse_livraison || '—' }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Date prévue</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{ formaterDate(formBordereau.date_livraison_prevue) || '—' }}
                                        <span v-if="formBordereau.heure_livraison" class="text-slate-500">
                                            · {{ formBordereau.heure_livraison }}</span
                                        >
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-sm text-slate-500">Transporteur</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{ transporteurs.find((t) => t.id === formBordereau.transporteur_id)?.nom || 'Non assigné' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Articles -->
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">📦</span>
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-900">Articles à livrer</h4>
                                    <p class="text-xs text-slate-500">
                                        {{ formBordereau.lignes.length }} article{{ formBordereau.lignes.length > 1 ? 's' : '' }} sélectionné{{
                                            formBordereau.lignes.length > 1 ? 's' : ''
                                        }}
                                    </p>
                                </div>
                            </div>
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 ring-1 ring-blue-100">
                                Total : {{ formaterTotalArticles() || '0' }}
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="w-16 px-5 py-3 text-center text-[11px] font-semibold tracking-wide text-slate-500 uppercase">#</th>
                                        <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Article</th>
                                        <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Code</th>
                                        <th class="px-5 py-3 text-center text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            Quantité
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="(ligne, index) in formBordereau.lignes" :key="index" class="transition-colors hover:bg-slate-50/70">
                                        <td class="px-5 py-3.5 text-center text-sm font-medium text-slate-400">
                                            {{ index + 1 }}
                                        </td>
                                        <td class="px-5 py-3.5 text-sm font-medium text-slate-900">
                                            {{ ligne.designation }}
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <span class="inline-flex rounded-md bg-slate-100 px-2 py-1 font-mono text-xs text-slate-600">
                                                {{ ligne.code_article || '—' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-center">
                                            <span
                                                class="inline-flex min-w-[3rem] items-center justify-center gap-1 rounded-full bg-blue-50 px-3 py-1 text-sm font-semibold text-blue-700 ring-1 ring-blue-100"
                                            >
                                                {{ Number(ligne.quantite).toFixed(0) }}
                                                <span class="font-medium text-blue-600/80">{{ libelleUniteLigne(ligne) }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr v-if="formBordereau.lignes.length === 0">
                                        <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Aucun article sélectionné.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Total / Observations -->
                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_320px]">
                        <div class="rounded-2xl border border-amber-200/80 bg-amber-50/60 p-5">
                            <div class="mb-2 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">📝</span>
                                <h4 class="text-sm font-semibold text-slate-900">Observations</h4>
                            </div>
                            <p class="text-sm leading-relaxed whitespace-pre-line text-slate-700">
                                {{ formBordereau.observations || 'Aucune observation renseignée.' }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-blue-200 bg-gradient-to-br from-blue-600 to-indigo-700 p-5 text-white shadow-sm">
                            <p class="text-[11px] font-semibold tracking-wide text-blue-100 uppercase">Total à livrer</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight">{{ formaterTotalArticles() || '0' }}</p>
                            <p
                                v-if="(formBordereau.total_packs || 0) > 0 && (formBordereau.total_pieces || 0) > 0"
                                class="mt-2 text-sm text-blue-100"
                            >
                                {{ (formBordereau.total_packs || 0).toFixed(0) }} pack{{ (formBordereau.total_packs || 0) > 1 ? 's' : '' }} +
                                {{ (formBordereau.total_pieces || 0).toFixed(0) }} pièce{{ (formBordereau.total_pieces || 0) > 1 ? 's' : '' }}
                            </p>
                            <p v-else class="mt-2 text-sm text-blue-100/90">Quantité totale des articles sélectionnés.</p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div
                    class="flex flex-col-reverse gap-3 border-t border-slate-200/80 bg-slate-50/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                >
                    <p class="text-xs text-slate-500">💡 Vous pourrez imprimer ce bordereau après sa création.</p>
                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center">
                        <button
                            @click="fermerPrevisualisation"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                        <button
                            @click="
                                fermerPrevisualisation();
                                creerBordereau();
                            "
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700"
                        >
                            <span>💾</span>
                            Confirmer et créer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal succès création bordereau -->
        <div
            v-if="modalSuccesBordereau"
            class="fixed inset-0 z-[85] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <div class="relative overflow-hidden bg-gradient-to-br from-emerald-600 via-emerald-600 to-teal-700 px-6 py-6 text-white">
                    <div class="pointer-events-none absolute -top-10 -right-8 h-32 w-32 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="relative flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-2xl ring-1 ring-white/20">
                            ✅
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-wide text-emerald-100 uppercase">Création réussie</p>
                            <h3 class="mt-1 text-xl font-bold tracking-tight">Bordereau créé</h3>
                            <p class="mt-1 text-sm text-emerald-50/90">Le bordereau de livraison a été enregistré avec succès.</p>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Numéro du bordereau</p>
                        <p class="mt-1.5 font-mono text-lg font-bold text-slate-900">
                            {{ bordereauCree?.numero_bordereau || '—' }}
                        </p>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            @click="fermerModalSuccesBordereau"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                        <button
                            type="button"
                            @click="imprimerBordereauCree"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                        >
                            <span>🖨️</span>
                            Imprimer le bordereau
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal confirmation d'action -->
        <div
            v-if="modalConfirmationAction.visible"
            class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <div
                    class="relative overflow-hidden px-6 py-5 text-white"
                    :class="{
                        'bg-gradient-to-br from-emerald-600 to-teal-700': modalConfirmationAction.variante === 'success',
                        'bg-gradient-to-br from-rose-600 to-red-700': modalConfirmationAction.variante === 'danger',
                        'bg-gradient-to-br from-blue-600 to-indigo-700': modalConfirmationAction.variante === 'primary',
                    }"
                >
                    <div class="pointer-events-none absolute -top-10 -right-8 h-32 w-32 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="relative flex items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-xl ring-1 ring-white/20">
                            {{ modalConfirmationAction.variante === 'danger' ? '⚠️' : modalConfirmationAction.variante === 'success' ? '✅' : '❓' }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-wide uppercase opacity-90">Confirmation</p>
                            <h3 class="mt-1 text-lg font-bold tracking-tight">{{ modalConfirmationAction.titre }}</h3>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <p class="text-sm leading-relaxed text-slate-700">{{ modalConfirmationAction.message }}</p>
                    <p v-if="modalConfirmationAction.details" class="mt-3 text-sm text-slate-500">{{ modalConfirmationAction.details }}</p>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            @click="fermerConfirmationAction"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            @click="executerConfirmationAction"
                            class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors"
                            :class="{
                                'bg-emerald-600 hover:bg-emerald-700': modalConfirmationAction.variante === 'success',
                                'bg-rose-600 hover:bg-rose-700': modalConfirmationAction.variante === 'danger',
                                'bg-blue-600 hover:bg-blue-700': modalConfirmationAction.variante === 'primary',
                            }"
                        >
                            {{ modalConfirmationAction.libelleConfirmer }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal annulation bordereau -->
        <div
            v-if="modalAnnulationBordereau"
            class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
                <div class="relative overflow-hidden bg-gradient-to-br from-rose-600 to-red-700 px-6 py-5 text-white">
                    <div class="pointer-events-none absolute -top-10 -right-8 h-32 w-32 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="relative flex items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-xl ring-1 ring-white/20">🚫</span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-wide uppercase text-rose-100">Confirmation requise</p>
                            <h3 class="mt-1 text-lg font-bold tracking-tight">Annuler le bordereau</h3>
                            <p class="mt-1 text-sm text-rose-50/90">
                                Cette action annulera le bordereau <span class="font-semibold">{{ bordereauAAnnuler?.numero_bordereau }}</span>.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Motif d'annulation <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        v-model="motifAnnulationBordereau"
                        rows="4"
                        class="input"
                        placeholder="Indiquez le motif d'annulation..."
                    ></textarea>
                    <p class="mt-2 text-xs text-slate-500">Le motif est obligatoire pour confirmer l'annulation.</p>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            @click="fermerModalAnnulationBordereau"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            Retour
                        </button>
                        <button
                            type="button"
                            @click="confirmerAnnulationBordereau"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-rose-700"
                        >
                            Confirmer l'annulation
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal message (succès / erreur / avertissement) -->
        <div
            v-if="modalMessage.visible"
            class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
        >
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
                    <div
                        v-if="modalMessage.details"
                        class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm whitespace-pre-line text-slate-600"
                    >
                        {{ modalMessage.details }}
                    </div>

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
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle, conversionConditionnement } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';

// État réactif
const ongletActif = ref('bordereaux');
const afficherFormulaireBordereau = ref(false);
const afficherFormulaireLivraison = ref(false);
const modalConfirmationCreationLivraison = ref(false);
const enregistrementLivraison = ref(false);

// États de chargement
const chargementBordereaux = ref(false);
const chargementLivraisons = ref(false);
const chargementReferentiels = ref(false);
const donneesBordereauxChargees = ref(false);
const donneesLivraisonsChargees = ref(false);

// Pagination (chargement par pages pour éviter les listes trop lourdes)
const paginationBordereaux = reactive({ page: 1, per_page: 10, total: 0, last_page: 1 });
const paginationLivraisons = reactive({ page: 1, per_page: 10, total: 0, last_page: 1 });

// Données
const transporteurs = ref([]);
const bordereaux = ref([]);
const bordereauxValides = ref([]);
const livraisons = ref([]);
const detailsBordereau = ref(null);

// Modal détails bordereau
const modalDetailsBordereau = ref(false);
const bordereauSelectionne = ref(null);

// Modal détails livraison (admin)
const modalDetailsLivraison = ref(false);
const livraisonDetaillee = ref(null);
const chargementDetailsLivraison = ref(false);

// Modal configuration / affectation livraison
const modalConfigurationLivraison = ref(false);
const livraisonAConfigurer = ref(null);
const chargementConfiguration = ref(false);
const enregistrementConfiguration = ref(false);
const configurationLivraison = reactive({
    transporteur_id: '',
    transporteur_uuid: null,
    mode_livraison: 'directe',
    geolocalisation: false,
    points: [],
});

// Modal point de tournée (sélection / détails d'une livraison)
const modalPointTournee = ref(false);
const pointTourneeActif = ref(null);
const modeRecherchePointTournee = ref(false);
const recherchePointTournee = ref('');
const resultatsRecherchePointTournee = ref([]);
const chargementRecherchePointTournee = ref(false);
const chargementDetailPointTournee = ref(false);
const livraisonEnCoursSelection = ref(null);
const champRecherchePointTournee = ref(null);
const pointTourneeEnCours = ref(null);
const adressePointTournee = ref('');
const contactPointTournee = ref('');
let timerRecherchePointTournee = null;

// Modal confirmation création tournée
const modalConfirmationTournee = ref(false);
const confirmationTournee = reactive({
    source: 'livraisons',
    date_tournee: '',
    transporteur_id: '',
    transporteur_uuid: null,
    transporteur_nom: '',
    geolocalisation: false,
    observations: '',
    points: [],
});

// Modal démarrage tournée
const modalDemarrageTournee = ref(false);
const tourneeADemarrer = ref(null);
const enregistrementDemarrageTournee = ref(false);

// Modal annulation tournée
const modalAnnulationTournee = ref(false);
const tourneeAAnnuler = ref(null);
const motifAnnulationTournee = ref('');
const enregistrementAnnulationTournee = ref(false);

// Modal annulation livraison
const modalAnnulationLivraison = ref(false);
const livraisonAAnnuler = ref(null);
const motifAnnulationLivraison = ref('');
const enregistrementAnnulationLivraison = ref(false);

// Modal prévisualisation bordereau
const modalPrevisualisation = ref(false);
const modalSuccesBordereau = ref(false);
const bordereauCree = ref(null);

const modalMessage = ref({
    visible: false,
    type: 'info',
    titre: '',
    message: '',
    details: '',
});

const afficherMessage = (type, titre, message, details = '') => {
    modalMessage.value = { visible: true, type, titre, message, details };

    const toast = window.$toast;
    if (toast && typeof toast[type] === 'function') {
        toast[type](message);
    }
};

const fermerMessage = () => {
    modalMessage.value = { ...modalMessage.value, visible: false };
};

const modalConfirmationAction = ref({
    visible: false,
    titre: '',
    message: '',
    details: '',
    libelleConfirmer: 'Confirmer',
    variante: 'primary',
    action: null,
});

const ouvrirConfirmationAction = ({ titre, message, details = '', libelleConfirmer = 'Confirmer', variante = 'primary', action }) => {
    modalConfirmationAction.value = { visible: true, titre, message, details, libelleConfirmer, variante, action };
};

const fermerConfirmationAction = () => {
    modalConfirmationAction.value = { ...modalConfirmationAction.value, visible: false, action: null };
};

const executerConfirmationAction = async () => {
    const action = modalConfirmationAction.value.action;
    fermerConfirmationAction();
    if (typeof action === 'function') {
        await action();
    }
};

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

// Tournées
const chargementTournees = ref(false);
const donneesTourneesChargees = ref(false);
const tournees = ref([]);
const paginationTournees = reactive({ page: 1, per_page: 10, total: 0, last_page: 1 });
const filtresTournees = reactive({
    recherche: '',
    statut: '',
    date_debut: '',
    date_fin: '',
});
const statsTournees = reactive({
    total_tournees: 0,
    tournees_brouillon: 0,
    tournees_planifiees: 0,
    tournees_en_cours: 0,
    tournees_terminees: 0,
    tournees_annulees: 0,
});
const afficherFormulaireTournee = ref(false);
const enregistrementTournee = ref(false);
const formTournee = reactive({
    date_tournee: new Date().toISOString().split('T')[0],
    transporteur_id: '',
    transporteur_uuid: null,
    observations: '',
    arrets: [],
});
const rechercheBordereauArret = ref('');
const suggestionsBordereauxArret = ref([]);
const afficherSuggestionsBordereauArret = ref(false);
const modalDetailTournee = ref(false);
const tourneeDetaillee = ref(null);
const chargementTourneeDetaillee = ref(false);
const modalClotureArret = ref(false);
const tourneeDeArret = ref(null);
const arretACloturer = ref(null);
const enregistrementClotureArret = ref(false);
const clotureArret = reactive({
    resultat: 'livre',
    rapport: '',
    receptionnaire: '',
    articles: [],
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
    livraisons_assignees: 0,
    livraisons_annulees: 0,
    total_livraisons: 0,
});

// Formulaire bordereau
const formBordereau = reactive({
    date_bordereau: '',
    client_id: '',
    client_uuid: null,
    client_nom: '',
    agence_id: '',
    agence_uuid: null,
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
    transporteur_uuid: null,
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
    transporteur_uuid: null,
    date_prevue: '',
    heure_prevue: '',
    adresse_livraison: '',
    contact_livraison: '',
    observations: '',
    remarques_livraison: '',
    articles: [],
});

// Méthodes pour bordereaux
const reinitialiserFormulaireBordereau = () => {
    Object.assign(formBordereau, {
        date_bordereau: new Date().toISOString().split('T')[0],
        client_id: '',
        client_uuid: null,
        client_nom: '',
        agence_id: '',
        agence_uuid: null,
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
        transporteur_uuid: null,
        date_livraison_prevue: '',
        heure_livraison: '',
        observations: '',
        lignes: [],
    });

    rechercheFacture.value = '';
    suggestionsFactures.value = [];
    afficherSuggestions.value = false;
};

const ouvrirModalBordereau = () => {
    reinitialiserFormulaireBordereau();
    afficherFormulaireBordereau.value = true;
    chargerReferentiels();
};

const fermerFormulaireBordereau = () => {
    afficherFormulaireBordereau.value = false;
    reinitialiserFormulaireBordereau();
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

    if (rechercheFacture.value.length < 1) {
        suggestionsFactures.value = [];
        return;
    }

    try {
        const response = await axiosInstance.get('/bordereaux-livraison/rechercher-documents', {
            params: {
                q: rechercheFacture.value,
            },
        });
        suggestionsFactures.value = response.data || [];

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
        // S'assurer que la liste des bordereaux validés est chargée
        await chargerReferentiels();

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
        afficherMessage('error', 'Sélection impossible', 'Erreur lors de la sélection du bordereau.');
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
        afficherMessage(
            'warning',
            'Bon de commande non confirmé',
            `Ce bon de commande (${document.code_facture}) est ${statutLibelle}.`,
            "Veuillez d'abord le confirmer avant de créer un bordereau de livraison.",
        );
        return;
    }

    try {
        let documentComplet = null;
        const typeDocument = document.type_document || 'facture_vente_directe';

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
                    afficherMessage('error', 'Document introuvable', `La facture ${document.code_facture} n'a pas pu être chargée. Elle pourrait ne pas exister dans la base de données.`);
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
            afficherMessage('error', 'Chargement impossible', 'Impossible de charger le document sélectionné.');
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

                const conditionnement = conditionnementArticle(ligne.article || ligne);
                const typeUnite = ligne.type_unite || 'pack';
                const conditionnementLigne =
                    typeUnite === 'piece'
                        ? (ligne.conditionnement || ligne.unite || ligne.sous_conditionnement_libelle || conditionnement.sousConditionnement?.libelle || 'Pièce')
                        : (ligne.conditionnement || ligne.article?.conditionnement_nom || ligne.article?.conditionnement || conditionnement.conditionnement || null);

                return {
                    article_id: ligne.article_id,
                    article_uuid: ligne.article_uuid ?? null,
                    designation: ligne.nom || ligne.article?.nom || ligne.article?.designation || 'Article',
                    code_article: ligne.article?.code || ligne.article?.code_article || '',
                    quantite: ligne.quantite,
                    type_unite: typeUnite, // Copier le type d'unité
                    unite: ligne.unite || '',
                    conditionnement: conditionnementLigne,
                    conditionnement_libelle: ligne.article?.conditionnement_libelle || conditionnement.libelle || conditionnementLigne || null,
                    conditionnement_multiplicateur:
                        ligne.multiplicateur || ligne.article?.conditionnement_multiplicateur || conditionnement.multiplicateur || 1,
                    sous_conditionnement_nom:
                        ligne.sous_conditionnement_nom ||
                        ligne.article?.sous_conditionnement_nom ||
                        conditionnement.sousConditionnement?.conditionnement ||
                        '',
                    sous_conditionnement_libelle:
                        ligne.sous_conditionnement_libelle ||
                        ligne.article?.sous_conditionnement_libelle ||
                        conditionnement.sousConditionnement?.libelle ||
                        '',
                    sous_conditionnement_multiplicateur:
                        ligne.sous_conditionnement_multiplicateur ??
                        ligne.article?.sous_conditionnement_multiplicateur ??
                        conditionnement.sousConditionnement?.multiplicateur ??
                        null,
                    article: ligne.article || null,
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

        afficherSuggestions.value = false;
        suggestionsFactures.value = [];
    } catch (error) {
        console.error('Erreur lors de la sélection du document:', error);
        afficherMessage('error', 'Chargement impossible', 'Erreur lors du chargement des détails du document.');
    }
};

const chargerStocksParAgence = async (agenceId) => {
    try {
        // Récupérer les IDs des articles
        const articleIds = formBordereau.lignes.map((ligne) => ligne.article_id).filter((id) => id);

        if (articleIds.length === 0) return;

        // Appeler l'API pour récupérer les stocks
        const response = await axiosInstance.get('/stocks-par-entrepot/par-agence', {
            params: {
                agence_id: agenceId,
                agence_uuid: null,
                article_ids: articleIds.join(','),
            },
        });

        const stocks = response.data || [];

        // Mettre à jour les stocks disponibles
        formBordereau.lignes.forEach((ligne) => {
            const stockInfo = stocks.find((s) => s.article_id == ligne.article_id);
            if (stockInfo) {
                ligne.stock_disponible = stockInfo.stock_actuel || 0;
            } else {
                ligne.stock_disponible = 0;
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
        article_uuid: null,
        designation: '',
        code_article: '',
        quantite: 1,
        type_unite: 'pack', // Par défaut pack
        conditionnement: null,
        conditionnement_libelle: null,
        conditionnement_multiplicateur: 1,
        sous_conditionnement_nom: '',
        sous_conditionnement_libelle: '',
        sous_conditionnement_multiplicateur: null,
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
                agence_uuid: formBordereau.agence_uuid ?? null,
            },
        });

        ligne.suggestions = response.data.slice(0, 10);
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
        afficherMessage('warning', 'Article indisponible', `Impossible de sélectionner « ${article.designation} » : article en rupture de stock.`);
        return;
    }

    const ligne = formBordereau.lignes[index];
    ligne.article_id = article.id;
    ligne.designation = article.designation;
    ligne.code_article = article.code_article;
    ligne.prix_unitaire = article.prix_vente || 0;
    ligne.taux_tva = article.taux_tva || 0;
    ligne.stock_disponible = article.stock || 0;
    const conditionnement = conditionnementArticle(article);
    ligne.conditionnement = conditionnement.conditionnement;
    ligne.conditionnement_libelle = conditionnement.libelle;
    ligne.conditionnement_multiplicateur = conditionnement.multiplicateur;
    ligne.sous_conditionnement_nom = conditionnement.sousConditionnement?.conditionnement || article?.sous_conditionnement_nom || '';
    ligne.sous_conditionnement_libelle = conditionnement.sousConditionnement?.libelle || article?.sous_conditionnement_libelle || '';
    ligne.sous_conditionnement_multiplicateur =
        conditionnement.sousConditionnement?.multiplicateur ?? article?.sous_conditionnement_multiplicateur ?? null;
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

const calculerQuantitePieces = (quantitePacks, conditionnement, multiplicateur = null) => {
    const details = conditionnementArticle({
        conditionnement,
        conditionnement_multiplicateur: multiplicateur,
    });

    return quantitePacks * details.multiplicateur;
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

const libelleUniteLigne = (ligne) => {
    const type = ligne?.type_unite || 'pack';
    const unite = String(ligne?.unite || '').trim();
    if (unite) return unite;

    const details = conditionnementArticle(ligne?.article || ligne);
    if (type === 'pack') {
        return ligne?.conditionnement || details.conditionnement || 'Pack';
    }
    return (
        ligne?.conditionnement ||
        ligne?.sous_conditionnement_libelle ||
        ligne?.article?.sous_conditionnement_libelle ||
        details.sousConditionnement?.libelle ||
        details.libelle ||
        'pièce'
    );
};

const nombreStock = (valeur) => {
    const nombre = Number(valeur);
    return Number.isFinite(nombre) ? nombre : null;
};

const quantiteDepasseStock = (ligne) => {
    const stock = nombreStock(ligne?.stock_disponible);
    const quantite = Number(ligne?.quantite) || 0;
    return stock !== null && quantite > stock;
};

const libelleStockConditionne = (ligne) => {
    const stock = Number(ligne?.stock_disponible) || 0;
    const type = ligne?.type_unite || 'pack';
    const details = conditionnementArticle(ligne?.article || ligne);
    const libelleBase =
        ligne?.sous_conditionnement_libelle ||
        ligne?.article?.sous_conditionnement_libelle ||
        details.sousConditionnement?.libelle ||
        details.libelle ||
        'pièce';
    const libellePack = ligne?.conditionnement || details.conditionnement || 'Pack';
    const multiplicateur = Number(ligne?.conditionnement_multiplicateur || ligne?.multiplicateur || details.multiplicateur) || 1;

    if (type === 'pack' && multiplicateur > 1) {
        const packs = Math.floor(stock / multiplicateur);
        const reste = +(stock - packs * multiplicateur).toFixed(2);
        const resteLabel = reste > 0 ? ` + ${displayNumber(reste)} ${libelleBase}` : '';
        return `${displayNumber(packs)} ${libellePack}${resteLabel} (total : ${displayNumber(stock)} ${libelleBase})`;
    }

    const unite = libelleUniteLigne(ligne);
    return `${displayNumber(stock)} ${unite}`;
};

const libelleUnitePack = (lignes = []) => {
    const libelles = [
        ...new Set(
            lignes
                .filter((l) => (l?.type_unite || 'pack') !== 'piece')
                .map((l) => libelleUniteLigne(l))
                .filter(Boolean),
        ),
    ];
    return libelles.length === 1 ? libelles[0] : 'pack';
};

const libelleUniteBase = (lignes = []) => {
    const libelles = [
        ...new Set(
            lignes
                .filter((l) => (l?.type_unite || 'pack') === 'piece')
                .map((l) => libelleUniteLigne(l))
                .filter(Boolean),
        ),
    ];
    return libelles.length === 1 ? libelles[0] : 'pièce';
};

const formaterTotalArticles = () => {
    const packs = formBordereau.total_packs || 0;
    const pieces = formBordereau.total_pieces || 0;
    const libellePack = libelleUnitePack(formBordereau.lignes || []);
    const libellePiece = libelleUniteBase(formBordereau.lignes || []);

    if (packs > 0 && pieces > 0) {
        return `${packs.toFixed(0)} ${libellePack}${packs > 1 && !libellePack.endsWith('s') ? 's' : ''} + ${pieces.toFixed(0)} ${libellePiece}${pieces > 1 && !libellePiece.endsWith('s') ? 's' : ''}`;
    } else if (packs > 0) {
        return `${packs.toFixed(0)} ${libellePack}${packs > 1 && !libellePack.endsWith('s') ? 's' : ''}`;
    } else if (pieces > 0) {
        return `${pieces.toFixed(0)} ${libellePiece}${pieces > 1 && !libellePiece.endsWith('s') ? 's' : ''}`;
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
    const lignes = bordereau?.articles || [];
    const libellePack = libelleUnitePack(lignes);
    const libellePiece = libelleUniteBase(lignes);

    if (totalPacks > 0 && totalPieces > 0) {
        return `${totalPacks.toFixed(0)} ${libellePack} + ${totalPieces.toFixed(0)} ${libellePiece}`;
    } else if (totalPacks > 0) {
        return `${totalPacks.toFixed(0)} ${libellePack}`;
    } else if (totalPieces > 0) {
        return `${totalPieces.toFixed(0)} ${libellePiece}`;
    } else {
        return '0';
    }
};

// Formater l'affichage de la quantité d'une ligne (avec type d'unité)
const formaterQuantiteLigne = (ligne) => {
    const quantite = parseFloat(ligne.quantite_commande || ligne.quantite || 0);
    const typeUnite = ligne.type_unite || 'pack';
    // Essayer de récupérer le conditionnement de plusieurs façons
    const details = conditionnementArticle(ligne.article || ligne);

    if (typeUnite === 'piece') {
        const unite = libelleUniteLigne(ligne);
        return `${quantite.toFixed(0)} ${unite}`;
    } else {
        // C'est un pack, on peut aussi afficher le nombre de pièces si on a le conditionnement
        const libellePack = ligne.conditionnement || details.conditionnement;
        let texte = `${quantite.toFixed(0)} ${libellePack}`;
        if (libellePack) {
            const piecesParPack = details.multiplicateur;
            if (piecesParPack > 1) {
                texte += ` ${conversionConditionnement(ligne.article || ligne, quantite, piecesParPack)}`;
            }
        }
        return texte;
    }
};

// Formater l'affichage de la quantité pour les articles dans le formulaire de livraison
const formaterQuantiteArticleLivraison = (quantite, typeUnite, conditionnement, multiplicateur = null, libelle = null) => {
    const qty = parseFloat(quantite || 0);
    const type = typeUnite || 'pack';
    const details = conditionnementArticle({ conditionnement, conditionnement_libelle: libelle, conditionnement_multiplicateur: multiplicateur });

    if (type === 'piece') {
        const unite = details.sousConditionnement?.libelle || details.libelle || 'pièce';
        return `${qty.toFixed(0)} ${unite}`;
    } else {
        // C'est un pack
        let texte = `${qty.toFixed(0)} ${details.conditionnement}`;
        if (conditionnement) {
            const piecesParPack = details.multiplicateur;
            if (piecesParPack > 1) {
                texte += ` ${conversionConditionnement({ conditionnement, conditionnement_libelle: libelle }, qty, piecesParPack)}`;
            }
        }
        return texte;
    }
};

const creerBordereau = async () => {
    const erreurs = [];

    // Vérifier qu'un document de référence a été sélectionné
    if (
        !formBordereau.type_document ||
        (!formBordereau.facture_id && !formBordereau.bon_commande_id && !formBordereau.facture_normale_id && !formBordereau.facture_vente_direct_id)
    ) {
        erreurs.push('Veuillez sélectionner un document de référence');
    }

    if (!formBordereau.adresse_livraison || !formBordereau.adresse_livraison.trim()) {
        erreurs.push("L'adresse de livraison est obligatoire");
    }

    if (formBordereau.lignes.length === 0) {
        erreurs.push('Veuillez ajouter au moins un article');
    }

    const articlesSansNom = formBordereau.lignes.filter((ligne) => !ligne.designation.trim());
    if (articlesSansNom.length > 0) {
        erreurs.push('Tous les articles doivent avoir un nom');
    }

    if (erreurs.length > 0) {
        afficherMessage('warning', 'Validation requise', 'Veuillez corriger les erreurs suivantes avant de continuer.', erreurs.join('\n'));
        return;
    }

    try {
        // Nettoyer les données avant l'envoi : convertir les chaînes vides en null et s'assurer que les nombres sont bien des nombres
        const donneesNettoyees = {
            ...formBordereau,
            client_id: formBordereau.client_id || null,
            client_uuid: formBordereau.client_uuid || null,
            facture_id: formBordereau.facture_id || null,
            bon_commande_id: formBordereau.bon_commande_id || null,
            facture_normale_id: formBordereau.facture_normale_id || null,
            facture_vente_direct_id: formBordereau.facture_vente_direct_id || null,
            transporteur_id: formBordereau.transporteur_id || null,
            transporteur_uuid: formBordereau.transporteur_uuid || null,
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
                article_uuid: ligne.article_uuid ?? null,
                quantite: parseFloat(ligne.quantite) || 0,
                prix_unitaire: parseFloat(ligne.prix_unitaire) || 0,
                taux_tva: parseFloat(ligne.taux_tva) || 0,
                montant_ht: parseFloat(ligne.montant_ht) || 0,
                montant_tva: parseFloat(ligne.montant_tva) || 0,
                montant_precompte: parseFloat(ligne.montant_precompte) || 0,
                montant_ttc: parseFloat(ligne.montant_ttc) || 0,
            })),
        };

        window.$uuid?.resolveUuids(donneesNettoyees, {
            transporteur: transporteurs.value,
        });

        const response = await axiosInstance.post('/bordereaux-livraison', donneesNettoyees);
        bordereauCree.value = response.data?.data ?? response.data ?? null;
        paginationBordereaux.page = 1;
        await chargerDonnees();
        fermerFormulaireBordereau();
        notifier('success', 'Bordereau créé avec succès.');
        modalSuccesBordereau.value = true;
    } catch (error) {
        console.error('Erreur lors de la création:', error);
        const messageErreur =
            error.response?.data?.error || error.response?.data?.message || error.message || 'Erreur lors de la création du bordereau';
        afficherMessage('error', 'Création impossible', 'Erreur lors de la création du bordereau.', messageErreur);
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
        erreurs.push("L'adresse de livraison est obligatoire");
    }
    if (formBordereau.lignes.length === 0) erreurs.push('Aucun article ajouté');

    if (erreurs.length > 0) {
        afficherMessage('warning', 'Validation requise', 'Veuillez corriger les erreurs suivantes avant de continuer.', erreurs.join('\n'));
        return;
    }

    modalPrevisualisation.value = true;
};

const fermerPrevisualisation = () => {
    modalPrevisualisation.value = false;
};

const fermerModalSuccesBordereau = () => {
    modalSuccesBordereau.value = false;
    bordereauCree.value = null;
};

const imprimerBordereauCree = () => {
    if (bordereauCree.value) {
        imprimerBordereau(bordereauCree.value);
    }
};

// Méthodes pour livraisons
const reinitialiserFormulaireLivraison = () => {
    Object.assign(formLivraison, {
        bordereau_id: '',
        date_livraison: new Date().toISOString().split('T')[0],
        type_livraison: '',
        transporteur_id: '',
        transporteur_uuid: null,
        date_prevue: '',
        heure_prevue: '',
        adresse_livraison: '',
        contact_livraison: '',
        observations: '',
        remarques_livraison: '',
        articles: [],
    });
    detailsBordereau.value = null;
    bordereauSelectionne.value = null;

    rechercheBordereau.value = '';
    suggestionsBordereaux.value = [];
    afficherSuggestionsBordereau.value = false;
};

const ouvrirModalLivraison = () => {
    reinitialiserFormulaireLivraison();
    afficherFormulaireLivraison.value = true;
    chargerReferentiels();
};

const fermerFormulaireLivraison = () => {
    afficherFormulaireLivraison.value = false;
    reinitialiserFormulaireLivraison();
};

const chargerDetailsBordereau = async () => {
    if (!formLivraison.bordereau_id) {
        console.warn('⚠️ Aucun ID de bordereau fourni');
        detailsBordereau.value = null;
        return;
    }

    const bordereauId = formLivraison.bordereau_id;

    try {
        const response = await axiosInstance.get(`/bordereaux-livraison/${bordereauId}`);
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
                const montantTtcLigne =
                    Number(article.montant_ttc) ||
                    Number(article.montant_ht || 0) + Number(article.montant_tva || 0) + Number(article.montant_precompte || 0);
                const prixUnitaireTtc = quantiteCommandee > 0 ? montantTtcLigne / quantiteCommandee : Number(article.prix_unitaire || 0);

                return {
                    article_id: article.article_id,
                    article_uuid: article.article_uuid ?? null,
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
                    conditionnement: article.conditionnement || article.article?.conditionnement_libelle || article.article?.conditionnement || null,
                    conditionnement_multiplicateur: article.multiplicateur || article.article?.conditionnement_multiplicateur || 1,
                };
            });
        } else {
            console.warn('⚠️ Aucun article trouvé dans le bordereau');
            formLivraison.articles = [];
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des détails:', error);
        console.error("📋 Détails de l'erreur:", {
            status: error.response?.status,
            statusText: error.response?.statusText,
            data: error.response?.data,
            url: error.config?.url,
            bordereauId: bordereauId,
        });

        if (error.response?.status === 404) {
            afficherMessage('error', 'Bordereau introuvable', `Bordereau non trouvé (ID : ${bordereauId}). Il a peut-être été supprimé ou n'existe pas.`);
            // Réinitialiser le formulaire de livraison
            formLivraison.bordereau_id = '';
            detailsBordereau.value = null;
            formLivraison.articles = [];
        } else {
            afficherMessage('error', 'Chargement impossible', 'Erreur lors du chargement des détails du bordereau.', error.response?.data?.message || error.message);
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
            article_uuid: article.article_uuid ?? null,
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
};

const supprimerArticle = (index) => {
    formLivraison.articles.splice(index, 1);
};

const validerFormulaireLivraison = () => {
    const erreurs = [];

    if (!formLivraison.bordereau_id) erreurs.push('Bordereau non sélectionné');
    if (!formLivraison.date_livraison) erreurs.push('Date de livraison manquante');
    if (!formLivraison.type_livraison) erreurs.push('Type de livraison non sélectionné');
    if (!formLivraison.date_prevue) erreurs.push('Date prévue manquante');
    if (!formLivraison.adresse_livraison) erreurs.push('Adresse de livraison manquante');
    if (!formLivraison.contact_livraison) erreurs.push('Contact livraison manquant');
    if (formLivraison.articles.length === 0) erreurs.push('Aucun article à livrer');

    return erreurs;
};

const demanderConfirmationCreationLivraison = () => {
    const erreurs = validerFormulaireLivraison();

    if (erreurs.length > 0) {
        notifier('warning', `Formulaire incomplet : ${erreurs.join(' · ')}`);
        return;
    }

    modalConfirmationCreationLivraison.value = true;
};

const fermerModalConfirmationCreationLivraison = () => {
    if (enregistrementLivraison.value) {
        return;
    }

    modalConfirmationCreationLivraison.value = false;
};

const confirmerCreationLivraison = async () => {
    enregistrementLivraison.value = true;

    try {
        // Préparer les données avec tous les champs requis
        const donneesLivraison = {
            ...formLivraison,
            // S'assurer que les champs obligatoires sont présents
            adresse_livraison: formLivraison.adresse_livraison || '',
            contact_livraison: formLivraison.contact_livraison || '',
            remarques_livraison: formLivraison.remarques_livraison || '',
        };

        await axiosInstance.post('/livraisons', donneesLivraison);

        modalConfirmationCreationLivraison.value = false;
        notifier('success', 'Livraison créée avec succès.');
        paginationLivraisons.page = 1;
        await chargerDonnees();
        fermerFormulaireLivraison();
    } catch (error) {
        console.error('Erreur lors de la création:', error);
        const details = error.response?.data?.details;
        const premierDetail = details ? Object.values(details)[0] : null;
        const message =
            (Array.isArray(premierDetail) ? premierDetail[0] : premierDetail) ||
            error.response?.data?.error ||
            'Erreur lors de la création de la livraison';
        notifier('error', message);
    } finally {
        enregistrementLivraison.value = false;
    }
};

const previsualiserLivraison = () => {
    const erreurs = validerFormulaireLivraison();

    if (erreurs.length > 0) {
        notifier('warning', `Formulaire incomplet : ${erreurs.join(' · ')}`);
        return;
    }

    const totalArticles = formLivraison.articles.reduce((sum, article) => sum + article.quantite_livree, 0);
    const totalMontant = formLivraison.articles.reduce((sum, article) => sum + article.montant_ttc, 0);

    const details = [
        `Date : ${formLivraison.date_livraison || '—'}`,
        `Type : ${formLivraison.type_livraison || '—'}`,
        `Articles : ${totalArticles}`,
        `Montant total : ${formaterPrix(totalMontant)} FCFA`,
        '',
        'Articles à livrer :',
        ...formLivraison.articles.map((article) => `• ${article.designation} (${article.code_article}) — Qté : ${article.quantite_livree}`),
    ].join('\n');

    afficherMessage('info', 'Prévisualisation de la livraison', 'Vérifiez le résumé de la livraison avant de confirmer.', details);
};

// Méthodes utilitaires
const getTypeClass = (type) => {
    switch (type) {
        case 'complete':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'partielle':
            return 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200';
        case 'urgente':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
        case 'programmee':
            return 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-200';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200';
    }
};

const getTypeLabel = (type) => {
    switch (type) {
        case 'complete':
            return 'Complète';
        case 'partielle':
            return 'Partielle';
        case 'urgente':
            return 'Urgente';
        case 'programmee':
            return 'Programmée';
        default:
            return type || 'Standard';
    }
};

const getStatutClass = (statut) => {
    switch (statut) {
        // Statuts des bordereaux
        case 'brouillon':
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200';
        case 'en_attente':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200';
        case 'valide':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'livre':
            return 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200';
        case 'annule':
        case 'annulé':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
        case 'converti':
            return 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-200';
        // Statuts des livraisons
        case 'terminee':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'en_cours':
            return 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200';
        case 'en_preparation':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200';
        case 'annulee':
        case 'annulée':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200';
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
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200';
        case 'assignee':
            return 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-200';
        case 'en_cours':
            return 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200';
        case 'terminee':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'annulee':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200';
    }
};

const getStatutLivraisonLabel = (statut) => {
    switch (statut) {
        case 'en_preparation':
            return 'En préparation';
        case 'assignee':
            return 'Affectée';
        case 'en_cours':
            return 'En cours';
        case 'terminee':
            return 'Terminée';
        case 'annulee':
            return 'Annulée';
        default:
            return statut;
    }
};

const notifier = (type, message) => {
    const toast = window.$toast;
    if (toast && typeof toast[type] === 'function') {
        toast[type](message);
        return;
    }
    afficherMessage('warning', 'Action impossible', message);
};

const getStatutPointLabel = (statut) => {
    switch (statut) {
        case 'en_attente':
            return '⏳ En attente';
        case 'livre':
            return '✅ Livré';
        case 'partiel':
            return '🟠 Partiel';
        case 'echec':
            return '❌ Échec';
        default:
            return statut || '—';
    }
};

const getStatutPointClass = (statut) => {
    switch (statut) {
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800';
        case 'livre':
            return 'bg-green-100 text-green-800';
        case 'partiel':
            return 'bg-orange-100 text-orange-800';
        case 'echec':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-700';
    }
};

const getActionPositionLabel = (action) => {
    switch (action) {
        case 'demarrage':
            return 'Démarrage';
        case 'validation_point':
            return 'Validation de point';
        case 'terminaison':
            return 'Terminaison';
        default:
            return action;
    }
};

const voirDetailsLivraison = async (livraison) => {
    modalDetailsLivraison.value = true;
    livraisonDetaillee.value = null;
    chargementDetailsLivraison.value = true;

    try {
        const response = await axiosInstance.get(`/livraisons/${livraison.id}`);
        livraisonDetaillee.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des détails de la livraison:', error);
        modalDetailsLivraison.value = false;
        notifier('error', 'Erreur lors du chargement des détails de la livraison');
    } finally {
        chargementDetailsLivraison.value = false;
    }
};

const fermerDetailsLivraison = () => {
    modalDetailsLivraison.value = false;
    livraisonDetaillee.value = null;
};

const normaliserPointTournee = (livraison) => {
    const client = livraison?.client;
    const articles = Array.isArray(livraison?.articles) ? livraison.articles : [];

    return {
        id: livraison.id,
        code_livraison: livraison.code_livraison || `Livraison #${livraison.id}`,
        client_nom: client && typeof client === 'object' ? client.nom || 'Client' : client || 'Client',
        bordereau_reference: livraison?.bordereau?.numero_bordereau || livraison?.bordereau_reference || '—',
        statut: livraison.statut,
        adresse_livraison: livraison.adresse_livraison || '',
        contact_livraison: livraison.contact_livraison || '',
        date_prevue: livraison.date_prevue || null,
        date_livraison: livraison.date_livraison || null,
        nombre_articles: articles.length,
        quantite_totale: articles.reduce((total, ligne) => total + Number(ligne.quantite_livree ?? ligne.quantite ?? 0), 0),
    };
};

const ouvrirConfigurationLivraison = async (livraison) => {
    modalConfigurationLivraison.value = true;
    chargementConfiguration.value = true;
    livraisonAConfigurer.value = livraison;

    try {
        const response = await axiosInstance.get(`/livraisons/${livraison.id}`);
        const detail = response.data;
        livraisonAConfigurer.value = detail;

        const modeLivraison = detail.mode_livraison === 'multi_points' ? 'multi_points' : 'directe';

        Object.assign(configurationLivraison, {
            transporteur_id: detail.transporteur_id || '',
            transporteur_uuid: detail.transporteur_uuid ?? null,
            mode_livraison: modeLivraison,
            geolocalisation: Boolean(detail.geolocalisation),
            points: modeLivraison === 'multi_points' ? [normaliserPointTournee(detail)] : [],
        });
    } catch (error) {
        console.error('Erreur lors du chargement de la livraison à configurer:', error);
        modalConfigurationLivraison.value = false;
        notifier('error', 'Erreur lors du chargement de la livraison');
    } finally {
        chargementConfiguration.value = false;
    }
};

const fermerConfigurationLivraison = () => {
    modalConfigurationLivraison.value = false;
    livraisonAConfigurer.value = null;
};

const lignesConfiguration = computed(() => livraisonAConfigurer.value?.articles || []);

const clientConfiguration = computed(() => {
    const client = livraisonAConfigurer.value?.client;

    if (client && typeof client === 'object') {
        return client.nom || 'Client';
    }

    return typeof client === 'string' && client.trim() !== '' ? client : 'Client';
});

const referenceBordereauConfiguration = computed(
    () => livraisonAConfigurer.value?.bordereau?.numero_bordereau || livraisonAConfigurer.value?.bordereau_reference || '—',
);

const quantiteTotaleConfiguration = computed(() =>
    lignesConfiguration.value.reduce((total, ligne) => total + Number(ligne.quantite_livree || ligne.quantite || 0), 0),
);

const quantiteTotaleDetailLivraison = computed(() =>
    (livraisonDetaillee.value?.articles || []).reduce((total, ligne) => total + Number(ligne.quantite_livree ?? ligne.quantite ?? 0), 0),
);

const totalArticlesLivraison = computed(() => formLivraison.articles.reduce((total, article) => total + Number(article.quantite_livree || 0), 0));

const montantTotalLivraison = computed(() => formLivraison.articles.reduce((total, article) => total + Number(article.montant_ttc || 0), 0));

const clientCreationLivraison = computed(() => {
    const client = detailsBordereau.value?.client;

    if (client && typeof client === 'object') {
        return client.nom || 'Client';
    }

    return typeof client === 'string' && client.trim() !== '' ? client : 'Client';
});

const transporteurCreationLivraison = computed(
    () => transporteurs.value.find((transporteur) => String(transporteur.id) === String(formLivraison.transporteur_id)) || null,
);

const transporteurSelectionne = computed(
    () => transporteurs.value.find((transporteur) => String(transporteur.id) === String(configurationLivraison.transporteur_id)) || null,
);

const pointTourneeSelectionne = computed(() => {
    if (pointTourneeActif.value === null) {
        return null;
    }

    return configurationLivraison.points[pointTourneeActif.value] || null;
});

const nombreArticlesTournee = computed(() => configurationLivraison.points.reduce((total, point) => total + Number(point.nombre_articles || 0), 0));

const quantiteTotaleTournee = computed(() => configurationLivraison.points.reduce((total, point) => total + Number(point.quantite_totale || 0), 0));

const libelleActionConfiguration = computed(() => {
    if (enregistrementConfiguration.value) {
        return configurationLivraison.mode_livraison === 'multi_points' ? 'Création…' : 'Affectation…';
    }

    return configurationLivraison.mode_livraison === 'multi_points' ? 'Créer la tournée' : 'Affecter la livraison';
});

const titreModalPointTournee = computed(() => {
    if (pointTourneeEnCours.value) {
        return pointTourneeActif.value === null ? 'Nouveau point' : `Changer le point ${pointTourneeActif.value + 1}`;
    }

    if (modeRecherchePointTournee.value) {
        return pointTourneeActif.value === null ? 'Ajouter un point' : `Changer le point ${pointTourneeActif.value + 1}`;
    }

    return `Point ${(pointTourneeActif.value ?? 0) + 1}`;
});

const sousTitreModalPointTournee = computed(() => {
    if (pointTourneeEnCours.value) {
        return 'Précisez le lieu et le contact de livraison pour cet arrêt.';
    }

    if (modeRecherchePointTournee.value) {
        return 'Recherchez une livraison en préparation à ajouter au parcours.';
    }

    return 'Détails de la livraison associée à ce point.';
});

const changerModeConfiguration = () => {
    if (configurationLivraison.mode_livraison === 'multi_points' && configurationLivraison.points.length === 0 && livraisonAConfigurer.value) {
        configurationLivraison.points = [normaliserPointTournee(livraisonAConfigurer.value)];
    }
};

const reinitialiserSelectionPointTournee = () => {
    pointTourneeEnCours.value = null;
    adressePointTournee.value = '';
    contactPointTournee.value = '';
};

const ouvrirModalPointTournee = (index) => {
    pointTourneeActif.value = index;
    modeRecherchePointTournee.value = false;
    reinitialiserSelectionPointTournee();
    modalPointTournee.value = true;
};

const ouvrirAjoutPointTournee = () => {
    pointTourneeActif.value = null;
    modeRecherchePointTournee.value = true;
    recherchePointTournee.value = '';
    resultatsRecherchePointTournee.value = [];
    reinitialiserSelectionPointTournee();
    modalPointTournee.value = true;

    nextTick(() => champRecherchePointTournee.value?.focus());
};

const activerRecherchePointTournee = () => {
    modeRecherchePointTournee.value = true;
    recherchePointTournee.value = '';
    resultatsRecherchePointTournee.value = [];
    reinitialiserSelectionPointTournee();

    nextTick(() => champRecherchePointTournee.value?.focus());
};

const annulerSelectionPointTournee = () => {
    reinitialiserSelectionPointTournee();

    nextTick(() => champRecherchePointTournee.value?.focus());
};

const fermerModalPointTournee = () => {
    if (timerRecherchePointTournee) {
        clearTimeout(timerRecherchePointTournee);
        timerRecherchePointTournee = null;
    }

    modalPointTournee.value = false;
    pointTourneeActif.value = null;
    modeRecherchePointTournee.value = false;
    recherchePointTournee.value = '';
    resultatsRecherchePointTournee.value = [];
    chargementRecherchePointTournee.value = false;
    chargementDetailPointTournee.value = false;
    livraisonEnCoursSelection.value = null;
    reinitialiserSelectionPointTournee();
};

const retirerPointTournee = () => {
    if (pointTourneeActif.value === null) {
        return;
    }

    if (configurationLivraison.points.length <= 2) {
        notifier('warning', 'Une tournée doit contenir au moins 2 points.');
        return;
    }

    configurationLivraison.points.splice(pointTourneeActif.value, 1);
    fermerModalPointTournee();
    notifier('success', 'Point retiré du parcours.');
};

const enregistrerCoordonneesPointTournee = () => {
    const point = pointTourneeSelectionne.value;

    if (!point) {
        return;
    }

    const adresse = String(point.adresse_livraison || '').trim();
    const contact = String(point.contact_livraison || '').trim();

    if (!adresse) {
        notifier('warning', 'Précisez le lieu de livraison de ce point.');
        return;
    }

    if (!contact) {
        notifier('warning', 'Précisez le contact de livraison de ce point.');
        return;
    }

    point.adresse_livraison = adresse;
    point.contact_livraison = contact;
    notifier('success', 'Lieu et contact de livraison enregistrés.');
    fermerModalPointTournee();
};

const rechercherLivraisonsPointTournee = async () => {
    const query = recherchePointTournee.value.trim();

    if (query.length < 2) {
        resultatsRecherchePointTournee.value = [];
        chargementRecherchePointTournee.value = false;
        return;
    }

    chargementRecherchePointTournee.value = true;

    try {
        const response = await axiosInstance.get('/livraisons', {
            params: {
                recherche: query,
                statut: 'en_preparation',
                sans_tournee: 1,
            },
        });

        const liste = Array.isArray(response.data) ? response.data : response.data?.data || [];
        const idsSelectionnes = new Set(configurationLivraison.points.map((point) => String(point.id)));

        resultatsRecherchePointTournee.value = liste.filter((livraison) => !idsSelectionnes.has(String(livraison.id)));
    } catch (error) {
        console.error('Erreur lors de la recherche des livraisons:', error);
        resultatsRecherchePointTournee.value = [];
        notifier('error', 'Erreur lors de la recherche des livraisons.');
    } finally {
        chargementRecherchePointTournee.value = false;
    }
};

const selectionnerLivraisonPointTournee = async (livraisonResume) => {
    if (chargementDetailPointTournee.value) {
        return;
    }

    chargementDetailPointTournee.value = true;
    livraisonEnCoursSelection.value = livraisonResume.id;

    try {
        const response = await axiosInstance.get(`/livraisons/${livraisonResume.id}`);
        const point = normaliserPointTournee(response.data);

        pointTourneeEnCours.value = point;
        adressePointTournee.value = point.adresse_livraison;
        contactPointTournee.value = point.contact_livraison;

        nextTick(() => {
            const champ = document.getElementById('adresse-point-tournee');
            champ?.focus();
        });
    } catch (error) {
        console.error('Erreur lors du chargement de la livraison sélectionnée:', error);
        notifier('error', 'Erreur lors du chargement de la livraison sélectionnée.');
    } finally {
        chargementDetailPointTournee.value = false;
        livraisonEnCoursSelection.value = null;
    }
};

const confirmerPointTournee = () => {
    if (!pointTourneeEnCours.value) {
        return;
    }

    const adresse = adressePointTournee.value.trim();
    const contact = contactPointTournee.value.trim();

    if (!adresse) {
        notifier('warning', 'Précisez le lieu de livraison du point.');
        return;
    }

    if (!contact) {
        notifier('warning', 'Précisez le contact de livraison du point.');
        return;
    }

    const point = {
        ...pointTourneeEnCours.value,
        adresse_livraison: adresse,
        contact_livraison: contact,
    };

    if (pointTourneeActif.value !== null) {
        configurationLivraison.points.splice(pointTourneeActif.value, 1, point);
        notifier('success', `Point ${pointTourneeActif.value + 1} mis à jour.`);
    } else {
        configurationLivraison.points.push(point);
        notifier('success', 'Point ajouté au parcours.');
    }

    fermerModalPointTournee();
};

watch(recherchePointTournee, () => {
    if (timerRecherchePointTournee) {
        clearTimeout(timerRecherchePointTournee);
    }

    timerRecherchePointTournee = setTimeout(() => {
        rechercherLivraisonsPointTournee();
    }, 300);
});

const soumettreConfiguration = async () => {
    if (!configurationLivraison.transporteur_id) {
        notifier('warning', 'Sélectionnez un livreur avant de continuer.');
        return;
    }

    if (configurationLivraison.mode_livraison === 'multi_points') {
        if (configurationLivraison.points.length < 2) {
            notifier('warning', 'Ajoutez au moins 2 points pour créer une tournée.');
            return;
        }

        const ids = configurationLivraison.points.map((point) => Number(point.id));

        if (new Set(ids).size !== ids.length) {
            notifier('error', 'Une livraison ne peut pas apparaître plusieurs fois dans la tournée.');
            return;
        }

        for (const [index, point] of configurationLivraison.points.entries()) {
            if (!String(point.adresse_livraison || '').trim()) {
                notifier('warning', `Précisez le lieu de livraison du point ${index + 1}.`);
                ouvrirModalPointTournee(index);
                return;
            }

            if (!String(point.contact_livraison || '').trim()) {
                notifier('warning', `Précisez le contact de livraison du point ${index + 1}.`);
                ouvrirModalPointTournee(index);
                return;
            }
        }

        confirmationTournee.source = 'livraisons';
        confirmationTournee.date_tournee = String(livraisonAConfigurer.value?.date_livraison || new Date().toISOString()).slice(0, 10);
        confirmationTournee.transporteur_id = configurationLivraison.transporteur_id;
        confirmationTournee.transporteur_nom = transporteurSelectionne.value?.nom || '';
        confirmationTournee.geolocalisation = Boolean(configurationLivraison.geolocalisation);
        confirmationTournee.observations = '';
        confirmationTournee.points = configurationLivraison.points.map((point, index) => ({
            ordre: index + 1,
            livraison_id: point.id,
            livraison_uuid: point.uuid ?? null,
            code_livraison: point.code_livraison,
            client_nom: point.client_nom,
            bordereau_reference: point.bordereau_reference,
            adresse_livraison: String(point.adresse_livraison).trim(),
            contact_livraison: String(point.contact_livraison).trim(),
        }));
        modalConfirmationTournee.value = true;

        return;
    }

    enregistrementConfiguration.value = true;

    try {
        await axiosInstance.put(`/livraisons/${livraisonAConfigurer.value.id}/configurer`, {
            transporteur_id: configurationLivraison.transporteur_id,
            transporteur_uuid:
                (configurationLivraison.transporteur_uuid || window.$uuid?.uuidForId(transporteurs.value, configurationLivraison.transporteur_id)) ??
                null,
            mode_livraison: 'directe',
            geolocalisation: Boolean(configurationLivraison.geolocalisation),
        });
        notifier('success', 'Livraison configurée et affectée au livreur.');
        fermerConfigurationLivraison();
        await chargerDonnees();
    } catch (error) {
        console.error('Erreur lors de la configuration de la livraison:', error);
        const details = error.response?.data?.details;
        const premierDetail = details ? Object.values(details)[0] : null;
        const message =
            (Array.isArray(premierDetail) ? premierDetail[0] : premierDetail) ||
            error.response?.data?.error ||
            'Erreur lors de la configuration de la livraison';
        notifier('error', message);
    } finally {
        enregistrementConfiguration.value = false;
    }
};

const lienGoogleMaps = (latitude, longitude) => {
    if (latitude === null || latitude === undefined || longitude === null || longitude === undefined) {
        return null;
    }
    return `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`;
};

const lienItineraire = (point) => {
    const destination = point?.latitude && point?.longitude ? `${point.latitude},${point.longitude}` : point?.adresse;

    if (!destination) {
        return null;
    }

    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}`;
};

const voirDetails = async (bordereau) => {
    try {
        // Charger les détails complets du bordereau
        const response = await axiosInstance.get(`/bordereaux-livraison/${bordereau.id}`);
        // S'assurer que chaque article a bien les données nécessaires
        if (response.data.articles && Array.isArray(response.data.articles)) {
            response.data.articles.forEach((article, index) => {});
        }
        bordereauSelectionne.value = response.data;
        modalDetailsBordereau.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        afficherMessage('error', 'Chargement impossible', 'Erreur lors du chargement des détails du bordereau.');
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

const validerBordereau = (bordereau) => {
    ouvrirConfirmationAction({
        titre: 'Valider le bordereau',
        message: `Êtes-vous sûr de vouloir valider le bordereau ${bordereau.numero_bordereau} ?`,
        details: 'Le bordereau passera au statut validé.',
        libelleConfirmer: 'Valider le bordereau',
        variante: 'success',
        action: async () => {
            try {
                await axiosInstance.put(`/bordereaux-livraison/${bordereau.id}/valider`);
                await chargerDonnees();
                afficherMessage('success', 'Bordereau validé', 'Bordereau validé avec succès.');

                if (modalDetailsBordereau.value) {
                    fermerModalDetails();
                }
            } catch (error) {
                console.error('Erreur lors de la validation:', error);
                afficherMessage('error', 'Validation impossible', 'Erreur lors de la validation du bordereau.', error.response?.data?.message || error.message);
            }
        },
    });
};

const modalAnnulationBordereau = ref(false);
const bordereauAAnnuler = ref(null);
const motifAnnulationBordereau = ref('');

const annulerBordereau = (bordereau) => {
    bordereauAAnnuler.value = bordereau;
    motifAnnulationBordereau.value = '';
    modalAnnulationBordereau.value = true;
};

const fermerModalAnnulationBordereau = () => {
    modalAnnulationBordereau.value = false;
    bordereauAAnnuler.value = null;
    motifAnnulationBordereau.value = '';
};

const confirmerAnnulationBordereau = async () => {
    const bordereau = bordereauAAnnuler.value;
    const motif = motifAnnulationBordereau.value.trim();

    if (!bordereau) return;

    if (!motif) {
        afficherMessage('warning', 'Motif requis', "Veuillez indiquer un motif d'annulation.");
        return;
    }

    try {
        await axiosInstance.put(`/bordereaux-livraison/${bordereau.id}/annuler`, {
            motif,
        });

        fermerModalAnnulationBordereau();
        await chargerDonnees();
        afficherMessage('success', 'Bordereau annulé', 'Bordereau annulé avec succès.');

        if (modalDetailsBordereau.value) {
            fermerModalDetails();
        }
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);
        afficherMessage('error', 'Annulation impossible', "Erreur lors de l'annulation du bordereau.", error.response?.data?.message || error.message);
    }
};

const creerLivraisonDepuisBordereau = async (bordereau) => {
    // Vérifier que le bordereau a un ID valide
    if (!bordereau || !bordereau.id) {
        console.error('❌ Bordereau invalide:', bordereau);
        afficherMessage('error', 'Action impossible', 'Bordereau invalide. Impossible de créer la livraison.');
        return;
    }

    // Pré-remplir le formulaire de livraison
    rechercheBordereau.value = bordereau.numero_bordereau || '';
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

    // Fermer le modal, ouvrir le formulaire et passer à l'onglet livraisons
    fermerModalDetails();
    changerOnglet('livraisons');
    afficherFormulaireLivraison.value = true;
    chargerReferentiels();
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
        afficherMessage('error', 'Sauvegarde impossible', 'Erreur lors de la sauvegarde du commentaire.');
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

const terminerLivraison = (livraison) => {
    ouvrirConfirmationAction({
        titre: 'Terminer la livraison',
        message: `Confirmer la finalisation de la livraison ${livraison.code_livraison} ?`,
        details: 'Cette action va marquer tous les articles comme « Livrés ».',
        libelleConfirmer: 'Terminer la livraison',
        variante: 'success',
        action: async () => {
            try {
                await axiosInstance.put(`/livraisons/${livraison.id}/terminer`);
                await chargerDonnees();
                afficherMessage('success', 'Livraison terminée', 'Livraison terminée avec succès.', 'Tous les articles sont maintenant marqués comme livrés.\nStatut : Terminée');
            } catch (error) {
                console.error('Erreur lors de la finalisation:', error);
                const errorMsg = error.response?.data?.error || 'Erreur lors de la finalisation de la livraison';
                afficherMessage('error', 'Erreur', 'Une erreur est survenue.', errorMsg);
            }
        },
    });
};

const ouvrirModalAnnulationLivraison = (livraison) => {
    livraisonAAnnuler.value = livraison;
    motifAnnulationLivraison.value = '';
    modalAnnulationLivraison.value = true;
};

const fermerModalAnnulationLivraison = () => {
    if (enregistrementAnnulationLivraison.value) {
        return;
    }

    modalAnnulationLivraison.value = false;
    livraisonAAnnuler.value = null;
    motifAnnulationLivraison.value = '';
};

const confirmerAnnulationLivraison = async () => {
    if (!livraisonAAnnuler.value) {
        return;
    }

    const motif = motifAnnulationLivraison.value.trim();

    if (!motif) {
        notifier('warning', "Veuillez indiquer le motif de l'annulation.");
        return;
    }

    enregistrementAnnulationLivraison.value = true;

    try {
        const response = await axiosInstance.put(`/livraisons/${livraisonAAnnuler.value.id}/annuler`, { motif });
        const stockRestaure = Boolean(response.data?.message?.includes('stock'));

        modalAnnulationLivraison.value = false;
        livraisonAAnnuler.value = null;
        motifAnnulationLivraison.value = '';

        notifier('success', stockRestaure ? 'Livraison annulée et stock restauré.' : 'Livraison annulée. Le bordereau est repassé au statut validé.');

        await chargerDonnees();
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);
        const errorMsg = error.response?.data?.error || error.response?.data?.message?.motif?.[0] || "Erreur lors de l'annulation de la livraison";
        notifier('error', errorMsg);
    } finally {
        enregistrementAnnulationLivraison.value = false;
    }
};

// Timer pour la recherche dynamique
let searchTimerBordereaux = null;
let searchTimerLivraisons = null;
let searchTimerTournees = null;

const rechercheDynamiqueBordereaux = () => {
    paginationBordereaux.page = 1;

    if (searchTimerBordereaux) {
        clearTimeout(searchTimerBordereaux);
    }
    searchTimerBordereaux = setTimeout(() => {
        chargerBordereaux();
    }, 300);
};

const rechercheDynamiqueLivraisons = () => {
    paginationLivraisons.page = 1;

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
let requeteBordereaux = 0;
let requeteLivraisons = 0;
let requeteTournees = 0;
let promesseReferentiels = null;

// Référentiels utilisés uniquement par les formulaires : chargés à la demande
const chargerReferentiels = ({ force = false } = {}) => {
    if (force) {
        promesseReferentiels = null;
    }

    if (promesseReferentiels) {
        return promesseReferentiels;
    }

    chargementReferentiels.value = true;
    promesseReferentiels = Promise.all([
        axiosInstance.get('/transporteurs', { params: { compact: 1 } }),
        axiosInstance.get('/bordereaux-livraison/bordereaux-valides'),
    ])
        .then(([transporteursRes, bordereauxValidesRes]) => {
            transporteurs.value = extraireDonnees(transporteursRes.data);
            bordereauxValides.value = extraireDonnees(bordereauxValidesRes.data);
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des référentiels:', error);
            promesseReferentiels = null;
        })
        .finally(() => {
            chargementReferentiels.value = false;
        });

    return promesseReferentiels;
};

// Préchargement des référentiels pendant les temps morts
const planifierPrechargementReferentiels = () => {
    if (typeof window === 'undefined') {
        return;
    }

    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(() => chargerReferentiels(), { timeout: 2500 });
        return;
    }

    window.setTimeout(() => chargerReferentiels(), 1500);
};

// Pagination
const appliquerPagination = (pagination, data) => {
    if (!data || Array.isArray(data)) {
        pagination.total = Array.isArray(data) ? data.length : 0;
        pagination.last_page = 1;
        return;
    }

    pagination.page = Number(data.current_page) || 1;
    pagination.total = Number(data.total) || 0;
    pagination.last_page = Math.max(Number(data.last_page) || 1, 1);
    pagination.per_page = Number(data.per_page) || pagination.per_page;
};

const pagesPagination = (pagination) => {
    const pages = [];
    const debut = Math.max(1, pagination.page - 2);
    const fin = Math.min(pagination.last_page, pagination.page + 2);

    for (let page = debut; page <= fin; page++) {
        pages.push(page);
    }

    return pages;
};

const changerPageBordereaux = (page) => {
    if (page < 1 || page > paginationBordereaux.last_page || page === paginationBordereaux.page) {
        return;
    }

    paginationBordereaux.page = page;
    chargerBordereaux();
};

const changerTaillePageBordereaux = () => {
    paginationBordereaux.page = 1;
    chargerBordereaux();
};

const changerPageLivraisons = (page) => {
    if (page < 1 || page > paginationLivraisons.last_page || page === paginationLivraisons.page) {
        return;
    }

    paginationLivraisons.page = page;
    chargerLivraisons();
};

const changerTaillePageLivraisons = () => {
    paginationLivraisons.page = 1;
    chargerLivraisons();
};

// Charger les bordereaux avec filtres
const chargerBordereaux = async () => {
    const token = ++requeteBordereaux;
    chargementBordereaux.value = true;

    try {
        const [bordereauxRes, statsRes] = await Promise.all([
            axiosInstance.get('/bordereaux-livraison', {
                params: {
                    ...filtresBordereaux,
                    paginate: 1,
                    page: paginationBordereaux.page,
                    per_page: paginationBordereaux.per_page,
                },
            }),
            axiosInstance.get('/bordereaux-livraison/statistiques', { params: filtresBordereaux }),
        ]);

        if (token !== requeteBordereaux) {
            return;
        }

        appliquerPagination(paginationBordereaux, bordereauxRes.data);
        bordereaux.value = extraireDonnees(bordereauxRes.data);

        if (bordereaux.value.length === 0 && paginationBordereaux.page > paginationBordereaux.last_page) {
            paginationBordereaux.page = paginationBordereaux.last_page;
            chargerBordereaux();
            return;
        }

        Object.assign(stats, statsRes.data);
        donneesBordereauxChargees.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des bordereaux:', error);
    } finally {
        if (token === requeteBordereaux) {
            chargementBordereaux.value = false;
        }
    }
};

// Charger les livraisons avec filtres
const chargerLivraisons = async () => {
    const token = ++requeteLivraisons;
    chargementLivraisons.value = true;

    try {
        const [livraisonsRes, statsLivraisonsRes] = await Promise.all([
            axiosInstance.get('/livraisons', {
                params: {
                    ...filtresLivraisons,
                    paginate: 1,
                    page: paginationLivraisons.page,
                    per_page: paginationLivraisons.per_page,
                },
            }),
            axiosInstance.get('/livraisons/statistiques', { params: filtresLivraisons }),
        ]);

        if (token !== requeteLivraisons) {
            return;
        }

        appliquerPagination(paginationLivraisons, livraisonsRes.data);
        livraisons.value = extraireDonnees(livraisonsRes.data);

        if (livraisons.value.length === 0 && paginationLivraisons.page > paginationLivraisons.last_page) {
            paginationLivraisons.page = paginationLivraisons.last_page;
            chargerLivraisons();
            return;
        }

        Object.assign(stats, statsLivraisonsRes.data);
        donneesLivraisonsChargees.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des livraisons:', error);
    } finally {
        if (token === requeteLivraisons) {
            chargementLivraisons.value = false;
        }
    }
};

// Chargement initial : uniquement l'onglet visible et les statistiques globales
const initialiserPage = async () => {
    const token = ++requeteBordereaux;
    chargementBordereaux.value = true;

    try {
        const [bordereauxRes, statsBordereauxRes, statsLivraisonsRes] = await Promise.all([
            axiosInstance.get('/bordereaux-livraison', {
                params: {
                    ...filtresBordereaux,
                    paginate: 1,
                    page: paginationBordereaux.page,
                    per_page: paginationBordereaux.per_page,
                },
            }),
            axiosInstance.get('/bordereaux-livraison/statistiques', { params: filtresBordereaux }),
            axiosInstance.get('/livraisons/statistiques', { params: filtresLivraisons }),
        ]);

        if (token !== requeteBordereaux) {
            return;
        }

        appliquerPagination(paginationBordereaux, bordereauxRes.data);
        bordereaux.value = extraireDonnees(bordereauxRes.data);
        Object.assign(stats, statsBordereauxRes.data, statsLivraisonsRes.data);
        donneesBordereauxChargees.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    } finally {
        if (token === requeteBordereaux) {
            chargementBordereaux.value = false;
        }
    }
};

// Rechargement après une action (validation, annulation, création…)
const chargerDonnees = async () => {
    await Promise.all([chargerBordereaux(), chargerLivraisons(), donneesTourneesChargees.value ? chargerTournees() : Promise.resolve()]);
    chargerReferentiels({ force: true });
};

const changerOnglet = (onglet) => {
    ongletActif.value = onglet;

    if (onglet === 'livraisons' && !donneesLivraisonsChargees.value) {
        chargerLivraisons();
    }

    if (onglet === 'tournees' && !donneesTourneesChargees.value) {
        chargerTournees();
    }
};

// -------------------- Tournées --------------------
const chargerTournees = async () => {
    const token = ++requeteTournees;
    chargementTournees.value = true;

    try {
        const [tourneesRes, statsRes] = await Promise.all([
            axiosInstance.get('/tournees', {
                params: {
                    ...filtresTournees,
                    paginate: 1,
                    page: paginationTournees.page,
                    per_page: paginationTournees.per_page,
                },
            }),
            axiosInstance.get('/tournees/statistiques'),
        ]);

        if (token !== requeteTournees) {
            return;
        }

        appliquerPagination(paginationTournees, tourneesRes.data);
        tournees.value = extraireDonnees(tourneesRes.data);

        if (tournees.value.length === 0 && paginationTournees.page > paginationTournees.last_page) {
            paginationTournees.page = paginationTournees.last_page;
            chargerTournees();
            return;
        }

        Object.assign(statsTournees, statsRes.data);
        donneesTourneesChargees.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des tournées:', error);
        notifier('error', 'Erreur lors du chargement des tournées.');
    } finally {
        if (token === requeteTournees) {
            chargementTournees.value = false;
        }
    }
};

const changerPageTournees = (page) => {
    if (page < 1 || page > paginationTournees.last_page || page === paginationTournees.page) {
        return;
    }

    paginationTournees.page = page;
    chargerTournees();
};

const changerTaillePageTournees = () => {
    paginationTournees.page = 1;
    chargerTournees();
};

const rechercheDynamiqueTournees = () => {
    paginationTournees.page = 1;

    if (searchTimerTournees) {
        clearTimeout(searchTimerTournees);
    }

    searchTimerTournees = setTimeout(() => {
        chargerTournees();
    }, 300);
};

const reinitialiserFormulaireTournee = () => {
    formTournee.date_tournee = new Date().toISOString().split('T')[0];
    formTournee.transporteur_id = '';
    formTournee.observations = '';
    formTournee.arrets = [];
    rechercheBordereauArret.value = '';
    suggestionsBordereauxArret.value = [];
    afficherSuggestionsBordereauArret.value = false;
};

const ouvrirNouvelleTournee = () => {
    reinitialiserFormulaireTournee();
    afficherFormulaireTournee.value = true;
    chargerReferentiels();
};

const fermerFormulaireTournee = () => {
    afficherFormulaireTournee.value = false;
    reinitialiserFormulaireTournee();
};

const rechercherBordereauxArret = async () => {
    const query = rechercheBordereauArret.value.trim();

    if (query.length < 2) {
        suggestionsBordereauxArret.value = [];
        afficherSuggestionsBordereauArret.value = false;
        return;
    }

    try {
        await chargerReferentiels();

        const dejaSelectionnes = new Set(formTournee.arrets.map((arret) => arret.bordereau_id));
        const recherche = query.toLowerCase();

        suggestionsBordereauxArret.value = bordereauxValides.value
            .filter((bl) => !dejaSelectionnes.has(bl.id))
            .filter((bl) => {
                const numero = (bl.numero_bordereau || '').toLowerCase();
                const client = (bl.client || '').toLowerCase();

                return numero.includes(recherche) || client.includes(recherche);
            })
            .slice(0, 8);

        afficherSuggestionsBordereauArret.value = true;
    } catch (error) {
        console.error('Erreur recherche bordereaux tournée:', error);
        suggestionsBordereauxArret.value = [];
    }
};

const ajouterArret = (bordereau) => {
    if (formTournee.arrets.some((arret) => arret.bordereau_id === bordereau.id)) {
        return;
    }

    formTournee.arrets.push({
        bordereau_id: bordereau.id,
        numero_bordereau: bordereau.numero_bordereau,
        client: bordereau.client,
        adresse_livraison: bordereau.adresse_livraison || '',
        contact_livraison: bordereau.contact_livraison || '',
    });

    rechercheBordereauArret.value = '';
    suggestionsBordereauxArret.value = [];
    afficherSuggestionsBordereauArret.value = false;
};

const retirerArret = (index) => {
    formTournee.arrets.splice(index, 1);
};

const creerTournee = () => {
    if (!formTournee.date_tournee) {
        notifier('warning', 'La date de la tournée est obligatoire.');
        return;
    }

    if (formTournee.arrets.length === 0) {
        notifier('warning', 'Ajoutez au moins un arrêt à la tournée.');
        return;
    }

    const transporteur = transporteurs.value.find((item) => String(item.id) === String(formTournee.transporteur_id));

    confirmationTournee.source = 'bordereaux';
    confirmationTournee.date_tournee = formTournee.date_tournee;
    confirmationTournee.transporteur_id = formTournee.transporteur_id || '';
    confirmationTournee.transporteur_nom = transporteur?.nom || '';
    confirmationTournee.geolocalisation = false;
    confirmationTournee.observations = formTournee.observations || '';
    confirmationTournee.points = formTournee.arrets.map((arret, index) => ({
        ordre: index + 1,
        bordereau_id: arret.bordereau_id,
        code_livraison: arret.numero_bordereau,
        client_nom: arret.client,
        bordereau_reference: arret.numero_bordereau,
        adresse_livraison: arret.adresse_livraison || '',
        contact_livraison: arret.contact_livraison || '',
    }));
    modalConfirmationTournee.value = true;
};

const fermerConfirmationTournee = () => {
    if (enregistrementTournee.value) {
        return;
    }

    modalConfirmationTournee.value = false;
};

const confirmerCreationTournee = async () => {
    if (enregistrementTournee.value) {
        return;
    }

    enregistrementTournee.value = true;

    try {
        if (confirmationTournee.source === 'bordereaux') {
            await axiosInstance.post('/tournees', {
                date_tournee: confirmationTournee.date_tournee,
                transporteur_id: confirmationTournee.transporteur_id || null,
                transporteur_uuid: confirmationTournee.transporteur_uuid || null,
                observations: confirmationTournee.observations || null,
                arrets: confirmationTournee.points.map((point) => ({
                    bordereau_id: point.bordereau_id,
                    adresse_livraison: point.adresse_livraison || null,
                    contact_livraison: point.contact_livraison || null,
                })),
            });

            notifier('success', 'Tournée créée avec succès.');
            modalConfirmationTournee.value = false;
            fermerFormulaireTournee();
            await Promise.all([chargerTournees(), chargerLivraisons(), chargerBordereaux()]);
            chargerReferentiels({ force: true });
        } else {
            const livraisonIds = confirmationTournee.points.map((point) => point.livraison_id ?? point.livraison_uuid);

            const response = await axiosInstance.post('/tournees/depuis-livraisons', {
                date_tournee: confirmationTournee.date_tournee,
                transporteur_id: confirmationTournee.transporteur_id,
                transporteur_uuid:
                    (confirmationTournee.transporteur_uuid || window.$uuid?.uuidForId(transporteurs.value, confirmationTournee.transporteur_id)) ??
                    null,
                geolocalisation: Boolean(confirmationTournee.geolocalisation),
                observations: confirmationTournee.observations || null,
                livraison_ids: livraisonIds,
                points: confirmationTournee.points.map((point) => ({
                    livraison_id: point.livraison_id ?? null,
                    livraison_uuid: point.livraison_uuid ?? null,
                    adresse_livraison: point.adresse_livraison,
                    contact_livraison: point.contact_livraison,
                })),
            });

            const codeTournee = response.data?.code_tournee;
            notifier(
                'success',
                codeTournee
                    ? `Tournée ${codeTournee} créée avec ${livraisonIds.length} arrêts.`
                    : `Tournée créée avec ${livraisonIds.length} arrêts.`,
            );
            modalConfirmationTournee.value = false;
            fermerConfigurationLivraison();
            await Promise.all([chargerDonnees(), chargerTournees()]);
        }
    } catch (error) {
        console.error('Erreur lors de la création de la tournée:', error);
        const details = error.response?.data?.details;
        const premierDetail = details ? Object.values(details)[0] : null;
        const message =
            (Array.isArray(premierDetail) ? premierDetail[0] : premierDetail) ||
            error.response?.data?.error ||
            'Erreur lors de la création de la tournée.';
        notifier('error', message);
    } finally {
        enregistrementTournee.value = false;
    }
};

const voirDetailTournee = async (tournee) => {
    tourneeDetaillee.value = tournee;
    modalDetailTournee.value = true;
    chargementTourneeDetaillee.value = true;

    try {
        const response = await axiosInstance.get(`/tournees/${tournee.id}`);
        tourneeDetaillee.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement du détail de la tournée:', error);
        notifier('error', 'Erreur lors du chargement du détail de la tournée.');
    } finally {
        chargementTourneeDetaillee.value = false;
    }
};

const fermerDetailTournee = () => {
    modalDetailTournee.value = false;
    tourneeDetaillee.value = null;
};

const ouvrirDetailTourneeDepuisLivraison = (livraison) => {
    const tourneeId = livraison?.tournee_id || livraison?.tournee?.id;

    if (!tourneeId) {
        return;
    }

    voirDetailTournee({
        id: tourneeId,
        code_tournee: livraison?.code_tournee || livraison?.tournee?.code_tournee || '',
    });
};

const demarrerTournee = (tournee) => {
    tourneeADemarrer.value = tournee;
    modalDemarrageTournee.value = true;
};

const fermerDemarrageTournee = () => {
    if (enregistrementDemarrageTournee.value) {
        return;
    }

    modalDemarrageTournee.value = false;
    tourneeADemarrer.value = null;
};

const confirmerDemarrageTournee = async () => {
    const tournee = tourneeADemarrer.value;

    if (!tournee || enregistrementDemarrageTournee.value) {
        return;
    }

    enregistrementDemarrageTournee.value = true;

    try {
        await axiosInstance.put(`/tournees/${tournee.id}/commencer`);
        notifier('success', `Tournée ${tournee.code_tournee} démarrée. Le stock a été déduit.`);
        modalDemarrageTournee.value = false;
        tourneeADemarrer.value = null;
        await Promise.all([chargerTournees(), chargerLivraisons(), chargerBordereaux()]);

        if (modalDetailTournee.value && tourneeDetaillee.value?.id === tournee.id) {
            await voirDetailTournee(tournee);
        }
    } catch (error) {
        const details = error?.response?.data?.details;
        const premierDetail = details ? Object.values(details)[0] : null;
        const message =
            (Array.isArray(premierDetail) ? premierDetail[0] : premierDetail) ||
            error?.response?.data?.error ||
            'Erreur lors du démarrage de la tournée.';
        notifier('error', message);
    } finally {
        enregistrementDemarrageTournee.value = false;
    }
};

const terminerTournee = async (tournee) => {
    try {
        await axiosInstance.put(`/tournees/${tournee.id}/terminer`);
        notifier('success', 'Tournée terminée avec succès.');
        await Promise.all([chargerTournees(), chargerLivraisons(), chargerBordereaux()]);

        if (modalDetailTournee.value && tourneeDetaillee.value?.id === tournee.id) {
            await voirDetailTournee(tournee);
        }
    } catch (error) {
        notifier('error', error?.response?.data?.error || 'Erreur lors de la clôture de la tournée.');
    }
};

const annulerTournee = (tournee) => {
    tourneeAAnnuler.value = tournee;
    motifAnnulationTournee.value = '';
    modalAnnulationTournee.value = true;

    nextTick(() => {
        document.getElementById('motif-annulation-tournee')?.focus();
    });
};

const fermerAnnulationTournee = () => {
    if (enregistrementAnnulationTournee.value) {
        return;
    }

    modalAnnulationTournee.value = false;
    tourneeAAnnuler.value = null;
    motifAnnulationTournee.value = '';
};

const confirmerAnnulationTournee = async () => {
    const tournee = tourneeAAnnuler.value;

    if (!tournee || enregistrementAnnulationTournee.value) {
        return;
    }

    const motif = motifAnnulationTournee.value.trim();

    if (!motif) {
        notifier('warning', "Précisez le motif d'annulation de la tournée.");
        return;
    }

    enregistrementAnnulationTournee.value = true;

    try {
        await axiosInstance.put(`/tournees/${tournee.id}/annuler`, { motif });
        notifier('success', `Tournée ${tournee.code_tournee} annulée avec succès.`);
        modalAnnulationTournee.value = false;
        tourneeAAnnuler.value = null;
        motifAnnulationTournee.value = '';
        await Promise.all([chargerTournees(), chargerLivraisons(), chargerBordereaux()]);

        if (modalDetailTournee.value && tourneeDetaillee.value?.id === tournee.id) {
            await voirDetailTournee(tournee);
        }
    } catch (error) {
        const details = error?.response?.data?.details;
        const premierDetail = details ? Object.values(details)[0] : null;
        const message =
            (Array.isArray(premierDetail) ? premierDetail[0] : premierDetail) ||
            error?.response?.data?.error ||
            "Erreur lors de l'annulation de la tournée.";
        notifier('error', message);
    } finally {
        enregistrementAnnulationTournee.value = false;
    }
};

const telechargerFeuilleRoute = (tournee) => {
    if (!tournee?.id) {
        return;
    }

    window.open(`/tournees/${tournee.id}/pdf`, '_blank');
};

const ouvrirClotureArret = (tournee, arret) => {
    tourneeDeArret.value = tournee;
    arretACloturer.value = arret;

    clotureArret.resultat = 'livre';
    clotureArret.rapport = '';
    clotureArret.receptionnaire = '';
    clotureArret.articles = (arret.articles || []).map((ligne) => ({
        id: ligne.id,
        article: ligne.article,
        quantite_prevue: ligne.quantite,
        quantite_livree: ligne.quantite,
    }));

    modalClotureArret.value = true;
};

const fermerModalClotureArret = () => {
    modalClotureArret.value = false;
    tourneeDeArret.value = null;
    arretACloturer.value = null;
    clotureArret.articles = [];
};

const confirmerClotureArret = async () => {
    if (!tourneeDeArret.value || !arretACloturer.value) {
        return;
    }

    if (!clotureArret.rapport.trim()) {
        notifier('warning', 'Le rapport de livraison est obligatoire.');
        return;
    }

    enregistrementClotureArret.value = true;

    try {
        await axiosInstance.put(`/tournees/${tourneeDeArret.value.id}/arrets/${arretACloturer.value.id}/terminer`, {
            resultat: clotureArret.resultat,
            rapport: clotureArret.rapport,
            receptionnaire: clotureArret.receptionnaire || null,
            articles:
                clotureArret.resultat === 'partiel'
                    ? clotureArret.articles.map((ligne) => ({
                          id: ligne.id,
                          quantite_livree: Number(ligne.quantite_livree) || 0,
                      }))
                    : [],
        });

        const tournee = tourneeDeArret.value;
        notifier('success', 'Arrêt clôturé avec succès.');
        fermerModalClotureArret();

        await Promise.all([chargerTournees(), chargerLivraisons(), chargerBordereaux()]);

        if (modalDetailTournee.value && tourneeDetaillee.value?.id === tournee.id) {
            await voirDetailTournee(tournee);
        }
    } catch (error) {
        notifier('error', error?.response?.data?.error || "Erreur lors de la clôture de l'arrêt.");
    } finally {
        enregistrementClotureArret.value = false;
    }
};

const getStatutTourneeClass = (statut) => {
    switch (statut) {
        case 'brouillon':
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200';
        case 'planifiee':
            return 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-200';
        case 'en_cours':
            return 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200';
        case 'terminee':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'annulee':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200';
    }
};

const getStatutTourneeLabel = (statut) => {
    switch (statut) {
        case 'brouillon':
            return 'Brouillon';
        case 'planifiee':
            return 'Planifiée';
        case 'en_cours':
            return 'En cours';
        case 'terminee':
            return 'Terminée';
        case 'annulee':
            return 'Annulée';
        default:
            return statut || '—';
    }
};

const getStatutArretClass = (statut) => {
    switch (statut) {
        case 'terminee':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'partielle':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200';
        case 'echec':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
        case 'annulee':
            return 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200';
        case 'en_cours':
            return 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200';
    }
};

const getStatutArretLabel = (statut) => {
    switch (statut) {
        case 'en_preparation':
            return 'En préparation';
        case 'assignee':
            return 'Affectée';
        case 'en_cours':
            return 'En cours';
        case 'terminee':
            return 'Livrée';
        case 'partielle':
            return 'Partielle';
        case 'echec':
            return 'Échec';
        case 'annulee':
            return 'Annulée';
        default:
            return statut || '—';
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
        afficherMessage('error', 'Sauvegarde impossible', 'Erreur lors de la sauvegarde du commentaire.');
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
        afficherMessage('error', 'Génération impossible', 'Erreur lors de la génération du PDF.');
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

useDataRefresh(
    [
        'bordereaux',
        'livraisons',
        'factures',
        'clients',
        'stock',
        'articles',
        'transporteurs',
        'agences',
        'modes-paiement',
        'vendeurs',
        'conditionnements',
    ],
    async () => {
        await chargerDonnees();
    },
);

onMounted(async () => {
    await initialiserPage();
    planifierPrechargementReferentiels();
});

// Watchers pour les filtres automatiques des BORDEREAUX
watch(
    filtresBordereaux,
    () => {
        rechercheDynamiqueBordereaux();
    },
    { deep: true },
);

// Watchers pour les filtres automatiques des LIVRAISONS
watch(
    filtresLivraisons,
    () => {
        rechercheDynamiqueLivraisons();
    },
    { deep: true },
);

// Watcher pour les filtres automatiques des TOURNÉES
watch(
    filtresTournees,
    () => {
        rechercheDynamiqueTournees();
    },
    { deep: true },
);
</script>
