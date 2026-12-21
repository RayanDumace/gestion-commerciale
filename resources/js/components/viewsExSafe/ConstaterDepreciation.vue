<template>
    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto w-full max-w-[1600px] space-y-5 px-4 py-5 lg:px-6">
            <header class="relative overflow-hidden rounded-3xl border border-rose-100 bg-white shadow-sm">
                <div class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-rose-50 via-rose-50/40 to-transparent"></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-rose-500 to-orange-500 text-white shadow-lg shadow-rose-500/25 sm:flex"
                        >
                            <FileWarning class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-rose-600 uppercase">Gestion de stock · Dépréciation</p>
                            <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">Constater une dépréciation</h1>
                            <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                                Dépréciez la valeur des articles en stock sans modifier les quantités. La valorisation est calculée au CMUP à la date
                                du constat.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="form.id"
                            class="inline-flex items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700"
                        >
                            <PencilLine class="h-4 w-4" />
                            Brouillon #{{ form.id }}
                        </span>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700"
                            @click="reinitialiser"
                        >
                            <RefreshCw class="h-4 w-4" />
                            Nouveau
                        </button>
                    </div>
                </div>
            </header>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <Building2 class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Informations générales</h2>
                        <p class="text-xs text-slate-500">Agence, date du constat et type de dépréciation.</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Agence / entrepôt <span class="text-rose-500">*</span></span>
                        <select
                            v-model.number="form.entrepot_id"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm transition outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                            @change="onAgenceChange"
                        >
                            <option value="">Sélectionner une agence</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle }}<template v-if="agence.identifiant"> · {{ agence.identifiant }}</template>
                            </option>
                        </select>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Date du constat <span class="text-rose-500">*</span></span>
                        <input
                            v-model="form.date_constat"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm transition outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                            @change="chargerArticles"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Type de dépréciation</span>
                        <select
                            v-model.number="form.type_depreciation_id"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm transition outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                            @change="appliquerType"
                        >
                            <option value="">Non précisé</option>
                            <option v-for="type in types" :key="type.id" :value="type.id">
                                {{ type.libelle }} ({{ fmtNombre(type.taux_defaut) }} %)
                            </option>
                        </select>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Observation</span>
                        <input
                            v-model="form.observation"
                            type="text"
                            placeholder="Contexte, référence, décision…"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm transition outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                        />
                    </label>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <PackageOpen class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Articles à déprécier</h2>
                            <p class="text-xs text-slate-500">{{ form.lignes.length }} article(s) · {{ fmtQte(totalQuantite) }} unité(s)</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="!form.entrepot_id || chargementArticles"
                        @click="ouvrirSelection"
                    >
                        <Plus class="h-4 w-4" />
                        Ajouter des articles
                    </button>
                </div>

                <div v-if="!form.entrepot_id" class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center">
                    <Building2 class="h-10 w-10 text-slate-300" />
                    <p class="text-sm font-semibold text-slate-700">Sélectionnez d’abord une agence</p>
                    <p class="max-w-md text-xs text-slate-500">Les articles et leur CMUP seront chargés depuis le stock de l’agence choisie.</p>
                </div>

                <div v-else-if="form.lignes.length === 0" class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center">
                    <Boxes class="h-10 w-10 text-slate-300" />
                    <p class="text-sm font-semibold text-slate-700">Aucun article ajouté</p>
                    <p class="max-w-md text-xs text-slate-500">
                        Ajoutez les articles concernés par la dépréciation, puis ajustez la quantité et le taux.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3">Article</th>
                                <th class="px-4 py-3 text-right">Stock agence</th>
                                <th class="px-4 py-3 text-right">CMUP</th>
                                <th class="px-4 py-3 text-right">Quantité</th>
                                <th class="px-4 py-3 text-right">Valeur brute</th>
                                <th class="px-4 py-3 text-right">Taux %</th>
                                <th class="px-4 py-3 text-right">Dépréciation</th>
                                <th class="px-4 py-3 text-right">Valeur nette</th>
                                <th class="px-4 py-3">Observation</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(ligne, index) in form.lignes" :key="ligne.article_id" class="align-top hover:bg-slate-50/60">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800">{{ ligne.nom }}</p>
                                    <p class="text-xs text-slate-500">{{ ligne.code }} · {{ ligne.unite || 'unité' }}</p>
                                    <p
                                        v-if="ligne.deja_deprecie > 0"
                                        class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700"
                                    >
                                        Déjà déprécié : {{ fmtMontant(ligne.deja_deprecie) }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">
                                    <span :class="ligne.quantite > ligne.quantite_stock ? 'font-semibold text-rose-600' : ''">{{
                                        fmtQte(ligne.quantite_stock)
                                    }}</span>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ fmtMontant(ligne.cmup_unitaire) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <input
                                        v-model.number="ligne.quantite"
                                        type="number"
                                        min="0"
                                        :max="ligne.quantite_stock"
                                        step="0.01"
                                        class="w-24 rounded-lg border border-slate-200 px-2 py-1.5 text-right text-sm outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                                        @input="recalculer(ligne)"
                                    />
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-slate-700">{{ fmtMontant(valeurBrute(ligne)) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <input
                                        v-model.number="ligne.taux"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        class="w-20 rounded-lg border border-slate-200 px-2 py-1.5 text-right text-sm outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                                        @input="onTauxInput(ligne)"
                                    />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <input
                                        v-model.number="ligne.montant_depreciation"
                                        type="number"
                                        min="0"
                                        :max="plafond(ligne)"
                                        step="0.01"
                                        class="w-28 rounded-lg border border-slate-200 px-2 py-1.5 text-right text-sm font-semibold text-rose-600 outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                                        @input="onMontantInput(ligne)"
                                    />
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-600">{{ fmtMontant(valeurNette(ligne)) }}</td>
                                <td class="px-4 py-3">
                                    <input
                                        v-model="ligne.observation"
                                        type="text"
                                        placeholder="Précision…"
                                        class="w-40 rounded-lg border border-slate-200 px-2 py-1.5 text-xs outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                                    />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title="Retirer l’article"
                                        @click="retirerLigne(index)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-slate-50">
                            <tr class="text-sm font-semibold text-slate-700">
                                <td class="px-4 py-3" colspan="3">Total</td>
                                <td class="px-4 py-3 text-right">{{ fmtQte(totalQuantite) }}</td>
                                <td class="px-4 py-3 text-right">{{ fmtMontant(totalValeurBrute) }}</td>
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-right text-rose-600">{{ fmtMontant(totalDepreciation) }}</td>
                                <td class="px-4 py-3 text-right text-emerald-600">{{ fmtMontant(totalValeurNette) }}</td>
                                <td class="px-4 py-3" colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="grid gap-3 sm:grid-cols-3">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Valeur brute</p>
                    <p class="mt-1 text-2xl font-bold text-slate-800">{{ fmtMontant(totalValeurBrute) }}</p>
                    <p class="text-xs text-slate-500">Valorisation CMUP à la date du constat</p>
                </article>
                <article class="rounded-2xl border border-rose-100 bg-rose-50 p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-rose-500 uppercase">Dépréciation constatée</p>
                    <p class="mt-1 text-2xl font-bold text-rose-600">{{ fmtMontant(totalDepreciation) }}</p>
                    <p class="text-xs text-rose-500">
                        {{ totalValeurBrute > 0 ? fmtNombre((totalDepreciation / totalValeurBrute) * 100) : '0' }} % de la valeur brute
                    </p>
                </article>
                <article class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-emerald-600 uppercase">Valeur nette après dépréciation</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-700">{{ fmtMontant(totalValeurNette) }}</p>
                    <p class="text-xs text-emerald-600">La quantité en stock reste inchangée</p>
                </article>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs leading-5 text-slate-500">
                        Le brouillon ne modifie pas la comptabilité. La validation génère les écritures de dotation et rend le constat définitif.
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="saving || form.lignes.length === 0 || !peutCreer"
                            @click="enregistrer(false)"
                        >
                            <Save class="h-4 w-4" />
                            Enregistrer le brouillon
                        </button>
                        <button
                            v-if="peutValider"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="saving || form.lignes.length === 0 || !peutCreer"
                            @click="enregistrer(true)"
                        >
                            <CheckCircle2 class="h-4 w-4" />
                            Enregistrer et valider
                        </button>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 p-5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <FileClock class="h-4 w-4" />
                        </span>
                        <h2 class="text-sm font-semibold text-slate-900">Brouillons récents</h2>
                    </div>
                    <button type="button" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700" @click="chargerBrouillons">
                        Actualiser
                    </button>
                </div>

                <p v-if="chargementBrouillons" class="p-6 text-center text-sm text-slate-500">Chargement…</p>
                <p v-else-if="brouillons.length === 0" class="p-6 text-center text-sm text-slate-500">Aucun brouillon en attente.</p>
                <div v-else class="divide-y divide-slate-100">
                    <div
                        v-for="brouillon in brouillons"
                        :key="brouillon.id"
                        class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-800">{{ brouillon.numero }}</p>
                            <p class="text-xs text-slate-500">
                                {{ formatDate(brouillon.date_constat) }} · {{ brouillon.entrepot?.libelle || '—' }} ·
                                {{ brouillon.lignes_count }} ligne(s) · {{ fmtMontant(brouillon.total_depreciation) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"
                                @click="chargerBrouillon(brouillon.id)"
                            >
                                <PencilLine class="h-3.5 w-3.5" />
                                Reprendre
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div
                v-if="selectionOuverte"
                class="fixed inset-0 z-[1300] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="selectionOuverte = false"
            >
                <div class="flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Ajouter des articles</h3>
                            <p class="text-xs text-slate-500">Stock valorisé dans l’agence sélectionnée.</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            @click="selectionOuverte = false"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="border-b border-slate-100 px-5 py-3">
                        <div class="relative">
                            <Search class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
                            <input
                                v-model="rechercheArticle"
                                type="text"
                                placeholder="Rechercher un article par code, nom ou catégorie…"
                                class="w-full rounded-xl border border-slate-200 py-2 pr-3 pl-9 text-sm outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                            />
                        </div>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <p v-if="chargementArticles" class="p-8 text-center text-sm text-slate-500">Chargement des articles…</p>
                        <p v-else-if="articlesFiltres.length === 0" class="p-8 text-center text-sm text-slate-500">
                            Aucun article valorisé trouvé pour cette agence.
                        </p>
                        <table v-else class="min-w-full text-sm">
                            <thead class="sticky top-0 bg-slate-50 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Article</th>
                                    <th class="px-4 py-2.5 text-right">Stock</th>
                                    <th class="px-4 py-2.5 text-right">CMUP</th>
                                    <th class="px-4 py-2.5 text-right">Valeur</th>
                                    <th class="px-4 py-2.5"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="article in articlesFiltres" :key="article.article_id" class="hover:bg-slate-50">
                                    <td class="px-4 py-2.5">
                                        <p class="font-medium text-slate-800">{{ article.nom }}</p>
                                        <p class="text-xs text-slate-500">{{ article.code }} · {{ article.categorie || '—' }}</p>
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-slate-600">{{ fmtQte(article.quantite_stock) }}</td>
                                    <td class="px-4 py-2.5 text-right text-slate-600">{{ fmtMontant(article.cmup_unitaire) }}</td>
                                    <td class="px-4 py-2.5 text-right text-slate-600">{{ fmtMontant(article.valeur_brute) }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-40"
                                            :disabled="dejaAjoute(article.article_id)"
                                            @click="ajouterArticle(article)"
                                        >
                                            <Plus class="h-3.5 w-3.5" />
                                            {{ dejaAjoute(article.article_id) ? 'Ajouté' : 'Ajouter' }}
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50 px-5 py-3">
                        <p class="text-xs text-slate-500">{{ form.lignes.length }} article(s) sélectionné(s)</p>
                        <button
                            type="button"
                            class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800"
                            @click="selectionOuverte = false"
                        >
                            Terminer
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <MessageModal
            v-model="messageModal.open"
            :title="messageModal.title"
            :message="messageModal.message"
            :type="messageModal.type"
            :confirm-text="messageModal.confirmText"
            :cancel-text="messageModal.cancelText"
            :show-cancel="messageModal.showCancel"
            @confirm="confirmMessageModal"
            @cancel="closeMessageModal(false)"
        />
    </div>
</template>

<script setup lang="ts">
import MessageModal from '@/components/modals/MessageModal.vue';
import { useMessageModal } from '@/composables/useMessageModal';
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import {
    Boxes,
    Building2,
    CheckCircle2,
    FileClock,
    FileWarning,
    PackageOpen,
    PencilLine,
    Plus,
    RefreshCw,
    Save,
    Search,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';

type ArticleDisponible = {
    article_id: number;
    code: string;
    nom: string;
    categorie: string | null;
    unite: string | null;
    quantite_stock: number;
    cmup_unitaire: number | null;
    valeur_brute: number;
    deja_deprecie: number;
    valeur_depreciable: number;
};

type Ligne = {
    article_id: number;
    code: string;
    nom: string;
    unite: string | null;
    quantite_stock: number;
    cmup_unitaire: number;
    deja_deprecie: number;
    valeur_depreciable: number;
    quantite: number;
    taux: number | null;
    montant_depreciation: number;
    observation: string;
};

type Agence = { id: number; libelle: string; identifiant?: string };
type TypeDepreciation = { id: number; libelle: string; taux_defaut: number };

const { messageModal, showMessage, showConfirm, closeMessageModal, confirmMessageModal } = useMessageModal();
const { hasPermission } = usePermissions();

const peutCreer = computed(() => hasPermission('create.depreciations'));
const peutValider = computed(() => hasPermission('validate.depreciations'));

const agences = ref<Agence[]>([]);
const types = ref<TypeDepreciation[]>([]);
const articles = ref<ArticleDisponible[]>([]);
const brouillons = ref<any[]>([]);

const chargementArticles = ref(false);
const chargementBrouillons = ref(false);
const saving = ref(false);
const selectionOuverte = ref(false);
const rechercheArticle = ref('');

const today = new Date().toISOString().slice(0, 10);

const form = reactive({
    id: null as number | null,
    entrepot_id: '' as number | '',
    date_constat: today,
    type_depreciation_id: '' as number | '',
    observation: '',
    lignes: [] as Ligne[],
});

const articlesFiltres = computed(() => {
    const recherche = rechercheArticle.value.trim().toLowerCase();

    if (!recherche) {
        return articles.value;
    }

    return articles.value.filter((article) => {
        return [article.nom, article.code, article.categorie].filter(Boolean).some((valeur) => String(valeur).toLowerCase().includes(recherche));
    });
});

const totalQuantite = computed(() => form.lignes.reduce((total, ligne) => total + Number(ligne.quantite || 0), 0));
const totalValeurBrute = computed(() => form.lignes.reduce((total, ligne) => total + valeurBrute(ligne), 0));
const totalDepreciation = computed(() => form.lignes.reduce((total, ligne) => total + Number(ligne.montant_depreciation || 0), 0));
const totalValeurNette = computed(() => Math.max(totalValeurBrute.value - totalDepreciation.value, 0));

function fmtMontant(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(valeur || 0)) + ' FCFA';
}

function fmtNombre(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(valeur || 0));
}

function fmtQte(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 3 }).format(Number(valeur || 0));
}

function formatDate(valeur: string | null | undefined): string {
    if (!valeur) return '—';
    const date = new Date(valeur);
    return Number.isNaN(date.getTime()) ? valeur : date.toLocaleDateString('fr-FR');
}

function valeurBrute(ligne: Ligne): number {
    return Math.round(Number(ligne.quantite || 0) * Number(ligne.cmup_unitaire || 0) * 100) / 100;
}

function plafond(ligne: Ligne): number {
    const valeur = valeurBrute(ligne);
    return Math.min(valeur, Number(ligne.valeur_depreciable || valeur));
}

function valeurNette(ligne: Ligne): number {
    return Math.max(valeurBrute(ligne) - Number(ligne.montant_depreciation || 0), 0);
}

function arrondir(valeur: number): number {
    return Math.round(valeur * 100) / 100;
}

function recalculer(ligne: Ligne): void {
    ligne.quantite = Math.max(0, Math.min(Number(ligne.quantite || 0), ligne.quantite_stock));
    const brut = valeurBrute(ligne);
    const max = plafond(ligne);

    if (ligne.taux !== null && ligne.taux !== undefined) {
        ligne.montant_depreciation = arrondir(Math.min(brut * (Number(ligne.taux) / 100), max));
    } else {
        ligne.montant_depreciation = arrondir(Math.min(Number(ligne.montant_depreciation || 0), max));
    }
}

function onTauxInput(ligne: Ligne): void {
    ligne.taux = Math.max(0, Math.min(Number(ligne.taux || 0), 100));
    recalculer(ligne);
}

function onMontantInput(ligne: Ligne): void {
    const max = plafond(ligne);
    ligne.montant_depreciation = arrondir(Math.max(0, Math.min(Number(ligne.montant_depreciation || 0), max)));
    ligne.taux = valeurBrute(ligne) > 0 ? arrondir((Number(ligne.montant_depreciation) / valeurBrute(ligne)) * 100) : null;
}

function dejaAjoute(articleId: number): boolean {
    return form.lignes.some((ligne) => ligne.article_id === articleId);
}

async function chargerOptions(): Promise<void> {
    try {
        const response = await axiosInstance.get('/depreciations/options');
        agences.value = response.data.agences || [];
        types.value = response.data.types || [];
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'Impossible de charger les options du module.', { type: 'error' });
    }
}

async function chargerArticles(): Promise<void> {
    if (!form.entrepot_id) {
        articles.value = [];
        return;
    }

    chargementArticles.value = true;

    try {
        const response = await axiosInstance.get('/depreciations/articles', {
            params: { entrepot_id: form.entrepot_id, date: form.date_constat },
        });
        articles.value = response.data.articles || [];
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'Impossible de charger les articles de cette agence.', { type: 'error' });
    } finally {
        chargementArticles.value = false;
    }
}

function onAgenceChange(): void {
    form.lignes = [];
    articles.value = [];
    chargerArticles();
}

function appliquerType(): void {
    const type = types.value.find((item) => item.id === Number(form.type_depreciation_id));
    const taux = type && Number(type.taux_defaut) > 0 ? Number(type.taux_defaut) : null;

    form.lignes.forEach((ligne) => {
        ligne.taux = taux;
        recalculer(ligne);
    });
}

function ouvrirSelection(): void {
    rechercheArticle.value = '';
    selectionOuverte.value = true;
    chargerArticles();
}

function ajouterArticle(article: ArticleDisponible): void {
    if (dejaAjoute(article.article_id)) {
        return;
    }

    const type = types.value.find((item) => item.id === Number(form.type_depreciation_id));
    const taux = type && Number(type.taux_defaut) > 0 ? Number(type.taux_defaut) : null;

    const ligne: Ligne = {
        article_id: article.article_id,
        code: article.code,
        nom: article.nom,
        unite: article.unite,
        quantite_stock: Number(article.quantite_stock),
        cmup_unitaire: Number(article.cmup_unitaire || 0),
        deja_deprecie: Number(article.deja_deprecie || 0),
        valeur_depreciable: Number(article.valeur_depreciable || article.valeur_brute || 0),
        quantite: 1,
        taux,
        montant_depreciation: 0,
        observation: '',
    };

    form.lignes.push(ligne);
    recalculer(ligne);
}

function retirerLigne(index: number): void {
    form.lignes.splice(index, 1);
}

function reinitialiser(): void {
    form.id = null;
    form.entrepot_id = '';
    form.date_constat = today;
    form.type_depreciation_id = '';
    form.observation = '';
    form.lignes = [];
    articles.value = [];
}

async function chargerBrouillons(): Promise<void> {
    chargementBrouillons.value = true;

    try {
        const response = await axiosInstance.get('/depreciations/donnees', { params: { statut: 'brouillon', nature: 'depreciation' } });
        brouillons.value = response.data.documents || [];
    } catch {
        brouillons.value = [];
    } finally {
        chargementBrouillons.value = false;
    }
}

async function chargerBrouillon(id: number): Promise<void> {
    try {
        const response = await axiosInstance.get(`/depreciations/${id}`);
        const document = response.data.depreciation;

        form.id = document.id;
        form.entrepot_id = document.entrepot?.id || '';
        form.date_constat = document.date_constat || today;
        form.type_depreciation_id = document.type?.id || '';
        form.observation = document.observation || '';
        form.lignes = (document.lignes || []).map((ligne: any) => ({
            article_id: ligne.article_id,
            code: ligne.article?.code || '',
            nom: ligne.article?.nom || '',
            unite: ligne.unite || ligne.article?.unite || null,
            quantite_stock: Number(ligne.quantite || 0),
            cmup_unitaire: Number(ligne.cmup_unitaire || 0),
            deja_deprecie: 0,
            valeur_depreciable: Number(ligne.valeur_brute || 0),
            quantite: Number(ligne.quantite || 0),
            taux: ligne.taux !== null ? Number(ligne.taux) : null,
            montant_depreciation: Number(ligne.montant_depreciation || 0),
            observation: ligne.observation || '',
        }));

        await chargerArticles();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'Impossible de charger ce brouillon.', { type: 'error' });
    }
}

function validerFormulaire(): string | null {
    if (!form.entrepot_id) return 'Sélectionnez une agence.';
    if (!form.date_constat) return 'Renseignez la date du constat.';
    if (form.lignes.length === 0) return 'Ajoutez au moins un article.';

    for (const ligne of form.lignes) {
        if (Number(ligne.quantite) <= 0) return `La quantité de « ${ligne.nom} » doit être supérieure à zéro.`;
        if (Number(ligne.quantite) > Number(ligne.quantite_stock)) return `La quantité de « ${ligne.nom} » dépasse le stock disponible.`;
        if (Number(ligne.montant_depreciation) <= 0) return `Renseignez le montant déprécié pour « ${ligne.nom} ».`;
        if (Number(ligne.montant_depreciation) > valeurBrute(ligne)) return `La dépréciation de « ${ligne.nom} » dépasse sa valeur brute.`;
    }

    return null;
}

async function enregistrer(validerApres: boolean): Promise<void> {
    const erreur = validerFormulaire();

    if (erreur) {
        await showMessage(erreur, { type: 'warning', title: 'Vérification' });
        return;
    }

    const message = validerApres
        ? 'Valider ce constat ? Les écritures comptables seront générées et le document ne sera plus modifiable.'
        : 'Enregistrer ce constat en brouillon ?';

    const confirme = await showConfirm(message, {
        title: validerApres ? 'Validation de la dépréciation' : 'Enregistrement du brouillon',
        confirmText: validerApres ? 'Valider' : 'Enregistrer',
    });

    if (!confirme) return;

    saving.value = true;

    const payload = {
        entrepot_id: Number(form.entrepot_id),
        date_constat: form.date_constat,
        type_depreciation_id: form.type_depreciation_id ? Number(form.type_depreciation_id) : null,
        observation: form.observation || null,
        lignes: form.lignes.map((ligne) => ({
            article_id: ligne.article_id,
            quantite: Number(ligne.quantite),
            taux: ligne.taux !== null ? Number(ligne.taux) : null,
            montant: Number(ligne.montant_depreciation),
            observation: ligne.observation || null,
        })),
    };

    try {
        const response = form.id
            ? await axiosInstance.put(`/depreciations/${form.id}`, payload)
            : await axiosInstance.post('/depreciations', payload);

        const document = response.data.depreciation;
        form.id = document.id;

        if (validerApres) {
            await axiosInstance.post(`/depreciations/${document.id}/valider`);
            await showMessage(`Le constat ${document.numero} a été validé avec succès.`, { type: 'success' });
            reinitialiser();
        } else {
            await showMessage(`Le brouillon ${document.numero} a été enregistré.`, { type: 'success' });
        }

        await chargerBrouillons();
    } catch (error: any) {
        const messages = error?.response?.data?.errors;
        const premier = messages ? Object.values(messages).flat()[0] : null;
        await showMessage(premier || error?.response?.data?.message || 'Une erreur est survenue lors de l’enregistrement.', { type: 'error' });
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    await chargerOptions();
    await chargerBrouillons();
});
</script>
