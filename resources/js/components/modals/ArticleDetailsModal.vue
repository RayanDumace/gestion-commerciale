<template>
    <Teleport to="body">
        <div
            v-if="modelValue"
            class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            @click.self="close"
        >
            <div class="modal-details-print flex max-h-[94vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <header class="flex items-start justify-between gap-4 bg-gradient-to-r from-slate-900 to-emerald-900 px-6 py-5 text-white">
                    <div>
                        <p class="text-[11px] font-bold tracking-wider text-emerald-200 uppercase">Fiche article</p>
                        <h3 class="mt-1 text-xl font-black">{{ article?.nom || 'Détails de l’article' }}</h3>
                        <p class="mt-1 font-mono text-xs text-slate-300">{{ article?.code || '—' }}</p>
                    </div>
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 transition hover:bg-white/20"
                        aria-label="Fermer"
                        @click="close"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <div v-if="article" class="flex-1 overflow-y-auto bg-slate-50/70 p-5">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <!-- Informations de base -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-4">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <Package class="h-4 w-4 text-emerald-600" />
                                Informations de base
                            </h4>
                            <dl class="mt-3 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Type</dt>
                                    <dd>
                                        <span :class="getTypeBadgeClass(article.type)" class="rounded-full px-2.5 py-1 text-[10px] font-bold">
                                            {{ getTypeLabel(article.type) }}
                                        </span>
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Catégorie</dt>
                                    <dd class="font-semibold text-slate-800">{{ article.categorie?.libelle || 'Non classé' }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Unité</dt>
                                    <dd class="font-semibold text-slate-800">{{ article.unite || '—' }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Conditionnement</dt>
                                    <dd class="font-semibold text-slate-800">{{ article.conditionnement || '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="shrink-0 text-slate-500">Description</dt>
                                    <dd class="text-right font-semibold text-slate-800">{{ article.description || 'Aucune description' }}</dd>
                                </div>
                            </dl>
                        </section>

                        <!-- Prix et tarification -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-4">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <Tag class="h-4 w-4 text-indigo-600" />
                                Prix et tarification
                            </h4>
                            <dl class="mt-3 grid gap-2.5 text-xs sm:grid-cols-2">
                                <div class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_achat || 'Achat' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-emerald-700">{{ formatPrix(article.prix_achat) }} FCFA</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.charges_achat || 'Charges d’achat' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-emerald-700">{{ formatPrix(article.charges_achat) }} FCFA</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.cout_achat || 'Coût d’achat' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-emerald-700">
                                        {{ formatPrix(Number(article.prix_achat || 0) + Number(article.charges_achat || 0)) }} FCFA
                                    </dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_grossiste || 'Grossiste' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-sky-700">{{ formatPrix(article.prix_grossiste) }} FCFA</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_detailant || 'Détaillant' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-violet-700">{{ formatPrix(article.prix_detailant) }} FCFA</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">Remise</dt>
                                    <dd class="mt-0.5 font-bold text-slate-800">{{ displayNumber(article.remise) }}%</dd>
                                </div>
                                <div v-if="article.prix_relationnel > 0" class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_relationnel || 'Relationnel' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-slate-800">{{ formatPrix(article.prix_relationnel) }} FCFA</dd>
                                </div>
                                <div v-if="article.prix_passager > 0" class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_passager || 'Passager' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-slate-800">{{ formatPrix(article.prix_passager) }} FCFA</dd>
                                </div>
                                <div v-if="article.prix_supermarche > 0" class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_supermarche || 'Supermarché' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-slate-800">{{ formatPrix(article.prix_supermarche) }} FCFA</dd>
                                </div>
                                <div v-if="article.prix_caviste > 0" class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_caviste || 'Caviste' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-slate-800">{{ formatPrix(article.prix_caviste) }} FCFA</dd>
                                </div>
                                <div v-if="article.prix_special > 0" class="rounded-xl bg-slate-50 p-2.5">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">
                                        {{ article.prix_libelles?.prix_special || 'Spécial' }}
                                    </dt>
                                    <dd class="mt-0.5 font-mono font-bold text-slate-800">{{ formatPrix(article.prix_special) }} FCFA</dd>
                                </div>
                            </dl>
                            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                                <span class="text-xs font-semibold text-slate-500">Statut</span>
                                <span
                                    :class="article.actif ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold"
                                >
                                    {{ article.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </div>
                        </section>
                    </div>

                    <!-- Stock et localisation -->
                    <section class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
                        <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <Warehouse class="h-4 w-4 text-amber-600" />
                            Stock et localisation
                        </h4>
                        <dl class="mt-3 grid gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Stock actuel</dt>
                                <dd class="mt-1">
                                    <span
                                        :class="getStockClass(article.stock_actuel)"
                                        class="inline-flex rounded-full px-2.5 py-1 text-sm font-black"
                                    >
                                        {{ displayNumber(article.stock_actuel) }}
                                    </span>
                                </dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Localisation</dt>
                                <dd class="mt-1 font-semibold text-slate-800">{{ article.agence?.libelle || 'Non spécifiée' }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Stock minimum</dt>
                                <dd class="mt-1 font-semibold text-slate-800">{{ displayNumber(article.stock_min || 0) }}</dd>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Stock maximum</dt>
                                <dd class="mt-1 font-semibold text-slate-800">{{ displayNumber(article.stock_max || 0) }}</dd>
                            </div>
                            <div v-if="article.seuil_alerte" class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Seuil d’alerte</dt>
                                <dd class="mt-1 font-semibold text-amber-700">{{ displayNumber(article.seuil_alerte) }}</dd>
                            </div>
                            <div v-if="article.conditions_stockage" class="rounded-xl bg-slate-50 p-3">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Conditions de stockage</dt>
                                <dd class="mt-1 font-semibold text-slate-800">{{ article.conditions_stockage }}</dd>
                            </div>
                        </dl>
                    </section>

                    <!-- Informations spécifiques -->
                    <section v-if="article.type === 'matiere_premiere'" class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
                        <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <Boxes class="h-4 w-4 text-violet-600" />
                            Spécificités matière première
                        </h4>
                        <div class="mt-3 grid gap-3 text-xs sm:grid-cols-2">
                            <div v-if="article.categorie_mp_id" class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Catégorie MP</p>
                                <p class="mt-1 font-semibold text-slate-800">{{ article.categorieMP?.libelle || '—' }}</p>
                            </div>
                            <div v-if="article.responsable_id" class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Responsable</p>
                                <p class="mt-1 font-semibold text-slate-800">{{ article.responsable?.name || '—' }}</p>
                            </div>
                        </div>
                    </section>

                    <!-- Métadonnées et traçabilité -->
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        <section class="rounded-2xl border border-slate-200 bg-white p-4">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <ClipboardList class="h-4 w-4 text-indigo-600" />
                                Métadonnées
                            </h4>
                            <dl class="mt-3 space-y-2 text-xs">
                                <div v-if="article.compte" class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Compte comptable</dt>
                                    <dd class="font-mono font-semibold text-slate-800">{{ article.compte }}</dd>
                                </div>
                                <div v-if="article.compte_comptable" class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Compte spécifique</dt>
                                    <dd class="font-mono font-semibold text-slate-800">{{ article.compte_comptable }}</dd>
                                </div>
                                <div v-if="article.tags" class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="tag in String(article.tags).split(',')"
                                        :key="tag"
                                        class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-bold text-indigo-700"
                                    >
                                        {{ tag.trim() }}
                                    </span>
                                </div>
                                <p v-if="article.notes_internes" class="rounded-xl bg-slate-50 p-3 text-slate-600">{{ article.notes_internes }}</p>
                            </dl>
                        </section>

                        <section class="rounded-2xl border border-slate-200 bg-white p-4">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <RefreshCw class="h-4 w-4 text-sky-600" />
                                Synchronisation & traçabilité
                            </h4>
                            <dl class="mt-3 grid gap-3 text-xs sm:grid-cols-2">
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">Création</dt>
                                    <dd class="mt-1 font-semibold text-slate-700">
                                        {{ article.created_at ? formatDate(article.created_at) : 'N/A' }}
                                    </dd>
                                    <dd class="mt-0.5 text-slate-500">
                                        {{ article.created_by?.name || article.created_by_name || article.createdBy?.name || 'Non disponible' }}
                                    </dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <dt class="text-[10px] font-semibold text-slate-400 uppercase">Dernière modification</dt>
                                    <dd class="mt-1 font-semibold text-slate-700">
                                        {{ article.updated_at ? formatDate(article.updated_at) : 'N/A' }}
                                    </dd>
                                    <dd class="mt-0.5 text-slate-500">
                                        {{ article.updated_by?.name || article.updated_by_name || article.updatedBy?.name || 'Non disponible' }}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    </div>
                </div>

                <div v-else class="flex flex-1 items-center justify-center p-10 text-sm text-slate-500">
                    Aucune donnée disponible pour cet article.
                </div>

                <footer class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-white px-5 py-3.5">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                        @click="close"
                    >
                        Fermer
                    </button>
                    <button
                        v-if="article && !isConsultationMode"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100"
                        @click="modifier"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        Modifier
                    </button>
                    <button
                        v-if="article"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700"
                        @click="emit('print', article)"
                    >
                        <Printer class="h-3.5 w-3.5" />
                        Imprimer
                    </button>
                </footer>
            </div>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import { displayNumber } from '@/lib/numberDisplay';
import { Boxes, ClipboardList, Package, Pencil, Printer, RefreshCw, Tag, Warehouse, X } from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';

const props = defineProps({
    modelValue: {
        type: Boolean,
        default: false,
    },
    article: {
        type: Object,
        default: null,
    },
    isConsultationMode: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue', 'edit', 'print']);

function close() {
    emit('update:modelValue', false);
}

function modifier() {
    emit('edit', props.article);
    close();
}

function fermerAuClavier(event) {
    if (event.key === 'Escape') {
        close();
    }
}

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
        marchandise: 'Marchandise',
        matiere_premiere: 'Matière première',
        produit_fini: 'Produit fini',
        emballage: 'Emballage',
        service: 'Service',
        autre: 'Autre',
    };
    return types[type] || type || '';
}

function getTypeBadgeClass(type) {
    const classes = {
        marchandise: 'bg-emerald-50 text-emerald-700',
        matiere_premiere: 'bg-amber-50 text-amber-700',
        produit_fini: 'bg-sky-50 text-sky-700',
        emballage: 'bg-violet-50 text-violet-700',
        service: 'bg-yellow-50 text-yellow-700',
        autre: 'bg-slate-100 text-slate-600',
    };
    return classes[type] || 'bg-slate-100 text-slate-600';
}

function getStockClass(stock) {
    if (!stock && stock !== 0) return 'bg-slate-100 text-slate-600';
    if (stock < 0) return 'bg-rose-100 text-rose-700';
    if (stock === 0) return 'bg-amber-100 text-amber-700';
    return 'bg-emerald-100 text-emerald-700';
}

onMounted(() => {
    document.addEventListener('keydown', fermerAuClavier);
});

onUnmounted(() => {
    document.removeEventListener('keydown', fermerAuClavier);
});
</script>

<style scoped>
@media print {
    body * {
        visibility: hidden;
    }

    .modal-details-print,
    .modal-details-print * {
        visibility: visible;
    }

    .modal-details-print {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        padding: 20px;
        background: white;
    }

    .modal-details-print button {
        display: none;
    }
}
</style>
