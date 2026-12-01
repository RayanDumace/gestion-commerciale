<template>
    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                <div class="relative overflow-hidden bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 px-6 py-7 sm:px-8">
                    <div class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-28 -left-10 h-64 w-64 rounded-full bg-fuchsia-300/20 blur-3xl"></div>
                    <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-start gap-4">
                            <span
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur"
                            >
                                <ChartColumn class="h-6 w-6" />
                            </span>
                            <div class="min-w-0">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold tracking-[0.16em] text-white uppercase ring-1 ring-white/20"
                                >
                                    <Sparkles class="h-3 w-3" /> Suivi financier
                                </span>
                                <h1 class="mt-2 text-2xl font-black tracking-tight text-white sm:text-[28px]">
                                    Gestion des Créances &amp; Échéances
                                </h1>
                                <p class="mt-1 max-w-xl text-sm text-indigo-100">Suivi complet des créances clients et gestion des échéances</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                @click="rechargerDonnees"
                                class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20"
                            >
                                <RefreshCw class="h-4 w-4" /> Actualiser
                            </button>
                            <button
                                @click="exporterDonnees"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-indigo-700 shadow-lg shadow-indigo-950/20 transition hover:bg-indigo-50"
                            >
                                <Download class="h-4 w-4" /> Exporter
                            </button>
                        </div>
                    </div>
                </div>

                <div class="px-4 pt-5 pb-6 sm:px-6">
                    <!-- Statistiques -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div
                            class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-violet-500"></span>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold tracking-widest text-slate-400 uppercase">Total créances</p>
                                    <p class="mt-2 truncate text-xl font-black text-slate-900 tabular-nums">
                                        {{ formatMontant(statistiques.total_echeances) }}
                                    </p>
                                    <p class="mt-1 inline-flex items-center gap-1 text-xs text-slate-500">
                                        <FileText class="h-3 w-3" /> {{ statistiques.nombre_echeances }} facture(s)
                                    </p>
                                </div>
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                >
                                    <Wallet class="h-5 w-5" />
                                </span>
                            </div>
                        </div>

                        <div
                            class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></span>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold tracking-widest text-slate-400 uppercase">À venir (7j)</p>
                                    <p class="mt-2 truncate text-xl font-black text-slate-900 tabular-nums">
                                        {{ formatMontant(statistiques.a_venir_7j) }}
                                    </p>
                                    <p class="mt-1 inline-flex items-center gap-1 text-xs text-slate-500">
                                        <CalendarClock class="h-3 w-3" /> {{ statistiques.nombre_a_venir_7j }} facture(s)
                                    </p>
                                </div>
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                >
                                    <Clock class="h-5 w-5" />
                                </span>
                            </div>
                        </div>

                        <div
                            class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></span>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold tracking-widest text-slate-400 uppercase">En retard</p>
                                    <p class="mt-2 truncate text-xl font-black text-slate-900 tabular-nums">
                                        {{ formatMontant(statistiques.en_retard) }}
                                    </p>
                                    <p class="mt-1 inline-flex items-center gap-1 text-xs text-slate-500">
                                        <TriangleAlert class="h-3 w-3" /> {{ statistiques.nombre_en_retard }} facture(s)
                                    </p>
                                    <p
                                        v-if="statistiques.nombre_recouvrement_escalade > 0"
                                        class="mt-1.5 rounded-lg bg-amber-50 px-2 py-1 text-[11px] leading-snug text-amber-700"
                                    >
                                        dont &gt; 30 j (escalade) : {{ statistiques.nombre_recouvrement_escalade }} facture(s),
                                        {{ formatMontant(statistiques.recouvrement_escalade) }}
                                    </p>
                                </div>
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"
                                >
                                    <TriangleAlert class="h-5 w-5" />
                                </span>
                            </div>
                        </div>

                        <div
                            class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-500 to-pink-500"></span>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold tracking-widest text-slate-400 uppercase">Recouvrement</p>
                                    <p class="mt-2 truncate text-xl font-black text-slate-900 tabular-nums">
                                        {{ formatMontant(statistiques.recouvrement) }}
                                    </p>
                                    <p class="mt-1 inline-flex items-center gap-1 text-xs text-slate-500">
                                        <TrendingUp class="h-3 w-3" /> {{ statistiques.nombre_recouvrement }} facture(s)
                                    </p>
                                    <p
                                        v-if="statistiques.nombre_recouvrement_escalade > 0"
                                        class="mt-1.5 rounded-lg bg-rose-50 px-2 py-1 text-[11px] leading-snug text-rose-700"
                                    >
                                        dont &gt; 30 j (escalade) : {{ statistiques.nombre_recouvrement_escalade }} facture(s),
                                        {{ formatMontant(statistiques.recouvrement_escalade) }}
                                    </p>
                                </div>
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100"
                                >
                                    <Zap class="h-5 w-5" />
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Section Alertes -->
                    <div
                        v-if="alertes.length > 0"
                        class="mt-5 overflow-hidden rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50 via-orange-50 to-amber-50"
                    >
                        <div class="flex items-center justify-between gap-3 border-b border-rose-200/60 px-4 py-3.5 sm:px-5">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-rose-600 text-white shadow-sm shadow-rose-600/30"
                                >
                                    <TriangleAlert class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-rose-900">Alertes créances</h3>
                                    <p class="text-[11px] text-rose-700/80">Échéances à surveiller</p>
                                </div>
                                <span class="ml-1 rounded-full bg-rose-600/10 px-2 py-0.5 text-[10px] font-bold text-rose-700">
                                    {{ alertes.length }}
                                </span>
                            </div>
                            <button
                                @click="actualiserAlertes"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/70 text-rose-600 ring-1 ring-rose-200 transition hover:bg-white"
                                title="Actualiser les alertes"
                            >
                                <RefreshCw class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-2 xl:grid-cols-3">
                            <div
                                v-for="alerte in alertes"
                                :key="alerte.id"
                                class="group relative overflow-hidden rounded-xl border border-white bg-white p-4 shadow-sm ring-1 ring-rose-100/60 transition hover:-translate-y-0.5 hover:shadow-md"
                            >
                                <span class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-rose-500 to-orange-500"></span>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="getAlerteClass(alerte.type)">
                                                {{ getAlerteLabel(alerte.type) }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 text-[11px] text-slate-400">
                                                <CalendarDays class="h-3 w-3" /> {{ alerte.date_echeance }}
                                            </span>
                                        </div>
                                        <h4 class="mt-2 truncate text-sm font-bold text-slate-900">{{ alerte.client_nom }}</h4>
                                        <p class="truncate text-xs text-slate-500">{{ alerte.numero_facture }}</p>
                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-base font-black text-rose-600 tabular-nums">
                                                {{ formatMontant(alerte.montant) }}
                                            </span>
                                            <span
                                                class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                :class="getJoursClass(alerte.jours_retard)"
                                            >
                                                {{
                                                    alerte.jours_retard > 0
                                                        ? alerte.jours_retard + ' j retard'
                                                        : alerte.jours_restants + ' j restants'
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 flex-col gap-1.5">
                                        <button
                                            @click="voirDetailsAlerte(alerte)"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-50 text-slate-500 ring-1 ring-slate-200 transition hover:bg-indigo-50 hover:text-indigo-600"
                                            title="Voir le détail"
                                        >
                                            <Search class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            @click="enregistrerPaiement(alerte)"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 transition hover:bg-emerald-100"
                                            title="Enregistrer un paiement"
                                        >
                                            <Banknote class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Onglets -->
            <div class="mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 p-2 sm:p-3">
                    <nav class="flex gap-1.5 overflow-x-auto" aria-label="Tabs">
                        <button
                            @click="ongletActif = 'echeances'"
                            :class="
                                ongletActif === 'echeances'
                                    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                                    : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'
                            "
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition"
                        >
                            <ChartColumn class="h-4 w-4" /> Échéances
                        </button>
                        <button
                            @click="ongletActif = 'clients'"
                            :class="
                                ongletActif === 'clients'
                                    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                                    : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'
                            "
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition"
                        >
                            <Users class="h-4 w-4" /> Clients
                        </button>
                        <button
                            @click="ongletActif = 'paiements'"
                            :class="
                                ongletActif === 'paiements'
                                    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                                    : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'
                            "
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition"
                        >
                            <CreditCard class="h-4 w-4" /> Paiements
                        </button>
                        <button
                            @click="ongletActif = 'recouvrement'"
                            :class="
                                ongletActif === 'recouvrement'
                                    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                                    : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'
                            "
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition"
                        >
                            <TriangleAlert class="h-4 w-4" /> Recouvrement
                        </button>
                        <button
                            @click="ongletActif = 'soldees'"
                            :class="
                                ongletActif === 'soldees'
                                    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                                    : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'
                            "
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition"
                        >
                            <CircleCheck class="h-4 w-4" /> Créances soldées
                        </button>
                    </nav>
                </div>

                <!-- Contenu des onglets -->
                <div class="space-y-6 p-4 sm:p-6">
                    <!-- Onglet Échéances -->
                    <div v-if="ongletActif === 'echeances'" class="space-y-6">
                        <!-- Filtres Échéances -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-5 flex flex-wrap items-center gap-3 border-b border-slate-100 pb-4">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                >
                                    <ListFilter class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-slate-900">Filtres Échéances</h3>
                                    <p class="text-[11px] text-slate-500">Affinez la liste des échéances à afficher.</p>
                                </div>
                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-bold text-indigo-600">
                                    {{ pagination.echeances.total }} résultat(s)
                                </span>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                <div class="relative">
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Code facture</label>
                                    <input
                                        type="text"
                                        v-model="filtres.code_facture"
                                        class="input-modern"
                                        placeholder="Saisir le code..."
                                        @input="suggererFactures"
                                        @focus="showFactureSuggestions = true"
                                        @blur="() => setTimeout(() => (showFactureSuggestions = false), 200)"
                                    />
                                    <!-- Suggestions de factures -->
                                    <div
                                        v-if="showFactureSuggestions"
                                        class="absolute z-50 mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-2xl sm:min-w-[500px]"
                                    >
                                        <div class="border-b border-blue-200 bg-gradient-to-r from-blue-50 to-indigo-50 px-4 py-2">
                                            <span class="text-sm font-semibold text-slate-700">
                                                {{
                                                    loadingSuggestionsFacture
                                                        ? '🔄 Recherche...'
                                                        : facturesSuggestions.length + ' résultat(s) trouvé(s)'
                                                }}
                                            </span>
                                        </div>
                                        <!-- Loading -->
                                        <div v-if="loadingSuggestionsFacture" class="px-4 py-6 text-center">
                                            <div
                                                class="inline-block h-6 w-6 animate-spin rounded-full border-2 border-blue-600 border-t-transparent"
                                            ></div>
                                            <p class="mt-2 text-sm text-slate-600">Recherche en cours...</p>
                                        </div>
                                        <!-- Aucun résultat -->
                                        <div v-else-if="facturesSuggestions.length === 0" class="px-4 py-6 text-center">
                                            <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                                ></path>
                                            </svg>
                                            <p class="mt-2 text-sm text-slate-500">Aucune facture trouvée</p>
                                        </div>
                                        <!-- Résultats -->
                                        <div v-else class="max-h-72 overflow-y-auto">
                                            <div
                                                v-for="facture in facturesSuggestions"
                                                :key="facture.id"
                                                @click="selectionnerFacture(facture)"
                                                class="cursor-pointer border-b border-slate-100 px-5 py-3 transition-all duration-200 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50"
                                            >
                                                <div class="flex items-center justify-between gap-4">
                                                    <div class="min-w-0 flex-1">
                                                        <div class="text-base font-bold text-blue-700">{{ facture.code_facture }}</div>
                                                        <div class="mt-1 text-sm text-slate-600">👤 {{ facture.client_nom }}</div>
                                                    </div>
                                                    <div class="flex-shrink-0 text-right">
                                                        <div class="text-base font-semibold whitespace-nowrap text-slate-900">
                                                            {{ formatMontant(facture.montant) }}
                                                        </div>
                                                        <div class="mt-1 text-xs whitespace-nowrap text-slate-500">
                                                            📅 {{ formatDate(facture.date_echeance) }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="relative">
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Client</label>
                                    <input
                                        type="text"
                                        v-model="filtres.client_nom"
                                        class="input-modern w-full"
                                        placeholder="Nom du client..."
                                        @input="suggererClients"
                                        @focus="afficherTousClients"
                                        @blur="() => setTimeout(() => (showClientSuggestions = false), 200)"
                                    />
                                    <!-- Suggestions de clients -->
                                    <div
                                        v-if="showClientSuggestions && clientsSuggestions.length > 0"
                                        class="absolute z-50 mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-2xl sm:min-w-[350px]"
                                    >
                                        <div class="border-b border-blue-200 bg-gradient-to-r from-blue-50 to-indigo-50 px-4 py-2">
                                            <span class="text-sm font-semibold text-slate-700"
                                                >{{ clientsSuggestions.length }} client(s) trouvé(s)</span
                                            >
                                        </div>
                                        <div class="max-h-72 overflow-y-auto">
                                            <div
                                                v-for="client in clientsSuggestions"
                                                :key="client.id"
                                                @click="selectionnerClient(client)"
                                                class="cursor-pointer border-b border-slate-100 px-5 py-3 transition-all duration-200 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50"
                                            >
                                                <div class="flex items-center justify-between">
                                                    <div class="flex-1">
                                                        <div class="text-base font-bold text-blue-700">{{ client.nom }}</div>
                                                        <div class="mt-1 text-sm text-slate-600">📋 Code: {{ client.code }}</div>
                                                    </div>
                                                    <div class="ml-3 flex-shrink-0">
                                                        <svg class="h-5 w-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M9 5l7 7-7 7"
                                                            ></path>
                                                        </svg>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Agence</label>
                                    <select v-model="filtres.agence_id" class="input-modern w-full">
                                        <option value="">Toutes les agences</option>
                                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                            {{ agence.libelle || agence.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Statut</label>
                                    <select v-model="filtres.statut" class="input-modern w-full">
                                        <option value="">Tous les statuts</option>
                                        <option value="a_venir">À venir</option>
                                        <option value="retard">En retard</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >🧾 Type de créance</label
                                    >
                                    <select v-model="filtres.type_creance" class="input-modern w-full">
                                        <option value="">Tous les types</option>
                                        <option v-for="type in typesCreance" :key="type.valeur" :value="type.valeur">
                                            {{ type.libelle }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Date échéance début</label
                                    >
                                    <input type="date" v-model="filtres.date_debut" class="input-modern w-full" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Date échéance fin</label>
                                    <input type="date" v-model="filtres.date_fin" class="input-modern w-full" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Montant min (FCFA)</label
                                    >
                                    <input type="number" v-model="filtres.montant_min" class="input-modern w-full" placeholder="0" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Montant max (FCFA)</label
                                    >
                                    <input type="number" v-model="filtres.montant_max" class="input-modern w-full" placeholder="∞" />
                                </div>
                            </div>
                            <div class="mt-5 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <button @click="reinitialiserFiltresEcheances" class="btn-secondary-modern">
                                    <RefreshCw class="h-4 w-4" /> Réinitialiser
                                </button>
                                <div
                                    class="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200"
                                >
                                    <ChartColumn class="h-4 w-4 text-indigo-500" />
                                    {{ pagination.echeances.total }} échéance(s) trouvée(s)
                                </div>
                            </div>
                        </div>

                        <!-- Tableau des échéances -->
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="tableau-creances min-w-full divide-y divide-slate-200">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Client</th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase lg:table-cell"
                                            >
                                                Agence
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase md:table-cell"
                                            >
                                                Facture
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase md:table-cell"
                                            >
                                                Type
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Montant</th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase xl:table-cell"
                                            >
                                                Taux de Remboursement
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Jours Restants/Retard
                                            </th>
                                            <!-- <th
                                                class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">
                                                Statut
                                            </th> -->
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="echeance in echeances" :key="echeance.id" class="hover:bg-slate-50/70">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900">{{ echeance.client_nom || 'N/A' }}</div>
                                                <div class="text-sm text-slate-500">{{ echeance.client_code || 'N/A' }}</div>
                                                <div class="text-xs text-slate-400 md:hidden">{{ echeance.numero_facture || 'N/A' }}</div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap lg:table-cell">
                                                <div class="text-sm font-medium text-slate-900">
                                                    {{ echeance.agence_nom || echeance.agence_libelle || 'N/A' }}
                                                </div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap md:table-cell">
                                                <div class="text-sm text-slate-900">{{ echeance.numero_facture || 'N/A' }}</div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap md:table-cell">
                                                <span
                                                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold"
                                                    :class="classeTypeCreance(echeance.type_creance)"
                                                >
                                                    {{ libelleTypeCreance(echeance.type_creance) }}
                                                </span>
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900">{{ formatMontant(echeance.montant) }}</div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap xl:table-cell">
                                                <div class="flex items-center space-x-2">
                                                    <div
                                                        class="text-sm font-semibold"
                                                        :class="getTauxRemboursementClass(echeance.taux_remboursement || 0)"
                                                    >
                                                        {{ trimDecimalZeros((echeance.taux_remboursement || 0).toFixed(2)) }}%
                                                    </div>
                                                    <div class="h-2 w-16 overflow-hidden rounded-full bg-slate-200">
                                                        <div
                                                            class="h-full transition-all duration-300"
                                                            :class="getTauxRemboursementBarClass(echeance.taux_remboursement || 0)"
                                                            :style="{ width: (echeance.taux_remboursement || 0) + '%' }"
                                                        ></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm" :class="getJoursRestantsClass(echeance.jours_restants)">
                                                    {{
                                                        echeance.jours_restants > 0
                                                            ? echeance.jours_restants + ' jours  restants'
                                                            : echeance.jours_retard > 0
                                                              ? echeance.jours_retard + ' jours retard'
                                                              : "Échéance aujourd'hui"
                                                    }}
                                                </div>
                                            </td>
                                            <!-- <td class="px-6 py-4 whitespace-nowrap">
                                                <span
                                                    class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                                    :class="getStatutClass(echeance.statut)">
                                                    {{ getStatutLabel(echeance.statut) }}
                                                </span>
                                            </td> -->
                                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                                <div class="flex space-x-2">
                                                    <button @click="voirDetails(echeance)" class="text-blue-600 hover:text-blue-900">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                            ></path>
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                    <!-- <button @click="modifierEcheance(echeance)"
                                                        class="text-green-600 hover:text-green-900">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                                            </path>
                                                        </svg>
                                                    </button> -->
                                                    <button @click="enregistrerPaiement(echeance)" class="text-purple-600 hover:text-purple-900">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-if="chargement.echeances && echeances.length === 0" class="space-y-3 border-t border-slate-100 p-6">
                                <Skeleton v-for="n in 5" :key="n" class="h-10 w-full" />
                            </div>
                            <div v-else-if="!chargement.echeances && echeances.length === 0" class="py-12 text-center">
                                <h3 class="text-sm font-medium text-slate-900">Aucune échéance</h3>
                                <p class="mt-1 text-sm text-slate-500">Aucune échéance ne correspond à vos critères de recherche.</p>
                            </div>

                            <PaginationSimple
                                :pagination="pagination.echeances"
                                label="échéance(s)"
                                :disabled="chargement.echeances"
                                @change="changerPage('echeances', $event)"
                            />
                        </div>
                    </div>

                    <!-- Onglet Clients -->
                    <div v-if="ongletActif === 'clients'" class="space-y-6">
                        <!-- Filtres Clients -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-5 flex flex-wrap items-center gap-3 border-b border-slate-100 pb-4">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                >
                                    <Users class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-slate-900">Filtres Clients</h3>
                                    <p class="text-[11px] text-slate-500">Segmentez les clients selon leur profil.</p>
                                </div>
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-600">
                                    {{ pagination.clients.total }} client(s)
                                </span>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Type de client</label>
                                    <select v-model="filtresClients.type_client" class="input-modern">
                                        <option value="">Tous les types</option>
                                        <option value="particulier">Particulier</option>
                                        <option value="entreprise">Entreprise</option>
                                        <option value="gouvernement">Gouvernement</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Délai échéance min (jours)</label
                                    >
                                    <input type="number" v-model="filtresClients.delai_min" class="input-modern" placeholder="0" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Délai échéance max (jours)</label
                                    >
                                    <input type="number" v-model="filtresClients.delai_max" class="input-modern" placeholder="∞" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Montant total min (FCFA)</label
                                    >
                                    <input type="number" v-model="filtresClients.montant_min" class="input-modern" placeholder="0" />
                                </div>
                            </div>
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <button @click="reinitialiserFiltresClients" class="btn-secondary-modern">
                                    <RefreshCw class="h-4 w-4" /> Réinitialiser
                                </button>
                                <div class="flex flex-wrap items-center gap-2">
                                    <div
                                        class="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200"
                                    >
                                        <Users class="h-4 w-4 text-emerald-500" />
                                        {{ pagination.clients.total }} client(s) trouvé(s)
                                    </div>
                                    <button
                                        @click="exporterPDFClients"
                                        class="inline-flex items-center gap-2 rounded-xl bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-600 ring-1 ring-rose-100 transition hover:bg-rose-100"
                                    >
                                        <FileText class="h-4 w-4" /> PDF
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="tableau-creances min-w-full divide-y divide-slate-100">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-6 py-4 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Client</th>
                                            <th
                                                class="hidden px-6 py-4 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase md:table-cell"
                                            >
                                                Type
                                            </th>
                                            <th
                                                class="hidden px-6 py-4 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase lg:table-cell"
                                            >
                                                Délai Échéance
                                            </th>
                                            <th class="px-6 py-4 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Échéances Actives
                                            </th>
                                            <th class="px-6 py-4 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Montant Total
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="client in clientsListe" :key="client.id" class="hover:bg-slate-50/70">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900">{{ client.nom }}</div>
                                                <div class="text-sm text-slate-500">{{ client.code }}</div>
                                                <div class="text-xs text-slate-400 md:hidden">{{ getTypeClientLabel(client.type_client) }}</div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap md:table-cell">
                                                <span
                                                    class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                                    :class="getTypeClientClass(client.type_client)"
                                                >
                                                    {{ getTypeClientLabel(client.type_client) }}
                                                </span>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap lg:table-cell">
                                                <div class="text-sm" :class="getDelaiEcheanceClass(client.delai_echeance)">
                                                    {{ client.delai_echeance }} jours
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-center text-sm">
                                                    <button
                                                        v-if="client.echeances_actives > 0"
                                                        @click="voirCreancesClient(client)"
                                                        class="inline-flex cursor-pointer items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-semibold text-blue-800 transition-colors hover:bg-blue-200"
                                                        title="Cliquer pour voir les détails"
                                                    >
                                                        {{ client.echeances_actives }}
                                                    </button>
                                                    <span
                                                        v-else
                                                        class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-500"
                                                    >
                                                        0
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-bold text-slate-900">{{ formatMontant(client.montant_total) }}</div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-if="chargement.clients && clientsListe.length === 0" class="space-y-3 border-t border-slate-100 p-6">
                                <Skeleton v-for="n in 5" :key="n" class="h-10 w-full" />
                            </div>
                            <div v-else-if="!chargement.clients && clientsListe.length === 0" class="py-12 text-center">
                                <h3 class="text-sm font-medium text-slate-900">Aucun client</h3>
                                <p class="mt-1 text-sm text-slate-500">Aucun client ne correspond à vos critères de recherche.</p>
                            </div>

                            <PaginationSimple
                                :pagination="pagination.clients"
                                label="client(s)"
                                :disabled="chargement.clients"
                                @change="changerPage('clients', $event)"
                            />
                        </div>
                    </div>

                    <!-- Onglet Paiements -->
                    <div v-if="ongletActif === 'paiements'" class="space-y-6">
                        <!-- Statistiques des paiements -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                    >
                                        <Wallet class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Total paiements</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ formatNombre(statsPaiements.totalPaiements) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                    >
                                        <Banknote class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Montant total</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ formatMontant(statsPaiements.montantTotal) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"
                                    >
                                        <Clock class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">En attente</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ statsPaiements.enAttente }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100"
                                    >
                                        <CreditCard class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Modes utilisés</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ statsPaiements.modesPaiement }}
                                            <span class="text-[11px] font-semibold text-slate-400">
                                                / {{ statsPaiements.totalModesDisponibles }}
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filtres Paiements -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-5 flex flex-wrap items-center gap-3 border-b border-slate-100 pb-4">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100"
                                >
                                    <CreditCard class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-slate-900">Filtres Paiements</h3>
                                    <p class="text-[11px] text-slate-500">Retrouvez un encaissement par client, mode ou période.</p>
                                </div>
                                <span class="rounded-full bg-violet-50 px-2.5 py-1 text-[11px] font-bold text-violet-600">
                                    {{ pagination.paiements.total }} paiement(s)
                                </span>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Client</label>
                                    <input v-model="filtresPaiements.client" type="text" placeholder="Nom du client..." class="input-modern" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Numéro Règlement</label>
                                    <input v-model="filtresPaiements.numeroReglement" type="text" placeholder="Numéro..." class="input-modern" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Mode de paiement</label>
                                    <select v-model="filtresPaiements.mode_paiement" class="input-modern">
                                        <option value="">Tous les modes</option>
                                        <option value="especes">💵 Espèces</option>
                                        <option value="cheque">🏦 Chèque</option>
                                        <option value="virement">💳 Virement</option>
                                        <option value="carte">💳 Carte bancaire</option>
                                        <option value="traite">📄 Traite</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Date début</label>
                                    <input type="date" v-model="filtresPaiements.date_debut" class="input-modern" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Date fin</label>
                                    <input type="date" v-model="filtresPaiements.date_fin" class="input-modern" />
                                </div>
                            </div>
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <button @click="reinitialiserFiltresPaiements" class="btn-secondary-modern">
                                    <RefreshCw class="h-4 w-4" /> Réinitialiser
                                </button>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        @click="exporterExcelPaiements"
                                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-600 ring-1 ring-emerald-100 transition hover:bg-emerald-100"
                                    >
                                        <FileText class="h-4 w-4" /> Excel
                                    </button>
                                    <button
                                        @click="exporterPDFPaiements"
                                        class="inline-flex items-center gap-2 rounded-xl bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-600 ring-1 ring-rose-100 transition hover:bg-rose-100"
                                    >
                                        <FileText class="h-4 w-4" /> PDF
                                    </button>
                                    <div
                                        class="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200"
                                    >
                                        <CreditCard class="h-4 w-4 text-violet-500" />
                                        {{ pagination.paiements.total }} paiement(s) trouvé(s)
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tableau des paiements -->
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="tableau-creances min-w-full divide-y divide-slate-100">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase md:table-cell"
                                            >
                                                Numéro
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Client</th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Date</th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase lg:table-cell"
                                            >
                                                Mode Paiement
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Montant</th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase xl:table-cell"
                                            >
                                                Référence
                                            </th>
                                            <!-- <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Statut</th> -->
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="paiement in paiements" :key="paiement.id" class="hover:bg-slate-50/70">
                                            <td class="hidden px-6 py-4 text-sm font-medium whitespace-nowrap text-slate-900 md:table-cell">
                                                {{ paiement.numero_facture || 'N/A' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900">{{ paiement.client_nom }}</div>
                                                <div class="text-xs text-slate-400 md:hidden">{{ paiement.numero_facture || 'N/A' }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-slate-900">{{ formatDate(paiement.date_paiement) }}</div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap lg:table-cell">
                                                <span
                                                    :class="getModePaiementClass(paiement.mode_paiement)"
                                                    class="rounded-full px-2 py-1 text-xs font-medium"
                                                >
                                                    {{ getModePaiementLabel(paiement.mode_paiement) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900">{{ formatMontant(paiement.montant) }}</div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap xl:table-cell">
                                                <div class="text-sm text-slate-900">{{ paiement.reference || '-' }}</div>
                                            </td>
                                            <!-- <td class="px-6 py-4 whitespace-nowrap">
                                                <span
                                                    :class="getStatutClass(paiement.statut || 'valide')"
                                                    class="rounded-full px-2 py-1 text-xs font-medium"
                                                >
                                                    {{ getStatutLabel(paiement.statut || 'valide') }}
                                                </span>
                                            </td> -->
                                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                                <div class="flex space-x-2">
                                                    <button
                                                        @click="voirDetailsPaiement(paiement)"
                                                        class="text-blue-600 hover:text-blue-900"
                                                        title="Voir les détails"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                            ></path>
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                    <button
                                                        @click="imprimerPaiement(paiement)"
                                                        class="text-green-600 hover:text-green-900"
                                                        title="Imprimer le reçu"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-if="chargement.paiements && paiements.length === 0" class="space-y-3 border-t border-slate-100 p-6">
                                <Skeleton v-for="n in 5" :key="n" class="h-10 w-full" />
                            </div>
                            <div v-else-if="!chargement.paiements && paiements.length === 0" class="py-12 text-center">
                                <h3 class="text-sm font-medium text-slate-900">Aucun paiement</h3>
                                <p class="mt-1 text-sm text-slate-500">Aucun paiement ne correspond à vos critères de recherche.</p>
                            </div>

                            <PaginationSimple
                                :pagination="pagination.paiements"
                                label="paiement(s)"
                                :disabled="chargement.paiements"
                                @change="changerPage('paiements', $event)"
                            />
                        </div>
                    </div>

                    <!-- Onglet Recouvrement -->
                    <div v-if="ongletActif === 'recouvrement'" class="space-y-6">
                        <!-- Statistiques du recouvrement -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100"
                                    >
                                        <TriangleAlert class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Total recouvrement</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ formatNombre(statsRecouvrement.totalCreances) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600 ring-1 ring-orange-100"
                                    >
                                        <Wallet class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Montant total</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ formatMontant(statsRecouvrement.montantTotal) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100"
                                    >
                                        <MessageSquareText class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Relances envoyées</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ formatNombre(statsRecouvrement.totalRelances) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-pink-50 text-pink-600 ring-1 ring-pink-100"
                                    >
                                        <Hourglass class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Retard moyen</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">{{ statsRecouvrement.retardMoyen }} j</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Statistiques des Relances -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-4">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                                    <MessageSquareText class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-slate-900">Statistiques des relances</h3>
                                    <p class="text-[11px] text-slate-500">Suivi de l’efficacité des relances clients.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                                <div class="rounded-xl bg-slate-50 p-3.5 ring-1 ring-slate-100">
                                    <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Total relances</p>
                                    <p class="mt-1 text-lg font-black text-slate-900 tabular-nums">
                                        {{ formatNombre(statsRelances.totalRelances || 0) }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-emerald-50/60 p-3.5 ring-1 ring-emerald-100/70">
                                    <p class="text-[10px] font-bold tracking-widest text-emerald-600/80 uppercase">Traitées</p>
                                    <p class="mt-1 text-lg font-black text-emerald-700 tabular-nums">
                                        {{ statsRelances.relancesTraitees || 0 }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-amber-50/60 p-3.5 ring-1 ring-amber-100/70">
                                    <p class="text-[10px] font-bold tracking-widest text-amber-600/80 uppercase">Lues</p>
                                    <p class="mt-1 text-lg font-black text-amber-700 tabular-nums">
                                        {{ statsRelances.relancesLues || 0 }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-violet-50/60 p-3.5 ring-1 ring-violet-100/70">
                                    <p class="text-[10px] font-bold tracking-widest text-violet-600/80 uppercase">Taux de réponse</p>
                                    <p class="mt-1 text-lg font-black text-violet-700 tabular-nums">{{ statsRelances.tauxReponse || 0 }}%</p>
                                </div>
                            </div>
                        </div>

                        <!-- Filtres Recouvrement -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-5 flex flex-wrap items-center gap-3 border-b border-slate-100 pb-4">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100"
                                >
                                    <TriangleAlert class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-slate-900">Filtres Recouvrement</h3>
                                    <p class="text-[11px] text-slate-500">Ciblez les créances à relancer en priorité.</p>
                                </div>
                                <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-600">
                                    {{ pagination.recouvrement.total }} créance(s)
                                </span>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Client</label>
                                    <select v-model="filtresRecouvrement.client_id" class="input-modern">
                                        <option value="">Tous les clients</option>
                                        <option v-for="client in clients" :key="client.id" :value="client.id">
                                            {{ client.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Jours de retard min</label
                                    >
                                    <input type="number" v-model="filtresRecouvrement.jours_retard_min" class="input-modern" placeholder="1" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Nombre de relances min</label
                                    >
                                    <input type="number" v-model="filtresRecouvrement.relances_min" class="input-modern" placeholder="1" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Montant min (FCFA)</label
                                    >
                                    <input type="number" v-model="filtresRecouvrement.montant_min" class="input-modern" placeholder="0" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Montant max (FCFA)</label
                                    >
                                    <input type="number" v-model="filtresRecouvrement.montant_max" class="input-modern" placeholder="∞" />
                                </div>
                            </div>
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <button @click="reinitialiserFiltresRecouvrement" class="btn-secondary-modern">
                                    <RefreshCw class="h-4 w-4" /> Réinitialiser
                                </button>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        @click="exporterExcelRecouvrement"
                                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-600 ring-1 ring-emerald-100 transition hover:bg-emerald-100"
                                    >
                                        <FileText class="h-4 w-4" /> Excel
                                    </button>
                                    <button
                                        @click="exporterPDFRecouvrement"
                                        class="inline-flex items-center gap-2 rounded-xl bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-600 ring-1 ring-rose-100 transition hover:bg-rose-100"
                                    >
                                        <FileText class="h-4 w-4" /> PDF
                                    </button>
                                    <button
                                        @click="genererRapportRecouvrement"
                                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-600 ring-1 ring-indigo-100 transition hover:bg-indigo-100"
                                    >
                                        <ChartColumn class="h-4 w-4" /> Rapport
                                    </button>
                                    <button
                                        @click="genererDonneesTest"
                                        class="inline-flex items-center gap-2 rounded-xl bg-violet-50 px-4 py-2 text-sm font-semibold text-violet-600 ring-1 ring-violet-100 transition hover:bg-violet-100"
                                        title="Générer 10 factures de test avec différents niveaux de recouvrement"
                                    >
                                        <Sparkles class="h-4 w-4" /> Données test
                                    </button>
                                    <div
                                        class="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200"
                                    >
                                        <TriangleAlert class="h-4 w-4 text-rose-500" />
                                        {{ pagination.recouvrement.total }} créance(s) en recouvrement
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tableau des créances en recouvrement -->
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="tableau-creances min-w-full divide-y divide-slate-100">
                                    <thead class="bg-gradient-to-r from-red-50 to-orange-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Client</th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase md:table-cell"
                                            >
                                                Facture
                                            </th>
                                            <!-- <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Date Facture
                                            </th> -->
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase lg:table-cell"
                                            >
                                                Date Échéance
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Montant Dû
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Jours de Retard
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase xl:table-cell"
                                            >
                                                ⚠️ Niveau / Action
                                            </th>
                                            <!-- <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                📊 Suivi Relances
                                            </th> -->
                                            <!-- <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                📅 Dernière Relance
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                📈 Historique
                                            </th> -->
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="creance in creancesRecouvrement" :key="creance.id" class="hover:bg-red-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="hidden h-10 w-10 flex-shrink-0 sm:block">
                                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100">
                                                            <svg class="h-5 w-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path
                                                                    stroke-linecap="round"
                                                                    stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                                                ></path>
                                                            </svg>
                                                        </div>
                                                    </div>
                                                    <div class="sm:ml-4">
                                                        <div class="text-sm font-medium text-slate-900">{{ creance.client_nom || 'N/A' }}</div>
                                                        <div class="text-sm text-slate-500">{{ creance.client_code || 'N/A' }}</div>
                                                        <div class="text-xs text-slate-400 md:hidden">{{ creance.numero_facture || 'N/A' }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <!-- <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-slate-900">{{ creance.numero_facture || 'N/A' }}</div>
                                            </td> -->
                                            <td class="hidden px-6 py-4 whitespace-nowrap md:table-cell">
                                                <div class="text-sm text-slate-900">
                                                    {{ formatDate(creance.date_creation || creance.date_facture) }}
                                                </div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap lg:table-cell">
                                                <div class="text-sm text-slate-900">{{ formatDate(creance.date_echeance) }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-bold text-red-600">{{ formatMontant(creance.montant) }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="space-y-2">
                                                    <!-- Badge jours de retard -->
                                                    <span
                                                        class="inline-flex rounded-full px-3 py-1 text-xs font-bold"
                                                        :class="getRetardClass(creance.jours_retard)"
                                                    >
                                                        {{ creance.jours_retard }} jours
                                                    </span>

                                                    <!-- Barre de progression des niveaux de recouvrement -->
                                                    <div class="hidden w-full sm:block">
                                                        <div class="mb-1 flex justify-between text-xs text-slate-600">
                                                            <span>{{ getNiveauRecouvrement(creance.jours_retard).label }}</span>
                                                            <span>Niveau {{ getNiveauRecouvrement(creance.jours_retard).niveau }}/4</span>
                                                        </div>
                                                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                                            <div
                                                                class="h-full rounded-full transition-all duration-500 ease-out"
                                                                :class="getBarreProgressionClass(creance.jours_retard)"
                                                                :style="{ width: getProgressionWidth(creance.jours_retard) + '%' }"
                                                            ></div>
                                                        </div>
                                                        <div class="mt-1 text-xs text-slate-500">
                                                            {{ getNiveauRecouvrement(creance.jours_retard).description }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap xl:table-cell">
                                                <div class="space-y-2">
                                                    <!-- Badge Niveau de gravité -->
                                                    <span
                                                        class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold"
                                                        :class="{
                                                            'bg-yellow-100 text-yellow-800': creance.niveau_gravite === 'normal',
                                                            'bg-orange-100 text-orange-800': creance.niveau_gravite === 'critique',
                                                            'animate-pulse bg-red-100 text-red-800': creance.niveau_gravite === 'contentieux',
                                                        }"
                                                    >
                                                        <span v-if="creance.niveau_gravite === 'normal'">⚠️</span>
                                                        <span v-else-if="creance.niveau_gravite === 'critique'">🔴</span>
                                                        <span v-else>⚫</span>
                                                        <span class="ml-1">{{ creance.action_recommandee }}</span>
                                                    </span>

                                                    <!-- Bouton d'action -->
                                                    <!-- <button 
                                                        v-if="creance.niveau_gravite === 'contentieux'"
                                                        class="w-full rounded-md bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700 transition-colors"
                                                    >
                                                        🏛️ Lancer procédure
                                                    </button>
                                                    <button 
                                                        v-else
                                                        class="w-full rounded-md bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700 transition-colors"
                                                    >
                                                        📧 Envoyer relance
                                                    </button> -->
                                                </div>
                                            </td>

                                            <!-- <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-slate-900">
                                                    {{ creance.date_derniere_relance ? formatDate(creance.date_derniere_relance) : 'Aucune' }}
                                                </div>
                                            </td> -->
                                            <!-- <td class="px-6 py-4 whitespace-nowrap">
                                                <button
                                                    @click="voirHistoriqueRelances(creance)"
                                                    class="inline-flex items-center rounded-md bg-blue-50 px-3 py-2 text-xs font-medium text-blue-700 hover:bg-blue-100"
                                                    title="Voir l'historique des relances"
                                                >
                                                    <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                                        ></path>
                                                    </svg>
                                                    Historique
                                                </button>
                                            </td> -->
                                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                                <div class="flex space-x-2">
                                                    <button
                                                        @click="voirDetails(creance)"
                                                        class="text-blue-600 hover:text-blue-900"
                                                        title="Voir détails"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                            ></path>
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                    <button
                                                        @click="envoyerRelance(creance)"
                                                        class="text-orange-600 hover:text-orange-900"
                                                        title="Envoyer relance"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M3 8l7.89 7.89a2 2 0 002.83 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                    <button
                                                        @click="enregistrerPaiement(creance)"
                                                        class="text-green-600 hover:text-green-900"
                                                        title="Enregistrer paiement"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                    <button
                                                        @click="marquerIrrec(creance)"
                                                        class="text-red-600 hover:text-red-900"
                                                        title="Marquer irrécouvrable"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M6 18L18 6M6 6l12 12"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-if="chargement.recouvrement && creancesRecouvrement.length === 0" class="space-y-3 border-t border-slate-100 p-6">
                                <Skeleton v-for="n in 5" :key="n" class="h-10 w-full" />
                            </div>
                            <div v-else-if="!chargement.recouvrement && creancesRecouvrement.length === 0" class="py-12 text-center">
                                <h3 class="text-sm font-medium text-slate-900">Aucune créance en recouvrement</h3>
                                <p class="mt-1 text-sm text-slate-500">Aucune créance en recouvrement ne correspond à vos critères.</p>
                            </div>

                            <PaginationSimple
                                :pagination="pagination.recouvrement"
                                label="créance(s)"
                                :disabled="chargement.recouvrement"
                                @change="changerPage('recouvrement', $event)"
                            />
                        </div>
                    </div>

                    <!-- Onglet Créances Soldées -->
                    <div v-if="ongletActif === 'soldees'" class="space-y-6">
                        <!-- Statistiques des créances soldées -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                    >
                                        <CircleCheck class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Total soldées</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ formatNombre(statsSoldees.totalCreances) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                    >
                                        <Wallet class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Montant soldé</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ formatMontant(statsSoldees.montantTotal) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100"
                                    >
                                        <Hourglass class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Délai moyen</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">
                                            {{ statsSoldees.delaiMoyenReglement }} j
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600 ring-1 ring-teal-100"
                                    >
                                        <TrendingUp class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Taux de recouvrement</p>
                                        <p class="truncate text-lg font-black text-slate-900 tabular-nums">{{ statsSoldees.tauxRecouvrement }}%</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filtres Créances Soldées -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="mb-5 flex flex-wrap items-center gap-3 border-b border-slate-100 pb-4">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600 ring-1 ring-teal-100"
                                >
                                    <CircleCheck class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-slate-900">Filtres Créances Soldées</h3>
                                    <p class="text-[11px] text-slate-500">Consultez l’historique des créances réglées.</p>
                                </div>
                                <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[11px] font-bold text-teal-600">
                                    {{ pagination.soldees.total }} créance(s)
                                </span>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Client</label>
                                    <select v-model="filtresSoldees.client_id" class="input-modern">
                                        <option value="">Tous les clients</option>
                                        <option v-for="client in clients" :key="client.id" :value="client.id">
                                            {{ client.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Date début</label>
                                    <input type="date" v-model="filtresSoldees.date_debut" class="input-modern" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Date fin</label>
                                    <input type="date" v-model="filtresSoldees.date_fin" class="input-modern" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Montant min (FCFA)</label
                                    >
                                    <input type="number" v-model="filtresSoldees.montant_min" class="input-modern" placeholder="0" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                        >Montant max (FCFA)</label
                                    >
                                    <input type="number" v-model="filtresSoldees.montant_max" class="input-modern" placeholder="∞" />
                                </div>
                            </div>
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <button @click="reinitialiserFiltresSoldees" class="btn-secondary-modern">
                                    <RefreshCw class="h-4 w-4" /> Réinitialiser
                                </button>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button @click="exporterCreancesSoldees" class="btn-action btn-action-secondary">
                                        <Download class="h-4 w-4" /> Export Excel
                                    </button>
                                    <div
                                        class="inline-flex items-center gap-2 rounded-xl bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200"
                                    >
                                        <CircleCheck class="h-4 w-4 text-teal-500" />
                                        {{ pagination.soldees.total }} créance(s) soldée(s)
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Actions en lot -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                    >
                                        <Sparkles class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">Actions sur les créances soldées</h3>
                                        <p class="text-[11px] text-slate-500">Générez un rapport ou exportez les données.</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button @click="genererRapportSoldees" class="btn-action btn-action-primary">
                                        <ChartColumn class="h-4 w-4" /> Rapport de recouvrement
                                    </button>
                                    <button @click="exporterPDFSoldees" class="btn-action btn-action-secondary">
                                        <FileText class="h-4 w-4" /> Export PDF
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Tableau des créances soldées -->
                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="tableau-creances min-w-full divide-y divide-slate-100">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">Client</th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase md:table-cell"
                                            >
                                                Facture
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase lg:table-cell"
                                            >
                                                Date Facture
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase lg:table-cell"
                                            >
                                                Date Échéance
                                            </th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Montant Initial
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase md:table-cell"
                                            >
                                                Date Soldé
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase xl:table-cell"
                                            >
                                                Délai Règlement
                                            </th>
                                            <th
                                                class="hidden px-6 py-3 text-left text-[11px] font-bold tracking-wider text-slate-500 uppercase xl:table-cell"
                                            >
                                                📈 Historique
                                            </th>
                                            <th class="px-6 py-3 text-right text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr
                                            v-for="creance in creancesSoldees"
                                            :key="creance.id"
                                            class="transition-colors duration-200 hover:bg-slate-50/70"
                                        >
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="sm:ml-2">
                                                        <div class="text-sm font-medium text-slate-900">{{ creance.client_nom }}</div>
                                                        <div class="text-sm text-slate-500">{{ creance.client_code }}</div>
                                                        <div class="text-xs text-slate-400 md:hidden">{{ creance.numero_facture }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap md:table-cell">
                                                <div class="text-sm font-medium text-slate-900">{{ creance.numero_facture }}</div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap lg:table-cell">
                                                <div class="text-sm text-slate-900">
                                                    {{ formatDate(creance.date_facture) }}
                                                </div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap lg:table-cell">
                                                <div class="text-sm text-slate-900">
                                                    {{ formatDate(creance.date_echeance) }}
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900">
                                                    {{ formatMontant(creance.montant_initial || creance.montant) }}
                                                </div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap md:table-cell">
                                                <div class="text-sm text-slate-900">
                                                    {{ formatDate(creance.date_dernier_paiement) }}
                                                </div>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap xl:table-cell">
                                                <span
                                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                                    :class="
                                                        (creance.delai_reglement || 0) <= 0
                                                            ? 'bg-green-100 text-green-800'
                                                            : (creance.delai_reglement || 0) <= 30
                                                              ? 'bg-yellow-100 text-yellow-800'
                                                              : 'bg-red-100 text-red-800'
                                                    "
                                                >
                                                    {{ creance.delai_reglement || 0 }} jours
                                                </span>
                                            </td>
                                            <td class="hidden px-6 py-4 whitespace-nowrap xl:table-cell">
                                                <button
                                                    @click="voirHistoriqueRelances(creance)"
                                                    class="inline-flex items-center rounded-md bg-blue-50 px-3 py-2 text-xs font-medium text-blue-700 hover:bg-blue-100"
                                                    title="Voir l'historique des relances"
                                                >
                                                    <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                                        ></path>
                                                    </svg>
                                                    Historique
                                                </button>
                                            </td>
                                            <td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap">
                                                <div class="flex justify-end space-x-2">
                                                    <button
                                                        @click="voirDetails(creance)"
                                                        class="text-blue-600 hover:text-blue-900"
                                                        title="Voir les détails"
                                                    >
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                            ></path>
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                    <button
                                                        @click="exporterCreanceSoldee(creance)"
                                                        class="text-green-600 hover:text-green-900"
                                                        title="Exporter cette créance"
                                                    >
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- État de chargement -->
                            <div v-if="chargement.soldees && creancesSoldees.length === 0" class="space-y-3 border-t border-slate-100 p-6">
                                <Skeleton v-for="n in 5" :key="n" class="h-10 w-full" />
                            </div>

                            <!-- État vide -->
                            <div v-else-if="!chargement.soldees && creancesSoldees.length === 0" class="py-12 text-center">
                                <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    ></path>
                                </svg>
                                <h3 class="mt-2 text-sm font-medium text-slate-900">Aucune créance soldée</h3>
                                <p class="mt-1 text-sm text-slate-500">Aucune créance soldée ne correspond à vos critères de recherche.</p>
                            </div>

                            <PaginationSimple
                                :pagination="pagination.soldees"
                                label="créance(s) soldée(s)"
                                :disabled="chargement.soldees"
                                @change="changerPage('soldees', $event)"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de détails -->
        <div v-if="modalDetails" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm">
            <div class="relative my-8 w-full max-w-6xl transform rounded-2xl bg-white shadow-2xl transition-all">
                <!-- Header avec gradient -->
                <div class="sticky top-0 z-10 rounded-t-2xl bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-700 px-8 py-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="rounded-lg bg-white/20 p-2 backdrop-blur-sm">
                                <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                    ></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-2xl font-bold text-white">Détails de la Créance</h3>
                                <p class="mt-1 text-sm text-blue-100">{{ echeanceSelectionnee.numero_facture }}</p>
                            </div>
                        </div>
                        <button
                            @click="modalDetails = false"
                            class="rounded-full p-2 text-white/80 transition-all hover:bg-white/20 hover:text-white"
                        >
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Barre de progression -->
                    <div class="mt-6">
                        <div class="mb-2 flex items-center justify-between text-sm text-white">
                            <span>Progression du paiement</span>
                            <span class="font-bold">
                                {{
                                    (() => {
                                        const montantInitial =
                                            parseFloat(echeanceSelectionnee.montant_initial) || parseFloat(echeanceSelectionnee.montant) || 0;
                                        const montantRestant =
                                            parseFloat(echeanceSelectionnee.montant_restant) ?? (montantInitial > 0 ? montantInitial : 0);
                                        if (montantInitial <= 0) return 0;
                                        const pourcentage = Math.round(((montantInitial - montantRestant) / montantInitial) * 100);
                                        return isNaN(pourcentage) ? 0 : Math.max(0, Math.min(100, pourcentage));
                                    })()
                                }}%
                            </span>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-white/20">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-green-400 to-emerald-500 shadow-lg transition-all duration-500"
                                :style="{
                                    width: (() => {
                                        const montantInitial =
                                            parseFloat(echeanceSelectionnee.montant_initial) || parseFloat(echeanceSelectionnee.montant) || 0;
                                        const montantRestant =
                                            parseFloat(echeanceSelectionnee.montant_restant) ?? (montantInitial > 0 ? montantInitial : 0);
                                        if (montantInitial <= 0) return '0%';
                                        const pourcentage = Math.round(((montantInitial - montantRestant) / montantInitial) * 100);
                                        return (isNaN(pourcentage) ? 0 : Math.max(0, Math.min(100, pourcentage))) + '%';
                                    })(),
                                }"
                            ></div>
                        </div>
                        <div class="mt-2 flex justify-between text-xs text-blue-100">
                            <span
                                >{{
                                    (() => {
                                        const montantInitial =
                                            parseFloat(echeanceSelectionnee.montant_initial) || parseFloat(echeanceSelectionnee.montant) || 0;
                                        const montantRestant =
                                            parseFloat(echeanceSelectionnee.montant_restant) ?? (montantInitial > 0 ? montantInitial : 0);
                                        return formatMontant(Math.max(0, montantInitial - montantRestant));
                                    })()
                                }}
                                payé</span
                            >
                            <span
                                >{{
                                    (() => {
                                        const montantRestant = parseFloat(echeanceSelectionnee.montant_restant) ?? 0;
                                        return formatMontant(montantRestant);
                                    })()
                                }}
                                restant</span
                            >
                        </div>
                    </div>
                </div>

                <!-- Contenu du modal -->
                <div class="max-h-[70vh] overflow-y-auto p-8">
                    <!-- Cartes de statistiques rapides -->
                    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <!-- Montant initial -->
                        <div class="rounded-xl border border-blue-200 bg-gradient-to-br from-blue-50 to-blue-100 p-5 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-medium text-blue-600">Montant Initial</p>
                                    <p class="mt-2 text-2xl font-bold text-blue-900">
                                        {{
                                            (() => {
                                                const montantInitial =
                                                    parseFloat(echeanceSelectionnee.montant_initial) || parseFloat(echeanceSelectionnee.montant) || 0;
                                                return formatMontant(montantInitial);
                                            })()
                                        }}
                                    </p>
                                </div>
                                <div class="rounded-lg bg-blue-600 p-3">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Total payé -->
                        <div class="rounded-xl border border-green-200 bg-gradient-to-br from-green-50 to-emerald-100 p-5 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-medium text-green-600">Avance / Payé</p>
                                    <p class="mt-2 text-2xl font-bold text-green-900">
                                        {{
                                            (() => {
                                                const montantInitial =
                                                    parseFloat(echeanceSelectionnee.montant_initial) || parseFloat(echeanceSelectionnee.montant) || 0;
                                                const montantRestant =
                                                    parseFloat(echeanceSelectionnee.montant_restant) ?? (montantInitial > 0 ? montantInitial : 0);
                                                return formatMontant(Math.max(0, montantInitial - montantRestant));
                                            })()
                                        }}
                                    </p>
                                </div>
                                <div class="rounded-lg bg-green-600 p-3">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Reste à payer -->
                        <div class="rounded-xl border border-orange-200 bg-gradient-to-br from-orange-50 to-orange-100 p-5 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div class="flex-1">
                                    <p class="text-xs font-medium text-orange-600">Reste à Payer</p>
                                    <p class="mt-2 text-2xl font-bold text-orange-900">
                                        {{
                                            (() => {
                                                const montantRestant = parseFloat(echeanceSelectionnee.montant_restant) ?? 0;
                                                return formatMontant(montantRestant);
                                            })()
                                        }}
                                    </p>
                                    <!-- Indication des avoirs appliqués -->
                                    <div
                                        v-if="echeanceSelectionnee.total_avoirs_valides && echeanceSelectionnee.total_avoirs_valides > 0"
                                        class="mt-2 flex items-center space-x-1 text-xs text-purple-700"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                            ></path>
                                        </svg>
                                        <span class="font-medium">{{ formatMontant(echeanceSelectionnee.total_avoirs_valides) }} avoirisé(s)</span>
                                    </div>
                                </div>
                                <div class="rounded-lg bg-orange-600 p-3">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- Section 1: Informations de base -->
                        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition-all hover:shadow-md">
                            <div class="mb-4 flex items-center space-x-2">
                                <div class="rounded-lg bg-blue-100 p-2">
                                    <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                        ></path>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-slate-900">Informations de base</h4>
                            </div>
                            <div class="space-y-4">
                                <div class="rounded-lg bg-slate-50 p-3">
                                    <span class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Client</span>
                                    <p class="mt-1 text-base font-semibold text-slate-900">
                                        {{ echeanceSelectionnee.client_nom || echeanceSelectionnee.client?.nom || 'N/A' }}
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Code:
                                        <span class="font-mono font-medium">{{
                                            echeanceSelectionnee.client_code || echeanceSelectionnee.client?.code || 'N/A'
                                        }}</span>
                                    </p>
                                    <div class="mt-2 inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-700">
                                        <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                            ></path>
                                        </svg>
                                        Délai: {{ echeanceSelectionnee.client?.delai_echeance || echeanceSelectionnee.delai_echeance || 'N/A' }} jours
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <span class="text-xs font-medium text-slate-500">N° Facture</span>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">
                                            {{ echeanceSelectionnee.numero_facture || echeanceSelectionnee.facture?.code_facture || 'N/A' }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <span class="text-xs font-medium text-slate-500">Statut</span>
                                        <p class="mt-1">
                                            <span
                                                class="inline-flex rounded-full px-2 py-1 text-xs leading-5 font-semibold"
                                                :class="getStatutClass(echeanceSelectionnee.statut_suivi || echeanceSelectionnee.statut)"
                                            >
                                                {{ getStatutLabel(echeanceSelectionnee.statut_suivi || echeanceSelectionnee.statut) }}
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <span class="text-xs font-medium text-slate-500">Date Facturation</span>
                                        <p class="mt-1 text-sm font-medium text-slate-900">
                                            {{
                                                echeanceSelectionnee.facture?.date_facture
                                                    ? formatDate(echeanceSelectionnee.facture.date_facture)
                                                    : echeanceSelectionnee.date_creation
                                                      ? formatDate(echeanceSelectionnee.date_creation)
                                                      : echeanceSelectionnee.date_echeance
                                                        ? formatDate(echeanceSelectionnee.date_echeance)
                                                        : 'N/A'
                                            }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <span class="text-xs font-medium text-slate-500">Date Échéance</span>
                                        <p class="mt-1 text-sm font-medium text-slate-900">
                                            {{
                                                echeanceSelectionnee.facture?.date_echeance
                                                    ? formatDate(echeanceSelectionnee.facture.date_echeance)
                                                    : echeanceSelectionnee.date_echeance
                                                      ? formatDate(echeanceSelectionnee.date_echeance)
                                                      : 'N/A'
                                            }}
                                        </p>
                                    </div>
                                </div>
                                <div
                                    v-if="
                                        echeanceSelectionnee.facture?.cree_par_nom ||
                                        echeanceSelectionnee.facture?.created_at ||
                                        creanceDetaillee?.created_at
                                    "
                                    class="mt-3 grid grid-cols-2 gap-3"
                                >
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <span class="text-xs font-medium text-slate-500">Créé par</span>
                                        <p class="mt-1 text-sm font-medium text-slate-900">
                                            {{ echeanceSelectionnee.facture?.cree_par_nom || '—' }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <span class="text-xs font-medium text-slate-500">Créée le</span>
                                        <p class="mt-1 text-sm font-medium text-slate-900">
                                            {{ formatDate(creanceDetaillee?.created_at || echeanceSelectionnee.facture?.created_at) || '—' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Délais et échéances -->
                        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition-all hover:shadow-md">
                            <div class="mb-4 flex items-center space-x-2">
                                <div class="rounded-lg bg-purple-100 p-2">
                                    <svg class="h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-slate-900">Délais & Échéances</h4>
                            </div>
                            <div class="space-y-4">
                                <!-- Jours restants ou retard -->
                                <div
                                    class="rounded-lg p-4"
                                    :class="
                                        echeanceSelectionnee.jours_retard > 0
                                            ? 'border-2 border-red-200 bg-red-50'
                                            : 'border-2 border-green-200 bg-green-50'
                                    "
                                >
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span
                                                class="text-xs font-medium tracking-wider uppercase"
                                                :class="echeanceSelectionnee.jours_retard > 0 ? 'text-red-600' : 'text-green-600'"
                                            >
                                                {{ echeanceSelectionnee.jours_retard > 0 ? 'RETARD' : 'À VENIR' }}
                                            </span>
                                            <p
                                                class="mt-1 text-2xl font-bold"
                                                :class="echeanceSelectionnee.jours_retard > 0 ? 'text-red-900' : 'text-green-900'"
                                            >
                                                {{
                                                    echeanceSelectionnee.jours_restants > 0
                                                        ? echeanceSelectionnee.jours_restants + ' jours'
                                                        : echeanceSelectionnee.jours_retard > 0
                                                          ? echeanceSelectionnee.jours_retard + ' jours'
                                                          : "Aujourd'hui"
                                                }}
                                            </p>
                                        </div>
                                        <div class="rounded-full p-3" :class="echeanceSelectionnee.jours_retard > 0 ? 'bg-red-200' : 'bg-green-200'">
                                            <svg
                                                class="h-8 w-8"
                                                :class="echeanceSelectionnee.jours_retard > 0 ? 'text-red-700' : 'text-green-700'"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    v-if="echeanceSelectionnee.jours_retard > 0"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                                ></path>
                                                <path
                                                    v-else
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                                ></path>
                                            </svg>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <div class="flex items-center space-x-2">
                                            <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
                                                ></path>
                                            </svg>
                                            <span class="text-xs font-medium text-slate-500">Dernier Paiement</span>
                                        </div>
                                        <p class="mt-2 text-sm font-medium text-slate-900">
                                            {{
                                                echeanceSelectionnee.date_dernier_paiement
                                                    ? formatDate(echeanceSelectionnee.date_dernier_paiement)
                                                    : 'Aucun'
                                            }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 bg-white p-3">
                                        <div class="flex items-center space-x-2">
                                            <svg class="h-4 w-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                                                ></path>
                                            </svg>
                                            <span class="text-xs font-medium text-slate-500">Dernière Relance</span>
                                        </div>
                                        <p class="mt-2 text-sm font-medium text-slate-900">
                                            {{
                                                echeanceSelectionnee.date_derniere_relance
                                                    ? formatDate(echeanceSelectionnee.date_derniere_relance)
                                                    : 'Aucune'
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Commercial et vendeur -->
                        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition-all hover:shadow-md">
                            <div class="mb-4 flex items-center space-x-2">
                                <div class="rounded-lg bg-indigo-100 p-2">
                                    <svg class="h-5 w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                        ></path>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-slate-900">Commercial & Vendeur</h4>
                            </div>
                            <div class="space-y-4">
                                <!-- Informations du commercial -->
                                <div v-if="echeanceSelectionnee.facture?.commercial">
                                    <span class="text-sm font-medium text-slate-500">Commercial:</span>
                                    <div class="mt-1 rounded-lg bg-blue-50 p-3">
                                        <p class="text-sm font-semibold text-blue-900">
                                            {{
                                                echeanceSelectionnee.facture.commercial.nom_complet ||
                                                echeanceSelectionnee.facture.commercial.nom + ' ' + echeanceSelectionnee.facture.commercial.prenom
                                            }}
                                        </p>
                                        <div class="mt-1 grid grid-cols-2 gap-2 text-xs text-blue-700">
                                            <div v-if="echeanceSelectionnee.facture.commercial.code">
                                                <span class="font-medium">Code:</span> {{ echeanceSelectionnee.facture.commercial.code }}
                                            </div>
                                            <div v-if="echeanceSelectionnee.facture.commercial.telephone">
                                                <span class="font-medium">Tél:</span> {{ echeanceSelectionnee.facture.commercial.telephone }}
                                            </div>
                                            <div v-if="echeanceSelectionnee.facture.commercial.email">
                                                <span class="font-medium">Email:</span> {{ echeanceSelectionnee.facture.commercial.email }}
                                            </div>
                                            <div v-if="echeanceSelectionnee.facture.commercial.poste">
                                                <span class="font-medium">Poste:</span> {{ echeanceSelectionnee.facture.commercial.poste }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div v-else>
                                    <span class="text-sm font-medium text-slate-500">Commercial:</span>
                                    <p class="text-sm text-slate-500 italic">Aucun commercial assigné</p>
                                </div>

                                <!-- Informations du vendeur -->
                                <div v-if="echeanceSelectionnee.facture?.vendeur">
                                    <span class="text-sm font-medium text-slate-500">Vendeur:</span>
                                    <div class="mt-1 rounded-lg bg-green-50 p-3">
                                        <p class="text-sm font-semibold text-green-900">
                                            {{
                                                echeanceSelectionnee.facture.vendeur.nom_complet ||
                                                echeanceSelectionnee.facture.vendeur.nom + ' ' + echeanceSelectionnee.facture.vendeur.prenom
                                            }}
                                        </p>
                                        <div class="mt-1 grid grid-cols-2 gap-2 text-xs text-green-700">
                                            <div v-if="echeanceSelectionnee.facture.vendeur.code">
                                                <span class="font-medium">Code:</span> {{ echeanceSelectionnee.facture.vendeur.code }}
                                            </div>
                                            <div v-if="echeanceSelectionnee.facture.vendeur.telephone">
                                                <span class="font-medium">Tél:</span> {{ echeanceSelectionnee.facture.vendeur.telephone }}
                                            </div>
                                            <div v-if="echeanceSelectionnee.facture.vendeur.email">
                                                <span class="font-medium">Email:</span> {{ echeanceSelectionnee.facture.vendeur.email }}
                                            </div>
                                            <div v-if="echeanceSelectionnee.facture.vendeur.agence?.nom">
                                                <span class="font-medium">Agence:</span>
                                                {{
                                                    echeanceSelectionnee.facture.vendeur.agence.libelle ||
                                                    echeanceSelectionnee.facture.vendeur.agence.nom
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div v-else>
                                    <span class="text-sm font-medium text-slate-500">Vendeur:</span>
                                    <p class="text-sm text-slate-500 italic">Aucun vendeur assigné</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Avoirs appliqués -->
                        <div
                            v-if="echeanceSelectionnee.avoirs_valides && echeanceSelectionnee.avoirs_valides.length > 0"
                            class="rounded-xl border border-purple-200 bg-white p-6 shadow-sm transition-all hover:shadow-md"
                        >
                            <div class="mb-4 flex items-center space-x-2">
                                <div class="rounded-lg bg-purple-100 p-2">
                                    <svg class="h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-slate-900">Avoirs Appliqués</h4>
                                <span class="rounded-full bg-purple-100 px-2 py-1 text-xs font-medium text-purple-700">
                                    {{ echeanceSelectionnee.avoirs_valides.length }}
                                </span>
                            </div>
                            <div class="space-y-3">
                                <div
                                    v-for="avoir in echeanceSelectionnee.avoirs_valides"
                                    :key="avoir.id"
                                    class="rounded-lg border border-purple-200 bg-purple-50 p-4"
                                >
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center space-x-2">
                                                <span class="font-semibold text-purple-900">{{
                                                    avoir.code_avoir || avoir.numero_avoir || 'N/A'
                                                }}</span>
                                                <span class="rounded-full bg-purple-200 px-2 py-0.5 text-xs font-medium text-purple-800">
                                                    Validé
                                                </span>
                                            </div>
                                            <p class="mt-1 text-sm text-purple-700">Date: {{ formatDate(avoir.date_avoir) }}</p>
                                            <p v-if="avoir.motif" class="mt-1 text-xs text-purple-600">
                                                Motif:
                                                {{
                                                    avoir.motif === 'retour_article'
                                                        ? "Retour d'article"
                                                        : avoir.motif === 'erreur_facturation'
                                                          ? 'Erreur de facturation'
                                                          : avoir.motif === 'remise_commerciale'
                                                            ? 'Remise commerciale'
                                                            : avoir.motif
                                                }}
                                            </p>
                                        </div>
                                        <div class="ml-4 text-right">
                                            <p class="text-lg font-bold text-purple-900">
                                                {{ formatMontant(avoir.montant_ttc || 0) }}
                                            </p>
                                            <p class="text-xs text-purple-600">TTC</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 rounded-lg border-2 border-purple-300 bg-purple-100 p-3">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-purple-900">Total avoirisé:</span>
                                        <span class="text-xl font-bold text-purple-900">
                                            {{ formatMontant(echeanceSelectionnee.total_avoirs_valides || 0) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 5: Suivi et relances -->
                        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition-all hover:shadow-md">
                            <div class="mb-4 flex items-center space-x-2">
                                <div class="rounded-lg bg-orange-100 p-2">
                                    <svg class="h-5 w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                                        ></path>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-slate-900">Suivi & Relances</h4>
                            </div>
                            <div class="space-y-4">
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="rounded-lg border border-orange-200 bg-orange-50 p-4 text-center">
                                        <svg class="mx-auto h-8 w-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                            ></path>
                                        </svg>
                                        <p class="mt-2 text-2xl font-bold text-orange-900">{{ echeanceSelectionnee.nombre_relances || 0 }}</p>
                                        <p class="text-xs text-orange-600">Relances</p>
                                    </div>
                                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-center">
                                        <svg class="mx-auto h-8 w-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                            ></path>
                                        </svg>
                                        <p class="mt-2 text-2xl font-bold text-red-900">{{ echeanceSelectionnee.nombre_rappel || 0 }}</p>
                                        <p class="text-xs text-red-600">Rappels</p>
                                    </div>
                                </div>
                                <div v-if="echeanceSelectionnee.commentaires_suivi" class="rounded-lg bg-slate-50 p-3">
                                    <div class="flex items-start space-x-2">
                                        <svg
                                            class="mt-0.5 h-5 w-5 flex-shrink-0 text-slate-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"
                                            ></path>
                                        </svg>
                                        <div class="flex-1">
                                            <span class="text-xs font-medium text-slate-500">Commentaires:</span>
                                            <p class="mt-1 text-sm text-slate-900">{{ echeanceSelectionnee.commentaires_suivi }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="rounded-lg bg-slate-50 p-3 text-center text-sm text-slate-500 italic">
                                    Aucun commentaire de suivi
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 5: Historique des paiements -->
                    <div
                        v-if="historiquePaiements && historiquePaiements.length > 0"
                        class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm"
                    >
                        <div class="mb-6 flex items-center justify-between">
                            <div class="flex items-center space-x-2">
                                <div class="rounded-lg bg-emerald-100 p-2">
                                    <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"
                                        ></path>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-slate-900">Historique des Paiements</h4>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                                {{ historiquePaiements.length }} transaction{{ historiquePaiements.length > 1 ? 's' : '' }}
                            </span>
                        </div>

                        <!-- Table responsive -->
                        <div class="overflow-hidden rounded-lg border border-slate-200">
                            <table class="tableau-creances min-w-full divide-y divide-slate-100">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Date</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Type</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold tracking-wider text-slate-700 uppercase">Montant</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Mode</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold tracking-wider text-slate-700 uppercase">
                                            Reste après
                                        </th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold tracking-wider text-slate-700 uppercase">Cumul Payé</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Référence</th>
                                        <th class="px-4 py-3 text-center text-xs font-semibold tracking-wider text-slate-700 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="(paiement, index) in historiquePaiements" :key="index" class="transition-colors hover:bg-blue-50">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                    ></path>
                                                </svg>
                                                <span class="text-sm font-medium text-slate-900">{{
                                                    formatDate(paiement.date || paiement.date_paiement)
                                                }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
                                                :class="
                                                    paiement.type === 'acompte'
                                                        ? 'border border-blue-200 bg-blue-100 text-blue-800'
                                                        : paiement.type === 'encaissement_caisse'
                                                          ? 'border border-amber-200 bg-amber-100 text-amber-800'
                                                          : 'border border-emerald-200 bg-emerald-100 text-emerald-800'
                                                "
                                            >
                                                <svg class="mr-1 h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                                    ></path>
                                                </svg>
                                                {{
                                                    paiement.type === 'acompte'
                                                        ? 'Acompte'
                                                        : paiement.type === 'encaissement_caisse'
                                                          ? 'Encaissement caisse'
                                                          : 'Paiement'
                                                }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <span
                                                class="text-sm font-bold"
                                                :class="paiement.type === 'acompte' ? 'text-blue-600' : 'text-emerald-600'"
                                            >
                                                {{ formatMontant(paiement.montant) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-800"
                                            >
                                                {{ paiement.mode_paiement || '-' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <span class="text-sm font-bold text-orange-600">
                                                {{ formatMontant(paiement.reste_apres) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end space-x-2">
                                                <svg class="h-4 w-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                                    ></path>
                                                </svg>
                                                <span class="text-sm font-bold text-green-600">
                                                    {{ formatMontant(paiement.total_paye || 0) }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="font-mono text-xs text-slate-600">
                                                {{ paiement.reference || '-' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap" @click.stop>
                                            <button
                                                v-if="
                                                    paiement.type !== 'encaissement_caisse' && paiement.id && String(paiement.id).indexOf('mc-') !== 0
                                                "
                                                @click="telechargerRecuPaiement(paiement)"
                                                class="inline-flex items-center rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white transition-colors duration-200 hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 focus:outline-none"
                                                :title="'Télécharger le reçu de paiement ' + (paiement.reference || '')"
                                            >
                                                <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                                    ></path>
                                                </svg>
                                                Reçu
                                            </button>
                                            <span v-else-if="paiement.type === 'encaissement_caisse'" class="text-xs text-slate-500">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Résumé amélioré des paiements -->
                        <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div class="rounded-xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-emerald-100 p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-medium text-emerald-600">Total Payé</p>
                                        <p class="mt-1 text-xl font-bold text-emerald-900">
                                            {{ formatMontant(historiquePaiements[historiquePaiements.length - 1]?.total_paye || 0) }}
                                        </p>
                                    </div>
                                    <div class="rounded-full bg-emerald-600 p-2">
                                        <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-xl border border-orange-200 bg-gradient-to-br from-orange-50 to-orange-100 p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-medium text-orange-600">Reste à Payer</p>
                                        <p class="mt-1 text-xl font-bold text-orange-900">
                                            {{ formatMontant(historiquePaiements[historiquePaiements.length - 1]?.reste_apres || 0) }}
                                        </p>
                                    </div>
                                    <div class="rounded-full bg-orange-600 p-2">
                                        <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-xl border border-blue-200 bg-gradient-to-br from-blue-50 to-blue-100 p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-medium text-blue-600">Progression</p>
                                        <p class="mt-1 text-xl font-bold text-blue-900">
                                            {{
                                                Math.round(
                                                    ((historiquePaiements[historiquePaiements.length - 1]?.total_paye || 0) /
                                                        echeanceSelectionnee.montant_initial) *
                                                        100,
                                                )
                                            }}%
                                        </p>
                                    </div>
                                    <div class="rounded-full bg-blue-600 p-2">
                                        <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Message si aucun paiement -->
                    <div v-else class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-4 text-center">
                        <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                            ></path>
                        </svg>
                        <h4 class="mt-2 font-medium text-slate-900">Aucun paiement enregistré</h4>
                        <p class="mt-1 text-sm text-slate-500">Cette facture n'a pas encore reçu de paiement.</p>
                    </div>

                    <!-- Section 7: Alertes et relances -->
                    <div
                        v-if="echeanceSelectionnee.facture?.alertes_creances && echeanceSelectionnee.facture.alertes_creances.length > 0"
                        class="mt-6 rounded-lg border border-slate-200 p-4"
                    >
                        <h4 class="mb-4 font-medium text-slate-900">🚨 Alertes et relances</h4>
                        <div class="space-y-3">
                            <div
                                v-for="alerte in echeanceSelectionnee.facture.alertes_creances"
                                :key="alerte.id"
                                class="rounded-lg border border-slate-200 p-3"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-slate-900">{{ alerte.type_alerte }}</p>
                                        <p class="text-xs text-slate-500">{{ formatDate(alerte.date_alerte) }}</p>
                                    </div>
                                    <span
                                        class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                        :class="getAlerteClass(alerte.statut_alerte)"
                                    >
                                        {{ alerte.statut_alerte }}
                                    </span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600">{{ alerte.contenu_message || 'Aucun message' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                </div>

                <!-- Footer avec actions -->
                <div class="sticky bottom-0 mt-6 rounded-b-2xl border-t border-slate-200 bg-slate-50 px-8 py-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <button
                            @click="modalDetails = false"
                            class="group inline-flex items-center rounded-lg border-2 border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-all duration-200 hover:border-slate-400 hover:bg-slate-50/70 hover:shadow-md"
                        >
                            <svg
                                class="mr-2 h-5 w-5 text-slate-500 transition-transform group-hover:scale-110"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            Fermer
                        </button>

                        <div class="flex flex-wrap gap-3">
                            <button
                                @click="exporterDetailCreance(echeanceSelectionnee)"
                                class="group inline-flex items-center rounded-lg border-2 border-purple-200 bg-purple-50 px-5 py-2.5 text-sm font-medium text-purple-700 shadow-sm transition-all duration-200 hover:border-purple-300 hover:bg-purple-100 hover:shadow-md"
                            >
                                <svg
                                    class="mr-2 h-5 w-5 transition-transform group-hover:scale-110"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                                    ></path>
                                </svg>
                                Exporter PDF
                            </button>

                            <button
                                v-if="echeanceSelectionnee.facture_id"
                                @click="imprimerFactureCreance(echeanceSelectionnee)"
                                class="group inline-flex items-center rounded-lg border-2 border-indigo-200 bg-indigo-50 px-5 py-2.5 text-sm font-medium text-indigo-700 shadow-sm transition-all duration-200 hover:border-indigo-300 hover:bg-indigo-100 hover:shadow-md"
                            >
                                <svg
                                    class="mr-2 h-5 w-5 transition-transform group-hover:scale-110"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"
                                    ></path>
                                </svg>
                                Imprimer Facture
                            </button>

                            <button
                                v-if="(echeanceSelectionnee.montant_restant || 0) > 0"
                                @click="enregistrerPaiement(echeanceSelectionnee)"
                                class="group inline-flex items-center rounded-lg border-2 border-emerald-400 bg-gradient-to-r from-emerald-500 to-green-500 px-6 py-2.5 text-sm font-semibold text-white shadow-md transition-all duration-200 hover:from-emerald-600 hover:to-green-600 hover:shadow-lg"
                            >
                                <svg
                                    class="mr-2 h-5 w-5 transition-transform group-hover:scale-110"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"
                                    ></path>
                                </svg>
                                Enregistrer un Paiement
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de paiement -->
        <div v-if="modalPaiement" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/70 p-4 backdrop-blur-md">
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="paiement-modal-title"
                class="relative my-auto flex max-h-[calc(100vh-2rem)] w-full max-w-5xl flex-col overflow-hidden rounded-[28px] border border-white/70 bg-white shadow-2xl ring-1 shadow-slate-950/30 ring-slate-900/5"
            >
                <div class="h-1 w-full shrink-0 bg-gradient-to-r from-indigo-500 via-violet-500 to-fuchsia-500"></div>
                <header class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 bg-white px-5 py-5 sm:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-600/30"
                        >
                            <CreditCard class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold tracking-[0.18em] text-indigo-500 uppercase">Encaissement</p>
                            <h3 id="paiement-modal-title" class="truncate text-lg font-bold tracking-tight text-slate-900">
                                Enregistrer un paiement
                            </h3>
                            <p class="truncate text-xs text-slate-500">Saisissez les informations du paiement</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="fermerModalPaiement"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-400 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700"
                        aria-label="Fermer"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </header>

                <form @submit.prevent="confirmerPaiement" class="flex min-h-0 flex-1 flex-col">
                    <div class="modal-scrollable min-h-0 flex-1 overflow-y-auto">
                        <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                            <div class="min-w-0 space-y-5">
                                <section
                                    class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 p-5 text-white shadow-lg shadow-slate-900/20"
                                >
                                    <div
                                        class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-indigo-500/30 blur-3xl"
                                    ></div>
                                    <div
                                        class="pointer-events-none absolute -bottom-16 -left-10 h-40 w-40 rounded-full bg-violet-500/20 blur-3xl"
                                    ></div>
                                    <div class="relative">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 text-[10px] font-bold tracking-[0.18em] text-indigo-200 uppercase">
                                                <FileText class="h-3.5 w-3.5" /> Informations de la créance
                                            </div>
                                            <span
                                                class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-indigo-100 ring-1 ring-white/15"
                                            >
                                                <Receipt class="h-3 w-3 shrink-0" />
                                                <span class="truncate">{{ paiement.numero_facture || '—' }}</span>
                                            </span>
                                        </div>
                                        <div class="mt-3">
                                            <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Client</p>
                                            <p class="truncate text-lg font-bold">{{ paiement.client_nom || '—' }}</p>
                                        </div>
                                        <div class="mt-4 grid grid-cols-2 gap-3 border-t border-white/10 pt-4">
                                            <div class="min-w-0">
                                                <p class="flex items-center gap-1.5 text-[10px] font-semibold tracking-wide text-slate-400 uppercase">
                                                    <Wallet class="h-3 w-3" /> Montant total
                                                </p>
                                                <p class="mt-0.5 truncate text-sm font-bold tabular-nums">
                                                    {{ formatMontant(paiement.montant_total) }}
                                                </p>
                                            </div>
                                            <div class="min-w-0 text-right">
                                                <p
                                                    class="flex items-center justify-end gap-1.5 text-[10px] font-semibold tracking-wide text-amber-300 uppercase"
                                                >
                                                    <CircleAlert class="h-3 w-3" /> Reste à payer
                                                </p>
                                                <p class="mt-0.5 truncate text-sm font-black text-amber-300 tabular-nums">
                                                    {{ formatMontant(paiement.reste_a_payer) }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </section>

                                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                                    <div class="mb-5 flex items-center gap-3">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                        >
                                            <Coins class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-sm font-bold text-slate-900">Informations de base</h4>
                                            <p class="text-[11px] text-slate-500">Montant, type, mode, date et caisse.</p>
                                        </div>
                                        <span class="text-[10px] font-black tracking-widest text-slate-200">01</span>
                                    </div>
                                    <div class="grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
                                        <div class="sm:col-span-2">
                                            <div
                                                class="rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50/80 via-white to-white p-4"
                                            >
                                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                    <label
                                                        for="montant-paiement"
                                                        class="text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                                    >
                                                        Montant du paiement <span class="text-rose-500">*</span>
                                                    </label>
                                                    <span
                                                        class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold text-indigo-600 ring-1 ring-indigo-100"
                                                    >
                                                        {{ pourcentagePaiement }}% du reste
                                                    </span>
                                                </div>
                                                <div class="flex flex-wrap gap-1.5 rounded-xl bg-slate-100/80 p-1">
                                                    <button
                                                        type="button"
                                                        @click="paiement.montant = toMontantPaiement(paiement.reste_a_payer)"
                                                        class="flex-1 rounded-lg px-3 py-1.5 text-[11px] font-semibold transition"
                                                        :class="
                                                            pourcentagePaiement === 100
                                                                ? 'bg-white text-indigo-700 shadow-sm'
                                                                : 'text-slate-500 hover:text-slate-700'
                                                        "
                                                    >
                                                        Montant total
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="
                                                            paiement.montant = parseFloat((toMontantPaiement(paiement.reste_a_payer) / 2).toFixed(2))
                                                        "
                                                        class="flex-1 rounded-lg px-3 py-1.5 text-[11px] font-semibold transition"
                                                        :class="
                                                            pourcentagePaiement === 50
                                                                ? 'bg-white text-indigo-700 shadow-sm'
                                                                : 'text-slate-500 hover:text-slate-700'
                                                        "
                                                    >
                                                        50%
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="paiement.montant = 0"
                                                        class="rounded-lg px-3 py-1.5 text-[11px] font-semibold text-slate-400 transition hover:text-slate-600"
                                                    >
                                                        Effacer
                                                    </button>
                                                </div>
                                                <div class="relative mt-3">
                                                    <input
                                                        id="montant-paiement"
                                                        type="number"
                                                        v-model.number="paiement.montant"
                                                        step="0.01"
                                                        min="0.01"
                                                        :max="paiement.reste_a_payer"
                                                        class="champ-paiement h-14 w-full pr-16 text-xl font-black text-slate-900 tabular-nums"
                                                        required
                                                        placeholder="0"
                                                        @focus="$event.target.select()"
                                                    />
                                                    <span
                                                        class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-xs font-bold text-slate-400"
                                                    >
                                                        FCFA
                                                    </span>
                                                </div>
                                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                    <span class="text-slate-500">
                                                        Reste à régler :
                                                        <b class="font-semibold text-slate-700">{{ formatMontant(paiement.reste_a_payer) }}</b>
                                                    </span>
                                                    <span :class="resteApresPaiement > 0 ? 'text-amber-600' : 'text-emerald-600'">
                                                        Après paiement : <b class="font-bold">{{ formatMontant(resteApresPaiement) }}</b>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <label
                                                for="type-paiement"
                                                class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                            >
                                                Type de paiement <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <select
                                                    id="type-paiement"
                                                    v-model="paiement.type_paiement"
                                                    class="champ-paiement h-11 w-full appearance-none pr-9"
                                                    required
                                                >
                                                    <option value="paiement_partiel">Paiement partiel</option>
                                                    <option value="acompte">Acompte</option>
                                                    <option value="paiement_final">Paiement final</option>
                                                </select>
                                                <ChevronDown
                                                    class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                />
                                            </div>
                                        </div>
                                        <div>
                                            <label
                                                for="mode-paiement"
                                                class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                            >
                                                Mode de paiement <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <select
                                                    id="mode-paiement"
                                                    v-model="paiement.mode_paiement"
                                                    class="champ-paiement h-11 w-full appearance-none pr-9"
                                                    required
                                                    @change="onModePaiementChange"
                                                >
                                                    <option value="">Sélectionner un mode de paiement</option>
                                                    <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">
                                                        {{ mode.libelle }}
                                                    </option>
                                                </select>
                                                <ChevronDown
                                                    class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                />
                                            </div>
                                        </div>
                                        <div>
                                            <label
                                                for="date-paiement"
                                                class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                            >
                                                Date de paiement <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                id="date-paiement"
                                                type="date"
                                                v-model="paiement.date_paiement"
                                                class="champ-paiement h-11 w-full"
                                                required
                                            />
                                        </div>
                                        <div>
                                            <label
                                                for="caisse-paiement"
                                                class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                            >
                                                Caisse <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <select
                                                    id="caisse-paiement"
                                                    v-model="paiement.caisse_id"
                                                    class="champ-paiement h-11 w-full appearance-none pr-9"
                                                    required
                                                >
                                                    <option value="">Sélectionner une caisse</option>
                                                    <option v-for="caisse in caissesActives" :key="caisse.id" :value="caisse.id">
                                                        {{ caisse.libelle_complet }} - Solde:
                                                        {{ Number(caisse.solde_actuel).toLocaleString('fr-FR') }} FCFA
                                                    </option>
                                                </select>
                                                <ChevronDown
                                                    class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                />
                                            </div>
                                            <p class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                                                <Landmark class="h-3 w-3 shrink-0 text-slate-400" />
                                                <span v-if="caisseSelectionnee">
                                                    Solde disponible : {{ formatMontant(caisseSelectionnee.solde_actuel) }}
                                                </span>
                                                <span v-else-if="!caissesActives.length" class="font-medium text-amber-600">
                                                    Aucune caisse active disponible.
                                                </span>
                                                <span v-else>Caisse qui recevra le paiement.</span>
                                            </p>
                                        </div>
                                    </div>
                                </section>

                                <section v-if="paiement.mode_paiement" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                                    <div class="mb-5 flex items-center gap-3">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-violet-50 text-violet-600 ring-1 ring-violet-100"
                                        >
                                            <Receipt class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <h4 class="truncate text-sm font-bold text-slate-900">
                                                {{ paiement.mode_paiement_selectionne?.libelle || 'Mode de paiement sélectionné' }}
                                            </h4>
                                            <p class="text-[11px] text-slate-500">Référence et informations complémentaires.</p>
                                        </div>
                                        <span v-if="paiement.mode_paiement_selectionne" class="text-lg">
                                            {{ getModePaiementIcon(paiement.mode_paiement_selectionne.libelle) }}
                                        </span>
                                        <span class="text-[10px] font-black tracking-widest text-slate-200">02</span>
                                    </div>
                                    <div class="space-y-4 border-t border-slate-100 pt-5">
                                        <div>
                                            <label
                                                for="reference-paiement"
                                                class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                            >
                                                Référence <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                id="reference-paiement"
                                                type="text"
                                                v-model="paiement.reference"
                                                class="champ-paiement h-11"
                                                placeholder="Numéro de transaction, de chèque, référence bancaire..."
                                                required
                                            />
                                            <p class="mt-1.5 text-[11px] text-slate-500">
                                                Ex. : numéro de chèque, référence bancaire, numéro de transaction.
                                            </p>
                                        </div>
                                        <div
                                            v-if="
                                                paiement.mode_paiement_selectionne &&
                                                paiement.mode_paiement_selectionne.libelle.toLowerCase().includes('chèque')
                                            "
                                            class="grid gap-4 sm:grid-cols-2"
                                        >
                                            <div>
                                                <label
                                                    for="numero-cheque"
                                                    class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                                >
                                                    Numéro de chèque <span class="text-rose-500">*</span>
                                                </label>
                                                <input
                                                    id="numero-cheque"
                                                    type="text"
                                                    v-model="paiement.numero_cheque"
                                                    class="champ-paiement h-11"
                                                    placeholder="Numéro du chèque"
                                                    required
                                                />
                                            </div>
                                            <div>
                                                <label
                                                    for="banque-emetteur"
                                                    class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                                >
                                                    Banque émettrice <span class="text-rose-500">*</span>
                                                </label>
                                                <input
                                                    id="banque-emetteur"
                                                    type="text"
                                                    v-model="paiement.banque_emetteur"
                                                    class="champ-paiement h-11"
                                                    placeholder="Nom de la banque"
                                                    required
                                                />
                                            </div>
                                        </div>
                                        <div
                                            v-if="paiement.mode_paiement_selectionne"
                                            class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-[11px] text-slate-600"
                                        >
                                            <CircleAlert class="mt-0.5 h-3.5 w-3.5 shrink-0 text-indigo-500" />
                                            <p v-if="paiement.mode_paiement_selectionne.libelle.toLowerCase().includes('chèque')">
                                                Utilisez le numéro de chèque comme référence et remplissez les informations bancaires.
                                            </p>
                                            <p v-else-if="paiement.mode_paiement_selectionne.libelle.toLowerCase().includes('virement')">
                                                Utilisez la référence bancaire comme référence.
                                            </p>
                                            <p v-else-if="paiement.mode_paiement_selectionne.libelle.toLowerCase().includes('carte')">
                                                Utilisez le numéro de transaction comme référence.
                                            </p>
                                            <p
                                                v-else-if="
                                                    paiement.mode_paiement_selectionne.libelle.toLowerCase().includes('mobile') ||
                                                    paiement.mode_paiement_selectionne.libelle.toLowerCase().includes('money')
                                                "
                                            >
                                                Utilisez le numéro de téléphone comme référence.
                                            </p>
                                            <p v-else>Utilisez une référence interne ou un numéro de reçu.</p>
                                        </div>
                                    </div>
                                </section>

                                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                                    <div class="mb-5 flex items-center gap-3">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100"
                                        >
                                            <MessageSquareText class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-sm font-bold text-slate-900">Observations</h4>
                                            <p class="text-[11px] text-slate-500">Précisions utiles pour le suivi du règlement.</p>
                                        </div>
                                        <span class="text-[10px] font-black tracking-widest text-slate-200">03</span>
                                    </div>
                                    <label for="observations-paiement" class="sr-only">Observations</label>
                                    <textarea
                                        id="observations-paiement"
                                        v-model="paiement.observations"
                                        rows="3"
                                        class="champ-paiement resize-none"
                                        placeholder="Commentaires sur le paiement, conditions particulières, notes importantes..."
                                    ></textarea>
                                </section>

                                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                                    <div class="mb-5 flex items-center gap-3">
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                        >
                                            <ShieldCheck class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-sm font-bold text-slate-900">Validation</h4>
                                            <p class="text-[11px] text-slate-500">Contrôle de la validation du paiement.</p>
                                        </div>
                                        <span class="text-[10px] font-black tracking-widest text-slate-200">04</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-800">Validation automatique</p>
                                            <p class="text-[11px] text-slate-500">Valider le paiement dès l’enregistrement.</p>
                                        </div>
                                        <button
                                            type="button"
                                            role="switch"
                                            :aria-checked="paiement.validation_automatique"
                                            @click="paiement.validation_automatique = !paiement.validation_automatique"
                                            class="relative h-6 w-11 shrink-0 rounded-full transition-colors duration-200"
                                            :class="paiement.validation_automatique ? 'bg-indigo-600' : 'bg-slate-300'"
                                            aria-label="Validation automatique"
                                        >
                                            <span
                                                class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200"
                                                :class="paiement.validation_automatique ? 'translate-x-[22px]' : 'translate-x-0.5'"
                                            ></span>
                                        </button>
                                    </div>
                                    <div v-if="!paiement.validation_automatique" class="mt-4 grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="valide-par" class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">
                                                Validé par (ID utilisateur)
                                            </label>
                                            <input
                                                id="valide-par"
                                                type="number"
                                                v-model="paiement.valide_par"
                                                class="champ-paiement h-11"
                                                placeholder="ID de l'utilisateur validateur"
                                            />
                                        </div>
                                        <div>
                                            <label
                                                for="date-validation"
                                                class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase"
                                            >
                                                Date de validation
                                            </label>
                                            <input
                                                id="date-validation"
                                                type="datetime-local"
                                                v-model="paiement.date_validation"
                                                class="champ-paiement h-11"
                                            />
                                        </div>
                                    </div>
                                </section>
                            </div>

                            <aside>
                                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:sticky lg:top-2">
                                    <div class="border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-white px-5 py-4">
                                        <div class="flex items-center gap-2 text-[10px] font-bold tracking-widest text-indigo-600 uppercase">
                                            <Sparkles class="h-3.5 w-3.5" /> Aperçu
                                        </div>
                                        <p class="mt-0.5 text-sm font-bold text-slate-900">Résumé du paiement</p>
                                    </div>
                                    <div class="p-5">
                                        <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Reste après paiement</p>
                                        <p
                                            class="mt-1 text-3xl font-black tabular-nums"
                                            :class="resteApresPaiement > 0 ? 'text-amber-700' : 'text-emerald-700'"
                                        >
                                            {{ formatMontant(resteApresPaiement) }}
                                        </p>
                                        <div class="mt-4">
                                            <div class="flex items-center justify-between text-[11px]">
                                                <span class="text-slate-500">Progression</span>
                                                <span class="font-bold text-indigo-600">{{ pourcentagePaiement }}%</span>
                                            </div>
                                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                                <div
                                                    class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 transition-all duration-500"
                                                    :style="{ width: pourcentagePaiement + '%' }"
                                                ></div>
                                            </div>
                                        </div>
                                        <dl class="mt-5 space-y-2.5 border-t border-dashed border-slate-200 pt-4 text-xs">
                                            <div class="flex items-center justify-between gap-3">
                                                <dt class="text-slate-500">Solde initial</dt>
                                                <dd class="font-semibold text-slate-700 tabular-nums">
                                                    {{ formatMontant(paiement.montant_total) }}
                                                </dd>
                                            </div>
                                            <div class="flex items-center justify-between gap-3">
                                                <dt class="text-slate-500">Montant saisi</dt>
                                                <dd class="font-bold text-slate-900 tabular-nums">{{ formatMontant(paiement.montant) }}</dd>
                                            </div>
                                            <div class="flex items-center justify-between gap-3">
                                                <dt class="text-slate-500">Mode</dt>
                                                <dd class="max-w-[55%] truncate font-semibold text-slate-700">
                                                    {{ libelleModePaiement || '—' }}
                                                </dd>
                                            </div>
                                            <div class="flex items-center justify-between gap-3">
                                                <dt class="text-slate-500">Caisse</dt>
                                                <dd class="max-w-[55%] truncate font-semibold text-slate-700">
                                                    {{ caisseSelectionnee?.libelle_complet || '—' }}
                                                </dd>
                                            </div>
                                            <div class="flex items-center justify-between gap-3">
                                                <dt class="text-slate-500">Date</dt>
                                                <dd class="font-semibold text-slate-700">{{ paiement.date_paiement || '—' }}</dd>
                                            </div>
                                        </dl>
                                        <div
                                            class="mt-5 rounded-xl px-3.5 py-3"
                                            :class="
                                                resteApresPaiement > 0 ? 'bg-amber-50 ring-1 ring-amber-100' : 'bg-emerald-50 ring-1 ring-emerald-100'
                                            "
                                        >
                                            <div class="flex items-center gap-2">
                                                <CircleAlert v-if="resteApresPaiement > 0" class="h-4 w-4 text-amber-600" />
                                                <CircleCheck v-else class="h-4 w-4 text-emerald-600" />
                                                <p
                                                    class="text-[11px] font-bold"
                                                    :class="resteApresPaiement > 0 ? 'text-amber-800' : 'text-emerald-800'"
                                                >
                                                    {{ resteApresPaiement > 0 ? 'Paiement partiel' : 'Paiement complet' }}
                                                </p>
                                            </div>
                                            <p
                                                class="mt-1 text-[11px] leading-relaxed"
                                                :class="resteApresPaiement > 0 ? 'text-amber-700' : 'text-emerald-700'"
                                            >
                                                {{
                                                    resteApresPaiement > 0
                                                        ? 'Il restera ' + formatMontant(resteApresPaiement) + ' à régler.'
                                                        : 'La créance sera entièrement soldée.'
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </div>

                    <footer class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Montant à enregistrer</p>
                            <p class="truncate text-base font-black text-slate-900 tabular-nums">{{ formatMontant(paiement.montant) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <button
                                type="button"
                                @click="fermerModalPaiement"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                            >
                                <X class="h-4 w-4" /> Annuler
                            </button>
                            <button
                                type="submit"
                                :disabled="enregistrementPaiementEnCours"
                                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-600/25 transition hover:from-indigo-700 hover:to-violet-700 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <LoaderCircle v-if="enregistrementPaiementEnCours" class="h-4 w-4 animate-spin" />
                                <CircleCheck v-else class="h-4 w-4" />
                                {{ enregistrementPaiementEnCours ? 'Enregistrement...' : 'Enregistrer le paiement' }}
                            </button>
                        </div>
                    </footer>
                </form>
            </div>
        </div>

        <!-- Modal Créances Client -->
        <div
            v-if="modalCreancesClient"
            class="bg-opacity-50 fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black py-8 backdrop-blur-sm transition-all duration-300"
        >
            <div class="relative w-full max-w-6xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-bold text-white">📊 Créances de {{ clientSelectionne?.nom }}</h3>
                            <p class="mt-1 text-blue-100">Code client: {{ clientSelectionne?.code }}</p>
                        </div>
                        <div class="flex items-center space-x-3">
                            <button
                                @click="exporterPDFCreancesClient"
                                class="rounded-lg bg-white/20 px-4 py-2 text-white shadow-lg backdrop-blur-sm transition-all duration-300 hover:scale-105 hover:bg-white/30"
                                title="Exporter en PDF"
                            >
                                <svg class="mr-2 inline h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                                    ></path>
                                </svg>
                                📄 PDF
                            </button>
                            <button
                                @click="fermerModalCreancesClient"
                                class="rounded-full bg-white/20 p-3 text-white shadow-lg backdrop-blur-sm transition-all duration-300 hover:scale-110 hover:bg-white/30"
                            >
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Contenu du modal -->
                <div class="p-6">
                    <!-- Statistiques du client -->
                    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div class="rounded-xl border border-blue-100 bg-gradient-to-br from-blue-50 to-indigo-50 p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-600">Délai Échéance</p>
                                    <p class="mt-1 text-2xl font-bold text-blue-700">{{ clientSelectionne?.delai_echeance }} jours</p>
                                </div>
                                <div class="rounded-full bg-blue-100 p-3">
                                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="rounded-xl border border-green-100 bg-gradient-to-br from-green-50 to-emerald-50 p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-600">Échéances Actives</p>
                                    <p class="mt-1 text-2xl font-bold text-green-700">{{ creancesClientSelectionnees.length }}</p>
                                </div>
                                <div class="rounded-full bg-green-100 p-3">
                                    <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="rounded-xl border border-orange-100 bg-gradient-to-br from-orange-50 to-red-50 p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-600">Montant Total</p>
                                    <p class="mt-1 text-2xl font-bold text-orange-700">{{ formatMontant(clientSelectionne?.montant_total) }}</p>
                                </div>
                                <div class="rounded-full bg-orange-100 p-3">
                                    <svg class="h-6 w-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tableau des créances -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 shadow-lg">
                        <table class="tableau-creances min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Facture</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Date Facture</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Date Échéance</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Montant TTC</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Avance</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Reste à Payer</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Statut</th>
                                    <th class="px-6 py-4 text-left text-xs font-semibold tracking-wider text-slate-700 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="creance in creancesClientSelectionnees" :key="creance.id" class="transition-colors hover:bg-blue-50">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900">{{ creance.numero_facture }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-slate-600">{{ formatDate(creance.date_facture) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-slate-900">{{ formatDate(creance.date_echeance) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-slate-700">{{ formatMontant(creance.montant_ttc) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-green-600">
                                            {{ formatMontant(creance.montant_ttc - creance.reste_a_payer) }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-lg font-bold text-orange-600">{{ formatMontant(creance.reste_a_payer) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                            :class="creance.jours_retard > 0 ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'"
                                        >
                                            {{
                                                creance.jours_retard > 0
                                                    ? creance.jours_retard + ' jours retard'
                                                    : creance.jours_restants + ' jours restants'
                                            }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <button
                                            @click="
                                                enregistrerPaiement({
                                                    ...creance,
                                                    montant: creance.reste_a_payer ?? creance.montant,
                                                })
                                            "
                                            class="font-medium text-blue-600 hover:text-blue-900"
                                        >
                                            💰 Payer
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Bouton fermer -->
                    <div class="mt-6 flex justify-end">
                        <button @click="fermerModalCreancesClient" class="btn-secondary-modern">Fermer</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Confirmation de Paiement -->
    <div
        v-if="modalConfirmationPaiement"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        @click.self="modalConfirmationPaiement = false"
    >
        <div class="w-full max-w-2xl transform rounded-2xl bg-white shadow-2xl transition-all">
            <div class="p-8">
                <!-- En-tête -->
                <div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
                    <div class="flex items-center space-x-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-100">
                            <svg class="h-6 w-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                ></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">⚠️ Confirmation de paiement</h3>
                            <p class="text-sm text-slate-500">Veuillez vérifier les informations avant de confirmer</p>
                        </div>
                    </div>
                    <button @click="modalConfirmationPaiement = false" class="text-slate-400 transition-colors hover:text-slate-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Informations du paiement -->
                <div class="mb-6 space-y-4">
                    <!-- Vérification créance : afficher clairement N° facture + client pour éviter enregistrement sur mauvaise créance -->
                    <div class="rounded-lg border-2 border-emerald-200 bg-emerald-50 p-4">
                        <p class="mb-2 text-sm font-semibold text-emerald-800">Vérifiez que le paiement est bien enregistré sur la bonne créance</p>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-xs font-medium text-emerald-600">N° Facture</p>
                                <p class="text-lg font-bold text-emerald-900">{{ paiement.numero_facture || 'N/A' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-emerald-600">Client</p>
                                <p class="text-lg font-bold text-emerald-900">{{ paiement.client_nom || 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Montant -->
                    <div class="rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 p-6 text-white shadow-lg">
                        <p class="mb-1 text-sm font-medium opacity-90">Montant à payer</p>
                        <p class="text-4xl font-bold">{{ formatMontant(paiement.montant) }}</p>
                    </div>

                    <!-- Détails -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="mb-1 text-xs text-slate-600">Mode de paiement</p>
                            <p class="text-sm font-semibold text-slate-900">{{ paiement.mode_paiement_selectionne?.libelle || 'N/A' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="mb-1 text-xs text-slate-600">Date</p>
                            <p class="text-sm font-semibold text-slate-900">{{ formatDate(paiement.date_paiement) }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="mb-1 text-xs text-slate-600">Référence</p>
                            <p class="font-mono text-sm font-semibold text-slate-900">{{ paiement.reference }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="mb-1 text-xs text-slate-600">Type</p>
                            <p class="text-sm font-semibold text-slate-900">
                                {{ paiement.type_paiement === 'paiement_partiel' ? 'Partiel' : 'Final' }}
                            </p>
                        </div>
                    </div>

                    <!-- Chèque (si applicable) -->
                    <div v-if="paiement.numero_cheque" class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <p class="mb-2 text-xs font-medium text-amber-600">Informations du chèque</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-amber-700">N° Chèque</p>
                                <p class="font-mono text-sm font-bold text-amber-900">{{ paiement.numero_cheque }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-amber-700">Banque</p>
                                <p class="text-sm font-bold text-amber-900">{{ paiement.banque_emetteur }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Reste à payer -->
                    <div class="rounded-lg border-2 border-red-200 bg-red-50 p-4">
                        <p class="mb-1 text-sm font-medium text-red-600">Reste à payer après ce paiement</p>
                        <p class="text-2xl font-bold text-red-700">{{ formatMontant(paiement.reste_a_payer - paiement.montant) }}</p>
                    </div>
                </div>

                <!-- Avertissement -->
                <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4">
                    <div class="flex items-start space-x-3">
                        <svg class="mt-0.5 h-5 w-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-amber-900">Attention</p>
                            <p class="text-sm text-amber-700">
                                Cette action est irréversible. Assurez-vous que toutes les informations sont correctes avant de confirmer.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="flex items-center justify-end space-x-3">
                    <button
                        :disabled="enregistrementPaiementEnCours"
                        @click="modalConfirmationPaiement = false"
                        class="btn-secondary-modern disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Annuler
                    </button>
                    <button
                        :disabled="enregistrementPaiementEnCours"
                        @click="enregistrerPaiementConfirme"
                        class="btn-primary-modern inline-flex items-center disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg
                            v-if="enregistrementPaiementEnCours"
                            class="mr-2 h-5 w-5 animate-spin"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            ></path>
                        </svg>
                        <svg v-else class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        {{ enregistrementPaiementEnCours ? 'Enregistrement...' : 'Confirmer le paiement' }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Reçu de Paiement -->
    <div
        v-if="modalRecuPaiement && paiementSelectionne"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        @click.self="modalRecuPaiement = false"
    >
        <div class="w-full max-w-3xl transform rounded-2xl bg-white shadow-2xl transition-all">
            <div class="max-h-[90vh] overflow-y-auto p-8">
                <!-- En-tête -->
                <div class="mb-8 flex items-start justify-between border-b border-slate-200 pb-6">
                    <div>
                        <h2 class="text-3xl font-bold text-slate-900">🧾 Reçu de Paiement</h2>
                        <p class="mt-2 text-sm text-slate-500">Paiement N° {{ paiementSelectionne.numero }}</p>
                    </div>
                    <button @click="modalRecuPaiement = false" class="text-slate-400 transition-colors hover:text-slate-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Informations principales -->
                <div class="mb-8 grid grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                            <p class="mb-1 text-sm font-medium text-blue-600">Client</p>
                            <p class="text-lg font-bold text-blue-900">{{ paiementSelectionne.client_nom }}</p>
                        </div>

                        <div class="rounded-xl border border-purple-200 bg-purple-50 p-4">
                            <p class="mb-1 text-sm font-medium text-purple-600">Facture</p>
                            <p class="text-lg font-bold text-purple-900">{{ paiementSelectionne.facture_code }}</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="rounded-xl border border-green-200 bg-green-50 p-4">
                            <p class="mb-1 text-sm font-medium text-green-600">Date de paiement</p>
                            <p class="text-lg font-bold text-green-900">{{ formatDate(paiementSelectionne.date_paiement) }}</p>
                        </div>

                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <p class="mb-1 text-sm font-medium text-amber-600">Mode de paiement</p>
                            <p class="text-lg font-bold text-amber-900">{{ paiementSelectionne.mode_paiement }}</p>
                        </div>
                    </div>
                </div>

                <!-- Montant principal -->
                <div class="mb-8 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 p-6 text-white shadow-lg">
                    <p class="mb-2 text-sm font-medium opacity-90">Montant Payé</p>
                    <p class="text-5xl font-bold">{{ formatMontant(paiementSelectionne.montant) }}</p>
                </div>

                <!-- Détails du paiement -->
                <div class="mb-8">
                    <h3 class="mb-4 text-lg font-semibold text-slate-900">📋 Détails du paiement</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between rounded-lg bg-slate-50 p-3">
                            <span class="text-sm font-medium text-slate-600">Type de paiement</span>
                            <span class="text-sm font-semibold text-slate-900">
                                <span
                                    v-if="paiementSelectionne.type_paiement === 'paiement_partiel'"
                                    class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-800"
                                >
                                    Partiel
                                </span>
                                <span
                                    v-else-if="paiementSelectionne.type_paiement === 'paiement_final'"
                                    class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800"
                                >
                                    Final
                                </span>
                                <span v-else class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-800">
                                    {{ paiementSelectionne.type_paiement }}
                                </span>
                            </span>
                        </div>

                        <div class="flex justify-between rounded-lg bg-slate-50 p-3">
                            <span class="text-sm font-medium text-slate-600">Référence</span>
                            <span class="font-mono text-sm font-semibold text-slate-900">{{ paiementSelectionne.reference || '-' }}</span>
                        </div>

                        <div v-if="paiementSelectionne.numero_cheque" class="flex justify-between rounded-lg bg-slate-50 p-3">
                            <span class="text-sm font-medium text-slate-600">N° Chèque</span>
                            <span class="font-mono text-sm font-semibold text-slate-900">{{ paiementSelectionne.numero_cheque }}</span>
                        </div>

                        <div v-if="paiementSelectionne.banque_emetteur" class="flex justify-between rounded-lg bg-slate-50 p-3">
                            <span class="text-sm font-medium text-slate-600">Banque émettrice</span>
                            <span class="text-sm font-semibold text-slate-900">{{ paiementSelectionne.banque_emetteur }}</span>
                        </div>

                        <div class="flex justify-between rounded-lg bg-slate-50 p-3">
                            <span class="text-sm font-medium text-slate-600">Enregistré par</span>
                            <span class="text-sm font-semibold text-slate-900">{{ paiementSelectionne.utilisateur || 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Observations -->
                <div v-if="paiementSelectionne.observations" class="mb-8 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <h3 class="mb-2 text-sm font-semibold text-amber-900">📝 Observations</h3>
                    <p class="text-sm text-amber-800">{{ paiementSelectionne.observations }}</p>
                </div>

                <!-- Pied de page -->
                <div class="border-t border-slate-200 pt-6">
                    <div class="flex items-center justify-between">
                        <p class="text-xs text-slate-500">Document généré le {{ new Date().toLocaleString('fr-FR') }}</p>
                        <div class="flex gap-3">
                            <button @click="imprimerPaiement(paiementSelectionne)" class="btn-secondary-modern">
                                <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"
                                    ></path>
                                </svg>
                                Imprimer
                            </button>
                            <button @click="modalRecuPaiement = false" class="btn-primary-modern">Fermer</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Note pour Impression Facture -->
    <div v-if="showNoteFactureModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
        <div class="w-full max-w-2xl rounded-lg bg-white p-6 shadow-xl">
            <h3 class="mb-4 text-lg font-bold text-slate-800">📝 Note pour impression</h3>
            <p class="mb-4 text-sm text-slate-600">
                Ajoutez une note formatée qui sera affichée en haut de la facture. Cette note sera enregistrée et réutilisable.
            </p>

            <!-- Barre d'outils de formatage -->
            <div class="mb-2 flex space-x-2 rounded border border-slate-300 bg-slate-50 p-2">
                <button @click="appliquerFormatage('bold')" class="rounded bg-white px-3 py-1 font-bold hover:bg-slate-200" title="Gras">B</button>
                <button @click="appliquerFormatage('italic')" class="rounded bg-white px-3 py-1 italic hover:bg-slate-200" title="Italique">I</button>
                <button @click="appliquerFormatage('underline')" class="rounded bg-white px-3 py-1 underline hover:bg-slate-200" title="Souligné">
                    U
                </button>
                <button @click="insererSautDeLigne" class="rounded bg-white px-3 py-1 hover:bg-slate-200" title="Saut de ligne">↵</button>
            </div>

            <textarea
                ref="textareaNote"
                v-model="noteFacture"
                class="w-full rounded border border-slate-300 p-3"
                rows="6"
                placeholder="Ajoutez votre note ici..."
            ></textarea>

            <div class="mt-4 flex justify-end space-x-3">
                <button @click="fermerModalNote" class="rounded bg-slate-300 px-4 py-2 hover:bg-slate-400">Annuler</button>
                <button @click="imprimerSansNote" class="rounded bg-blue-500 px-4 py-2 text-white hover:bg-blue-600">Imprimer sans note</button>
                <button @click="confirmerEtImprimer" class="rounded bg-green-500 px-4 py-2 text-white hover:bg-green-600">
                    Enregistrer et imprimer
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Note pour Export Liste -->
    <div v-if="showNoteExportModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
        <div class="w-full max-w-2xl rounded-lg bg-white p-6 shadow-xl">
            <h3 class="mb-4 text-lg font-bold text-slate-800">📝 Note pour l'export de la liste</h3>
            <p class="mb-4 text-sm text-slate-600">
                Ajoutez une note formatée qui sera affichée en haut du PDF exporté. Cette note est temporaire et ne sera pas enregistrée.
            </p>

            <!-- Barre d'outils de formatage -->
            <div class="mb-2 flex space-x-2 rounded border border-slate-300 bg-slate-50 p-2">
                <button @click="appliquerFormatageExport('bold')" class="rounded bg-white px-3 py-1 font-bold hover:bg-slate-200" title="Gras">
                    B
                </button>
                <button @click="appliquerFormatageExport('italic')" class="rounded bg-white px-3 py-1 italic hover:bg-slate-200" title="Italique">
                    I
                </button>
                <button
                    @click="appliquerFormatageExport('underline')"
                    class="rounded bg-white px-3 py-1 underline hover:bg-slate-200"
                    title="Souligné"
                >
                    U
                </button>
                <button @click="insererSautDeLigneExport" class="rounded bg-white px-3 py-1 hover:bg-slate-200" title="Saut de ligne">↵</button>
            </div>

            <textarea
                ref="textareaExport"
                v-model="noteExport"
                class="w-full rounded border border-slate-300 p-3"
                rows="6"
                placeholder="Ajoutez une note formatée pour cet export..."
            ></textarea>

            <div class="mt-4 flex justify-end space-x-3">
                <button @click="fermerModalExport" class="rounded bg-slate-300 px-4 py-2 hover:bg-slate-400">Annuler</button>
                <button @click="exporterSansNote" class="rounded bg-blue-500 px-4 py-2 text-white hover:bg-blue-600">Exporter sans note</button>
                <button @click="exporterAvecNote" class="rounded bg-green-500 px-4 py-2 text-white hover:bg-green-600">Exporter avec note</button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import PaginationSimple from '@/components/ui/PaginationSimple.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { trimDecimalZeros } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { usePage } from '@inertiajs/vue3';
import {
    Banknote,
    CalendarClock,
    CalendarDays,
    ChartColumn,
    ChevronDown,
    CircleAlert,
    CircleCheck,
    Clock,
    Coins,
    CreditCard,
    Download,
    FileText,
    Hourglass,
    Landmark,
    ListFilter,
    LoaderCircle,
    MessageSquareText,
    Receipt,
    RefreshCw,
    Search,
    ShieldCheck,
    Sparkles,
    TrendingUp,
    TriangleAlert,
    Users,
    Wallet,
    X,
    Zap,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

// Déclaration des props
defineProps<{
    title?: string;
}>();

// Déclaration des événements émis
const emit = defineEmits(['fermer', 'updated']);

// Récupérer les informations de l'utilisateur connecté
const page = usePage();
const currentUser = computed(() => page.props.auth?.user as any);

// Utiliser le composable de permissions pour vérifier les rôles
const { hasRole, isSuperAdmin } = usePermissions();

// Vérifier si l'utilisateur est un caissier
const isCurrentUserCaissier = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Caissier';
});

// Vérifier si l'utilisateur est un superviseur caissier
const isSuperviseurCaissier = computed(() => {
    return hasRole('superviseur_caissier');
});

// Récupérer l'agence_id du caissier
const currentCaissierAgenceId = computed(() => {
    if (isCurrentUserCaissier.value && currentUser.value?.authenticatable) {
        return currentUser.value.authenticatable.agence_id || null;
    }
    return null;
});

// Fonction helper pour ajouter le filtre agence_id si l'utilisateur est un caissier (mais pas superviseur)
const addAgenceFilter = (params: URLSearchParams) => {
    // Ne pas appliquer le filtre si l'utilisateur est super admin ou superviseur caissier
    if (isSuperAdmin.value || isSuperviseurCaissier.value) {
        return params;
    }

    // Ne pas écraser un filtre agence_id déjà défini manuellement
    if (params.has('agence_id')) {
        return params;
    }

    // Appliquer le filtre uniquement pour les caissiers simples
    if (isCurrentUserCaissier.value && currentCaissierAgenceId.value) {
        params.append('agence_id', currentCaissierAgenceId.value.toString());
        const agence = agences.value?.find((a: any) => String(a?.id) === String(currentCaissierAgenceId.value));
        if (agence?.uuid) {
            params.append('agence_uuid', agence.uuid);
        }
    }
    return params;
};

// Types
interface Client {
    id: number;
    nom: string;
    code: string;
    type_client: string;
    delai_echeance: number;
    nombre_echeances: number;
    montant_total: number;
}

interface ModePaiement {
    id: number;
    libelle: string;
}

interface Echeance {
    id: number | string; // Peut être un ID composite comme "suivi_123" ou "facture_456"
    original_id?: number; // ID numérique original
    suivi_creance_id?: number; // ID du SuiviCreance si créance manuelle
    facture_original_id?: number; // ID de la facture si créance calculée
    source?: string; // 'suivi_creances', 'facture_vente_directs' ou 'factures'
    type_creance?: TypeCreance | string; // manuelle, vente, location (extensible)
    client_id: number;
    client_nom: string;
    client_code: string;
    numero_facture: string;
    date_facture?: string; // Date de création de la facture
    date_echeance: string;
    montant: number;
    jours_restants: number;
    jours_retard: number;
    statut: string;
    facture_id: number;
    // Champs du suivi avancé
    montant_initial?: number;
    acompte_initial?: number;
    montant_restant?: number;
    pourcentage_paye?: number;
    // Champs pour les avoirs
    avoirs_valides?: any[];
    total_avoirs_valides?: number;
    pourcentage_paye?: number;
    taux_remboursement?: number; // Taux de remboursement en pourcentage
    statut_suivi?: string;
    date_creation?: string;
    date_dernier_paiement?: string;
    date_derniere_relance?: string;
    nombre_relances?: number;
    nombre_rappel?: number;
    commentaires_suivi?: string;
    delai_reglement?: number;
    // Relations
    client?: {
        id: number;
        nom: string;
        code: string;
        delai_echeance?: number;
    };
    delai_echeance?: number; // Délai d'échéance du client (pour affichage direct)
    facture?: {
        id: number;
        code_facture: string;
        date_facture: string;
        date_echeance: string;
        total_ttc: number;
        acompte: number;
        commercial?: {
            id: number;
            code: string;
            nom: string;
            prenom: string;
            nom_complet?: string;
            telephone: string;
            email: string;
            poste: string;
        };
        vendeur?: {
            id: number;
            code: string;
            nom: string;
            prenom: string;
            nom_complet?: string;
            telephone: string;
            email: string;
            agence?: {
                id: number;
                nom: string;
            };
        };
        paiements?: Array<{
            id: number;
            date_paiement: string;
            montant: number;
            type_paiement: string;
            reference: string;
            mode_paiement?: {
                libelle: string;
            };
        }>;
        alertes_creances?: Array<{
            id: number;
            type_alerte: string;
            date_alerte: string;
            statut_alerte: string;
            contenu_message: string;
        }>;
    };
}

interface Paiement {
    id: number;
    numero_reglement?: string;
    client_nom: string;
    numero_facture: string;
    date_paiement: string;
    montant: number;
    mode_paiement: string;
    reference: string;
    statut?: string;
    observations?: string;
}

interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

const paginationVide = (): PaginationMeta => ({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: null,
    to: null,
});

const extrairePagination = (donnees: any): PaginationMeta => ({
    current_page: Number(donnees?.current_page ?? 1),
    last_page: Number(donnees?.last_page ?? 1),
    per_page: Number(donnees?.per_page ?? 10),
    total: Number(donnees?.total ?? 0),
    from: donnees?.from ?? null,
    to: donnees?.to ?? null,
});

const statistiquesVides = () => ({
    total_echeances: 0,
    nombre_echeances: 0,
    a_venir_7j: 0,
    nombre_a_venir_7j: 0,
    en_retard: 0,
    nombre_en_retard: 0,
    recouvrement: 0,
    nombre_recouvrement: 0,
    recouvrement_escalade: 0,
    nombre_recouvrement_escalade: 0,
});

// État réactif
const ongletActif = ref('echeances');
const echeances = ref<Echeance[]>([]);
const clientsListe = ref<Client[]>([]);
const paiements = ref<Paiement[]>([]);
const clients = ref<Client[]>([]);
const agences = ref<any[]>([]);
const modesPaiement = ref<ModePaiement[]>([]);
const caissesActives = ref<any[]>([]);
const alertes = ref<any[]>([]);
const statistiques = ref(statistiquesVides());

const pagination = ref<Record<string, PaginationMeta>>({
    echeances: paginationVide(),
    clients: paginationVide(),
    paiements: paginationVide(),
    recouvrement: paginationVide(),
    soldees: paginationVide(),
});

const chargement = ref<Record<string, boolean>>({
    echeances: true,
    clients: false,
    paiements: false,
    recouvrement: false,
    soldees: false,
});

const changerPage = (onglet: string, page: number): void => {
    pagination.value[onglet].current_page = page;

    if (onglet === 'echeances') {
        rechargerDonnees();
    } else if (onglet === 'clients') {
        chargerClientsListe();
    } else if (onglet === 'paiements') {
        chargerPaiements();
    } else if (onglet === 'recouvrement') {
        chargerCreancesRecouvrement();
    } else if (onglet === 'soldees') {
        chargerCreancesSoldees();
    }
};

const reinitialiserPage = (onglet: string): void => {
    pagination.value[onglet].current_page = 1;
};

/** Types de créance disponibles : ajouter une entrée ici étend le filtre et le badge. */
const typesCreance = [
    { valeur: 'manuelle', libelle: 'Créance manuelle' },
    { valeur: 'vente', libelle: 'Sur vente' },
    { valeur: 'location', libelle: 'Sur location' },
] as const;

type TypeCreance = (typeof typesCreance)[number]['valeur'];

const libelleTypeCreance = (type?: string | null): string => typesCreance.find((item) => item.valeur === type)?.libelle || 'Autre';

const classeTypeCreance = (type?: string | null): string => {
    if (type === 'manuelle') return 'bg-indigo-100 text-indigo-700';
    if (type === 'vente') return 'bg-emerald-100 text-emerald-700';
    if (type === 'location') return 'bg-amber-100 text-amber-700';
    return 'bg-slate-100 text-slate-600';
};

const filtres = ref({
    code_facture: '',
    client_id: '',
    client_uuid: null,
    client_nom: '',
    agence_id: '',
    agence_uuid: null,
    statut: '',
    type_creance: '' as TypeCreance | '',
    date_debut: '',
    date_fin: '',
    montant_min: '',
    montant_max: '',
});

const facturesSuggestions = ref<any[]>([]);
const clientsSuggestions = ref<any[]>([]);
const showFactureSuggestions = ref(false);
const showClientSuggestions = ref(false);
const loadingSuggestionsFacture = ref(false);
const loadingSuggestionsClient = ref(false);

const filtresClients = ref({
    type_client: '',
    delai_min: '',
    delai_max: '',
    montant_min: '',
});

const filtresPaiements = ref({
    client: '',
    numeroReglement: '',
    mode_paiement: '',
    date_debut: '',
    date_fin: '',
    montant_min: '',
});

const filtresRecouvrement = ref({
    client_id: '',
    client_uuid: null,
    jours_retard_min: '',
    relances_min: '',
    montant_min: '',
    montant_max: '',
});

const statsPaiements = ref({
    totalPaiements: 0,
    montantTotal: 0,
    enAttente: 0,
    modesPaiement: 0,
    totalModesDisponibles: 0,
});

const statsRecouvrement = ref({
    totalCreances: 0,
    montantTotal: 0,
    totalRelances: 0,
    retardMoyen: 0,
});

const statsRelances = ref({
    totalRelances: 0,
    relancesTraitees: 0,
    relancesLues: 0,
    tauxReponse: 0,
});

const creancesRecouvrement = ref<Echeance[]>([]);

// Variables pour l'onglet Créances Soldées
const creancesSoldees = ref<Echeance[]>([]);
const filtresSoldees = ref({
    client_id: '',
    client_uuid: null,
    date_debut: '',
    date_fin: '',
    montant_min: '',
    montant_max: '',
});

const statsSoldees = ref({
    totalCreances: 0,
    montantTotal: 0,
    delaiMoyenReglement: 0,
    tauxRecouvrement: 0,
});

// Modals
const modalDetails = ref(false);
/** Créance suivi (API) pour afficher "Créé par" / "Créée le" dans le détail */
const creanceDetaillee = ref<any>(null);
const modalPaiement = ref(false);
const modalCreancesClient = ref(false);
const modalRecuPaiement = ref(false); // Modal pour le reçu de paiement
const modalConfirmationPaiement = ref(false); // Modal de confirmation avant enregistrement
const enregistrementPaiementEnCours = ref(false); // Désactive le bouton pendant l'envoi pour éviter les doublons
const showNoteFactureModal = ref(false); // Modal pour la note d'impression de facture
const noteFacture = ref('');
const textareaNote = ref<HTMLTextAreaElement | null>(null);
const factureAImprimer = ref<any>(null);
const showNoteExportModal = ref(false); // Modal pour la note d'export de liste
const noteExport = ref('');
const textareaExport = ref<HTMLTextAreaElement | null>(null);
const echeanceSelectionnee = ref<Echeance>({} as Echeance);
const historiquePaiements = ref<any[]>([]); // Historique des paiements de la facture sélectionnée
const paiementSelectionne = ref<any>(null); // Paiement sélectionné pour le reçu
const clientSelectionne = ref<any>(null);
const creancesClientSelectionnees = ref<any[]>([]);
const paiement = ref({
    creance_id: null as number | null,
    suivi_creance_id: null as number | null,
    source: null as string | null,
    /** Type pour l'API : suivi_creance (créance manuelle), facture_vente_direct (FVD/alertes), facture (créance convertie). */
    type_creance: null as string | null,
    montant: 0,
    mode_paiement: '',
    date_paiement: '',
    reference: '',
    observations: '',
    reste_a_payer: 0,
    // Nouvelles propriétés pour le formulaire amélioré
    client_nom: '',
    numero_facture: '',
    montant_total: 0,
    type_paiement: 'paiement_partiel',
    numero_cheque: '',
    banque_emetteur: '',
    mode_paiement_selectionne: null as any,
    // Champs de validation
    valide_par: null as number | null,
    date_validation: '',
    // Champs de validation automatique
    validation_automatique: false,
    // Caisse pour l'entrée en caisse
    caisse_id: null as number | null,
});

const toMontantPaiement = (valeur: unknown): number => {
    if (typeof valeur === 'number') {
        return Number.isFinite(valeur) ? valeur : 0;
    }

    const nettoye = String(valeur ?? '').replace(/[^\d.-]/g, '');
    const nombre = Number(nettoye);

    return Number.isFinite(nombre) ? nombre : 0;
};

const caisseSelectionnee = computed(() => caissesActives.value.find((caisse) => String(caisse.id) === String(paiement.value.caisse_id)) ?? null);

const libelleModePaiement = computed(() => paiement.value.mode_paiement_selectionne?.libelle ?? '');

const resteApresPaiement = computed(() => Math.max(0, toMontantPaiement(paiement.value.reste_a_payer) - toMontantPaiement(paiement.value.montant)));

const pourcentagePaiement = computed(() => {
    const reste = toMontantPaiement(paiement.value.reste_a_payer);
    if (reste <= 0) {
        return 0;
    }

    return Math.min(100, Math.max(0, Math.round((toMontantPaiement(paiement.value.montant) / reste) * 100)));
});

// Méthodes
const rechargerDonnees = async () => {
    chargement.value.echeances = true;
    try {
        // Construire les paramètres de filtrage
        const params = new URLSearchParams();
        params.append('page', String(pagination.value.echeances.current_page));
        params.append('per_page', '10');

        if (filtres.value.code_facture) {
            params.append('code_facture', filtres.value.code_facture);
        }
        if (filtres.value.client_id) {
            params.append('client_id', filtres.value.client_id);
        }
        if (filtres.value.client_nom && !filtres.value.client_id) {
            params.append('client_nom', filtres.value.client_nom);
        }
        if (filtres.value.statut) {
            params.append('statut', filtres.value.statut);
        }
        if (filtres.value.type_creance) {
            params.append('type_creance', String(filtres.value.type_creance));
        }
        if (filtres.value.date_debut) {
            params.append('date_debut', filtres.value.date_debut);
        }
        if (filtres.value.date_fin) {
            params.append('date_fin', filtres.value.date_fin);
        }
        if (filtres.value.montant_min) {
            params.append('montant_min', filtres.value.montant_min);
        }
        if (filtres.value.montant_max) {
            params.append('montant_max', filtres.value.montant_max);
        }
        // Ajouter le filtre agence_id si l'utilisateur est un caissier (seulement si pas de filtre manuel)
        // Le filtre manuel a la priorité
        if (filtres.value.agence_id && filtres.value.agence_id !== '') {
            // Convertir en string pour l'URL
            params.append('agence_id', String(filtres.value.agence_id));
            const selectedAgence = agences.value?.find((a: any) => String(a?.id) === String(filtres.value.agence_id));
            if (selectedAgence?.uuid) {
                params.append('agence_uuid', selectedAgence.uuid);
            }
        } else {
            // Si aucun filtre manuel, appliquer le filtre automatique pour les caissiers
            addAgenceFilter(params);
        }

        // Utiliser la nouvelle API des factures
        // Convertir URLSearchParams en objet pour axios
        const paramsObject: any = {};
        params.forEach((value, key) => {
            paramsObject[key] = value;
        });

        const response = await axiosInstance.get('/api/factures/creances/liste', {
            params: paramsObject,
        });

        // Les filtres, les statistiques et la pagination sont calculés côté serveur
        if (response.data.success && Array.isArray(response.data.data)) {
            echeances.value = response.data.data.map((creance: any) => {
                let originalId = creance.id;
                let suiviCreanceId = creance.suivi_creance_id;
                let factureOriginalId = creance.facture_original_id;

                if (typeof creance.id === 'string') {
                    if (creance.id.startsWith('suivi_')) {
                        originalId = parseInt(creance.id.replace('suivi_', ''));
                        suiviCreanceId = originalId;
                    } else if (creance.id.startsWith('facture_')) {
                        originalId = parseInt(creance.id.replace('facture_', ''));
                        factureOriginalId = originalId;
                    }
                }

                return {
                    id: creance.id,
                    original_id: originalId,
                    suivi_creance_id: suiviCreanceId,
                    facture_original_id: factureOriginalId,
                    client_id: creance.client_id,
                    client_uuid: creance.client_uuid ?? null,
                    client_nom: creance.client_nom,
                    client_code: creance.client_code,
                    numero_facture: creance.numero_facture,
                    date_facture: creance.date_facture,
                    date_echeance: creance.date_echeance,
                    montant: parseFloat(creance.reste_a_payer) || 0,
                    montant_initial: parseFloat(creance.montant_ttc) || 0,
                    taux_remboursement: parseFloat(creance.taux_remboursement) || 0,
                    jours_restants: creance.jours_restants,
                    jours_retard: creance.jours_retard,
                    statut: creance.statut,
                    facture_id: creance.facture_id,
                    source: creance.source,
                    type_creance: creance.type_creance,
                    agence_nom: creance.agence_nom || creance.agence?.nom || creance.agence?.libelle || null,
                    agence_libelle: creance.agence_libelle || creance.agence?.libelle || creance.agence?.nom || null,
                };
            });

            statistiques.value = { ...statistiquesVides(), ...(response.data.statistiques ?? {}) };
            pagination.value.echeances = extrairePagination(response.data.pagination);
        } else {
            echeances.value = [];
            statistiques.value = statistiquesVides();
            pagination.value.echeances = paginationVide();
        }
    } catch (error) {
        console.error('Erreur lors du chargement des créances:', error);
        echeances.value = [];
        statistiques.value = statistiquesVides();
        pagination.value.echeances = paginationVide();
    } finally {
        chargement.value.echeances = false;
    }
};

const chargerClients = async () => {
    try {
        // Référentiel complet pour les listes déroulantes (non paginé côté serveur)
        const response = await axiosInstance.get('/clients', { params: { compact: 1 } });
        const liste = Array.isArray(response.data?.data) ? response.data.data : response.data;
        clients.value = Array.isArray(liste) ? liste : [];
    } catch (error) {
        console.error('Erreur lors du chargement des clients:', error);
    }
};

const chargerClientsListe = async () => {
    chargement.value.clients = true;
    try {
        // Construire les paramètres de filtrage
        const params = new URLSearchParams();
        params.append('page', String(pagination.value.clients.current_page));
        params.append('per_page', '10');

        if (filtresClients.value.type_client) {
            params.append('type_client', filtresClients.value.type_client);
        }
        if (filtresClients.value.delai_min) {
            params.append('delai_min', filtresClients.value.delai_min);
        }
        if (filtresClients.value.delai_max) {
            params.append('delai_max', filtresClients.value.delai_max);
        }
        if (filtresClients.value.montant_min) {
            params.append('montant_min', filtresClients.value.montant_min);
        }

        // Ajouter le filtre agence_id si l'utilisateur est un caissier
        addAgenceFilter(params);

        const response = await axiosInstance.get('/api/factures/creances/clients', { params });
        clientsListe.value = Array.isArray(response.data?.data) ? response.data.data : response.data;
        pagination.value.clients = extrairePagination(response.data?.pagination);
    } catch (error) {
        console.error('Erreur lors du chargement de la liste des clients:', error);
        clientsListe.value = [];
    } finally {
        chargement.value.clients = false;
    }
};

const chargerPaiements = async () => {
    chargement.value.paiements = true;
    try {
        // Construire les paramètres de filtrage
        const params = new URLSearchParams();
        params.append('page', String(pagination.value.paiements.current_page));
        params.append('per_page', '10');

        if (filtresPaiements.value.client) {
            params.append('client_nom', filtresPaiements.value.client);
        }
        if (filtresPaiements.value.numeroReglement) {
            params.append('reference', filtresPaiements.value.numeroReglement);
        }
        if (filtresPaiements.value.mode_paiement) {
            params.append('mode_paiement_id', filtresPaiements.value.mode_paiement);
        }
        if (filtresPaiements.value.date_debut) {
            params.append('date_debut', filtresPaiements.value.date_debut);
        }
        if (filtresPaiements.value.date_fin) {
            params.append('date_fin', filtresPaiements.value.date_fin);
        }
        if (filtresPaiements.value.montant_min) {
            params.append('montant_min', filtresPaiements.value.montant_min);
        }

        // Ajouter le filtre agence_id si l'utilisateur est un caissier
        addAgenceFilter(params);

        // Utiliser la nouvelle API des factures
        const response = await axiosInstance.get('/api/factures/paiements/liste', { params });

        if (response.data.success && response.data.data) {
            pagination.value.paiements = extrairePagination(response.data.pagination);
            paiements.value = response.data.data.map((p: any) => ({
                id: p.id,
                numero_reglement: p.numero,
                client_nom: p.client_nom,
                numero_facture: p.facture_code,
                date_paiement: p.date_paiement,
                montant: parseFloat(p.montant) || 0,
                mode_paiement: p.mode_paiement,
                mode_paiement_id: p.mode_paiement_id,
                reference: p.reference || '-',
                type_paiement: p.type_paiement,
                observations: p.observations || '',
                utilisateur: p.utilisateur,
                numero_cheque: p.numero_cheque,
                banque_emetteur: p.banque_emetteur,
            }));

            // Utiliser les statistiques du backend
            if (response.data.statistiques) {
                const stats = response.data.statistiques;
                statsPaiements.value = {
                    totalPaiements: stats.total_paiements || 0,
                    montantTotal: stats.montant_total || 0,
                    enAttente: 0, // À ajuster si le backend fournit cette info
                    modesPaiement: stats.modes_utilises || 0,
                    totalModesDisponibles: modesPaiement.value.length,
                };
            }
        } else {
            paiements.value = [];
            statsPaiements.value = {
                totalPaiements: 0,
                montantTotal: 0,
                enAttente: 0,
                modesPaiement: 0,
                totalModesDisponibles: 0,
            };
        }
    } catch (error) {
        console.error('Erreur lors du chargement des paiements:', error);
        paiements.value = [];
        statsPaiements.value = {
            totalPaiements: 0,
            montantTotal: 0,
            enAttente: 0,
            modesPaiement: 0,
            totalModesDisponibles: 0,
        };
        pagination.value.paiements = paginationVide();
    } finally {
        chargement.value.paiements = false;
    }
};

const chargerCreancesRecouvrement = async () => {
    chargement.value.recouvrement = true;
    try {
        // Construire les paramètres de filtrage
        const params = new URLSearchParams();
        params.append('page', String(pagination.value.recouvrement.current_page));
        params.append('per_page', '10');

        if (filtresRecouvrement.value.client_id) {
            params.append('client_id', filtresRecouvrement.value.client_id);
        }
        if (filtresRecouvrement.value.jours_retard_min) {
            params.append('jours_retard_min', filtresRecouvrement.value.jours_retard_min);
        }
        if (filtresRecouvrement.value.relances_min) {
            params.append('relances_min', filtresRecouvrement.value.relances_min);
        }
        if (filtresRecouvrement.value.montant_min) {
            params.append('montant_min', filtresRecouvrement.value.montant_min);
        }
        if (filtresRecouvrement.value.montant_max) {
            params.append('montant_max', filtresRecouvrement.value.montant_max);
        }

        // Ajouter le filtre agence_id si l'utilisateur est un caissier
        addAgenceFilter(params);

        // Utiliser la nouvelle API de recouvrement
        const response = await axiosInstance.get('/api/factures/creances/recouvrement', { params });

        if (response.data.success && response.data.data) {
            pagination.value.recouvrement = extrairePagination(response.data.pagination);
            creancesRecouvrement.value = response.data.data.map((creance: any) => ({
                id: creance.id,
                client_id: creance.client_id,
                client_uuid: creance.client_uuid ?? null,
                client_nom: creance.client_nom,
                client_code: creance.client_code,
                numero_facture: creance.numero_facture,
                date_facture: creance.date_facture,
                date_echeance: creance.date_echeance,
                montant: parseFloat(creance.montant_du) || 0,
                montant_du: parseFloat(creance.montant_du) || 0,
                jours_retard: creance.jours_retard || 0,
                niveau_gravite: creance.niveau_gravite || 'normal',
                action_recommandee: creance.action_recommandee || '1ère relance',
                statut_recouvrement: creance.statut_recouvrement || 'en_attente_relance_1',
                nombre_relances: creance.nombre_relances || 0,
                date_derniere_relance: creance.date_derniere_relance,
                facture_id: creance.id,
                source: 'factures', // Créances recouvrement = table Facture uniquement
            }));

            // Utiliser les statistiques du backend
            if (response.data.statistiques) {
                const stats = response.data.statistiques;

                statsRecouvrement.value = {
                    totalCreances: stats.total_recouvrement || 0,
                    montantTotal: stats.montant_total || 0,
                    totalRelances: stats.total_relances || 0,
                    retardMoyen: stats.retard_moyen || 0,
                };
            }

            statsRelances.value = {
                totalRelances: statsRecouvrement.value.totalRelances,
                relancesTraitees: 0,
                relancesLues: 0,
                tauxReponse: 0,
            };
        } else {
            creancesRecouvrement.value = [];
            statsRecouvrement.value = {
                totalCreances: 0,
                montantTotal: 0,
                totalRelances: 0,
                retardMoyen: 0,
            };
        }
    } catch (error) {
        console.error('Erreur lors du chargement des créances en recouvrement:', error);
        creancesRecouvrement.value = [];
        statsRecouvrement.value = {
            totalCreances: 0,
            montantTotal: 0,
            totalRelances: 0,
            retardMoyen: 0,
        };
        statsRelances.value = {
            totalRelances: 0,
            relancesTraitees: 0,
            relancesLues: 0,
            tauxReponse: 0,
        };
        pagination.value.recouvrement = paginationVide();
    } finally {
        chargement.value.recouvrement = false;
    }
};

const chargerModesPaiement = async () => {
    try {
        const response = await axiosInstance.get('/mode-paiements');
        modesPaiement.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des modes de paiement:', error);
    }
};

const chargerAgences = async () => {
    try {
        const response = await axiosInstance.get('/api/agences?all=1');
        agences.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
        agences.value = [];
    }
};

const chargerCaisses = async () => {
    try {
        const response = await axiosInstance.get('/api/caisses/actives');
        caissesActives.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des caisses:', error);
    }
};

const voirDetails = async (echeance: Echeance) => {
    try {
        // Créances suivi_creances → API suivi-creances/historique (montants et paiements de la créance uniquement). Sinon → table factures.
        const isSuiviCreance = (echeance as any).source === 'suivi_creances';
        const suiviCreanceId = (echeance as any).suivi_creance_id;
        const factureId = isSuiviCreance
            ? (echeance.facture_id ?? (echeance as any).original_id)
            : echeance.facture_id || (echeance as any).original_id || echeance.id;

        if (isSuiviCreance && (suiviCreanceId == null || suiviCreanceId === '')) {
            console.error('voirDetails: suivi_creance_id manquant pour cette créance', echeance);
            echeanceSelectionnee.value = { ...echeance };
            historiquePaiements.value = [];
            modalDetails.value = true;
            return;
        }
        if (!isSuiviCreance && (factureId == null || factureId === '')) {
            console.error('voirDetails: facture_id manquant pour cette créance', echeance);
            echeanceSelectionnee.value = { ...echeance };
            historiquePaiements.value = [];
            modalDetails.value = true;
            return;
        }

        let montantRestant: number | null = null;
        let montantInitial = parseFloat(String(echeance.montant_initial)) || parseFloat(String(echeance.montant)) || 0;
        let acompteInitial = parseFloat(String(echeance.acompte_initial)) || 0;
        let pourcentagePaye = parseFloat(String(echeance.pourcentage_paye)) || 0;

        if (echeance.montant_restant !== undefined && echeance.montant_restant !== null) {
            montantRestant = parseFloat(String(echeance.montant_restant));
            if (isNaN(montantRestant)) montantRestant = null;
            else montantRestant = Math.max(0, montantRestant);
            if (isNaN(montantInitial) || montantInitial < 0) montantInitial = parseFloat(String(echeance.montant)) || 0;
            if (isNaN(acompteInitial) || acompteInitial < 0) acompteInitial = 0;
            if (isNaN(pourcentagePaye) || pourcentagePaye < 0) {
                const totalPaye = montantInitial - (montantRestant ?? 0);
                pourcentagePaye = montantInitial > 0 ? (totalPaye / montantInitial) * 100 : 0;
            }
        }

        const baseUrl = isSuiviCreance ? '/api/factures-vente-direct' : '/api/factures';
        let histResponse: any = null;

        if (isSuiviCreance) {
            try {
                histResponse = await axiosInstance.get(`/api/suivi-creances/${suiviCreanceId}/historique`);
                if (histResponse.data?.statistiques) {
                    const stat = histResponse.data.statistiques;
                    montantInitial = parseFloat(String(stat.montant_initial ?? montantInitial)) || montantInitial;
                    montantRestant = stat.montant_restant != null ? Math.max(0, parseFloat(String(stat.montant_restant))) : montantRestant;
                    acompteInitial = parseFloat(String(stat.acompte_initial ?? acompteInitial)) || 0;
                    if (stat.pourcentage_paye != null) pourcentagePaye = parseFloat(String(stat.pourcentage_paye));
                }
            } catch (_) {}
        }

        let facture: any;
        if (isSuiviCreance && histResponse?.data?.facture) {
            facture = histResponse.data.facture;
        } else {
            const response = await axiosInstance.get(`${baseUrl}/${factureId}`);
            facture = response.data;
        }

        if (!facture) {
            echeanceSelectionnee.value = { ...echeance };
            historiquePaiements.value = [];
            modalDetails.value = true;
            return;
        }

        if (!isSuiviCreance) {
            montantInitial = parseFloat(facture.total_ttc ?? facture.montant_ttc) || montantInitial;
            acompteInitial = parseFloat(facture.acompte) || acompteInitial;
        }

        if (montantRestant === null) {
            if (facture.reste_a_payer != null && !isNaN(parseFloat(facture.reste_a_payer))) {
                montantRestant = Math.max(0, parseFloat(facture.reste_a_payer));
            }
            if (montantRestant === null && !isSuiviCreance) {
                const avance = parseFloat(facture.avance) || 0;
                const totalPaye = acompteInitial + avance;
                const avoirsValidesTemp = facture.avoirs_valides || facture.avoirsValides || [];
                const totalAvoirsValidesTemp =
                    avoirsValidesTemp.length > 0
                        ? avoirsValidesTemp.reduce((sum: number, a: any) => sum + (parseFloat(a.montant_ttc) || 0), 0)
                        : parseFloat(facture.avoirs_valides_montant_ttc) || 0;
                montantRestant = Math.max(0, montantInitial - totalPaye - totalAvoirsValidesTemp);
                pourcentagePaye = montantInitial > 0 ? (totalPaye / montantInitial) * 100 : 0;
            }
            if (montantRestant === null && isSuiviCreance && histResponse?.data?.statistiques) {
                const stat = histResponse.data.statistiques;
                montantRestant = Math.max(0, parseFloat(String(stat.reste_a_payer ?? 0)));
                pourcentagePaye = parseFloat(String(stat.pourcentage_paye ?? 0));
            }
            if (montantRestant === null) {
                montantRestant = Math.max(0, montantInitial - acompteInitial);
                pourcentagePaye = montantInitial > 0 ? (acompteInitial / montantInitial) * 100 : 0;
            }
        }

        const avoirsValides = facture.avoirs_valides || facture.avoirsValides || [];
        const totalAvoirsValides =
            avoirsValides.length > 0
                ? avoirsValides.reduce((sum: number, a: any) => sum + (parseFloat(a.montant_ttc) || 0), 0)
                : parseFloat(facture.avoirs_valides_montant_ttc) || 0;

        if (montantRestant === null || isNaN(montantRestant)) {
            const av = parseFloat(facture.avance) || 0;
            montantRestant = Math.max(0, montantInitial - acompteInitial - av - totalAvoirsValides);
        } else {
            montantRestant = Math.max(0, montantRestant);
        }
        if (isNaN(pourcentagePaye) || pourcentagePaye < 0 || pourcentagePaye > 100) {
            const totalPaye = montantInitial - montantRestant;
            pourcentagePaye = montantInitial > 0 ? Math.min(100, Math.max(0, (totalPaye / montantInitial) * 100)) : 0;
        }
        montantInitial = Math.max(0, montantInitial);
        acompteInitial = Math.max(0, acompteInitial);
        pourcentagePaye = Math.min(100, Math.max(0, pourcentagePaye));

        const dateEcheance = facture.date_echeance ?? echeance.date_echeance;
        const dateFacture = facture.date_facture ?? echeance.date_echeance;

        const stat = isSuiviCreance && histResponse?.data?.statistiques ? histResponse.data.statistiques : null;
        const dateDernierPaiementStat =
            stat?.date_dernier_paiement != null
                ? typeof stat.date_dernier_paiement === 'string'
                    ? stat.date_dernier_paiement
                    : ((stat.date_dernier_paiement as any)?.date ?? String(stat.date_dernier_paiement))
                : undefined;
        const joursRetardStat = stat?.jours_retard != null ? Number(stat.jours_retard) : undefined;

        echeanceSelectionnee.value = {
            ...echeance,
            id: facture.id,
            client_nom: facture.client?.nom || facture.acheteur || echeance.client_nom,
            client_code: facture.client?.code || echeance.client_code,
            delai_echeance: facture.client?.delai_echeance ?? echeance.delai_echeance,
            numero_facture: facture.code_facture || echeance.numero_facture,
            date_echeance: dateEcheance,
            date_creation: dateFacture,
            montant: montantRestant,
            montant_initial: montantInitial,
            acompte_initial: acompteInitial,
            montant_restant: montantRestant,
            pourcentage_paye: pourcentagePaye,
            statut: echeance.statut,
            client: facture.client || echeance.client,
            avoirs_valides: avoirsValides,
            total_avoirs_valides: totalAvoirsValides,
            facture,
            date_dernier_paiement: dateDernierPaiementStat ?? echeance.date_dernier_paiement,
            jours_retard: joursRetardStat ?? echeance.jours_retard,
            jours_restants: joursRetardStat != null && joursRetardStat > 0 ? 0 : (echeance.jours_restants ?? 0),
        };
        if (isSuiviCreance && histResponse?.data?.creance) {
            creanceDetaillee.value = histResponse.data.creance;
        } else {
            creanceDetaillee.value = null;
        }

        if (isSuiviCreance && histResponse != null && Array.isArray(histResponse.data?.historique)) {
            historiquePaiements.value = histResponse.data.historique;
        } else {
            try {
                const hist = histResponse ?? (await axiosInstance.get(`${baseUrl}/${factureId}/historique-paiements`));
                if (hist?.data?.success && Array.isArray(hist.data.historique)) {
                    historiquePaiements.value = hist.data.historique;
                } else {
                    historiquePaiements.value = [];
                }
            } catch (histError) {
                console.error("Erreur lors du chargement de l'historique:", histError);
                historiquePaiements.value = [];
            }
        }
        // Compléter "Dernier Paiement" depuis l'historique si pas déjà défini par les stats
        const histArr = historiquePaiements.value;
        if (histArr.length > 0) {
            const last = histArr[histArr.length - 1] as { date_paiement?: string; date?: string };
            const lastDate = last.date_paiement ?? last.date;
            if (lastDate && !echeanceSelectionnee.value.date_dernier_paiement) {
                echeanceSelectionnee.value = { ...echeanceSelectionnee.value, date_dernier_paiement: lastDate };
            }
        }
        // Si aucun paiement enregistré (ou uniquement encaissements caisse) mais la progression affiche soldé, forcer l'affichage
        const sel = echeanceSelectionnee.value;
        const restant = parseFloat(String(sel.montant_restant ?? '')) || 0;
        const pct = parseFloat(String(sel.pourcentage_paye ?? '')) || 0;
        const initial = parseFloat(String(sel.montant_initial ?? '')) || 0;
        const acompte = parseFloat(String(sel.acompte_initial ?? '')) || 0;
        const aucunPaiementReel =
            historiquePaiements.value.length === 0 || historiquePaiements.value.every((h: any) => h.type === 'encaissement_caisse');
        if (aucunPaiementReel && initial > 0 && (restant <= 0 || pct >= 99.5)) {
            const restantCorrige = Math.max(0, initial - acompte);
            echeanceSelectionnee.value = {
                ...echeanceSelectionnee.value,
                montant_restant: restantCorrige,
                pourcentage_paye: initial > 0 ? (acompte / initial) * 100 : 0,
                montant: restantCorrige,
            };
        }
        modalDetails.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        echeanceSelectionnee.value = { ...echeance };
        historiquePaiements.value = [];
        modalDetails.value = true;
    }
};

const modifierEcheance = async (echeance: Echeance) => {
    const nouvelleDate = prompt("Nouvelle date d'échéance (YYYY-MM-DD):", echeance.date_echeance?.split('T')[0]);
    if (nouvelleDate && /^\d{4}-\d{2}-\d{2}$/.test(nouvelleDate)) {
        try {
            // Utiliser facture_id pour les appels API (l'ID peut être un composite)
            const factureId = echeance.facture_id || (echeance as any).original_id || echeance.id;
            await axiosInstance.put(`/echeances/${factureId}/modifier`, {
                date_echeance: nouvelleDate,
            });
            rechargerDonnees();
        } catch (error) {
            console.error('Erreur lors de la modification:', error);
        }
    }
};

const enregistrerPaiement = (echeance: Echeance) => {
    // Calculer le reste à payer (montant - acompte - paiements existants)
    const resteAPayer = parseFloat((echeance.montant || 0).toFixed(2)); // Arrondir à 2 décimales

    // Déterminer l'ID numérique correct à utiliser (SuiviCreance id pour créance manuelle, Facture id sinon)
    const source = (echeance as any).source ?? null;
    const suiviCreanceId = (echeance as any).suivi_creance_id ?? null;
    let creanceId: number;
    if (typeof echeance.id === 'string') {
        if (echeance.id.startsWith('suivi_')) {
            creanceId = parseInt(echeance.id.replace('suivi_', ''), 10) || (suiviCreanceId ?? 0);
        } else if (echeance.id.startsWith('facture_')) {
            creanceId = parseInt(echeance.id.replace('facture_', ''), 10) || (echeance.original_id ?? 0);
        } else {
            creanceId = parseInt(echeance.id, 10) || (echeance.original_id ?? 0);
        }
    } else {
        creanceId = (echeance as any).original_id ?? echeance.id;
    }
    const idPourApi = source === 'suivi_creances' && suiviCreanceId != null ? suiviCreanceId : creanceId;
    // Distinguer les 3 types : créance manuelle (SuiviCreance), FVD/alertes (FactureVenteDirect), créance convertie (Facture)
    const typeCreance = source === 'suivi_creances' ? 'suivi_creance' : source === 'factures' ? 'facture' : 'facture_vente_direct';

    paiement.value = {
        creance_id: idPourApi,
        suivi_creance_id: source === 'suivi_creances' ? suiviCreanceId : null,
        source,
        type_creance: typeCreance,
        montant: resteAPayer,
        mode_paiement: '',
        date_paiement: new Date().toISOString().split('T')[0],
        reference: '',
        observations: '',
        reste_a_payer: resteAPayer,
        client_nom: echeance.client_nom,
        numero_facture: echeance.numero_facture,
        montant_total: echeance.montant_initial || echeance.montant,
        type_paiement: 'paiement_partiel',
        numero_cheque: '',
        banque_emetteur: '',
        mode_paiement_selectionne: null,
        valide_par: null,
        date_validation: '',
        validation_automatique: false,
        caisse_id: null,
    };

    // Forcer la réactivité en utilisant nextTick
    nextTick(() => {
        modalPaiement.value = true;
    });
};

const onModePaiementChange = () => {
    if (paiement.value.mode_paiement) {
        const modeId = parseInt(paiement.value.mode_paiement);
        paiement.value.mode_paiement_selectionne = modesPaiement.value.find((mode) => mode.id === modeId);
    } else {
        paiement.value.mode_paiement_selectionne = null;
    }
};

// Fonction helper pour formater les erreurs de manière complète
const formaterErreur = (error: any): string => {
    let message = 'Erreur inconnue';
    let details = '';

    // Erreur de réponse HTTP (erreur serveur)
    if (error.response) {
        const data = error.response.data;
        const status = error.response.status;

        // Gestion spéciale des erreurs CSRF (419)
        if (status === 419) {
            message = 'Session expirée ou token CSRF invalide';
            details = '\n\nVotre session a peut-être expiré. Le système va tenter de rafraîchir automatiquement votre session.';
            details += '\n\nSi le problème persiste, veuillez recharger la page.';
            return `❌ ${message}${details}`;
        }

        // Message principal
        if (data.message) {
            message = data.message;
        } else if (data.error) {
            message = data.error;
        } else {
            message = `Erreur HTTP ${status}`;
        }

        // Détails des erreurs de validation
        if (data.errors && typeof data.errors === 'object') {
            details = '\n\n❌ Erreurs de validation:\n';
            Object.keys(data.errors).forEach((key) => {
                const fieldErrors = Array.isArray(data.errors[key]) ? data.errors[key] : [data.errors[key]];
                details += `\n• ${key}: ${fieldErrors.join(', ')}`;
            });
        }

        // Ajouter le code de statut HTTP
        if (status) {
            details += `\n\nCode HTTP: ${status}`;
        }
    }
    // Erreur réseau (pas de réponse du serveur)
    else if (error.request) {
        message = 'Erreur de connexion au serveur';
        details = '\n\nVérifiez votre connexion internet et réessayez.';
    }
    // Erreur JavaScript
    else if (error.message) {
        message = error.message;
    } else if (typeof error === 'string') {
        message = error;
    }

    return `❌ ${message}${details}`;
};

const confirmerPaiement = async () => {
    try {
        // Validation côté client
        if (!paiement.value.mode_paiement) {
            alert('Veuillez sélectionner un mode de paiement');
            return;
        }

        // S'assurer que mode_paiement_selectionne est défini
        if (!paiement.value.mode_paiement_selectionne) {
            const modeId = parseInt(paiement.value.mode_paiement);
            paiement.value.mode_paiement_selectionne = modesPaiement.value.find((mode) => mode.id === modeId);
            if (!paiement.value.mode_paiement_selectionne) {
                alert('Erreur: Mode de paiement introuvable. Veuillez réessayer.');
                return;
            }
        }

        if (!paiement.value.montant || paiement.value.montant <= 0) {
            alert('Veuillez saisir un montant valide (minimum 0.01 FCFA)');
            return;
        }

        // Vérifier que le montant ne dépasse pas le reste à payer (avec tolérance pour arrondis)
        const ecartMaximal = 0.5;
        if (paiement.value.montant > paiement.value.reste_a_payer + ecartMaximal) {
            alert(`Le montant dépasse le reste à payer (${formatMontant(paiement.value.reste_a_payer)})`);
            return;
        }

        // Si le montant dépasse légèrement à cause des arrondis, l'ajuster au reste exact
        if (paiement.value.montant > paiement.value.reste_a_payer && paiement.value.montant <= paiement.value.reste_a_payer + ecartMaximal) {
            paiement.value.montant = parseFloat(paiement.value.reste_a_payer.toFixed(2));
        }

        if (!paiement.value.date_paiement) {
            alert('Veuillez saisir une date de paiement');
            return;
        }

        // Validation du champ référence (obligatoire pour tous les modes de paiement)
        if (!paiement.value.reference || paiement.value.reference.trim() === '') {
            alert('Le champ référence est obligatoire pour tous les modes de paiement');
            return;
        }

        // Validation spécifique selon le mode de paiement
        const modePaiement = paiement.value.mode_paiement_selectionne;
        if (modePaiement) {
            const libelle = modePaiement.libelle.toLowerCase();

            // Validation pour Chèque (numéro et banque émettrice)
            if (libelle.includes('chèque')) {
                if (!paiement.value.numero_cheque || paiement.value.numero_cheque.trim() === '') {
                    alert('Le numéro de chèque est obligatoire pour un paiement par chèque');
                    return;
                }
                if (!paiement.value.banque_emetteur || paiement.value.banque_emetteur.trim() === '') {
                    alert('La banque émettrice est obligatoire pour un paiement par chèque');
                    return;
                }
            }
        }

        // Validation de la caisse (obligatoire)
        if (!paiement.value.caisse_id) {
            alert('Veuillez sélectionner une caisse pour enregistrer le paiement');
            return;
        }

        // Ouvrir la modal de confirmation
        modalConfirmationPaiement.value = true;
    } catch (error: any) {
        const errorMessage = formaterErreur(error);
        alert(errorMessage);
    }
};

const enregistrerPaiementConfirme = async () => {
    try {
        // Validation finale avant envoi
        if (!paiement.value.caisse_id) {
            alert('Erreur: Veuillez sélectionner une caisse');
            return;
        }

        enregistrementPaiementEnCours.value = true;

        const selectedModePaiement = modesPaiement.value?.find((m: any) => String(m?.id) === String(paiement.value.mode_paiement));
        const selectedCaisse = caissesActives.value?.find((c: any) => String(c?.id) === String(paiement.value.caisse_id));
        const payload: Record<string, unknown> = {
            facture_id: paiement.value.creance_id,
            facture_uuid: (paiement.value as any).creance_uuid ?? (paiement.value as any).facture_uuid ?? null,
            type_creance: paiement.value.type_creance ?? undefined,
            montant: paiement.value.montant,
            mode_paiement_id: paiement.value.mode_paiement,
            mode_paiement_uuid: selectedModePaiement?.uuid ?? null,
            date_paiement: paiement.value.date_paiement,
            reference: paiement.value.reference,
            observations: paiement.value.observations,
            numero_cheque: paiement.value.numero_cheque,
            banque_emetteur: paiement.value.banque_emetteur,
            caisse_id: paiement.value.caisse_id,
            caisse_uuid: selectedCaisse?.uuid ?? null,
        };
        // Envoyer le code facture pour validation côté backend (évite enregistrement sur mauvaise créance)
        if (paiement.value.numero_facture?.trim()) {
            payload.code_facture = paiement.value.numero_facture.trim();
        }

        await axiosInstance.post('/api/factures/creances/paiement', payload);

        // Fermer les modals
        modalConfirmationPaiement.value = false;
        modalPaiement.value = false;

        // Réinitialiser le formulaire
        paiement.value = {
            creance_id: null,
            suivi_creance_id: null,
            source: null,
            type_creance: null,
            montant: 0,
            mode_paiement: '',
            date_paiement: '',
            reference: '',
            observations: '',
            reste_a_payer: 0,
            client_nom: '',
            numero_facture: '',
            montant_total: 0,
            type_paiement: 'paiement_partiel',
            numero_cheque: '',
            banque_emetteur: '',
            mode_paiement_selectionne: null,
            valide_par: null,
            date_validation: '',
            validation_automatique: false,
            caisse_id: null,
        };

        // Recharger les données des créances et des caisses pour mettre à jour les soldes
        await Promise.all([rechargerDonnees(), chargerCaisses()]);

        // Afficher un message de succès
        alert('✅ Paiement enregistré avec succès !');
    } catch (error: any) {
        modalConfirmationPaiement.value = false; // Fermer la modal de confirmation en cas d'erreur
        const errorMessage = formaterErreur(error);
        alert(errorMessage);
    } finally {
        enregistrementPaiementEnCours.value = false;
    }
};

const fermerModalPaiement = () => {
    modalPaiement.value = false;

    // Réinitialiser le formulaire
    paiement.value = {
        creance_id: null,
        suivi_creance_id: null,
        source: null,
        type_creance: null,
        montant: 0,
        mode_paiement: '',
        date_paiement: '',
        reference: '',
        observations: '',
        reste_a_payer: 0,
        client_nom: '',
        numero_facture: '',
        montant_total: 0,
        type_paiement: 'paiement_partiel',
        numero_cheque: '',
        banque_emetteur: '',
        mode_paiement_selectionne: null,
        valide_par: null,
        date_validation: '',
        validation_automatique: false,
        caisse_id: null,
    };
};

// Fonction pour appliquer les filtres
const appliquerFiltres = () => {
    rechargerDonnees();
};

// Debounce pour les suggestions
let suggestionFactureTimer: any = null;
let suggestionClientTimer: any = null;

// Fonction pour suggérer des factures lors de la saisie
const suggererFactures = async () => {
    // Si le champ est vide, cacher les suggestions
    if (!filtres.value.code_facture || filtres.value.code_facture.trim() === '') {
        facturesSuggestions.value = [];
        showFactureSuggestions.value = false;
        return;
    }

    // Debounce de 200ms pour une réactivité rapide
    if (suggestionFactureTimer) clearTimeout(suggestionFactureTimer);

    suggestionFactureTimer = setTimeout(async () => {
        if (filtres.value.code_facture && filtres.value.code_facture.length >= 1) {
            loadingSuggestionsFacture.value = true;
            try {
                const params: any = {
                    code_facture: filtres.value.code_facture,
                    per_page: 10,
                };
                // Ajouter le filtre agence_id si l'utilisateur est un caissier (mais pas superviseur)
                if (isCurrentUserCaissier.value && currentCaissierAgenceId.value && !isSuperviseurCaissier.value && !isSuperAdmin.value) {
                    params.agence_id = currentCaissierAgenceId.value;
                }
                const response = await axiosInstance.get('/api/factures/creances/liste', {
                    params,
                });

                if (response.data.success && response.data.data) {
                    facturesSuggestions.value = response.data.data.slice(0, 10).map((c: any) => ({
                        id: c.id,
                        code_facture: c.numero_facture,
                        client_nom: c.client_nom,
                        montant: c.reste_a_payer,
                        date_echeance: c.date_echeance,
                    }));
                } else {
                    facturesSuggestions.value = [];
                }
                showFactureSuggestions.value = filtres.value.code_facture.length >= 1;
            } catch (error) {
                console.error('Erreur lors de la suggestion:', error);
                facturesSuggestions.value = [];
            } finally {
                loadingSuggestionsFacture.value = false;
            }
        }
    }, 200);
};

// Fonction pour suggérer des clients lors de la saisie
const suggererClients = async () => {
    // Si le champ est vide, cacher les suggestions
    if (!filtres.value.client_nom || filtres.value.client_nom.trim() === '') {
        clientsSuggestions.value = [];
        showClientSuggestions.value = false;
        return;
    }

    // Debounce de 200ms
    if (suggestionClientTimer) clearTimeout(suggestionClientTimer);

    suggestionClientTimer = setTimeout(async () => {
        try {
            if (filtres.value.client_nom && filtres.value.client_nom.length >= 1) {
                // Filtrer les clients localement
                const recherche = filtres.value.client_nom.toLowerCase();
                clientsSuggestions.value = clients.value
                    .filter((c) => c.nom.toLowerCase().includes(recherche) || c.code.toLowerCase().includes(recherche))
                    .slice(0, 10);
                showClientSuggestions.value = clientsSuggestions.value.length > 0;
            }
        } catch (error) {
            console.error('Erreur lors de la suggestion:', error);
            clientsSuggestions.value = [];
            showClientSuggestions.value = false;
        }
    }, 200);
};

// Fonction pour sélectionner une facture depuis les suggestions
const selectionnerFacture = (facture: any) => {
    filtres.value.code_facture = facture.code_facture;
    showFactureSuggestions.value = false;
};

// Fonction pour sélectionner un client depuis les suggestions
const selectionnerClient = (client: any) => {
    filtres.value.client_nom = client.nom;
    filtres.value.client_id = client.id;
    showClientSuggestions.value = false;
};

// Fonction pour afficher tous les clients au focus
const afficherTousClients = () => {
    clientsSuggestions.value = clients.value.slice(0, 10);
    showClientSuggestions.value = true;
};

// Fonction pour voir les créances d'un client
const voirCreancesClient = async (client: any) => {
    try {
        clientSelectionne.value = client;

        // Charger les créances du client
        const paramsClient: any = {
            client_id: client.id,
            client_uuid: null,
            per_page: 50,
        };
        // Ajouter le filtre agence_id si l'utilisateur est un caissier (mais pas superviseur)
        if (isCurrentUserCaissier.value && currentCaissierAgenceId.value && !isSuperviseurCaissier.value && !isSuperAdmin.value) {
            paramsClient.agence_id = currentCaissierAgenceId.value;
        }
        const response = await axiosInstance.get('/api/factures/creances/liste', {
            params: paramsClient,
        });

        if (response.data.success && response.data.data) {
            creancesClientSelectionnees.value = response.data.data;
        } else {
            creancesClientSelectionnees.value = [];
        }

        modalCreancesClient.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des créances du client:', error);
        alert('Erreur lors du chargement des créances');
    }
};

// Fonction pour fermer le modal des créances client
const fermerModalCreancesClient = () => {
    modalCreancesClient.value = false;
    clientSelectionne.value = null;
    creancesClientSelectionnees.value = [];
};

// Fonctions pour réinitialiser les filtres
const reinitialiserFiltresEcheances = () => {
    filtres.value = {
        code_facture: '',
        client_id: '',
        client_uuid: null,
        client_nom: '',
        agence_id: '',
        agence_uuid: null,
        statut: '',
        type_creance: '',
        date_debut: '',
        date_fin: '',
        montant_min: '',
        montant_max: '',
    };
    facturesSuggestions.value = [];
    clientsSuggestions.value = [];
    showFactureSuggestions.value = false;
    showClientSuggestions.value = false;
    reinitialiserPage('echeances');
    rechargerDonnees();
};

const reinitialiserFiltresClients = () => {
    filtresClients.value = {
        type_client: '',
        delai_min: '',
        delai_max: '',
        montant_min: '',
    };
    chargerClientsListe();
};

const reinitialiserFiltresPaiements = () => {
    filtresPaiements.value = {
        client: '',
        numeroReglement: '',
        mode_paiement: '',
        date_debut: '',
        date_fin: '',
        montant_min: '',
    };
    chargerPaiements();
};

const reinitialiserFiltresRecouvrement = () => {
    filtresRecouvrement.value = {
        client_id: '',
        client_uuid: null,
        jours_retard_min: '',
        relances_min: '',
        montant_min: '',
        montant_max: '',
    };
    chargerCreancesRecouvrement();
};

const reinitialiserFiltresSoldees = () => {
    filtresSoldees.value = {
        client_id: '',
        client_uuid: null,
        date_debut: '',
        date_fin: '',
        montant_min: '',
        montant_max: '',
    };
    chargerCreancesSoldees();
};

const exporterDonnees = () => {
    noteExport.value = '';
    showNoteExportModal.value = true;
};

const exporterSansNote = () => {
    showNoteExportModal.value = false;
    genererPDFExport();
};

const exporterAvecNote = () => {
    showNoteExportModal.value = false;
    genererPDFExport(noteExport.value);
};

const fermerModalExport = () => {
    showNoteExportModal.value = false;
    noteExport.value = '';
};

const appliquerFormatageExport = (type: string) => {
    if (!textareaExport.value) return;

    const start = textareaExport.value.selectionStart;
    const end = textareaExport.value.selectionEnd;
    const selectedText = noteExport.value.substring(start, end);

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

    noteExport.value = noteExport.value.substring(0, start) + formattedText + noteExport.value.substring(end);

    // Repositionner le curseur après le texte formaté
    setTimeout(() => {
        if (textareaExport.value) {
            textareaExport.value.focus();
            textareaExport.value.setSelectionRange(start + formattedText.length, start + formattedText.length);
        }
    }, 0);
};

const insererSautDeLigneExport = () => {
    if (!textareaExport.value) return;

    const start = textareaExport.value.selectionStart;
    noteExport.value = noteExport.value.substring(0, start) + '<br>' + noteExport.value.substring(start);

    // Repositionner le curseur après le saut de ligne
    setTimeout(() => {
        if (textareaExport.value) {
            textareaExport.value.focus();
            textareaExport.value.setSelectionRange(start + 4, start + 4);
        }
    }, 0);
};

const genererPDFExport = (note: string | null = null) => {
    const params = new URLSearchParams();

    // Construire les paramètres avec les filtres actifs
    if (filtres.value.code_facture) params.append('code_facture', filtres.value.code_facture);
    if (filtres.value.client_id) params.append('client_id', filtres.value.client_id);
    if (filtres.value.client_nom) params.append('client_nom', filtres.value.client_nom);
    if (filtres.value.statut) params.append('statut', filtres.value.statut);
    if (filtres.value.date_debut) params.append('date_debut', filtres.value.date_debut);
    if (filtres.value.date_fin) params.append('date_fin', filtres.value.date_fin);
    if (filtres.value.montant_min) params.append('montant_min', filtres.value.montant_min);
    if (filtres.value.montant_max) params.append('montant_max', filtres.value.montant_max);

    // Ajouter le filtre agence_id si l'utilisateur est un caissier
    addAgenceFilter(params);

    if (note) {
        params.append('note', note);
    }

    window.open(getDownloadUrl(`/api/factures/creances/liste/pdf?${params.toString()}`), '_blank');
};

// Utilitaires
const formatNombre = (valeur: number | string | null | undefined, maximumFractionDigits = 0) => {
    const nombre = Number(valeur);
    if (!Number.isFinite(nombre)) return '0';

    return new Intl.NumberFormat('fr-FR', {
        useGrouping: true,
        minimumFractionDigits: 0,
        maximumFractionDigits,
    })
        .format(nombre)
        .replace(/\u202f/g, ' ');
};

const formatMontant = (montant: number | string | null | undefined) => {
    const nombre = Number(montant);
    if (!Number.isFinite(nombre)) return '0 F CFA';

    // Conserver les décimales utiles et afficher explicitement les milliers avec des espaces.
    const montantArrondi = Math.round(nombre * 100) / 100;
    const montantFormate = formatNombre(montantArrondi, montantArrondi % 1 === 0 ? 0 : 2);

    return `${montantFormate} F CFA`;
};

const formatDate = (date: string | undefined | Date | Record<string, unknown>) => {
    if (date == null) return 'N/A';
    try {
        let toFormat: Date;
        if (date instanceof Date) {
            toFormat = date;
        } else if (typeof date === 'object' && date !== null && 'date' in date && typeof (date as { date: string }).date === 'string') {
            toFormat = new Date((date as { date: string }).date);
        } else if (typeof date === 'string') {
            // Accepter dd/mm/yyyy ou dd-mm-yyyy (retour API FVD)
            const dmy = date.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
            if (dmy) {
                const [, d, m, y] = dmy;
                toFormat = new Date(Number(y), Number(m) - 1, Number(d));
            } else {
                toFormat = new Date(date);
            }
        } else {
            return 'N/A';
        }
        if (Number.isNaN(toFormat.getTime())) return 'N/A';
        return toFormat.toLocaleDateString('fr-FR');
    } catch {
        return 'N/A';
    }
};

const getJoursRestantsClass = (jours: number) => {
    if (jours <= 0) return 'text-red-600 font-bold';
    if (jours <= 7) return 'text-orange-600 font-medium';
    if (jours <= 15) return 'text-yellow-600';
    return 'text-green-600';
};

const getJoursRetardClass = (jours: number) => {
    if (jours > 30) return 'text-red-600 font-bold';
    if (jours > 15) return 'text-orange-600 font-medium';
    if (jours > 0) return 'text-yellow-600';
    return 'text-slate-600';
};

const getTauxRemboursementClass = (taux: number) => {
    if (taux >= 100) return 'text-green-600';
    if (taux >= 75) return 'text-blue-600';
    if (taux >= 50) return 'text-yellow-600';
    if (taux >= 25) return 'text-orange-600';
    return 'text-red-600';
};

const getTauxRemboursementBarClass = (taux: number) => {
    if (taux >= 100) return 'bg-green-500';
    if (taux >= 75) return 'bg-blue-500';
    if (taux >= 50) return 'bg-yellow-500';
    if (taux >= 25) return 'bg-orange-500';
    return 'bg-red-500';
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'en_cours':
            return 'bg-blue-100 text-blue-800';
        case 'a_venir':
            return 'bg-green-100 text-green-800';
        case 'en_retard':
            return 'bg-red-100 text-red-800';
        case 'recouvrement':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-slate-100 text-slate-800';
    }
};

// Fonction pour télécharger le reçu de paiement
const telechargerRecuPaiement = async (paiement: any) => {
    try {
        // Vérifier si le paiement a un ID
        if (!paiement.id) {
            console.error("Le paiement n'a pas d'ID");
            if (window.$toast) {
                window.$toast.error('Impossible de télécharger le reçu : paiement invalide');
            }
            return;
        }

        const idStr = String(paiement.id);
        // Reçu d'acompte (créance manuelle) : id au format "acompte-{factureId}"
        if (idStr.indexOf('acompte-') === 0) {
            const factureId = idStr.replace(/^acompte-/, '');
            window.open(getDownloadUrl(`/api/suivi-creances/recu-acompte/${factureId}/pdf`), '_blank');
        } else {
            // Reçu de paiement classique
            window.open(getDownloadUrl(`/api/paiements/${paiement.id}/recu/pdf`), '_blank');
        }

        if (window.$toast) {
            window.$toast.success('Téléchargement du reçu...');
        }
    } catch (error) {
        console.error('Erreur lors du téléchargement du reçu:', error);
        if (window.$toast) {
            window.$toast.error('Erreur lors du téléchargement du reçu');
        }
    }
};

const getStatutLabel = (statut: string) => {
    if (!statut) return 'Non défini';

    switch (statut.toLowerCase()) {
        case 'en_cours':
        case 'en cours':
            return 'En cours';
        case 'a_venir':
        case 'a venir':
        case 'à venir':
            return 'À venir';
        case 'en_retard':
        case 'en retard':
            return 'En retard';
        case 'recouvrement':
            return 'Recouvrement';
        case 'valide':
        case 'validé':
            return 'Validé';
        case 'en_attente':
        case 'en attente':
            return 'En attente';
        case 'solde':
        case 'soldé':
            return 'Soldé';
        case 'actif':
            return 'Actif';
        case 'inactif':
            return 'Inactif';
        default:
            return statut.charAt(0).toUpperCase() + statut.slice(1).toLowerCase();
    }
};

const getTypeClientClass = (type: string) => {
    switch (type) {
        case 'particulier':
            return 'bg-blue-100 text-blue-800';
        case 'entreprise':
            return 'bg-green-100 text-green-800';
        case 'gouvernement':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-slate-100 text-slate-800';
    }
};

const getTypeClientLabel = (type: string) => {
    switch (type) {
        case 'particulier':
            return 'Particulier';
        case 'entreprise':
            return 'Entreprise';
        case 'gouvernement':
            return 'Gouvernement';
        default:
            return 'Autre';
    }
};

const getDelaiEcheanceClass = (delai: number) => {
    if (delai <= 7) return 'text-green-600';
    if (delai <= 30) return 'text-blue-600';
    if (delai <= 60) return 'text-yellow-600';
    return 'text-red-600';
};

// Méthodes pour les alertes
const actualiserAlertes = async () => {
    try {
        const params = new URLSearchParams();
        // Ajouter le filtre agence_id si l'utilisateur est un caissier (mais pas superviseur)
        addAgenceFilter(params);
        const url = params.toString() ? `/echeances/alertes?${params.toString()}` : '/echeances/alertes';
        const response = await axiosInstance.get(url);
        alertes.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des alertes:', error);
    }
};

const getAlerteClass = (type: string) => {
    switch (type) {
        case 'echeance_proche':
            return 'bg-yellow-100 text-yellow-800';
        case 'relance':
            return 'bg-orange-100 text-orange-800';
        case 'recouvrement':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-slate-100 text-slate-800';
    }
};

const getAlerteLabel = (type: string) => {
    switch (type) {
        case 'echeance_proche':
            return 'Échéance proche';
        case 'relance':
            return 'Relance';
        case 'recouvrement':
            return 'Recouvrement';
        default:
            return 'Alerte';
    }
};

const getJoursClass = (jours: number) => {
    if (jours > 30) return 'text-red-600 font-bold';
    if (jours > 15) return 'text-orange-600 font-medium';
    if (jours > 0) return 'text-yellow-600';
    return 'text-green-600';
};

const voirDetailsAlerte = (alerte: any) => {
    echeanceSelectionnee.value = { ...alerte };
    modalDetails.value = true;
};

// Fonction pour obtenir l'icône du mode de paiement
const getModePaiementIcon = (libelle: string) => {
    const libelleLower = libelle.toLowerCase();
    if (libelleLower.includes('chèque')) return '🏦';
    if (libelleLower.includes('virement')) return '💳';
    if (libelleLower.includes('carte')) return '💳';
    if (libelleLower.includes('mobile') || libelleLower.includes('money')) return '📱';
    if (libelleLower.includes('espèces')) return '💵';
    return '💰';
};

// Méthodes pour les paiements
const getModePaiementClass = (mode: string) => {
    const classes: Record<string, string> = {
        especes: 'bg-green-100 text-green-800',
        cheque: 'bg-blue-100 text-blue-800',
        virement: 'bg-purple-100 text-purple-800',
        carte: 'bg-orange-100 text-orange-800',
        traite: 'bg-yellow-100 text-yellow-800',
    };
    return classes[mode] || 'bg-slate-100 text-slate-800';
};

const getModePaiementLabel = (mode: string) => {
    const labels: Record<string, string> = {
        especes: 'Espèces',
        cheque: 'Chèque',
        virement: 'Virement',
        carte: 'Carte bancaire',
        traite: 'Traite',
    };
    return labels[mode] || mode;
};

const voirDetailsPaiement = async (paiement: Paiement) => {
    try {
        // Ne charger que le paiement demandé au lieu de parcourir toute la liste
        const params = new URLSearchParams();
        addAgenceFilter(params);
        params.append('id', String(paiement.id));
        params.append('per_page', '1');
        const response = await axiosInstance.get('/api/factures/paiements/liste', { params });

        if (response.data.success && response.data.data) {
            // Trouver le paiement spécifique
            const paiementDetaille = response.data.data.find((p: any) => p.id === paiement.id);

            if (paiementDetaille) {
                paiementSelectionne.value = paiementDetaille;
                modalRecuPaiement.value = true;
            } else {
                // Fallback: utiliser les données actuelles
                paiementSelectionne.value = paiement;
                modalRecuPaiement.value = true;
            }
        } else {
            // Fallback: utiliser les données actuelles
            paiementSelectionne.value = paiement;
            modalRecuPaiement.value = true;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des détails du paiement:', error);
        // En cas d'erreur, utiliser les données disponibles
        paiementSelectionne.value = paiement;
        modalRecuPaiement.value = true;
    }
};

const voirDetailsPaiementOld = async (paiement: Paiement) => {
    try {
        // Essayer de récupérer les détails complets depuis l'API suivi-creances
        try {
            const response = await axiosInstance.get(`/api/factures/${paiement.id}`);

            if (response.data.success && response.data.suivi_creance) {
                const suiviCreance = response.data.suivi_creance;
                const facture = suiviCreance.facture || {};
                const client = suiviCreance.client || {};

                // Extraire les informations financières complètes
                const montantInitial = parseFloat(suiviCreance.montant_initial) || parseFloat(suiviCreance.montant) || paiement.montant;
                const acompteInitial = parseFloat(suiviCreance.acompte_initial) || 0;
                const montantRestant = parseFloat(suiviCreance.montant_restant) || montantInitial - acompteInitial;
                const pourcentagePaye = montantInitial > 0 ? (acompteInitial / montantInitial) * 100 : 0;

                // Créer l'objet échéance avec les données complètes de l'API (ne jamais utiliser paiement.id comme facture_id)
                const factureId = facture?.id ?? suiviCreance.facture_id ?? undefined;
                echeanceSelectionnee.value = {
                    id: factureId ?? paiement.id,
                    client_nom: client.nom || paiement.client_nom || 'N/A',
                    client_code: client.code || 'N/A',
                    numero_facture: facture.code_facture || paiement.numero_facture || 'N/A',
                    date_echeance: facture.date_echeance || paiement.date_paiement,
                    date_creation: facture.date_facture || facture.date_creation || paiement.date_paiement,
                    montant: montantRestant || paiement.montant,
                    montant_initial: montantInitial,
                    acompte_initial: acompteInitial,
                    montant_restant: montantRestant,
                    pourcentage_paye: pourcentagePaye,
                    statut: suiviCreance.statut_suivi || paiement.statut || 'valide',
                    facture_id: factureId,
                    // Relations
                    client: client,
                    facture: suiviCreance.facture,
                } as Echeance;
            } else {
                throw new Error('Aucune donnée suivi_creance disponible');
            }
        } catch (apiError) {
            console.error('Erreur API:', apiError);

            // Fallback: essayer de récupérer depuis la liste complète des suivi_creances
            try {
                const paramsFallback = new URLSearchParams();
                addAgenceFilter(paramsFallback);
                const urlFallback = paramsFallback.toString()
                    ? `/api/factures/creances/liste?${paramsFallback.toString()}`
                    : '/api/factures/creances/liste';
                const suiviCreancesResponse = await axiosInstance.get(urlFallback);

                if (suiviCreancesResponse.data.success && suiviCreancesResponse.data.data) {
                    // Chercher le suivi_creance correspondant par facture ou client
                    const suiviCreance = suiviCreancesResponse.data.data.find((sc: any) => {
                        // Essayer de matcher par facture.code_facture ou client.nom
                        const factureMatch = sc.facture?.code_facture === paiement.numero_facture;
                        const clientMatch = sc.client?.nom === paiement.client_nom;
                        return factureMatch || clientMatch;
                    });

                    if (suiviCreance) {
                        // Utiliser les vraies données du suivi_creance trouvé
                        const montantInitial = parseFloat(suiviCreance.montant_initial) || 0;
                        const acompteInitial = parseFloat(suiviCreance.acompte_initial) || 0;
                        const montantRestant = parseFloat(suiviCreance.montant_restant) || 0;
                        const pourcentagePaye = parseFloat(suiviCreance.pourcentage_paye) || 0;

                        // Ne jamais utiliser paiement.id comme facture_id
                        const factureIdList = suiviCreance.facture?.id ?? suiviCreance.facture_id ?? undefined;
                        echeanceSelectionnee.value = {
                            id: factureIdList ?? paiement.id,
                            client_nom: suiviCreance.client?.nom || paiement.client_nom || 'N/A',
                            client_code: suiviCreance.client?.code || 'N/A',
                            numero_facture: suiviCreance.facture?.code_facture || paiement.numero_facture || 'N/A',
                            date_echeance: suiviCreance.facture?.date_echeance || paiement.date_paiement,
                            date_creation: suiviCreance.facture?.date_facture || paiement.date_paiement,
                            montant: montantRestant || paiement.montant,
                            montant_initial: montantInitial,
                            acompte_initial: acompteInitial,
                            montant_restant: montantRestant,
                            pourcentage_paye: pourcentagePaye,
                            statut: suiviCreance.statut_suivi || paiement.statut || 'valide',
                            facture_id: factureIdList,
                            // Relations
                            client: suiviCreance.client,
                            facture: suiviCreance.facture,
                        } as Echeance;
                    } else {
                        throw new Error('Aucun suivi_creance trouvé dans la liste');
                    }
                } else {
                    throw new Error('Pas de données de suivi_creances disponibles');
                }
            } catch (suiviCreancesError) {
                console.error('Erreur suivi_creances:', suiviCreancesError);

                // Fallback final: données locales sans facture_id (ne jamais utiliser paiement.id comme facture_id)
                echeanceSelectionnee.value = {
                    id: paiement.id,
                    client_nom: paiement.client_nom || 'N/A',
                    client_code: 'N/A',
                    numero_facture: paiement.numero_facture || 'N/A',
                    date_echeance: paiement.date_paiement,
                    date_creation: paiement.date_paiement,
                    montant: paiement.montant,
                    montant_initial: paiement.montant,
                    acompte_initial: 0,
                    montant_restant: paiement.montant,
                    pourcentage_paye: 0,
                    statut: paiement.statut || 'valide',
                    // facture_id intentionnellement non défini pour éviter d'afficher l'historique d'une mauvaise facture
                } as Echeance;
            }
        }

        modalDetails.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails du paiement:', error);
        // En cas d'erreur, utiliser les données locales
        echeanceSelectionnee.value = {
            id: paiement.id,
            client_nom: paiement.client_nom,
            numero_facture: paiement.numero_facture,
            date_echeance: paiement.date_paiement,
            montant: paiement.montant,
            statut: paiement.statut || 'valide',
        } as Echeance;
        modalDetails.value = true;
    }
};

const imprimerPaiement = (paiement: Paiement) => {
    // Logique d'impression à implémenter
};

const exporterExcelPaiements = () => {
    // Logique d'export Excel à implémenter
};

const exporterPDFPaiements = () => {
    const params = new URLSearchParams();
    if (filtresPaiements.value.client_nom) params.append('client_nom', filtresPaiements.value.client_nom);
    if (filtresPaiements.value.reference) params.append('reference', filtresPaiements.value.reference);
    if (filtresPaiements.value.mode_paiement_id) params.append('mode_paiement_id', filtresPaiements.value.mode_paiement_id);
    if (filtresPaiements.value.date_debut) params.append('date_debut', filtresPaiements.value.date_debut);
    if (filtresPaiements.value.date_fin) params.append('date_fin', filtresPaiements.value.date_fin);
    if (filtresPaiements.value.montant_min) params.append('montant_min', filtresPaiements.value.montant_min);
    if (filtresPaiements.value.montant_max) params.append('montant_max', filtresPaiements.value.montant_max);
    // Ajouter le filtre agence_id si l'utilisateur est un caissier
    addAgenceFilter(params);
    window.open(getDownloadUrl(`/api/factures/paiements/liste/pdf?${params.toString()}`), '_blank');
};

const exporterPDFClients = () => {
    const params = new URLSearchParams();
    if (filtresClients.value.type_client) params.append('type_client', filtresClients.value.type_client);
    if (filtresClients.value.delai_min) params.append('delai_min', filtresClients.value.delai_min);
    if (filtresClients.value.delai_max) params.append('delai_max', filtresClients.value.delai_max);
    if (filtresClients.value.montant_min) params.append('montant_min', filtresClients.value.montant_min);
    // Ajouter le filtre agence_id si l'utilisateur est un caissier
    addAgenceFilter(params);
    window.open(getDownloadUrl(`/api/factures/creances/clients/pdf?${params.toString()}`), '_blank');
};

const exporterPDFCreancesClient = () => {
    if (!clientSelectionne.value) return;
    window.open(getDownloadUrl(`/api/factures/creances/client/${clientSelectionne.value.id}/pdf`), '_blank');
};

// Méthodes pour l'onglet recouvrement

// Configuration des niveaux de recouvrement (identique au controller PHP)
interface NiveauRecouvrement {
    label: string;
    jours_min?: number;
    jours_max: number;
    couleur: string;
    niveau: number;
    description: string;
}

interface NiveauxRecouvrement {
    [key: string]: NiveauRecouvrement;
}

const NIVEAUX_RECOUVREMENT: NiveauxRecouvrement = {
    normal: {
        label: 'Dans les délais',
        jours_max: 0,
        couleur: 'green',
        niveau: 0,
        description: 'Échéance non dépassée',
    },
    retard_simple: {
        label: 'Retard simple',
        jours_min: 1,
        jours_max: 29,
        couleur: 'yellow',
        niveau: 1,
        description: 'Retard sans action requise',
    },
    relance_1: {
        label: 'Relance 1',
        jours_min: 30,
        jours_max: 59,
        couleur: 'orange',
        niveau: 2,
        description: 'Première relance automatique',
    },
    relance_2: {
        label: 'Relance 2',
        jours_min: 60,
        jours_max: 89,
        couleur: 'red',
        niveau: 3,
        description: 'Deuxième relance avec mise en demeure',
    },
    contentieux: {
        label: 'Contentieux',
        jours_min: 90,
        jours_max: 999,
        couleur: 'purple',
        niveau: 4,
        description: 'Procédure contentieuse engagée',
    },
};

const getRetardClass = (joursRetard: number) => {
    if (joursRetard >= 90) return 'bg-red-500 text-white';
    if (joursRetard >= 60) return 'bg-red-400 text-white';
    if (joursRetard >= 30) return 'bg-orange-400 text-white';
    return 'bg-yellow-400 text-white';
};

// Déterminer le niveau de recouvrement selon les jours de retard
const determinerNiveauRecouvrement = (joursRetard: number): string => {
    for (const [niveau, config] of Object.entries(NIVEAUX_RECOUVREMENT)) {
        if (config.jours_min !== undefined && config.jours_max !== undefined) {
            if (joursRetard >= config.jours_min && joursRetard <= config.jours_max) {
                return niveau;
            }
        } else if (joursRetard <= config.jours_max) {
            return niveau;
        }
    }
    return 'contentieux';
};

// Obtenir les informations du niveau de recouvrement
const getNiveauRecouvrement = (joursRetard: number): NiveauRecouvrement => {
    const niveau = determinerNiveauRecouvrement(joursRetard);
    return NIVEAUX_RECOUVREMENT[niveau];
};

// Obtenir la classe CSS pour la barre de progression
const getBarreProgressionClass = (joursRetard: number): string => {
    const niveau = determinerNiveauRecouvrement(joursRetard);
    const config = NIVEAUX_RECOUVREMENT[niveau];

    const classes: { [key: string]: string } = {
        green: 'bg-gradient-to-r from-green-400 to-green-500',
        yellow: 'bg-gradient-to-r from-yellow-400 to-yellow-500',
        orange: 'bg-gradient-to-r from-orange-400 to-orange-500',
        red: 'bg-gradient-to-r from-red-400 to-red-500',
        purple: 'bg-gradient-to-r from-purple-500 to-purple-600',
    };

    return classes[config.couleur] || classes.purple;
};

// Calculer le pourcentage de progression
const getProgressionWidth = (joursRetard: number): number => {
    const niveau = determinerNiveauRecouvrement(joursRetard);
    const config = NIVEAUX_RECOUVREMENT[niveau];

    // Chaque niveau représente 25% de progression (4 niveaux = 100%)
    const baseProgression = config.niveau * 25;

    // Progression additionnelle dans le niveau actuel
    let progressionDansNiveau = 0;
    if (config.jours_min !== undefined && config.jours_max !== undefined) {
        const plageJours = config.jours_max - config.jours_min + 1;
        const joursAvanceDansNiveau = Math.min(joursRetard - config.jours_min, plageJours - 1);
        progressionDansNiveau = (joursAvanceDansNiveau / plageJours) * 25;
    } else if (config.niveau === 0) {
        progressionDansNiveau = 25; // Niveau 0 est complet si non dépassé
    }

    return Math.min(100, baseProgression + progressionDansNiveau);
};

const envoyerRelance = async (creance: Echeance) => {
    if (confirm(`Voulez-vous envoyer une relance pour la facture ${creance.numero_facture} ?`)) {
        try {
            await axiosInstance.post('/api/suivi-creances/alerte', {
                suivi_creance_id: creance.id,
                type_alerte: 'relance',
                mode_envoi: 'email',
                contenu_message: `Relance pour la facture ${creance.numero_facture} d'un montant de ${formatMontant(creance.montant)}.`,
            });

            alert('Relance envoyée avec succès !');
            chargerCreancesRecouvrement(); // Recharger les données
        } catch (error) {
            console.error("Erreur lors de l'envoi de la relance:", error);
            alert("Erreur lors de l'envoi de la relance");
        }
    }
};

const marquerIrrec = async (creance: Echeance) => {
    if (confirm(`Voulez-vous marquer la créance ${creance.numero_facture} comme irrécouvrable ?`)) {
        try {
            // À implémenter selon l'API backend
            alert('Fonctionnalité à implémenter');
        } catch (error) {
            console.error('Erreur:', error);
            alert("Erreur lors de l'opération");
        }
    }
};

const exporterExcelRecouvrement = () => {
    // Logique d'export Excel à implémenter
};

const exporterPDFRecouvrement = () => {
    const params = new URLSearchParams();
    if (filtresRecouvrement.value.jours_retard_min) params.append('jours_retard_min', filtresRecouvrement.value.jours_retard_min);
    if (filtresRecouvrement.value.relances_min) params.append('relances_min', filtresRecouvrement.value.relances_min);
    if (filtresRecouvrement.value.montant_min) params.append('montant_min', filtresRecouvrement.value.montant_min);
    if (filtresRecouvrement.value.montant_max) params.append('montant_max', filtresRecouvrement.value.montant_max);
    if (filtresRecouvrement.value.client_id) params.append('client_id', filtresRecouvrement.value.client_id);
    // Ajouter le filtre agence_id si l'utilisateur est un caissier
    addAgenceFilter(params);
    window.open(getDownloadUrl(`/api/factures/creances/recouvrement/pdf?${params.toString()}`), '_blank');
};

const genererRapportRecouvrement = () => {
    // Logique de génération de rapport à implémenter
};

// Méthodes pour le suivi des relances
const getStatutSuiviClass = (statut: string | undefined) => {
    if (!statut) return 'bg-slate-100 text-slate-800';

    switch (statut) {
        case 'actif':
            return 'bg-green-100 text-green-800';
        case 'en_retard':
            return 'bg-yellow-100 text-yellow-800';
        case 'recouvrement':
            return 'bg-red-100 text-red-800';
        case 'solde':
            return 'bg-blue-100 text-blue-800';
        default:
            return 'bg-slate-100 text-slate-800';
    }
};

const getStatutSuiviLabel = (statut: string | undefined) => {
    if (!statut) return 'Non défini';

    switch (statut) {
        case 'actif':
            return 'Actif';
        case 'en_retard':
            return 'En Retard';
        case 'recouvrement':
            return 'Recouvrement';
        case 'solde':
            return 'Soldé';
        default:
            return statut;
    }
};

const voirHistoriqueRelances = (creance: Echeance) => {
    // TODO: Implémenter la modal d'historique des relances
    alert(`📋 Historique des relances pour ${creance.client_nom}\n\nCette fonctionnalité sera bientôt disponible !`);
};

const genererDonneesTest = async () => {
    if (
        confirm(
            'Voulez-vous générer 10 factures de test avec différents niveaux de recouvrement ?\n\nCeci créera :\n- 2 factures en retard simple\n- 3 factures relance 1\n- 3 factures relance 2\n- 2 factures contentieux',
        )
    ) {
        try {
            const response = await axiosInstance.post('/api/recouvrement/creer-donnees-test');

            if (response.data.success) {
                alert(
                    `✅ Données de test créées avec succès !\n\n📊 Résultats :\n- ${response.data.factures_creees} factures créées\n- ${response.data.suivis_creances} suivis de créances générés\n\n🔗 Consultez l'onglet Recouvrement pour voir les résultats.`,
                );

                // Recharger toutes les données
                rechargerDonnees();
                chargerCreancesRecouvrement();
                actualiserAlertes();
            } else {
                alert('❌ Erreur lors de la création des données de test');
            }
        } catch (error: any) {
            console.error('Erreur lors de la génération des données:', error);
            if (error.response?.data?.error) {
                alert(`❌ Erreur : ${error.response.data.error}`);
            } else {
                alert('❌ Erreur lors de la génération des données de test');
            }
        }
    }
};

// Méthodes pour l'onglet Créances Soldées
const chargerCreancesSoldees = async () => {
    chargement.value.soldees = true;
    try {
        // Construire les paramètres de filtrage
        const params = new URLSearchParams();
        params.append('page', String(pagination.value.soldees.current_page));
        params.append('per_page', '10');

        if (filtresSoldees.value.client_id) {
            params.append('client_id', filtresSoldees.value.client_id);
        }
        if (filtresSoldees.value.date_debut) {
            params.append('date_debut', filtresSoldees.value.date_debut);
        }
        if (filtresSoldees.value.date_fin) {
            params.append('date_fin', filtresSoldees.value.date_fin);
        }
        if (filtresSoldees.value.montant_min) {
            params.append('montant_min', filtresSoldees.value.montant_min);
        }
        if (filtresSoldees.value.montant_max) {
            params.append('montant_max', filtresSoldees.value.montant_max);
        }

        // Ajouter le filtre agence_id si l'utilisateur est un caissier
        addAgenceFilter(params);

        // Utiliser la nouvelle API des factures
        const response = await axiosInstance.get('/api/factures/creances/soldees', { params });

        if (response.data.success && response.data.data) {
            pagination.value.soldees = extrairePagination(response.data.pagination);
            creancesSoldees.value = response.data.data.map((creance: any) => ({
                id: creance.id,
                client_id: creance.client_id,
                client_uuid: creance.client_uuid ?? null,
                client_nom: creance.client_nom,
                client_code: creance.client_code,
                numero_facture: creance.numero_facture,
                date_facture: creance.date_facture,
                date_echeance: creance.date_echeance,
                montant: parseFloat(creance.montant_initial) || 0,
                montant_initial: parseFloat(creance.montant_initial) || 0,
                date_dernier_paiement: creance.date_solde,
                delai_reglement: creance.delai_reglement,
                nombre_paiements: creance.nombre_paiements,
                facture_id: creance.facture_id ?? creance.id,
                source: creance.source ?? 'factures',
                suivi_creance_id: creance.source === 'suivi_creances' ? creance.id : undefined,
                montant_restant: creance.source === 'suivi_creances' ? (creance.montant_restant ?? 0) : creance.montant_restant,
                acompte_initial:
                    creance.source === 'suivi_creances' ? (creance.acompte_initial ?? creance.montant_initial ?? 0) : creance.acompte_initial,
                pourcentage_paye: creance.source === 'suivi_creances' ? (creance.pourcentage_paye ?? 100) : creance.pourcentage_paye,
            }));

            // Statistiques globales fournies par le backend (indépendantes de la page affichée)
            const stats = response.data.statistiques ?? {};
            statsSoldees.value = {
                totalCreances: stats.total_creances_soldees ?? 0,
                montantTotal: stats.montant_total ?? 0,
                delaiMoyenReglement: Math.abs(stats.delai_moyen_reglement ?? 0),
                tauxRecouvrement: 100,
            };
        } else {
            creancesSoldees.value = [];
            statsSoldees.value = {
                totalCreances: 0,
                montantTotal: 0,
                delaiMoyenReglement: 0,
                tauxRecouvrement: 0,
            };
        }
    } catch (error) {
        console.error('Erreur lors du chargement des créances soldées:', error);
        creancesSoldees.value = [];
        statsSoldees.value = {
            totalCreances: 0,
            montantTotal: 0,
            delaiMoyenReglement: 0,
            tauxRecouvrement: 0,
        };
        pagination.value.soldees = paginationVide();
    } finally {
        chargement.value.soldees = false;
    }
};

const exporterCreancesSoldees = () => {
    const params = new URLSearchParams();
    if (filtresSoldees.value.client_id) params.append('client_id', filtresSoldees.value.client_id);
    if (filtresSoldees.value.date_debut) params.append('date_debut', filtresSoldees.value.date_debut);
    if (filtresSoldees.value.date_fin) params.append('date_fin', filtresSoldees.value.date_fin);
    if (filtresSoldees.value.montant_min) params.append('montant_min', filtresSoldees.value.montant_min);
    if (filtresSoldees.value.montant_max) params.append('montant_max', filtresSoldees.value.montant_max);
    // Ajouter le filtre agence_id si l'utilisateur est un caissier
    addAgenceFilter(params);
    window.open(getDownloadUrl(`/api/suivi-creances/soldees/export?${params.toString()}`), '_blank');
};

const exporterCreanceSoldee = (creance: Echeance) => {
    window.open(getDownloadUrl(`/api/suivi-creances/soldees/${creance.id}/export`), '_blank');
};

const genererRapportSoldees = () => {
    const params = new URLSearchParams();
    if (filtresSoldees.value.client_id) params.append('client_id', filtresSoldees.value.client_id);
    if (filtresSoldees.value.date_debut) params.append('date_debut', filtresSoldees.value.date_debut);
    if (filtresSoldees.value.date_fin) params.append('date_fin', filtresSoldees.value.date_fin);
    if (filtresSoldees.value.montant_min) params.append('montant_min', filtresSoldees.value.montant_min);
    if (filtresSoldees.value.montant_max) params.append('montant_max', filtresSoldees.value.montant_max);
    // Ajouter le filtre agence_id si l'utilisateur est un caissier
    addAgenceFilter(params);
    window.open(getDownloadUrl(`/api/suivi-creances/soldees/rapport?${params.toString()}`), '_blank');
};

const exporterPDFSoldees = () => {
    const params = new URLSearchParams();
    if (filtresSoldees.value.client_id) params.append('client_id', filtresSoldees.value.client_id);
    if (filtresSoldees.value.date_debut) params.append('date_debut', filtresSoldees.value.date_debut);
    if (filtresSoldees.value.date_fin) params.append('date_fin', filtresSoldees.value.date_fin);
    if (filtresSoldees.value.montant_min) params.append('montant_min', filtresSoldees.value.montant_min);
    if (filtresSoldees.value.montant_max) params.append('montant_max', filtresSoldees.value.montant_max);
    // Ajouter le filtre agence_id si l'utilisateur est un caissier
    addAgenceFilter(params);
    window.open(getDownloadUrl(`/api/factures/creances/soldees/pdf?${params.toString()}`), '_blank');
};

// Un seul timer par onglet : les rafales de filtres ne produisent qu'une requête
const timersFiltres: Record<string, ReturnType<typeof setTimeout> | null> = {};
const rechargerAvecDebounce = (onglet: string, callback: () => void): void => {
    if (timersFiltres[onglet]) {
        clearTimeout(timersFiltres[onglet]!);
    }
    timersFiltres[onglet] = setTimeout(() => {
        reinitialiserPage(onglet);
        callback();
    }, 300);
};

watch(
    () => filtres.value.code_facture,
    () => rechargerAvecDebounce('echeances', rechargerDonnees),
);

watch(
    () => filtres.value.client_nom,
    () => rechargerAvecDebounce('echeances', rechargerDonnees),
);

watch(
    () => [
        filtres.value.client_id,
        filtres.value.agence_id,
        filtres.value.statut,
        filtres.value.type_creance,
        filtres.value.date_debut,
        filtres.value.date_fin,
        filtres.value.montant_min,
        filtres.value.montant_max,
    ],
    () => rechargerAvecDebounce('echeances', rechargerDonnees),
    { deep: true },
);

watch(filtresClients, () => rechargerAvecDebounce('clients', chargerClientsListe), { deep: true });

watch(filtresPaiements, () => rechargerAvecDebounce('paiements', chargerPaiements), { deep: true });

const chargerDonneesOnglet = async (onglet = ongletActif.value): Promise<void> => {
    if (onglet === 'clients') {
        await chargerClientsListe();
    } else if (onglet === 'paiements') {
        await chargerPaiements();
    } else if (onglet === 'recouvrement') {
        await chargerCreancesRecouvrement();
    } else if (onglet === 'soldees') {
        await chargerCreancesSoldees();
    }
};

watch(ongletActif, (nouvelOnglet) => {
    if (nouvelOnglet !== 'echeances') {
        chargerDonneesOnglet(nouvelOnglet);
    }
});

watch(filtresRecouvrement, () => rechargerAvecDebounce('recouvrement', chargerCreancesRecouvrement), { deep: true });

watch(filtresSoldees, () => rechargerAvecDebounce('soldees', chargerCreancesSoldees), { deep: true });

// Watcher pour le formulaire de paiement
watch(
    () => paiement.value.mode_paiement,
    (newValue) => {
        onModePaiementChange();
    },
);

// Fonctions pour l'impression de facture avec note
const imprimerFactureCreance = async (echeance: any) => {
    if (!echeance.facture_id) {
        alert('❌ Aucune facture associée à cette échéance');
        return;
    }

    // Charger la note d'impression existante
    try {
        const response = await axiosInstance.get(`/api/new-factures/${echeance.facture_id}/commentaire-impression`);
        noteFacture.value = response.data.commentaire_impression || '';
    } catch (error) {
        console.error('Erreur lors du chargement de la note:', error);
        noteFacture.value = '';
    }

    // Stocker la facture et ouvrir le modal
    factureAImprimer.value = echeance;
    showNoteFactureModal.value = true;
};

const appliquerFormatage = (type: string) => {
    if (!textareaNote.value) return;

    const start = textareaNote.value.selectionStart;
    const end = textareaNote.value.selectionEnd;
    const selectedText = noteFacture.value.substring(start, end);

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

    noteFacture.value = noteFacture.value.substring(0, start) + formattedText + noteFacture.value.substring(end);

    // Repositionner le curseur après le texte formaté
    setTimeout(() => {
        if (textareaNote.value) {
            textareaNote.value.focus();
            textareaNote.value.setSelectionRange(start + formattedText.length, start + formattedText.length);
        }
    }, 0);
};

const insererSautDeLigne = () => {
    if (!textareaNote.value) return;

    const start = textareaNote.value.selectionStart;
    noteFacture.value = noteFacture.value.substring(0, start) + '<br>' + noteFacture.value.substring(start);

    // Repositionner le curseur après le saut de ligne
    setTimeout(() => {
        if (textareaNote.value) {
            textareaNote.value.focus();
            textareaNote.value.setSelectionRange(start + 4, start + 4);
        }
    }, 0);
};

const confirmerEtImprimer = async () => {
    if (!factureAImprimer.value) return;

    try {
        await axiosInstance.put(`/api/new-factures/${factureAImprimer.value.facture_id}/commentaire-impression`, {
            commentaire_impression: noteFacture.value,
        });

        showNoteFactureModal.value = false;
        window.open(getDownloadUrl(`/api/new-factures/${factureAImprimer.value.facture_id}/pdf`), '_blank');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde de la note:', error);
        alert('Erreur lors de la sauvegarde de la note');
    }
};

const imprimerSansNote = () => {
    if (!factureAImprimer.value) return;

    showNoteFactureModal.value = false;
    window.open(getDownloadUrl(`/api/new-factures/${factureAImprimer.value.facture_id}/pdf`), '_blank');
};

const fermerModalNote = () => {
    showNoteFactureModal.value = false;
    noteFacture.value = '';
    factureAImprimer.value = null;
};

// Fonction pour exporter le détail complet d'une créance en PDF
const exporterDetailCreance = (echeance: any) => {
    if (!echeance.facture_id) {
        alert('❌ Aucune facture associée à cette créance');
        return;
    }

    // Générer le PDF du détail de créance
    window.open(getDownloadUrl(`/api/factures/${echeance.facture_id}/detail-creance/pdf`), '_blank');
};

// Watcher pour recharger automatiquement quand l'agence change
watch(
    () => filtres.value.agence_id,
    (newValue, oldValue) => {
        if (newValue !== oldValue) {
            reinitialiserPage('echeances');
            rechargerDonnees();
        }
    },
);

// Les référentiels (clients, agences, modes de paiement, caisses) changent rarement :
// on les charge une fois puis uniquement lors d'une synchronisation de données.
const chargerReferentiels = async (): Promise<void> => {
    await Promise.all([chargerClients(), chargerAgences(), chargerModesPaiement(), chargerCaisses()]);
};

const rafraichirModule = async (): Promise<void> => {
    await Promise.all([chargerReferentiels(), rechargerDonnees(), actualiserAlertes(), chargerDonneesOnglet()]);
};

useDataRefresh(
    ['creances', 'factures', 'clients', 'agences', 'modes-paiement', 'caisses', 'reglements', 'encaissements', 'tresorerie'],
    rafraichirModule,
);

onMounted(rafraichirModule);
</script>

<style scoped>
@reference '../../../css/app.css';

.btn-primary-modern {
    @apply inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-600/20 transition hover:from-indigo-700 hover:to-violet-700 hover:shadow-xl focus:ring-2 focus:ring-indigo-500/30 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60;
}

.btn-secondary-modern {
    @apply inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:ring-2 focus:ring-slate-400/20 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60;
}

.input {
    @apply w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:outline-none;
}

.input-modern {
    @apply w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-900 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 hover:border-slate-300 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:outline-none;
}

/* Animations pour le modal */
@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.modal-enter-active {
    animation: modalFadeIn 0.3s ease-out;
}

/* Styles pour le défilement du modal */
.modal-scrollable {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e0 #f7fafc;
}

.modal-scrollable::-webkit-scrollbar {
    width: 8px;
}

.modal-scrollable::-webkit-scrollbar-track {
    background: #f7fafc;
    border-radius: 4px;
}

.modal-scrollable::-webkit-scrollbar-thumb {
    background: linear-gradient(to bottom, #cbd5e0, #a0aec0);
    border-radius: 4px;
    border: 1px solid #e2e8f0;
}

.modal-scrollable::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(to bottom, #a0aec0, #718096);
}

/* Améliorations pour les tableaux */
.table-container {
    @apply overflow-hidden rounded-xl border border-slate-100 shadow-xl;
}

.table-header {
    @apply bg-gradient-to-r from-slate-50 via-slate-100 to-slate-50;
}

.table-row {
    @apply transition-all duration-200 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50;
}

/* Animations fluides */
.fade-in {
    animation: fadeIn 0.5s ease-in-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Effets de glassmorphism */
.glass-effect {
    @apply border border-white/20 bg-white/80 backdrop-blur-sm;
}

/* Améliorations pour les filtres */
.filter-section {
    @apply rounded-xl border p-6 shadow-lg transition-all duration-300 hover:shadow-xl;
}

.filter-section:hover {
    @apply scale-[1.01] transform;
}

/* Styles pour les sections du formulaire */
.form-section {
    @apply rounded-xl border border-slate-200 bg-gradient-to-r from-slate-50 to-white p-6 shadow-sm transition-all duration-300 hover:shadow-md;
}

.form-section-header {
    @apply mb-6 flex items-center space-x-3;
}

.form-section-icon {
    @apply rounded-lg bg-blue-500 p-2;
}

.form-section-title {
    @apply text-lg font-semibold text-slate-900;
}

/* Styles pour les cartes d'information */
.info-card {
    @apply rounded-lg border bg-white p-4 transition-all duration-300 hover:shadow-md;
}

.info-card-blue {
    @apply border-blue-200;
}

.info-card-red {
    @apply border-red-200;
}

.info-card-green {
    @apply border-green-200;
}

/* Styles pour les boutons d'action */
.btn-action {
    @apply inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold shadow-sm transition focus:outline-none disabled:cursor-not-allowed disabled:opacity-60;
}

.btn-action-primary {
    @apply bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-indigo-600/20 hover:from-indigo-700 hover:to-violet-700;
}

.btn-action-secondary {
    @apply border border-slate-200 bg-white text-slate-700 hover:bg-slate-50;
}

/* Styles pour les tooltips et infos */
.tooltip-info {
    @apply rounded-lg border border-blue-200 bg-blue-50 p-2 text-xs text-slate-600;
}

.tooltip-warning {
    @apply rounded-lg border border-yellow-200 bg-yellow-50 p-2 text-xs text-slate-600;
}

.tooltip-success {
    @apply rounded-lg border border-green-200 bg-green-50 p-2 text-xs text-slate-600;
}
</style>

<style scoped>
@reference '../../../css/app.css';

/* Champs du modal de paiement : rendu homogène, focus doux et coins arrondis. */
.champ-paiement {
    @apply w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-50;
}

select.champ-paiement {
    @apply cursor-pointer appearance-none;
}

textarea.champ-paiement {
    @apply py-3;
}

/* Tableaux responsives : la colonne Actions reste épinglée à droite (toujours visible,
   sans défilement horizontal) et les cellules sont compactées sur petit écran. */
.tableau-creances tbody tr {
    background-color: #ffffff;
}

.tableau-creances th:last-child,
.tableau-creances td:last-child {
    position: sticky;
    right: 0;
    background-color: inherit;
    box-shadow: -8px 0 10px -8px rgba(15, 23, 42, 0.18);
}

.tableau-creances thead th:last-child {
    z-index: 6;
    background-color: #f9fafb;
}

.tableau-creances tbody td:last-child {
    z-index: 5;
}

@media (max-width: 767px) {
    .tableau-creances th,
    .tableau-creances td {
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }

    .tableau-creances th:first-child,
    .tableau-creances td:first-child {
        padding-left: 0.75rem;
    }
}
</style>
