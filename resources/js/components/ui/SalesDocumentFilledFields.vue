<template>
    <section v-if="visibleFields.length" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <h3 class="mb-3 text-sm font-semibold tracking-wide text-slate-800 uppercase">Informations complémentaires renseignées</h3>
        <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
            <div v-for="field in visibleFields" :key="field.key" :class="field.wide ? 'sm:col-span-2' : ''">
                <dt class="text-xs font-medium text-slate-500">{{ field.label }}</dt>
                <dd class="mt-0.5 whitespace-pre-line text-slate-900">{{ field.value }}</dd>
            </div>
        </dl>
    </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';

type SalesDocument = Record<string, any>;

const props = defineProps<{
    document: SalesDocument;
}>();

const formatMoney = (value: unknown) =>
    `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(value) || 0)} FCFA`;

const formatDate = (value: unknown) => {
    if (!value) return '';
    const date = new Date(String(value));
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('fr-FR');
};

const displayValue = (value: unknown): string | number | null => {
    if (value === null || value === undefined || value === '') return null;
    if (Array.isArray(value)) {
        return value.map(displayValue).filter(Boolean).join(', ');
    }
    if (typeof value === 'object') {
        const relation = value as Record<string, any>;
        return (
            relation.nom_complet ||
            relation.libelle ||
            relation.name ||
            [relation.prenom, relation.nom].filter(Boolean).join(' ') ||
            relation.nom ||
            relation.code ||
            null
        );
    }
    return value as string | number;
};

const firstValue = (...keys: string[]) => {
    for (const key of keys) {
        const value = displayValue(props.document?.[key]);
        if (value !== null && value !== '') return value;
    }
    return null;
};

const relationName = (key: string, fallbackKeys: string[] = []) => {
    return displayValue(props.document?.[key]) || firstValue(...fallbackKeys);
};

const visibleFields = computed(() => {
    const fields = [
        { key: 'reference_externe', label: 'Référence externe', value: firstValue('reference_externe') },
        { key: 'client_detail', label: 'Précisions client', value: firstValue('client_detail'), wide: true },
        { key: 'commercial', label: 'Commercial', value: relationName('commercial', ['commercial_nom']) },
        { key: 'acheteur', label: "Nom de l'acheteur", value: firstValue('acheteur') },
        { key: 'mode_paiement', label: 'Mode de paiement', value: relationName('mode_paiement_relation', ['mode_paiement', 'paiement']) },
        { key: 'date_echeance', label: "Date d'échéance", value: formatDate(firstValue('date_echeance', 'date_validite')) },
        { key: 'conditions_paiement', label: 'Conditions de paiement', value: firstValue('conditions_paiement'), wide: true },
        { key: 'remise_type', label: 'Type de remise', value: firstValue('remise_type', 'type_remise', 'remise_libelle') },
        { key: 'motif_remise', label: 'Motif de remise', value: firstValue('motif_remise', 'motif_remise_libelle') },
        { key: 'justification_remise', label: 'Justification de la remise', value: firstValue('justification_remise', 'remise_justification'), wide: true },
        { key: 'remise', label: 'Remise', value: Number(firstValue('remise_global', 'remise')) > 0 ? `${firstValue('remise_global', 'remise')} %` : null },
        { key: 'escompte', label: 'Escompte', value: Number(firstValue('escompte_global', 'escompte')) > 0 ? `${firstValue('escompte_global', 'escompte')} %` : null },
        { key: 'tva', label: 'TVA', value: Number(firstValue('tva_global', 'tva')) > 0 ? `${firstValue('tva_global', 'tva')} %` : null },
        { key: 'precompte', label: 'Précompte', value: Number(firstValue('precompte_global', 'precompte')) > 0 ? `${firstValue('precompte_global', 'precompte')} %` : null },
        { key: 'acompte', label: 'Acompte versé', value: Number(firstValue('acompte')) > 0 ? formatMoney(firstValue('acompte')) : null },
        { key: 'avance', label: 'Avance', value: Number(firstValue('avance')) > 0 ? formatMoney(firstValue('avance')) : null },
        { key: 'commentaire', label: 'Commentaire', value: firstValue('commentaire'), wide: true },
        { key: 'commentaire_impression', label: "Commentaire d'impression", value: firstValue('commentaire_impression'), wide: true },
        { key: 'observations', label: 'Observations', value: firstValue('observations'), wide: true },
        { key: 'motif', label: 'Motif', value: firstValue('motif', 'motif_specifique'), wide: true },
        { key: 'adresse_livraison', label: 'Adresse de livraison', value: firstValue('adresse_livraison', 'lieu_livraison'), wide: true },
        { key: 'transporteur', label: 'Transporteur', value: relationName('transporteur', ['transporteur_nom']) },
        { key: 'vehicule', label: 'Véhicule', value: firstValue('vehicule', 'immatriculation') },
        ...Object.entries(props.document?.donnees_motif || {}).map(([key, value]) => ({
            key: `donnees_motif_${key}`,
            label: key.replaceAll('_', ' ').replace(/^\w/, (letter) => letter.toUpperCase()),
            value: displayValue(value),
            wide: typeof value === 'string' && value.length > 60,
        })),
    ];

    return fields.filter((field) => field.value !== null && field.value !== undefined && field.value !== '');
});
</script>
