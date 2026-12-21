<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import jsPDF from 'jspdf';
import autoTable from 'jspdf-autotable';
import { computed, onMounted, reactive, ref } from 'vue';
import AchatsConfirmModal from './AchatsConfirmModal.vue';
import AchatsDetail from './AchatsDetail.vue';
import AchatsToast from './AchatsToast.vue';
import { MODES_PAIEMENT, MODES_REGLEMENT, useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney, formatDate, statutLabel, statutClasse } = useAchats();
const { hasPermission } = usePermissions();

function pdfNombre(value: unknown): string {
    return Number(value ?? 0)
        .toLocaleString('fr-FR', { maximumFractionDigits: 2 })
        .replace(/[\u00A0\u202F\u2009\u2007\u2060]/g, ' ');
}

const peutValider = computed<boolean>(() => hasPermission('achats.valider') || hasPermission('achats.action'));
const peutAgir = computed<boolean>(() => hasPermission('achats.action'));
const peutGerer = computed<boolean>(() => hasPermission('achats.create') || hasPermission('achats.action'));
const consultationSeule = computed<boolean>(() => !peutValider.value && !peutAgir.value && !peutGerer.value);
const peutSelectionner = computed<boolean>(() => peutAgir.value || peutValider.value);

const onglet = ref<'a_valider' | 'tous'>('tous');

const loading = ref(true);
const initialLoading = ref(true);
const traitement = ref(false);
const ordres = ref<any[]>([]);
const formData = ref<Record<string, any>>({ caisses: [], agences: [] });
const stats = ref<Record<string, any>>({});
const ordreSelectionne = ref<Record<string, any> | null>(null);
const filtresForm = reactive<Record<string, string>>({
    numero: '',
    fournisseur_id: '',
    agence_id: '',
    created_by: '',
    article: '',
    statut: '',
    date_debut: '',
    date_fin: '',
    montant_min: '',
    montant_max: '',
});

const rechercheFournisseur = ref('');
const rechercheAgence = ref('');
const rechercheCreateur = ref('');
const suggestionsFournisseur = ref<any[]>([]);
const suggestionsAgence = ref<any[]>([]);
const suggestionsCreateur = ref<any[]>([]);
const afficherSuggestionsFournisseur = ref(false);
const afficherSuggestionsAgence = ref(false);
const afficherSuggestionsCreateur = ref(false);
let filtreTimer: ReturnType<typeof setTimeout> | null = null;

function declencherFiltre(): void {
    if (filtreTimer) clearTimeout(filtreTimer);
    filtreTimer = setTimeout(() => {
        charger();
    }, 350);
}

function afficherFournisseurs(): void {
    const q = rechercheFournisseur.value.toLowerCase().trim();
    suggestionsFournisseur.value = (formData.value.fournisseurs || [])
        .filter((f: any) => !q || `${f.nom} ${f.code || ''}`.toLowerCase().includes(q))
        .slice(0, 8);
    afficherSuggestionsFournisseur.value = true;
}
function filtrerFournisseurs(): void {
    afficherFournisseurs();
    const selection = (formData.value.fournisseurs || []).find((f: any) => String(f.id) === String(filtresForm.fournisseur_id));
    if (!selection || selection.nom !== rechercheFournisseur.value) filtresForm.fournisseur_id = '';
    declencherFiltre();
}
function choisirFournisseurFiltre(f: any): void {
    filtresForm.fournisseur_id = String(f.id);
    rechercheFournisseur.value = f.nom;
    afficherSuggestionsFournisseur.value = false;
    declencherFiltre();
}

function afficherAgences(): void {
    const q = rechercheAgence.value.toLowerCase().trim();
    suggestionsAgence.value = (formData.value.agences || [])
        .filter((a: any) => !q || `${a.libelle} ${a.ville || ''}`.toLowerCase().includes(q))
        .slice(0, 8);
    afficherSuggestionsAgence.value = true;
}
function filtrerAgences(): void {
    afficherAgences();
    const selection = (formData.value.agences || []).find((a: any) => String(a.id) === String(filtresForm.agence_id));
    if (!selection || selection.libelle !== rechercheAgence.value) filtresForm.agence_id = '';
    declencherFiltre();
}
function choisirAgenceFiltre(a: any): void {
    filtresForm.agence_id = String(a.id);
    rechercheAgence.value = a.libelle;
    afficherSuggestionsAgence.value = false;
    declencherFiltre();
}

function filtrerCreateurs(): void {
    const q = rechercheCreateur.value.toLowerCase().trim();
    suggestionsCreateur.value = (formData.value.utilisateurs || [])
        .filter(
            (u: any) =>
                !q ||
                String(u.name || '')
                    .toLowerCase()
                    .includes(q),
        )
        .slice(0, 8);
    afficherSuggestionsCreateur.value = true;
    if (!q) filtresForm.created_by = '';
    declencherFiltre();
}
function choisirCreateurFiltre(u: any): void {
    filtresForm.created_by = String(u.id);
    rechercheCreateur.value = u.name;
    afficherSuggestionsCreateur.value = false;
    declencherFiltre();
}
const modal = ref<'reception' | 'paiement' | 'cloture' | 'annulation' | null>(null);
const modalEdition = ref(false);
const menuOuvert = ref<{ id: number; top: number; left: number } | null>(null);
const detailOuvert = ref(false);
const selectionnes = ref<number[]>([]);
const confirmState = ref<null | {
    action: 'valider' | 'masquer' | 'bulk-valider' | 'bulk-annuler' | 'bulk-supprimer' | 'reception';
    ordre?: any;
    ids?: number[];
    title: string;
    message: string;
    details: string[];
    confirmLabel: string;
    confirmClass: string;
    requireMotif?: boolean;
    motifLabel?: string;
}>(null);
const edition = reactive<Record<string, any>>({
    fournisseur_id: '',
    agence_id: '',
    entrepot_id: '',
    caisse_id: '',
    date_commande: '',
    date_livraison_prevue: '',
    mode_reglement: 'credit',
    montant_avance: 0,
    commentaire: '',
    statut: 'en_attente_validation',
    lignes: [] as any[],
});

const reception = reactive<Record<string, any>>({
    entrepot_id: '',
    date_reception: new Date().toISOString().slice(0, 10),
    numero_facture_fournisseur: '',
    commentaire: '',
    lignes: [] as any[],
});
const paiement = reactive<Record<string, any>>({
    montant: 0,
    caisse_id: '',
    type: 'solde',
    mode_paiement: 'espece',
    reference: '',
    date_paiement: new Date().toISOString().slice(0, 10),
    notes: '',
});

const ordresFiltres = computed<any[]>(() => ordres.value);

const toutSelectionne = computed<boolean>(
    () => ordresFiltres.value.length > 0 && ordresFiltres.value.every((o) => selectionnes.value.includes(o.id)),
);

function basculerTout(): void {
    if (toutSelectionne.value) selectionnes.value = [];
    else selectionnes.value = ordresFiltres.value.map((o) => o.id);
}
function reinitialiserFiltres(): void {
    Object.keys(filtresForm).forEach((k) => (filtresForm[k] = ''));
    rechercheFournisseur.value = '';
    rechercheAgence.value = '';
    rechercheCreateur.value = '';
    suggestionsFournisseur.value = [];
    suggestionsAgence.value = [];
    suggestionsCreateur.value = [];
    onglet.value = 'tous';
    charger();
}

function changerOnglet(valeur: 'a_valider' | 'tous'): void {
    onglet.value = valeur;
    filtresForm.statut = valeur === 'a_valider' ? 'en_attente_validation' : '';
    selectionnes.value = [];
    charger();
}

function synchroniserOnglet(): void {
    onglet.value = filtresForm.statut === 'en_attente_validation' ? 'a_valider' : 'tous';
}

function basculerSelection(id: number): void {
    if (selectionnes.value.includes(id)) selectionnes.value = selectionnes.value.filter((x) => x !== id);
    else selectionnes.value = [...selectionnes.value, id];
}

async function ouvrirDetail(ordre: any): Promise<void> {
    menuOuvert.value = null;
    await selectionner(ordre);
    detailOuvert.value = true;
}

async function clonerOrdre(ordre: any): Promise<void> {
    menuOuvert.value = null;
    traitement.value = true;
    try {
        const response = await axiosInstance.post(`/api/achats/ordres/${ordre.id}/cloner`);
        showToast(`Ordre ${response.data.numero} cloné en brouillon.`, 'success');
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'Le clonage a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

function actionLot(action: 'valider' | 'annuler' | 'supprimer' | 'exporter'): void {
    const ids = [...selectionnes.value];
    if (!ids.length) {
        showToast('Sélectionnez au moins un ordre.', 'warning');
        return;
    }

    if (action === 'exporter') {
        void exporterSelection();
        return;
    }

    const labels: Record<
        string,
        { title: string; message: string; confirmLabel: string; confirmClass: string; requireMotif?: boolean; motifLabel?: string }
    > = {
        valider: {
            title: 'Valider les ordres sélectionnés',
            message: `Confirmer la validation de ${ids.length} ordre(s) sélectionné(s) ? Seuls les ordres en attente de validation seront traités.`,
            confirmLabel: 'Valider',
            confirmClass: 'bg-emerald-600 hover:bg-emerald-700',
        },
        annuler: {
            title: 'Annuler les ordres sélectionnés',
            message: `Confirmer l'annulation de ${ids.length} ordre(s) sélectionné(s) ?`,
            confirmLabel: 'Annuler les ordres',
            confirmClass: 'bg-rose-600 hover:bg-rose-700',
            requireMotif: true,
            motifLabel: 'Motif d’annulation',
        },
        supprimer: {
            title: 'Supprimer les ordres sélectionnés',
            message: `Supprimer ${ids.length} ordre(s) de la liste ? Les ordres restent en base (seuls les annulés seront masqués).`,
            confirmLabel: 'Supprimer de la liste',
            confirmClass: 'bg-rose-600 hover:bg-rose-700',
        },
    };

    const cfg = labels[action];
    confirmState.value = {
        action: `bulk-${action}` as 'bulk-valider' | 'bulk-annuler' | 'bulk-supprimer',
        ids,
        title: cfg.title,
        message: cfg.message,
        details: [],
        confirmLabel: cfg.confirmLabel,
        confirmClass: cfg.confirmClass,
        requireMotif: cfg.requireMotif,
        motifLabel: cfg.motifLabel,
    };
}

async function exporterSelection(): Promise<void> {
    const ids = [...selectionnes.value];
    const cibles = ordres.value.filter((o) => ids.includes(o.id));
    if (!cibles.length) return;
    const doc = new jsPDF();
    cibles.forEach((o: any, index: number) => {
        if (index > 0) doc.addPage();
        doc.setFontSize(14);
        doc.text(`Ordre d'achat ${o.numero || ''}`, 14, 16);
        doc.setFontSize(10);
        doc.text(`Fournisseur : ${o.fournisseur?.nom || ''}`, 14, 24);
        doc.text(`Date : ${formatDate(o.date_commande)}   Échéance : ${formatDate(o.date_echeance)}`, 14, 30);
        doc.text(`Entrepôt : ${o.entrepot?.libelle || ''}   Statut : ${statutLabel(o.statut)}`, 14, 36);
        doc.text(`Mode de règlement : ${o.mode_reglement || ''}`, 14, 42);
        const rows = (o.lignes ?? []).map((l: any) => [
            l.designation || l.article?.nom || '',
            `${pdfNombre(l.quantite || 0)} ${l.unite || ''}`.trim(),
            pdfNombre(l.prix_unitaire_ht || 0),
            `${pdfNombre(l.taux_tva || 0)}%`,
            pdfNombre(l.montant_ttc || 0),
        ]);
        autoTable(doc, {
            startY: 48,
            head: [['Article', 'Qté', 'PU HT', 'TVA', 'Total TTC']],
            body: rows.length ? rows : [['Aucune ligne', '', '', '', '']],
            styles: { fontSize: 9 },
            headStyles: { fillColor: [30, 41, 59] },
        });
        const y = (doc as any).lastAutoTable?.finalY ? (doc as any).lastAutoTable.finalY + 10 : 60;
        doc.text(`Total HT : ${pdfNombre(o.total_ht || 0)} FCFA`, 130, y);
        doc.text(`TVA : ${pdfNombre(o.total_tva || 0)} FCFA`, 130, y + 6);
        doc.text(`Total TTC : ${pdfNombre(o.total_ttc || 0)} FCFA`, 130, y + 12);
        doc.text(`Reste à payer : ${pdfNombre(o.montant_restant || 0)} FCFA`, 130, y + 18);
    });
    doc.save(
        selectionnes.value.length === 1 ? `${cibles[0]?.numero || 'ordre-achat'}.pdf` : `ordres-achat-${new Date().toISOString().slice(0, 10)}.pdf`,
    );
}

function exporterOrdre(ordre: any): void {
    menuOuvert.value = null;
    const source = ordre?.lignes ? ordre : ordreSelectionne.value?.id === ordre?.id ? ordreSelectionne.value : ordre;
    const o = source || ordre;
    const doc = new jsPDF();
    doc.setFontSize(14);
    doc.text(`Ordre d'achat ${o.numero || ''}`, 14, 16);
    doc.setFontSize(10);
    doc.text(`Fournisseur : ${o.fournisseur?.nom || ''}`, 14, 24);
    doc.text(`Date : ${formatDate(o.date_commande)}   Échéance : ${formatDate(o.date_echeance)}`, 14, 30);
    doc.text(`Entrepôt : ${o.entrepot?.libelle || ''}   Statut : ${statutLabel(o.statut)}`, 14, 36);
    doc.text(`Mode de règlement : ${o.mode_reglement || ''}`, 14, 42);

    const rows = (o.lignes ?? []).map((l: any) => [
        l.designation || l.article?.nom || '',
        `${pdfNombre(l.quantite || 0)} ${l.unite || ''}`.trim(),
        pdfNombre(l.prix_unitaire_ht || 0),
        `${pdfNombre(l.taux_tva || 0)}%`,
        pdfNombre(l.montant_ttc || 0),
    ]);

    autoTable(doc, {
        startY: 48,
        head: [['Article', 'Qté', 'PU HT', 'TVA', 'Total TTC']],
        body: rows.length ? rows : [['Aucune ligne', '', '', '', '']],
        styles: { fontSize: 9 },
        headStyles: { fillColor: [30, 41, 59] },
    });

    const y = (doc as any).lastAutoTable?.finalY ? (doc as any).lastAutoTable.finalY + 10 : 60;
    doc.text(`Total HT : ${pdfNombre(o.total_ht || 0)} FCFA`, 130, y);
    doc.text(`TVA : ${pdfNombre(o.total_tva || 0)} FCFA`, 130, y + 6);
    doc.text(`Total TTC : ${pdfNombre(o.total_ttc || 0)} FCFA`, 130, y + 12);
    doc.text(`Reste à payer : ${pdfNombre(o.montant_restant || 0)} FCFA`, 130, y + 18);
    doc.save(`${o.numero || 'ordre-achat'}.pdf`);
}

const caisses = computed<any[]>(() => formData.value?.caisses ?? []);
const entrepots = computed<any[]>(() => formData.value?.agences ?? []);
const fournisseurs = computed<any[]>(() => formData.value?.fournisseurs ?? []);
const besoinCaisseEdition = computed<boolean>(() => ['comptant', 'avance'].includes(edition.mode_reglement));
const totalEdition = computed<number>(() =>
    edition.lignes.reduce(
        (total: number, ligne: any) =>
            total + Number(ligne.quantite || 0) * Number(ligne.prix_unitaire_ht || 0) * (1 + Number(ligne.taux_tva || 0) / 100),
        0,
    ),
);

let chargeSeq = 0;

async function charger(options: { refreshRefs?: boolean } | Event = {}): Promise<void> {
    const opts = options instanceof Event ? {} : options;
    const seq = ++chargeSeq;
    loading.value = true;
    menuOuvert.value = null;
    try {
        const params: Record<string, any> = { per_page: 100 };
        Object.entries(filtresForm).forEach(([k, v]) => {
            if (v !== '') params[k] = v;
        });
        const requests: Promise<any>[] = [axiosInstance.get('/api/achats/ordres', { params })];
        if (opts.refreshRefs || !formData.value.fournisseurs) {
            requests.push(axiosInstance.get('/api/achats/form-data'), axiosInstance.get('/api/achats/stats'));
        }
        const [liste, data, statistiques] = await Promise.all(requests);
        if (seq !== chargeSeq) return;
        ordres.value = liste.data.data ?? [];
        if (data) formData.value = data.data;
        if (statistiques) stats.value = statistiques.data ?? {};
        const idsVisibles = new Set(ordres.value.map((o: any) => o.id));
        selectionnes.value = selectionnes.value.filter((id) => idsVisibles.has(id));

        if (ordreSelectionne.value) {
            const frais = ordres.value.find((item) => item.id === ordreSelectionne.value.id);
            if (frais) {
                await selectionner(frais);
            } else {
                ordreSelectionne.value = null;
            }
        }
    } catch (error) {
        if (seq !== chargeSeq) return;
        showToast(apiMessage(error, 'Impossible de charger les ordres d’achat.'), 'error');
    } finally {
        if (seq === chargeSeq) {
            loading.value = false;
            initialLoading.value = false;
        }
    }
}
async function selectionner(ordre: Record<string, any>): Promise<void> {
    try {
        const response = await axiosInstance.get(`/api/achats/ordres/${ordre.id}`);
        ordreSelectionne.value = response.data;
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger le détail de l’ordre.'), 'error');
    }
}

function toggleMenu(event: MouseEvent, id: number): void {
    if (menuOuvert.value?.id === id) {
        menuOuvert.value = null;
        return;
    }
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const menuWidth = 208;
    const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
    const top = Math.min(rect.bottom + 6, window.innerHeight - 280);
    menuOuvert.value = { id, top, left };
}

function droitAction(action: string): boolean {
    if (action === 'exporter') {
        return true;
    }

    if (action === 'valider') {
        return peutValider.value;
    }

    if (action === 'modifier' || action === 'soumettre' || action === 'cloner') {
        return peutGerer.value;
    }

    return peutAgir.value;
}

function actionDisponible(ordre: any, action: string): boolean {
    if (!droitAction(action)) return false;

    const s = ordre?.statut;
    if (ordre?.masque) return action === 'cloner' || action === 'exporter';
    if (action === 'modifier' || action === 'soumettre') return ['brouillon', 'rejete'].includes(s);
    if (action === 'valider') return s === 'en_attente_validation';
    if (action === 'receptionner') return ['valide', 'partiellement_recu'].includes(s);
    if (action === 'payer') return ['valide', 'partiellement_recu', 'recu', 'cloture'].includes(s);
    if (action === 'cloturer') return ['valide', 'partiellement_recu'].includes(s);
    if (action === 'annuler') return ['brouillon', 'en_attente_validation', 'rejete', 'valide'].includes(s);
    if (action === 'supprimer') return s === 'annule';
    if (action === 'cloner' || action === 'exporter') return true;
    return false;
}

function demanderValidation(ordre: any): void {
    confirmState.value = {
        action: 'valider',
        ordre,
        title: "Valider l'ordre d'achat",
        message: `Confirmer la validation de ${ordre.numero} ?`,
        details: [`Fournisseur : ${ordre.fournisseur?.nom ?? '—'}`, `Total TTC : ${formatMoney(ordre.total_ttc)}`],
        confirmLabel: 'Valider',
        confirmClass: 'bg-emerald-600 hover:bg-emerald-700',
    };
}

function demanderMasquage(ordre: any): void {
    confirmState.value = {
        action: 'masquer',
        ordre,
        title: "Supprimer l'ordre de la liste",
        message: `${ordre.numero} sera masqué de la liste (il reste en base).`,
        details: [`Fournisseur : ${ordre.fournisseur?.nom ?? '—'}`, `Statut : ${statutLabel(ordre.statut)}`],
        confirmLabel: 'Supprimer de la liste',
        confirmClass: 'bg-rose-600 hover:bg-rose-700',
    };
}

async function executerConfirmation(motif: string): Promise<void> {
    const state = confirmState.value;
    if (!state) return;
    if (state.action === 'reception') {
        confirmState.value = null;
        await enregistrerReception();
        return;
    }
    traitement.value = true;
    try {
        if (state.action === 'valider' && state.ordre) {
            const response = await axiosInstance.post(`/api/achats/ordres/${state.ordre.id}/valider`);
            showToast(`Ordre ${response.data.numero ?? state.ordre.numero} validé.`, 'success');
            if (ordreSelectionne.value?.id === state.ordre.id) await selectionner(response.data);
            await charger({ refreshRefs: true });
        } else if (state.action === 'masquer' && state.ordre) {
            await axiosInstance.post(`/api/achats/ordres/${state.ordre.id}/masquer`);
            showToast(`Ordre ${state.ordre.numero} supprimé de la liste.`, 'success');
            if (ordreSelectionne.value?.id === state.ordre.id) ordreSelectionne.value = null;
            selectionnes.value = selectionnes.value.filter((id) => id !== state.ordre.id);
            await charger({ refreshRefs: true });
        } else if (state.action.startsWith('bulk-') && state.ids?.length) {
            const action = state.action.replace('bulk-', '');
            const response = await axiosInstance.post('/api/achats/ordres/bulk', { ids: state.ids, action, motif: motif || undefined });
            const r = response.data || {};
            showToast(`${r.success ?? 0} réussi(s), ${r.skipped ?? 0} ignoré(s).`, (r.skipped ?? 0) > 0 ? 'warning' : 'success');
            selectionnes.value = [];
            await charger({ refreshRefs: true });
        }
        confirmState.value = null;
        detailOuvert.value = false;
    } catch (error) {
        showToast(apiMessage(error, "L'action a échoué."), 'error');
    } finally {
        traitement.value = false;
    }
}

async function executerAction(ordre: any, action: string): Promise<void> {
    menuOuvert.value = null;
    await selectionner(ordre);
    if (action === 'modifier') ouvrirEdition();
    else if (action === 'soumettre') await soumettreOrdre();
    else if (action === 'valider') demanderValidation(ordre);
    else if (action === 'receptionner') ouvrirReception();
    else if (action === 'payer') ouvrirPaiement();
    else if (action === 'cloturer') modal.value = 'cloture';
    else if (action === 'annuler') modal.value = 'annulation';
    else if (action === 'supprimer') demanderMasquage(ordre);
}

function ouvrirReception(): void {
    if (!ordreSelectionne.value) {
        return;
    }
    reception.entrepot_id = ordreSelectionne.value.entrepot_id ?? entrepots.value[0]?.id ?? '';
    reception.date_reception = new Date().toISOString().slice(0, 10);
    reception.numero_facture_fournisseur = '';
    reception.commentaire = '';
    reception.lignes = (ordreSelectionne.value.lignes ?? []).map((ligne: any) => {
        const multiplicateur = Number(ligne.multiplicateur || 1);
        const unite = ligne.unite || 'unité';
        const conditionnement = ligne.conditionnement || null;
        const baseUnite =
            ligne.type_saisie === 'pack' && multiplicateur > 1
                ? ligne.article?.sous_conditionnement_libelle ||
                  ligne.article?.sous_conditionnement_nom ||
                  ligne.article?.sous_conditionnement?.libelle ||
                  ligne.article?.sous_conditionnement?.conditionnement ||
                  'unité(s) de base'
                : unite;
        const quantiteRestanteCommande = Number(ligne.quantite_restante ?? 0);
        const peutSaisirBase = multiplicateur > 1;
        const restanteBaseBrute = quantiteRestanteCommande * multiplicateur;
        const restanteBase =
            Math.abs(restanteBaseBrute - Math.round(restanteBaseBrute)) < 0.01 ? Math.round(restanteBaseBrute) : Number(restanteBaseBrute.toFixed(3));
        return {
            ligne_id: ligne.id,
            article: ligne.article?.nom ?? ligne.designation,
            unite,
            conditionnement,
            type_saisie: ligne.type_saisie || 'piece',
            multiplicateur,
            base_unite: baseUnite,
            quantite_restante: quantiteRestanteCommande,
            quantite_restante_base: restanteBase,
            saisie_mode: peutSaisirBase ? 'base' : 'commande',
            quantite_recue: peutSaisirBase ? restanteBase : quantiteRestanteCommande,
            quantite_endommagee: 0,
        };
    });
    modal.value = 'reception';
}

function ouvrirPaiement(): void {
    if (!ordreSelectionne.value) {
        return;
    }
    paiement.montant = Number(ordreSelectionne.value.montant_restant ?? 0);
    paiement.caisse_id = caisses.value[0]?.id ?? '';
    paiement.type = 'solde';
    paiement.mode_paiement = 'espece';
    paiement.reference = '';
    paiement.date_paiement = new Date().toISOString().slice(0, 10);
    paiement.notes = '';
    modal.value = 'paiement';
}

function nouvelleLigneEdition(ligne: any = null): Record<string, any> {
    return {
        article_id: ligne?.article_id ?? '',
        designation: ligne?.designation ?? ligne?.article?.nom ?? '',
        recherche: ligne?.article?.nom ?? ligne?.designation ?? '',
        suggestions: [] as any[],
        quantite: Number(ligne?.quantite ?? 1),
        unite: ligne?.unite ?? 'piece',
        unite_label: ligne?.type_saisie === 'sous_pack' ? 'sous_conditionnement' : ligne?.type_saisie === 'pack' ? 'conditionnement' : 'piece',
        unites: [{ value: 'piece', label: ligne?.unite || 'Pièce', multiplicateur: 1, type_saisie: 'piece', nom: ligne?.unite || 'Pièce' }],
        type_saisie: ligne?.type_saisie ?? 'piece',
        multiplicateur: Number(ligne?.multiplicateur ?? 1),
        conditionnement: ligne?.conditionnement ?? null,
        prix_unitaire_ht: Number(ligne?.prix_unitaire_ht ?? 0),
        taux_tva: Number(ligne?.taux_tva ?? 0),
        stock_entrepot: null as number | null,
    };
}

function ouvrirEdition(): void {
    if (!ordreSelectionne.value) return;
    const o = ordreSelectionne.value;
    edition.fournisseur_id = o.fournisseur_id ?? '';
    edition.agence_id = o.agence_id ?? o.entrepot_id ?? '';
    edition.entrepot_id = o.entrepot_id ?? '';
    edition.caisse_id = o.caisse_id ?? '';
    edition.date_commande = String(o.date_commande ?? '').slice(0, 10);
    edition.date_livraison_prevue = String(o.date_livraison_prevue ?? '').slice(0, 10);
    edition.mode_reglement = o.mode_reglement ?? 'credit';
    edition.montant_avance = Number(o.montant_avance ?? 0);
    edition.commentaire = o.commentaire ?? '';
    edition.statut = o.statut === 'brouillon' ? 'brouillon' : 'en_attente_validation';
    edition.lignes = (o.lignes ?? []).map((l: any) => nouvelleLigneEdition(l));
    if (!edition.lignes.length) edition.lignes = [nouvelleLigneEdition()];
    modalEdition.value = true;
}

async function rechercherArticleEdition(ligne: Record<string, any>): Promise<void> {
    const query = String(ligne.recherche ?? '').trim();
    if (query.length < 2) {
        ligne.suggestions = [];
        return;
    }
    try {
        const response = await axiosInstance.get('/api/achats/articles/recherche', {
            params: { q: query, entrepot_id: edition.entrepot_id || undefined },
        });
        ligne.suggestions = response.data ?? [];
    } catch {
        ligne.suggestions = [];
    }
}

function choisirArticleEdition(ligne: Record<string, any>, article: Record<string, any>): void {
    ligne.article_id = article.id;
    ligne.designation = article.nom;
    ligne.recherche = article.nom;
    ligne.unites =
        Array.isArray(article.unites) && article.unites.length
            ? article.unites
            : [{ value: 'piece', label: article.unite || 'Pièce', multiplicateur: 1, type_saisie: 'piece', nom: article.unite || 'Pièce' }];
    const uniteDefaut = ligne.unites[0];
    ligne.unite = uniteDefaut?.nom || uniteDefaut?.label || article.unite || 'piece';
    ligne.unite_label = uniteDefaut?.value || 'piece';
    ligne.type_saisie = uniteDefaut?.type_saisie || 'piece';
    ligne.multiplicateur = Number(uniteDefaut?.multiplicateur || 1);
    ligne.conditionnement = uniteDefaut?.value === 'piece' ? null : uniteDefaut?.nom || uniteDefaut?.label;
    ligne.prix_unitaire_ht = Number(article.prix_achat ?? 0);
    ligne.stock_entrepot = article.stock_entrepot ?? null;
    ligne.suggestions = [];
}

function changerUniteEdition(ligne: Record<string, any>): void {
    const choix = (ligne.unites ?? []).find((u: any) => u.value === ligne.unite_label);
    if (!choix) return;
    ligne.unite = choix.nom || choix.label || 'piece';
    ligne.type_saisie = choix.type_saisie || 'piece';
    ligne.multiplicateur = Number(choix.multiplicateur || 1);
    ligne.conditionnement = choix.value === 'piece' ? null : choix.nom || choix.label;
}

function ajouterLigneEdition(): void {
    edition.lignes.push(nouvelleLigneEdition());
}
function retirerLigneEdition(index: number): void {
    if (edition.lignes.length === 1) {
        edition.lignes[0] = nouvelleLigneEdition();
        return;
    }
    edition.lignes.splice(index, 1);
}

async function enregistrerEdition(): Promise<void> {
    if (!ordreSelectionne.value) return;
    const lignes = edition.lignes
        .filter((l: any) => l.article_id !== '' && Number(l.quantite) > 0)
        .map((l: any) => ({
            article_id: Number(l.article_id),
            designation: l.designation || null,
            quantite: Number(l.quantite),
            unite: l.unite || 'piece',
            type_saisie: l.type_saisie || 'piece',
            multiplicateur: Number(l.multiplicateur || 1),
            conditionnement: l.conditionnement,
            prix_unitaire_ht: Number(l.prix_unitaire_ht),
            taux_tva: Number(l.taux_tva || 0),
        }));
    if (!edition.fournisseur_id || !edition.entrepot_id || !lignes.length) {
        showToast('Fournisseur, entrepôt et lignes sont obligatoires.', 'warning');
        return;
    }
    if (besoinCaisseEdition.value && !edition.caisse_id) {
        showToast('Sélectionnez la caisse à débiter.', 'warning');
        return;
    }
    traitement.value = true;
    try {
        await axiosInstance.put(`/api/achats/ordres/${ordreSelectionne.value.id}`, {
            fournisseur_id: Number(edition.fournisseur_id),
            agence_id: Number(edition.agence_id || edition.entrepot_id),
            entrepot_id: Number(edition.entrepot_id),
            caisse_id: besoinCaisseEdition.value && edition.caisse_id ? Number(edition.caisse_id) : null,
            date_commande: edition.date_commande,
            date_livraison_prevue: edition.date_livraison_prevue || null,
            mode_reglement: edition.mode_reglement,
            montant_avance: edition.mode_reglement === 'avance' ? Number(edition.montant_avance) : 0,
            commentaire: edition.commentaire || null,
            statut: edition.statut,
            lignes,
        });
        showToast('Ordre d’achat mis à jour.', 'success');
        modalEdition.value = false;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'La mise à jour a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

async function soumettreOrdre(): Promise<void> {
    if (!ordreSelectionne.value) return;
    traitement.value = true;
    try {
        await axiosInstance.post(`/api/achats/ordres/${ordreSelectionne.value.id}/soumettre`);
        showToast('Ordre d’achat soumis à validation.', 'success');
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'La soumission a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

function maxReception(ligne: any): number {
    return ligne.saisie_mode === 'base' ? Number(ligne.quantite_restante_base || 0) : Number(ligne.quantite_restante || 0);
}

function uniteSaisieReception(ligne: any): string {
    return ligne.saisie_mode === 'base' ? ligne.base_unite || 'unité' : ligne.unite || 'unité';
}

function changerModeSaisieReception(ligne: any): void {
    const mult = Number(ligne.multiplicateur || 1);
    if (mult <= 1) return;
    if (ligne.saisie_mode === 'base') {
        ligne.quantite_recue = Number((Number(ligne.quantite_recue || 0) * mult).toFixed(3));
        ligne.quantite_endommagee = Number((Number(ligne.quantite_endommagee || 0) * mult).toFixed(3));
    } else {
        ligne.quantite_recue = Number((Number(ligne.quantite_recue || 0) / mult).toFixed(6));
        ligne.quantite_endommagee = Number((Number(ligne.quantite_endommagee || 0) / mult).toFixed(6));
    }
}

function valeurReceptionEnUniteCommande(ligne: any, valeur: number): number {
    const mult = Number(ligne.multiplicateur || 1);
    if (ligne.saisie_mode === 'base' && mult > 0) {
        return Number((Number(valeur || 0) / mult).toFixed(6));
    }
    return Number(Number(valeur || 0).toFixed(6));
}

function demanderConfirmationReception(): void {
    if (!ordreSelectionne.value) {
        return;
    }

    const lignes = reception.lignes.map((ligne: any) => {
        const quantiteRecueSaisie = Number(ligne.quantite_recue || 0);
        const quantiteEndommageeSaisie = Number(ligne.quantite_endommagee || 0);
        return {
            ...ligne,
            quantite_recue_saisie: quantiteRecueSaisie,
            quantite_endommagee_saisie: quantiteEndommageeSaisie,
            quantite_recue_commande: valeurReceptionEnUniteCommande(ligne, quantiteRecueSaisie),
            quantite_endommagee_commande: valeurReceptionEnUniteCommande(ligne, quantiteEndommageeSaisie),
            max_saisie: maxReception(ligne),
            unite_saisie: uniteSaisieReception(ligne),
        };
    });
    const totalRecu = lignes.reduce((sum: number, l: any) => sum + l.quantite_recue_saisie, 0);
    const totalEndommage = lignes.reduce((sum: number, l: any) => sum + l.quantite_endommagee_saisie, 0);

    if (totalRecu + totalEndommage <= 0) {
        showToast('Saisissez au moins une quantité reçue ou endommagée.', 'warning');
        return;
    }

    const invalide = lignes.find((l: any) => l.quantite_recue_saisie + l.quantite_endommagee_saisie - Number(l.max_saisie || 0) > 0.0001);
    if (invalide) {
        showToast(
            `La quantité saisie dépasse le restant pour ${invalide.article} (${pdfNombre(invalide.max_saisie)} ${invalide.unite_saisie}).`,
            'warning',
        );
        return;
    }

    const entrepot = entrepots.value.find((e: any) => String(e.id) === String(reception.entrepot_id));
    const details = [`Ordre : ${ordreSelectionne.value.numero}`, `Entrepôt : ${entrepot?.libelle || '—'}`];
    lignes
        .filter((l: any) => l.quantite_recue_saisie > 0 || l.quantite_endommagee_saisie > 0)
        .forEach((l: any) => {
            details.push(`${l.article} : ${pdfNombre(l.quantite_recue_saisie)} ${l.unite_saisie} reçu(s)`);
            if (l.saisie_mode === 'base' && Number(l.multiplicateur) > 1) {
                details.push(`  ↳ soit ${pdfNombre(l.quantite_recue_commande)} ${l.unite}`);
            }
            if (l.quantite_endommagee_saisie > 0) {
                details.push(`${l.article} : ${pdfNombre(l.quantite_endommagee_saisie)} ${l.unite_saisie} endommagé(s)`);
            }
        });

    confirmState.value = {
        action: 'reception',
        ordre: ordreSelectionne.value,
        title: 'Confirmer la réception',
        message:
            'Enregistrer cette réception ? Le stock sera incrémenté uniquement pour les quantités reçues acceptées, converties automatiquement en unité de base.',
        details,
        confirmLabel: 'Enregistrer la réception',
        confirmClass: 'bg-indigo-600 hover:bg-indigo-700',
    };
}

async function enregistrerReception(): Promise<void> {
    if (!ordreSelectionne.value) {
        return;
    }
    traitement.value = true;
    try {
        const response = await axiosInstance.post(`/api/achats/ordres/${ordreSelectionne.value.id}/receptions`, {
            entrepot_id: reception.entrepot_id === '' ? null : Number(reception.entrepot_id),
            date_reception: reception.date_reception,
            numero_facture_fournisseur: reception.numero_facture_fournisseur || null,
            commentaire: reception.commentaire || null,
            lignes: reception.lignes.map((ligne: any) => ({
                ligne_id: ligne.ligne_id,
                quantite_recue: valeurReceptionEnUniteCommande(ligne, Number(ligne.quantite_recue || 0)),
                quantite_endommagee: valeurReceptionEnUniteCommande(ligne, Number(ligne.quantite_endommagee || 0)),
            })),
        });
        showToast(`Réception ${response.data.reception?.numero ?? ''} enregistrée. Bon d’entrée généré.`, 'success');
        modal.value = null;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'La réception a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

async function enregistrerPaiement(): Promise<void> {
    if (!ordreSelectionne.value) {
        return;
    }
    traitement.value = true;
    try {
        await axiosInstance.post(`/api/achats/ordres/${ordreSelectionne.value.id}/paiements`, {
            montant: Number(paiement.montant),
            caisse_id: Number(paiement.caisse_id),
            type: paiement.type,
            mode_paiement: paiement.mode_paiement,
            reference: paiement.reference || null,
            date_paiement: paiement.date_paiement,
            notes: paiement.notes || null,
        });
        showToast(`Paiement de ${formatMoney(paiement.montant)} enregistré et en attente de validation.`, 'success');
        modal.value = null;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'Le paiement a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

async function confirmerCloture(): Promise<void> {
    if (!ordreSelectionne.value) {
        return;
    }
    traitement.value = true;
    try {
        await axiosInstance.post(`/api/achats/ordres/${ordreSelectionne.value.id}/cloturer`);
        showToast('Reliquat clôturé et avoir fournisseur enregistré.', 'success');
        modal.value = null;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'La clôture du reliquat a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

async function confirmerAnnulation(motif: string): Promise<void> {
    if (!ordreSelectionne.value) {
        return;
    }
    traitement.value = true;
    try {
        await axiosInstance.post(`/api/achats/ordres/${ordreSelectionne.value.id}/annuler`, { motif });
        showToast('Ordre d’achat annulé.', 'warning');
        modal.value = null;
        ordreSelectionne.value = null;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'L’annulation a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

onMounted(charger);
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-slate-50 via-slate-50 to-indigo-50/40 text-slate-800">
        <AchatsToast :toast="toast" />

        <div class="mx-auto w-full max-w-[1600px] space-y-5 px-4 py-5 lg:px-6">
            <header class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-white shadow-sm">
                <div
                    class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-indigo-50 via-indigo-50/40 to-transparent"
                ></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white shadow-lg shadow-indigo-500/25 sm:flex"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"
                                />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-indigo-500 uppercase">Gestion commerciale · Achats</p>
                            <h1 class="mt-1 text-xl font-bold text-slate-900 lg:text-2xl">Gestion des achats</h1>
                            <p class="mt-1 max-w-3xl text-xs text-slate-500 lg:text-sm">
                                Consultez l’historique, validez les demandes, réceptionnez les marchandises, payez le fournisseur ou clôturez le
                                reliquat.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="consultationSeule"
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-600"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                            Consultation seule
                        </span>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-indigo-200 hover:text-indigo-600"
                            @click="charger({ refreshRefs: true })"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M16.023 9.348h4.992V4.356M4.977 14.652H-.015v4.992M20.49 8.25A8.25 8.25 0 0 0 6.34 5.34M3.51 15.75a8.25 8.25 0 0 0 14.15 2.91"
                                />
                            </svg>
                            Actualiser
                        </button>
                    </div>
                </div>
            </header>

            <section class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                <article class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-slate-300 to-slate-400"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Brouillons / rejetés</p>
                    <p class="mt-1 text-2xl font-bold text-slate-700">{{ stats.brouillons ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">à compléter ou corriger</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-amber-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">En attente validation</p>
                    <p class="mt-1 text-2xl font-bold text-amber-600">{{ stats.en_attente ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">à traiter</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-sky-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-400 to-indigo-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Validés / en réception</p>
                    <p class="mt-1 text-2xl font-bold text-sky-700">{{ stats.valides ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">ordres en cours</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-emerald-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-400 to-teal-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Montant payé</p>
                    <p class="mt-1 text-xl font-bold text-emerald-700">{{ formatMoney(stats.montant_paye) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">cumul fournisseurs</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-rose-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-400 to-pink-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Dette fournisseurs</p>
                    <p class="mt-1 text-xl font-bold text-rose-600">{{ formatMoney(stats.dette_fournisseurs) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">reste à régler</p>
                </article>
            </section>

            <main class="space-y-4">
                <div v-if="initialLoading" class="animate-pulse space-y-3">
                    <div class="h-20 rounded-2xl bg-slate-200"></div>
                    <div class="h-64 rounded-2xl bg-slate-200"></div>
                </div>

                <div v-else class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-slate-100 p-4 xl:flex-row xl:items-center xl:justify-between">
                        <div class="flex flex-wrap items-center gap-3">
                            <div v-if="peutValider" class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                    :class="
                                        onglet === 'a_valider'
                                            ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-sm'
                                            : 'text-slate-600 hover:text-slate-900'
                                    "
                                    @click="changerOnglet('a_valider')"
                                >
                                    À valider
                                    <span
                                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                                        :class="onglet === 'a_valider' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ stats.en_attente ?? 0 }}
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                    :class="onglet === 'tous' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                    @click="changerOnglet('tous')"
                                >
                                    Tous les achats
                                </button>
                            </div>
                            <p class="text-xs text-slate-400">
                                <span class="font-semibold text-slate-600">{{ ordresFiltres.length }}</span> ordre(s) affiché(s)
                            </p>
                        </div>
                        <p v-if="loading" class="inline-flex items-center gap-2 text-xs text-slate-400">
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-indigo-400"></span>
                            Actualisation…
                        </p>
                    </div>

                    <div v-if="selectionnes.length" class="flex flex-wrap items-center gap-2 border-b border-indigo-100 bg-indigo-50/60 px-4 py-3">
                        <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                            {{ selectionnes.length }} sélectionné(s)
                        </span>
                        <button
                            v-if="peutValider"
                            class="rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50 disabled:opacity-50"
                            :disabled="traitement"
                            @click="actionLot('valider')"
                        >
                            Valider
                        </button>
                        <button
                            v-if="peutAgir"
                            class="rounded-xl border border-amber-200 bg-white px-3 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-50 disabled:opacity-50"
                            :disabled="traitement"
                            @click="actionLot('annuler')"
                        >
                            Annuler
                        </button>
                        <button
                            v-if="peutAgir"
                            class="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50"
                            :disabled="traitement"
                            @click="actionLot('supprimer')"
                        >
                            Supprimer
                        </button>
                        <button
                            class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
                            :disabled="traitement"
                            @click="actionLot('exporter')"
                        >
                            Exporter PDF
                        </button>
                        <button
                            class="ml-auto rounded-xl px-3 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-white hover:text-slate-700"
                            @click="selectionnes = []"
                        >
                            Désélectionner
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-3 border-b border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Numéro</label>
                            <input
                                v-model="filtresForm.numero"
                                type="text"
                                placeholder="Rechercher un numéro..."
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @input="declencherFiltre"
                            />
                        </div>
                        <div class="relative">
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Fournisseur</label>
                            <input
                                v-model="rechercheFournisseur"
                                type="text"
                                placeholder="Nom fournisseur..."
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @focus="afficherFournisseurs"
                                @input="filtrerFournisseurs"
                                @blur="() => setTimeout(() => (afficherSuggestionsFournisseur = false), 150)"
                            />
                            <div
                                v-if="afficherSuggestionsFournisseur && suggestionsFournisseur.length"
                                class="absolute z-30 mt-1 max-h-48 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg"
                            >
                                <button
                                    v-for="f in suggestionsFournisseur"
                                    :key="f.id"
                                    type="button"
                                    class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                    @mousedown.prevent="choisirFournisseurFiltre(f)"
                                >
                                    {{ f.nom }}
                                </button>
                            </div>
                        </div>
                        <div class="relative">
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Agence / entrepôt</label>
                            <input
                                v-model="rechercheAgence"
                                type="text"
                                placeholder="Nom agence..."
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @focus="afficherAgences"
                                @input="filtrerAgences"
                                @blur="() => setTimeout(() => (afficherSuggestionsAgence = false), 150)"
                            />
                            <div
                                v-if="afficherSuggestionsAgence && suggestionsAgence.length"
                                class="absolute z-30 mt-1 max-h-48 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg"
                            >
                                <button
                                    v-for="a in suggestionsAgence"
                                    :key="a.id"
                                    type="button"
                                    class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                    @mousedown.prevent="choisirAgenceFiltre(a)"
                                >
                                    {{ a.libelle }}
                                </button>
                            </div>
                        </div>
                        <div class="relative">
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Créé par</label>
                            <input
                                v-model="rechercheCreateur"
                                type="text"
                                placeholder="Nom utilisateur..."
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @focus="afficherCreateurs"
                                @input="filtrerCreateurs"
                                @blur="() => setTimeout(() => (afficherSuggestionsCreateur = false), 150)"
                            />
                            <div
                                v-if="afficherSuggestionsCreateur && suggestionsCreateur.length"
                                class="absolute z-30 mt-1 max-h-48 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-lg"
                            >
                                <button
                                    v-for="u in suggestionsCreateur"
                                    :key="u.id"
                                    type="button"
                                    class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                    @mousedown.prevent="choisirCreateurFiltre(u)"
                                >
                                    {{ u.name }}
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Article</label>
                            <input
                                v-model="filtresForm.article"
                                type="text"
                                placeholder="Nom ou code article..."
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @input="declencherFiltre"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Statut</label>
                            <select
                                v-model="filtresForm.statut"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @change="
                                    synchroniserOnglet();
                                    charger();
                                "
                            >
                                <option value="">Tous (hors supprimés)</option>
                                <option value="brouillon">Brouillon</option>
                                <option value="en_attente_validation">En attente de validation</option>
                                <option value="valide">Validé</option>
                                <option value="rejete">Rejeté</option>
                                <option value="partiellement_recu">Partiellement reçu</option>
                                <option value="recu">Reçu</option>
                                <option value="cloture">Clôturé</option>
                                <option value="annule">Annulé</option>
                                <option value="supprime">Supprimé</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Date début</label>
                            <input
                                v-model="filtresForm.date_debut"
                                type="date"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @change="charger"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Date fin</label>
                            <input
                                v-model="filtresForm.date_fin"
                                type="date"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @change="charger"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Montant min</label>
                            <input
                                v-model="filtresForm.montant_min"
                                type="number"
                                min="0"
                                placeholder="0"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @input="declencherFiltre"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Montant max</label>
                            <input
                                v-model="filtresForm.montant_max"
                                type="number"
                                min="0"
                                placeholder="0"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                @input="declencherFiltre"
                            />
                        </div>
                        <div class="flex items-end">
                            <button
                                type="button"
                                class="rounded-xl border border-slate-200 px-4 py-2 text-sm text-slate-700 hover:bg-white"
                                @click="reinitialiserFiltres"
                            >
                                Réinitialiser
                            </button>
                        </div>
                    </div>

                    <div v-if="!ordresFiltres.length" class="flex flex-col items-center gap-3 p-10 text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                                />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Aucun ordre trouvé</p>
                            <p class="mt-1 max-w-md text-xs text-slate-500">
                                Aucun achat ne correspond à ces critères. Ajustez les filtres ou réinitialisez la recherche.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-indigo-200 hover:text-indigo-600"
                            @click="reinitialiserFiltres"
                        >
                            Réinitialiser les filtres
                        </button>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="sticky top-0 z-10 bg-slate-50/95 backdrop-blur">
                                <tr class="text-left text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">
                                    <th v-if="peutSelectionner" class="w-10 px-4 py-3">
                                        <input type="checkbox" class="rounded border-slate-300" :checked="toutSelectionne" @change="basculerTout" />
                                    </th>
                                    <th class="px-4 py-3">N° ordre</th>
                                    <th class="px-4 py-3">Fournisseur</th>
                                    <th class="px-4 py-3">Date</th>
                                    <th class="px-4 py-3">Échéance</th>
                                    <th class="px-4 py-3">Statut</th>
                                    <th class="px-4 py-3 text-right">Total TTC</th>
                                    <th class="px-4 py-3 text-right">Reste</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="ordre in ordresFiltres"
                                    :key="ordre.id"
                                    class="transition-colors hover:bg-indigo-50/40"
                                    :class="selectionnes.includes(ordre.id) ? 'bg-indigo-50/70' : ''"
                                >
                                    <td v-if="peutSelectionner" class="px-4 py-3" @click.stop>
                                        <input
                                            type="checkbox"
                                            class="rounded border-slate-300"
                                            :checked="selectionnes.includes(ordre.id)"
                                            @change="basculerSelection(ordre.id)"
                                        />
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ ordre.numero }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ ordre.fournisseur?.nom }}</td>
                                    <td class="px-4 py-3 text-xs whitespace-nowrap text-slate-500">{{ formatDate(ordre.date_commande) }}</td>
                                    <td class="px-4 py-3 text-xs whitespace-nowrap text-slate-500">{{ formatDate(ordre.date_echeance) }}</td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-semibold whitespace-nowrap"
                                            :class="ordre.masque ? 'bg-slate-200 text-slate-700' : statutClasse(ordre.statut)"
                                        >
                                            <span class="h-1 w-1 rounded-full bg-current opacity-70"></span>
                                            {{ ordre.masque ? 'Supprimé' : statutLabel(ordre.statut) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium whitespace-nowrap">{{ formatMoney(ordre.total_ttc) }}</td>
                                    <td
                                        class="px-4 py-3 text-right font-semibold whitespace-nowrap"
                                        :class="Number(ordre.montant_restant) > 0 ? 'text-rose-600' : 'text-emerald-600'"
                                    >
                                        {{ formatMoney(ordre.montant_restant) }}
                                    </td>
                                    <td class="px-4 py-3 text-right" @click.stop>
                                        <div class="inline-block text-left">
                                            <button
                                                type="button"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-indigo-200 hover:text-indigo-600"
                                                @click="toggleMenu($event, ordre.id)"
                                            >
                                                ⋯
                                            </button>
                                            <Teleport to="body">
                                                <div
                                                    v-if="menuOuvert?.id === ordre.id"
                                                    class="fixed inset-0 z-[1190]"
                                                    @click="menuOuvert = null"
                                                ></div>
                                                <div
                                                    v-if="menuOuvert?.id === ordre.id"
                                                    class="fixed z-[1200] w-52 rounded-xl border border-slate-200 bg-white py-1 shadow-xl"
                                                    :style="{ top: menuOuvert.top + 'px', left: menuOuvert.left + 'px' }"
                                                >
                                                    <button
                                                        class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                        @click="ouvrirDetail(ordre)"
                                                    >
                                                        Voir le détail
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'modifier')"
                                                        class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                        @click="executerAction(ordre, 'modifier')"
                                                    >
                                                        Modifier
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'soumettre')"
                                                        class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                        @click="executerAction(ordre, 'soumettre')"
                                                    >
                                                        Soumettre à validation
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'valider')"
                                                        class="block w-full px-3 py-2 text-left text-xs text-emerald-700 hover:bg-emerald-50"
                                                        @click="executerAction(ordre, 'valider')"
                                                    >
                                                        Valider
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'receptionner')"
                                                        class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                        @click="executerAction(ordre, 'receptionner')"
                                                    >
                                                        Réceptionner
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'payer')"
                                                        class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                        @click="executerAction(ordre, 'payer')"
                                                    >
                                                        Enregistrer un paiement
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'cloner')"
                                                        class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                        @click="clonerOrdre(ordre)"
                                                    >
                                                        Cloner
                                                    </button>
                                                    <button
                                                        class="block w-full px-3 py-2 text-left text-xs hover:bg-slate-50"
                                                        @click="exporterOrdre(ordre)"
                                                    >
                                                        Exporter PDF
                                                    </button>
                                                    <div class="my-1 border-t border-slate-100"></div>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'cloturer')"
                                                        class="block w-full px-3 py-2 text-left text-xs text-amber-700 hover:bg-amber-50"
                                                        @click="executerAction(ordre, 'cloturer')"
                                                    >
                                                        Clôturer le reliquat
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'annuler')"
                                                        class="block w-full px-3 py-2 text-left text-xs text-rose-600 hover:bg-rose-50"
                                                        @click="executerAction(ordre, 'annuler')"
                                                    >
                                                        Annuler
                                                    </button>
                                                    <button
                                                        v-if="actionDisponible(ordre, 'supprimer')"
                                                        class="block w-full px-3 py-2 text-left text-xs text-rose-700 hover:bg-rose-50"
                                                        @click="executerAction(ordre, 'supprimer')"
                                                    >
                                                        Supprimer de la liste
                                                    </button>
                                                </div>
                                            </Teleport>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>

        <div
            v-if="detailOuvert && ordreSelectionne"
            class="fixed inset-0 z-[80] flex items-start justify-center overflow-auto bg-slate-950/50 p-4 backdrop-blur-sm"
        >
            <div class="my-8 w-full max-w-6xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/60">
                <div
                    class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-indigo-50/50 p-6"
                >
                    <div>
                        <p class="text-xs text-slate-500">Détail de l’ordre</p>
                        <h3 class="text-lg font-semibold text-slate-800">{{ ordreSelectionne.numero }}</h3>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-if="actionDisponible(ordreSelectionne, 'modifier')"
                            class="rounded-xl border border-indigo-200 px-3 py-2 text-xs font-medium text-indigo-700 hover:bg-indigo-50"
                            @click="
                                detailOuvert = false;
                                ouvrirEdition();
                            "
                        >
                            Modifier
                        </button>
                        <button
                            v-if="actionDisponible(ordreSelectionne, 'soumettre')"
                            class="rounded-xl bg-sky-600 px-3 py-2 text-xs font-medium text-white hover:bg-sky-700"
                            :disabled="traitement"
                            @click="
                                soumettreOrdre().then(() => {
                                    detailOuvert = false;
                                })
                            "
                        >
                            Soumettre
                        </button>
                        <button
                            v-if="actionDisponible(ordreSelectionne, 'valider')"
                            class="rounded-xl bg-emerald-600 px-3 py-2 text-xs font-medium text-white hover:bg-emerald-700"
                            :disabled="traitement"
                            @click="
                                validerOrdreDirect(ordreSelectionne).then(() => {
                                    detailOuvert = false;
                                })
                            "
                        >
                            Valider
                        </button>
                        <button
                            v-if="actionDisponible(ordreSelectionne, 'receptionner')"
                            class="rounded-xl bg-indigo-600 px-3 py-2 text-xs font-medium text-white hover:bg-indigo-700"
                            @click="
                                detailOuvert = false;
                                ouvrirReception();
                            "
                        >
                            Réceptionner
                        </button>

                        <button
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            @click="exporterOrdre(ordreSelectionne)"
                        >
                            Exporter PDF
                        </button>
                        <button
                            v-if="actionDisponible(ordreSelectionne, 'annuler')"
                            class="rounded-xl border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50"
                            @click="
                                detailOuvert = false;
                                modal = 'annulation';
                            "
                        >
                            Annuler
                        </button>
                        <button
                            v-if="actionDisponible(ordreSelectionne, 'supprimer')"
                            class="rounded-xl border border-rose-300 px-3 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50"
                            :disabled="traitement"
                            @click="
                                masquerOrdre(ordreSelectionne).then(() => {
                                    detailOuvert = false;
                                })
                            "
                        >
                            Supprimer
                        </button>
                        <button class="rounded-xl border px-3 py-2 text-xs hover:bg-slate-50" @click="detailOuvert = false">Fermer</button>
                    </div>
                </div>
                <div class="p-5 lg:p-6">
                    <AchatsDetail :ordre="ordreSelectionne" />
                </div>
            </div>
        </div>

        <div
            v-if="modal === 'reception'"
            class="fixed inset-0 z-[80] flex items-start justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm sm:p-6"
        >
            <div class="my-6 w-full max-w-6xl overflow-hidden rounded-3xl bg-slate-50 shadow-2xl ring-1 ring-slate-200/70">
                <div class="relative overflow-hidden bg-gradient-to-r from-slate-900 via-indigo-950 to-indigo-800 px-6 py-6 text-white">
                    <div class="pointer-events-none absolute -top-10 -right-10 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="pointer-events-none absolute -bottom-8 left-24 h-32 w-32 rounded-full bg-indigo-400/20 blur-2xl"></div>
                    <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex items-start gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/20">
                                <svg class="h-6 w-6 text-indigo-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"
                                    />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold tracking-[0.18em] text-indigo-200 uppercase">Réception fournisseur</p>
                                <h3 class="mt-1 text-2xl font-semibold tracking-tight text-white">Bon d’entrée de réception</h3>
                                <p class="mt-2 max-w-2xl text-sm text-indigo-100/90">
                                    Contrôlez les quantités reçues. Le stock sera incrémenté uniquement pour les quantités acceptées.
                                </p>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm">
                            <p class="text-[11px] font-medium tracking-wide text-indigo-200 uppercase">Ordre d’achat</p>
                            <p class="mt-1 text-sm font-semibold text-white">{{ ordreSelectionne?.numero || '—' }}</p>
                            <p class="mt-1 text-xs text-indigo-100/80">{{ ordreSelectionne?.fournisseur?.nom || 'Fournisseur' }}</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-5 p-5 sm:p-6">
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M8.25 6.75h7.5m-7.5 3h7.5m-7.5 3h3m-6.75 6h13.5A2.25 2.25 0 0 0 20.25 16.5V6.75A2.25 2.25 0 0 0 18 4.5H6A2.25 2.25 0 0 0 3.75 6.75v9.75A2.25 2.25 0 0 0 6 18.75Z"
                                    />
                                </svg>
                            </span>
                            <div>
                                <h4 class="text-sm font-semibold text-slate-800">Informations de réception</h4>
                                <p class="text-xs text-slate-500">Entrepôt, date et référence fournisseur.</p>
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Entrepôt <span class="text-rose-500">*</span></label>
                                <select
                                    v-model="reception.entrepot_id"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm shadow-sm transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                                >
                                    <option v-for="agence in entrepots" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600"
                                    >Date de réception <span class="text-rose-500">*</span></label
                                >
                                <input
                                    v-model="reception.date_reception"
                                    type="date"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm shadow-sm transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                                />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Facture fournisseur</label>
                                <input
                                    v-model="reception.numero_facture_fournisseur"
                                    type="text"
                                    placeholder="N° facture (optionnel)"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                                />
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.8"
                                            d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"
                                        />
                                    </svg>
                                </span>
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-800">Articles à réceptionner</h4>
                                    <p class="text-xs text-slate-500">Saisissez les quantités réellement reçues ou endommagées.</p>
                                </div>
                            </div>
                            <span
                                class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200"
                            >
                                {{ reception.lignes.length }} ligne(s)
                            </span>
                        </div>

                        <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200">
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead>
                                        <tr class="bg-slate-50/90 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                            <th class="px-4 py-3">Article</th>
                                            <th class="px-4 py-3 text-right">Restant à recevoir</th>
                                            <th class="px-4 py-3 text-right">Quantité reçue</th>
                                            <th class="px-4 py-3 text-right">Endommagé</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="ligne in reception.lignes" :key="ligne.ligne_id" class="align-top transition hover:bg-slate-50/60">
                                            <td class="px-4 py-4">
                                                <div class="flex items-start gap-3">
                                                    <span
                                                        class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="1.8"
                                                                d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"
                                                            />
                                                        </svg>
                                                    </span>
                                                    <div>
                                                        <p class="font-semibold text-slate-800">{{ ligne.article }}</p>
                                                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                            <span
                                                                class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600"
                                                            >
                                                                Commandé en {{ ligne.unite }}
                                                            </span>
                                                            <span
                                                                v-if="ligne.multiplicateur > 1"
                                                                class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700 ring-1 ring-indigo-100"
                                                            >
                                                                1 {{ ligne.unite }} = {{ pdfNombre(ligne.multiplicateur) }} {{ ligne.base_unite }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-4 text-right">
                                                <p class="text-base font-semibold text-slate-800">
                                                    {{ pdfNombre(ligne.quantite_restante_base ?? ligne.quantite_restante) }}
                                                </p>
                                                <p class="text-xs font-medium text-slate-500">{{ ligne.base_unite || ligne.unite }}</p>
                                                <p v-if="ligne.multiplicateur > 1" class="mt-1 text-[11px] text-slate-400">
                                                    soit {{ pdfNombre(ligne.quantite_restante) }} {{ ligne.unite }}
                                                </p>
                                            </td>
                                            <td class="px-4 py-4">
                                                <div class="ml-auto max-w-[220px]">
                                                    <div v-if="ligne.multiplicateur > 1" class="mb-2">
                                                        <select
                                                            v-model="ligne.saisie_mode"
                                                            class="w-full rounded-lg border-slate-200 bg-slate-50 py-1.5 text-xs font-medium text-slate-700 shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                                            @change="changerModeSaisieReception(ligne)"
                                                        >
                                                            <option value="base">Saisir en {{ ligne.base_unite }}</option>
                                                            <option value="commande">Saisir en {{ ligne.unite }}</option>
                                                        </select>
                                                    </div>
                                                    <div class="relative">
                                                        <input
                                                            v-model.number="ligne.quantite_recue"
                                                            type="number"
                                                            min="0"
                                                            :max="maxReception(ligne)"
                                                            step="0.001"
                                                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 pr-16 pl-3 text-right text-sm font-medium text-slate-800 shadow-sm transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                                        />
                                                        <span
                                                            class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400"
                                                        >
                                                            {{ uniteSaisieReception(ligne) }}
                                                        </span>
                                                    </div>
                                                    <p
                                                        v-if="ligne.multiplicateur > 1 && Number(ligne.quantite_recue) > 0"
                                                        class="mt-2 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-right text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-100"
                                                    >
                                                        <span v-if="ligne.saisie_mode === 'base'">
                                                            = {{ pdfNombre(valeurReceptionEnUniteCommande(ligne, Number(ligne.quantite_recue))) }}
                                                            {{ ligne.unite }}
                                                        </span>
                                                        <span v-else>
                                                            = {{ pdfNombre(Number(ligne.quantite_recue) * ligne.multiplicateur) }}
                                                            {{ ligne.base_unite }}
                                                        </span>
                                                    </p>
                                                </div>
                                            </td>
                                            <td class="px-4 py-4">
                                                <div class="ml-auto max-w-[190px]">
                                                    <div class="relative">
                                                        <input
                                                            v-model.number="ligne.quantite_endommagee"
                                                            type="number"
                                                            min="0"
                                                            :max="maxReception(ligne)"
                                                            step="0.001"
                                                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 pr-16 pl-3 text-right text-sm font-medium text-slate-800 shadow-sm transition focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"
                                                        />
                                                        <span
                                                            class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400"
                                                        >
                                                            {{ uniteSaisieReception(ligne) }}
                                                        </span>
                                                    </div>
                                                    <p
                                                        v-if="Number(ligne.quantite_endommagee) > 0"
                                                        class="mt-2 text-right text-[11px] font-medium text-rose-600"
                                                    >
                                                        Sera comptabilisé comme dommage
                                                    </p>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mt-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 px-4 py-3">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"
                                    />
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-medium text-amber-900">Conseil de saisie</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-amber-800">
                                    Pour les articles conditionnés, saisissez de préférence en unité de base (ex. bouteilles) pour éviter les
                                    décimales. Le stock sera converti automatiquement.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Commentaire</label>
                        <textarea
                            v-model="reception.commentaire"
                            rows="3"
                            placeholder="Remarque sur la livraison, écart, état des colis..."
                            class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        ></textarea>
                    </section>
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-xs text-slate-500">
                        <span class="font-medium text-slate-700">{{ reception.lignes.length }}</span> article(s) dans cette réception
                    </p>
                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:opacity-60"
                            :disabled="traitement"
                            @click="modal = null"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-500/20 disabled:opacity-60"
                            :disabled="traitement"
                            @click="demanderConfirmationReception"
                        >
                            <svg v-if="!traitement" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"
                                />
                            </svg>
                            <svg v-else class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            {{ traitement ? 'Enregistrement...' : 'Enregistrer la réception' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="modal === 'paiement'" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200/60">
                <h3 class="text-lg font-semibold text-slate-800">Payer le fournisseur</h3>
                <p v-if="ordreSelectionne" class="mt-1 text-sm text-slate-500">
                    Reste à payer : <span class="font-semibold text-slate-800">{{ formatMoney(ordreSelectionne.montant_restant) }}</span>
                </p>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Montant *</label>
                        <input
                            v-model.number="paiement.montant"
                            type="number"
                            min="1"
                            step="1"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Caisse *</label>
                        <select v-model="paiement.caisse_id" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                {{ caisse.nom_caisse }} — {{ formatMoney(caisse.solde) }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Mode de paiement</label>
                        <select v-model="paiement.mode_paiement" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option v-for="(label, value) in MODES_PAIEMENT" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Date</label>
                        <input v-model="paiement.date_paiement" type="date" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Référence</label>
                        <input v-model="paiement.reference" type="text" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50" :disabled="traitement" @click="modal = null">
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
                        :disabled="traitement || !paiement.caisse_id"
                        @click="enregistrerPaiement"
                    >
                        {{ traitement ? 'Traitement...' : 'Enregistrer le paiement' }}
                    </button>
                </div>
            </div>
        </div>

        <AchatsConfirmModal
            :show="modal === 'cloture'"
            title="Clôturer le reliquat"
            message="Les quantités non reçues seront annulées et un avoir fournisseur sera enregistré."
            :details="ordreSelectionne ? [`Ordre : ${ordreSelectionne.numero}`, `Fournisseur : ${ordreSelectionne.fournisseur?.nom}`] : []"
            confirm-label="Clôturer"
            confirm-class="bg-amber-600 hover:bg-amber-700"
            :processing="traitement"
            @cancel="modal = null"
            @confirm="confirmerCloture"
        />

        <AchatsConfirmModal
            :show="modal === 'annulation'"
            title="Annuler l’ordre d’achat"
            message="L’annulation est définitive et ne sera possible que sans réception ni paiement."
            :require-motif="true"
            motif-label="Motif d’annulation"
            confirm-label="Annuler l’ordre"
            confirm-class="bg-rose-600 hover:bg-rose-700"
            :processing="traitement"
            @cancel="modal = null"
            @confirm="confirmerAnnulation"
        />

        <AchatsConfirmModal
            :show="!!confirmState"
            :title="confirmState?.title || ''"
            :message="confirmState?.message || ''"
            :details="confirmState?.details || []"
            :confirm-label="confirmState?.confirmLabel || 'Confirmer'"
            :confirm-class="confirmState?.confirmClass || 'bg-indigo-600 hover:bg-indigo-700'"
            :processing="traitement"
            :require-motif="!!confirmState?.requireMotif"
            :motif-label="confirmState?.motifLabel || 'Motif'"
            @cancel="confirmState = null"
            @confirm="executerConfirmation"
        />

        <div v-if="modalEdition" class="fixed inset-0 z-[80] flex items-start justify-center overflow-auto bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="my-8 w-full max-w-5xl rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200/60">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">Modifier l’ordre d’achat</h3>
                        <p class="mt-1 text-sm text-slate-500">Les brouillons et ordres rejetés peuvent être corrigés puis soumis à nouveau.</p>
                    </div>
                    <button class="rounded-lg border px-3 py-1 text-sm hover:bg-slate-50" @click="modalEdition = false">Fermer</button>
                </div>
                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Fournisseur *</label>
                        <select v-model="edition.fournisseur_id" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option value="">Sélectionner</option>
                            <option v-for="f in fournisseurs" :key="f.id" :value="f.id">{{ f.nom }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Entrepôt *</label>
                        <select v-model="edition.entrepot_id" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option value="">Sélectionner</option>
                            <option v-for="a in entrepots" :key="a.id" :value="a.id">{{ a.libelle }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Date commande</label>
                        <input v-model="edition.date_commande" type="date" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Livraison prévue</label>
                        <input v-model="edition.date_livraison_prevue" type="date" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Mode de règlement</label>
                        <select v-model="edition.mode_reglement" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option v-for="(label, value) in MODES_REGLEMENT" :key="value" :value="value">{{ label }}</option>
                        </select>
                    </div>
                    <div v-if="besoinCaisseEdition">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Caisse à débiter *</label>
                        <select v-model="edition.caisse_id" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option value="">Sélectionner</option>
                            <option v-for="c in caisses" :key="c.id" :value="c.id">{{ c.nom_caisse }} — {{ formatMoney(c.solde) }}</option>
                        </select>
                    </div>
                    <div v-if="edition.mode_reglement === 'avance'">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Montant avance *</label>
                        <input
                            v-model.number="edition.montant_avance"
                            type="number"
                            min="0"
                            step="1"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Statut après enregistrement</label>
                        <select v-model="edition.statut" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option value="en_attente_validation">Soumettre à validation</option>
                            <option value="brouillon">Brouillon</option>
                        </select>
                    </div>
                </div>

                <div class="mt-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-semibold text-slate-800">Lignes</h4>
                        <button type="button" class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-medium text-white" @click="ajouterLigneEdition">
                            + Ajouter
                        </button>
                    </div>
                    <div v-for="(ligne, index) in edition.lignes" :key="index" class="rounded-2xl border border-slate-200 p-3">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div class="relative md:col-span-5">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Article</label>
                                <input
                                    v-model="ligne.recherche"
                                    type="text"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                    @input="rechercherArticleEdition(ligne)"
                                />
                                <div
                                    v-if="ligne.suggestions.length"
                                    class="absolute z-30 mt-1 max-h-48 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                >
                                    <button
                                        v-for="article in ligne.suggestions"
                                        :key="article.id"
                                        type="button"
                                        class="flex w-full justify-between px-3 py-2 text-left text-sm hover:bg-indigo-50"
                                        @click="choisirArticleEdition(ligne, article)"
                                    >
                                        <span>{{ article.nom }}</span
                                        ><span class="text-xs text-slate-500">{{ article.unite }}</span>
                                    </button>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Qté</label
                                ><input
                                    v-model.number="ligne.quantite"
                                    type="number"
                                    min="0.001"
                                    step="0.001"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                />
                                <p v-if="ligne.stock_entrepot !== null" class="mt-1 text-[11px] text-slate-500">
                                    Stock entrepôt : {{ Number(ligne.stock_entrepot).toLocaleString('fr-FR') }}
                                </p>
                            </div>
                            <div class="md:col-span-1">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Unité</label>
                                <select
                                    v-model="ligne.unite_label"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                    @change="changerUniteEdition(ligne)"
                                >
                                    <option v-for="u in ligne.unites || []" :key="u.value" :value="u.value">{{ u.label }}</option>
                                </select>
                            </div>
                            <div class="md:col-span-1">
                                <label class="mb-1 block text-xs font-medium text-slate-600">PU HT</label
                                ><input
                                    v-model.number="ligne.prix_unitaire_ht"
                                    type="number"
                                    min="0"
                                    step="1"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                />
                            </div>
                            <div class="md:col-span-1">
                                <label class="mb-1 block text-xs font-medium text-slate-600">TVA %</label
                                ><input
                                    v-model.number="ligne.taux_tva"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                                />
                            </div>
                            <div class="flex items-end justify-between gap-2 md:col-span-2">
                                <p class="text-xs text-slate-500">
                                    TTC
                                    {{
                                        formatMoney(
                                            Number(ligne.quantite || 0) *
                                                Number(ligne.prix_unitaire_ht || 0) *
                                                (1 + Number(ligne.taux_tva || 0) / 100),
                                        )
                                    }}
                                </p>
                                <button type="button" class="text-xs font-medium text-rose-600" @click="retirerLigneEdition(index)">Retirer</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Commentaire</label>
                    <textarea v-model="edition.commentaire" rows="2" class="w-full rounded-xl border-slate-200 text-sm shadow-sm"></textarea>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <p class="text-sm text-slate-500">
                        Total TTC estimé : <span class="font-semibold text-slate-800">{{ formatMoney(totalEdition) }}</span>
                    </p>
                    <div class="flex gap-2">
                        <button type="button" class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50" @click="modalEdition = false">
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-60"
                            :disabled="traitement"
                            @click="enregistrerEdition"
                        >
                            {{ traitement ? 'Enregistrement...' : 'Enregistrer' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
