<template>
    <div ref="conteneur" class="relative">
        <label v-if="label" class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">{{ label }}</label>
        <div class="relative">
            <FileSearch class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input
                :value="modelValue"
                type="text"
                :placeholder="placeholder"
                autocomplete="off"
                :class="`${inputClass} pl-9`"
                @input="surSaisie"
                @focus="ouvert = true"
                @keydown.enter.prevent="choisirPremier"
                @keydown.esc="ouvert = false"
            />
            <LoaderCircle v-if="chargement" class="absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 animate-spin text-indigo-500" />
        </div>

        <p v-if="erreur" class="mt-1 text-[11px] font-semibold text-rose-600">{{ erreur }}</p>

        <div
            v-if="ouvert && suggestions.length > 0"
            class="absolute z-40 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-xl"
        >
            <button
                v-for="(document, index) in suggestions"
                :key="`${document.reference}-${index}`"
                type="button"
                class="flex w-full items-start justify-between gap-3 border-b border-slate-100 px-3 py-2.5 text-left transition last:border-0 hover:bg-indigo-50"
                @click="selectionner(document)"
            >
                <span class="min-w-0">
                    <span class="block font-mono text-xs font-bold text-indigo-700">{{ document.reference }}</span>
                    <span class="block truncate text-[11px] text-slate-500">{{ document.libelle || document.description || document.type || 'Document' }}</span>
                </span>
                <span class="shrink-0 text-xs font-bold text-slate-700">{{ formatMontant(document.montant) }}</span>
            </button>
        </div>

        <div
            v-if="doublon"
            class="mt-2 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-semibold text-amber-800"
        >
            <TriangleAlert class="mt-0.5 h-3.5 w-3.5 shrink-0" />
            <span>
                Ce document est déjà associé au mouvement {{ doublon.reference || doublon.id }} du {{ doublon.date }} ({{ formatMontant(doublon.montant_brut) }}).
            </span>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { formatMontant } from '@/utils/formatCaisse';
import { FileSearch, LoaderCircle, TriangleAlert } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

withDefaults(
    defineProps<{
        modelValue: string;
        label?: string;
        placeholder?: string;
        erreur?: string;
        doublon?: any;
    }>(),
    { label: 'Document de référence', placeholder: 'Référence facture, bon de commande...', erreur: '', doublon: null },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
    select: [document: any];
}>();

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';

const suggestions = ref<any[]>([]);
const ouvert = ref(false);
const chargement = ref(false);
const conteneur = ref<HTMLElement | null>(null);

let timer: ReturnType<typeof setTimeout> | null = null;
let requete: AbortController | null = null;

function surSaisie(evenement: Event): void {
    const valeur = (evenement.target as HTMLInputElement).value;
    emit('update:modelValue', valeur);
    ouvert.value = true;
    if (timer) {
        clearTimeout(timer);
    }
    timer = setTimeout(() => charger(valeur), 250);
}

async function charger(recherche: string): Promise<void> {
    if (requete) {
        requete.abort();
    }
    requete = new AbortController();
    chargement.value = true;
    try {
        const reponse = await axiosInstance.get('/api/documents/search', {
            params: { q: recherche, limit: 10 },
            signal: requete.signal,
        });
        suggestions.value = Array.isArray(reponse.data) ? reponse.data : [];
    } catch (error: any) {
        if (error?.name !== 'CanceledError') {
            console.error('Erreur lors de la recherche de documents:', error);
        }
        suggestions.value = [];
    } finally {
        chargement.value = false;
    }
}

function selectionner(document: any): void {
    emit('update:modelValue', String(document.reference || ''));
    emit('select', document);
    ouvert.value = false;
    suggestions.value = [];
}

function choisirPremier(): void {
    if (suggestions.value.length > 0) {
        selectionner(suggestions.value[0]);
    }
}

function clicExterne(evenement: MouseEvent): void {
    if (conteneur.value && !conteneur.value.contains(evenement.target as Node)) {
        ouvert.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', clicExterne);
    void charger('');
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', clicExterne);
    if (requete) {
        requete.abort();
    }
});
</script>
