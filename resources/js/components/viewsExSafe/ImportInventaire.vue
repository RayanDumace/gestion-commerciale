<template>
    <div v-if="open" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 p-2 backdrop-blur-sm sm:p-4" @click.self="fermer">
        <div class="flex max-h-[96vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-4 text-white">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                        <Upload class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-bold">Importer un inventaire</h3>
                        <p class="text-xs text-indigo-100">Chargez un fichier, mappez les colonnes puis créez un ou plusieurs brouillons.</p>
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1 text-indigo-100 transition hover:bg-white/10 hover:text-white"
                    aria-label="Fermer"
                    @click="fermer"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <div class="min-h-0 flex-1 space-y-5 overflow-auto p-5">
                <!-- Paramètres par défaut -->
                <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.2fr_0.8fr_1.5fr]">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">
                            Agence par défaut <span class="text-rose-500">*</span>
                        </label>
                        <select
                            v-model="form.entrepot_id"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="" disabled>Sélectionner une agence…</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle }}
                            </option>
                        </select>
                        <p class="mt-1 text-[11px] text-slate-400">Utilisée si la colonne Agence n'est pas mappée.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Date par défaut</label>
                        <input
                            v-model="form.date_inventaire"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Commentaire</label>
                        <input
                            v-model="form.commentaire"
                            type="text"
                            placeholder="Ex : inventaire fourni par le magasin"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                </section>

                <!-- Fichier -->
                <section class="rounded-2xl border border-dashed border-indigo-200 bg-indigo-50/40 p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm">
                                <FileSpreadsheet class="h-5 w-5" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ fichier ? fichier.name : 'Aucun fichier sélectionné' }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">CSV, Excel (XLSX/XLS) ou JSON — première feuille utilisée.</p>
                                <p v-if="lignes.length" class="mt-1 text-[11px] font-semibold text-indigo-700">
                                    {{ lignes.length }} ligne(s) détectée(s) · {{ entetes.length }} colonne(s)
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <input ref="fileInput" type="file" accept=".csv,.txt,.xlsx,.xls,.json" class="hidden" @change="choisirFichier" />
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-100"
                                @click="fileInput?.click()"
                            >
                                <Loader2 v-if="chargement" class="h-4 w-4 animate-spin" />
                                <Upload v-else class="h-4 w-4" />
                                {{ fichier ? 'Remplacer le fichier' : 'Choisir un fichier' }}
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Aperçu et mapping -->
                <section v-if="lignes.length > 0" class="space-y-5">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800">Aperçu du fichier</h4>
                        <div class="mt-2 overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-100 text-sm">
                                <thead class="bg-slate-50 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th v-for="entete in entetes" :key="entete" class="px-3 py-2.5 text-left whitespace-nowrap">
                                            {{ entete }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="(ligne, index) in apercu" :key="index">
                                        <td v-for="entete in entetes" :key="entete" class="px-3 py-2 whitespace-nowrap text-slate-600">
                                            {{ ligne[entete] }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Mapping des colonnes</h4>
                                <p class="text-xs text-slate-500">Associez chaque champ du fichier à une colonne.</p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-indigo-300 hover:text-indigo-700"
                                @click="autoMapper"
                            >
                                Détection automatique
                            </button>
                        </div>

                        <div class="mt-3 grid gap-3 lg:grid-cols-2">
                            <div v-for="champ in champs" :key="champ.key" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                                <div class="mb-1 flex items-center justify-between gap-2">
                                    <label class="text-xs font-semibold text-slate-700">
                                        {{ champ.label }}
                                        <span v-if="champ.obligatoire" class="text-rose-500">*</span>
                                    </label>
                                    <span
                                        v-if="champ.obligatoire"
                                        class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-600 uppercase"
                                    >
                                        requis
                                    </span>
                                </div>
                                <select
                                    v-model="mapping[champ.key]"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                >
                                    <option value="">-- Ignorer --</option>
                                    <option v-for="entete in entetes" :key="entete" :value="entete">
                                        {{ entete }}
                                    </option>
                                </select>
                                <p class="mt-1 text-[11px] leading-4 text-slate-400">{{ champ.description }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Erreurs -->
                <section v-if="erreurs.length > 0" class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                    <div class="flex items-start gap-2">
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-rose-700">Import impossible</p>
                            <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs text-rose-600">
                                <li v-for="(erreur, index) in erreurs.slice(0, 8)" :key="index">{{ erreur }}</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Résultat -->
                <section v-if="resultat" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <div class="flex items-start gap-2">
                        <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-emerald-800">Import terminé</p>
                            <p class="mt-1 text-xs text-emerald-700">
                                {{ resultat.inventaires?.length ?? 0 }} inventaire(s) en brouillon · {{ resultat.lignes_importees ?? 0 }} ligne(s)
                                importée(s) · {{ resultat.lignes_ignorees ?? 0 }} ligne(s) ignorée(s).
                            </p>
                            <div v-if="resultat.erreurs?.length" class="mt-2">
                                <p class="text-xs font-semibold text-amber-800">Lignes ignorées :</p>
                                <ul class="mt-1 max-h-32 list-inside list-disc space-y-0.5 overflow-auto text-[11px] text-amber-700">
                                    <li v-for="(erreur, index) in resultat.erreurs.slice(0, 20)" :key="index">
                                        Ligne {{ erreur.row }} : {{ erreur.message }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="flex flex-col gap-2 border-t border-slate-100 bg-white px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-slate-400">
                    Les mouvements de stock (entrée théorique puis correction) seront créés à la validation du brouillon.
                </p>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        @click="fermer"
                    >
                        {{ resultat ? 'Fermer' : 'Annuler' }}
                    </button>
                    <button
                        v-if="!resultat"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="!peutImporter"
                        @click="importer"
                    >
                        <Loader2 v-if="importEnCours" class="h-4 w-4 animate-spin" />
                        <Upload v-else class="h-4 w-4" />
                        Importer
                    </button>
                </div>
            </div>
        </div>

        <!-- Confirmation création articles manquants -->
        <div
            v-if="confirmationVisible && articlesManquants.length > 0"
            class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/50 p-4"
            @click.self="annulerConfirmationArticles"
        >
            <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-amber-200 bg-amber-50 px-5 py-4">
                    <div>
                        <h4 class="text-base font-bold text-amber-900">Articles introuvables</h4>
                        <p class="mt-1 text-sm text-amber-800">
                            {{ articlesManquants.length }} article(s) n'existent pas dans la base. Si vous validez, ils seront créés puis l'inventaire sera importé.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-amber-700 transition hover:bg-amber-100"
                        aria-label="Fermer"
                        :disabled="confirmationEnCours"
                        @click="annulerConfirmationArticles"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 overflow-auto p-5">
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">Code article</th>
                                    <th class="px-3 py-2.5 text-left">Désignation</th>
                                    <th class="px-3 py-2.5 text-right">Stock théorique</th>
                                    <th class="px-3 py-2.5 text-right">Stock réel</th>
                                    <th class="px-3 py-2.5 text-left">Lignes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(article, index) in articlesManquants" :key="`${article.code || article.designation}-${index}`">
                                    <td class="px-3 py-2 font-medium text-slate-800">{{ article.code || '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ article.designation || article.code || '—' }}</td>
                                    <td class="px-3 py-2 text-right text-slate-700">{{ article.stock_theorique }}</td>
                                    <td class="px-3 py-2 text-right text-slate-700">{{ article.stock_reel }}</td>
                                    <td class="px-3 py-2 text-xs text-slate-500">{{ (article.rows || []).join(', ') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">
                        Vérifiez la liste, puis cliquez sur <span class="font-semibold">Créer les articles et importer</span> pour continuer.
                    </p>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 bg-white px-5 py-3">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="confirmationEnCours"
                        @click="annulerConfirmationArticles"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="confirmationEnCours"
                        @click="confirmerCreationArticles"
                    >
                        <Loader2 v-if="confirmationEnCours" class="h-4 w-4 animate-spin" />
                        Créer les articles et importer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { AlertCircle, CheckCircle2, FileSpreadsheet, Loader2, Upload, X } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';
import * as XLSX from 'xlsx';

const props = defineProps({
    open: { type: Boolean, default: false },
    agences: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'imported']);

const fileInput = ref(null);
const fichier = ref(null);
const entetes = ref([]);
const lignes = ref([]);
const chargement = ref(false);
const importEnCours = ref(false);
const erreurs = ref([]);
const resultat = ref(null);
const articlesManquants = ref([]);
const confirmationVisible = ref(false);
const confirmationEnCours = ref(false);

const form = reactive({
    entrepot_id: '',
    date_inventaire: new Date().toISOString().slice(0, 10),
    commentaire: '',
});

const mapping = reactive({
    agence: '',
    code: '',
    designation: '',
    date_inventaire: '',
    stock_theorique: '',
    stock_reel: '',
});

const champs = [
    {
        key: 'agence',
        label: 'Agence',
        obligatoire: false,
        description: "Colonne facultative. Si elle est renseignée, elle remplace l'agence par défaut.",
    },
    {
        key: 'code',
        label: 'Code article',
        obligatoire: true,
        description: "Code utilisé pour retrouver l'article. La désignation sert de secours.",
    },
    {
        key: 'designation',
        label: 'Désignation',
        obligatoire: false,
        description: "Nom de l'article, utilisé si le code est absent ou introuvable.",
    },
    {
        key: 'date_inventaire',
        label: "Date d'inventaire",
        obligatoire: false,
        description: 'Colonne facultative. Les lignes sont regroupées par agence et par date.',
    },
    {
        key: 'stock_theorique',
        label: 'Stock théorique',
        obligatoire: true,
        description: 'Base de l’entrée « stock théorique » créée à la validation.',
    },
    {
        key: 'stock_reel',
        label: 'Stock réel',
        obligatoire: true,
        description: 'Stock constaté. Les valeurs négatives sont ramenées à zéro.',
    },
];

const apercu = computed(() => lignes.value.slice(0, 5));

const peutImporter = computed(
    () =>
        form.entrepot_id !== '' &&
        lignes.value.length > 0 &&
        mapping.code !== '' &&
        mapping.stock_theorique !== '' &&
        mapping.stock_reel !== '' &&
        !importEnCours.value,
);

const aliasColonnes = {
    agence: ['agence', 'entrepot', 'depot', 'magasin', 'site'],
    code: ['code', 'code article', 'codearticle', 'reference', 'ref', 'sku', 'code produit'],
    designation: ['designation', 'libelle', 'nom', 'nom article', 'article', 'produit', 'description'],
    date_inventaire: ['date', 'date inventaire', 'dateinventaire', 'date du jour'],
    stock_theorique: ['stock theorique', 'stocktheorique', 'theorique', 'stock systeme', 'stock actuel', 'qte theorique', 'quantite theorique'],
    stock_reel: ['stock reel', 'stockreel', 'reel', 'stock physique', 'physique', 'qte reelle', 'quantite reelle', 'inventaire'],
};

function normaliser(valeur) {
    return String(valeur ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]/g, '');
}

function initialiser() {
    fichier.value = null;
    entetes.value = [];
    lignes.value = [];
    erreurs.value = [];
    resultat.value = null;
    articlesManquants.value = [];
    confirmationVisible.value = false;
    confirmationEnCours.value = false;
    chargement.value = false;
    importEnCours.value = false;
    form.entrepot_id = '';
    form.date_inventaire = new Date().toISOString().slice(0, 10);
    form.commentaire = '';

    Object.keys(mapping).forEach((cle) => {
        mapping[cle] = '';
    });

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

watch(
    () => props.open,
    (ouvert) => {
        if (ouvert) {
            initialiser();
        }
    },
);

function fermer() {
    if (importEnCours.value) {
        return;
    }

    emit('close');
}

async function choisirFichier(event) {
    const fichierSelectionne = event.target.files?.[0];

    if (!fichierSelectionne) {
        return;
    }

    await traiterFichier(fichierSelectionne);
    event.target.value = '';
}

async function traiterFichier(fichierSelectionne) {
    fichier.value = fichierSelectionne;
    entetes.value = [];
    lignes.value = [];
    erreurs.value = [];
    resultat.value = null;
    chargement.value = true;

    try {
        const extension = fichierSelectionne.name.split('.').pop()?.toLowerCase() ?? '';
        let matrice = [];

        if (['csv', 'txt'].includes(extension)) {
            matrice = parserCsv(await fichierSelectionne.text());
        } else if (['xlsx', 'xls'].includes(extension)) {
            matrice = await parserExcel(fichierSelectionne);
        } else if (extension === 'json') {
            matrice = parserJson(await fichierSelectionne.text());
        } else {
            throw new Error(`Format non supporté (${extension}). Utilisez CSV, XLSX, XLS ou JSON.`);
        }

        const { entetes: entetesDetectees, lignes: lignesDetectees } = matriceVersLignes(matrice);

        if (entetesDetectees.length === 0 || lignesDetectees.length === 0) {
            throw new Error('Le fichier ne contient aucune ligne de données exploitable.');
        }

        entetes.value = entetesDetectees;
        lignes.value = lignesDetectees;
        autoMapper();
    } catch (error) {
        console.error('Erreur de lecture du fichier :', error);
        fichier.value = null;
        erreurs.value = [error?.message ?? 'Impossible de lire le fichier.'];
        window.$toast?.error(erreurs.value[0]);
    } finally {
        chargement.value = false;
    }
}

function parserCsv(texte) {
    if (!String(texte ?? '').trim()) {
        throw new Error('Le fichier CSV est vide.');
    }

    const premiereLigne = texte.split(/\r?\n/, 1)[0] ?? '';
    const virgules = (premiereLigne.match(/,/g) ?? []).length;
    const pointsVirgules = (premiereLigne.match(/;/g) ?? []).length;
    const separateur = pointsVirgules > virgules ? ';' : ',';

    const lignesBrutes = [];
    let ligne = [];
    let valeur = '';
    let entreGuillemets = false;

    for (let index = 0; index < texte.length; index++) {
        const caractere = texte[index];

        if (entreGuillemets) {
            if (caractere === '"') {
                if (texte[index + 1] === '"') {
                    valeur += '"';
                    index++;
                } else {
                    entreGuillemets = false;
                }
            } else {
                valeur += caractere;
            }

            continue;
        }

        if (caractere === '"') {
            entreGuillemets = true;
        } else if (caractere === separateur) {
            ligne.push(valeur);
            valeur = '';
        } else if (caractere === '\n') {
            ligne.push(valeur);
            lignesBrutes.push(ligne);
            ligne = [];
            valeur = '';
        } else if (caractere !== '\r') {
            valeur += caractere;
        }
    }

    if (valeur !== '' || ligne.length > 0) {
        ligne.push(valeur);
        lignesBrutes.push(ligne);
    }

    return lignesBrutes.filter((ligneBrute) => ligneBrute.some((cellule) => String(cellule ?? '').trim() !== ''));
}

async function parserExcel(fichierSelectionne) {
    const donnees = new Uint8Array(await fichierSelectionne.arrayBuffer());
    const classeur = XLSX.read(donnees, { type: 'array', cellDates: true });

    if (!classeur.SheetNames?.length) {
        throw new Error('Le fichier Excel ne contient aucune feuille.');
    }

    const feuille = classeur.Sheets[classeur.SheetNames[0]];

    if (!feuille) {
        throw new Error('La première feuille du fichier Excel est vide.');
    }

    return XLSX.utils.sheet_to_json(feuille, {
        header: 1,
        defval: '',
        raw: false,
        dateNF: 'yyyy-mm-dd',
    });
}

function parserJson(texte) {
    if (!String(texte ?? '').trim()) {
        throw new Error('Le fichier JSON est vide.');
    }

    const donnees = JSON.parse(texte);
    const lignesJson = Array.isArray(donnees) ? donnees : donnees?.data;

    if (!Array.isArray(lignesJson) || lignesJson.length === 0) {
        throw new Error('Le fichier JSON doit contenir un tableau de lignes.');
    }

    const colonnes = Array.from(new Set(lignesJson.flatMap((ligne) => (ligne && typeof ligne === 'object' ? Object.keys(ligne) : []))));

    return [colonnes, ...lignesJson.map((ligne) => colonnes.map((colonne) => ligne?.[colonne] ?? ''))];
}

function matriceVersLignes(matrice) {
    if (!Array.isArray(matrice) || matrice.length === 0) {
        throw new Error('Le fichier ne contient aucune ligne.');
    }

    const entetesDetectees = (matrice[0] ?? []).map((entete, index) => String(entete ?? '').trim() || `Colonne ${index + 1}`);

    const lignesDetectees = matrice
        .slice(1)
        .filter((ligne) => Array.isArray(ligne) && ligne.some((cellule) => String(cellule ?? '').trim() !== ''))
        .map((ligne) => {
            const objet = {};
            entetesDetectees.forEach((entete, index) => {
                objet[entete] = ligne[index] ?? '';
            });

            return objet;
        });

    return { entetes: entetesDetectees, lignes: lignesDetectees };
}

function autoMapper() {
    const utilises = new Set();

    Object.keys(mapping).forEach((cle) => {
        mapping[cle] = '';
    });

    for (const champ of champs) {
        const alias = aliasColonnes[champ.key] ?? [];
        const disponibles = entetes.value.filter((entete) => !utilises.has(entete));

        let entete = disponibles.find((candidat) => alias.includes(normaliser(candidat)));

        if (!entete) {
            entete = disponibles.find((candidat) => alias.some((mot) => normaliser(candidat).includes(normaliser(mot))));
        }

        if (entete) {
            mapping[champ.key] = entete;
            utilises.add(entete);
        }
    }
}

function payloadImport(createMissingArticles = false) {
    return {
        entrepot_id: Number(form.entrepot_id),
        date_inventaire: form.date_inventaire,
        commentaire: form.commentaire || null,
        fichier: fichier.value?.name ?? null,
        create_missing_articles: createMissingArticles,
        mapping: { ...mapping },
        rows: lignes.value,
    };
}

async function importer() {
    if (!peutImporter.value) {
        return;
    }

    importEnCours.value = true;
    erreurs.value = [];
    resultat.value = null;
    articlesManquants.value = [];
    confirmationVisible.value = false;

    try {
        const response = await axiosInstance.post('/inventaire/importer', payloadImport(false));
        const data = response.data?.data ?? null;

        if (response.data?.requires_confirmation) {
            articlesManquants.value = data?.missing_articles ?? [];
            confirmationVisible.value = true;
            window.$toast?.warning(response.data?.message || 'Articles introuvables : confirmation requise.');
            return;
        }

        resultat.value = data;
        window.$toast?.success(response.data?.message || 'Import terminé.');
        emit('imported', resultat.value);
    } catch (error) {
        console.error("Erreur lors de l'import d'inventaire :", error);
        const donnees = error?.response?.data;
        const messages = donnees?.errors ? Object.values(donnees.errors).flat() : [];
        erreurs.value = messages.length ? messages : [donnees?.message || "Impossible d'importer le fichier."];
        window.$toast?.error(erreurs.value[0]);
    } finally {
        importEnCours.value = false;
    }
}

async function confirmerCreationArticles() {
    if (!articlesManquants.value.length || confirmationEnCours.value) {
        return;
    }

    confirmationEnCours.value = true;
    erreurs.value = [];

    try {
        const response = await axiosInstance.post('/inventaire/importer', payloadImport(true));
        const data = response.data?.data ?? null;

        if (response.data?.requires_confirmation) {
            articlesManquants.value = data?.missing_articles ?? [];
            confirmationVisible.value = true;
            window.$toast?.warning(response.data?.message || 'Certains articles sont toujours introuvables.');
            return;
        }

        resultat.value = data;
        confirmationVisible.value = false;
        articlesManquants.value = [];
        window.$toast?.success(response.data?.message || 'Import terminé. Articles manquants créés.');
        emit('imported', resultat.value);
    } catch (error) {
        console.error("Erreur lors de la création/import des articles manquants :", error);
        const donnees = error?.response?.data;
        const messages = donnees?.errors ? Object.values(donnees.errors).flat() : [];
        erreurs.value = messages.length ? messages : [donnees?.message || "Impossible de créer les articles manquants."];
        window.$toast?.error(erreurs.value[0]);
    } finally {
        confirmationEnCours.value = false;
    }
}

function annulerConfirmationArticles() {
    if (confirmationEnCours.value) {
        return;
    }

    confirmationVisible.value = false;
}
</script>
