<template>
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-lg">
                    <Columns3 class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-[10px] font-black tracking-[0.22em] text-emerald-600 uppercase">Tableau de suivi</p>
                    <h2 class="text-lg font-black tracking-tight text-slate-900">{{ board.projet.code }}</h2>
                    <p class="text-xs font-semibold text-slate-500">{{ board.projet.libelle }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold text-slate-500">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1">
                    <ListChecks class="h-3.5 w-3.5" />
                    {{ totalTaches }} tâche(s)
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700">
                    <Move class="h-3.5 w-3.5" />
                    Glissez une carte pour changer de statut
                </span>
            </div>
        </header>

        <div class="grid gap-3 bg-slate-50/50 p-4 md:grid-cols-2 xl:grid-cols-4">
            <section
                v-for="colonne in colonnes"
                :key="colonne.cle"
                class="flex min-h-[320px] flex-col rounded-2xl border bg-white/70 p-2.5 transition-colors"
                :class="survolColonne === colonne.cle ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200'"
                @dragover.prevent
                @dragenter.prevent="survolColonne = colonne.cle"
                @dragleave="survolColonne = null"
                @drop.prevent="deposer($event, colonne.cle)"
            >
                <header class="mb-2 flex items-center justify-between gap-2 px-1.5 py-1">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full" :class="colonne.point"></span>
                        <h3 class="text-xs font-black tracking-wide text-slate-700 uppercase">{{ colonne.libelle }}</h3>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-black text-slate-500">
                        {{ (board.colonnes[colonne.cle] ?? []).length }}
                    </span>
                </header>

                <div class="flex-1 space-y-2">
                    <article
                        v-for="tache in board.colonnes[colonne.cle] ?? []"
                        :key="tache.uuid"
                        draggable="true"
                        class="group cursor-grab rounded-xl border border-slate-200 border-l-4 bg-white p-3 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md active:cursor-grabbing"
                        :class="[
                            prioriteBordure(tache.priorite),
                            tacheGlissee?.uuid === tache.uuid ? 'opacity-40' : '',
                        ]"
                        @dragstart="debutGlisser($event, tache)"
                        @dragend="tacheGlissee = null; survolColonne = null"
                        @click="$emit('select', tache)"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-mono text-[10px] font-bold text-slate-400">{{ tache.code }}</p>
                            <span class="rounded-md px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wide" :class="prioriteClass(tache.priorite)">
                                {{ tache.priorite }}
                            </span>
                        </div>

                        <p class="mt-1.5 line-clamp-2 text-sm font-bold leading-snug text-slate-800 group-hover:text-emerald-800">
                            {{ tache.libelle }}
                        </p>

                        <p v-if="tache.etape" class="mt-1.5 inline-flex max-w-full items-center gap-1 rounded-md bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">
                            <Layers3 class="h-3 w-3 shrink-0" />
                            <span class="truncate">{{ tache.etape }}</span>
                        </p>

                        <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-slate-100 pt-2">
                            <span v-if="tache.date_fin_prevue" class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-400">
                                <CalendarClock class="h-3 w-3" />
                                {{ formatDate(tache.date_fin_prevue) }}
                            </span>
                            <span v-else class="text-[10px] font-semibold text-slate-300">Sans échéance</span>

                            <div v-if="tache.utilisateurs?.length" class="flex -space-x-1.5">
                                <span
                                    v-for="utilisateur in tache.utilisateurs.slice(0, 3)"
                                    :key="utilisateur.uuid"
                                    class="flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-gradient-to-br from-slate-200 to-slate-300 text-[9px] font-black text-slate-600"
                                    :title="utilisateur.name"
                                >
                                    {{ initiales(utilisateur.name) }}
                                </span>
                                <span
                                    v-if="tache.utilisateurs.length > 3"
                                    class="flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-slate-800 text-[9px] font-black text-white"
                                >
                                    +{{ tache.utilisateurs.length - 3 }}
                                </span>
                            </div>
                        </div>
                    </article>

                    <p
                        v-if="(board.colonnes[colonne.cle] ?? []).length === 0"
                        class="flex min-h-[100px] flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-3 py-6 text-center"
                    >
                        <Inbox class="h-5 w-5 text-slate-300" />
                        <span class="mt-1.5 text-[10px] font-bold text-slate-400">Aucune tâche</span>
                    </p>
                </div>
            </section>
        </div>

        <footer class="border-t border-slate-100 px-5 py-3">
            <p class="text-[11px] font-semibold text-slate-400">
                Astuce : la clôture d’une tâche se fait depuis le tiroir de détail pour générer le rapport et le bon d’entrée.
            </p>
        </footer>
    </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { CalendarClock, Columns3, Inbox, Layers3, ListChecks, Move } from 'lucide-vue-next';
import type { BoardData, TacheProjetData } from '@/types/projets';

const props = defineProps<{
    board: BoardData;
}>();

const emit = defineEmits<{
    select: [tache: TacheProjetData];
    move: [tache: TacheProjetData, statut: string];
}>();

const colonnes = [
    { cle: 'a_faire', libelle: 'À faire', point: 'bg-slate-400' },
    { cle: 'en_cours', libelle: 'En cours', point: 'bg-emerald-500' },
    { cle: 'en_attente_cloture', libelle: 'À clôturer', point: 'bg-amber-500' },
    { cle: 'terminee', libelle: 'Terminée', point: 'bg-sky-500' },
];

const tacheGlissee = ref<TacheProjetData | null>(null);
const survolColonne = ref<string | null>(null);

const totalTaches = computed(() =>
    Object.values(props.board.colonnes).reduce((total, taches) => total + (taches?.length ?? 0), 0)
);

function debutGlisser(event: DragEvent, tache: TacheProjetData): void {
    tacheGlissee.value = tache;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', tache.uuid);
    }
}

function deposer(event: DragEvent, statut: string): void {
    const uuid = event.dataTransfer?.getData('text/plain');
    const tache = tacheGlissee.value ?? Object.values(props.board.colonnes).flat().find((item) => item?.uuid === uuid);

    tacheGlissee.value = null;
    survolColonne.value = null;

    if (!tache || statut === 'terminee') {
        return;
    }

    emit('move', tache, statut);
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

function prioriteBordure(priorite: string): string {
    return {
        urgente: 'border-l-rose-500',
        haute: 'border-l-amber-500',
        normale: 'border-l-emerald-400',
        faible: 'border-l-slate-300',
    }[priorite] ?? 'border-l-slate-300';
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

function prioriteClass(priorite: string): string {
    return {
        urgente: 'bg-rose-50 text-rose-700',
        haute: 'bg-amber-50 text-amber-700',
        normale: 'bg-emerald-50 text-emerald-700',
        faible: 'bg-slate-100 text-slate-500',
    }[priorite] ?? 'bg-slate-100 text-slate-500';
}
</script>
