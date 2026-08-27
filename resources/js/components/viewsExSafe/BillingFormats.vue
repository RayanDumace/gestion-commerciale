<template>
    <div class="mx-auto max-w-6xl space-y-6 px-4 py-4">
        <!-- En-tête -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-green-500 to-emerald-600 text-white shadow-md">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">Format de facturation</h1>
                    <p class="mt-1 text-sm text-gray-600">
                        Gérer les formats d'impression des factures et tickets (A4, ticket 80mm, 58mm, reçu bancaire).
                    </p>
                </div>
            </div>
            <button
                v-if="!showForm"
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                @click="openCreate"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Nouveau format
            </button>
        </div>

        <!-- Chargement -->
        <div v-if="loading" class="flex flex-col items-center justify-center gap-3 rounded-xl border border-gray-200 bg-white py-12 shadow-sm">
            <div class="h-10 w-10 animate-spin rounded-full border-2 border-green-500 border-t-transparent" />
            <p class="text-sm font-medium text-gray-600">Chargement des formats...</p>
        </div>

        <template v-else>
            <!-- Messages flash -->
            <div v-if="flashSuccess" class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 py-3 pl-4 pr-4 text-green-800">
                <svg class="h-5 w-5 shrink-0 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span class="text-sm font-medium">{{ flashSuccess }}</span>
            </div>
            <div v-if="flashError" class="flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 py-3 pl-4 pr-4 text-red-800">
                <svg class="h-5 w-5 shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                <span class="text-sm font-medium">{{ flashError }}</span>
            </div>

            <!-- Formulaire création / édition -->
            <div v-if="showForm" class="rounded-xl border border-gray-200 bg-white shadow-lg">
                <div class="border-b border-gray-200 bg-gray-50/80 px-6 py-4">
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                        <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        {{ editingId ? 'Modifier le format' : 'Nouveau format' }}
                    </h2>
                </div>
                <form @submit.prevent="submit" class="space-y-8 p-6">
                    <!-- Format papier -->
                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-700">
                            <span class="flex h-6 w-6 items-center justify-center rounded bg-green-100 text-green-700">1</span>
                            Format papier
                        </h3>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label for="bf-name" class="text-gray-700">Nom</Label>
                                <Input id="bf-name" v-model="form.name" class="mt-1.5 w-full" required />
                                <p v-if="formErrors.name" class="mt-1 text-sm text-red-600">{{ formErrors.name }}</p>
                            </div>
                            <div>
                                <Label for="bf-code" class="text-gray-700">Code</Label>
                                <Input id="bf-code" v-model="form.code" class="mt-1.5 w-full" required placeholder="ex: A4, POS80" />
                                <p v-if="formErrors.code" class="mt-1 text-sm text-red-600">{{ formErrors.code }}</p>
                            </div>
                            <div>
                                <Label for="bf-paper_width_mm" class="text-gray-700">Largeur (mm)</Label>
                                <Input id="bf-paper_width_mm" v-model.number="form.paper_width_mm" type="number" min="1" class="mt-1.5 w-full" />
                                <p v-if="formErrors.paper_width_mm" class="mt-1 text-sm text-red-600">{{ formErrors.paper_width_mm }}</p>
                            </div>
                            <div>
                                <Label for="bf-paper_height_mm" class="text-gray-700">Hauteur (mm)</Label>
                                <Input id="bf-paper_height_mm" v-model="form.paper_height_mm" type="number" min="0" class="mt-1.5 w-full" placeholder="Optionnel (auto pour ticket)" />
                                <p v-if="formErrors.paper_height_mm" class="mt-1 text-sm text-red-600">{{ formErrors.paper_height_mm }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Mise en page -->
                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-700">
                            <span class="flex h-6 w-6 items-center justify-center rounded bg-green-100 text-green-700">2</span>
                            Mise en page
                        </h3>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <Label class="text-gray-700">Marge haut (mm)</Label>
                                <Input v-model.number="form.margin_top" type="number" min="0" class="mt-1.5 w-full" />
                            </div>
                            <div>
                                <Label class="text-gray-700">Marge bas (mm)</Label>
                                <Input v-model.number="form.margin_bottom" type="number" min="0" class="mt-1.5 w-full" />
                            </div>
                            <div>
                                <Label class="text-gray-700">Marge gauche (mm)</Label>
                                <Input v-model.number="form.margin_left" type="number" min="0" class="mt-1.5 w-full" />
                            </div>
                            <div>
                                <Label class="text-gray-700">Marge droite (mm)</Label>
                                <Input v-model.number="form.margin_right" type="number" min="0" class="mt-1.5 w-full" />
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap items-center gap-6">
                            <div>
                                <Label class="text-gray-700">Taille police (px)</Label>
                                <Input v-model.number="form.font_size" type="number" min="6" max="24" class="mt-1.5 w-24" />
                            </div>
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 transition-colors hover:bg-gray-50">
                                <input v-model="form.show_table_border" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500" />
                                <span class="text-sm font-medium text-gray-700">Bordures tableau</span>
                            </label>
                        </div>
                    </div>

                    <!-- Type de modèle -->
                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-700">
                            <span class="flex h-6 w-6 items-center justify-center rounded bg-green-100 text-green-700">3</span>
                            Type de modèle
                        </h3>
                        <div class="space-y-4">
                            <div class="flex flex-wrap gap-4">
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border-2 px-4 py-3 transition-all"
                                    :class="form.type === 'page' ? 'border-green-500 bg-green-50' : 'border-gray-200 bg-white hover:border-gray-300'"
                                >
                                    <input v-model="form.type" type="radio" value="page" class="h-4 w-4 text-green-600 focus:ring-green-500" />
                                    <span class="font-medium text-gray-900">Page (A4)</span>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border-2 px-4 py-3 transition-all"
                                    :class="form.type === 'ticket' ? 'border-green-500 bg-green-50' : 'border-gray-200 bg-white hover:border-gray-300'"
                                >
                                    <input v-model="form.type" type="radio" value="ticket" class="h-4 w-4 text-green-600 focus:ring-green-500" />
                                    <span class="font-medium text-gray-900">Ticket (POS)</span>
                                </label>
                            </div>
                            <div class="flex flex-wrap gap-4">
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border-2 px-4 py-3 transition-all"
                                    :class="form.template_type === 'modular' ? 'border-green-500 bg-green-50' : 'border-gray-200 bg-white hover:border-gray-300'"
                                >
                                    <input v-model="form.template_type" type="radio" value="modular" class="h-4 w-4 text-green-600 focus:ring-green-500" />
                                    <span class="font-medium text-gray-900">Modulaire (Header + Footer)</span>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border-2 px-4 py-3 transition-all"
                                    :class="form.template_type === 'full' ? 'border-green-500 bg-green-50' : 'border-gray-200 bg-white hover:border-gray-300'"
                                >
                                    <input v-model="form.template_type" type="radio" value="full" class="h-4 w-4 text-green-600 focus:ring-green-500" />
                                    <span class="font-medium text-gray-900">Modèle complet</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div v-if="form.template_type === 'modular'" class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label class="text-gray-700">Modèle d'en-tête</Label>
                            <select v-model="form.header_template" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-gray-900 shadow-sm focus:border-green-500 focus:ring-1 focus:ring-green-500">
                                <option v-for="h in headersAvailable" :key="h" :value="h">{{ h }}</option>
                            </select>
                        </div>
                        <div>
                            <Label class="text-gray-700">Modèle de pied de page</Label>
                            <select v-model="form.footer_template" class="mt-1.5 w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-gray-900 shadow-sm focus:border-green-500 focus:ring-1 focus:ring-green-500">
                                <option v-for="f in footersAvailable" :key="f" :value="f">{{ f }}</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 bg-white px-4 py-3 transition-colors hover:bg-gray-50">
                        <input v-model="form.is_default" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500" />
                        <span class="font-medium text-gray-700">Définir comme format par défaut</span>
                    </label>

                    <div class="flex flex-wrap gap-3 border-t border-gray-200 pt-6">
                        <Button type="submit" :disabled="submitting">
                            {{ submitting ? 'Enregistrement...' : (editingId ? 'Mettre à jour' : 'Créer') }}
                        </Button>
                        <Button type="button" variant="outline" @click="cancelEdit">Annuler</Button>
                    </div>
                </form>
            </div>

            <!-- Liste des formats -->
            <div v-if="!showForm" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
                <div class="border-b border-gray-200 bg-gradient-to-r from-green-50 to-emerald-50/50 px-4 py-3">
                    <p class="text-sm font-medium text-gray-700">
                        <span class="font-semibold text-gray-900">{{ formats.length }}</span> format(s)
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Nom</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Code</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Dimensions</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Type</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Template</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Défaut</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="f in formats" :key="f.id" class="transition-colors hover:bg-green-50/50">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="font-medium text-gray-900">{{ f.name }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="rounded-md bg-gray-100 px-2 py-0.5 font-mono text-sm text-gray-700">{{ f.code }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                    {{ f.paper_width_mm }} × {{ f.paper_height_mm ?? 'auto' }} mm
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">{{ f.type }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ templateLabel(f) }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span v-if="f.is_default" class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-600" />
                                        Défaut
                                    </span>
                                    <span v-else class="text-xs text-gray-400">—</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" class="rounded-md p-1.5 text-gray-500 transition-colors hover:bg-green-100 hover:text-green-700" title="Modifier" @click="openEdit(f)">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                        </button>
                                        <button v-if="!f.is_default" type="button" class="rounded-md p-1.5 text-gray-500 transition-colors hover:bg-green-100 hover:text-green-700" title="Définir par défaut" @click="setAsDefault(f.id)">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        </button>
                                        <button type="button" class="rounded-md p-1.5 text-gray-500 transition-colors hover:bg-blue-100 hover:text-blue-700" title="Aperçu PDF" @click="openPreview(f.id)">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        </button>
                                        <button type="button" class="rounded-md p-1.5 text-gray-500 transition-colors hover:bg-red-100 hover:text-red-700" :disabled="formats.length <= 1" title="Supprimer" @click="deleteFormat(f.id)">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="formats.length === 0" class="flex flex-col items-center justify-center gap-4 py-12 text-center">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900">Aucun format configuré</p>
                        <p class="mt-1 text-sm text-gray-500">Créez un format pour commencer (A4, ticket 80mm, etc.).</p>
                    </div>
                    <button type="button" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700" @click="openCreate">
                        Créer un format
                    </button>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import axiosInstance from '@/lib/axios';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface BillingFormat {
    id: number;
    name: string;
    code: string;
    paper_width_mm: number;
    paper_height_mm: number | null;
    margin_top: number;
    margin_bottom: number;
    margin_left: number;
    margin_right: number;
    font_size: number;
    show_table_border: boolean;
    type: string;
    template_type: string;
    header_template: string | null;
    footer_template: string | null;
    body_template: string | null;
    is_default: boolean;
}

const route = (window as any).route as (name: string, params?: Record<string, number>) => string;
const pageDataUrl = '/api/settings/billing-formats/page-data';

const formats = ref<BillingFormat[]>([]);
const headersAvailable = ref<string[]>([]);
const footersAvailable = ref<string[]>([]);
const loading = ref(true);
const submitting = ref(false);
const flashSuccess = ref('');
const flashError = ref('');
const editingId = ref<number | null>(null);
const formErrors = ref<Record<string, string>>({});

const defaultForm = (): Record<string, unknown> => ({
    name: '',
    code: '',
    paper_width_mm: 210,
    paper_height_mm: 297,
    margin_top: 10,
    margin_bottom: 10,
    margin_left: 8,
    margin_right: 8,
    font_size: 10,
    show_table_border: true,
    type: 'page',
    template_type: 'modular',
    header_template: 'classique',
    footer_template: 'simple',
    body_template: null,
    is_default: false,
});

const form = ref<Record<string, unknown>>({ ...defaultForm() });
const showCreateForm = ref(false);

const showForm = computed(() => editingId.value !== null || showCreateForm.value);

async function loadPageData() {
    loading.value = true;
    flashError.value = '';
    try {
        const { data } = await axiosInstance.get(pageDataUrl);
        formats.value = data.formats ?? [];
        headersAvailable.value = data.headersAvailable ?? [];
        footersAvailable.value = data.footersAvailable ?? [];
    } catch (e: any) {
        flashError.value = e?.response?.data?.message || 'Erreur lors du chargement.';
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    editingId.value = null;
    showCreateForm.value = true;
    form.value = { ...defaultForm() };
    formErrors.value = {};
    flashSuccess.value = '';
    flashError.value = '';
}

function openEdit(f: BillingFormat) {
    editingId.value = f.id;
    form.value = { ...defaultForm(), ...f };
    formErrors.value = {};
    flashSuccess.value = '';
    flashError.value = '';
}

function cancelEdit() {
    editingId.value = null;
    showCreateForm.value = false;
    form.value = { ...defaultForm() };
    formErrors.value = {};
}

function templateLabel(f: BillingFormat) {
    if (f.template_type === 'modular') {
        return `Modulaire (${f.header_template || '-'} / ${f.footer_template || '-'})`;
    }
    return 'Complet';
}

function openPreview(formatId: number) {
    const url = `${route('settings.billing-formats.preview')}?format_id=${formatId}`;
    window.open(url, '_blank', 'noopener');
}

async function setAsDefault(formatId: number) {
    flashError.value = '';
    flashSuccess.value = '';
    try {
        const url = route('settings.billing-formats.set-default', { billing_format: formatId });
        const { data } = await axiosInstance.post(url, {}, { headers: { Accept: 'application/json' } });
        if (data.formats) formats.value = data.formats;
        flashSuccess.value = data.message || 'Défaut mis à jour.';
    } catch (e: any) {
        flashError.value = e?.response?.data?.message || 'Erreur.';
    }
}

async function deleteFormat(formatId: number) {
    if (!confirm('Supprimer ce format ?')) return;
    flashError.value = '';
    flashSuccess.value = '';
    try {
        const url = route('settings.billing-formats.destroy', { billing_format: formatId });
        const { data } = await axiosInstance.delete(url, { headers: { Accept: 'application/json' } });
        if (data.formats) formats.value = data.formats;
        flashSuccess.value = data.message || 'Format supprimé.';
    } catch (e: any) {
        const msg = e?.response?.data?.message || e?.response?.data?.error || 'Erreur.';
        flashError.value = Array.isArray(msg) ? msg[0] : msg;
    }
}

async function submit() {
    formErrors.value = {};
    flashError.value = '';
    flashSuccess.value = '';
    submitting.value = true;
    const id = editingId.value;
    const isUpdate = id !== null;
    const url = isUpdate
        ? route('settings.billing-formats.update', { billing_format: id! })
        : route('settings.billing-formats.store');
    const method = isUpdate ? 'put' : 'post';
    try {
        const { data } = await axiosInstance[method](url, form.value, { headers: { Accept: 'application/json' } });
        if (data.formats) formats.value = data.formats;
        flashSuccess.value = data.message || (isUpdate ? 'Mis à jour.' : 'Créé.');
        editingId.value = null;
        showCreateForm.value = false;
        form.value = { ...defaultForm() };
    } catch (e: any) {
        const err = e?.response?.data?.errors;
        if (err && typeof err === 'object') {
            const next: Record<string, string> = {};
            for (const [k, v] of Object.entries(err)) {
                next[k] = Array.isArray(v) ? (v[0] as string) : String(v);
            }
            formErrors.value = next;
        } else {
            flashError.value = e?.response?.data?.message || 'Erreur lors de l\'enregistrement.';
        }
    } finally {
        submitting.value = false;
    }
}

onMounted(() => {
    loadPageData();
});
</script>
