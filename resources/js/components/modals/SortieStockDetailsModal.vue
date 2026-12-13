<template>
    <div
        v-if="modelValue && sortie"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[2px]"
        @click.self="emit('update:modelValue', false)"
    >
        <div class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 bg-gradient-to-r from-slate-50 to-white px-6 py-5">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-xs font-semibold tracking-[0.18em] text-slate-500 uppercase">Bon de sortie</p>
                        <span :class="getStatutBadgeClass(sortie.statut)" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset">
                            {{ getStatutLabel(sortie.statut) }}
                        </span>
                        <span v-if="sortie.motif" :class="getMotifBadgeClass(sortie.motif)" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset">
                            {{ sortie.motif }}
                        </span>
                    </div>
                    <h2 class="mt-1 truncate text-xl font-semibold text-slate-900">{{ sortie.numero || 'Détails de la sortie' }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ formatDate(sortie.date_sortie) }}<span v-if="sortie.entrepot?.libelle"> · {{ sortie.entrepot.libelle }}</span></p>
                </div>
                <button
                    @click="emit('update:modelValue', false)"
                    class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                    aria-label="Fermer"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <div class="overflow-y-auto px-6 py-5">
                <div class="grid gap-4 md:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Informations</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">N° bon</dt>
                                <dd class="font-medium text-slate-900">{{ sortie.numero || '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">Date</dt>
                                <dd class="font-medium text-slate-900">{{ formatDate(sortie.date_sortie) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">Motif</dt>
                                <dd class="text-right font-medium text-slate-900">{{ sortie.motif || '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">Entrepôt</dt>
                                <dd class="text-right font-medium text-slate-900">{{ sortie.entrepot?.libelle || '-' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Contexte</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div v-for="item in informationsContextuelles" :key="item.label" class="flex justify-between gap-3">
                                <dt class="text-slate-500">{{ item.label }}</dt>
                                <dd class="text-right font-medium text-slate-900">{{ item.value }}</dd>
                            </div>
                            <div v-if="informationsContextuelles.length === 0" class="text-sm text-slate-400">Aucune information complémentaire.</div>
                        </dl>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Synthèse</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">Articles</dt>
                                <dd class="font-semibold text-slate-900">{{ sortie.lignes?.length || 0 }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">Quantité totale</dt>
                                <dd class="font-semibold text-slate-900">{{ totalQuantiteSortie }}</dd>
                            </div>
                            <div v-if="hasFinancialData" class="flex justify-between gap-3">
                                <dt class="text-slate-500">Total TTC</dt>
                                <dd class="font-semibold text-emerald-700">{{ formatMontant(totalTTC) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="mt-5 overflow-hidden rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3">
                        <h3 class="text-sm font-semibold text-slate-900">Articles sortis</h3>
                        <span class="text-xs text-slate-500">{{ sortie.lignes?.length || 0 }} ligne{{ (sortie.lignes?.length || 0) > 1 ? 's' : '' }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-white text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium">Article</th>
                                    <th class="px-4 py-3 text-left font-medium">Catégorie</th>
                                    <th class="px-4 py-3 text-right font-medium">Quantité</th>
                                    <th v-if="hasFinancialData" class="px-4 py-3 text-right font-medium">P.U. HT</th>
                                    <th v-if="hasFinancialData" class="px-4 py-3 text-right font-medium">Remise</th>
                                    <th v-if="hasFinancialData" class="px-4 py-3 text-right font-medium">Montant HT</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="(ligne, index) in sortie.lignes || []" :key="ligne.id || index" class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ ligne.article?.nom || '-' }}</td>
                                    <td class="px-4 py-3 text-slate-500">{{ ligne.article?.categorie?.libelle || '-' }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="font-semibold text-slate-900">
                                            <template v-if="conditionnementArticle(ligne.article).multiplicateur > 1">
                                                {{ resumeConditionnement(ligne.article, ligne.quantite) || (formatQuantite(ligne.quantite || 0) + ' ' + baseUnitLabel(ligne.article)) }}
                                            </template>
                                            <template v-else>
                                                {{ formatQuantite(ligne.quantite || 0) }} {{ baseUnitLabel(ligne.article) }}
                                            </template>
                                        </div>
                                    </td>
                                    <td v-if="hasFinancialData" class="px-4 py-3 text-right text-slate-700">{{ formatMontant(ligne.prix_vente_ht || ligne.article?.prix_vente_ht) }}</td>
                                    <td v-if="hasFinancialData" class="px-4 py-3 text-right text-slate-700">{{ displayNumber(ligne.remise || 0) }}%</td>
                                    <td v-if="hasFinancialData" class="px-4 py-3 text-right font-medium text-slate-900">{{ formatMontant(calculerMontantHT(ligne)) }}</td>
                                </tr>
                                <tr v-if="!sortie.lignes?.length">
                                    <td :colspan="hasFinancialData ? 6 : 3" class="px-4 py-8 text-center text-sm text-slate-400">Aucun article.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div v-if="hasFinancialData" class="mt-5 grid gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Résumé financier</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Total HT</dt><dd class="font-medium text-slate-900">{{ formatMontant(totalHT) }}</dd></div>
                            <div v-if="totalRemises > 0" class="flex justify-between gap-3"><dt class="text-slate-500">Remises</dt><dd class="font-medium text-slate-900">{{ formatMontant(totalRemises) }}</dd></div>
                            <div v-if="escompteMontant > 0" class="flex justify-between gap-3"><dt class="text-slate-500">Escompte</dt><dd class="font-medium text-slate-900">{{ formatMontant(escompteMontant) }}</dd></div>
                            <div v-if="totalTVA > 0" class="flex justify-between gap-3"><dt class="text-slate-500">TVA</dt><dd class="font-medium text-slate-900">{{ formatMontant(totalTVA) }}</dd></div>
                            <div v-if="precompteMontant > 0" class="flex justify-between gap-3"><dt class="text-slate-500">Précompte</dt><dd class="font-medium text-slate-900">{{ formatMontant(precompteMontant) }}</dd></div>
                            <div class="flex justify-between gap-3 border-t border-slate-200 pt-2"><dt class="font-semibold text-slate-700">Total TTC</dt><dd class="font-semibold text-emerald-700">{{ formatMontant(totalTTC) }}</dd></div>
                        </dl>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Traçabilité</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div v-for="item in traceabilite" :key="item.label" class="flex justify-between gap-3">
                                <dt class="text-slate-500">{{ item.label }}</dt>
                                <dd class="text-right font-medium text-slate-900">{{ item.value }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div v-else class="mt-5 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Traçabilité</p>
                    <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                        <div v-for="item in traceabilite" :key="item.label" class="flex justify-between gap-3 rounded-lg bg-white px-3 py-2 ring-1 ring-slate-100">
                            <dt class="text-slate-500">{{ item.label }}</dt>
                            <dd class="text-right font-medium text-slate-900">{{ item.value }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button @click="emit('update:modelValue', false)" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                    Fermer
                </button>
                <button v-if="sortie" @click="emit('print', sortie)" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-800">
                    Imprimer
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { conditionnementArticle } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import type { Entrepot, SortieStock } from '@/types/modals';
import { X } from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    modelValue: boolean;
    sortie: SortieStock | null;
    entrepots?: Entrepot[];
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: false,
    sortie: null,
    entrepots: () => [],
});

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
    print: [sortie: SortieStock];
}>();

function formatDate(date: unknown) {
    if (!date) return '-';
    const d = new Date(String(date));
    if (Number.isNaN(d.getTime())) return '-';
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function formatDateTime(date: unknown) {
    if (!date) return '-';
    const d = new Date(String(date));
    if (Number.isNaN(d.getTime())) return '-';
    return d.toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function formatMontant(montant: unknown) {
    const value = Number(montant || 0);
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(value) + ' FCFA';
}

function formatQuantite(qte: unknown) {
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(qte || 0));
}

function baseUnitLabel(article: any): string {
    const c = conditionnementArticle(article);
    const lib = (c.libelle || '').trim();
    const pack = (c.conditionnement || '').trim();
    if (lib && pack && lib.toLowerCase() !== pack.toLowerCase()) return lib;
    return article?.unite || lib || 'unité(s)';
}

function resumeConditionnement(article: Parameters<typeof conditionnementArticle>[0], quantite: number | string | null | undefined): string | null {
    const conditionnement = conditionnementArticle(article);
    if (conditionnement.multiplicateur <= 1) return null;
    const total = Number(quantite || 0);
    const packs = Math.floor(total / conditionnement.multiplicateur);
    const reste = +(total - packs * conditionnement.multiplicateur).toFixed(6);
    const base = baseUnitLabel(article as any);
    const resteLabel = reste > 0 ? ` + ${displayNumber(reste)} ${base}` : '';
    return `${displayNumber(packs)} ${conditionnement.conditionnement}${resteLabel} (total: ${displayNumber(total)} ${base})`;
}

function getMotifBadgeClass(motif: unknown) {
    const classes: Record<string, string> = {
        Transfert: 'bg-blue-50 text-blue-700 ring-blue-200',
        'Sortie pour usage interne': 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        Correction: 'bg-amber-50 text-amber-700 ring-amber-200',
        Dépréciation: 'bg-orange-50 text-orange-700 ring-orange-200',
        Perte: 'bg-rose-50 text-rose-700 ring-rose-200',
        Approvisionnement: 'bg-cyan-50 text-cyan-700 ring-cyan-200',
        'Livraison client': 'bg-violet-50 text-violet-700 ring-violet-200',
    };
    return classes[String(motif || '')] || 'bg-slate-100 text-slate-700 ring-slate-200';
}

function getEntrepotName(entrepotId: unknown) {
    if (!entrepotId) return '-';
    const id = String(entrepotId);
    const entrepot = props.entrepots?.find((e: any) => String(e.id) === id || String(e.uuid) === id);
    return entrepot?.libelle || '-';
}

function getStatutLabel(statut: unknown) {
    const labels: Record<string, string> = {
        en_attente: 'En attente',
        validee: 'Validée',
        rejetee: 'Rejetée',
    };
    return labels[String(statut || '')] || String(statut || '-');
}

function getStatutBadgeClass(statut: unknown) {
    const classes: Record<string, string> = {
        en_attente: 'bg-amber-50 text-amber-700 ring-amber-200',
        validee: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        rejetee: 'bg-rose-50 text-rose-700 ring-rose-200',
    };
    return classes[String(statut || '')] || 'bg-slate-100 text-slate-700 ring-slate-200';
}

function calculerMontantHT(ligne: any) {
    const quantite = parseFloat(ligne?.quantite || 0);
    const prixUnitaire = parseFloat(ligne?.prix_vente_ht || ligne?.article?.prix_vente_ht || 0);
    const remise = parseFloat(ligne?.remise || 0);
    return quantite * prixUnitaire * (1 - remise / 100);
}

const totalQuantiteSortie = computed(() => {
    const total = (props.sortie?.lignes || []).reduce((sum: number, ligne: any) => sum + parseFloat(ligne?.quantite || 0), 0);
    return formatQuantite(total);
});

const totalHT = computed(() => {
    const lignes = props.sortie?.lignes || [];
    if ((props.sortie as any)?.facture_montant_ht && parseFloat((props.sortie as any).facture_montant_ht) > 0) {
        return parseFloat((props.sortie as any).facture_montant_ht);
    }
    return lignes.reduce((sum: number, ligne: any) => sum + calculerMontantHT(ligne), 0);
});

const totalRemises = computed(() => {
    return (props.sortie?.lignes || []).reduce((total: number, ligne: any) => {
        const quantite = parseFloat(ligne?.quantite || 0);
        const prixUnitaire = parseFloat(ligne?.prix_vente_ht || ligne?.article?.prix_vente_ht || 0);
        const remise = parseFloat(ligne?.remise || 0);
        return total + (quantite * prixUnitaire * remise) / 100;
    }, 0);
});

const escompteMontant = computed(() => {
    const sortie: any = props.sortie || {};
    if (sortie.facture_escompte && sortie.facture_montant_ht) {
        return (Number(sortie.facture_montant_ht) * Number(sortie.facture_escompte)) / 100;
    }
    return (netHT.value * Number(sortie.facture_escompte || sortie.escompte || 0)) / 100;
});

const netHT = computed(() => totalHT.value - totalRemises.value - escompteMontant.value);

const totalTVA = computed(() => {
    const sortie: any = props.sortie || {};
    if (sortie.facture_montant_tva !== undefined && sortie.facture_montant_tva !== null && Number(sortie.facture_montant_tva) > 0) {
        return Number(sortie.facture_montant_tva);
    }
    return (sortie.lignes || []).reduce((total: number, ligne: any) => {
        const montantHT = calculerMontantHT(ligne);
        const tva = parseFloat(ligne?.tva || ligne?.article?.tva || 0);
        return total + (montantHT * tva) / 100;
    }, 0);
});

const precompteMontant = computed(() => {
    const sortie: any = props.sortie || {};
    if (sortie.facture_montant_precompte !== undefined && sortie.facture_montant_precompte !== null && Number(sortie.facture_montant_precompte) > 0) {
        return Number(sortie.facture_montant_precompte);
    }
    return (netHT.value * Number(sortie.facture_precompte || sortie.precompte || 0)) / 100;
});

const totalTTC = computed(() => {
    const sortie: any = props.sortie || {};
    if (sortie.facture_montant_ttc && Number(sortie.facture_montant_ttc) > 0) return Number(sortie.facture_montant_ttc);
    return netHT.value + totalTVA.value - precompteMontant.value;
});

const hasFinancialData = computed(() => {
    return (props.sortie?.lignes || []).some((ligne: any) => Number(ligne?.prix_vente_ht || ligne?.article?.prix_vente_ht || 0) > 0) || totalTTC.value > 0;
});

const informationsContextuelles = computed(() => {
    const sortie: any = props.sortie || {};
    const items: Array<{ label: string; value: string }> = [];
    const push = (label: string, value: unknown, formatter?: (v: unknown) => string) => {
        if (value === null || value === undefined || value === '') return;
        items.push({ label, value: formatter ? formatter(value) : String(value) });
    };

    push('Client', sortie.client);
    push('N° commande', sortie.numero_commande);
    push('Date commande', sortie.date_commande, formatDate);
    push('Mode livraison', sortie.mode_livraison);
    push('N° facture', sortie.numero_facture);
    push('Date facture', sortie.date_facture, formatDate);
    push('Mode paiement', sortie.mode_paiement);
    push('Fournisseur', sortie.fournisseur);
    push('N° bon retour', sortie.numero_bon_retour);
    push('Date retour', sortie.date_retour, formatDate);
    push('Motif retour', sortie.motif_retour);
    push('Service demandeur', sortie.service_demandeur);
    push('Bénéficiaire', sortie.beneficiaire);
    push('Usage prévu', sortie.usage_prevu);
    push('Type correction', sortie.type_correction);
    push('Référence document', sortie.reference_document);
    push('Motif correction', sortie.motif_correction);
    push('Type dépréciation', sortie.type_depreciation);
    push('Cause dépréciation', sortie.cause_depreciation);
    push('Date constat', sortie.date_constat, formatDate);
    push('Type perte', sortie.type_perte);
    push('Cause perte', sortie.cause_perte);
    push('Date perte', sortie.date_perte, formatDate);
    push('Lieu perte', sortie.lieu_perte);
    push('Destination', sortie.entrepot_destination, getEntrepotName);
    if (sortie.notes || sortie.commentaire) push('Notes', sortie.notes || sortie.commentaire);
    return items;
});

const traceabilite = computed(() => {
    const sortie: any = props.sortie || {};
    const items: Array<{ label: string; value: string }> = [];
    const push = (label: string, value: unknown, formatter?: (v: unknown) => string) => {
        if (value === null || value === undefined || value === '') return;
        items.push({ label, value: formatter ? formatter(value) : String(value) });
    };
    push('Créé le', sortie.created_at, formatDateTime);
    push('Créé par', sortie.createur_utilisateur?.name);
    push('Modifié le', sortie.updated_at, formatDateTime);
    push('Modifié par', sortie.modificateur_utilisateur?.name);
    if (sortie.statut === 'validee') {
        push('Validé le', sortie.date_validation, formatDateTime);
        push('Validé par', sortie.valideur?.name);
    }
    if (sortie.statut === 'rejetee') {
        push('Rejeté le', sortie.date_validation, formatDateTime);
        push('Rejeté par', sortie.valideur?.name);
    }
    push('Supprimé le', sortie.supprime_le, formatDateTime);
    push('Supprimé par', sortie.suppresseur_utilisateur?.name);
    return items.length ? items : [{ label: 'Statut', value: 'Aucune trace disponible' }];
});
</script>
