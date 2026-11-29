<template>
    <div class="min-h-screen space-y-6 bg-gradient-to-br from-slate-50 via-white to-emerald-50/70 p-4 sm:p-6 lg:p-8">
        <!-- En-tête -->
        <header
            class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 p-6 text-white shadow-xl sm:p-8"
        >
            <div class="pointer-events-none absolute -top-24 -right-16 h-72 w-72 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute right-24 -bottom-32 h-72 w-72 rounded-full bg-amber-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4">
                    <div
                        class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 text-2xl font-bold shadow-lg ring-1 ring-white/20"
                    >
                        {{ commercial?.initiales || 'CO' }}
                    </div>
                    <div>
                        <p class="text-xs font-semibold tracking-[0.2em] text-emerald-300 uppercase">Espace commercial</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">
                            Bonjour, {{ commercial?.prenom || commercial?.nom_complet || 'commercial' }}
                        </h1>
                        <p class="mt-2 text-sm text-slate-300">Voici votre activité commerciale en temps réel, basée sur les factures validées.</p>
                        <div class="mt-4 flex flex-wrap gap-2 text-xs">
                            <span class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/10">
                                {{ commercial?.poste || 'Commercial' }}
                            </span>
                            <span v-if="commercial?.zone_geographique" class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/10">
                                {{ commercial.zone_geographique }}
                            </span>
                            <span
                                v-if="commercial?.anciennete !== null && commercial?.anciennete !== undefined"
                                class="rounded-full bg-white/10 px-3 py-1 ring-1 ring-white/10"
                            >
                                {{ commercial.anciennete }} an(s) d'ancienneté
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-emerald-200 ring-1 ring-emerald-300/20"
                            >
                                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-300"></span>
                                {{ commercial?.statut_label || 'Actif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col items-start gap-3 sm:items-end">
                    <div class="rounded-xl bg-white/5 px-4 py-3 text-sm ring-1 ring-white/10">
                        <p class="text-xs text-slate-400">Période d'analyse</p>
                        <p class="mt-1 font-semibold">{{ periodeLibelle }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-900 shadow-lg transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="chargement"
                        @click="chargerDonnees"
                    >
                        <RefreshCw class="h-4 w-4" :class="chargement ? 'animate-spin' : ''" />
                        {{ chargement ? 'Actualisation...' : 'Actualiser' }}
                    </button>
                </div>
            </div>
        </header>

        <!-- Chargement -->
        <div v-if="chargement" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="index in 4" :key="index" class="animate-pulse rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div class="h-3 w-24 rounded bg-slate-200"></div>
                <div class="mt-4 h-8 w-40 rounded bg-slate-200"></div>
                <div class="mt-4 h-3 w-32 rounded bg-slate-100"></div>
            </div>
        </div>

        <!-- Erreur -->
        <div v-else-if="erreur" class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-rose-800 shadow-sm">
            <div class="flex items-start gap-3">
                <AlertCircle class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <h2 class="font-semibold">Impossible de charger votre tableau de bord</h2>
                    <p class="mt-1 text-sm">{{ erreur }}</p>
                    <button
                        type="button"
                        class="mt-4 rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
                        @click="chargerDonnees"
                    >
                        Réessayer
                    </button>
                </div>
            </div>
        </div>

        <template v-else>
            <!-- Indicateurs clés -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article
                    v-for="indicateur in indicateurs"
                    :key="indicateur.libelle"
                    class="group rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100 transition hover:-translate-y-0.5 hover:shadow-lg"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">{{ indicateur.libelle }}</p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ indicateur.valeur }}</p>
                        </div>
                        <div :class="indicateur.fond" class="rounded-xl p-2.5">
                            <component :is="indicateur.icone" class="h-5 w-5" :class="indicateur.couleur" />
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">{{ indicateur.detail }}</p>
                </article>
            </section>

            <!-- Objectifs, classement et répartition -->
            <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100 xl:col-span-1">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Objectifs</p>
                            <h2 class="mt-1 text-lg font-bold text-slate-900">Votre progression</h2>
                        </div>
                        <span v-if="objectifs.palier?.label" class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            {{ objectifs.palier.label }}
                        </span>
                    </div>

                    <div class="mt-5 space-y-5">
                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700">Objectif mensuel</span>
                                <span class="font-semibold text-slate-900">{{ formatNombre(objectifs.realisation_mensuelle, 1) }} %</span>
                            </div>
                            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all duration-700"
                                    :class="couleurProgression(objectifs.realisation_mensuelle)"
                                    :style="{ width: largeurProgression(objectifs.realisation_mensuelle) }"
                                ></div>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">
                                {{ formatMontant(objectifs.ca_mois) }} / {{ formatMontant(objectifs.objectif_mensuel) }}
                                <span v-if="objectifs.reste_objectif_mensuel > 0" class="text-amber-600">
                                    · reste {{ formatMontant(objectifs.reste_objectif_mensuel) }}
                                </span>
                            </p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700">Objectif annuel</span>
                                <span class="font-semibold text-slate-900">{{ formatNombre(objectifs.realisation_annuelle, 1) }} %</span>
                            </div>
                            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all duration-700"
                                    :class="couleurProgression(objectifs.realisation_annuelle)"
                                    :style="{ width: largeurProgression(objectifs.realisation_annuelle) }"
                                ></div>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">
                                {{ formatMontant(objectifs.ca_annuel) }} / {{ formatMontant(objectifs.objectif_annuel) }}
                                <span v-if="objectifs.reste_objectif_annuel > 0" class="text-amber-600">
                                    · reste {{ formatMontant(objectifs.reste_objectif_annuel) }}
                                </span>
                            </p>
                        </div>
                    </div>
                </article>

                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Classement</p>
                            <h2 class="mt-1 text-lg font-bold text-slate-900">Parmi les commerciaux</h2>
                        </div>
                        <Trophy class="h-5 w-5 text-amber-500" />
                    </div>

                    <div
                        v-if="classement.rang"
                        class="mt-5 flex items-center justify-between rounded-xl bg-gradient-to-r from-slate-900 to-emerald-900 p-4 text-white"
                    >
                        <div>
                            <p class="text-xs text-slate-300">Votre rang ce mois</p>
                            <p class="mt-1 text-3xl font-bold">#{{ classement.rang }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-slate-300">sur {{ classement.total }}</p>
                            <p class="mt-1 text-sm font-semibold text-emerald-300">{{ formatMontant(classement.moi?.ca_total) }} de CA</p>
                        </div>
                    </div>
                    <p v-else class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Classement indisponible.</p>

                    <div class="mt-4 space-y-2">
                        <div
                            v-for="(ligne, index) in classement.top || []"
                            :key="ligne.id || index"
                            class="flex items-center justify-between rounded-lg px-3 py-2 text-sm"
                            :class="ligne.id === commercial?.id ? 'bg-emerald-50 ring-1 ring-emerald-200' : 'hover:bg-slate-50'"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white"
                                    :class="medaille(index + 1)"
                                >
                                    {{ index + 1 }}
                                </span>
                                <span class="truncate font-medium text-slate-700">{{ ligne.nom }}</span>
                            </div>
                            <span class="ml-3 shrink-0 text-xs font-semibold text-slate-600">{{ formatMontant(ligne.ca_total, true) }}</span>
                        </div>
                    </div>
                </article>

                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Facturation</p>
                            <h2 class="mt-1 text-lg font-bold text-slate-900">Origine du CA</h2>
                        </div>
                        <BarChart3 class="h-5 w-5 text-blue-600" />
                    </div>
                    <div v-if="sources.length" class="relative mt-4 h-56">
                        <canvas ref="sourcesChart"></canvas>
                    </div>
                    <div v-else class="mt-6 rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">Aucune facture validée ce mois.</div>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div v-for="source in sources" :key="source.source" class="rounded-lg bg-slate-50 p-3">
                            <p class="truncate text-xs text-slate-500">{{ source.libelle }}</p>
                            <p class="mt-1 text-sm font-bold text-slate-800">{{ formatMontant(source.ca_ttc, true) }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ source.nombre_factures }} facture(s) · {{ formatNombre(source.part_du_ca, 1) }} %
                            </p>
                        </div>
                    </div>
                </article>
            </section>

            <!-- Graphiques -->
            <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100 xl:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Tendance</p>
                            <h2 class="mt-1 text-lg font-bold text-slate-900">Évolution du CA facturé</h2>
                        </div>
                        <div class="flex gap-2 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-blue-600"></span> CA TTC</span>
                            <span class="inline-flex items-center gap-1.5"
                                ><span class="h-2 w-2 rounded-full bg-emerald-600"></span> Encaissements</span
                            >
                        </div>
                    </div>
                    <div class="mt-4 h-80"><canvas ref="evolutionChart"></canvas></div>
                </article>

                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                    <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Meilleurs clients</p>
                    <h2 class="mt-1 text-lg font-bold text-slate-900">Top 8 du CA annuel</h2>
                    <div v-if="topClients.length" class="mt-4 h-80"><canvas ref="clientsChart"></canvas></div>
                    <div v-else class="mt-8 rounded-xl bg-slate-50 p-8 text-center text-sm text-slate-500">Aucun client facturé pour l'instant.</div>
                </article>
            </section>

            <!-- Encaissement et pipeline -->
            <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Trésorerie</p>
                            <h2 class="mt-1 text-lg font-bold text-slate-900">Encaissement du mois</h2>
                        </div>
                        <Wallet class="h-5 w-5 text-emerald-600" />
                    </div>
                    <div class="mt-5 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 p-4 ring-1 ring-emerald-100">
                        <p class="text-xs text-emerald-800">Taux d'encaissement</p>
                        <p class="mt-1 text-3xl font-bold text-emerald-700">{{ formatNombre(encaissement.taux_encaissement, 1) }} %</p>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-white">
                            <div
                                class="h-full rounded-full bg-emerald-500"
                                :style="{ width: largeurProgression(encaissement.taux_encaissement) }"
                            ></div>
                        </div>
                        <p class="mt-2 text-xs text-emerald-800">
                            {{ formatMontant(encaissement.encaisse) }} encaissés sur {{ formatMontant(statistiques.ca_mois) }} facturés
                        </p>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                        <div v-for="element in encaissementDetails" :key="element.libelle" class="rounded-lg bg-slate-50 p-3">
                            <p class="text-xs text-slate-500">{{ element.libelle }}</p>
                            <p class="mt-1 font-semibold text-slate-800">{{ formatMontant(element.valeur, true) }}</p>
                        </div>
                    </div>
                </article>

                <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">À converter</p>
                            <h2 class="mt-1 text-lg font-bold text-slate-900">Pipeline commercial</h2>
                        </div>
                        <ClipboardList class="h-5 w-5 text-indigo-600" />
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-indigo-50 p-4 ring-1 ring-indigo-100">
                            <p class="text-xs text-indigo-700">Proformas validés</p>
                            <p class="mt-1 text-2xl font-bold text-indigo-800">{{ pipeline.proformas?.length || 0 }}</p>
                            <p class="text-xs text-indigo-600">{{ formatMontant(pipeline.ca_proformas) }}</p>
                        </div>
                        <div class="rounded-xl bg-amber-50 p-4 ring-1 ring-amber-100">
                            <p class="text-xs text-amber-700">Bons de commande</p>
                            <p class="mt-1 text-2xl font-bold text-amber-800">{{ pipeline.bons_commandes?.length || 0 }}</p>
                            <p class="text-xs text-amber-600">{{ formatMontant(pipeline.ca_bons_commandes) }}</p>
                        </div>
                    </div>
                    <label class="relative mt-4 block">
                        <span class="sr-only">Rechercher dans le pipeline</span>
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="recherchePipeline"
                            type="search"
                            placeholder="Rechercher une référence ou un client..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-9 text-sm text-slate-700 transition outline-none placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                        />
                    </label>
                    <div class="mt-3 max-h-64 space-y-2 overflow-y-auto pr-1">
                        <div
                            v-for="document in pipelineVisibles"
                            :key="document.type_document + '-' + document.id"
                            class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-700">{{ document.code_facture }}</p>
                                <p class="truncate text-xs text-slate-500">{{ document.client }} · {{ formatDate(document.date_facture) }}</p>
                            </div>
                            <span class="ml-3 shrink-0 text-xs font-semibold text-slate-700">{{ formatMontant(document.total_ttc, true) }}</span>
                        </div>
                        <p v-if="!pipelineFiltre.length" class="rounded-lg bg-slate-50 p-6 text-center text-sm text-slate-500">
                            {{ recherchePipeline ? 'Aucun document ne correspond à cette recherche.' : 'Aucun document en attente de facturation.' }}
                        </p>
                    </div>
                    <div v-if="pipelinePages > 1" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-500">{{ pipelineFiltre.length }} résultat(s) · page {{ pagePipeline }} / {{ pipelinePages }}</p>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                class="rounded-lg p-1.5 text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                :disabled="pagePipeline <= 1"
                                aria-label="Page précédente du pipeline"
                                @click="allerPagePipeline(pagePipeline - 1)"
                            >
                                <ChevronLeft class="h-4 w-4" />
                            </button>
                            <button
                                v-for="page in pagesPipeline"
                                :key="page"
                                type="button"
                                class="min-w-8 rounded-lg px-2 py-1.5 text-xs font-semibold transition"
                                :class="page === pagePipeline ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
                                @click="allerPagePipeline(page)"
                            >
                                {{ page }}
                            </button>
                            <button
                                type="button"
                                class="rounded-lg p-1.5 text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                :disabled="pagePipeline >= pipelinePages"
                                aria-label="Page suivante du pipeline"
                                @click="allerPagePipeline(pagePipeline + 1)"
                            >
                                <ChevronRight class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </article>
            </section>

            <!-- Documents récents -->
            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-6">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Activité</p>
                        <h2 class="mt-1 text-lg font-bold text-slate-900">Documents récents</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="relative block w-full sm:w-72">
                            <span class="sr-only">Rechercher dans les documents</span>
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="rechercheDocuments"
                                type="search"
                                placeholder="Référence, client, type..."
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-9 text-sm text-slate-700 transition outline-none placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-100"
                            />
                        </label>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                            {{ documentsFiltres.length }} / {{ documents.length }}
                        </span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs tracking-wider text-slate-500 uppercase">
                            <tr>
                                <th class="px-6 py-3">Référence</th>
                                <th class="px-6 py-3">Client</th>
                                <th class="px-6 py-3">Type</th>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3">Statut</th>
                                <th class="px-6 py-3 text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="document in documentsVisibles"
                                :key="document.type_document + '-' + document.id"
                                class="cursor-pointer transition hover:bg-emerald-50/50"
                                @click="ouvrirDetailDocument(document)"
                            >
                                <td class="px-6 py-3 font-semibold text-slate-800">{{ document.code_facture }}</td>
                                <td class="px-6 py-3 text-slate-600">{{ document.client }}</td>
                                <td class="px-6 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="typeBadge(document.type_document)">
                                        {{ typeLabel(document.type_document) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-slate-500">{{ formatDate(document.date_facture) }}</td>
                                <td class="px-6 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="statutBadge(document.statut)">
                                        {{ document.statut_label || statutLabel(document.statut) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right font-semibold text-slate-800">{{ formatMontant(document.total_ttc) }}</td>
                            </tr>
                            <tr v-if="!documentsFiltres.length">
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">
                                    {{ rechercheDocuments ? 'Aucun document ne correspond à cette recherche.' : 'Aucun document récent.' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="documentsPages > 1" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-4">
                    <p class="text-xs text-slate-500">{{ documentsFiltres.length }} résultat(s) · page {{ pageDocuments }} / {{ documentsPages }}</p>
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="pageDocuments <= 1"
                            aria-label="Page précédente des documents"
                            @click="allerPageDocuments(pageDocuments - 1)"
                        >
                            <ChevronLeft class="h-4 w-4" />
                        </button>
                        <button
                            v-for="page in pagesDocuments"
                            :key="page"
                            type="button"
                            class="min-w-8 rounded-lg px-2 py-1.5 text-xs font-semibold transition"
                            :class="page === pageDocuments ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
                            @click="allerPageDocuments(page)"
                        >
                            {{ page }}
                        </button>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="pageDocuments >= documentsPages"
                            aria-label="Page suivante des documents"
                            @click="allerPageDocuments(pageDocuments + 1)"
                        >
                            <ChevronRight class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </section>
        </template>

        <!-- Modal de détail -->
        <div
            v-if="documentSelectionne"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            @click.self="fermerDetailDocument"
        >
            <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="sticky top-0 z-10 flex items-start justify-between gap-4 bg-gradient-to-r from-slate-900 to-emerald-900 p-6 text-white">
                    <div>
                        <p class="text-xs tracking-widest text-emerald-300 uppercase">
                            {{ typeLabel(documentDetail?.type_document || documentSelectionne.type_document) }}
                        </p>
                        <h2 class="mt-1 text-xl font-bold">{{ documentDetail?.code_facture || documentSelectionne.code_facture }}</h2>
                        <p class="mt-1 text-sm text-slate-300">{{ documentSelectionne.client }}</p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-white transition hover:bg-white/10" @click="fermerDetailDocument">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="p-6">
                    <div v-if="chargementDetail" class="flex flex-col items-center justify-center py-16 text-slate-500">
                        <LoaderCircle class="h-8 w-8 animate-spin text-emerald-600" />
                        <p class="mt-3 text-sm">Chargement des détails...</p>
                    </div>

                    <template v-else-if="documentDetail">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="rounded-xl bg-slate-50 p-4">
                                <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Informations</h3>
                                <dl class="mt-3 space-y-2 text-sm">
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-slate-500">Référence</dt>
                                        <dd class="font-semibold text-slate-800">{{ documentDetail.code_facture }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-slate-500">Date</dt>
                                        <dd class="font-semibold text-slate-800">{{ documentDetail.date_facture }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-slate-500">Statut</dt>
                                        <dd class="font-semibold text-slate-800">
                                            {{ documentDetail.statut_label || statutLabel(documentDetail.statut) }}
                                        </dd>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-slate-500">Source</dt>
                                        <dd class="font-semibold text-slate-800">
                                            {{ documentDetail.source_label || typeLabel(documentDetail.type_document) }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-4">
                                <h3 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Client & agence</h3>
                                <dl class="mt-3 space-y-2 text-sm">
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-slate-500">Client</dt>
                                        <dd class="text-right font-semibold text-slate-800">
                                            {{ documentDetail.client?.nom || documentDetail.client_detail || documentDetail.acheteur || 'N/A' }}
                                        </dd>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-slate-500">Acheteur</dt>
                                        <dd class="font-semibold text-slate-800">{{ documentDetail.acheteur || 'N/A' }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-slate-500">Agence</dt>
                                        <dd class="font-semibold text-slate-800">{{ documentDetail.agence?.libelle || 'N/A' }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        <div
                            class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-gradient-to-r from-emerald-50 to-blue-50 p-4 ring-1 ring-emerald-100 md:grid-cols-4"
                        >
                            <div>
                                <p class="text-xs text-slate-500">Montant HT</p>
                                <p class="mt-1 font-bold text-slate-800">{{ formatMontant(documentDetail.montant_ht || documentDetail.total_ht) }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">TVA</p>
                                <p class="mt-1 font-bold text-blue-700">{{ formatMontant(documentDetail.montant_tva) }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Précompte</p>
                                <p class="mt-1 font-bold text-amber-700">{{ formatMontant(documentDetail.montant_precompte) }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Total TTC</p>
                                <p class="mt-1 text-lg font-bold text-emerald-700">
                                    {{ formatMontant(documentDetail.montant_ttc || documentDetail.total_ttc) }}
                                </p>
                            </div>
                        </div>

                        <div v-if="documentDetail.lignes?.length" class="mt-4 overflow-hidden rounded-xl border border-slate-100">
                            <table class="w-full text-sm">
                                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-2 text-left">Article</th>
                                        <th class="px-4 py-2 text-right">Qté</th>
                                        <th class="px-4 py-2 text-right">P.U. HT</th>
                                        <th class="px-4 py-2 text-right">Total HT</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="ligne in documentDetail.lignes" :key="ligne.id">
                                        <td class="px-4 py-2 text-slate-700">{{ ligne.designation }}</td>
                                        <td class="px-4 py-2 text-right text-slate-600">{{ formatNombre(ligne.quantite, 2) }}</td>
                                        <td class="px-4 py-2 text-right text-slate-600">{{ formatMontant(ligne.prix_vente_ht, true) }}</td>
                                        <td class="px-4 py-2 text-right font-semibold text-slate-800">
                                            {{ formatMontant(ligne.total_ligne_ht, true) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p v-if="erreurExport" class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ erreurExport }}</p>

                        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                            <button
                                type="button"
                                class="rounded-xl bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200"
                                @click="fermerDetailDocument"
                            >
                                Fermer
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow hover:bg-emerald-700"
                                @click="exporterPDF(documentDetail)"
                            >
                                <Download class="h-4 w-4" />
                                Télécharger le PDF
                            </button>
                        </div>
                    </template>

                    <div v-else class="py-12 text-center text-sm text-slate-500">Détails indisponibles pour ce document.</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import {
    creerGraphiqueBarres,
    creerGraphiqueEvolution,
    creerGraphiqueRepartition,
    detruireGraphiques,
    formatMontant,
    formatNombre,
} from '@/composables/useChiffreAffaireAnalyse';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import {
    AlertCircle,
    BarChart3,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    Download,
    LoaderCircle,
    RefreshCw,
    Search,
    Target,
    TrendingUp,
    Trophy,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const chargement = ref(true);
const erreur = ref('');
const erreurExport = ref('');
const commercial = ref(null);
const statistiques = ref({});
const proformas = ref([]);
const factures = ref([]);
const commissions = ref({});
const objectifs = ref({});
const topClients = ref([]);
const graphique = ref([]);
const classement = ref({});
const pipeline = ref({});
const sources = ref([]);
const encaissement = ref({});
const periode = ref({});

const evolutionChart = ref(null);
const clientsChart = ref(null);
const sourcesChart = ref(null);
let graphiques = [];

const documentSelectionne = ref(null);
const documentDetail = ref(null);
const chargementDetail = ref(false);

const documents = computed(() => proformas.value || []);

const TAILLE_PAGE = 10;

const recherchePipeline = ref('');
const rechercheDocuments = ref('');
const pagePipeline = ref(1);
const pageDocuments = ref(1);

const normaliserRecherche = (valeur) =>
    String(valeur ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('fr-FR');

const correspondARecherche = (document, recherche) => {
    const terme = normaliserRecherche(recherche.value).trim();

    if (!terme) {
        return true;
    }

    return [document.code_facture, document.client, document.type_document, document.statut_label, document.date_facture].some((valeur) =>
        normaliserRecherche(valeur).includes(terme),
    );
};

const pipelineFiltre = computed(() => (pipeline.value.tous || []).filter((document) => correspondARecherche(document, recherchePipeline)));
const documentsFiltres = computed(() => documents.value.filter((document) => correspondARecherche(document, rechercheDocuments)));

const nombrePages = (total) => Math.max(1, Math.ceil(total / TAILLE_PAGE));
const pipelinePages = computed(() => nombrePages(pipelineFiltre.value.length));
const documentsPages = computed(() => nombrePages(documentsFiltres.value.length));

const extrairePage = (liste, page) => liste.slice((page.value - 1) * TAILLE_PAGE, page.value * TAILLE_PAGE);
const pipelineVisibles = computed(() => extrairePage(pipelineFiltre.value, pagePipeline));
const documentsVisibles = computed(() => extrairePage(documentsFiltres.value, pageDocuments));

const pagesAffichees = (total, courante) => {
    const debut = Math.max(1, Math.min(courante - 2, total - 4));
    const fin = Math.min(total, Math.max(debut + 4, courante + 2));
    const pages = [];

    for (let page = Math.max(1, debut); page <= fin; page += 1) {
        pages.push(page);
    }

    return pages;
};

const pagesPipeline = computed(() => pagesAffichees(pipelinePages.value, pagePipeline.value));
const pagesDocuments = computed(() => pagesAffichees(documentsPages.value, pageDocuments.value));

const allerPagePipeline = (page) => {
    pagePipeline.value = Math.min(Math.max(page, 1), pipelinePages.value);
};

const allerPageDocuments = (page) => {
    pageDocuments.value = Math.min(Math.max(page, 1), documentsPages.value);
};

watch(recherchePipeline, () => {
    pagePipeline.value = 1;
});
watch(rechercheDocuments, () => {
    pageDocuments.value = 1;
});
watch(pipelinePages, (total) => {
    if (pagePipeline.value > total) {
        pagePipeline.value = total;
    }
});
watch(documentsPages, (total) => {
    if (pageDocuments.value > total) {
        pageDocuments.value = total;
    }
});

const periodeLibelle = computed(() => {
    const mois = periode.value?.mois;
    if (!mois?.debut || !mois?.fin) {
        return 'Mois en cours';
    }
    return `${formatDate(mois.debut)} — ${formatDate(mois.fin)}`;
});

const indicateurs = computed(() => [
    {
        libelle: 'CA facturé du mois',
        valeur: formatMontant(statistiques.value.ca_mois),
        detail: `${statistiques.value.factures_mois || 0} facture(s) validée(s) · vente directe + BL convertis`,
        icone: TrendingUp,
        couleur: 'text-emerald-600',
        fond: 'bg-emerald-50',
    },
    {
        libelle: 'Réalisation mensuelle',
        valeur: `${formatNombre(objectifs.value.realisation_mensuelle, 1)} %`,
        detail: `Objectif : ${formatMontant(objectifs.value.objectif_mensuel)}`,
        icone: Target,
        couleur: 'text-blue-600',
        fond: 'bg-blue-50',
    },
    {
        libelle: 'Commission estimée',
        valeur: formatMontant(commissions.value.commission_totale),
        detail: `Taux global ${formatNombre(commissions.value.taux_commission_totale, 2)} % sur ${formatMontant(commissions.value.ca_mois)}`,
        icone: Wallet,
        couleur: 'text-amber-600',
        fond: 'bg-amber-50',
    },
    {
        libelle: 'Créances du mois',
        valeur: formatMontant(encaissement.value.en_creance),
        detail: `${encaissement.value.factures_soldees || 0} facture(s) soldée(s) ·${' '}${formatNombre(encaissement.value.taux_encaissement, 1)} % encaissés`,
        icone: BarChart3,
        couleur: 'text-rose-600',
        fond: 'bg-rose-50',
    },
]);

const encaissementDetails = computed(() => [
    { libelle: 'Acomptes', valeur: encaissement.value.acompte || 0 },
    { libelle: 'Avances', valeur: encaissement.value.avance || 0 },
    { libelle: 'Paiements', valeur: encaissement.value.paiements || 0 },
    { libelle: 'Avoirs', valeur: encaissement.value.avoirs || 0 },
    { libelle: 'Encaissé', valeur: encaissement.value.encaisse || 0 },
    { libelle: 'En créance', valeur: encaissement.value.en_creance || 0 },
]);

const chargerDonnees = async () => {
    chargement.value = true;
    erreur.value = '';

    try {
        const reponse = await axiosInstance.get('/api/dashboard-commercial');
        const donnees = reponse.data;

        commercial.value = donnees.commercial || null;
        statistiques.value = donnees.statistiques || {};
        proformas.value = donnees.documents_recents || donnees.proformas || [];
        factures.value = donnees.factures || [];
        commissions.value = donnees.commissions || {};
        objectifs.value = donnees.objectifs || {};
        topClients.value = donnees.topClients || [];
        graphique.value = donnees.graphique || [];
        classement.value = donnees.classement || {};
        pipeline.value = donnees.pipeline || {};
        sources.value = donnees.sources || [];
        encaissement.value = donnees.encaissement || {};
        periode.value = donnees.periode || {};

        pagePipeline.value = 1;
        pageDocuments.value = 1;
        chargement.value = false;
        await nextTick();
        dessinerGraphiques();
    } catch (e) {
        console.error('Erreur lors du chargement du tableau de bord :', e);
        erreur.value = e.response?.data?.error || 'Impossible de charger vos performances.';
    } finally {
        chargement.value = false;
    }
};

const dessinerGraphiques = () => {
    detruireGraphiques(graphiques);
    graphiques = [];

    const points = (graphique.value || []).map((point) => ({
        libelle: point.libelle || point.mois,
        ca_ttc: point.ca_ttc ?? point.ca,
        encaissements: point.encaissements || 0,
        creances: point.creances || 0,
    }));
    const clients = (topClients.value || []).map((client) => ({
        libelle: client.client,
        ca_ttc: client.total_ca || client.ca_total || 0,
    }));

    graphiques.push(
        creerGraphiqueEvolution(evolutionChart.value, points),
        creerGraphiqueBarres(clientsChart.value, clients),
        creerGraphiqueRepartition(sourcesChart.value, sources.value),
    );
};

const largeurProgression = (valeur) => `${Math.min(Math.max(Number(valeur) || 0, 0), 100)}%`;

const couleurProgression = (valeur) => {
    const pourcentage = Number(valeur) || 0;
    if (pourcentage >= 100) return 'bg-emerald-500';
    if (pourcentage >= 75) return 'bg-blue-500';
    if (pourcentage >= 50) return 'bg-amber-500';
    return 'bg-rose-500';
};

const medaille = (rang) => {
    if (rang === 1) return 'bg-amber-500';
    if (rang === 2) return 'bg-slate-400';
    if (rang === 3) return 'bg-orange-600';
    return 'bg-indigo-500';
};

const formatDate = (date) => {
    if (!date) return '—';
    const dateObjet = new Date(date);
    if (Number.isNaN(dateObjet.getTime())) return date;
    return dateObjet.toLocaleDateString('fr-FR');
};

const typeLabel = (type) =>
    ({
        proforma: 'Proforma',
        facture: 'Facture directe',
        facture_convertie: 'Facture BL',
        bon_commande: 'Bon de commande',
        bon_livraison: 'Bon de livraison',
    })[type] ||
    type ||
    'Document';

const typeBadge = (type) =>
    ({
        proforma: 'bg-indigo-50 text-indigo-700',
        facture: 'bg-emerald-50 text-emerald-700',
        facture_convertie: 'bg-teal-50 text-teal-700',
        bon_commande: 'bg-amber-50 text-amber-700',
        bon_livraison: 'bg-slate-100 text-slate-600',
    })[type] || 'bg-slate-100 text-slate-600';

const statutLabel = (statut) =>
    ({
        validee: 'Validé',
        valide: 'Validé',
        validée: 'Validé',
        confirme: 'Confirmé',
        confirmee: 'Confirmé',
        confirmée: 'Confirmé',
        en_attente: 'En attente',
        brouillon: 'Brouillon',
        annule: 'Annulé',
        annulee: 'Annulé',
        annulée: 'Annulé',
    })[statut] ||
    statut ||
    '—';

const statutBadge = (statut) =>
    ({
        validee: 'bg-emerald-50 text-emerald-700',
        valide: 'bg-emerald-50 text-emerald-700',
        validée: 'bg-emerald-50 text-emerald-700',
        confirme: 'bg-indigo-50 text-indigo-700',
        confirmee: 'bg-indigo-50 text-indigo-700',
        confirmée: 'bg-indigo-50 text-indigo-700',
        en_attente: 'bg-amber-50 text-amber-700',
        brouillon: 'bg-slate-100 text-slate-600',
        annule: 'bg-rose-50 text-rose-700',
        annulee: 'bg-rose-50 text-rose-700',
        annulée: 'bg-rose-50 text-rose-700',
    })[statut] || 'bg-slate-100 text-slate-600';

const ouvrirDetailDocument = async (document) => {
    documentSelectionne.value = document;
    documentDetail.value = null;
    erreurExport.value = '';
    chargementDetail.value = true;

    try {
        const typeParam = document.type_document ? `?type=${document.type_document}` : '';
        const reponse = await axiosInstance.get(`/api/dashboard-commercial/document/${document.id}${typeParam}`);
        documentDetail.value = reponse.data;
    } catch (e) {
        console.error('Erreur lors du chargement du document :', e);
        documentDetail.value = document;
    } finally {
        chargementDetail.value = false;
    }
};

const fermerDetailDocument = () => {
    documentSelectionne.value = null;
    documentDetail.value = null;
    erreurExport.value = '';
};

const routePdf = (type, id) =>
    ({
        proforma: `/proforma/${id}/imprimer`,
        bon_commande: `/api/bons-commande/${id}/pdf`,
        facture: `/api/factures-vente-direct/${id}/pdf`,
        facture_convertie: `/api/new-factures/${id}/pdf`,
        conversion_bordereau: `/api/new-factures/${id}/pdf`,
    })[type];

const exporterPDF = async (document) => {
    erreurExport.value = '';

    if (!document?.id) {
        erreurExport.value = 'Document invalide.';
        return;
    }

    const type = document.type_document || 'facture';
    const chemin =
        routePdf(type, document.id) ||
        (type.startsWith('facture') ? `/api/new-factures/${document.id}/pdf` : `/api/factures-vente-direct/${document.id}/pdf`);
    const url = getDownloadUrl(chemin);

    try {
        const reponse = await fetch(url, {
            method: 'GET',
            headers: { Accept: 'application/pdf, application/json' },
        });
        const typeContenu = reponse.headers.get('content-type') || '';

        if (!reponse.ok || typeContenu.includes('application/json')) {
            const donneesErreur = await reponse.json().catch(() => ({}));
            throw new Error(donneesErreur.error || donneesErreur.message || `Erreur serveur (${reponse.status})`);
        }
        if (!typeContenu.includes('application/pdf')) {
            throw new Error('Réponse serveur inattendue.');
        }
        window.open(url, '_blank');
    } catch (e) {
        console.error("Erreur lors de l'export PDF :", e);
        erreurExport.value = e.message || 'Impossible de générer le PDF.';
    }
};

onMounted(chargerDonnees);
onBeforeUnmount(() => detruireGraphiques(graphiques));
</script>
