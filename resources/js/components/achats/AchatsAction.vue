<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import jsPDF from 'jspdf';
import autoTable from 'jspdf-autotable';
import { computed, onMounted, reactive, ref } from 'vue';
import AchatsConfirmModal from './AchatsConfirmModal.vue';
import AchatsDetail from './AchatsDetail.vue';
import AchatsToast from './AchatsToast.vue';
import { MODES_PAIEMENT, MODES_REGLEMENT, useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney, formatDate, statutLabel, statutClasse } = useAchats();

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
    action: 'valider' | 'masquer' | 'bulk-valider' | 'bulk-annuler' | 'bulk-supprimer';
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
    charger();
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
            `${Number(l.quantite || 0).toLocaleString('fr-FR')} ${l.unite || ''}`,
            Number(l.prix_unitaire_ht || 0).toLocaleString('fr-FR'),
            `${Number(l.taux_tva || 0).toLocaleString('fr-FR')}%`,
            Number(l.montant_ttc || 0).toLocaleString('fr-FR'),
        ]);
        autoTable(doc, {
            startY: 48,
            head: [['Article', 'Qté', 'PU HT', 'TVA', 'Total TTC']],
            body: rows.length ? rows : [['Aucune ligne', '', '', '', '']],
            styles: { fontSize: 9 },
            headStyles: { fillColor: [30, 41, 59] },
        });
        const y = (doc as any).lastAutoTable?.finalY ? (doc as any).lastAutoTable.finalY + 10 : 60;
        doc.text(`Total HT : ${Number(o.total_ht || 0).toLocaleString('fr-FR')} FCFA`, 130, y);
        doc.text(`TVA : ${Number(o.total_tva || 0).toLocaleString('fr-FR')} FCFA`, 130, y + 6);
        doc.text(`Total TTC : ${Number(o.total_ttc || 0).toLocaleString('fr-FR')} FCFA`, 130, y + 12);
        doc.text(`Reste à payer : ${Number(o.montant_restant || 0).toLocaleString('fr-FR')} FCFA`, 130, y + 18);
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
        `${Number(l.quantite || 0).toLocaleString('fr-FR')} ${l.unite || ''}`,
        Number(l.prix_unitaire_ht || 0).toLocaleString('fr-FR'),
        `${Number(l.taux_tva || 0).toLocaleString('fr-FR')}%`,
        Number(l.montant_ttc || 0).toLocaleString('fr-FR'),
    ]);

    autoTable(doc, {
        startY: 48,
        head: [['Article', 'Qté', 'PU HT', 'TVA', 'Total TTC']],
        body: rows.length ? rows : [['Aucune ligne', '', '', '', '']],
        styles: { fontSize: 9 },
        headStyles: { fillColor: [30, 41, 59] },
    });

    const y = (doc as any).lastAutoTable?.finalY ? (doc as any).lastAutoTable.finalY + 10 : 60;
    doc.text(`Total HT : ${Number(o.total_ht || 0).toLocaleString('fr-FR')} FCFA`, 130, y);
    doc.text(`TVA : ${Number(o.total_tva || 0).toLocaleString('fr-FR')} FCFA`, 130, y + 6);
    doc.text(`Total TTC : ${Number(o.total_ttc || 0).toLocaleString('fr-FR')} FCFA`, 130, y + 12);
    doc.text(`Reste à payer : ${Number(o.montant_restant || 0).toLocaleString('fr-FR')} FCFA`, 130, y + 18);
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

function actionDisponible(ordre: any, action: string): boolean {
    const s = ordre?.statut;
    if (ordre?.masque) return action === 'cloner' || action === 'exporter';
    if (action === 'modifier' || action === 'soumettre') return ['brouillon', 'rejete'].includes(s);
    if (action === 'valider') return s === 'en_attente_validation';
    if (action === 'receptionner') return ['valide', 'partiellement_recu'].includes(s);
    if (action === 'payer') return ['valide', 'partiellement_recu', 'recu', 'cloture'].includes(s);
    if (action === 'cloturer') return ['valide', 'partiellement_recu'].includes(s);
    if (action === 'annuler') return ['brouillon', 'en_attente_validation', 'rejete', 'valide'].includes(s);
    if (action === 'supprimer') return s === 'annule';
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
    reception.lignes = (ordreSelectionne.value.lignes ?? []).map((ligne: any) => ({
        ligne_id: ligne.id,
        article: ligne.article?.nom ?? ligne.designation,
        quantite_restante: Number(ligne.quantite_restante ?? 0),
        quantite_recue: Number(ligne.quantite_restante ?? 0),
        quantite_endommagee: 0,
    }));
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
                quantite_recue: Number(ligne.quantite_recue || 0),
                quantite_endommagee: Number(ligne.quantite_endommagee || 0),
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
        showToast(`Paiement de ${formatMoney(paiement.montant)} enregistré.`, 'success');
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
    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6">
        <AchatsToast :toast="toast" />

        <header class="mx-auto max-w-7xl">
            <div class="rounded-3xl bg-gradient-to-r from-sky-700 via-indigo-700 to-violet-700 p-6 text-white shadow-lg">
                <p class="text-xs font-medium tracking-widest text-sky-100 uppercase">Gestion commerciale · Achats</p>
                <h1 class="mt-2 text-2xl font-semibold">Action sur les ordres d’achat</h1>
                <p class="mt-1 max-w-3xl text-sm text-sky-50">
                    Réceptionnez les marchandises, générez le bon d’entrée, payez le fournisseur ou clôturez le reliquat.
                </p>
            </div>
        </header>

        <main class="mx-auto mt-6 max-w-7xl">
            <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Brouillons / rejetés</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-700">{{ stats.brouillons ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-amber-200 bg-white p-4">
                    <p class="text-xs text-slate-500">En attente validation</p>
                    <p class="mt-1 text-2xl font-semibold text-amber-600">{{ stats.en_attente ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-sky-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Validés / en réception</p>
                    <p class="mt-1 text-2xl font-semibold text-sky-700">{{ stats.valides ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Montant payé</p>
                    <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ formatMoney(stats.montant_paye) }}</p>
                </div>
                <div class="rounded-2xl border border-rose-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Dette fournisseurs</p>
                    <p class="mt-1 text-2xl font-semibold text-rose-600">{{ formatMoney(stats.dette_fournisseurs) }}</p>
                </div>
            </div>

            <div v-if="initialLoading" class="animate-pulse space-y-3">
                <div class="h-20 rounded-2xl bg-slate-200"></div>
                <div class="h-64 rounded-2xl bg-slate-200"></div>
            </div>

            <div v-else class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div v-if="loading" class="mb-3 text-xs text-slate-500">Actualisation...</div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Ordres d’achat</h2>
                        <p class="text-xs text-slate-500">
                            {{ ordresFiltres.length }} ordre(s) affiché(s)<span v-if="selectionnes.length">
                                · {{ selectionnes.length }} sélectionné(s)</span
                            >
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-if="selectionnes.length">
                            <span class="text-xs text-slate-500">Action groupée :</span>
                            <button
                                class="rounded-xl border border-emerald-200 px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50 disabled:opacity-50"
                                :disabled="traitement"
                                @click="actionLot('valider')"
                            >
                                Valider
                            </button>
                            <button
                                class="rounded-xl border border-amber-200 px-3 py-2 text-xs font-medium text-amber-700 hover:bg-amber-50 disabled:opacity-50"
                                :disabled="traitement"
                                @click="actionLot('annuler')"
                            >
                                Annuler
                            </button>
                            <button
                                class="rounded-xl border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50"
                                :disabled="traitement"
                                @click="actionLot('supprimer')"
                            >
                                Supprimer
                            </button>
                            <button
                                class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                                :disabled="traitement"
                                @click="actionLot('exporter')"
                            >
                                Exporter PDF
                            </button>
                            <button
                                class="rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 hover:bg-slate-50"
                                @click="selectionnes = []"
                            >
                                Désélectionner
                            </button>
                        </template>
                        <button class="text-xs font-medium text-indigo-600 hover:text-indigo-700" @click="charger({ refreshRefs: true })">
                            Rafraîchir
                        </button>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 md:grid-cols-3 xl:grid-cols-5">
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
                        <select v-model="filtresForm.statut" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" @change="charger()">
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

                <p v-if="!ordresFiltres.length" class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">
                    Aucun ordre ne correspond à ce filtre.
                </p>

                <div v-else class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                                <th class="w-10 py-2 pr-3">
                                    <input type="checkbox" class="rounded border-slate-300" :checked="toutSelectionne" @change="basculerTout" />
                                </th>
                                <th class="py-2 pr-3">N° ordre</th>
                                <th class="py-2 pr-3">Fournisseur</th>
                                <th class="py-2 pr-3">Date</th>
                                <th class="py-2 pr-3">Échéance</th>
                                <th class="py-2 pr-3">Statut</th>
                                <th class="py-2 pr-3 text-right">Total TTC</th>
                                <th class="py-2 pr-3 text-right">Reste</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="ordre in ordresFiltres"
                                :key="ordre.id"
                                class="border-b border-slate-100 last:border-0 hover:bg-slate-50"
                                :class="selectionnes.includes(ordre.id) ? 'bg-indigo-50/40' : ''"
                            >
                                <td class="py-2 pr-3" @click.stop>
                                    <input
                                        type="checkbox"
                                        class="rounded border-slate-300"
                                        :checked="selectionnes.includes(ordre.id)"
                                        @change="basculerSelection(ordre.id)"
                                    />
                                </td>
                                <td class="py-2 pr-3 font-medium text-slate-800">{{ ordre.numero }}</td>
                                <td class="py-2 pr-3 text-slate-700">{{ ordre.fournisseur?.nom }}</td>
                                <td class="py-2 pr-3 text-xs whitespace-nowrap text-slate-500">{{ formatDate(ordre.date_commande) }}</td>
                                <td class="py-2 pr-3 text-xs whitespace-nowrap text-slate-500">{{ formatDate(ordre.date_echeance) }}</td>
                                <td class="py-2 pr-3">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-medium whitespace-nowrap"
                                        :class="ordre.masque ? 'bg-slate-200 text-slate-700' : statutClasse(ordre.statut)"
                                    >
                                        {{ ordre.masque ? 'Supprimé' : statutLabel(ordre.statut) }}
                                    </span>
                                </td>
                                <td class="py-2 pr-3 text-right font-medium whitespace-nowrap">{{ formatMoney(ordre.total_ttc) }}</td>
                                <td
                                    class="py-2 pr-3 text-right whitespace-nowrap"
                                    :class="Number(ordre.montant_restant) > 0 ? 'text-rose-600' : 'text-emerald-600'"
                                >
                                    {{ formatMoney(ordre.montant_restant) }}
                                </td>
                                <td class="py-2 text-right" @click.stop>
                                    <div class="inline-block text-left">
                                        <button
                                            type="button"
                                            class="rounded-lg border border-slate-200 px-2 py-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                                            @click="toggleMenu($event, ordre.id)"
                                        >
                                            ⋯
                                        </button>
                                        <Teleport to="body">
                                            <div v-if="menuOuvert?.id === ordre.id" class="fixed inset-0 z-[1190]" @click="menuOuvert = null"></div>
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

        <div
            v-if="detailOuvert && ordreSelectionne"
            class="fixed inset-0 z-[80] flex items-start justify-center overflow-auto bg-slate-950/50 p-4 backdrop-blur-sm"
        >
            <div class="my-8 w-full max-w-6xl rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200/60">
                <div class="flex flex-wrap items-start justify-between gap-3">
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
                            v-if="actionDisponible(ordreSelectionne, 'payer')"
                            class="rounded-xl bg-emerald-600 px-3 py-2 text-xs font-medium text-white hover:bg-emerald-700"
                            @click="
                                detailOuvert = false;
                                ouvrirPaiement();
                            "
                        >
                            Payer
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
                <div class="mt-4">
                    <AchatsDetail :ordre="ordreSelectionne" />
                </div>
            </div>
        </div>

        <div
            v-if="modal === 'reception'"
            class="fixed inset-0 z-[80] flex items-start justify-center overflow-auto bg-slate-950/50 p-4 backdrop-blur-sm"
        >
            <div class="my-8 w-full max-w-4xl rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200/60">
                <h3 class="text-lg font-semibold text-slate-800">Réception / bon d’entrée</h3>
                <p class="mt-1 text-sm text-slate-500">Le stock est incrémenté uniquement pour les quantités reçues acceptées.</p>
                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Entrepôt</label>
                        <select v-model="reception.entrepot_id" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                            <option v-for="agence in entrepots" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Date de réception</label>
                        <input v-model="reception.date_reception" type="date" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Facture fournisseur</label>
                        <input
                            v-model="reception.numero_facture_fournisseur"
                            type="text"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm"
                        />
                    </div>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                                <th class="py-2 pr-4">Article</th>
                                <th class="py-2 pr-4 text-right">Restant</th>
                                <th class="py-2 pr-4 text-right">Reçu</th>
                                <th class="py-2 text-right">Endommagé</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="ligne in reception.lignes" :key="ligne.ligne_id" class="border-b border-slate-100 last:border-0">
                                <td class="py-2 pr-4 font-medium text-slate-800">{{ ligne.article }}</td>
                                <td class="py-2 pr-4 text-right">{{ ligne.quantite_restante }}</td>
                                <td class="py-2 pr-4 text-right">
                                    <input
                                        v-model.number="ligne.quantite_recue"
                                        type="number"
                                        min="0"
                                        :max="ligne.quantite_restante"
                                        step="0.001"
                                        class="w-24 rounded-lg border-slate-200 text-right text-sm shadow-sm"
                                    />
                                </td>
                                <td class="py-2 text-right">
                                    <input
                                        v-model.number="ligne.quantite_endommagee"
                                        type="number"
                                        min="0"
                                        :max="ligne.quantite_restante"
                                        step="0.001"
                                        class="w-24 rounded-lg border-slate-200 text-right text-sm shadow-sm"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Commentaire</label>
                    <textarea v-model="reception.commentaire" rows="2" class="w-full rounded-xl border-slate-200 text-sm shadow-sm"></textarea>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50" :disabled="traitement" @click="modal = null">
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-60"
                        :disabled="traitement"
                        @click="enregistrerReception"
                    >
                        {{ traitement ? 'Traitement...' : 'Enregistrer la réception' }}
                    </button>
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
