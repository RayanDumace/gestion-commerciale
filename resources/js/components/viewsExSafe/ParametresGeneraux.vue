<template>
    <div class="min-h-full bg-[radial-gradient(ellipse_at_top,_#ecfdf5_0%,_#f8fafc_45%,_#f1f5f9_100%)] p-4 sm:p-6">
        <div class="mx-auto max-w-6xl space-y-6">
            <header class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-white shadow-sm">
                <div class="absolute inset-0 bg-gradient-to-r from-emerald-700 via-teal-700 to-cyan-800"></div>
                <div class="absolute -top-16 -right-16 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
                <div class="relative flex flex-col gap-5 px-6 py-6 sm:px-8 sm:py-7 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex items-start gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur">
                            <Calendar class="h-7 w-7" />
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.22em] text-emerald-100/90 uppercase">Paramétrage comptable</p>
                            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-white sm:text-3xl">Paramètres Généraux</h1>
                            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-emerald-50/90">
                                Configurez la période d’exercice et les paramètres de report à nouveau conformément au SYSCOHADA révisé.
                            </p>
                        </div>
                    </div>
                    <div class="hidden rounded-2xl bg-white/10 px-4 py-3 text-white ring-1 ring-white/20 backdrop-blur sm:block">
                        <p class="text-[11px] font-medium tracking-wide text-emerald-100/80 uppercase">Période exercice</p>
                        <p class="mt-1 text-sm font-semibold">{{ periodeExercice }}</p>
                    </div>
                </div>
            </header>

            <div class="bg-white rounded-2xl p-2 ring-1 ring-slate-200 flex flex-wrap gap-2 shadow-sm">
                <button v-for="t in tabs" :key="t.key" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition" :class="tab === t.key ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" @click="tab = t.key">
                    {{ t.label }}
                </button>
            </div>

            <div v-if="feedback" class="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium" :class="feedback.type === 'success' ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'">
                <CheckCircle2 v-if="feedback.type === 'success'" class="h-4 w-4 shrink-0" />
                <AlertCircle v-else class="h-4 w-4 shrink-0" />
                <span class="flex-1">{{ feedback.text }}</span>
                <button class="text-xs underline" @click="feedback=null">Fermer</button>
            </div>

            <!-- SECTION PERIODE -->
            <section v-if="tab === 'periode'" class="rounded-3xl border border-slate-200/80 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-6">
                <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                            <Calendar class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Paramètres de la période</h2>
                            <p class="mt-1 text-sm text-slate-500">Définissez la date de début et la date de fin de l'exercice comptable.</p>
                        </div>
                    </div>
                    <button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60" :disabled="saving || loading" @click="enregistrer">
                        <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
                    </button>
                </div>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="exercice_debut" class="text-xs font-bold tracking-wide text-slate-500 uppercase">Date de début *</label>
                        <input id="exercice_debut" v-model="form.exercice_debut" type="date" class="field-input mt-2" :disabled="loading || saving" />
                        <p v-if="errors.exercice_debut" class="mt-1 text-xs font-medium text-rose-600">{{ errors.exercice_debut }}</p>
                    </div>
                    <div>
                        <label for="exercice_fin" class="text-xs font-bold tracking-wide text-slate-500 uppercase">Date de fin *</label>
                        <input id="exercice_fin" v-model="form.exercice_fin" type="date" class="field-input mt-2" :disabled="loading || saving" />
                        <p v-if="errors.exercice_fin" class="mt-1 text-xs font-medium text-rose-600">{{ errors.exercice_fin }}</p>
                    </div>
                </div>
                <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase">Règles de période OHADA</p>
                    <p class="mt-1 text-sm text-emerald-800">L'exercice comptable doit couvrir une période consécutive de 12 mois, avec une date de fin postérieure à la date de début.</p>
                </div>
            </section>

            <!-- SECTION REPORT A NOUVEAU (CONFIG) -->
            <section v-if="tab === 'ran'" class="rounded-3xl border border-slate-200/80 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-6 space-y-6">
                <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-700 ring-1 ring-amber-100">
                            <BookOpen class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Configuration du report à nouveau</h2>
                            <p class="mt-1 text-sm text-slate-500">Définissez les comptes et journaux utilisés pour la reprise des soldes (ouverture) et l’affectation du résultat. Aucune écriture n’est saisie ici.</p>
                        </div>
                    </div>
                    <button type="button" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60" :disabled="saving || loading" @click="enregistrer">
                        <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        {{ saving ? 'Enregistrement...' : 'Enregistrer la configuration' }}
                    </button>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 p-4 space-y-4">
                        <h3 class="font-semibold text-slate-900">Journaux</h3>
                        <label class="block text-sm">
                            <span class="lbl">Journal de report à nouveau / ouverture</span>
                            <select v-model="form.ran_journal_uuid" class="field-input mt-1" @change="syncRanJournalCode">
                                <option value="">Sélectionner un journal</option>
                                <option v-for="j in journaux" :key="j.uuid || j.id" :value="j.uuid">{{ j.code }} — {{ j.libelle }}</option>
                            </select>
                            <p class="help">Journal utilisé pour générer l’écriture d’ouverture (ex. AN / OD / À-nouveaux).</p>
                        </label>
                        <label class="block text-sm">
                            <span class="lbl">Code journal analytique</span>
                            <input v-model="form.ran_journal_analytique_code" class="field-input mt-1" placeholder="Ex: ANA / code analytique" />
                            <p class="help">Code du journal/axe analytique associé aux reports à nouveau (si utilisé).</p>
                        </label>
                        <label class="block text-sm">
                            <span class="lbl">Préfixe de pièce</span>
                            <input v-model="form.ran_prefixe_piece" class="field-input mt-1" placeholder="Ex: RAN / OUV" />
                        </label>
                        <label class="block text-sm">
                            <span class="lbl">Libellé par défaut</span>
                            <input v-model="form.ran_libelle" class="field-input mt-1" placeholder="Report à nouveau / Solde d’ouverture" />
                        </label>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-4 space-y-4">
                        <h3 class="font-semibold text-slate-900">Comptes de report / résultat</h3>
                        <label class="block text-sm">
                            <span class="lbl">Compte d’ouverture / bilan d’ouverture</span>
                            <input v-model="form.ran_compte_ouverture" class="field-input mt-1 font-mono" placeholder="Ex: 890" />
                        </label>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <label class="block text-sm">
                                <span class="lbl">Compte bénéfice (résultat créditeur)</span>
                                <input v-model="form.ran_compte_benefice" class="field-input mt-1 font-mono" placeholder="Ex: 131" />
                            </label>
                            <label class="block text-sm">
                                <span class="lbl">Compte perte (résultat débiteur)</span>
                                <input v-model="form.ran_compte_perte" class="field-input mt-1 font-mono" placeholder="Ex: 139" />
                            </label>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <label class="block text-sm">
                                <span class="lbl">Report à nouveau créditeur</span>
                                <input v-model="form.ran_compte_report_crediteur" class="field-input mt-1 font-mono" placeholder="Ex: 121" />
                            </label>
                            <label class="block text-sm">
                                <span class="lbl">Report à nouveau débiteur</span>
                                <input v-model="form.ran_compte_report_debiteur" class="field-input mt-1 font-mono" placeholder="Ex: 129" />
                            </label>
                        </div>
                        <label class="block text-sm">
                            <span class="lbl">Compte d’attente / écart d’ouverture</span>
                            <input v-model="form.ran_compte_attente" class="field-input mt-1 font-mono" placeholder="Ex: 891 / 470 (optionnel)" />
                        </label>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4">
                    <h3 class="font-semibold text-slate-900 mb-3">Options de reprise</h3>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" v-model="form.ran_actif" class="h-4 w-4 rounded border-slate-300 text-emerald-600"> Activer le module de report à nouveau</label>
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" v-model="form.ran_reprendre_auxiliaires" class="h-4 w-4 rounded border-slate-300 text-emerald-600"> Reprendre les soldes auxiliaires</label>
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" v-model="form.ran_reprendre_analytique" class="h-4 w-4 rounded border-slate-300 text-emerald-600"> Reprendre les soldes analytiques</label>
                    </div>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <p class="font-semibold">Règle d’usage</p>
                    <p class="mt-1">La reprise des soldes généraux doit se faire via une écriture d’ouverture (OD/AN) générée une seule fois. Les détails auxiliaires (clients/fournisseurs/immos) ne doivent pas re-comptabiliser le compte collectif (411/401…) s’il est déjà repris au bilan d’ouverture.</p>
                </div>
            </section>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { AlertCircle, BookOpen, Calendar, CheckCircle2, Loader2, Save } from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';

type Form = {
    exercice_debut: string; exercice_fin: string;
    longueur_compte_general: number; longueur_compte_analytique: number; longueur_compte_auxiliaire: number;
    monnaie_nom: string; monnaie_sigle: string; monnaie_code_iso: string; monnaie_decimales_active: boolean; monnaie_decimales: number;
    ran_journal_uuid: string; ran_journal_code: string; ran_journal_analytique_code: string;
    ran_compte_ouverture: string; ran_compte_benefice: string; ran_compte_perte: string;
    ran_compte_report_crediteur: string; ran_compte_report_debiteur: string; ran_compte_attente: string;
    ran_prefixe_piece: string; ran_libelle: string; ran_actif: boolean; ran_reprendre_auxiliaires: boolean; ran_reprendre_analytique: boolean;
};

const tabs = [
    { key: 'periode' as const, label: "Période de l'exercice" },
    { key: 'ran' as const, label: 'Report à nouveau' },
];
const tab = ref<'periode' | 'ran'>('periode');

const form = reactive<Form>({
    exercice_debut: '', exercice_fin: '',
    longueur_compte_general: 8, longueur_compte_analytique: 10, longueur_compte_auxiliaire: 8,
    monnaie_nom: 'Franc CFA', monnaie_sigle: 'FCFA', monnaie_code_iso: 'XAF', monnaie_decimales_active: false, monnaie_decimales: 0,
    ran_journal_uuid: '', ran_journal_code: '', ran_journal_analytique_code: '',
    ran_compte_ouverture: '890', ran_compte_benefice: '131', ran_compte_perte: '139',
    ran_compte_report_crediteur: '121', ran_compte_report_debiteur: '129', ran_compte_attente: '',
    ran_prefixe_piece: 'RAN', ran_libelle: "Report à nouveau / solde d'ouverture", ran_actif: false, ran_reprendre_auxiliaires: true, ran_reprendre_analytique: false,
});

const errors = reactive<Record<string, string>>({ exercice_debut: '', exercice_fin: '' });
const loading = ref(false);
const saving = ref(false);
const feedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const journaux = ref<any[]>([]);

const periodeExercice = computed(() => (!form.exercice_debut || !form.exercice_fin) ? 'À configurer' : `Du ${form.exercice_debut} au ${form.exercice_fin}`);
function toDateInput(value: unknown): string { return value ? String(value).slice(0, 10) : ''; }

function syncRanJournalCode() {
    const j = journaux.value.find((x: any) => x.uuid === form.ran_journal_uuid);
    form.ran_journal_code = j?.code || '';
}

function validate(): boolean {
    errors.exercice_debut = '';
    errors.exercice_fin = '';
    if (form.exercice_debut && !form.exercice_fin) errors.exercice_fin = 'La date de fin est obligatoire.';
    if (form.exercice_fin && !form.exercice_debut) errors.exercice_debut = 'La date de début est obligatoire.';
    if (form.exercice_debut && form.exercice_fin && form.exercice_fin <= form.exercice_debut) errors.exercice_fin = 'La date de fin doit être postérieure à la date de début.';
    return !errors.exercice_debut && !errors.exercice_fin;
}

async function charger(): Promise<void> {
    loading.value = true;
    feedback.value = null;
    try {
        const response = await axiosInstance.get('/parametres-comptables');
        const data = response.data?.data || {};
        Object.assign(form, {
            ...form,
            ...data,
            exercice_debut: toDateInput(data.exercice_debut),
            exercice_fin: toDateInput(data.exercice_fin),
            ran_journal_uuid: data.ran_journal_uuid || '',
            ran_journal_code: data.ran_journal_code || '',
            ran_journal_analytique_code: data.ran_journal_analytique_code || '',
            ran_compte_ouverture: data.ran_compte_ouverture ?? '890',
            ran_compte_benefice: data.ran_compte_benefice ?? '131',
            ran_compte_perte: data.ran_compte_perte ?? '139',
            ran_compte_report_crediteur: data.ran_compte_report_crediteur ?? '121',
            ran_compte_report_debiteur: data.ran_compte_report_debiteur ?? '129',
            ran_compte_attente: data.ran_compte_attente || '',
            ran_prefixe_piece: data.ran_prefixe_piece ?? 'RAN',
            ran_libelle: data.ran_libelle ?? "Report à nouveau / solde d'ouverture",
            ran_actif: !!data.ran_actif,
            ran_reprendre_auxiliaires: data.ran_reprendre_auxiliaires ?? true,
            ran_reprendre_analytique: !!data.ran_reprendre_analytique,
        });
    } catch {
        feedback.value = { type: 'error', text: "Impossible de charger les paramètres." };
    } finally {
        loading.value = false;
    }
}

async function chargerJournaux() {
    try {
        const { data } = await axiosInstance.get('/journal-comptables');
        journaux.value = data?.data || data || [];
    } catch {
        journaux.value = [];
    }
}

async function enregistrer(): Promise<void> {
    if (!validate()) return;
    saving.value = true;
    feedback.value = null;
    try {
        syncRanJournalCode();
        const response = await axiosInstance.put('/parametres-comptables', { ...form });
        const data = response.data?.data || {};
        Object.assign(form, { ...form, ...data, exercice_debut: toDateInput(data.exercice_debut), exercice_fin: toDateInput(data.exercice_fin) });
        feedback.value = { type: 'success', text: response.data?.message ?? 'Paramètres enregistrés avec succès.' };
    } catch (error: any) {
        const validationErrors = error?.response?.data?.errors ?? {};
        errors.exercice_debut = validationErrors.exercice_debut?.[0] ?? '';
        errors.exercice_fin = validationErrors.exercice_fin?.[0] ?? '';
        feedback.value = { type: 'error', text: "Enregistrement impossible : vérifiez les paramètres." };
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    await Promise.all([charger(), chargerJournaux()]);
});
</script>

<style scoped>
.field-input { width: 100%; border-radius: 0.75rem; border: 1px solid #cbd5e1; background: white; padding: 0.625rem 0.875rem; font-size: 0.875rem; color: #1e293b; box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.04); outline: none; transition: border-color 0.15s, box-shadow 0.15s; }
.field-input:focus { border-color: #10b981; box-shadow: 0 0 0 4px rgb(16 185 129 / 0.1); }
.lbl { display:block; font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .02em; }
.help { margin-top: 0.35rem; font-size: 0.75rem; color: #64748b; }
</style>
