<template>
    <div v-if="modelValue && sortie" class="bg-opacity-40 fixed inset-0 z-50 flex items-center justify-center bg-black">
        <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white p-6">
            <div class="mb-6 flex items-center justify-between">
                <h2 class="text-2xl font-semibold text-red-700">📋 Détails du Bon de Sortie</h2>
                <button @click="emit('update:modelValue', false)" class="text-2xl text-gray-500 hover:text-gray-700">×</button>
            </div>

            <!-- Informations générales -->
            <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="rounded-lg bg-gray-50 p-4">
                    <h3 class="mb-3 text-lg font-semibold text-gray-800">📄 Informations générales</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">N° Bon :</span>
                            <span class="font-bold text-red-700">{{ sortie.numero }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Date :</span>
                            <span>{{ formatDate(sortie.date_sortie) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Motif :</span>
                            <span :class="getMotifBadgeClass(sortie.motif)" class="rounded-full px-2 py-1 text-xs font-semibold">
                                {{ sortie.motif }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Entrepôt :</span>
                            <span>{{ sortie.entrepot?.libelle || '-' }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-gray-50 p-4">
                    <h3 class="mb-3 text-lg font-semibold text-gray-800">📊 Statistiques</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Nombre d'articles :</span>
                            <span class="font-bold text-blue-600">{{ sortie.lignes?.length || 0 }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Quantité totale :</span>
                            <span class="font-bold text-green-600">{{ totalQuantiteSortie }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Statut :</span>
                            <span :class="getStatutClass(sortie.statut)" class="font-semibold">
                                {{ getStatutLabel(sortie.statut) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informations spécifiques au motif -->
            <div v-if="sortie.motif" class="mb-6 rounded-lg bg-blue-50 p-4">
                <h3 class="mb-3 text-lg font-semibold text-blue-800">📝 Informations spécifiques - {{ sortie.motif }}</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div v-if="sortie.client" class="flex justify-between">
                        <span class="font-medium text-gray-600">Client :</span>
                        <span class="font-semibold">{{ sortie.client }}</span>
                    </div>
                    <div v-if="sortie.numero_commande" class="flex justify-between">
                        <span class="font-medium text-gray-600">N° Commande :</span>
                        <span class="font-semibold">{{ sortie.numero_commande }}</span>
                    </div>
                    <div v-if="sortie.date_commande" class="flex justify-between">
                        <span class="font-medium text-gray-600">Date commande :</span>
                        <span class="font-semibold">{{ formatDate(sortie.date_commande) }}</span>
                    </div>
                    <div v-if="sortie.mode_livraison" class="flex justify-between">
                        <span class="font-medium text-gray-600">Mode de livraison :</span>
                        <span class="font-semibold">{{ sortie.mode_livraison }}</span>
                    </div>
                    <div v-if="sortie.numero_facture" class="flex justify-between">
                        <span class="font-medium text-gray-600">N° Facture :</span>
                        <span class="font-semibold">{{ sortie.numero_facture }}</span>
                    </div>
                    <div v-if="sortie.date_facture" class="flex justify-between">
                        <span class="font-medium text-gray-600">Date facture :</span>
                        <span class="font-semibold">{{ formatDate(sortie.date_facture) }}</span>
                    </div>
                    <div v-if="sortie.mode_paiement" class="flex justify-between">
                        <span class="font-medium text-gray-600">Mode de paiement :</span>
                        <span class="font-semibold">{{ sortie.mode_paiement }}</span>
                    </div>
                    <div v-if="sortie.entrepot_destination" class="flex justify-between">
                        <span class="font-medium text-gray-600">Entrepôt destination :</span>
                        <span class="font-semibold">{{ getEntrepotName(sortie.entrepot_destination) }}</span>
                    </div>
                    <div v-if="sortie.service_demandeur" class="flex justify-between">
                        <span class="font-medium text-gray-600">Service demandeur :</span>
                        <span class="font-semibold">{{ sortie.service_demandeur }}</span>
                    </div>
                    <div v-if="sortie.type_correction" class="flex justify-between">
                        <span class="font-medium text-gray-600">Type correction :</span>
                        <span class="font-semibold">{{ sortie.type_correction }}</span>
                    </div>
                </div>
            </div>

            <!-- Détail des lignes -->
            <div class="overflow-hidden rounded-lg border bg-white">
                <div class="border-b bg-red-100 px-4 py-3">
                    <h3 class="text-lg font-semibold text-red-800">📦 Articles sortis</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Article</th>
                                <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Catégorie</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">Quantité</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">Prix unitaire</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">Remise %</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">Montant HT</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">TVA %</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">Montant TTC</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(ligne, index) in sortie.lignes" :key="index" class="border-b transition-colors hover:bg-gray-50">
                                <td class="px-4 py-3 font-semibold">{{ ligne.article?.nom || '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ ligne.article?.categorie?.libelle || '-' }}</td>
                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-red-600">
                                    {{ formatQuantite(ligne.quantite || 0) }} {{ conditionnementArticle(ligne.article).libelle }}
                                    <span v-if="resumeConditionnement(ligne.article, ligne.quantite)" class="text-xs text-gray-500">
                                        ({{ resumeConditionnement(ligne.article, ligne.quantite) }})
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">{{ formatMontant(ligne.prix_vente_ht || ligne.article?.prix_vente_ht) }}</td>
                                <td class="px-4 py-3 text-right text-blue-600">{{ displayNumber(ligne.remise || 0) }}%</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ formatMontant(calculerMontantHT(ligne)) }}</td>
                                <td class="px-4 py-3 text-right text-green-600">{{ ligne.tva || ligne.article?.tva || 0 }}%</td>
                                <td class="px-4 py-3 text-right font-semibold text-green-600">{{ formatMontant(calculerMontantTTC(ligne)) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Résumé financier -->
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="rounded-lg bg-gray-50 p-4">
                    <h3 class="mb-3 text-lg font-semibold text-gray-800">💰 Résumé financier</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Total HT :</span>
                            <span class="font-bold text-blue-600">{{ formatMontant(totalHT) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Total remises :</span>
                            <span class="font-bold text-red-600">{{ formatMontant(totalRemises) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Escompte :</span>
                            <span class="font-bold text-orange-600">{{ formatMontant(escompteMontant) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Net HT :</span>
                            <span class="font-bold text-green-600">{{ formatMontant(netHT) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Total TVA :</span>
                            <span class="font-bold text-purple-600">{{ formatMontant(totalTVA) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-600">Précompte :</span>
                            <span class="font-bold text-yellow-600">{{ formatMontant(precompteMontant) }}</span>
                        </div>
                        <div class="flex justify-between border-t pt-2">
                            <span class="font-bold text-gray-800">Total TTC :</span>
                            <span class="text-lg font-bold text-green-700">{{ formatMontant(totalTTC) }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-gray-50 p-4">
                    <h3 class="mb-3 text-lg font-semibold text-gray-800">📊 Détails TVA</h3>
                    <div class="space-y-2">
                        <div v-for="(tva, taux) in detailsTVA" :key="taux" class="flex justify-between">
                            <span class="font-medium text-gray-600">TVA {{ taux }}% :</span>
                            <span class="font-semibold">{{ formatMontant(tva.montant) }}</span>
                        </div>
                        <div v-if="Object.keys(detailsTVA).length === 0" class="text-sm text-gray-500">Aucune TVA applicable</div>
                    </div>
                </div>
            </div>

            <!-- Traçabilité -->
            <div class="mb-6 rounded-lg border-2 border-gray-200 bg-gray-50 p-4">
                <h3 class="mb-3 text-lg font-semibold text-gray-800">🔄 Traçabilité</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Créé le</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(sortie.created_at) || 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Modifié le</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(sortie.updated_at) || 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Créé par</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ sortie.createur_utilisateur?.name || 'Non disponible' }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Modifié par</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ sortie.modificateur_utilisateur?.name || 'Non disponible' }}</p>
                    </div>
                    <div v-if="sortie.suppresseur_utilisateur">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Supprimé par</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ sortie.suppresseur_utilisateur?.name || 'Non disponible' }}</p>
                    </div>
                    <div v-if="sortie.supprime_le">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Supprimé le</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(sortie.supprime_le) || 'N/A' }}</p>
                    </div>
                    <div v-if="sortie.statut === 'validee' && sortie.valideur" class="col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Validée par</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ sortie.valideur?.name || 'N/A' }}</p>
                    </div>
                    <div v-if="sortie.statut === 'validee' && sortie.date_validation" class="col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Date de validation</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(sortie.date_validation) || 'N/A' }}</p>
                    </div>
                    <div v-if="sortie.statut === 'rejetee' && sortie.valideur" class="col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Rejetée par</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ sortie.valideur?.name || 'N/A' }}</p>
                    </div>
                    <div v-if="sortie.statut === 'rejetee' && sortie.date_validation" class="col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Date de rejet</label>
                        <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(sortie.date_validation) || 'N/A' }}</p>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="mt-6 flex justify-end gap-3 border-t pt-4">
                <button @click="emit('update:modelValue', false)" class="rounded bg-gray-300 px-4 py-2 hover:bg-gray-400">Fermer</button>
                <button v-if="sortie" @click="emit('print', sortie)" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                    🖨️ Imprimer
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { conditionnementArticle } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import type { Entrepot, SortieStock } from '@/types/modals';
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

// Fonctions utilitaires
function formatDate(date) {
    if (!date) return 'N/A';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function formatMontant(montant) {
    if (!montant && montant !== 0) return '0 FCFA';
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(montant) + ' FCFA';
}

function formatQuantite(qte) {
    if (!qte && qte !== 0) return '0';
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(qte);
}

function resumeConditionnement(article: Parameters<typeof conditionnementArticle>[0], quantite: number | string | null | undefined): string | null {
    const conditionnement = conditionnementArticle(article);

    if (conditionnement.multiplicateur <= 1) {
        return null;
    }

    return `${Math.floor(Number(quantite || 0) / conditionnement.multiplicateur)} ${conditionnement.conditionnement}`;
}

function getMotifBadgeClass(motif) {
    const classes = {
        Transfert: 'bg-blue-100 text-blue-800',
        'Sortie pour usage interne': 'bg-green-100 text-green-800',
        Correction: 'bg-yellow-100 text-yellow-800',
        Dépréciation: 'bg-orange-100 text-orange-800',
        Perte: 'bg-red-100 text-red-800',
    };
    return classes[motif] || 'bg-gray-100 text-gray-800';
}

function getEntrepotName(entrepotId) {
    if (!entrepotId || !props.entrepots) return 'N/A';
    const entrepot = props.entrepots.find((e) => e.id === entrepotId);
    return entrepot?.libelle || 'N/A';
}

function getStatutLabel(statut) {
    const labels = {
        en_attente: 'En attente',
        validee: 'Validée',
        rejetee: 'Rejetée',
    };
    return labels[statut] || statut || 'N/A';
}

function getStatutClass(statut) {
    const classes = {
        en_attente: 'text-yellow-600',
        validee: 'text-green-600',
        rejetee: 'text-red-600',
    };
    return classes[statut] || 'text-gray-600';
}

function calculerMontantHT(ligne) {
    const quantite = parseFloat(ligne.quantite || 0);
    const prixUnitaire = parseFloat(ligne.prix_vente_ht || ligne.article?.prix_vente_ht || 0);
    const remise = parseFloat(ligne.remise || 0);
    return quantite * prixUnitaire * (1 - remise / 100);
}

function calculerMontantTTC(ligne) {
    const montantHT = calculerMontantHT(ligne);
    const tva = parseFloat(ligne.tva || ligne.article?.tva || 0);
    return montantHT * (1 + tva / 100);
}

// Computed properties pour les totaux
const totalQuantiteSortie = computed(() => {
    if (!props.sortie?.lignes) return '0';
    const total = props.sortie.lignes.reduce((sum, ligne) => sum + parseFloat(ligne.quantite || 0), 0);
    return formatQuantite(total);
});

const totalHT = computed(() => {
    if (!props.sortie?.lignes) return 0;
    if (props.sortie?.facture_montant_ht && parseFloat(props.sortie.facture_montant_ht) > 0) {
        return parseFloat(props.sortie.facture_montant_ht);
    }
    return props.sortie.lignes.reduce((sum, ligne) => sum + calculerMontantHT(ligne), 0);
});

const totalRemises = computed(() => {
    if (!props.sortie?.lignes) return 0;
    return props.sortie.lignes.reduce((total, ligne) => {
        const quantite = parseFloat(ligne.quantite || 0);
        const prixUnitaire = parseFloat(ligne.prix_vente_ht || ligne.article?.prix_vente_ht || 0);
        const remise = parseFloat(ligne.remise || 0);
        return total + (quantite * prixUnitaire * remise) / 100;
    }, 0);
});

const escompteMontant = computed(() => {
    if (props.sortie?.facture_escompte && props.sortie?.facture_montant_ht) {
        const baseApresRemise = props.sortie.facture_montant_ht;
        return (baseApresRemise * props.sortie.facture_escompte) / 100;
    }
    return (netHT.value * (props.sortie?.facture_escompte || props.sortie?.escompte || 0)) / 100;
});

const netHT = computed(() => {
    return totalHT.value - totalRemises.value - escompteMontant.value;
});

const totalTVA = computed(() => {
    if (props.sortie?.facture_montant_tva !== undefined && props.sortie?.facture_montant_tva !== null) {
        return props.sortie.facture_montant_tva;
    }
    return (
        props.sortie?.lignes?.reduce((total, ligne) => {
            const montantHT = calculerMontantHT(ligne);
            const tva = parseFloat(ligne.tva || ligne.article?.tva || 0);
            return total + (montantHT * tva) / 100;
        }, 0) || 0
    );
});

const precompteMontant = computed(() => {
    if (props.sortie?.facture_montant_precompte !== undefined && props.sortie?.facture_montant_precompte !== null) {
        return props.sortie.facture_montant_precompte;
    }
    const baseHT = netHT.value;
    return (baseHT * (props.sortie?.facture_precompte || props.sortie?.precompte || 0)) / 100;
});

const totalTTC = computed(() => {
    if (props.sortie?.facture_montant_ttc && props.sortie.facture_montant_ttc > 0) {
        return props.sortie.facture_montant_ttc;
    }
    return netHT.value + totalTVA.value - precompteMontant.value;
});

const detailsTVA = computed(() => {
    const details = {};
    if (props.sortie?.facture_montant_tva && parseFloat(props.sortie.facture_montant_tva) > 0) {
        const tauxTVA = props.sortie?.facture_tva || 0;
        if (tauxTVA) {
            details[tauxTVA] = { montant: parseFloat(props.sortie.facture_montant_tva) };
        }
    } else if (props.sortie?.lignes) {
        props.sortie.lignes.forEach((ligne) => {
            const montantHT = calculerMontantHT(ligne);
            const taux = parseFloat(ligne.tva || props.sortie?.facture_tva || ligne.article?.tva || 0);
            if (taux > 0) {
                if (!details[taux]) {
                    details[taux] = { montant: 0 };
                }
                details[taux].montant += (montantHT * taux) / 100;
            }
        });
    }
    return details;
});
</script>
