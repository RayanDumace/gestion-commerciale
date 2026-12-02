<template>
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <header class="relative overflow-hidden bg-gradient-to-r from-slate-950 via-emerald-950 to-teal-950 px-5 py-4 text-white">
            <div class="pointer-events-none absolute -top-16 right-10 h-40 w-40 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-emerald-200 ring-1 ring-white/15 backdrop-blur">
                        <ChartGantt class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-[10px] font-black tracking-[0.22em] text-emerald-300 uppercase">Diagramme de Gantt</p>
                        <h2 class="text-lg font-black tracking-tight text-white">{{ gantt.projet.code }} — {{ gantt.projet.libelle }}</h2>
                        <p class="text-xs font-medium text-emerald-100/70">
                            {{ formatDate(debutProjet) }} → {{ formatDate(finProjet) }} · {{ dureeProjetLabel }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-[10px] font-bold tracking-wider uppercase">
                    <span class="legend-pill"><span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span> À faire</span>
                    <span class="legend-pill"><span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> En cours</span>
                    <span class="legend-pill"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span> À clôturer</span>
                    <span class="legend-pill"><span class="h-1.5 w-1.5 rounded-full bg-sky-400"></span> Terminée</span>
                </div>
            </div>
        </header>

        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3 text-[11px] font-bold text-slate-500">
            <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ gantt.etapes.length }} étape(s)</span>
            <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ nombreTaches }} tâche(s)</span>
            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700">Période projet : {{ dureeProjetLabel }}</span>

            <div class="ml-auto flex items-center gap-1 rounded-xl bg-slate-100 p-1">
                <button
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-[11px] font-black transition"
                    :class="echelle === 'minute' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                    @click="echelle = 'minute'"
                >
                    Minutes
                </button>
                <button
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-[11px] font-black transition"
                    :class="echelle === 'heure' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                    @click="echelle = 'heure'"
                >
                    Heures
                </button>
                <button
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-[11px] font-black transition"
                    :class="echelle === 'jour' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                    @click="echelle = 'jour'"
                >
                    Jours
                </button>
            </div>

            <span v-if="aujourdhuiVisible" class="inline-flex items-center gap-1.5 text-rose-600">
                <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                Maintenant
            </span>
        </div>

        <div class="overflow-x-auto">
            <div :style="{ minWidth: largeurTimeline + 'px' }">
                <div class="grid border-b border-slate-200 bg-slate-50/90" :style="gridTemplate">
                    <div class="sticky left-0 z-20 border-r border-slate-200 bg-slate-50/95 px-4 py-3 text-[10px] font-black tracking-wider text-slate-500 uppercase backdrop-blur">
                        Étape / Tâche
                    </div>
                    <div class="relative">
                        <div class="flex border-b border-slate-200/70">
                            <div
                                v-for="groupe in groupes"
                                :key="groupe.cle"
                                class="border-r border-slate-200/70 px-2 py-1.5 text-center text-[10px] font-black tracking-wider text-slate-500 uppercase last:border-r-0"
                                :style="{ width: groupe.nombre * largeurUnite + 'px' }"
                            >
                                {{ groupe.libelle }}
                            </div>
                        </div>
                        <div class="flex">
                            <div
                                v-for="unite in unites"
                                :key="unite.cle"
                                class="flex shrink-0 flex-col items-center justify-center border-r border-slate-100 py-1.5 text-[10px] font-bold"
                                :class="unite.actuelle ? 'bg-rose-50 text-rose-600' : unite.weekend ? 'bg-slate-100/70 text-slate-400' : 'text-slate-500'"
                                :style="{ width: largeurUnite + 'px' }"
                                :title="unite.titre"
                            >
                                <span class="text-[9px] uppercase">{{ unite.haut }}</span>
                                <span class="text-[11px]">{{ unite.bas }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <template v-for="etape in gantt.etapes" :key="etape.uuid">
                    <div class="grid border-b border-slate-100 bg-gradient-to-r from-emerald-50/80 to-white" :style="gridTemplate">
                        <div class="sticky left-0 z-10 flex items-center gap-2 border-r border-slate-100 bg-emerald-50/90 px-4 py-2.5 backdrop-blur">
                            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-[10px] font-black text-white">
                                {{ (etape.code.split('-').pop() ?? 'E').slice(-2) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-black text-slate-900">{{ etape.libelle }}</p>
                                <p class="truncate font-mono text-[9px] font-semibold text-slate-400">{{ etape.code }}</p>
                            </div>
                        </div>
                        <div class="relative h-11">
                            <GrilleFond :unites="unites" :largeur-unite="largeurUnite" :index-actuel="indexActuel" />
                            <div
                                v-if="positionEtape(etape).visible"
                                class="absolute top-1/2 h-3 -translate-y-1/2 rounded-full border border-emerald-200 bg-emerald-200/70"
                                :style="positionEtape(etape).style"
                                :title="`${etape.libelle} : ${formatDate(etape.date_debut_prevue)} → ${formatDate(etape.date_fin_prevue)}`"
                            >
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-400/60 to-teal-500/60" style="width: 100%"></div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-for="tache in etape.taches"
                        :key="tache.uuid"
                        class="group grid border-b border-slate-100 transition-colors hover:bg-emerald-50/20"
                        :style="gridTemplate"
                    >
                        <button
                            type="button"
                            class="sticky left-0 z-10 flex items-center gap-2 border-r border-slate-100 bg-white px-4 py-3 text-left transition group-hover:bg-emerald-50/30"
                            @click="$emit('select', tache)"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" :class="dot(tache.statut)"></span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-800 group-hover:text-emerald-800">{{ tache.libelle }}</p>
                                <p class="truncate text-[9px] font-semibold text-slate-400">
                                    <span class="font-mono">{{ tache.code }}</span>
                                    <span v-if="tache.date_debut_prevue || tache.date_fin_prevue"> · {{ formatDate(tache.date_debut_prevue) }} → {{ formatDate(tache.date_fin_prevue) }}</span>
                                </p>
                            </div>
                        </button>

                        <div class="relative h-14">
                            <GrilleFond :unites="unites" :largeur-unite="largeurUnite" :index-actuel="indexActuel" />
                            <div v-if="positionTache(tache).visible" class="absolute inset-y-0" :style="positionTache(tache).style">
                                <button
                                    type="button"
                                    class="absolute top-1/2 flex h-8 w-full -translate-y-1/2 items-center overflow-visible rounded-md border border-slate-900/10 text-left text-[10px] font-bold text-white shadow-md transition hover:z-20 hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                                    :class="barClass(tache.statut)"
                                    :title="`${tache.libelle}\nDébut : ${formatDate(tache.date_debut_prevue)}\nFin : ${formatDate(tache.date_fin_prevue)}\nDurée : ${formatMinutes(tache.duree_estimee_minutes ?? 0)}`"
                                    @click="$emit('select', tache)"
                                >
                                    <span class="absolute -left-[3px] top-1/2 h-3.5 w-1.5 -translate-y-1/2 rounded-full bg-slate-700 ring-2 ring-white"></span>
                                    <span class="absolute -right-[3px] top-1/2 h-3.5 w-1.5 -translate-y-1/2 rounded-full bg-slate-700 ring-2 ring-white"></span>
                                    <span class="absolute inset-0 rounded-md bg-gradient-to-b from-white/20 to-transparent"></span>
                                    <span class="relative truncate px-2">{{ tache.libelle }}</span>
                                </button>
                                <span class="absolute bottom-0.5 left-0 whitespace-nowrap text-[8px] font-bold text-slate-500">
                                    {{ formatHeure(tache.date_debut_prevue) }}
                                </span>
                                <span class="absolute bottom-0.5 right-0 whitespace-nowrap text-[8px] font-bold text-slate-500">
                                    {{ formatHeure(tache.date_fin_prevue) }}
                                </span>
                            </div>
                            <span v-else class="absolute top-1/2 left-3 -translate-y-1/2 text-[10px] font-semibold italic text-slate-400">
                                Dates non renseignées
                            </span>
                        </div>
                    </div>
                </template>

                <div v-if="gantt.etapes.length === 0" class="px-4 py-14 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <ChartGantt class="h-6 w-6" />
                    </div>
                    <p class="mt-3 text-sm font-bold text-slate-800">Aucun planning à afficher</p>
                    <p class="mt-1 text-xs text-slate-500">Ajoutez des étapes et des tâches avec des dates prévues pour visualiser le Gantt.</p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed, defineComponent, h, ref } from 'vue';
import { ChartGantt } from 'lucide-vue-next';
import type { GanttData, TacheProjetData } from '@/types/projets';

interface UniteGantt {
    cle: string;
    haut: string;
    bas: string;
    titre: string;
    weekend: boolean;
    actuelle: boolean;
}

interface Position {
    visible: boolean;
    style: Record<string, string>;
}

const props = defineProps<{
    gantt: GanttData;
}>();

defineEmits<{
    select: [tache: TacheProjetData];
}>();

const echelle = ref<'minute' | 'heure' | 'jour'>('jour');
const largeurLabel = 320;
const largeurUnite = computed(() => (echelle.value === 'minute' ? 18 : echelle.value === 'heure' ? 48 : 38));

const GrilleFond = defineComponent({
    name: 'GrilleFond',
    props: {
        unites: { type: Array as () => UniteGantt[], required: true },
        largeurUnite: { type: Number, required: true },
        indexActuel: { type: Number, required: true },
    },
    setup(p) {
        return () =>
            h('div', { class: 'absolute inset-0 flex' }, [
                ...p.unites.map((unite) =>
                    h('div', {
                        key: unite.cle,
                        class: ['h-full shrink-0 border-r border-slate-100', unite.weekend ? 'bg-slate-50/60' : ''],
                        style: { width: p.largeurUnite + 'px' },
                    })
                ),
                p.indexActuel >= 0
                    ? h('div', {
                          class: 'absolute top-0 bottom-0 z-10 w-px bg-rose-400/80',
                          style: { left: p.indexActuel * p.largeurUnite + p.largeurUnite / 2 + 'px' },
                      })
                    : null,
            ]);
    },
});

function toDate(value?: string | null): Date | null {
    if (!value) {
        return null;
    }

    // ISO avec Z ou offset : laisser JS gérer le fuseau (UTC -> local)
    if (/Z$|[+-]\d{2}:?\d{2}$/.test(value)) {
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? null : date;
    }

    // Datetime local sans fuseau : parser les composants comme heure locale
    const m = value.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?/);
    if (m) {
        const [, y, mo, d, h = '0', mi = '0', s = '0'] = m;
        return new Date(Number(y), Number(mo) - 1, Number(d), Number(h), Number(mi), Number(s));
    }

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
}

function toLocalIso(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
}

function startOfDay(date: Date): Date {
    const copie = new Date(date);
    copie.setHours(0, 0, 0, 0);
    return copie;
}

function endOfDay(date: Date): Date {
    const copie = new Date(date);
    copie.setHours(23, 59, 59, 999);
    return copie;
}

const debutProjet = computed<Date>(() => {
    const projetDebut = toDate(props.gantt.projet.date_debut_prevue);
    if (projetDebut) {
        return new Date(projetDebut);
    }

    const dates = props.gantt.etapes
        .flatMap((etape) => etape.taches)
        .flatMap((tache) => [toDate(tache.date_debut_prevue), toDate(tache.date_fin_prevue)])
        .filter((date): date is Date => date !== null)
        .sort((a, b) => a.getTime() - b.getTime());

    return dates[0] ? new Date(dates[0]) : new Date();
});

const finProjetBrute = computed<Date>(() => {
    const projetFin = toDate(props.gantt.projet.date_fin_prevue);
    if (projetFin) {
        return endOfDay(projetFin);
    }

    const dates = props.gantt.etapes
        .flatMap((etape) => etape.taches)
        .flatMap((tache) => [toDate(tache.date_debut_prevue), toDate(tache.date_fin_prevue)])
        .filter((date): date is Date => date !== null)
        .sort((a, b) => a.getTime() - b.getTime());

    const fin = dates[dates.length - 1];
    if (fin) {
        return endOfDay(fin);
    }

    const fallback = new Date(debutProjet.value);
    fallback.setDate(fallback.getDate() + 6);
    return endOfDay(fallback);
});

const debutTimeline = computed<Date>(() => {
    const d = new Date(debutProjet.value);
    if (echelle.value === 'heure') {
        d.setMinutes(0, 0, 0);
    } else if (echelle.value === 'minute') {
        d.setSeconds(0, 0);
    } else {
        d.setHours(0, 0, 0, 0);
    }
    return d;
});

const finTimeline = computed<Date>(() => {
    const maxUnites = echelle.value === 'minute' ? 60 * 24 * 7 : echelle.value === 'heure' ? 24 * 31 : 366;
    const msParUnite = echelle.value === 'minute' ? 60000 : echelle.value === 'heure' ? 3600000 : 86400000;
    const fin = new Date(finProjetBrute.value);
    if (echelle.value === 'heure') {
        fin.setMinutes(59, 59, 999);
    } else if (echelle.value === 'minute') {
        fin.setSeconds(59, 999);
    } else {
        fin.setHours(23, 59, 59, 999);
    }
    const maxFin = new Date(debutTimeline.value.getTime() + maxUnites * msParUnite);
    return fin.getTime() < maxFin.getTime() ? fin : maxFin;
});

const finProjet = computed<Date>(() => finTimeline.value);

const unites = computed<UniteGantt[]>(() => {
    const resultat: UniteGantt[] = [];
    const joursSemaine = ['D', 'L', 'M', 'M', 'J', 'V', 'S'];
    const maintenant = new Date();

    if (echelle.value === 'minute') {
        const courant = new Date(debutTimeline.value);
        const limite = new Date(finTimeline.value);
        const minuteActuelle = new Date(maintenant);
        minuteActuelle.setSeconds(0, 0);

        while (courant <= limite && resultat.length < 60 * 24 * 7) {
            const cle = toLocalIso(courant);
            const jourSemaine = courant.getDay();
            const pad = (n: number) => String(n).padStart(2, '0');
            resultat.push({
                cle,
                haut: pad(courant.getHours()) + 'h',
                bas: pad(courant.getMinutes()),
                titre: courant.toLocaleString('fr-FR'),
                weekend: jourSemaine === 0 || jourSemaine === 6,
                actuelle: courant.getTime() === minuteActuelle.getTime(),
            });
            courant.setMinutes(courant.getMinutes() + 1);
        }
    } else if (echelle.value === 'heure') {
        const courant = new Date(debutTimeline.value);
        const limite = new Date(finTimeline.value);
        const heureActuelle = new Date(maintenant);
        heureActuelle.setMinutes(0, 0, 0);

        while (courant <= limite && resultat.length < 24 * 31) {
            const cle = toLocalIso(courant);
            const jourSemaine = courant.getDay();
            resultat.push({
                cle,
                haut: joursSemaine[jourSemaine] + ' ' + courant.getDate(),
                bas: String(courant.getHours()).padStart(2, '0') + 'h',
                titre: courant.toLocaleString('fr-FR'),
                weekend: jourSemaine === 0 || jourSemaine === 6,
                actuelle: courant.getTime() === heureActuelle.getTime(),
            });
            courant.setHours(courant.getHours() + 1);
        }
    } else {
        const courant = new Date(debutTimeline.value);
        const limite = startOfDay(finTimeline.value);
        const aujourdhui = startOfDay(maintenant);
        aujourdhui.setHours(0,0,0,0);

        while (courant <= limite && resultat.length < 366) {
            const cle = toLocalIso(courant).slice(0, 10);
            const jourSemaine = courant.getDay();
            resultat.push({
                cle,
                haut: joursSemaine[jourSemaine],
                bas: String(courant.getDate()),
                titre: cle,
                weekend: jourSemaine === 0 || jourSemaine === 6,
                actuelle: courant.getTime() === aujourdhui.getTime(),
            });
            courant.setDate(courant.getDate() + 1);
        }
    }

    if (resultat.length === 0) {
        resultat.push({ cle: 'now', haut: '—', bas: '—', titre: '', weekend: false, actuelle: true });
    }

    return resultat;
});

const totalUnites = computed(() => unites.value.length);
const largeurTimeline = computed(() => largeurLabel + totalUnites.value * largeurUnite.value);
const gridTemplate = computed(() => ({ gridTemplateColumns: `${largeurLabel}px 1fr` }));

const groupes = computed(() => {
    const resultat: Array<{ cle: string; libelle: string; nombre: number }> = [];
    for (const unite of unites.value) {
        const cle =
            echelle.value === 'minute'
                ? unite.cle.slice(0, 13)
                : echelle.value === 'heure'
                  ? unite.cle.slice(0, 10)
                  : unite.cle.slice(0, 7);
        const dernier = resultat[resultat.length - 1];
        if (dernier && dernier.cle === cle) {
            dernier.nombre += 1;
            continue;
        }

        const date = new Date(echelle.value === 'jour' ? `${unite.cle}T00:00:00` : unite.cle);
        const libelle =
            echelle.value === 'minute'
                ? date.toLocaleDateString('fr-FR', { weekday: 'short', day: '2-digit', month: 'short' }) +
                  ' ' +
                  String(date.getHours()).padStart(2, '0') +
                  'h'
                : echelle.value === 'heure'
                  ? date.toLocaleDateString('fr-FR', { weekday: 'short', day: '2-digit', month: 'short' })
                  : date.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
        resultat.push({ cle, libelle, nombre: 1 });
    }
    return resultat;
});

const nombreTaches = computed(() => props.gantt.etapes.reduce((total, etape) => total + etape.taches.length, 0));
const indexActuel = computed(() => unites.value.findIndex((unite) => unite.actuelle));
const aujourdhuiVisible = computed(() => indexActuel.value >= 0);

const dureeProjetLabel = computed(() => {
    const diff = finProjetBrute.value.getTime() - debutProjet.value.getTime();
    const joursDiff = Math.max(1, Math.ceil(diff / 86400000));
    return `${joursDiff} jour(s)`;
});

function positionPour(debut?: string | null, fin?: string | null): Position {
    const d1 = toDate(debut);
    const d2 = toDate(fin);

    if (!d1 || !d2) {
        return { visible: false, style: {} };
    }

    const debutMs = debutTimeline.value.getTime();
    const finMs = finTimeline.value.getTime();
    const totalMs = Math.max(1, finMs - debutMs);

    const debutT = Math.max(d1.getTime(), debutMs);
    const finT = Math.min(d2.getTime(), finMs);

    if (finT < debutMs || debutT > finMs) {
        return { visible: false, style: {} };
    }

    const left = ((debutT - debutMs) / totalMs) * 100;
    const widthRaw = ((finT - debutT) / totalMs) * 100;
    const minWidthPct = (14 / (totalUnites.value * largeurUnite.value)) * 100;
    const width = Math.max(widthRaw, minWidthPct);

    return {
        visible: true,
        style: {
            left: `${left}%`,
            width: `${Math.min(width, 100 - left)}%`,
            minWidth: '14px',
        },
    };
}

function positionTache(tache: TacheProjetData): Position {
    return positionPour(tache.date_debut_prevue, tache.date_fin_prevue);
}

function positionEtape(etape: GanttData['etapes'][number]): Position {
    const debut = etape.date_debut_prevue ?? etape.taches.map((t) => t.date_debut_prevue).filter(Boolean).sort()[0];
    const fins = etape.taches.map((t) => t.date_fin_prevue).filter(Boolean).sort();
    const fin = etape.date_fin_prevue ?? fins[fins.length - 1];
    return positionPour(debut, fin);
}

function barClass(statut: string): string {
    if (statut === 'terminee') {
        return 'bg-gradient-to-r from-sky-400 to-indigo-500';
    }
    if (statut === 'en_cours') {
        return 'bg-gradient-to-r from-emerald-400 to-teal-500';
    }
    if (statut === 'en_attente_cloture') {
        return 'bg-gradient-to-r from-amber-400 to-orange-500';
    }
    return 'bg-gradient-to-r from-slate-300 to-slate-400';
}

function dot(statut: string): string {
    if (statut === 'terminee') {
        return 'bg-sky-500';
    }
    if (statut === 'en_cours') {
        return 'bg-emerald-500';
    }
    if (statut === 'en_attente_cloture') {
        return 'bg-amber-500';
    }
    return 'bg-slate-300';
}

function formatDate(value?: string | Date | null): string {
    if (!value) {
        return '—';
    }

    if (value instanceof Date) {
        const pad = (n: number) => String(n).padStart(2, '0');
        return `${pad(value.getDate())}/${pad(value.getMonth() + 1)}/${value.getFullYear()}`;
    }

    const date = toDate(value);
    if (!date) {
        return value;
    }

    const pad = (n: number) => String(n).padStart(2, '0');
    const base = `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`;
    const hasTime = value.includes('T') || value.includes(' ');
    if (!hasTime) {
        return base;
    }

    const hours = date.getHours();
    const minutes = date.getMinutes();
    return hours === 0 && minutes === 0 ? base : `${base} ${pad(hours)}:${pad(minutes)}`;
}

function formatHeure(value?: string | null): string {
    if (!value) {
        return '';
    }
    const date = toDate(value);
    if (!date) {
        return '';
    }
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function formatMinutes(minutes: number): string {
    if (minutes <= 0) {
        return '0 min';
    }

    const heures = Math.floor(minutes / 60);
    const reste = minutes % 60;
    return reste === 0 ? `${heures} h` : `${heures} h ${reste} min`;
}
</script>

<style scoped>
.legend-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.1);
    padding: 0.25rem 0.625rem;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.1);
}
</style>
