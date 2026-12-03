<template>
    <div class="mx-auto max-w-7xl space-y-5 pb-6 text-slate-900">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-emerald-950 to-teal-950 px-5 py-6 shadow-xl sm:px-7">
            <div class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-teal-400/10 blur-3xl"></div>

            <div class="relative flex flex-wrap items-start justify-between gap-6">
                <div class="flex items-start gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-emerald-200 ring-1 ring-white/15 backdrop-blur">
                        <FolderKanban class="h-7 w-7" />
                    </div>
                    <div>
                        <p class="text-[10px] font-black tracking-[0.24em] text-emerald-300 uppercase">Pilotage de projets</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight text-white sm:text-3xl">Gestion de Projets</h1>
                        <p class="mt-1.5 max-w-xl text-sm leading-relaxed text-emerald-100/70">
                            Planifiez, structurez et exécutez vos projets. Étapes, tâches, ressources et suivi en temps réel.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col items-stretch gap-3 sm:items-end">
                    <div class="grid grid-cols-3 gap-2">
                        <div class="rounded-2xl bg-white/10 px-3 py-2 text-center ring-1 ring-white/10 backdrop-blur">
                            <p class="text-[9px] font-black tracking-wider text-emerald-200/70 uppercase">Total</p>
                            <p class="text-lg font-black text-white">{{ statistiques.total }}</p>
                        </div>
                        <div class="rounded-2xl bg-white/10 px-3 py-2 text-center ring-1 ring-white/10 backdrop-blur">
                            <p class="text-[9px] font-black tracking-wider text-emerald-200/70 uppercase">En cours</p>
                            <p class="text-lg font-black text-white">{{ statistiques.enCours }}</p>
                        </div>
                        <div class="rounded-2xl bg-white/10 px-3 py-2 text-center ring-1 ring-white/10 backdrop-blur">
                            <p class="text-[9px] font-black tracking-wider text-emerald-200/70 uppercase">Terminés</p>
                            <p class="text-lg font-black text-white">{{ statistiques.termine }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-sm font-black text-slate-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-emerald-50 disabled:opacity-60"
                        :disabled="enCours"
                        @click="ouvrirFormulaireProjet"
                    >
                        <Plus class="h-4 w-4" />
                        Nouveau projet
                    </button>
                </div>
            </div>
        </section>

        <nav class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/90 p-1.5 shadow-sm backdrop-blur">
            <div class="flex flex-wrap gap-1">
                <button
                    v-for="ongletDisponible in onglets"
                    :key="ongletDisponible.cle"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-bold transition sm:px-4"
                    :class="[
                        onglet === ongletDisponible.cle
                            ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20'
                            : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800',
                        ongletDisponible.cle !== 'liste' && !projetActifUuid ? 'opacity-45' : '',
                    ]"
                    @click="changerOnglet(ongletDisponible.cle)"
                >
                    <component :is="ongletDisponible.icone" class="h-4 w-4" />
                    {{ ongletDisponible.libelle }}
                    <span
                        v-if="ongletDisponible.cle === 'liste'"
                        class="rounded-full px-1.5 py-0.5 text-[10px] font-black"
                        :class="onglet === 'liste' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                    >
                        {{ projets.length }}
                    </span>
                </button>
            </div>

            <div v-if="onglet !== 'liste'" class="flex items-center gap-2 pr-1">
                <span class="hidden text-[10px] font-black tracking-wider text-slate-400 uppercase sm:inline">Projet actif</span>
                <select
                    v-model="projetActifUuid"
                    class="max-w-[260px] rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                    @change="selectionnerProjet"
                >
                    <option value="">Choisir un projet</option>
                    <option v-for="projet in projets" :key="projet.uuid" :value="projet.uuid">
                        {{ projet.code }} — {{ projet.libelle }}
                    </option>
                </select>
            </div>
        </nav>

        <div v-if="chargementGeneral" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="index in 3" :key="index" class="h-56 animate-pulse rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="h-4 w-24 rounded-full bg-slate-200"></div>
                    <div class="mt-4 h-5 w-3/4 rounded-full bg-slate-200"></div>
                    <div class="mt-2 h-3 w-full rounded-full bg-slate-100"></div>
                    <div class="mt-6 h-14 rounded-xl bg-slate-100"></div>
                </div>
            </div>
        </div>

        <template v-else>
            <div v-if="onglet === 'liste'" class="space-y-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative min-w-[220px] flex-1">
                            <Search class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="recherche"
                                type="search"
                                placeholder="Rechercher un projet par libellé ou code…"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-9 text-sm font-medium text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                @keyup.enter="chargerListe"
                            />
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="statutFiltre in statutsFiltre"
                                :key="statutFiltre.cle"
                                type="button"
                                class="rounded-xl px-3 py-2 text-[11px] font-bold transition"
                                :class="
                                    filtreStatut === statutFiltre.cle
                                        ? 'bg-slate-900 text-white shadow-sm'
                                        : 'bg-slate-50 text-slate-500 hover:bg-slate-100 hover:text-slate-700'
                                "
                                @click="filtreStatut = statutFiltre.cle"
                            >
                                {{ statutFiltre.libelle }}
                            </button>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-[11px] font-bold transition"
                            :class="afficherArchives ? 'border-amber-300 bg-amber-50 text-amber-700' : 'border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-800'"
                            @click="basculerArchives"
                        >
                            <FolderArchive class="h-3.5 w-3.5" />
                            {{ afficherArchives ? 'Voir actifs' : 'Archivés' }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-500 transition hover:bg-slate-50 hover:text-slate-800"
                            @click="chargerListe"
                        >
                            <RotateCw class="h-3.5 w-3.5" :class="chargementListe ? 'animate-spin' : ''" />
                            Actualiser
                        </button>
                    </div>
                </div>

                <ProjetListe
                    :projets="projetsFiltres"
                    :meta="meta"
                    :loading="chargementListe"
                    :projet-actif-uuid="projetActifUuid"
                    :afficher-archives="afficherArchives"
                    @creer="ouvrirFormulaireProjet"
                    @ouvrir="ouvrirProjet"
                    @action="demanderAction"
                />

                <section
                    v-if="projetActif"
                    ref="detailProjet"
                    class="animate-in fade-in slide-in-from-bottom-3 scroll-mt-4 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm duration-300"
                >
                    <header class="border-b border-slate-100 bg-gradient-to-r from-emerald-50 via-teal-50/40 to-white px-5 py-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-lg bg-white px-2 py-1 font-mono text-[11px] font-bold text-slate-600 ring-1 ring-slate-200">
                                        {{ projetActif.code }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide" :class="statutProjetClass(projetActif.statut)">
                                        <span class="h-1.5 w-1.5 rounded-full" :class="statutProjetDot(projetActif.statut)"></span>
                                        {{ libelleStatutProjet(projetActif.statut) }}
                                    </span>
                                </div>
                                <h2 class="mt-2 text-xl font-black tracking-tight text-slate-900">{{ projetActif.libelle }}</h2>
                                <p v-if="projetActif.description" class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-600">
                                    {{ projetActif.description }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-if="projetActif.statut === 'en_cours'"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold transition"
                                    :class="projetActif.interruption_auto ? 'border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                                    :disabled="enCours"
                                    @click="basculerInterruptionAuto"
                                >
                                    <AlarmClock class="h-3.5 w-3.5" />
                                    {{ projetActif.interruption_auto ? 'Interruption auto activée' : 'Interruption auto' }}
                                </button>
                                <button
                                    v-if="projetActif.statut === 'en_cours'"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-white px-3.5 py-2 text-xs font-bold text-amber-700 transition hover:bg-amber-50"
                                    @click="demanderAction('interrompre', projetActif)"
                                >
                                    <CircleStop class="h-3.5 w-3.5" />
                                    Interrompre
                                </button>
                                <button
                                    v-if="!projetActif.archived_at && (projetActif.statut === 'en_cours' || projetActif.statut === 'brouillon')"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-white px-3.5 py-2 text-xs font-bold text-sky-700 transition hover:bg-sky-50"
                                    @click="demanderAction('arreter', projetActif)"
                                >
                                    <Square class="h-3.5 w-3.5" />
                                    Arrêter
                                </button>
                                <button
                                    v-if="!projetActif.archived_at"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
                                    @click="demanderAction('archiver', projetActif)"
                                >
                                    <Archive class="h-3.5 w-3.5" />
                                    Archiver
                                </button>
                                <button
                                    v-if="projetActif.archived_at"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3.5 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50"
                                    @click="demanderAction('desarchiver', projetActif)"
                                >
                                    <ArchiveRestore class="h-3.5 w-3.5" />
                                    Désarchiver
                                </button>
                                <button
                                    v-if="estModifiable"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
                                    @click="ouvrirEditionProjet"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                    Modifier le projet
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-700 disabled:opacity-50"
                                    :disabled="!estModifiable"
                                    @click="ouvrirFormulaireStructure('etape')"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                    Ajouter une étape
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
                                    @click="onglet = 'gantt'; chargerVueActive()"
                                >
                                    <ChartGantt class="h-3.5 w-3.5" />
                                    Voir le planning
                                </button>
                            </div>
                        </div>
                    </header>

                    <div class="grid gap-3 px-5 py-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5">
                            <div class="flex items-center gap-2 text-slate-400">
                                <Clock3 class="h-4 w-4" />
                                <p class="text-[10px] font-black tracking-wider uppercase">Effort cumulé</p>
                            </div>
                            <p class="mt-2 text-lg font-black text-slate-900">{{ formatMinutes(projetActif.resume?.effort_minutes ?? 0) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5">
                            <div class="flex items-center gap-2 text-slate-400">
                                <CalendarDays class="h-4 w-4" />
                                <p class="text-[10px] font-black tracking-wider uppercase">Période couverte</p>
                            </div>
                            <p class="mt-2 text-sm font-black text-slate-900">
                                {{ formatDate(projetActif.resume?.periode_debut) }}
                                <span class="px-1 text-slate-300">→</span>
                                {{ formatDate(projetActif.resume?.periode_fin) }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5">
                            <div class="flex items-center gap-2 text-slate-400">
                                <Gauge class="h-4 w-4" />
                                <p class="text-[10px] font-black tracking-wider uppercase">Durée calendaire</p>
                            </div>
                            <p class="mt-2 text-lg font-black text-slate-900">{{ formatMinutes(projetActif.resume?.periode_minutes ?? 0) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5">
                            <div class="flex items-center justify-between gap-2 text-slate-400">
                                <div class="flex items-center gap-2">
                                    <ListChecks class="h-4 w-4" />
                                    <p class="text-[10px] font-black tracking-wider uppercase">Avancement</p>
                                </div>
                                <span class="text-[11px] font-black text-emerald-700">{{ pourcentageProjet }} %</span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 transition-all duration-500" :style="{ width: `${pourcentageProjet}%` }"></div>
                            </div>
                        </div>
                    </div>

                    <p v-if="projetActif.motif_annulation" class="mx-5 mb-4 rounded-2xl border border-rose-100 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                        Motif d’annulation : {{ projetActif.motif_annulation }}
                    </p>

                    <div class="border-t border-slate-100 px-5 py-5">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Structure du projet</h3>
                                <p class="text-[11px] font-semibold text-slate-500">
                                    {{ projetActif.etapes?.length ?? 0 }} étape(s) · {{ projetActif.taches_count ?? totalTachesProjet }} tâche(s)
                                </p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">
                                Codes hiérarchiques projet → étape → tâche
                            </span>
                        </div>

                        <div v-if="!projetActif.etapes?.length" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-8 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-600 ring-1 ring-slate-200">
                                <Layers3 class="h-6 w-6" />
                            </div>
                            <p class="mt-3 text-sm font-bold text-slate-800">Aucune étape pour l’instant</p>
                            <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                                Ajoutez une étape puis des tâches. Un projet ne peut être démarré qu’avec au moins une étape et une tâche.
                            </p>
                            <button
                                type="button"
                                class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:opacity-50"
                                :disabled="!estModifiable"
                                @click="ouvrirFormulaireStructure('etape')"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                Ajouter la première étape
                            </button>
                        </div>

                        <div v-else class="space-y-3">
                            <article
                                v-for="(etape, indexEtape) in projetActif.etapes ?? []"
                                :key="etape.uuid"
                                class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-emerald-200 hover:shadow-md"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-xs font-black text-white shadow-sm">
                                            {{ String(indexEtape + 1).padStart(2, '0') }}
                                        </span>
                                        <div>
                                            <p class="font-mono text-[10px] font-bold text-slate-400">{{ etape.code }}</p>
                                            <h4 class="text-sm font-black text-slate-900">{{ etape.libelle }}</h4>
                                            <p v-if="etape.description" class="mt-0.5 text-xs text-slate-500">{{ etape.description }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide" :class="statutEtapeClass(etape.statut)">
                                            {{ libelleStatutEtape(etape.statut) }}
                                        </span>
                                        <button
                                            v-if="estModifiable"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                                            title="Modifier l’étape"
                                            @click="ouvrirEditionEtape(etape)"
                                        >
                                            <Pencil class="h-3 w-3" />
                                            Modifier
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 disabled:opacity-50"
                                            :disabled="!estModifiable"
                                            @click="ouvrirFormulaireStructure('tache', etape.uuid)"
                                        >
                                            <Plus class="h-3 w-3" />
                                            Tâche
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-3 space-y-1.5">
                                    <div
                                        v-for="tache in etape.taches ?? []"
                                        :key="tache.uuid"
                                        class="group flex w-full flex-wrap items-center justify-between gap-3 rounded-xl border border-transparent bg-slate-50/80 px-3 py-2.5 text-left transition hover:border-slate-200 hover:bg-white hover:shadow-sm"
                                    >
                                        <button type="button" class="flex min-w-0 flex-1 items-center gap-3 text-left" @click="ouvrirTache(tache)">
                                            <span class="h-2 w-2 shrink-0 rounded-full" :class="statutTacheDot(tache.statut)"></span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-slate-800">
                                                    <span class="mr-2 font-mono text-[10px] font-semibold text-slate-400">{{ tache.code }}</span>
                                                    {{ tache.libelle }}
                                                </p>
                                                <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[10px] font-semibold text-slate-400">
                                                    <span class="inline-flex items-center gap-1">
                                                        <CalendarDays class="h-3 w-3" />
                                                        {{ formatDate(tache.date_debut_prevue ?? tache.date_debut_reelle) }}
                                                        <span v-if="tache.date_fin_prevue || tache.date_fin_reelle"> → {{ formatDate(tache.date_fin_prevue ?? tache.date_fin_reelle) }}</span>
                                                    </span>
                                                    <span class="inline-flex items-center gap-1">
                                                        <Clock3 class="h-3 w-3" />
                                                        {{ formatMinutes(tache.duree_estimee_minutes ?? 0) }}
                                                    </span>
                                                    <span v-if="tache.demarrage_auto && tache.statut === 'a_faire'" class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-1.5 py-0.5 text-amber-700">
                                                        <AlarmClock class="h-3 w-3" />
                                                        Auto
                                                    </span>
                                                    <span v-if="estEnRetard(tache)" class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-1.5 py-0.5 text-rose-700">
                                                        En retard
                                                    </span>
                                                    <span v-if="tache.utilisateurs?.length" class="inline-flex items-center gap-1">
                                                        <Users class="h-3 w-3" />
                                                        {{ tache.utilisateurs.length }}
                                                    </span>
                                                </div>
                                            </div>
                                        </button>
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <div v-if="tache.utilisateurs?.length" class="hidden -space-x-1.5 sm:flex">
                                                <span
                                                    v-for="utilisateur in tache.utilisateurs.slice(0, 3)"
                                                    :key="utilisateur.uuid"
                                                    class="flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-slate-200 text-[9px] font-black text-slate-600"
                                                    :title="utilisateur.name"
                                                >
                                                    {{ initiales(utilisateur.name) }}
                                                </span>
                                            </div>
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-black uppercase tracking-wide" :class="statutTacheClass(tache.statut)">
                                                {{ libelleStatutTache(tache.statut) }}
                                            </span>

                                            <button
                                                v-if="tache.statut === 'a_faire'"
                                                type="button"
                                                class="action-btn hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                                                title="Démarrer la tâche"
                                                :disabled="enCours"
                                                @click.stop="demarrerTacheRapide(tache)"
                                            >
                                                <Play class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="tache.statut === 'a_faire'"
                                                type="button"
                                                class="action-btn"
                                                :class="tache.demarrage_auto ? 'border-amber-300 bg-amber-50 text-amber-700' : 'hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700'"
                                                :title="tache.demarrage_auto ? 'Désactiver le démarrage automatique' : 'Activer le démarrage automatique à l’heure prévue'"
                                                :disabled="enCours"
                                                @click.stop="basculerDemarrageAuto(tache)"
                                            >
                                                <AlarmClock class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="tache.statut === 'en_cours'"
                                                type="button"
                                                class="action-btn hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700"
                                                title="Mettre en pause"
                                                :disabled="enCours"
                                                @click.stop="changerStatutTacheRapide(tache, 'en_attente_cloture')"
                                            >
                                                <Pause class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="tache.statut === 'en_cours' || tache.statut === 'en_attente_cloture'"
                                                type="button"
                                                class="action-btn hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700"
                                                title="Clôturer la tâche"
                                                :disabled="enCours"
                                                @click.stop="ouvrirCloture(tache)"
                                            >
                                                <CheckCircle2 class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="tache.statut === 'en_attente_cloture'"
                                                type="button"
                                                class="action-btn hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                                                title="Reprendre la tâche"
                                                :disabled="enCours"
                                                @click.stop="changerStatutTacheRapide(tache, 'en_cours')"
                                            >
                                                <RotateCcw class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="tache.statut === 'en_cours' || tache.statut === 'en_attente_cloture'"
                                                type="button"
                                                class="action-btn hover:border-slate-400 hover:bg-slate-100 hover:text-slate-700"
                                                title="Arrêter (remettre à faire)"
                                                :disabled="enCours"
                                                @click.stop="changerStatutTacheRapide(tache, 'a_faire')"
                                            >
                                                <CircleStop class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="tache.statut === 'a_faire'"
                                                type="button"
                                                class="action-btn hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700"
                                                title="Supprimer la tâche"
                                                :disabled="enCours"
                                                @click.stop="supprimerTacheRapide(tache)"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>

                                            <button
                                                type="button"
                                                class="action-btn hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                                                title="Ouvrir le détail"
                                                @click.stop="ouvrirTache(tache)"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                    <p v-if="!etape.taches?.length" class="rounded-xl border border-dashed border-slate-200 px-3 py-3 text-center text-[11px] font-semibold text-slate-400">
                                        Aucune tâche dans cette étape.
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>
            </div>

            <div v-else-if="onglet === 'gantt'" class="space-y-4">
                <div v-if="!projetActifUuid" class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <ChartGantt class="h-7 w-7" />
                    </div>
                    <h3 class="mt-4 text-base font-black text-slate-900">Aucun projet sélectionné</h3>
                    <p class="mt-1 text-sm text-slate-500">Choisissez un projet dans le sélecteur pour afficher son planning.</p>
                </div>
                <template v-else-if="gantt">
                    <VueGantt :gantt="gantt" @select="ouvrirTache" />
                </template>
                <div v-else class="rounded-3xl border border-slate-200 bg-white p-10 text-center">
                    <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600"></div>
                    <p class="mt-3 text-sm font-semibold text-slate-500">Chargement du planning…</p>
                </div>
            </div>

            <div v-else class="space-y-4">
                <div v-if="!projetActifUuid" class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <Columns3 class="h-7 w-7" />
                    </div>
                    <h3 class="mt-4 text-base font-black text-slate-900">Aucun projet sélectionné</h3>
                    <p class="mt-1 text-sm text-slate-500">Choisissez un projet dans le sélecteur pour afficher son tableau.</p>
                </div>
                <template v-else-if="board">
                    <TableauTrello :board="board" @select="ouvrirTache" @move="deplacerTache" />
                </template>
                <div v-else class="rounded-3xl border border-slate-200 bg-white p-10 text-center">
                    <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-emerald-200 border-t-emerald-600"></div>
                    <p class="mt-3 text-sm font-semibold text-slate-500">Chargement du tableau…</p>
                </div>
            </div>
        </template>

        <ProjetFormModal
            v-if="formulaireProjet"
            :code="codeProjet"
            :agences="agences"
            :projet="projetEdition"
            @cancel="formulaireProjet = false; projetEdition = null"
            @submit="enregistrerProjet"
        />

        <StructureFormModal
            v-if="formulaireStructure"
            :type="formulaireStructure.type"
            :code="formulaireStructure.initial?.code ?? codeStructure"
            :initial="formulaireStructure.initial"
            @cancel="formulaireStructure = null"
            @submit="enregistrerStructure"
        />

        <div
            v-if="clotureModal"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/45 p-4 backdrop-blur-sm"
            @click.self="clotureModal = null"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                <header class="bg-gradient-to-r from-slate-950 via-emerald-950 to-teal-950 px-5 py-4 text-white">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-emerald-200 ring-1 ring-white/15">
                            <ClipboardCheck class="h-5 w-5" />
                        </div>
                        <div>
                            <p class="text-[10px] font-black tracking-[0.22em] text-emerald-300 uppercase">Rapport de clôture</p>
                            <h3 class="text-base font-black tracking-tight">Clôturer la tâche</h3>
                        </div>
                    </div>
                </header>
                <div class="space-y-4 px-5 py-5">
                    <p class="text-sm text-slate-600">
                        Tâche : <span class="font-bold text-slate-900">{{ clotureModal.tache.libelle }}</span>
                    </p>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-black tracking-wider text-slate-500 uppercase" for="cloture-travaux">
                            Travaux réalisés <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="cloture-travaux"
                            v-model="clotureModal.travaux_realises"
                            rows="4"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            placeholder="Décrivez les travaux réalisés (10 caractères minimum)"
                        ></textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-black tracking-wider text-slate-500 uppercase" for="cloture-observations">
                            Observations
                        </label>
                        <textarea
                            id="cloture-observations"
                            v-model="clotureModal.observations"
                            rows="2"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            placeholder="Observations éventuelles"
                        ></textarea>
                    </div>
                </div>
                <footer class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/80 px-5 py-4">
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2 text-sm font-bold text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                        @click="clotureModal = null"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2 text-sm font-black text-white shadow-sm transition hover:bg-sky-700 disabled:opacity-50"
                        :disabled="enCours"
                        @click="soumettreCloture"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        Clôturer
                    </button>
                </footer>
            </div>
        </div>

        <ConfirmModal
            v-if="confirmation"
            :title="confirmation.title"
            :message="confirmation.message"
            :confirm-label="confirmation.confirmLabel"
            :require-motif="confirmation.requireMotif"
            :danger="confirmation.danger"
            @cancel="annulerConfirmation"
            @confirm="confirmerAction"
        />

        <TacheDrawer
            v-if="tacheSelectionnee && projetActifUuid"
            :key="tacheSelectionnee.uuid"
            :tache="tacheSelectionnee"
            :projet-uuid="projetActifUuid"
            :utilisateurs="utilisateurs"
            :articles="articles"
            @close="tacheSelectionnee = null"
            @updated="apresMutation"
        />
    </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import ConfirmModal from './ConfirmModal.vue';
import ProjetFormModal from './ProjetFormModal.vue';
import ProjetListe from './ProjetListe.vue';
import StructureFormModal from './StructureFormModal.vue';
import TableauTrello from './TableauTrello.vue';
import TacheDrawer from './TacheDrawer.vue';
import VueGantt from './VueGantt.vue';
import { useProjets } from '@/composables/useProjets';
import type { BoardData, EtapeProjetData, GanttData, ProjetData, TacheProjetData } from '@/types/projets';
import {
    AlarmClock,
    Archive,
    ArchiveRestore,
    CalendarDays,
    ChartGantt,
    CheckCircle2,
    CircleStop,
    ClipboardCheck,
    Clock3,
    Columns3,
    FolderArchive,
    FolderKanban,
    Gauge,
    Layers3,
    List,
    ListChecks,
    Pause,
    Pencil,
    Play,
    Plus,
    RotateCcw,
    RotateCw,
    Search,
    Square,
    Trash2,
    Users,
} from 'lucide-vue-next';

defineEmits<{
    fermer: [];
}>();

const api = useProjets();

const onglets = [
    { cle: 'liste', libelle: 'Liste', icone: List },
    { cle: 'gantt', libelle: 'Gantt', icone: ChartGantt },
    { cle: 'trello', libelle: 'Trello', icone: Columns3 },
] as const;

const statutsFiltre = [
    { cle: '', libelle: 'Tous' },
    { cle: 'brouillon', libelle: 'Brouillon' },
    { cle: 'en_cours', libelle: 'En cours' },
    { cle: 'termine', libelle: 'Terminé' },
    { cle: 'annule', libelle: 'Annulé' },
] as const;

type Onglet = (typeof onglets)[number]['cle'];

interface Confirmation {
    title: string;
    message: string;
    confirmLabel?: string;
    requireMotif?: boolean;
    danger?: boolean;
    run: (motif: string) => Promise<unknown>;
    onCancel?: () => void;
}

interface ApiError {
    response?: { data?: { message?: string; errors?: Record<string, string[]> } };
}

const onglet = ref<Onglet>('liste');
const projets = ref<ProjetData[]>([]);
const meta = ref<Record<string, number>>({});
const recherche = ref('');
const filtreStatut = ref('');
const afficherArchives = ref(false);
const chargementGeneral = ref(true);
const chargementListe = ref(false);
const enCours = ref(false);
const projetActifUuid = ref('');
const projetActif = ref<ProjetData | null>(null);
const gantt = ref<GanttData | null>(null);
const board = ref<BoardData | null>(null);
const tacheSelectionnee = ref<TacheProjetData | null>(null);
const detailProjet = ref<HTMLElement | null>(null);
const demarragesAutoEnCours = new Set<string>();
let intervalDemarrageAuto: number | undefined;
const formulaireProjet = ref(false);
const projetEdition = ref<ProjetData | null>(null);
const formulaireStructure = ref<{ type: 'etape' | 'tache'; etapeUuid?: string; initial?: EtapeProjetData | TacheProjetData | null } | null>(null);
const confirmation = ref<Confirmation | null>(null);
const clotureModal = ref<{ tache: TacheProjetData; travaux_realises: string; observations: string } | null>(null);
const codeProjet = ref('');
const agences = ref<Array<Record<string, unknown>>>([]);
const utilisateurs = ref<Array<Record<string, unknown>>>([]);
const articles = ref<Array<Record<string, unknown>>>([]);

const estModifiable = computed(() =>
    projetActif.value ? ['brouillon', 'en_cours'].includes(projetActif.value.statut) : false
);

const projetsFiltres = computed(() =>
    filtreStatut.value ? projets.value.filter((projet) => projet.statut === filtreStatut.value) : projets.value
);

const statistiques = computed(() => ({
    total: projets.value.length,
    enCours: projets.value.filter((projet) => projet.statut === 'en_cours').length,
    termine: projets.value.filter((projet) => projet.statut === 'termine').length,
}));

const totalTachesProjet = computed(
    () => projetActif.value?.etapes?.reduce((total, etape) => total + (etape.taches?.length ?? 0), 0) ?? 0
);

const pourcentageProjet = computed(() => {
    const projet = projetActif.value;
    if (!projet) {
        return 0;
    }

    if (projet.statut === 'termine') {
        return 100;
    }

    const total = projet.resume?.total_taches ?? totalTachesProjet.value;
    const terminees = projet.resume?.taches_terminees ?? 0;

    return total > 0 ? Math.round((terminees / total) * 100) : 0;
});

const codeStructure = computed(() => {
    if (!formulaireStructure.value || !projetActif.value) {
        return '';
    }

    if (formulaireStructure.value.type === 'etape') {
        const prochain = (projetActif.value.etapes?.length ?? 0) + 1;
        return `${projetActif.value.code}-E${String(prochain).padStart(2, '0')}`;
    }

    const etape = projetActif.value.etapes?.find((item) => item.uuid === formulaireStructure.value?.etapeUuid);
    if (!etape) {
        return '';
    }

    const prochain = (etape.taches?.length ?? 0) + 1;
    return `${etape.code}-T${String(prochain).padStart(2, '0')}`;
});

function messageErreur(error: unknown): string {
    const donnees = (error as ApiError)?.response?.data;
    if (donnees?.errors) {
        return Object.values(donnees.errors).flat().join(' ');
    }

    return donnees?.message ?? 'Une erreur est survenue.';
}

function notifierSucces(message: string): void {
    window.$toast?.success(message);
}

function notifierErreur(error: unknown): void {
    window.$toast?.error(messageErreur(error));
}

function messageSucces(reponse: unknown, fallback: string): string {
    if (reponse && typeof reponse === 'object' && 'message' in reponse) {
        return String((reponse as { message: unknown }).message ?? fallback);
    }

    return fallback;
}

async function chargerListe(): Promise<void> {
    chargementListe.value = true;
    try {
        const params: Record<string, unknown> = {};
        if (recherche.value) params.search = recherche.value;
        if (afficherArchives.value) params.archives = true;
        const reponse = await api.listProjets(params);
        projets.value = reponse.data ?? [];
        meta.value = reponse.meta ?? {};
    } catch (error) {
        notifierErreur(error);
    } finally {
        chargementListe.value = false;
    }
}

async function basculerArchives(): Promise<void> {
    afficherArchives.value = !afficherArchives.value;
    projetActifUuid.value = '';
    projetActif.value = null;
    gantt.value = null;
    board.value = null;
    await chargerListe();
}

async function chargerProjet(uuid: string): Promise<void> {
    if (!uuid) {
        projetActif.value = null;
        return;
    }

    try {
        const reponse = await api.getProjet(uuid);
        projetActif.value = reponse.projet;
    } catch (error) {
        notifierErreur(error);
    }
}

async function chargerVueActive(): Promise<void> {
    if (!projetActifUuid.value) {
        return;
    }

    try {
        if (onglet.value === 'gantt' && !gantt.value) {
            gantt.value = await api.getGantt(projetActifUuid.value);
        }
        if (onglet.value === 'trello' && !board.value) {
            board.value = await api.getBoard(projetActifUuid.value);
        }
    } catch (error) {
        notifierErreur(error);
    }
}

function changerOnglet(nouvelOnglet: Onglet): void {
    if (nouvelOnglet !== 'liste' && !projetActifUuid.value) {
        window.$toast?.warning('Sélectionnez d’abord un projet.');
        return;
    }

    onglet.value = nouvelOnglet;
    void chargerVueActive();
}

async function selectionnerProjet(): Promise<void> {
    gantt.value = null;
    board.value = null;
    tacheSelectionnee.value = null;
    await chargerProjet(projetActifUuid.value);
    await chargerVueActive();
}

async function ouvrirProjet(projet: ProjetData): Promise<void> {
    projetActifUuid.value = projet.uuid;
    gantt.value = null;
    board.value = null;
    await chargerProjet(projet.uuid);
    await nextTick();
    detailProjet.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function ouvrirTache(tache: TacheProjetData): Promise<void> {
    if (!projetActifUuid.value) {
        return;
    }

    await chargerProjet(projetActifUuid.value);
    const tacheComplete = projetActif.value?.etapes?.flatMap((etape) => etape.taches ?? []).find((item) => item.uuid === tache.uuid);
    tacheSelectionnee.value = tacheComplete ?? tache;
}

async function apresMutation(): Promise<void> {
    await chargerListe();
    if (projetActifUuid.value) {
        await chargerProjet(projetActifUuid.value);
    }
    gantt.value = null;
    board.value = null;
    await chargerVueActive();
    if (tacheSelectionnee.value) {
        const tache = projetActif.value?.etapes?.flatMap((etape) => etape.taches ?? []).find((item) => item.uuid === tacheSelectionnee.value?.uuid);
        if (tache) {
            tacheSelectionnee.value = tache;
        }
    }
}

async function ouvrirFormulaireProjet(): Promise<void> {
    projetEdition.value = null;
    try {
        codeProjet.value = await api.getCodes('projet');
        formulaireProjet.value = true;
    } catch (error) {
        notifierErreur(error);
    }
}

function ouvrirEditionProjet(): void {
    if (!projetActif.value) {
        return;
    }

    projetEdition.value = projetActif.value;
    codeProjet.value = projetActif.value.code;
    formulaireProjet.value = true;
}

async function enregistrerProjet(payload: Record<string, unknown>): Promise<void> {
    const edition = projetEdition.value;
    formulaireProjet.value = false;
    projetEdition.value = null;
    enCours.value = true;

    try {
        if (edition) {
            const reponse = await api.updateProjet(edition.uuid, payload);
            notifierSucces(messageSucces(reponse, 'Projet mis à jour avec succès.'));
        } else {
            const reponse = await api.createProjet(payload);
            notifierSucces(messageSucces(reponse, 'Projet créé avec succès.'));
            await apresMutation();
            await ouvrirProjet(reponse.projet);
            return;
        }

        await apresMutation();
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

function ouvrirFormulaireStructure(type: 'etape' | 'tache', etapeUuid?: string): void {
    if (!projetActif.value) {
        window.$toast?.warning('Sélectionnez d’abord un projet.');
        return;
    }

    formulaireStructure.value = { type, etapeUuid };
}

function ouvrirEditionEtape(etape: EtapeProjetData): void {
    formulaireStructure.value = { type: 'etape', initial: etape };
}

async function enregistrerStructure(payload: Record<string, unknown>): Promise<void> {
    const formulaire = formulaireStructure.value;
    if (!formulaire || !projetActifUuid.value) {
        return;
    }

    formulaireStructure.value = null;
    enCours.value = true;
    try {
        let reponse: { message?: string };

        if (formulaire.type === 'etape') {
            reponse = formulaire.initial
                ? await api.updateEtape(formulaire.initial.uuid, payload)
                : await api.addEtape(projetActifUuid.value, payload);
        } else {
            reponse = formulaire.initial
                ? await api.updateTache(formulaire.initial.uuid, payload)
                : await api.addTache(formulaire.etapeUuid ?? '', payload);
        }

        const fallback = formulaire.initial
            ? formulaire.type === 'etape'
                ? 'Étape mise à jour.'
                : 'Tâche mise à jour.'
            : formulaire.type === 'etape'
              ? 'Étape ajoutée.'
              : 'Tâche ajoutée.';

        notifierSucces(messageSucces(reponse, fallback));
        await apresMutation();
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

function demanderAction(action: string, projet: ProjetData): void {
    if (action === 'voir') {
        void ouvrirProjet(projet);
        return;
    }

    const actions: Record<string, Confirmation> = {
        demarrer: {
            title: 'Démarrer le projet',
            message: `Confirmez le démarrage de « ${projet.libelle} ». Le projet doit contenir au moins une étape et une tâche.`,
            confirmLabel: 'Démarrer',
            run: async () => api.demarrerProjet(projet.uuid),
        },
        annuler: {
            title: 'Annuler le projet',
            message: `Confirmez l’annulation de « ${projet.libelle} ». Cette action est définitive et nécessite un motif.`,
            confirmLabel: 'Annuler le projet',
            requireMotif: true,
            danger: true,
            run: async (motif) => api.annulerProjet(projet.uuid, motif),
        },
        interrompre: {
            title: 'Interrompre le projet',
            message: `Confirmez l’interruption de « ${projet.libelle} ». Le projet sera arrêté et un motif est requis.`,
            confirmLabel: 'Interrompre',
            requireMotif: true,
            danger: true,
            run: async (motif) => api.annulerProjet(projet.uuid, motif),
        },
        arreter: {
            title: 'Arrêter le projet',
            message: `Confirmez l’arrêt de « ${projet.libelle} ». Toutes les tâches ouvertes seront clôturées automatiquement.`,
            confirmLabel: 'Arrêter le projet',
            danger: true,
            run: async () => api.arreterProjet(projet.uuid),
        },
        archiver: {
            title: 'Archiver le projet',
            message: `« ${projet.libelle} » sera retiré de la vue principale. Vous pourrez le désarchiver depuis la section Archives.`,
            confirmLabel: 'Archiver',
            run: async () => api.archiverProjet(projet.uuid),
        },
        desarchiver: {
            title: 'Désarchiver le projet',
            message: `« ${projet.libelle} » sera remis dans la vue principale.`,
            confirmLabel: 'Désarchiver',
            run: async () => api.desarchiverProjet(projet.uuid),
        },
        cloner: {
            title: 'Cloner le projet',
            message: `Une copie de « ${projet.libelle} » sera créée avec de nouveaux codes. Confirmez ?`,
            confirmLabel: 'Cloner',
            run: async () => api.clonerProjet(projet.uuid),
        },
        supprimer: {
            title: 'Supprimer le projet',
            message: `Confirmez la suppression définitive de « ${projet.libelle} » et de toute sa structure.`,
            confirmLabel: 'Supprimer',
            danger: true,
            run: async () => api.supprimerProjet(projet.uuid),
        },
    };

    if (actions[action]) {
        confirmation.value = actions[action];
    }
}

function annulerConfirmation(): void {
    confirmation.value?.onCancel?.();
    confirmation.value = null;
}

async function confirmerAction(motif: string): Promise<void> {
    const action = confirmation.value;
    if (!action) {
        return;
    }

    confirmation.value = null;
    enCours.value = true;
    try {
        const reponse = await action.run(motif);
        notifierSucces(messageSucces(reponse, 'Action effectuée avec succès.'));
        await apresMutation();
        if (projetActifUuid.value && !projets.value.some((projet) => projet.uuid === projetActifUuid.value)) {
            projetActifUuid.value = '';
            projetActif.value = null;
        }
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

async function deplacerTache(tache: TacheProjetData, statut: string): Promise<void> {
    try {
        const reponse = await api.changerStatutTache(tache.uuid, statut);
        notifierSucces(messageSucces(reponse, 'Statut de la tâche mis à jour.'));
        await apresMutation();
    } catch (error) {
        notifierErreur(error);
    }
}

function ouvrirCloture(tache: TacheProjetData): void {
    clotureModal.value = {
        tache,
        travaux_realises: '',
        observations: '',
    };
}

function soumettreCloture(): void {
    const modal = clotureModal.value;
    if (!modal) {
        return;
    }

    const travaux = modal.travaux_realises.trim();
    if (travaux.length < 10) {
        notifierErreur('Décrivez les travaux réalisés en au moins 10 caractères.');
        return;
    }

    const payload = {
        travaux_realises: travaux,
        observations: modal.observations.trim() || null,
    };
    const tache = modal.tache;
    clotureModal.value = null;

    confirmation.value = {
        title: 'Confirmer la clôture',
        message: `Clôturer « ${tache.libelle} » ? Cette action enregistrera le rapport et terminera la tâche.`,
        confirmLabel: 'Clôturer',
        run: async () => api.cloturerTache(tache.uuid, payload),
    };
}

function demarrerTacheRapide(tache: TacheProjetData): void {
    confirmation.value = {
        title: 'Démarrer la tâche',
        message: `Confirmez le démarrage manuel de « ${tache.libelle} ».`,
        confirmLabel: 'Démarrer',
        run: async () => api.demarrerTache(tache.uuid),
    };
}

async function changerStatutTacheRapide(tache: TacheProjetData, statut: string): Promise<void> {
    if (statut === 'a_faire' && tache.statut !== 'a_faire') {
        confirmation.value = {
            title: 'Arrêter la tâche',
            message: `Remettre « ${tache.libelle} » à faire ? Le statut sera réinitialisé.`,
            confirmLabel: 'Arrêter',
            danger: true,
            run: async () => api.changerStatutTache(tache.uuid, statut),
        };

        return;
    }

    enCours.value = true;
    try {
        const reponse = await api.changerStatutTache(tache.uuid, statut);
        notifierSucces(messageSucces(reponse, 'Statut de la tâche mis à jour.'));
        await apresMutation();
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

async function basculerDemarrageAuto(tache: TacheProjetData): Promise<void> {
    enCours.value = true;
    try {
        const reponse = await api.updateTache(tache.uuid, { demarrage_auto: !tache.demarrage_auto });
        notifierSucces(messageSucces(reponse, !tache.demarrage_auto ? 'Démarrage automatique activé.' : 'Démarrage automatique désactivé.'));
        await apresMutation();
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

async function basculerInterruptionAuto(): Promise<void> {
    if (!projetActif.value) {
        return;
    }

    enCours.value = true;
    try {
        const reponse = await api.updateProjet(projetActif.value.uuid, {
            interruption_auto: !projetActif.value.interruption_auto,
        });
        notifierSucces(messageSucces(reponse, !projetActif.value.interruption_auto ? 'Interruption automatique activée.' : 'Interruption automatique désactivée.'));
        await apresMutation();
    } catch (error) {
        notifierErreur(error);
    } finally {
        enCours.value = false;
    }
}

function supprimerTacheRapide(tache: TacheProjetData): void {
    confirmation.value = {
        title: 'Supprimer la tâche',
        message: `Confirmez la suppression définitive de « ${tache.libelle} ».`,
        confirmLabel: 'Supprimer',
        danger: true,
        run: async () => api.deleteTache(tache.uuid),
    };
}

function formatMinutes(minutes: number): string {
    if (!minutes || minutes <= 0) {
        return '0 h';
    }

    const heures = Math.floor(minutes / 60);
    const reste = minutes % 60;

    return reste === 0 ? `${heures} h` : `${heures} h ${reste} min`;
}

function estEnRetard(tache: TacheProjetData): boolean {
    if (!tache.date_fin_prevue || ['terminee', 'annulee'].includes(tache.statut)) {
        return false;
    }

    const fin = new Date(tache.date_fin_prevue).getTime();
    return !Number.isNaN(fin) && fin < Date.now();
}

function formatDate(value?: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return value;
    }

    const hasTime = value.includes('T') || value.includes(' ');
    const pad = (n: number) => String(n).padStart(2, '0');
    const base = `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`;

    if (!hasTime) {
        return base;
    }

    const hours = date.getHours();
    const minutes = date.getMinutes();

    return hours === 0 && minutes === 0 ? base : `${base} ${pad(hours)}:${pad(minutes)}`;
}

function initiales(nom: string | undefined): string {
    if (!nom) {
        return '?';
    }

    return nom
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((partie) => partie.charAt(0).toUpperCase())
        .join('');
}

function libelleStatutProjet(statut: string): string {
    return {
        brouillon: 'Brouillon',
        en_cours: 'En cours',
        termine: 'Terminé',
        annule: 'Annulé',
    }[statut] ?? statut;
}

function statutProjetClass(statut: string): string {
    return {
        brouillon: 'bg-slate-100 text-slate-600',
        en_cours: 'bg-emerald-50 text-emerald-700',
        termine: 'bg-sky-50 text-sky-700',
        annule: 'bg-rose-50 text-rose-700',
    }[statut] ?? 'bg-slate-100 text-slate-600';
}

function statutProjetDot(statut: string): string {
    return {
        brouillon: 'bg-slate-400',
        en_cours: 'bg-emerald-500',
        termine: 'bg-sky-500',
        annule: 'bg-rose-500',
    }[statut] ?? 'bg-slate-400';
}

function libelleStatutEtape(statut: string): string {
    return {
        a_faire: 'À faire',
        en_cours: 'En cours',
        termine: 'Terminée',
    }[statut] ?? statut;
}

function statutEtapeClass(statut: string): string {
    return {
        a_faire: 'bg-slate-100 text-slate-500',
        en_cours: 'bg-emerald-50 text-emerald-700',
        termine: 'bg-sky-50 text-sky-700',
    }[statut] ?? 'bg-slate-100 text-slate-500';
}

function libelleStatutTache(statut: string): string {
    return {
        a_faire: 'À faire',
        en_cours: 'En cours',
        en_attente_cloture: 'À clôturer',
        terminee: 'Terminée',
        annulee: 'Annulée',
    }[statut] ?? statut;
}

function statutTacheClass(statut: string): string {
    return {
        a_faire: 'bg-slate-100 text-slate-500',
        en_cours: 'bg-emerald-50 text-emerald-700',
        en_attente_cloture: 'bg-amber-50 text-amber-700',
        terminee: 'bg-sky-50 text-sky-700',
        annulee: 'bg-rose-50 text-rose-700',
    }[statut] ?? 'bg-slate-100 text-slate-500';
}

function statutTacheDot(statut: string): string {
    return {
        a_faire: 'bg-slate-300',
        en_cours: 'bg-emerald-500',
        en_attente_cloture: 'bg-amber-500',
        terminee: 'bg-sky-500',
        annulee: 'bg-rose-500',
    }[statut] ?? 'bg-slate-300';
}

async function chargerReferences(): Promise<void> {
    const taches: Array<Promise<void>> = [
        chargerListe().then(async () => {
            if (projets.value.length > 0) {
                await ouvrirProjet(projets.value[0]);
            }
        }),
    ];

    taches.push(
        api.getAgences()
            .then((donnees) => {
                agences.value = donnees;
            })
            .catch(() => {
                agences.value = [];
            })
    );

    taches.push(
        api.getUtilisateurs()
            .then((donnees) => {
                utilisateurs.value = donnees;
            })
            .catch(() => {
                utilisateurs.value = [];
            })
    );

    taches.push(
        api.getArticles()
            .then((donnees) => {
                articles.value = donnees;
            })
            .catch(() => {
                articles.value = [];
            })
    );

    await Promise.all(taches);
}

async function verifierDemarragesAuto(): Promise<void> {
    const projet = projetActif.value;
    if (!projet || projet.statut !== 'en_cours') {
        return;
    }

    const maintenant = Date.now();

    if (projet.interruption_auto && projet.date_fin_prevue) {
        const finProjet = new Date(projet.date_fin_prevue).getTime();
        if (!Number.isNaN(finProjet) && finProjet <= maintenant) {
            try {
                await api.annulerProjet(projet.uuid, 'Interruption automatique : date de fin prévue dépassée.');
                notifierSucces(`Projet interrompu automatiquement : ${projet.libelle}`);
                await apresMutation();
            } catch {
                // silencieux
            }

            return;
        }
    }

    const taches = (projet.etapes ?? []).flatMap((etape) => etape.taches ?? []);
    const aDemarrer = taches.filter((tache) => {
        if (!tache.demarrage_auto || tache.statut !== 'a_faire' || !tache.date_debut_prevue) {
            return false;
        }

        if (demarragesAutoEnCours.has(tache.uuid)) {
            return false;
        }

        const debut = new Date(tache.date_debut_prevue).getTime();
        return !Number.isNaN(debut) && debut <= maintenant;
    });

    for (const tache of aDemarrer) {
        demarragesAutoEnCours.add(tache.uuid);
        try {
            await api.demarrerTache(tache.uuid);
            notifierSucces(`Démarrage automatique : ${tache.libelle}`);
        } catch {
            // silencieux : nouvelle tentative au prochain cycle si toujours éligible
        } finally {
            demarragesAutoEnCours.delete(tache.uuid);
        }
    }

    if (aDemarrer.length > 0) {
        await apresMutation();
    }
}

onMounted(async () => {
    await chargerReferences();
    chargementGeneral.value = false;
    intervalDemarrageAuto = window.setInterval(() => {
        void verifierDemarragesAuto();
    }, 30000);
    void verifierDemarragesAuto();
});

onUnmounted(() => {
    if (intervalDemarrageAuto) {
        window.clearInterval(intervalDemarrageAuto);
    }
});
</script>

<style scoped>
.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 0.5rem;
    border: 1px solid #e2e8f0;
    background: white;
    padding: 0.375rem;
    color: #64748b;
    transition: all 0.15s ease;
}

.action-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
</style>
