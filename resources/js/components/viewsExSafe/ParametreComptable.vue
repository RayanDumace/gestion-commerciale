<template>
    <div class="min-h-full bg-slate-50/80 p-4 sm:p-6">
        <div class="mx-auto max-w-5xl space-y-5">
            <header class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="bg-gradient-to-r from-emerald-700 via-teal-700 to-cyan-800 px-5 py-5 text-white sm:px-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30">
                                <Calculator class="h-6 w-6" />
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.18em] text-emerald-100 uppercase">Paramétrage</p>
                                <h1 class="mt-1 text-xl font-bold tracking-tight sm:text-2xl">Paramètres comptables</h1>
                                <p class="mt-1 text-sm text-emerald-50/90">Définissez la structure des comptes et la monnaie utilisée.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="save"
                            :disabled="saving || loading"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm transition hover:bg-emerald-50 disabled:opacity-60"
                        >
                            <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            {{ saving ? 'Enregistrement…' : 'Enregistrer' }}
                        </button>
                    </div>
                </div>
            </header>

            <div
                v-if="feedback"
                class="rounded-xl border px-4 py-3 text-sm"
                :class="
                    feedback.type === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800'
                "
            >
                {{ feedback.text }}
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                <!-- Structure des comptes -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100"
                        >
                            <Hash class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Structure des comptes</h2>
                            <p class="mt-0.5 text-sm text-slate-500">
                                Choisissez la taille (nombre de caractères/chiffres) pour chaque type de compte.
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div v-for="field in accountFields" :key="field.key" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <label :for="field.key" class="block text-sm font-semibold text-slate-800">{{ field.label }}</label>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ field.help }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <select
                                        :id="field.key"
                                        v-model.number="form[field.key]"
                                        class="w-28 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800 shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                    >
                                        <option v-for="n in accountLengthOptions" :key="n" :value="n">{{ n }}</option>
                                    </select>
                                    <span class="text-xs font-medium text-slate-400">caractères</span>
                                </div>
                            </div>
                            <div class="mt-3 flex items-center gap-2">
                                <div class="flex gap-1">
                                    <span
                                        v-for="i in Math.min(form[field.key] || 0, 15)"
                                        :key="i"
                                        class="inline-block h-2 w-2 rounded-full bg-emerald-400"
                                    ></span>
                                </div>
                                <span class="text-[11px] text-slate-400">Ex. {{ '0'.repeat(Math.min(form[field.key] || 0, 15)) }}</span>
                            </div>
                            <p v-if="errors[field.key]" class="mt-2 text-xs font-medium text-rose-600">{{ errors[field.key] }}</p>
                        </div>
                    </div>
                </section>

                <!-- Monnaie -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700 ring-1 ring-cyan-100">
                            <Coins class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Monnaie</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Définissez la monnaie de référence et la gestion des décimales.</p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div class="space-y-1.5">
                            <label for="monnaie_nom" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                >Nom de la monnaie <span class="text-rose-500">*</span></label
                            >
                            <input
                                id="monnaie_nom"
                                v-model="form.monnaie_nom"
                                type="text"
                                placeholder="Ex : Franc CFA"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            />
                            <p v-if="errors.monnaie_nom" class="text-xs font-medium text-rose-600">{{ errors.monnaie_nom }}</p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label for="monnaie_sigle" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Sigle <span class="text-rose-500">*</span></label
                                >
                                <input
                                    id="monnaie_sigle"
                                    v-model="form.monnaie_sigle"
                                    type="text"
                                    placeholder="Ex : FCFA"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                />
                                <p v-if="errors.monnaie_sigle" class="text-xs font-medium text-rose-600">{{ errors.monnaie_sigle }}</p>
                            </div>

                            <div class="space-y-1.5">
                                <label for="monnaie_code_iso" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Code ISO <span class="text-rose-500">*</span></label
                                >
                                <input
                                    id="monnaie_code_iso"
                                    v-model="form.monnaie_code_iso"
                                    type="text"
                                    placeholder="Ex : XAF"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 uppercase shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                />
                                <p v-if="errors.monnaie_code_iso" class="text-xs font-medium text-rose-600">{{ errors.monnaie_code_iso }}</p>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <label class="flex items-start gap-3">
                                <input
                                    v-model="form.monnaie_decimales_active"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Utiliser des décimales</span>
                                    <span class="mt-0.5 block text-xs text-slate-500"
                                        >Décochez si la monnaie ne comporte pas de décimales (ex. FCFA).</span
                                    >
                                </span>
                            </label>

                            <div v-if="form.monnaie_decimales_active" class="mt-4">
                                <label for="monnaie_decimales" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Nombre de décimales</label
                                >
                                <select
                                    id="monnaie_decimales"
                                    v-model.number="form.monnaie_decimales"
                                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                >
                                    <option v-for="n in [0, 1, 2, 3, 4, 5, 6]" :key="n" :value="n">{{ n }} décimale{{ n > 1 ? 's' : '' }}</option>
                                </select>
                            </div>
                            <p v-else class="mt-3 text-xs text-slate-500">Aucune décimale (montants entiers).</p>
                        </div>

                        <div class="rounded-xl bg-emerald-50 px-4 py-3 ring-1 ring-emerald-100">
                            <p class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">Aperçu</p>
                            <p class="mt-1 text-sm font-medium text-emerald-900">
                                {{ form.monnaie_nom || '—' }} ({{ form.monnaie_sigle || '—' }} / {{ form.monnaie_code_iso || '—' }}) ·
                                {{ form.monnaie_decimales_active ? `${form.monnaie_decimales} décimale(s)` : 'sans décimale' }}
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            <div class="flex justify-end">
                <button
                    type="button"
                    @click="save"
                    :disabled="saving || loading"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60"
                >
                    <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
                    <Save v-else class="h-4 w-4" />
                    {{ saving ? 'Enregistrement…' : 'Enregistrer les paramètres' }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Calculator, Coins, Hash, Loader2, Save } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

type ParametreComptableForm = {
    longueur_compte_general: number;
    longueur_compte_analytique: number;
    longueur_compte_auxiliaire: number;
    monnaie_nom: string;
    monnaie_sigle: string;
    monnaie_code_iso: string;
    monnaie_decimales_active: boolean;
    monnaie_decimales: number;
};

const accountLengthOptions = Array.from({ length: 13 }, (_, i) => i + 3); // 3..15

const accountFields: Array<{ key: keyof ParametreComptableForm; label: string; help: string }> = [
    { key: 'longueur_compte_general', label: 'Compte général', help: 'Plan comptable général (ex. comptes OHADA).' },
    { key: 'longueur_compte_analytique', label: 'Compte analytique', help: 'Suivi analytique (coûts, centres, projets).' },
    { key: 'longueur_compte_auxiliaire', label: 'Compte auxiliaire / tiers', help: 'Comptes clients, fournisseurs, personnel, etc.' },
];

const loading = ref(false);
const saving = ref(false);
const errors = ref<Record<string, string>>({});
const feedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);

const form = ref<ParametreComptableForm>({
    longueur_compte_general: 8,
    longueur_compte_analytique: 10,
    longueur_compte_auxiliaire: 8,
    monnaie_nom: 'Franc CFA',
    monnaie_sigle: 'FCFA',
    monnaie_code_iso: 'XAF',
    monnaie_decimales_active: false,
    monnaie_decimales: 0,
});

function axiosInstance() {
    return (window as any).axios;
}

async function load() {
    loading.value = true;
    feedback.value = null;
    try {
        const response = await axiosInstance().get('/parametres-comptables');
        if (response.data?.success && response.data?.data) {
            const data = response.data.data;
            form.value = {
                longueur_compte_general: Number(data.longueur_compte_general ?? 8),
                longueur_compte_analytique: Number(data.longueur_compte_analytique ?? 10),
                longueur_compte_auxiliaire: Number(data.longueur_compte_auxiliaire ?? 8),
                monnaie_nom: data.monnaie_nom ?? '',
                monnaie_sigle: data.monnaie_sigle ?? '',
                monnaie_code_iso: data.monnaie_code_iso ?? '',
                monnaie_decimales_active: Boolean(data.monnaie_decimales_active),
                monnaie_decimales: Number(data.monnaie_decimales ?? 0),
            };
        }
    } catch (error: any) {
        console.error('Erreur chargement paramètres comptables:', error);
        feedback.value = { type: 'error', text: 'Impossible de charger les paramètres comptables.' };
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    errors.value = {};
    feedback.value = null;
    try {
        const payload = {
            ...form.value,
            monnaie_code_iso: form.value.monnaie_code_iso.toUpperCase().trim(),
            monnaie_sigle: form.value.monnaie_sigle.trim(),
            monnaie_nom: form.value.monnaie_nom.trim(),
        };
        const response = await axiosInstance().put('/parametres-comptables', payload);
        if (response.data?.success) {
            feedback.value = { type: 'success', text: response.data.message || 'Paramètres comptables enregistrés.' };
        }
    } catch (error: any) {
        const validationErrors = error?.response?.data?.errors;
        if (validationErrors && typeof validationErrors === 'object') {
            const mapped: Record<string, string> = {};
            for (const [key, value] of Object.entries(validationErrors)) {
                mapped[key] = Array.isArray(value) ? String(value[0]) : String(value);
            }
            errors.value = mapped;
            feedback.value = { type: 'error', text: 'Veuillez corriger les champs indiqués.' };
        } else {
            feedback.value = { type: 'error', text: error?.response?.data?.message || "Erreur lors de l'enregistrement." };
        }
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>
