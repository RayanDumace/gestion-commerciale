<script setup lang="ts">
import { computed } from 'vue';
import { MODES_PAIEMENT, MODES_REGLEMENT, STATUTS_ACHAT } from './useAchats';

const props = defineProps<{ ordre: Record<string, any> }>();

const STATUTS_PAIEMENT: Record<string, { label: string; classe: string }> = {
    en_attente: { label: 'En attente de validation', classe: 'bg-amber-100 text-amber-700' },
    valide: { label: 'Validé', classe: 'bg-emerald-100 text-emerald-700' },
    rejete: { label: 'Rejeté', classe: 'bg-rose-100 text-rose-700' },
};

const lignes = computed<any[]>(() => props.ordre?.lignes ?? []);
const receptions = computed<any[]>(() => props.ordre?.receptions ?? []);
const paiements = computed<any[]>(() => props.ordre?.paiements ?? []);

function money(value: unknown): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(value ?? 0)) + ' FCFA';
}

function date(value: unknown): string {
    if (!value) {
        return '—';
    }
    const parsed = new Date(String(value));
    return Number.isNaN(parsed.getTime()) ? String(value) : parsed.toLocaleDateString('fr-FR');
}

function statut(statut: unknown): string {
    return STATUTS_ACHAT[String(statut)]?.label ?? String(statut ?? '—');
}

function statutClasse(statut: unknown): string {
    return STATUTS_ACHAT[String(statut)]?.classe ?? 'bg-slate-100 text-slate-600';
}

function statutPaiementLabel(statutPaiement: unknown): string {
    return STATUTS_PAIEMENT[String(statutPaiement)]?.label ?? 'Validé';
}

function statutPaiementClasse(statutPaiement: unknown): string {
    return STATUTS_PAIEMENT[String(statutPaiement)]?.classe ?? 'bg-emerald-100 text-emerald-700';
}
</script>

<template>
    <div class="space-y-5">
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-medium tracking-wide text-slate-500 uppercase">Fournisseur</p>
                <p class="mt-1 font-semibold text-slate-800">{{ ordre?.fournisseur?.nom ?? '—' }}</p>
                <p class="text-xs text-slate-500">{{ ordre?.fournisseur?.telephone ?? '—' }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-medium tracking-wide text-slate-500 uppercase">Statut</p>
                <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="statutClasse(ordre?.statut)">
                    {{ statut(ordre?.statut) }}
                </span>
                <p class="mt-2 text-xs text-slate-500">Créé le {{ date(ordre?.date_commande) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-medium tracking-wide text-slate-500 uppercase">Règlement</p>
                <p class="mt-1 font-semibold text-slate-800">{{ MODES_REGLEMENT[ordre?.mode_reglement] ?? ordre?.mode_reglement }}</p>
                <p class="text-xs text-slate-500">Échéance : {{ date(ordre?.date_echeance) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-medium tracking-wide text-slate-500 uppercase">Total TTC</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ money(ordre?.total_ttc) }}</p>
                <p class="text-xs text-slate-500">Payé : {{ money(ordre?.montant_paye) }}</p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-slate-800">Articles commandés</h3>
                <span class="text-xs text-slate-500">{{ ordre?.entrepot?.libelle ?? '—' }}</span>
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                            <th class="py-2 pr-4">Article</th>
                            <th class="py-2 pr-4 text-right">Commandé</th>
                            <th class="py-2 pr-4 text-right">Reçu</th>
                            <th class="py-2 pr-4 text-right">Endommagé</th>
                            <th class="py-2 pr-4 text-right">Reste</th>
                            <th class="py-2 pr-4 text-right">P.U. HT</th>
                            <th class="py-2 text-right">Total TTC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="ligne in lignes" :key="ligne.id" class="border-b border-slate-100 last:border-0">
                            <td class="py-2 pr-4">
                                <p class="font-medium text-slate-800">{{ ligne.designation || ligne.article?.nom }}</p>
                                <p class="text-xs text-slate-500">{{ ligne.article?.code }}</p>
                            </td>
                            <td class="py-2 pr-4 text-right">{{ Number(ligne.quantite).toLocaleString('fr-FR') }} {{ ligne.unite }}</td>
                            <td class="py-2 pr-4 text-right">{{ Number(ligne.quantite_recue ?? 0).toLocaleString('fr-FR') }}</td>
                            <td class="py-2 pr-4 text-right">{{ Number(ligne.quantite_endommagee ?? 0).toLocaleString('fr-FR') }}</td>
                            <td class="py-2 pr-4 text-right font-medium">{{ Number(ligne.quantite_restante ?? 0).toLocaleString('fr-FR') }}</td>
                            <td class="py-2 pr-4 text-right">{{ money(ligne.prix_unitaire_ht) }}</td>
                            <td class="py-2 text-right">{{ money(ligne.montant_ttc) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-2 border-t border-slate-200 pt-4 text-sm sm:grid-cols-3 sm:justify-items-end">
                <p class="text-slate-500">
                    Total HT : <span class="font-medium text-slate-800">{{ money(ordre?.total_ht) }}</span>
                </p>
                <p class="text-slate-500">
                    TVA : <span class="font-medium text-slate-800">{{ money(ordre?.total_tva) }}</span>
                </p>
                <p class="text-slate-500">
                    Reste à payer : <span class="font-semibold text-indigo-700">{{ money(ordre?.montant_restant) }}</span>
                </p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-4">
                <h3 class="text-sm font-semibold text-slate-800">Réceptions / bons d’entrée</h3>
                <p v-if="!receptions.length" class="mt-3 text-sm text-slate-500">Aucune réception enregistrée.</p>
                <div v-else class="mt-3 space-y-3">
                    <article v-for="reception in receptions" :key="reception.id" class="rounded-xl bg-slate-50 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-medium text-slate-800">{{ reception.numero }}</p>
                            <span class="text-xs text-slate-500">{{ date(reception.date_reception) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Entrepôt : {{ reception.entrepot?.libelle ?? '—' }} · Avoir : {{ money(reception.montant_avoir) }}
                        </p>
                        <ul class="mt-2 space-y-1 text-xs text-slate-600">
                            <li v-for="ligne in reception.lignes ?? []" :key="ligne.id">
                                {{ ligne.article?.nom }} : reçu {{ Number(ligne.quantite_recue) }}, endommagé {{ Number(ligne.quantite_endommagee) }},
                                manquant {{ Number(ligne.quantite_manquante) }}
                            </li>
                        </ul>
                    </article>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4">
                <h3 class="text-sm font-semibold text-slate-800">Paiements fournisseur</h3>
                <p v-if="!paiements.length" class="mt-3 text-sm text-slate-500">Aucun paiement enregistré.</p>
                <div v-else class="mt-3 space-y-3">
                    <article v-for="paiement in paiements" :key="paiement.id" class="rounded-xl bg-slate-50 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-slate-800">{{ money(paiement.montant) }}</p>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="statutPaiementClasse(paiement.statut)">
                                    {{ statutPaiementLabel(paiement.statut) }}
                                </span>
                            </div>
                            <span class="text-xs text-slate-500">{{ date(paiement.date_paiement) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ MODES_PAIEMENT[paiement.mode_paiement] ?? paiement.mode_paiement }} · {{ paiement.caisse?.nom_caisse ?? 'Caisse' }}
                            <span v-if="paiement.reference"> · {{ paiement.reference }}</span>
                        </p>
                    </article>
                </div>
            </section>
        </div>

        <section
            v-if="ordre?.commentaire || ordre?.motif_rejet || ordre?.motif_annulation"
            class="rounded-2xl border border-slate-200 bg-white p-4 text-sm"
        >
            <p v-if="ordre?.commentaire" class="text-slate-600">
                <span class="font-medium text-slate-800">Commentaire :</span> {{ ordre.commentaire }}
            </p>
            <p v-if="ordre?.motif_rejet" class="mt-1 text-rose-600"><span class="font-medium">Motif de rejet :</span> {{ ordre.motif_rejet }}</p>
            <p v-if="ordre?.motif_annulation" class="mt-1 text-rose-600">
                <span class="font-medium">Motif d’annulation :</span> {{ ordre.motif_annulation }}
            </p>
        </section>
    </div>
</template>
