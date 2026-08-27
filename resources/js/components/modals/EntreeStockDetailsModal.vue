<template>
    <div v-if="modelValue && entree" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
        <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl">
            <!-- Header -->
            <div class="sticky top-0 z-10 flex items-center justify-between rounded-t-lg bg-gradient-to-r from-green-500 to-green-600 p-4 text-white">
                <h3 class="text-lg font-semibold">📋 Détails de l'entrée en stock</h3>
                <button @click="emit('update:modelValue', false)" class="p-2 text-gray-400 hover:text-gray-600">
                    <span class="text-2xl text-white hover:text-green-200">✕</span>
                </button>
            </div>

            <!-- Contenu -->
            <div v-if="entree" class="space-y-6 p-6">
                <!-- Informations générales -->
                <div class="rounded-lg border-2 border-green-200 bg-green-50 p-5">
                    <h4 class="mb-4 text-lg font-semibold text-green-800">📋 Informations générales</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">N° Bon</label>
                            <p class="rounded-lg border bg-white p-2 font-mono text-sm">{{ entree.numero || 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Date</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(entree.date_entree || entree.date) || 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Motif</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ entree.motif || 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Agence/Entrepôt</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ entree.entrepot?.libelle || getAgenceName(entree.entrepot_id) || 'N/A' }}</p>
                        </div>
                        <div class="col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                            <span
                                :class="{
                                    'bg-yellow-100 text-yellow-800': entree.statut === 'en_attente',
                                    'bg-green-100 text-green-800': entree.statut === 'validee',
                                    'bg-red-100 text-red-800': entree.statut === 'rejetee',
                                }"
                                class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium"
                            >
                                {{ getStatutLabel(entree.statut) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Articles -->
                <div v-if="entree.lignes && entree.lignes.length > 0" class="rounded-lg border-2 border-green-200 bg-green-50 p-5">
                    <h4 class="mb-4 text-lg font-semibold text-green-800">📦 Articles</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr class="bg-green-100">
                                    <th class="border border-green-300 px-3 py-2 text-left text-sm font-semibold text-green-900">Article</th>
                                    <th class="border border-green-300 px-3 py-2 text-right text-sm font-semibold text-green-900">Quantité</th>
                                    <th class="border border-green-300 px-3 py-2 text-right text-sm font-semibold text-green-900">Prix unitaire</th>
                                    <th class="border border-green-300 px-3 py-2 text-right text-sm font-semibold text-green-900">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(ligne, index) in entree.lignes" :key="ligne.id || index" class="border-b">
                                    <td class="border border-green-200 px-3 py-2 text-sm">{{ ligne.article?.nom || 'N/A' }}</td>
                                    <td class="border border-green-200 px-3 py-2 text-right text-sm">
                                        {{ formaterQuantiteAvecUnite(ligne) }}
                                    </td>
                                    <td class="border border-green-200 px-3 py-2 text-right text-sm">{{ formatPrix(ligne.prix_achat || 0) }} FCFA</td>
                                    <td class="border border-green-200 px-3 py-2 text-right text-sm font-semibold">{{ formatPrix((ligne.quantite || 0) * (ligne.prix_achat || 0)) }} FCFA</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Traçabilité -->
                <div class="rounded-lg border-2 border-gray-200 bg-gray-50 p-5">
                    <h4 class="mb-4 text-lg font-semibold text-gray-800">🔄 Traçabilité</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Créé le</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(entree.created_at) || 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Modifié le</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(entree.updated_at) || 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Créé par</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ entree.createur_utilisateur?.name || entree.createurUtilisateur?.name || 'Non disponible' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Modifié par</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ entree.modificateur_utilisateur?.name || entree.modificateurUtilisateur?.name || 'Non disponible' }}</p>
                        </div>
                        <div v-if="entree.statut === 'validee' && entree.valideur" class="col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Validée par</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ entree.valideur?.name || 'N/A' }}</p>
                        </div>
                        <div v-if="entree.statut === 'validee' && entree.date_validation" class="col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Date de validation</label>
                            <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(entree.date_validation) || 'N/A' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="flex justify-end space-x-3 border-t border-gray-200 p-6">
                <button
                    @click="emit('update:modelValue', false)"
                    class="rounded bg-gray-500 px-4 py-2 text-white hover:bg-gray-600"
                >
                    Fermer
                </button>
                <button
                    v-if="entree"
                    @click="emit('print', entree)"
                    class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    🖨️ Imprimer
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { getDownloadUrl } from '@/utils/url';
import type { EntreeStock, Agence } from '@/types/modals';

interface Props {
    modelValue: boolean;
    entree: EntreeStock | null;
    agences?: Agence[];
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: false,
    entree: null,
    agences: () => []
});

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
    'print': [entree: EntreeStock];
}>();

// Fonctions utilitaires
function formatDate(date) {
    if (!date) return 'N/A';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function formatPrix(prix) {
    if (!prix && prix !== 0) return '0';
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(prix);
}

function formatQuantite(qte) {
    if (!qte && qte !== 0) return '0';
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(qte);
}

// Fonction pour calculer le nombre de pièces à partir du conditionnement
function calculerQuantitePieces(quantite, conditionnement) {
    if (!conditionnement) return quantite;
    const match = String(conditionnement).match(/P(\d+)/i);
    if (match) {
        const piecesParPack = parseInt(match[1]);
        return quantite * piecesParPack;
    }
    return quantite;
}

// Fonction pour formater la quantité avec l'unité appropriée (pièce ou pack)
function formaterQuantiteAvecUnite(ligne) {
    const quantiteStockee = parseFloat(ligne.quantite || 0);
    if (quantiteStockee === 0) return '0';
    
    // Récupérer le conditionnement de l'article
    const conditionnement = ligne.article?.conditionnement || null;
    
    // La quantité stockée est toujours en pièces (convertie avant sauvegarde)
    // Pour déterminer si c'était un pack ou une pièce, vérifier si la quantité est divisible par le conditionnement
    let piecesParPack = 0;
    if (conditionnement) {
        const match = String(conditionnement).match(/P(\d+)/i);
        if (match) {
            piecesParPack = parseInt(match[1]);
        }
    }
    
    // Si on a un conditionnement et que la quantité est divisible par le nombre de pièces par pack,
    // alors c'était probablement un pack
    const estPack = piecesParPack > 0 && quantiteStockee % piecesParPack === 0;
    
    if (estPack) {
        // C'était un pack, calculer le nombre de packs
        const nombrePacks = quantiteStockee / piecesParPack;
        const packsFormates = new Intl.NumberFormat('fr-FR', { 
            minimumFractionDigits: 2, 
            maximumFractionDigits: 2 
        }).format(nombrePacks);
        
        const piecesFormatees = new Intl.NumberFormat('fr-FR', { 
            minimumFractionDigits: 0, 
            maximumFractionDigits: 0 
        }).format(quantiteStockee);
        
        return `${packsFormates} pack${nombrePacks > 1 ? 's' : ''} (${piecesFormatees} pièce${quantiteStockee > 1 ? 's' : ''})`;
    } else {
        // C'était une pièce (ou quantité non divisible par le conditionnement)
        const quantiteFormatee = new Intl.NumberFormat('fr-FR', { 
            minimumFractionDigits: 2, 
            maximumFractionDigits: 2 
        }).format(quantiteStockee);
        return `${quantiteFormatee} pièce${quantiteStockee > 1 ? 's' : ''}`;
    }
}

function getStatutLabel(statut) {
    const statuts = {
        en_attente: 'En attente',
        validee: 'Validée',
        rejetee: 'Rejetée'
    };
    return statuts[statut] || statut;
}

function getAgenceName(agenceId) {
    if (!agenceId || !props.agences) return 'N/A';
    const agence = props.agences.find(a => a.id === agenceId);
    return agence?.libelle || 'N/A';
}
</script>
