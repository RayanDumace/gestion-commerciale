<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[10px] font-black tracking-[0.22em] text-emerald-600 uppercase">{{ $props.afficherArchives ? 'Archives' : 'Portefeuille' }}</p>
                <h2 class="mt-1 text-lg font-black tracking-tight text-slate-900">{{ $props.afficherArchives ? 'Projets archivés' : 'Vos projets' }}</h2>
                <p class="text-xs font-semibold text-slate-500">
                    {{ projets.length }} projet(s) affiché(s) sur {{ meta.total ?? projets.length }}
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-600">
                <MousePointerClick class="h-3.5 w-3.5" />
                Cliquez sur une carte pour ouvrir le détail
            </span>
        </div>

        <div v-if="loading" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div v-for="index in 3" :key="index" class="h-56 animate-pulse rounded-2xl border border-slate-200 bg-white p-5">
                <div class="h-4 w-24 rounded-full bg-slate-200"></div>
                <div class="mt-4 h-5 w-3/4 rounded-full bg-slate-200"></div>
                <div class="mt-2 h-3 w-full rounded-full bg-slate-100"></div>
                <div class="mt-2 h-3 w-2/3 rounded-full bg-slate-100"></div>
                <div class="mt-6 h-14 rounded-xl bg-slate-100"></div>
            </div>
        </div>

        <div v-else-if="projets.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <button
                v-if="!$props.afficherArchives"
                type="button"
                class="group flex min-h-[220px] flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-slate-300 bg-white/60 p-6 text-slate-500 transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-emerald-50/50 hover:text-emerald-700 hover:shadow-lg"
                @click="$emit('creer')"
            >
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 transition-colors group-hover:bg-emerald-100 group-hover:text-emerald-700">
                    <Plus class="h-6 w-6" />
                </span>
                <span class="text-sm font-bold">Nouveau projet</span>
                <span class="max-w-[190px] text-center text-xs text-slate-400 group-hover:text-emerald-600">
                    Créez et structurez un nouveau projet
                </span>
            </button>

            <article
                v-for="projet in projets"
                :key="projet.uuid"
                class="group relative cursor-pointer overflow-hidden rounded-2xl border bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-xl"
                :class="projetActifUuid === projet.uuid ? 'border-emerald-300 ring-2 ring-emerald-400/50 shadow-lg' : 'border-slate-200'"
                @click="$emit('ouvrir', projet)"
            >
                <div class="absolute inset-x-0 top-0 h-1" :class="accentClass(projet.statut)"></div>

                <div class="flex items-start justify-between gap-3">
                    <span class="font-mono text-[11px] font-bold tracking-wide text-slate-500">{{ projet.code }}</span>
                    <div class="flex items-center gap-1.5">
                        <span v-if="estEnRetard(projet)" class="inline-flex items-center rounded-full bg-rose-50 px-2 py-1 text-[10px] font-black uppercase tracking-wide text-rose-700">
                            En retard
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide" :class="statutClass(projet.statut)">
                            <span class="h-1.5 w-1.5 rounded-full" :class="dotClass(projet.statut)"></span>
                            {{ libelleStatut(projet.statut) }}
                        </span>
                    </div>
                </div>

                <div class="mt-3">
                    <h3 class="line-clamp-1 text-base font-black tracking-tight text-slate-900 transition-colors group-hover:text-emerald-700">
                        {{ projet.libelle }}
                    </h3>
                    <p class="mt-1 line-clamp-2 min-h-[2.25rem] text-xs leading-relaxed text-slate-500">
                        {{ projet.description || 'Aucune description renseignée.' }}
                    </p>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-semibold text-slate-500">
                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-50 px-2 py-1">
                        <Layers3 class="h-3.5 w-3.5 text-slate-400" />
                        {{ projet.etapes_count ?? projet.etapes?.length ?? 0 }} étape(s)
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-50 px-2 py-1">
                        <ListChecks class="h-3.5 w-3.5 text-slate-400" />
                        {{ projet.taches_count ?? 0 }} tâche(s)
                    </span>
                </div>

                <div class="mt-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 text-[11px] font-semibold text-slate-500">
                    <div class="flex items-center gap-1.5">
                        <CalendarDays class="h-3.5 w-3.5 text-slate-400" />
                        <span class="text-slate-400">Début :</span>
                        <span class="text-slate-700">{{ formatDate(projet.date_debut_prevue) }}</span>
                        <span class="text-slate-300">→</span>
                        <span class="text-slate-400">Fin :</span>
                        <span class="text-slate-700">{{ formatDate(projet.date_fin_prevue) }}</span>
                    </div>
                    <div class="mt-1 flex items-center gap-1.5">
                        <Clock3 class="h-3.5 w-3.5 text-slate-400" />
                        <span class="text-slate-400">Période :</span>
                        <span class="text-slate-700">{{ periodeProjet(projet) }}</span>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="flex items-center justify-between text-[10px] font-bold tracking-wide text-slate-400 uppercase">
                        <span>Avancement</span>
                        <span>{{ avancement(projet) }} %</span>
                    </div>
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full transition-all duration-500" :class="accentClass(projet.statut)" :style="{ width: `${avancement(projet)}%` }"></div>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-slate-800"
                        @click.stop="$emit('ouvrir', projet)"
                    >
                        Ouvrir
                        <ArrowUpRight class="h-3.5 w-3.5" />
                    </button>

                    <div class="flex items-center gap-1">
                        <button
                            v-if="projet.statut === 'brouillon'"
                            type="button"
                            title="Démarrer le projet"
                            class="action-icon hover:bg-emerald-50 hover:text-emerald-700"
                            @click.stop="$emit('action', 'demarrer', projet)"
                        >
                            <Play class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            title="Cloner le projet"
                            class="action-icon hover:bg-indigo-50 hover:text-indigo-700"
                            @click.stop="$emit('action', 'cloner', projet)"
                        >
                            <Copy class="h-4 w-4" />
                        </button>
                        <button
                            v-if="projet.statut === 'brouillon'"
                            type="button"
                            title="Annuler le projet"
                            class="action-icon hover:bg-amber-50 hover:text-amber-700"
                            @click.stop="$emit('action', 'annuler', projet)"
                        >
                            <Ban class="h-4 w-4" />
                        </button>
                        <button
                            v-if="projet.statut === 'en_cours'"
                            type="button"
                            title="Interrompre le projet"
                            class="action-icon hover:bg-amber-50 hover:text-amber-700"
                            @click.stop="$emit('action', 'interrompre', projet)"
                        >
                            <CircleStop class="h-4 w-4" />
                        </button>
                        <button
                            v-if="!projet.archived_at && (projet.statut === 'en_cours' || projet.statut === 'brouillon')"
                            type="button"
                            title="Arrêter le projet (clôturer toutes les tâches)"
                            class="action-icon hover:bg-sky-50 hover:text-sky-700"
                            @click.stop="$emit('action', 'arreter', projet)"
                        >
                            <Square class="h-4 w-4" />
                        </button>
                        <button
                            v-if="!projet.archived_at"
                            type="button"
                            title="Archiver le projet"
                            class="action-icon hover:bg-slate-100 hover:text-slate-700"
                            @click.stop="$emit('action', 'archiver', projet)"
                        >
                            <Archive class="h-4 w-4" />
                        </button>
                        <button
                            v-if="projet.archived_at"
                            type="button"
                            title="Désarchiver le projet"
                            class="action-icon hover:bg-emerald-50 hover:text-emerald-700"
                            @click.stop="$emit('action', 'desarchiver', projet)"
                        >
                            <ArchiveRestore class="h-4 w-4" />
                        </button>
                        <button
                            v-if="projet.statut === 'brouillon'"
                            type="button"
                            title="Supprimer le projet"
                            class="action-icon hover:bg-rose-50 hover:text-rose-700"
                            @click.stop="$emit('action', 'supprimer', projet)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <div
            v-if="!loading && projets.length === 0"
            class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center"
        >
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                <FolderKanban class="h-7 w-7" />
            </div>
            <h3 class="mt-4 text-base font-black text-slate-900">{{ $props.afficherArchives ? 'Aucun projet archivé' : 'Aucun projet trouvé' }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ $props.afficherArchives ? 'Les projets archivés apparaîtront ici.' : 'Ajustez votre recherche ou créez votre premier projet.' }}</p>
            <button
                v-if="!$props.afficherArchives"
                type="button"
                class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-emerald-700"
                @click="$emit('creer')"
            >
                <Plus class="h-4 w-4" />
                Créer un projet
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
import type { ProjetData, StatutProjet } from '@/types/projets';
import {
    Archive,
    ArchiveRestore,
    ArrowUpRight,
    Ban,
    CalendarDays,
    CircleStop,
    Clock3,
    Copy,
    FolderKanban,
    Layers3,
    ListChecks,
    MousePointerClick,
    Play,
    Plus,
    Square,
    Trash2,
} from 'lucide-vue-next';

withDefaults(defineProps<{
    projets: ProjetData[];
    meta: Record<string, number>;
    loading: boolean;
    projetActifUuid?: string;
    afficherArchives?: boolean;
}>(), { afficherArchives: false });

defineEmits<{
    creer: [];
    ouvrir: [projet: ProjetData];
    action: [action: string, projet: ProjetData];
}>();

function libelleStatut(statut: string): string {
    return {
        brouillon: 'Brouillon',
        en_cours: 'En cours',
        termine: 'Terminé',
        annule: 'Annulé',
    }[statut] ?? statut;
}

function statutClass(statut: string): string {
    return {
        brouillon: 'bg-slate-100 text-slate-600',
        en_cours: 'bg-emerald-50 text-emerald-700',
        termine: 'bg-sky-50 text-sky-700',
        annule: 'bg-rose-50 text-rose-700',
    }[statut] ?? 'bg-slate-100 text-slate-600';
}

function dotClass(statut: string): string {
    return {
        brouillon: 'bg-slate-400',
        en_cours: 'bg-emerald-500',
        termine: 'bg-sky-500',
        annule: 'bg-rose-500',
    }[statut] ?? 'bg-slate-400';
}

function accentClass(statut: StatutProjet | string): string {
    return {
        brouillon: 'bg-gradient-to-r from-slate-300 to-slate-400',
        en_cours: 'bg-gradient-to-r from-emerald-400 to-teal-500',
        termine: 'bg-gradient-to-r from-sky-400 to-indigo-500',
        annule: 'bg-gradient-to-r from-rose-400 to-red-500',
    }[statut] ?? 'bg-slate-300';
}

function formatDate(value?: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return value;
    }

    const pad = (n: number) => String(n).padStart(2, '0');
    const base = `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`;
    const hasTime = value.includes('T') || value.includes(' ');
    const hours = date.getHours();
    const minutes = date.getMinutes();

    return !hasTime || (hours === 0 && minutes === 0) ? base : `${base} ${pad(hours)}:${pad(minutes)}`;
}

function formatMinutes(minutes: number): string {
    if (minutes <= 0) {
        return '0 min';
    }

    const heures = Math.floor(minutes / 60);
    const reste = minutes % 60;

    return reste === 0 ? `${heures} h` : `${heures} h ${reste} min`;
}

function periodeProjet(projet: ProjetData): string {
    const minutes = projet.resume?.periode_minutes ?? 0;
    if (minutes > 0) {
        return formatMinutes(minutes);
    }

    if (projet.date_debut_prevue && projet.date_fin_prevue) {
        const debut = new Date(projet.date_debut_prevue).getTime();
        const fin = new Date(projet.date_fin_prevue).getTime();
        if (!Number.isNaN(debut) && !Number.isNaN(fin) && fin >= debut) {
            return formatMinutes(Math.round((fin - debut) / 60000));
        }
    }

    return '—';
}

function estEnRetard(projet: ProjetData): boolean {
    if (!projet.date_fin_prevue || !['brouillon', 'en_cours'].includes(projet.statut)) {
        return false;
    }

    const fin = new Date(projet.date_fin_prevue).getTime();
    return !Number.isNaN(fin) && fin < Date.now();
}

function avancement(projet: ProjetData): number {
    if (projet.statut === 'termine') {
        return 100;
    }

    if (projet.statut === 'annule') {
        return 100;
    }

    if (projet.statut === 'brouillon') {
        return 8;
    }

    const total = projet.resume?.total_taches ?? projet.taches_count ?? 0;
    const terminees = projet.resume?.taches_terminees ?? 0;

    return total > 0 ? Math.min(96, Math.max(12, Math.round((terminees / total) * 100))) : 35;
}
</script>

<style scoped>
.action-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 0.5rem;
    padding: 0.375rem;
    color: #64748b;
    transition:
        background-color 0.15s ease,
        color 0.15s ease;
}
</style>
