<template>
    <div class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="$emit('cancel')">
        <form class="w-full max-w-2xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5" @submit.prevent="soumettre">
            <header class="flex items-start justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-emerald-50 via-teal-50/50 to-white px-6 py-5">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-600/20">
                        <Pencil v-if="modeEdition" class="h-6 w-6" />
                        <FolderPlus v-else class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-[10px] font-black tracking-[0.22em] text-emerald-600 uppercase">
                            {{ modeEdition ? 'Modifier le projet' : 'Nouveau projet' }}
                        </p>
                        <h3 class="mt-0.5 text-lg font-black tracking-tight text-slate-900">
                            {{ modeEdition ? 'Mettre à jour les informations' : 'Confirmer la création' }}
                        </h3>
                        <p v-if="code" class="mt-1 text-xs font-semibold text-slate-500">
                            {{ modeEdition ? 'Code' : 'Code attribué' }} :
                            <span class="ml-1 rounded-md bg-white px-1.5 py-0.5 font-mono text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-100">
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
                    <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="projet-libelle">
                        Libellé du projet <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="projet-libelle"
                        v-model="form.libelle"
                        type="text"
                        required
                        maxlength="255"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        placeholder="Ex. : Migration du système de stock"
                    />
                    <p v-if="erreur" class="mt-1.5 text-[11px] font-bold text-rose-600">{{ erreur }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 flex items-center gap-1.5 text-[10px] font-black tracking-wider text-slate-500 uppercase" for="projet-agence">
                            <Building2 class="h-3.5 w-3.5" />
                            Agence
                        </label>
                        <select
                            id="projet-agence"
                            v-model="form.agence_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        >
                            <option value="">Aucune agence</option>
                            <option v-for="agence in agences" :key="identifiant(agence)" :value="identifiant(agence)">
                                {{ libelle(agence) }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1.5 flex items-center gap-1.5 text-[10px] font-black tracking-wider text-slate-500 uppercase" for="projet-debut">
                                    <CalendarDays class="h-3.5 w-3.5" />
                                    Début prévu
                                </label>
                                <input
                                    id="projet-debut"
                                    v-model="form.date_debut_prevue"
                                    type="datetime-local"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1.5 flex items-center gap-1.5 text-[10px] font-black tracking-wider text-slate-500 uppercase" for="projet-fin">
                                    <CalendarDays class="h-3.5 w-3.5" />
                                    Fin prévue
                                </label>
                                <input
                                    id="projet-fin"
                                    v-model="form.date_fin_prevue"
                                    type="datetime-local"
                                    :min="form.date_debut_prevue || undefined"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="projet-duree">
                                Durée estimée (minutes)
                            </label>
                            <input
                                id="projet-duree"
                                v-model.number="form.duree_estimee_minutes"
                                type="number"
                                min="0"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2.5 text-sm font-medium text-slate-700 transition focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="projet-description">
                        Description
                    </label>
                    <textarea
                        id="projet-description"
                        v-model="form.description"
                        rows="3"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        placeholder="Objectifs, contexte et périmètre du projet"
                    ></textarea>
                </div>

                <div v-if="!modeEdition" class="flex items-start gap-2.5 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-3.5 py-3">
                    <Sparkles class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                    <p class="text-[11px] font-semibold leading-relaxed text-emerald-800">
                        Le projet est créé en brouillon. Ajoutez ensuite ses étapes et ses tâches, puis démarrez-le pour lancer l’exécution.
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
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-black text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-700"
                >
                    <Pencil v-if="modeEdition" class="h-4 w-4" />
                    <FolderPlus v-else class="h-4 w-4" />
                    {{ modeEdition ? 'Enregistrer les modifications' : 'Confirmer la création' }}
                </button>
            </footer>
        </form>
    </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Building2, CalendarDays, FolderPlus, Pencil, Sparkles, X } from 'lucide-vue-next';
import type { ProjetData } from '@/types/projets';

const props = defineProps<{
    code: string;
    agences: Array<Record<string, unknown>>;
    projet?: ProjetData | null;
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

const modeEdition = computed(() => Boolean(props.projet));

const form = reactive({
    libelle: props.projet?.libelle ?? '',
    description: props.projet?.description ?? '',
    agence_id: props.projet?.agence?.id ?? props.projet?.agence_id ?? '',
    date_debut_prevue: toDatetimeLocal(props.projet?.date_debut_prevue),
    date_fin_prevue: toDatetimeLocal(props.projet?.date_fin_prevue),
    duree_estimee_minutes: 0,
});
const erreur = ref('');

const dureeInitiale = diffMinutes(form.date_debut_prevue, form.date_fin_prevue);
if (dureeInitiale !== null && dureeInitiale >= 0) {
    form.duree_estimee_minutes = dureeInitiale;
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

function identifiant(agence: Record<string, unknown>): string | number {
    return (agence.id ?? agence.uuid ?? '') as string | number;
}

function libelle(agence: Record<string, unknown>): string {
    return String(agence.libelle ?? agence.nom ?? agence.identifiant ?? 'Agence');
}

function soumettre(): void {
    if (form.libelle.trim().length < 3) {
        erreur.value = 'Le libellé doit contenir au moins 3 caractères.';
        return;
    }

    if (form.date_fin_prevue && form.date_debut_prevue && form.date_fin_prevue < form.date_debut_prevue) {
        erreur.value = 'La date de fin doit être postérieure ou égale à la date de début.';
        return;
    }

    emit('submit', {
        libelle: form.libelle.trim(),
        description: form.description.trim() || null,
        agence_id: form.agence_id === '' ? null : Number(form.agence_id),
        date_debut_prevue: form.date_debut_prevue || null,
        date_fin_prevue: form.date_fin_prevue || null,
    });
}
</script>