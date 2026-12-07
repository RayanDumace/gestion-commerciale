<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { onMounted, reactive, ref, watch } from 'vue';
import AchatsConfirmModal from './AchatsConfirmModal.vue';
import AchatsToast from './AchatsToast.vue';
import { useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney } = useAchats();

type FournisseurForm = {
    id?: number;
    code: string;
    nom: string;
    abrege: string;
    contact_nom: string;
    telephone: string;
    email: string;
    adresse: string;
    nui: string;
    rcc: string;
    bp: string;
    conditions_paiement: string;
    delai_echeance: number;
    plafond_credit: number;
    statut: string;
    notes: string;
};

function formulaireVide(): FournisseurForm {
    return {
        code: '',
        nom: '',
        abrege: '',
        contact_nom: '',
        telephone: '',
        email: '',
        adresse: '',
        nui: '',
        rcc: '',
        bp: '',
        conditions_paiement: '',
        delai_echeance: 30,
        plafond_credit: 0,
        statut: 'actif',
        notes: '',
    };
}

const loading = ref(true);
const saving = ref(false);
const fournisseurs = ref<any[]>([]);
const recherche = ref('');
const page = ref(1);
const dernierePage = ref(1);
const total = ref(0);
const formulaire = reactive<FournisseurForm>(formulaireVide());
const modalOuvert = ref(false);
const suppression = ref<any | null>(null);

let rechercheTimer: ReturnType<typeof setTimeout> | null = null;

async function charger(): Promise<void> {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/achats/fournisseurs', {
            params: { search: recherche.value || undefined, page: page.value, per_page: 20 },
        });
        fournisseurs.value = response.data.data ?? [];
        dernierePage.value = response.data.last_page ?? 1;
        total.value = response.data.total ?? 0;
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les fournisseurs.'), 'error');
    } finally {
        loading.value = false;
    }
}

function ouvrirCreation(): void {
    Object.assign(formulaire, formulaireVide());
    modalOuvert.value = true;
}

function ouvrirEdition(fournisseur: Record<string, any>): void {
    Object.assign(formulaire, formulaireVide(), {
        id: fournisseur.id,
        code: fournisseur.code ?? '',
        nom: fournisseur.nom ?? '',
        abrege: fournisseur.abrege ?? '',
        contact_nom: fournisseur.contact_nom ?? '',
        telephone: fournisseur.telephone ?? '',
        email: fournisseur.email ?? '',
        adresse: fournisseur.adresse ?? '',
        nui: fournisseur.nui ?? '',
        rcc: fournisseur.rcc ?? '',
        bp: fournisseur.bp ?? '',
        conditions_paiement: fournisseur.conditions_paiement ?? '',
        delai_echeance: Number(fournisseur.delai_echeance ?? 30),
        plafond_credit: Number(fournisseur.plafond_credit ?? 0),
        statut: fournisseur.statut ?? 'actif',
        notes: fournisseur.notes ?? '',
    });
    modalOuvert.value = true;
}

async function enregistrer(): Promise<void> {
    if (!formulaire.nom.trim()) {
        showToast('Le nom du fournisseur est obligatoire.', 'warning');
        return;
    }
    saving.value = true;
    const payload = {
        code: formulaire.code.trim() || null,
        nom: formulaire.nom.trim(),
        abrege: formulaire.abrege || null,
        contact_nom: formulaire.contact_nom || null,
        telephone: formulaire.telephone || null,
        email: formulaire.email || null,
        adresse: formulaire.adresse || null,
        nui: formulaire.nui || null,
        rcc: formulaire.rcc || null,
        bp: formulaire.bp || null,
        conditions_paiement: formulaire.conditions_paiement || null,
        delai_echeance: Number(formulaire.delai_echeance || 0),
        plafond_credit: Number(formulaire.plafond_credit || 0),
        statut: formulaire.statut,
        notes: formulaire.notes || null,
    };
    try {
        if (formulaire.id) {
            await axiosInstance.put(`/api/achats/fournisseurs/${formulaire.id}`, payload);
            showToast('Fournisseur mis à jour.', 'success');
        } else {
            const response = await axiosInstance.post('/api/achats/fournisseurs', payload);
            showToast(`Fournisseur ${response.data.code} créé.`, 'success');
        }
        modalOuvert.value = false;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'L’enregistrement du fournisseur a échoué.'), 'error');
    } finally {
        saving.value = false;
    }
}

async function supprimer(): Promise<void> {
    if (!suppression.value) {
        return;
    }
    saving.value = true;
    try {
        await axiosInstance.delete(`/api/achats/fournisseurs/${suppression.value.id}`);
        showToast('Fournisseur supprimé.', 'warning');
        suppression.value = null;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'La suppression du fournisseur a échoué.'), 'error');
    } finally {
        saving.value = false;
    }
}

watch(recherche, () => {
    if (rechercheTimer) {
        clearTimeout(rechercheTimer);
    }
    rechercheTimer = setTimeout(() => {
        page.value = 1;
        charger();
    }, 350);
});

function changerPage(nouvellePage: number): void {
    if (nouvellePage < 1 || nouvellePage > dernierePage.value) {
        return;
    }
    page.value = nouvellePage;
    charger();
}

onMounted(charger);
</script>

<template>
    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6">
        <AchatsToast :toast="toast" />

        <header class="mx-auto max-w-7xl">
            <div class="rounded-3xl bg-gradient-to-r from-emerald-700 via-teal-700 to-cyan-700 p-6 text-white shadow-lg">
                <p class="text-xs font-medium tracking-widest text-emerald-100 uppercase">Gestion commerciale · Achats</p>
                <h1 class="mt-2 text-2xl font-semibold">Référentiel fournisseurs</h1>
                <p class="mt-1 max-w-3xl text-sm text-emerald-50">
                    Gérez les coordonnées, conditions de paiement, délais d’échéance et plafonds de crédit des fournisseurs.
                </p>
            </div>
        </header>

        <main class="mx-auto mt-6 max-w-7xl">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Fournisseurs</h2>
                        <p class="text-xs text-slate-500">{{ total }} fournisseur(s) enregistré(s)</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
                        @click="ouvrirCreation"
                    >
                        + Nouveau fournisseur
                    </button>
                </div>

                <div class="mt-4">
                    <input
                        v-model="recherche"
                        type="text"
                        placeholder="Rechercher par nom, code, téléphone ou e-mail..."
                        class="w-full max-w-md rounded-xl border-slate-200 text-sm shadow-sm focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                    />
                </div>

                <div v-if="loading" class="mt-4 animate-pulse space-y-2">
                    <div v-for="n in 5" :key="n" class="h-14 rounded-xl bg-slate-100"></div>
                </div>

                <p v-else-if="!fournisseurs.length" class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">
                    Aucun fournisseur trouvé. Créez votre premier fournisseur pour commencer les achats.
                </p>

                <div v-else class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                                <th class="py-2 pr-4">Code</th>
                                <th class="py-2 pr-4">Fournisseur</th>
                                <th class="py-2 pr-4">Contact</th>
                                <th class="py-2 pr-4">Conditions</th>
                                <th class="py-2 pr-4 text-right">Solde / dette</th>
                                <th class="py-2 pr-4">Statut</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="fournisseur in fournisseurs"
                                :key="fournisseur.id"
                                class="border-b border-slate-100 last:border-0 hover:bg-slate-50"
                            >
                                <td class="py-2 pr-4 font-mono text-xs text-slate-500">{{ fournisseur.code }}</td>
                                <td class="py-2 pr-4">
                                    <p class="font-medium text-slate-800">{{ fournisseur.nom }}</p>
                                    <p class="text-xs text-slate-500">{{ fournisseur.adresse || '—' }}</p>
                                </td>
                                <td class="py-2 pr-4 text-xs text-slate-600">
                                    <p>{{ fournisseur.telephone || '—' }}</p>
                                    <p class="text-slate-400">{{ fournisseur.email || '—' }}</p>
                                </td>
                                <td class="py-2 pr-4 text-xs text-slate-600">
                                    <p>{{ fournisseur.conditions_paiement || 'Non précisé' }}</p>
                                    <p class="text-slate-400">{{ fournisseur.delai_echeance }} jour(s)</p>
                                </td>
                                <td class="py-2 pr-4 text-right">
                                    <span :class="Number(fournisseur.solde) > 0 ? 'text-rose-600' : 'text-emerald-600'" class="font-semibold">
                                        {{ formatMoney(Math.abs(Number(fournisseur.solde ?? 0))) }}
                                    </span>
                                    <p class="text-[10px] text-slate-400">{{ Number(fournisseur.solde) > 0 ? 'Dette' : 'Avance / soldé' }}</p>
                                </td>
                                <td class="py-2 pr-4">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-medium"
                                        :class="fournisseur.statut === 'actif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                    >
                                        {{ fournisseur.statut }}
                                    </span>
                                </td>
                                <td class="py-2 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button class="text-xs font-medium text-indigo-600 hover:text-indigo-700" @click="ouvrirEdition(fournisseur)">
                                            Modifier
                                        </button>
                                        <button class="text-xs font-medium text-rose-600 hover:text-rose-700" @click="suppression = fournisseur">
                                            Supprimer
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex items-center justify-between text-xs text-slate-500">
                    <span>{{ total }} fournisseur(s)</span>
                    <div class="flex items-center gap-2">
                        <button
                            class="rounded-lg border px-2 py-1 hover:bg-slate-50 disabled:opacity-40"
                            :disabled="page <= 1"
                            @click="changerPage(page - 1)"
                        >
                            Précédent
                        </button>
                        <span>Page {{ page }} / {{ dernierePage }}</span>
                        <button
                            class="rounded-lg border px-2 py-1 hover:bg-slate-50 disabled:opacity-40"
                            :disabled="page >= dernierePage"
                            @click="changerPage(page + 1)"
                        >
                            Suivant
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <div v-if="modalOuvert" class="fixed inset-0 z-[80] flex items-start justify-center overflow-auto bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="my-8 w-full max-w-3xl rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200/60">
                <h3 class="text-lg font-semibold text-slate-800">
                    {{ formulaire.id ? 'Modifier le fournisseur' : 'Nouveau fournisseur' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">Le code est généré automatiquement s’il n’est pas renseigné.</p>
                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Nom *</label>
                        <input v-model="formulaire.nom" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Code</label>
                        <input
                            v-model="formulaire.code"
                            type="text"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                            placeholder="Auto"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Abrégé</label>
                        <input v-model="formulaire.abrege" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Personne de contact</label>
                        <input v-model="formulaire.contact_nom" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Téléphone</label>
                        <input v-model="formulaire.telephone" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">E-mail</label>
                        <input v-model="formulaire.email" type="email" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Adresse</label>
                        <input v-model="formulaire.adresse" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">NUI</label>
                        <input v-model="formulaire.nui" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">RCC</label>
                        <input v-model="formulaire.rcc" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Boîte postale</label>
                        <input v-model="formulaire.bp" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Conditions de paiement</label>
                        <input
                            v-model="formulaire.conditions_paiement"
                            type="text"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                            placeholder="30 jours fin de mois"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Délai d’échéance (jours)</label>
                        <input
                            v-model.number="formulaire.delai_echeance"
                            type="number"
                            min="0"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Plafond de crédit</label>
                        <input
                            v-model.number="formulaire.plafond_credit"
                            type="number"
                            min="0"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Statut</label>
                        <select v-model="formulaire.statut" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Notes</label>
                        <textarea v-model="formulaire.notes" rows="2" class="w-full rounded-xl border-slate-200 text-sm shadow-sm"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        :disabled="saving"
                        @click="modalOuvert = false"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
                        :disabled="saving"
                        @click="enregistrer"
                    >
                        {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
                    </button>
                </div>
            </div>
        </div>

        <AchatsConfirmModal
            :show="Boolean(suppression)"
            title="Supprimer le fournisseur"
            :message="`Confirmez la suppression de ${suppression?.nom ?? ''}. Un fournisseur lié à des ordres d’achat ne peut pas être supprimé.`"
            confirm-label="Supprimer"
            confirm-class="bg-rose-600 hover:bg-rose-700"
            :processing="saving"
            @cancel="suppression = null"
            @confirm="supprimer"
        />
    </div>
</template>
