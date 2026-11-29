<template>
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button
                            v-for="numero in 3"
                            :key="numero"
                            type="button"
                            class="flex items-center gap-2 rounded-full px-3 py-1.5 text-[11px] font-bold transition"
                            :class="numero === etape ? 'bg-indigo-600 text-white' : numero < etape ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                            @click="numero < etape && (etape = numero)"
                        >
                            <Check v-if="numero < etape" class="h-3.5 w-3.5" />
                            <span v-else>{{ numero }}</span>
                            {{ libellesEtapes[numero - 1] }}
                        </button>
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500">Brouillon enregistré automatiquement</span>
                </div>
            </section>

            <FormSection v-if="etape === 1" title="Contexte de l’opération" description="La caisse et le caissier déterminent le périmètre de l’écriture." :step="1" :tone="estSortie ? 'rose' : 'emerald'">
                <template #icon><Landmark class="h-4 w-4" /></template>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Caisse</label>
                        <select v-model="form.caisse_id" :class="inputClass">
                            <option value="">Sélectionner une caisse</option>
                            <option v-for="caisse in espace.caissesAgence.value" :key="caisse.id" :value="caisse.id">{{ caisse.nom }}</option>
                        </select>
                        <p v-if="erreurs.caisse_id" class="mt-1 text-[11px] font-semibold text-rose-600">{{ erreurs.caisse_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Caissier</label>
                        <select v-model="form.caissier_id" :class="inputClass">
                            <option value="">Sélectionner un caissier</option>
                            <option v-for="caissier in caissiersAgence" :key="caissier.id" :value="caissier.id">{{ caissier.nom }}</option>
                        </select>
                        <p v-if="erreurs.caissier_id" class="mt-1 text-[11px] font-semibold text-rose-600">{{ erreurs.caissier_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Date et heure</label>
                        <input v-model="form.date_operation" type="datetime-local" :class="inputClass" />
                        <p v-if="erreurs.date_operation" class="mt-1 text-[11px] font-semibold text-rose-600">{{ erreurs.date_operation }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Mode de validation</label>
                        <select v-model="form.statut" :class="inputClass">
                            <option value="valide">Validation immédiate</option>
                            <option value="en_attente">Soumettre à validation</option>
                        </select>
                    </div>
                </div>
            </FormSection>

            <FormSection v-else-if="etape === 2" title="Détails de l’opération" description="Le document est facultatif mais permet de détecter les doublons." :step="2" :tone="estSortie ? 'rose' : 'emerald'">
                <template #icon><Receipt class="h-4 w-4" /></template>
                <div class="space-y-4">
                    <CaisseDocumentPicker v-model="form.document" :doublon="doublonDocument" @select="appliquerDocument" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Montant (FCFA)</label>
                            <input v-model="form.montant" type="number" min="0" step="0.01" placeholder="0" :class="inputClass" />
                            <p v-if="erreurs.montant" class="mt-1 text-[11px] font-semibold text-rose-600">{{ erreurs.montant }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Motif {{ estSortie ? '(obligatoire)' : '(facultatif)' }}</label>
                            <input v-model="form.motif" type="text" :class="inputClass" />
                            <p v-if="erreurs.motif" class="mt-1 text-[11px] font-semibold text-rose-600">{{ erreurs.motif }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Description</label>
                        <textarea v-model="form.description" rows="3" maxlength="1000" placeholder="Précisez la nature de l’opération" :class="inputClass"></textarea>
                        <p v-if="erreurs.description" class="mt-1 text-[11px] font-semibold text-rose-600">{{ erreurs.description }}</p>
                    </div>
                </div>
            </FormSection>

            <FormSection v-else title="Confirmer l’opération" description="Vérifiez les informations avant enregistrement définitif." :step="3" tone="indigo">
                <template #icon><ClipboardCheck class="h-4 w-4" /></template>
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div v-for="detail in resume" :key="detail.label" class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                        <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">{{ detail.label }}</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-800">{{ detail.valeur || '—' }}</dd>
                    </div>
                </dl>
                <div
                    v-if="doublonDocument"
                    class="mt-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-semibold text-amber-800"
                >
                    <TriangleAlert class="mt-0.5 h-4 w-4 shrink-0" />
                    Un mouvement utilise déjà ce document. Vérifiez avant de confirmer.
                </div>
            </FormSection>

            <div class="flex items-center justify-between gap-3">
                <button v-if="etape > 1" type="button" :class="boutonSecondaire" @click="allerEtapePrecedente()">
                    <ArrowLeft class="h-4 w-4" />
                    Retour
                </button>
                <span v-else></span>
                <button v-if="etape < 3" type="button" :class="boutonPrimaire" @click="allerEtapeSuivante()">
                    Continuer
                    <ArrowRight class="h-4 w-4" />
                </button>
                <button v-else type="button" :class="boutonPrimaire" :disabled="enCours || !!doublonDocument" @click="soumettre()">
                    <Check class="h-4 w-4" />
                    {{ enCours ? 'Enregistrement...' : `Enregistrer l’${libelle}` }}
                </button>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm xl:sticky xl:top-4">
                <h2 class="text-sm font-bold text-slate-900">Solde projeté</h2>
                <p class="mt-0.5 text-[11px] text-slate-500"> calculé avec l’opération en cours</p>
                <div class="mt-4 space-y-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-500">Solde actuel</span>
                        <span class="font-bold text-slate-800">{{ formatMontant(espace.soldeActuel.value) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-500">Impact</span>
                        <span class="font-bold" :class="estSortie ? 'text-rose-600' : 'text-emerald-600'">
                            {{ estSortie ? '−' : '+' }} {{ formatMontant(montantSaisi) }}
                        </span>
                    </div>
                    <div class="rounded-xl bg-slate-900 p-4 text-white">
                        <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Après opération</p>
                        <p class="mt-1 text-2xl font-black" :class="depassement ? 'text-rose-400' : 'text-emerald-300'">{{ formatMontant(soldeProjete) }}</p>
                    </div>
                    <p v-if="depassement" class="rounded-xl bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-700">
                        Dépassement : le montant excède le solde disponible.
                    </p>
                    <p v-if="form.statut === 'en_attente'" class="rounded-xl bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-700">
                        Cette opération sera ajoutée à la file de validation et n’impactera pas le solde avant décision.
                    </p>
                </div>
            </div>
        </aside>
    </div>
</template>

<script setup lang="ts">
import CaisseDocumentPicker from '@/components/caisse/CaisseDocumentPicker.vue';
import FormSection from '@/components/shared/FormSection.vue';
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { useCaisseOperation, type TypeOperation } from '@/composables/useCaisseOperation';
import { formatMontant, statutMouvementLabel, typeMouvementLabel } from '@/utils/formatCaisse';
import { ArrowLeft, ArrowRight, Check, ClipboardCheck, Landmark, Receipt, TriangleAlert } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    type: TypeOperation;
}>();

const espace = useCaisseWorkspace();
const { form, etape, enCours, erreurs, libelle, estSortie, montantSaisi, soldeProjete, depassement, doublonDocument, allerEtapeSuivante, allerEtapePrecedente, appliquerDocument, soumettre } =
    useCaisseOperation(props.type);

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';
const boutonSecondaire = 'inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:border-indigo-200 hover:text-indigo-700';
const boutonPrimaire = 'inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-40';

const libellesEtapes = ['Contexte', 'Détails', 'Confirmation'];

const caissiersAgence = computed(() =>
    espace.contexte.caissiers.filter(
        (caissier: any) => !espace.contexte.selection.agence_id || String(caissier.agence_id) === String(espace.contexte.selection.agence_id),
    ),
);

const resume = computed(() => [
    { label: 'Type', valeur: typeMouvementLabel(props.type) },
    { label: 'Caisse', valeur: espace.caissesAgence.value.find((c: any) => String(c.id) === String(form.caisse_id))?.nom },
    { label: 'Caissier', valeur: espace.contexte.caissiers.find((c: any) => String(c.id) === String(form.caissier_id))?.nom },
    { label: 'Montant', valeur: formatMontant(montantSaisi.value) },
    { label: 'Date', valeur: form.date_operation },
    { label: 'Validation', valeur: statutMouvementLabel(form.statut) },
    { label: 'Document', valeur: form.document },
    { label: 'Motif', valeur: form.motif },
]);
</script>
