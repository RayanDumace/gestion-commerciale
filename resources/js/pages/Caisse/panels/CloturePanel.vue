<template>
    <div class="space-y-5">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-slate-900 to-indigo-900 p-5 text-white">
                <div>
                    <p class="text-[10px] font-bold tracking-[0.2em] text-indigo-200 uppercase">Espace caisse · Bilan du jour</p>
                    <h1 class="mt-1 text-xl font-black tracking-tight sm:text-2xl">📅 Clôture Journalière</h1>
                    <p class="mt-1 text-sm text-indigo-100">📊 Bilan de la journée · {{ resume.date_formatee || dateFormateeLocale }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-3 py-1.5 text-[11px] font-bold" :class="classeStatut">
                        {{ libelleStatut }}
                    </span>
                    <span v-if="resume.date_automatique" class="rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-semibold text-indigo-100">
                        Date automatique
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-end gap-3 p-4">
                <div class="min-w-[170px] flex-1">
                    <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Date de clôture</label>
                    <input :value="espace.clotureDate.value" type="date" :class="inputClass" @change="changerDate" />
                </div>
                <div class="min-w-[190px] flex-1">
                    <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Périmètre</label>
                    <select :value="espace.contexte.selection.caisse_id ?? ''" :class="inputClass" @change="changerCaisse">
                        <option value="">Toutes les caisses de l’agence</option>
                        <option v-for="caisse in espace.caissesAgence.value" :key="caisse.id" :value="caisse.id">
                            {{ caisse.nom || caisse.nom_caisse }}
                        </option>
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" :class="boutonSecondaire" :disabled="espace.chargement.cloture" @click="actualiser">
                        <RefreshCw class="h-4 w-4" :class="espace.chargement.cloture ? 'animate-spin' : ''" />
                        Actualiser
                    </button>
                    <button type="button" :class="boutonSecondaire" @click="telechargerRapport">
                        <FileDown class="h-4 w-4" />
                        Rapport PDF
                    </button>
                    <button
                        v-if="!statutSaisie"
                        type="button"
                        :class="boutonPrimaire"
                        :disabled="espace.chargement.cloture || espace.contexte.cloture.cloturee"
                        @click="ouvrir"
                    >
                        <UnlockKeyhole class="h-4 w-4" />
                        Ouvrir
                    </button>
                    <button
                        v-if="statutSaisie"
                        type="button"
                        :class="boutonSecondaire"
                        :disabled="espace.chargement.cloture"
                        @click="fermer"
                    >
                        <LockKeyhole class="h-4 w-4" />
                        Fermer la saisie
                    </button>
                    <button
                        type="button"
                        :class="boutonValidation"
                        :disabled="espace.chargement.cloture || espace.contexte.cloture.cloturee"
                        @click="valider"
                    >
                        <Lock class="h-4 w-4" />
                        Valider la clôture
                    </button>
                </div>
            </div>

            <p v-if="!statutSaisie" class="border-t border-amber-100 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-800">
                La saisie des mouvements est bloquée pour cette date. Ouvrez la fenêtre pour l’autoriser à nouveau.
            </p>
        </section>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="indicateur in indicateurs" :key="indicateur.label" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">{{ indicateur.label }}</p>
                <p class="mt-1 text-xl font-black" :class="indicateur.tone">{{ indicateur.valeur }}</p>
            </article>
        </section>

        <section class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
            <button
                v-for="groupe in groupes"
                :key="groupe"
                type="button"
                class="rounded-xl px-4 py-2 text-xs font-bold transition"
                :class="groupeActif === groupe ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
                @click="choisirGroupe(groupe)"
            >
                {{ groupe }}
            </button>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ sectionCourante?.titre || 'Bilan' }}</h2>
                    <p class="text-[11px] text-slate-500">{{ sectionCourante?.description || 'Chargement du bilan…' }}</p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="section in sectionsDuGroupe"
                        :key="section.cle"
                        type="button"
                        class="rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition"
                        :class="sectionActif === section.cle ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-indigo-50 hover:text-indigo-700'"
                        @click="choisirSection(section.cle)"
                    >
                        {{ section.titre }}
                    </button>
                </div>
            </header>

            <div v-if="chargementSection" class="space-y-3 p-4">
                <div v-for="index in 5" :key="index" class="h-10 animate-pulse rounded-lg bg-slate-100"></div>
            </div>

            <template v-else>
                <div v-if="sectionActif === 'synthese'" class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article v-for="carte in cartesSynthese" :key="carte.label" class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">{{ carte.label }}</p>
                        <p class="mt-1 text-lg font-black" :class="carte.tone">{{ carte.valeur }}</p>
                        <p v-if="carte.detail" class="mt-1 text-[11px] text-slate-500">{{ carte.detail }}</p>
                    </article>
                </div>

                <div v-else-if="sectionActif === 'ecarts'" class="overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3">Caisse</th>
                                <th class="px-4 py-3 text-right">Solde théorique</th>
                                <th class="px-4 py-3">Solde compté</th>
                                <th class="px-4 py-3 text-right">Écart</th>
                                <th class="px-4 py-3">Justification</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="ecart in ecarts" :key="ecart.caisse_id">
                                <td class="px-4 py-3">
                                    <p class="text-xs font-bold text-slate-800">{{ ecart.caisse_nom }}</p>
                                    <p class="text-[11px] text-slate-400">{{ ecart.agence }}</p>
                                </td>
                                <td class="px-4 py-3 text-right text-xs font-bold text-slate-700">{{ formatMontant(ecart.solde_theorique) }}</td>
                                <td class="px-4 py-3">
                                    <input v-model="ecart.solde_reel" type="number" step="0.01" :class="inputClass" placeholder="Montant compté" @input="calculerEcart(ecart)" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="text-xs font-black" :class="ecart.ecart === 0 || ecart.ecart == null ? 'text-slate-400' : 'text-rose-600'">
                                        {{ ecart.ecart == null ? '—' : formatMontant(ecart.ecart) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <input v-model="ecart.justification" type="text" :class="inputClass" placeholder="Ex. espèces non déposées" @input="calculerEcart(ecart)" />
                                </td>
                            </tr>
                            <tr v-if="ecarts.length === 0">
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Aucune caisse à contrôler.</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="border-t border-slate-100 px-4 py-3">
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Commentaire de clôture</label>
                        <input v-model="commentaire" type="text" :class="inputClass" placeholder="Observation générale sur la journée" />
                    </div>
                </div>

                <template v-else>
                    <div v-if="totaux.length" class="grid gap-2 border-b border-slate-100 p-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div v-for="(total, index) in totaux" :key="index" class="rounded-xl bg-slate-50 px-3 py-2">
                            <p class="truncate text-[10px] font-bold tracking-wider text-slate-400 uppercase">{{ total.mode_paiement || total.nature || 'Total' }}</p>
                            <p class="text-sm font-black text-slate-800">{{ formatMontant(total.montant_total) }}</p>
                            <p class="text-[11px] text-slate-500">{{ total.nombre }} opération(s)</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="bg-slate-50 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                <tr>
                                    <th v-for="colonne in colonnes" :key="colonne.cle" class="px-4 py-3" :class="colonne.align === 'right' ? 'text-right' : ''">
                                        {{ colonne.label }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(ligne, index) in lignes" :key="ligne.id ?? index" class="hover:bg-slate-50/60">
                                    <td v-for="colonne in colonnes" :key="colonne.cle" class="px-4 py-3 text-xs" :class="colonne.align === 'right' ? 'text-right' : ''">
                                        <span v-if="colonne.statut" class="rounded-full px-2 py-1 text-[10px] font-bold" :class="classeStatutLigne(valeur(ligne, colonne.cle))">
                                            {{ valeur(ligne, colonne.cle) || '—' }}
                                        </span>
                                        <span v-else :class="colonne.montant ? 'font-bold text-slate-800' : 'text-slate-600'">
                                            {{ colonne.montant ? formatMontant(valeur(ligne, colonne.cle)) : (valeur(ligne, colonne.cle) ?? '—') }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="lignes.length === 0">
                                    <td :colspan="Math.max(colonnes.length, 1)" class="px-4 py-10 text-center text-sm text-slate-500">
                                        Aucune donnée pour cette section.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <PaginationSimple :pagination="pagination" label="ligne(s)" :disabled="chargementSection" @change="changerPage" />
                </template>
            </template>
        </section>
    </div>
</template>

<script setup lang="ts">
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import PaginationSimple from '@/components/ui/PaginationSimple.vue';
import { formatMontant as formaterMontant } from '@/utils/formatCaisse';
import { getDownloadUrl } from '@/utils/url';
import { FileDown, Lock, LockKeyhole, RefreshCw, UnlockKeyhole } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

type Colonne = {
    cle: string;
    label: string;
    align?: 'left' | 'right';
    montant?: boolean;
    statut?: boolean;
};

const espace = useCaisseWorkspace();
const resume = espace.clotureResume;
const groupes = ['Bilan', 'Détails', 'Contrôle', 'Historique'];

const COLONNES: Record<string, Colonne[]> = {
    factures: [
        { cle: 'code_facture', label: 'Référence' },
        { cle: 'type_label', label: 'Type' },
        { cle: 'client', label: 'Client' },
        { cle: 'date_facture', label: 'Date' },
        { cle: 'montant_ttc', label: 'Montant TTC', align: 'right', montant: true },
        { cle: 'statut', label: 'Statut', statut: true },
    ],
    encaissements: [
        { cle: 'mode_paiement', label: 'Mode' },
        { cle: 'heure', label: 'Heure' },
        { cle: 'reference', label: 'Référence' },
        { cle: 'document', label: 'Document' },
        { cle: 'description', label: 'Description' },
        { cle: 'montant', label: 'Montant', align: 'right', montant: true },
    ],
    decaissements: [
        { cle: 'nature', label: 'Nature' },
        { cle: 'heure', label: 'Heure' },
        { cle: 'reference', label: 'Référence' },
        { cle: 'description', label: 'Description' },
        { cle: 'montant', label: 'Montant', align: 'right', montant: true },
    ],
    mouvements: [
        { cle: 'heure', label: 'Heure' },
        { cle: 'type', label: 'Type' },
        { cle: 'libelle', label: 'Libellé' },
        { cle: 'caisse', label: 'Caisse' },
        { cle: 'caissier', label: 'Caissier' },
        { cle: 'montant_brut', label: 'Montant', align: 'right', montant: true },
        { cle: 'statut', label: 'Statut', statut: true },
    ],
    arrete: [
        { cle: 'caisse_nom', label: 'Caisse' },
        { cle: 'agence', label: 'Agence' },
        { cle: 'nombre_mouvements', label: 'Mouvements' },
        { cle: 'solde_initial', label: 'Solde initial', align: 'right', montant: true },
        { cle: 'variation', label: 'Variation', align: 'right', montant: true },
        { cle: 'solde_final', label: 'Solde final', align: 'right', montant: true },
    ],
    rapprochements: [
        { cle: 'caissier', label: 'Caissier' },
        { cle: 'caisse', label: 'Caisse' },
        { cle: 'statut', label: 'Statut', statut: true },
        { cle: 'observation', label: 'Observation' },
    ],
    validation: [
        { cle: 'date_operation', label: 'Date' },
        { cle: 'type', label: 'Type' },
        { cle: 'libelle', label: 'Libellé' },
        { cle: 'caisse', label: 'Caisse' },
        { cle: 'montant_brut', label: 'Montant', align: 'right', montant: true },
        { cle: 'statut', label: 'Statut', statut: true },
    ],
    historique: [
        { cle: 'date_cloture_formatee', label: 'Date' },
        { cle: 'agence', label: 'Agence' },
        { cle: 'caisse', label: 'Caisse' },
        { cle: 'encaissements', label: 'Encaissements', align: 'right', montant: true },
        { cle: 'decaissements', label: 'Décaissements', align: 'right', montant: true },
        { cle: 'solde_final', label: 'Solde final', align: 'right', montant: true },
        { cle: 'valide_par', label: 'Validée par' },
    ],
};

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';
const boutonSecondaire =
    'inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-indigo-200 hover:text-indigo-700 disabled:opacity-40';
const boutonPrimaire =
    'inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:opacity-40';
const boutonValidation =
    'inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-indigo-700 disabled:opacity-40';

const groupeActif = ref('Bilan');
const sectionActif = ref('synthese');
const commentaire = ref('');

const dateFormateeLocale = computed(() => {
    const date = espace.clotureDate.value;
    if (!date) {
        return '';
    }
    const [annee, mois, jour] = date.split('-');
    return `${jour}/${mois}/${annee}`;
});

const statut = computed(() => espace.contexte.cloture.statut || 'ouverte');
const statutSaisie = computed(() => statut.value === 'ouverte');
const libelleStatut = computed(() => {
    if (espace.contexte.cloture.cloturee) {
        return 'Validée';
    }
    if (espace.contexte.cloture.fermee) {
        return 'Fermée';
    }
    return 'Ouverte';
});
const classeStatut = computed(() => {
    if (espace.contexte.cloture.cloturee) {
        return 'bg-emerald-400/20 text-emerald-100';
    }
    if (espace.contexte.cloture.fermee) {
        return 'bg-rose-400/20 text-rose-100';
    }
    return 'bg-indigo-400/20 text-indigo-100';
});

const sections = computed(() => (Array.isArray(resume.sections) ? resume.sections : []));
const sectionsDuGroupe = computed(() => sections.value.filter((section) => section.groupe === groupeActif.value));
const sectionCourante = computed(() => sections.value.find((section) => section.cle === sectionActif.value) ?? null);
const donneesSection = computed(() => espace.clotureSections[sectionActif.value] ?? []);
const lignes = computed(() => (Array.isArray(donneesSection.value) ? donneesSection.value : []));
const totaux = computed(() => espace.clotureTotaux[sectionActif.value] ?? []);
const pagination = computed(() => espace.cloturePagination[sectionActif.value] ?? null);
const chargementSection = computed(() => Boolean(espace.chargementClotureSections[sectionActif.value]));

const indicateurs = computed(() => [
    { label: 'Solde initial', valeur: formatMontant(resume.indicateurs?.solde_initial), tone: 'text-slate-800' },
    { label: 'Encaissements', valeur: formatMontant(resume.indicateurs?.encaissements), tone: 'text-emerald-700' },
    { label: 'Décaissements', valeur: formatMontant(resume.indicateurs?.decaissements), tone: 'text-rose-700' },
    { label: 'Solde final', valeur: formatMontant(resume.indicateurs?.solde_final), tone: 'text-indigo-700' },
]);

const synthese = computed(() => (Array.isArray(donneesSection.value) ? {} : (donneesSection.value as Record<string, any>)));
const cartesSynthese = computed(() => [
    {
        label: 'Factures',
        valeur: formatMontant(synthese.value.factures?.total),
        detail: `${synthese.value.factures?.vente_direct?.nombre ?? 0} vente(s) directe(s) · ${synthese.value.factures?.terme?.nombre ?? 0} à terme`,
        tone: 'text-slate-800',
    },
    { label: 'Encaissements', valeur: formatMontant(synthese.value.encaissements?.total), detail: 'Tous modes confondus', tone: 'text-emerald-700' },
    { label: 'Décaissements', valeur: formatMontant(synthese.value.decaissements?.total), detail: 'Toutes natures confondues', tone: 'text-rose-700' },
    { label: 'Solde net', valeur: formatMontant(synthese.value.solde_net?.total), detail: 'Encaissements − décaissements', tone: 'text-indigo-700' },
]);

const ecarts = computed(() => {
    const donnees = espace.clotureSections.ecarts;
    return Array.isArray(donnees) ? donnees : [];
});

const colonnes = computed<Colonne[]>(() => {
    if (COLONNES[sectionActif.value]) {
        return COLONNES[sectionActif.value];
    }
    const premiere = lignes.value[0];
    if (!premiere) {
        return [];
    }
    return Object.keys(premiere)
        .filter((cle) => !['mouvements', 'ecarts', 'justification'].includes(cle))
        .slice(0, 6)
        .map((cle) => ({ cle, label: cle.replace(/_/g, ' ') }));
});

function valeur(ligne: Record<string, any>, cle: string): any {
    return cle.split('.').reduce((valeurCourante: any, segment: string) => valeurCourante?.[segment], ligne);
}

function formatMontant(valeur: any): string {
    return formaterMontant(valeur);
}

function classeStatutLigne(statutLigne: any): string {
    const valeurStatut = String(statutLigne ?? '').toLowerCase();
    if (['valide', 'validé', 'conforme', 'payée', 'cloturee'].includes(valeurStatut)) {
        return 'bg-emerald-50 text-emerald-700';
    }
    if (['en_attente', 'en attente', 'en cours'].includes(valeurStatut)) {
        return 'bg-amber-50 text-amber-700';
    }
    if (['rejete', 'rejeté', 'annule', 'annulé', 'écart'].includes(valeurStatut)) {
        return 'bg-rose-50 text-rose-700';
    }
    return 'bg-slate-100 text-slate-600';
}

function calculerEcart(ecart: any): void {
    const reel = Number(ecart.solde_reel);
    ecart.ecart = ecart.solde_reel === '' || ecart.solde_reel == null || !Number.isFinite(reel) ? null : reel - Number(ecart.solde_theorique || 0);
    ecart.justifie = Boolean(String(ecart.justification || '').trim());
}

function chargerSection(page = 1): void {
    void espace.chargerSectionCloture(sectionActif.value, page);
}

function choisirGroupe(groupe: string): void {
    groupeActif.value = groupe;
    const premiere = sectionsDuGroupe.value[0];
    if (premiere && premiere.cle !== sectionActif.value) {
        sectionActif.value = premiere.cle;
    }
    chargerSection(1);
}

function choisirSection(cle: string): void {
    if (sectionActif.value === cle) {
        return;
    }
    sectionActif.value = cle;
    chargerSection(1);
}

function changerPage(page: number): void {
    chargerSection(page);
}

function changerDate(event: Event): void {
    const date = (event.target as HTMLInputElement).value;
    commentaire.value = '';
    void espace.definirDateCloture(date).then(() => chargerSection(1));
}

function changerCaisse(event: Event): void {
    espace.definirCaisse((event.target as HTMLSelectElement).value || null);
}

function actualiser(): void {
    void espace.chargerClotureResume().then(() => chargerSection(pagination.value?.current_page ?? 1));
}

async function ouvrir(): Promise<void> {
    if (await espace.ouvrirCloture()) {
        chargerSection(1);
    }
}

async function fermer(): Promise<void> {
    if (await espace.fermerCloture()) {
        chargerSection(1);
    }
}

async function valider(): Promise<void> {
    const nonJustifies = ecarts.value.filter((ecart: any) => ecart.ecart !== 0 && ecart.ecart != null && !ecart.justifie);
    if (nonJustifies.length > 0) {
        espace.notifier('Justifiez tous les écarts constatés avant de valider la clôture.', 'error');
        return;
    }
    if (await espace.validerCloture({ ecarts: ecarts.value, commentaire: commentaire.value })) {
        chargerSection(1);
    }
}

function telechargerRapport(): void {
    const requete = new URLSearchParams({ date: espace.clotureDate.value });
    if (espace.contexte.selection.caisse_id) {
        requete.append('caisse_id', String(espace.contexte.selection.caisse_id));
    }
    window.open(getDownloadUrl(`/cloture-journee/rapport-pdf?${requete.toString()}`), '_blank');
}

watch(
    () => espace.contexte.selection.caisse_id,
    () => {
        espace.reinitialiserSectionsCloture();
        void espace.chargerClotureResume().then(() => chargerSection(1));
    },
);

onMounted(async () => {
    await espace.chargerClotureResume();
    chargerSection(1);
});
</script>
