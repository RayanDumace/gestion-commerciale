<template>
    <div class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="$emit('cancel')">
        <form class="w-full max-w-2xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5" @submit.prevent="soumettre">
            <header class="flex items-start justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-emerald-50/40 to-white px-6 py-5">
                <div class="flex items-start gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-white shadow-lg"
                        :class="type === 'etape' ? 'bg-gradient-to-br from-emerald-500 to-teal-600 shadow-emerald-600/20' : 'bg-gradient-to-br from-indigo-500 to-violet-600 shadow-indigo-600/20'"
                    >
                        <Pencil v-if="modeEdition" class="h-6 w-6" />
                        <Layers3 v-else-if="type === 'etape'" class="h-6 w-6" />
                        <ListTodo v-else class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-[10px] font-black tracking-[0.22em] uppercase" :class="type === 'etape' ? 'text-emerald-600' : 'text-indigo-600'">
                            {{ type === 'etape' ? (modeEdition ? 'Modifier l’étape' : 'Nouvelle étape') : modeEdition ? 'Modifier la tâche' : 'Nouvelle tâche' }}
                        </p>
                        <h3 class="mt-0.5 text-lg font-black tracking-tight text-slate-900">
                            {{ type === 'etape' ? (modeEdition ? 'Mettre à jour l’étape' : 'Ajouter une étape au projet') : modeEdition ? 'Mettre à jour la tâche' : 'Ajouter une tâche à l’étape' }}
                        </h3>
                        <p v-if="code" class="mt-1 text-xs font-semibold text-slate-500">
                            {{ modeEdition ? 'Code' : 'Code attribué' }} :
                            <span class="ml-1 rounded-md bg-white px-1.5 py-0.5 font-mono text-[11px] font-bold text-slate-700 ring-1 ring-slate-200">
                                {{ code }}
                            </span>
                        </p>
                    </div>
                </div>
                <button type="button" class="rounded-lg p-1 text-slate-400 transition hover:bg-white hover:text-slate-700" aria-label="Fermer" @click="$emit('cancel')">
                    <X class="h-4 w-4" />
                </button>
            </header>

            <div class="space-y-4 px-6 py-5">
                <div>
                    <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" :for="`${type}-libelle`">
                        Libellé <span class="text-rose-500">*</span>
                    </label>
                    <input
                        :id="`${type}-libelle`"
                        v-model="form.libelle"
                        type="text"
                        required
                        maxlength="255"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        :placeholder="type === 'etape' ? 'Ex. : Conception technique' : 'Ex. : Rédiger le cahier des charges'"
                    />
                    <p v-if="erreur" class="mt-1.5 text-[11px] font-bold text-rose-600">{{ erreur }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" :for="`${type}-description`">
                        Description
                    </label>
                    <textarea
                        :id="`${type}-description`"
                        v-model="form.description"
                        rows="3"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        placeholder="Détaillez le contenu et les attendus"
                    ></textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 flex items-center gap-1.5 text-[10px] font-black tracking-wider text-slate-500 uppercase" :for="`${type}-debut`">
                            <CalendarDays class="h-3.5 w-3.5" />
                            Début prévu
                        </label>
                        <input
                            :id="`${type}-debut`"
                            v-model="form.date_debut_prevue"
                            type="datetime-local"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 flex items-center gap-1.5 text-[10px] font-black tracking-wider text-slate-500 uppercase" :for="`${type}-fin`">
                            <CalendarCheck2 class="h-3.5 w-3.5" />
                            Fin prévue
                        </label>
                        <input
                            :id="`${type}-fin`"
                            v-model="form.date_fin_prevue"
                            type="datetime-local"
                            :min="form.date_debut_prevue || undefined"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div v-if="type === 'tache'">
                        <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="tache-priorite">Priorité</label>
                        <select
                            id="tache-priorite"
                            v-model="form.priorite"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            <option value="faible">Faible</option>
                            <option value="normale">Normale</option>
                            <option value="haute">Haute</option>
                            <option value="urgente">Urgente</option>
                        </select>
                    </div>
                    <div :class="type === 'etape' ? 'sm:col-span-2 sm:max-w-xs' : ''">
                        <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="structure-duree">
                            Durée estimée (minutes)
                        </label>
                        <input
                            id="structure-duree"
                            v-model.number="form.duree_estimee_minutes"
                            type="number"
                            min="0"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        />
                        <p v-if="type === 'etape'" class="mt-1 text-[10px] font-semibold text-slate-400">Utilisée pour calculer automatiquement la fin prévue.</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-slate-50/70 px-3.5 py-3">
                    <Info class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <p class="text-[11px] font-semibold leading-relaxed text-slate-500">
                        Les tâches d’une même étape peuvent s’exécuter en parallèle. La durée de l’étape est calculée sur la période couverte,
                        tandis que l’effort total additionne les durées individuelles.
                    </p>
                </div>
            </div>

            <footer class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-3">
                <button
                    type="button"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    @click="$emit('cancel')"
                >
                    Annuler
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-black text-white shadow-sm transition hover:-translate-y-0.5"
                    :class="type === 'etape' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700'"
                >
                    <Pencil v-if="modeEdition" class="h-4 w-4" />
                    <component :is="type === 'etape' ? Layers3 : ListTodo" v-else class="h-4 w-4" />
                    {{ modeEdition ? 'Enregistrer' : type === 'etape' ? 'Ajouter l’étape' : 'Ajouter la tâche' }}
                </button>
            </footer>
        </form>
    </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { CalendarCheck2, CalendarDays, Info, Layers3, ListTodo, Pencil, X } from 'lucide-vue-next';
import type { EtapeProjetData, TacheProjetData } from '@/types/projets';

const props = defineProps<{
    type: 'etape' | 'tache';
    code?: string;
    initial?: EtapeProjetData | TacheProjetData | null;
}>();

const emit = defineEmits<{
    submit: [payload: Record<string, unknown>];
    cancel: [];
}>();

function toDatetimeLocal(value?: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        const match = value.match(/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2}))?/);
        if (!match) {
            return '';
        }

        return `${match[1]}T${match[2] ?? '00:00'}`;
    }

    const pad = (n: number) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function toDatetimeLocalValue(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function ajouterMinutes(dateLocal: string, minutes: number): string {
    if (!dateLocal) {
        return '';
    }

    const date = new Date(dateLocal);
    if (Number.isNaN(date.getTime())) {
        return '';
    }

    date.setMinutes(date.getMinutes() + minutes);
    return toDatetimeLocalValue(date);
}

function diffMinutes(debut: string, fin: string): number | null {
    if (!debut || !fin) {
        return null;
    }

    const d1 = new Date(debut);
    const d2 = new Date(fin);
    if (Number.isNaN(d1.getTime()) || Number.isNaN(d2.getTime())) {
        return null;
    }

    return Math.round((d2.getTime() - d1.getTime()) / 60000);
}

const modeEdition = computed(() => Boolean(props.initial));

const form = reactive({
    libelle: props.initial?.libelle ?? '',
    description: props.initial?.description ?? '',
    date_debut_prevue: toDatetimeLocal(props.initial?.date_debut_prevue),
    date_fin_prevue: toDatetimeLocal(props.initial?.date_fin_prevue),
    priorite: (props.initial && 'priorite' in props.initial ? props.initial.priorite : 'normale') ?? 'normale',
    duree_estimee_minutes: (props.initial && 'duree_estimee_minutes' in props.initial ? props.initial.duree_estimee_minutes : 0) ?? 0,
});
const erreur = ref('');

if (props.type === 'etape') {
    const dureeInitiale = diffMinutes(form.date_debut_prevue, form.date_fin_prevue);
    if (dureeInitiale !== null && dureeInitiale >= 0) {
        form.duree_estimee_minutes = dureeInitiale;
    }
}

let recalculAuto = false;

watch([() => form.date_debut_prevue, () => form.duree_estimee_minutes], ([debut, duree]) => {
    if (recalculAuto) {
        return;
    }

    if (!debut || duree === null || duree === undefined || Number.isNaN(Number(duree))) {
        return;
    }

    const fin = ajouterMinutes(debut, Math.max(0, Number(duree) || 0));
    if (!fin) {
        return;
    }

    recalculAuto = true;
    form.date_fin_prevue = fin;
    recalculAuto = false;
});

watch(() => form.date_fin_prevue, (fin) => {
    if (recalculAuto) {
        return;
    }

    const minutes = diffMinutes(form.date_debut_prevue, fin);
    if (minutes === null || minutes < 0) {
        return;
    }

    recalculAuto = true;
    form.duree_estimee_minutes = minutes;
    recalculAuto = false;
});

function soumettre(): void {
    if (form.libelle.trim().length < 3) {
        erreur.value = 'Le libellé doit contenir au moins 3 caractères.';
        return;
    }

    if (form.date_fin_prevue && form.date_debut_prevue && form.date_fin_prevue < form.date_debut_prevue) {
        erreur.value = 'La date de fin doit être postérieure ou égale à la date de début.';
        return;
    }

    const payload: Record<string, unknown> = {
        libelle: form.libelle.trim(),
        description: form.description.trim() || null,
        date_debut_prevue: form.date_debut_prevue || null,
        date_fin_prevue: form.date_fin_prevue || null,
    };

    if (props.type === 'tache') {
        payload.priorite = form.priorite;
        payload.duree_estimee_minutes = Math.max(0, Number(form.duree_estimee_minutes) || 0);
    }

    emit('submit', payload);
}
</script>