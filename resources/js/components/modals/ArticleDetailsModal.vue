<template>
    <div v-if="modelValue" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
        <div class="max-h-[90vh] w-[900px] overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
            <!-- Header du modal -->
            <div class="rounded-t-xl bg-gradient-to-r from-blue-500 to-blue-600 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold">📋 Détails de l'article</h3>
                        <p class="mt-1 text-blue-100">{{ article?.nom }}</p>
                    </div>
                    <button @click="emit('update:modelValue', false)" class="text-2xl text-white hover:text-blue-200">✕</button>
                </div>
            </div>

            <!-- Contenu du modal -->
            <div v-if="article" class="space-y-6 p-6">
                <!-- Informations de base -->
                <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                    <h4 class="mb-4 text-lg font-semibold text-blue-800">📋 Informations de base</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Code Article</label>
                            <p class="rounded bg-blue-100 px-3 py-2 font-mono text-lg text-blue-800">{{ article.code }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Nom</label>
                            <p class="text-lg font-medium">{{ article.nom }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Type</label>
                            <span
                                :class="getTypeBadgeClass(article.type)"
                                class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium"
                            >
                                {{ getTypeLabel(article.type) }}
                            </span>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie</label>
                            <span class="inline-flex items-center rounded-full bg-purple-100 px-3 py-1 text-sm font-medium text-purple-800">
                                {{ article.categorie?.libelle }}
                            </span>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
                            <p class="text-gray-700">{{ article.description || 'Aucune description' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Unité</label>
                            <p class="text-gray-700">{{ article.unite }}</p>
                        </div>
                    </div>
                </div>

                <!-- Prix et tarification -->
                <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                    <h4 class="mb-4 text-lg font-semibold text-yellow-800">💰 Prix et tarification</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Prix d'achat</label>
                            <p class="font-mono text-lg text-green-600">{{ formatPrix(article.prix_achat) }} FCFA</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Prix Grossiste</label>
                            <p class="font-mono text-lg text-blue-600">{{ formatPrix(article.prix_grossiste) }} FCFA</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Prix Détaillant</label>
                            <p class="font-mono text-lg text-purple-600">{{ formatPrix(article.prix_detailant) }} FCFA</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Remise</label>
                            <p class="text-gray-700">{{ article.remise }}%</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                            <span
                                :class="article.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium"
                            >
                                {{ article.actif ? '✅ Actif' : '❌ Inactif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Stock et localisation -->
                <div class="rounded-lg border-l-4 border-orange-400 bg-orange-50 p-4">
                    <h4 class="mb-4 text-lg font-semibold text-orange-800">📦 Stock et localisation</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Stock actuel</label>
                            <span
                                :class="getStockClass(article.stock_actuel)"
                                class="inline-flex items-center rounded-full px-3 py-1 text-lg font-medium"
                            >
                                {{ article.stock_actuel }}
                            </span>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Localisation</label>
                            <p class="text-gray-700">{{ article.agence?.libelle || 'Non spécifiée' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Stock minimum</label>
                            <p class="text-gray-700">{{ article.stock_min || 0 }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Stock maximum</label>
                            <p class="text-gray-700">{{ article.stock_max || 0 }}</p>
                        </div>
                        <div v-if="article.seuil_alerte">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Seuil d'alerte</label>
                            <p class="text-gray-700">{{ article.seuil_alerte }}</p>
                        </div>
                        <div v-if="article.conditions_stockage">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Conditions de stockage</label>
                            <p class="text-gray-700">{{ article.conditions_stockage }}</p>
                        </div>
                    </div>
                </div>

                <!-- Informations spécifiques -->
                <div v-if="article.type === 'matiere_premiere'" class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                    <h4 class="mb-4 text-lg font-semibold text-purple-800">🏭 Spécificités Matière Première</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div v-if="article.categorie_mp_id">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie MP</label>
                            <p class="text-gray-700">{{ article.categorieMP?.libelle }}</p>
                        </div>
                        <div v-if="article.responsable_id">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Responsable</label>
                            <p class="text-gray-700">{{ article.responsable?.name }}</p>
                        </div>
                    </div>
                </div>

                <!-- Métadonnées -->
                <div class="rounded-lg border-l-4 border-indigo-400 bg-indigo-50 p-4">
                    <h4 class="mb-4 text-lg font-semibold text-indigo-800">🏷️ Métadonnées</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div v-if="article.compte">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Compte comptable</label>
                            <p class="font-mono text-gray-700">{{ article.compte }}</p>
                        </div>
                        <div v-if="article.compte_comptable">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Compte comptable spécifique</label>
                            <p class="font-mono text-gray-700">{{ article.compte_comptable }}</p>
                        </div>
                        <div v-if="article.tags" class="col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Tags</label>
                            <p class="text-gray-700">{{ article.tags }}</p>
                        </div>
                        <div v-if="article.notes_internes" class="col-span-2">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Notes internes</label>
                            <p class="text-gray-700">{{ article.notes_internes }}</p>
                        </div>
                    </div>
                </div>

                <!-- Synchronisation et traçabilité -->
                <div class="rounded-lg border-l-4 border-gray-400 bg-gray-50 p-4">
                    <h4 class="mb-4 text-lg font-semibold text-gray-800">🔄 Synchronisation & Traçabilité</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Date de création</label>
                            <p class="text-gray-700">{{ article.created_at ? formatDate(article.created_at) : 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Créé par</label>
                            <p class="text-gray-700">{{ article.created_by?.name || article.created_by_name || (article.createdBy?.name) || 'Non disponible' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Dernière modification</label>
                            <p class="text-gray-700">{{ article.updated_at ? formatDate(article.updated_at) : 'N/A' }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Modifié par</label>
                            <p class="text-gray-700">{{ article.updated_by?.name || article.updated_by_name || (article.updatedBy?.name) || 'Non disponible' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="flex justify-end space-x-3 border-t border-gray-200 p-6">
                <button
                    @click="emit('update:modelValue', false)"
                    class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                >
                    ❌ Fermer
                </button>
                
                <button
                    v-if="article"
                    @click="emit('print', article)"
                    class="rounded-lg bg-gradient-to-r from-green-500 to-green-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-green-600 hover:to-green-700"
                >
                    🖨️ Imprimer
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { getDownloadUrl } from '@/utils/url';

const props = defineProps({
    modelValue: {
        type: Boolean,
        default: false
    },
    article: {
        type: Object,
        default: null
    },
    isConsultationMode: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:modelValue', 'edit', 'print']);

// Fonctions utilitaires
function formatPrix(prix) {
    if (!prix && prix !== 0) return '0';
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(prix);
}

function formatDate(date) {
    if (!date) return 'N/A';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function getTypeLabel(type) {
    const types = {
        marchandise: '🛍️ Marchandise',
        matiere_premiere: '🏭 Matière Première',
        produit_fini: '🏭 Produit Fini',
        emballage: '📦 Emballage',
        service: '🛠️ Service',
        autre: '📋 Autre'
    };
    return types[type] || type;
}

function getTypeBadgeClass(type) {
    const classes = {
        marchandise: 'bg-blue-100 text-blue-800',
        matiere_premiere: 'bg-purple-100 text-purple-800',
        produit_fini: 'bg-green-100 text-green-800',
        emballage: 'bg-orange-100 text-orange-800',
        service: 'bg-indigo-100 text-indigo-800',
        autre: 'bg-gray-100 text-gray-800'
    };
    return classes[type] || 'bg-gray-100 text-gray-800';
}

function getStockClass(stock) {
    if (!stock && stock !== 0) return 'bg-gray-100 text-gray-800';
    if (stock < 0) return 'bg-red-100 text-red-800';
    if (stock === 0) return 'bg-yellow-100 text-yellow-800';
    return 'bg-green-100 text-green-800';
}
</script>
