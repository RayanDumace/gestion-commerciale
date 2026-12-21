<template>
    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto w-full max-w-[1400px] space-y-5 px-4 py-5 lg:px-6">
            <header class="relative overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-slate-100 via-slate-50 to-transparent"></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 text-white shadow-lg shadow-slate-700/25 sm:flex"
                        >
                            <Settings2 class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">Gestion de stock · Dépréciation</p>
                            <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">Paramètres de dépréciation</h1>
                            <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                                Gérez les types de dépréciation, leurs taux par défaut et les comptes comptables utilisés lors de la validation.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                            @click="charger"
                        >
                            <RefreshCw class="h-4 w-4" :class="loading ? 'animate-spin' : ''" />
                            Actualiser
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                            @click="ouvrirCreation"
                        >
                            <Plus class="h-4 w-4" />
                            Nouveau type
                        </button>
                    </div>
                </div>
            </header>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 p-4">
                    <h2 class="text-sm font-semibold text-slate-900">Types de dépréciation</h2>
                    <p class="text-xs text-slate-500">{{ types.length }} type(s) paramétré(s)</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3">Code</th>
                                <th class="px-4 py-3">Libellé</th>
                                <th class="px-4 py-3 text-right">Taux défaut</th>
                                <th class="px-4 py-3">Compte charge</th>
                                <th class="px-4 py-3">Compte provision</th>
                                <th class="px-4 py-3">Compte reprise</th>
                                <th class="px-4 py-3 text-center">Actif</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="type in types" :key="type.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-700">{{ type.code }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ type.libelle }}</p>
                                    <p class="max-w-md truncate text-xs text-slate-500">{{ type.description || '—' }}</p>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ fmtNombre(type.taux_defaut) }} %</td>
                                <td class="px-4 py-3 text-slate-600">{{ type.compte_charge || '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ type.compte_provision || '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ type.compte_reprise || '—' }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                        :class="type.actif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                                    >
                                        {{ type.actif ? 'Oui' : 'Non' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button
                                            type="button"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-700"
                                            title="Modifier"
                                            @click="ouvrirEdition(type)"
                                        >
                                            <PencilLine class="h-4 w-4" />
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-700"
                                            title="Supprimer"
                                            @click="supprimer(type)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!loading && types.length === 0">
                                <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">Aucun type paramétré.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div
                v-if="modal.ouverte"
                class="fixed inset-0 z-[1300] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="modal.ouverte = false"
            >
                <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <div class="flex items-start justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">
                                {{ modal.id ? 'Modifier le type' : 'Nouveau type de dépréciation' }}
                            </h3>
                            <p class="text-xs text-slate-500">Le taux par défaut est proposé lors de la création d’un constat.</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            @click="modal.ouverte = false"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Code <span class="text-rose-500">*</span></span>
                                <input
                                    v-model="modal.form.code"
                                    type="text"
                                    placeholder="OBSOLESCENCE"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm uppercase outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                                />
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Libellé <span class="text-rose-500">*</span></span>
                                <input
                                    v-model="modal.form.libelle"
                                    type="text"
                                    placeholder="Obsolescence"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                                />
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Taux par défaut (%)</span>
                                <input
                                    v-model.number="modal.form.taux_defaut"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                                />
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Ordre d’affichage</span>
                                <input
                                    v-model.number="modal.form.ordre"
                                    type="number"
                                    min="0"
                                    step="1"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                                />
                            </label>
                        </div>

                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold text-slate-600">Description</span>
                            <textarea
                                v-model="modal.form.description"
                                rows="2"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                            ></textarea>
                        </label>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Compte charge</span>
                                <input
                                    v-model="modal.form.compte_charge"
                                    type="text"
                                    placeholder="6813"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                                />
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Compte provision</span>
                                <input
                                    v-model="modal.form.compte_provision"
                                    type="text"
                                    placeholder="391"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                                />
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Compte reprise</span>
                                <input
                                    v-model="modal.form.compte_reprise"
                                    type="text"
                                    placeholder="7813"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                                />
                            </label>
                        </div>

                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input
                                v-model="modal.form.actif"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            Type actif et proposé lors de la création d’un constat
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            @click="modal.ouverte = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                            :disabled="modal.loading"
                            @click="enregistrer"
                        >
                            <Loader2 v-if="modal.loading" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            Enregistrer
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <MessageModal
            v-model="messageModal.open"
            :title="messageModal.title"
            :message="messageModal.message"
            :type="messageModal.type"
            :confirm-text="messageModal.confirmText"
            :cancel-text="messageModal.cancelText"
            :show-cancel="messageModal.showCancel"
            @confirm="confirmMessageModal"
            @cancel="closeMessageModal(false)"
        />
    </div>
</template>

<script setup lang="ts">
import MessageModal from '@/components/modals/MessageModal.vue';
import { useMessageModal } from '@/composables/useMessageModal';
import axiosInstance from '@/lib/axios';
import { Loader2, PencilLine, Plus, RefreshCw, Save, Settings2, Trash2, X } from 'lucide-vue-next';
import { onMounted, reactive, ref } from 'vue';

const { messageModal, showMessage, showConfirm, closeMessageModal, confirmMessageModal } = useMessageModal();

const types = ref<any[]>([]);
const loading = ref(false);

const modal = reactive({
    ouverte: false,
    loading: false,
    id: null as number | null,
    form: {
        code: '',
        libelle: '',
        description: '',
        taux_defaut: 0,
        compte_charge: '6813',
        compte_provision: '391',
        compte_reprise: '7813',
        actif: true,
        ordre: 0,
    },
});

function fmtNombre(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(valeur || 0));
}

function reinitialiserForm(): void {
    modal.id = null;
    modal.form = {
        code: '',
        libelle: '',
        description: '',
        taux_defaut: 0,
        compte_charge: '6813',
        compte_provision: '391',
        compte_reprise: '7813',
        actif: true,
        ordre: types.value.length + 1,
    };
}

function ouvrirCreation(): void {
    reinitialiserForm();
    modal.ouverte = true;
}

function ouvrirEdition(type: any): void {
    modal.id = type.id;
    modal.form = {
        code: type.code,
        libelle: type.libelle,
        description: type.description || '',
        taux_defaut: Number(type.taux_defaut || 0),
        compte_charge: type.compte_charge || '6813',
        compte_provision: type.compte_provision || '391',
        compte_reprise: type.compte_reprise || '7813',
        actif: Boolean(type.actif),
        ordre: Number(type.ordre || 0),
    };
    modal.ouverte = true;
}

async function charger(): Promise<void> {
    loading.value = true;

    try {
        const response = await axiosInstance.get('/types-depreciations');
        types.value = response.data.types || [];
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'Impossible de charger les types de dépréciation.', { type: 'error' });
    } finally {
        loading.value = false;
    }
}

async function enregistrer(): Promise<void> {
    modal.loading = true;

    const payload = {
        ...modal.form,
        code: (modal.form.code || '').toUpperCase().replace(/\s+/g, '_'),
        taux_defaut: Number(modal.form.taux_defaut || 0),
        ordre: Number(modal.form.ordre || 0),
    };

    try {
        if (modal.id) {
            await axiosInstance.put(`/types-depreciations/${modal.id}`, payload);
            await showMessage('Type de dépréciation mis à jour.', { type: 'success' });
        } else {
            await axiosInstance.post('/types-depreciations', payload);
            await showMessage('Type de dépréciation créé.', { type: 'success' });
        }

        modal.ouverte = false;
        await charger();
    } catch (error: any) {
        const messages = error?.response?.data?.errors;
        const premier = messages ? Object.values(messages).flat()[0] : null;
        await showMessage(premier || error?.response?.data?.message || 'L’enregistrement a échoué.', { type: 'error' });
    } finally {
        modal.loading = false;
    }
}

async function supprimer(type: any): Promise<void> {
    const confirme = await showConfirm(`Supprimer le type « ${type.libelle} » ? S’il est déjà utilisé, il sera simplement désactivé.`, {
        title: 'Supprimer le type',
        confirmText: 'Supprimer',
    });

    if (!confirme) return;

    try {
        const response = await axiosInstance.delete(`/types-depreciations/${type.id}`);
        await showMessage(response.data.message || 'Type supprimé.', { type: 'success' });
        await charger();
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'La suppression a échoué.', { type: 'error' });
    }
}

onMounted(charger);
</script>
