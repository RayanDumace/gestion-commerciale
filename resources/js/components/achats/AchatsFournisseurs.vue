<script setup lang="ts">
import PlanTiersExportModal from '@/components/shared/PlanTiersExportModal.vue';
import axiosInstance from '@/lib/axios';
import {
    BookOpen,
    Building2,
    Check,
    ChevronDown,
    Contact,
    Hash,
    IdCard,
    Landmark,
    MapPin,
    MoreHorizontal,
    Pencil,
    Percent,
    Plus,
    Search,
    Trash2,
    UserPlus,
    UserRound,
    UsersRound,
    Wallet,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import AchatsConfirmModal from './AchatsConfirmModal.vue';
import AchatsToast from './AchatsToast.vue';
import { useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney } = useAchats();

type FournisseurForm = {
    id?: number;
    code: string;
    code_fournisseur: string;
    nom: string;
    raison_sociale: string;
    abrege: string;
    sigle: string;
    forme_juridique: string;
    secteur_activite: string;
    date_creation_entreprise: string;
    categorie_fournisseur: string;
    contact_nom: string;
    contact_fonction: string;
    contact_2_nom: string;
    contact_2_tel: string;
    contact_2_email: string;
    telephone: string;
    telephone_2: string;
    whatsapp: string;
    fax: string;
    email: string;
    site_web: string;
    adresse: string;
    adresse_facturation: string;
    ville_id: number | '';
    pays: string;
    region: string;
    departement: string;
    quartier: string;
    rue: string;
    code_postal: string;
    nui: string;
    numero_contribuable: string;
    siret: string;
    rcc: string;
    bp: string;
    compte_collectif: string;
    compte_collectif_libelle: string;
    compte_auxiliaire: string;
    mode_paiement: string;
    conditions_paiement: string;
    delai_echeance: number;
    escompte_paiement: number | '';
    penalite_retard: number | '';
    banque: string;
    rib: string;
    iban: string;
    numero_compte_bancaire: string;
    plafond_credit: number;
    statut_credit: string;
    blocage_automatique: boolean;
    minimum_commande: number;
    solde: number;
    statut: string;
    notes: string;
};

type Ville = { id: number; nom: string; pays?: string | null };
type ModePaiement = { id: number; libelle: string; icone?: string | null };
type CompteComptable = { numero: string; libelle: string };

function formulaireVide(): FournisseurForm {
    return {
        code: '',
        code_fournisseur: '',
        nom: '',
        raison_sociale: '',
        abrege: '',
        sigle: '',
        forme_juridique: '',
        secteur_activite: '',
        date_creation_entreprise: '',
        categorie_fournisseur: '',
        contact_nom: '',
        contact_fonction: '',
        contact_2_nom: '',
        contact_2_tel: '',
        contact_2_email: '',
        telephone: '',
        telephone_2: '',
        whatsapp: '',
        fax: '',
        email: '',
        site_web: '',
        adresse: '',
        adresse_facturation: '',
        ville_id: '',
        pays: '',
        region: '',
        departement: '',
        quartier: '',
        rue: '',
        code_postal: '',
        nui: '',
        numero_contribuable: '',
        siret: '',
        rcc: '',
        bp: '',
        compte_collectif: '',
        compte_collectif_libelle: '',
        compte_auxiliaire: '',
        mode_paiement: '',
        conditions_paiement: '',
        delai_echeance: 30,
        escompte_paiement: '',
        penalite_retard: '',
        banque: '',
        rib: '',
        iban: '',
        numero_compte_bancaire: '',
        plafond_credit: 0,
        statut_credit: 'autorise',
        blocage_automatique: false,
        minimum_commande: 0,
        solde: 0,
        statut: 'actif',
        notes: '',
    };
}

const loading = ref(true);
const saving = ref(false);
const fournisseurs = ref<any[]>([]);
const statistiques = ref({ total: 0, actifs: 0, inactifs: 0, solde_total: 0, plafond_credit_total: 0 });
const recherche = ref('');
const filtreStatut = ref('');
const filtreCategorie = ref('');
const filtreVille = ref('');
const planTiersOpen = ref(false);
const menuOuvert = ref<{ fournisseur: Record<string, any>; top: number; left: number } | null>(null);
const erreurFormulaire = ref<{ titre: string; message: string; details: string[] } | null>(null);
const page = ref(1);
const dernierePage = ref(1);
const total = ref(0);
const formulaire = reactive<FournisseurForm>(formulaireVide());
const modalOuvert = ref(false);
const suppression = ref<any | null>(null);
const activeFormTab = ref('identite');
const donneesFormulaireChargees = ref(false);

const villes = ref<Ville[]>([]);
const modesPaiement = ref<ModePaiement[]>([]);
const categories = ref<string[]>([]);
const comptesComptables = ref<CompteComptable[]>([]);
const compteRecherche = ref('');
const compteOuvert = ref(false);
const compteInput = ref<HTMLInputElement | null>(null);
const comptePanel = ref<HTMLElement | null>(null);
const compteToggle = ref<HTMLElement | null>(null);
const compteIndex = ref(-1);
const compteStyle = ref<Record<string, string>>({ top: '0px', left: '0px', width: '320px' });

const sections = [
    { id: 'identite', label: 'Identité', icon: UserRound },
    { id: 'coordonnees', label: 'Coordonnées', icon: MapPin },
    { id: 'financier', label: 'Financier', icon: Wallet },
];

const formeJuridiqueOptions = ['SARL', 'SA', 'SAS', 'SASU', 'EURL', 'EI', 'GIE', 'Association', 'Administration', 'Particulier', 'Autre'];
const statutCreditOptions = [
    { value: 'autorise', label: 'Autorisé' },
    { value: 'limite', label: 'Limité' },
    { value: 'bloque', label: 'Bloqué' },
];

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100';
const labelClass = 'mb-1.5 block text-xs font-semibold text-slate-600';
const sectionClass = 'rounded-2xl border border-slate-200/80 bg-slate-50/50 p-5';

let rechercheTimer: ReturnType<typeof setTimeout> | null = null;
let compteFocusProgramme = false;

const comptesFiltres = computed(() => {
    const terme = compteRecherche.value.trim().toLowerCase();
    const comptes = comptesComptables.value;

    if (!terme) {
        return comptes.slice(0, 50);
    }

    return comptes
        .filter((compte) => compte.numero.toLowerCase().includes(terme) || compte.libelle.toLowerCase().includes(terme))
        .sort((a, b) => Number(b.numero.toLowerCase().startsWith(terme)) - Number(a.numero.toLowerCase().startsWith(terme)))
        .slice(0, 30);
});

const libelleCompteCollectif = computed(() => {
    if (!formulaire.compte_collectif) {
        return '';
    }

    const compte = comptesComptables.value.find((element) => element.numero === formulaire.compte_collectif);

    return compte ? `${compte.numero} — ${compte.libelle}` : formulaire.compte_collectif_libelle || formulaire.compte_collectif;
});

const filtresPlanTiers = computed<Record<string, unknown>>(() => ({
    search: recherche.value || undefined,
    statut: filtreStatut.value || undefined,
    categorie: filtreCategorie.value || undefined,
    ville_id: filtreVille.value || undefined,
}));

async function charger(): Promise<void> {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/achats/fournisseurs', {
            params: {
                search: recherche.value || undefined,
                statut: filtreStatut.value || undefined,
                categorie: filtreCategorie.value || undefined,
                ville_id: filtreVille.value || undefined,
                page: page.value,
                per_page: 20,
            },
        });
        fournisseurs.value = response.data.data ?? [];
        dernierePage.value = response.data.last_page ?? 1;
        total.value = response.data.total ?? 0;
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les fournisseurs.'), 'error');
    } finally {
        loading.value = false;
    }
}

async function chargerStatistiques(): Promise<void> {
    try {
        const response = await axiosInstance.get('/api/achats/fournisseurs/stats');
        statistiques.value = response.data ?? statistiques.value;
    } catch {
        // Les statistiques restent à zéro si l'endpoint est indisponible.
    }
}

async function chargerDonneesFormulaire(): Promise<void> {
    if (donneesFormulaireChargees.value) {
        return;
    }

    try {
        const [formDataResponse, comptesResponse] = await Promise.all([
            axiosInstance.get('/api/achats/fournisseurs/form-data'),
            axiosInstance.get('/plan-comptable/comptes'),
        ]);

        villes.value = formDataResponse.data.villes ?? [];
        modesPaiement.value = formDataResponse.data.modes_paiement ?? [];
        categories.value = formDataResponse.data.categories ?? [];

        const comptes = Array.isArray(comptesResponse.data) ? comptesResponse.data : [];
        comptesComptables.value = comptes
            .map((compte: Record<string, any>) => ({ numero: String(compte.numero ?? ''), libelle: compte.libelle ?? '' }))
            .filter((compte: CompteComptable) => compte.numero !== '');

        donneesFormulaireChargees.value = true;
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les données du formulaire.'), 'error');
    }
}

function ouvrirCreation(): void {
    Object.assign(formulaire, formulaireVide());
    compteRecherche.value = '';
    fermerCompte();
    activeFormTab.value = 'identite';
    modalOuvert.value = true;
    void chargerDonneesFormulaire();
}

function ouvrirEdition(fournisseur: Record<string, any>): void {
    Object.assign(formulaire, formulaireVide(), {
        id: fournisseur.id,
        code: fournisseur.code ?? '',
        code_fournisseur: fournisseur.code_fournisseur ?? '',
        nom: fournisseur.nom ?? '',
        raison_sociale: fournisseur.raison_sociale ?? '',
        abrege: fournisseur.abrege ?? '',
        sigle: fournisseur.sigle ?? '',
        forme_juridique: fournisseur.forme_juridique ?? '',
        secteur_activite: fournisseur.secteur_activite ?? '',
        date_creation_entreprise: normaliserDate(fournisseur.date_creation_entreprise),
        categorie_fournisseur: fournisseur.categorie_fournisseur ?? '',
        contact_nom: fournisseur.contact_nom ?? '',
        contact_fonction: fournisseur.contact_fonction ?? '',
        contact_2_nom: fournisseur.contact_2_nom ?? '',
        contact_2_tel: fournisseur.contact_2_tel ?? '',
        contact_2_email: fournisseur.contact_2_email ?? '',
        telephone: fournisseur.telephone ?? '',
        telephone_2: fournisseur.telephone_2 ?? '',
        whatsapp: fournisseur.whatsapp ?? '',
        fax: fournisseur.fax ?? '',
        email: fournisseur.email ?? '',
        site_web: fournisseur.site_web ?? '',
        adresse: fournisseur.adresse ?? '',
        adresse_facturation: fournisseur.adresse_facturation ?? '',
        ville_id: fournisseur.ville_id ?? '',
        pays: fournisseur.pays ?? '',
        region: fournisseur.region ?? '',
        departement: fournisseur.departement ?? '',
        quartier: fournisseur.quartier ?? '',
        rue: fournisseur.rue ?? '',
        code_postal: fournisseur.code_postal ?? '',
        nui: fournisseur.nui ?? '',
        numero_contribuable: fournisseur.numero_contribuable ?? '',
        siret: fournisseur.siret ?? '',
        rcc: fournisseur.rcc ?? '',
        bp: fournisseur.bp ?? '',
        compte_collectif: fournisseur.compte_collectif ?? '',
        compte_collectif_libelle: fournisseur.compte_collectif_libelle ?? '',
        compte_auxiliaire: fournisseur.compte_auxiliaire ?? '',
        mode_paiement: fournisseur.mode_paiement ?? '',
        conditions_paiement: fournisseur.conditions_paiement ?? '',
        delai_echeance: Number(fournisseur.delai_echeance ?? 30),
        escompte_paiement: fournisseur.escompte_paiement ?? '',
        penalite_retard: fournisseur.penalite_retard ?? '',
        banque: fournisseur.banque ?? '',
        rib: fournisseur.rib ?? '',
        iban: fournisseur.iban ?? '',
        numero_compte_bancaire: fournisseur.numero_compte_bancaire ?? '',
        plafond_credit: Number(fournisseur.plafond_credit ?? 0),
        statut_credit: fournisseur.statut_credit ?? 'autorise',
        blocage_automatique: Boolean(fournisseur.blocage_automatique),
        minimum_commande: Number(fournisseur.minimum_commande ?? 0),
        solde: Number(fournisseur.solde ?? 0),
        statut: fournisseur.statut ?? 'actif',
        notes: fournisseur.notes ?? '',
    });

    compteRecherche.value = formulaire.compte_collectif || '';
    fermerCompte();
    activeFormTab.value = 'identite';
    modalOuvert.value = true;
    void chargerDonneesFormulaire();
}

function normaliserDate(valeur: unknown): string {
    if (!valeur) {
        return '';
    }

    return String(valeur).slice(0, 10);
}

function majCompteCollectif(): void {
    const valeur = compteRecherche.value.trim();
    const compte = comptesComptables.value.find((element) => element.numero === valeur);

    if (compte) {
        formulaire.compte_collectif = compte.numero;
        formulaire.compte_collectif_libelle = compte.libelle;

        return;
    }

    formulaire.compte_collectif = '';
    formulaire.compte_collectif_libelle = '';
}

function positionnerCompte(): void {
    const element = compteInput.value;

    if (!element) {
        return;
    }

    const rect = element.getBoundingClientRect();
    const largeur = Math.min(Math.max(rect.width, 280), window.innerWidth - 16);
    const espaceBas = window.innerHeight - rect.bottom - 12;
    const espaceHaut = rect.top - 12;
    const ouvrirVersLeHaut = espaceBas < 240 && espaceHaut > espaceBas;
    const gauche = Math.min(Math.max(8, rect.left), Math.max(8, window.innerWidth - largeur - 8));

    compteStyle.value = {
        top: `${ouvrirVersLeHaut ? Math.max(8, rect.top - 240) : rect.bottom + 6}px`,
        left: `${gauche}px`,
        width: `${largeur}px`,
    };
}

function ouvrirCompte(): void {
    if (compteFocusProgramme) {
        compteFocusProgramme = false;

        return;
    }

    positionnerCompte();
    compteOuvert.value = true;
    compteIndex.value = -1;
}

function basculerCompte(): void {
    if (compteOuvert.value) {
        fermerCompte();

        return;
    }

    ouvrirCompte();
}

function fermerCompte(): void {
    compteOuvert.value = false;
    compteIndex.value = -1;
}

function surSaisieCompte(): void {
    majCompteCollectif();

    if (compteOuvert.value) {
        positionnerCompte();
    } else {
        ouvrirCompte();
    }

    compteIndex.value = -1;
}

function choisirCompte(compte: CompteComptable): void {
    formulaire.compte_collectif = compte.numero;
    formulaire.compte_collectif_libelle = compte.libelle;
    compteRecherche.value = compte.numero;
    fermerCompte();
    compteFocusProgramme = true;
    compteInput.value?.focus();
    compteFocusProgramme = false;
}

function surToucheCompte(event: KeyboardEvent): void {
    if (event.key === 'ArrowDown') {
        event.preventDefault();

        if (!compteOuvert.value) {
            ouvrirCompte();
        }

        compteIndex.value = Math.min(compteIndex.value + 1, comptesFiltres.value.length - 1);

        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();

        if (!compteOuvert.value) {
            ouvrirCompte();
        }

        compteIndex.value = Math.max(compteIndex.value - 1, 0);

        return;
    }

    if (event.key === 'Enter' && compteOuvert.value) {
        const compte = comptesFiltres.value[compteIndex.value >= 0 ? compteIndex.value : 0];

        if (compte) {
            event.preventDefault();
            choisirCompte(compte);
        }

        return;
    }

    if (event.key === 'Escape' && compteOuvert.value) {
        event.preventDefault();
        fermerCompte();

        return;
    }

    if (event.key === 'Tab') {
        fermerCompte();
    }
}

function surPointeurDocument(event: PointerEvent): void {
    if (!compteOuvert.value) {
        return;
    }

    const cible = event.target as Node | null;

    if (!cible || compteInput.value?.contains(cible) || comptePanel.value?.contains(cible) || compteToggle.value?.contains(cible)) {
        return;
    }

    fermerCompte();
}

function rePositionnerCompte(): void {
    if (compteOuvert.value) {
        positionnerCompte();
    }
}

function construirePayload(): Record<string, unknown> {
    return {
        code: formulaire.code.trim() || null,
        code_fournisseur: formulaire.code_fournisseur.trim() || null,
        nom: formulaire.nom.trim(),
        raison_sociale: formulaire.raison_sociale || null,
        abrege: formulaire.abrege || null,
        sigle: formulaire.sigle || null,
        forme_juridique: formulaire.forme_juridique || null,
        secteur_activite: formulaire.secteur_activite || null,
        date_creation_entreprise: formulaire.date_creation_entreprise || null,
        categorie_fournisseur: formulaire.categorie_fournisseur || null,
        contact_nom: formulaire.contact_nom || null,
        contact_fonction: formulaire.contact_fonction || null,
        contact_2_nom: formulaire.contact_2_nom || null,
        contact_2_tel: formulaire.contact_2_tel || null,
        contact_2_email: formulaire.contact_2_email || null,
        telephone: formulaire.telephone || null,
        telephone_2: formulaire.telephone_2 || null,
        whatsapp: formulaire.whatsapp || null,
        fax: formulaire.fax || null,
        email: formulaire.email || null,
        site_web: formulaire.site_web || null,
        adresse: formulaire.adresse || null,
        adresse_facturation: formulaire.adresse_facturation || null,
        ville_id: formulaire.ville_id || null,
        pays: formulaire.pays || null,
        region: formulaire.region || null,
        departement: formulaire.departement || null,
        quartier: formulaire.quartier || null,
        rue: formulaire.rue || null,
        code_postal: formulaire.code_postal || null,
        nui: formulaire.nui || null,
        numero_contribuable: formulaire.numero_contribuable || null,
        siret: formulaire.siret || null,
        rcc: formulaire.rcc || null,
        bp: formulaire.bp || null,
        compte_collectif: formulaire.compte_collectif || null,
        compte_collectif_libelle: formulaire.compte_collectif_libelle || null,
        compte_auxiliaire: formulaire.compte_auxiliaire || null,
        mode_paiement: formulaire.mode_paiement || null,
        conditions_paiement: formulaire.conditions_paiement || null,
        delai_echeance: Number(formulaire.delai_echeance || 0),
        escompte_paiement: formulaire.escompte_paiement === '' ? null : Number(formulaire.escompte_paiement),
        penalite_retard: formulaire.penalite_retard === '' ? null : Number(formulaire.penalite_retard),
        banque: formulaire.banque || null,
        rib: formulaire.rib || null,
        iban: formulaire.iban || null,
        numero_compte_bancaire: formulaire.numero_compte_bancaire || null,
        plafond_credit: Number(formulaire.plafond_credit || 0),
        statut_credit: formulaire.statut_credit,
        blocage_automatique: formulaire.blocage_automatique,
        minimum_commande: Number(formulaire.minimum_commande || 0),
        statut: formulaire.statut,
        notes: formulaire.notes || null,
    };
}

const enregistrerPuisNouveau = ref(false);

function reinitialiserFormulaireNouveau(): void {
    Object.assign(formulaire, formulaireVide());
    compteRecherche.value = '';
    fermerCompte();
    activeFormTab.value = 'identite';
    modalOuvert.value = true;
}

async function enregistrer(options: { nouveau?: boolean } = {}): Promise<void> {
    const nouveau = options.nouveau === true;
    if (saving.value) {
        return;
    }
    if (!formulaire.nom.trim()) {
        showToast('Le nom du fournisseur est obligatoire.', 'warning');
        return;
    }

    saving.value = true;
    enregistrerPuisNouveau.value = nouveau;
    const payload = construirePayload();

    try {
        if (formulaire.id) {
            await axiosInstance.put(`/api/achats/fournisseurs/${formulaire.id}`, payload);
            showToast('Fournisseur mis à jour.', 'success');
        } else {
            const response = await axiosInstance.post('/api/achats/fournisseurs', payload);
            showToast(`Fournisseur ${response.data.code} créé.`, 'success');
        }

        if (formulaire.categorie_fournisseur && !categories.value.includes(formulaire.categorie_fournisseur)) {
            categories.value = [...categories.value, formulaire.categorie_fournisseur].sort();
        }

        const doitReinitialiser = nouveau && !formulaire.id;
        if (doitReinitialiser) {
            reinitialiserFormulaireNouveau();
        } else {
            modalOuvert.value = false;
        }
        await Promise.all([charger(), chargerStatistiques()]);
    } catch (error) {
        const data = (error as any)?.response?.data;
        const erreurs = data?.errors as Record<string, string[]> | undefined;
        const messages = erreurs ? Object.values(erreurs).flat().filter(Boolean) : [];
        const doublonCompteAuxiliaire = Boolean(erreurs?.compte_auxiliaire?.length);

        if (doublonCompteAuxiliaire) {
            erreurFormulaire.value = {
                titre: 'Compte du tiers déjà utilisé',
                message: 'Le numéro de compte du tiers (auxiliaire) saisi est déjà attribué à un autre fournisseur.',
                details: messages.length ? messages : ['Veuillez saisir un numéro de compte du tiers différent.'],
            };
        } else if (messages.length) {
            erreurFormulaire.value = {
                titre: 'Enregistrement impossible',
                message: 'Certaines informations doivent être corrigées avant l’enregistrement.',
                details: messages,
            };
        } else {
            showToast(apiMessage(error, 'L’enregistrement du fournisseur a échoué.'), 'error');
        }
    } finally {
        saving.value = false;
        enregistrerPuisNouveau.value = false;
    }
}

async function supprimer(): Promise<void> {
    if (!suppression.value) {
        return;
    }

    saving.value = true;
    try {
        await axiosInstance.delete(`/api/achats/fournisseurs/${suppression.value.id}`);
        showToast('Fournisseur supprimé.', 'warning');
        suppression.value = null;
        await Promise.all([charger(), chargerStatistiques()]);
    } catch (error) {
        showToast(apiMessage(error, 'La suppression du fournisseur a échoué.'), 'error');
    } finally {
        saving.value = false;
    }
}

function ouvrirMenu(event: MouseEvent, fournisseur: Record<string, any>): void {
    event.stopPropagation();
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    menuOuvert.value = {
        fournisseur,
        top: Math.max(8, Math.min(rect.bottom + 6, window.innerHeight - 120)),
        left: Math.max(8, Math.min(rect.right - 176, window.innerWidth - 188)),
    };
}

function modifierDepuisMenu(): void {
    const fournisseur = menuOuvert.value?.fournisseur;
    menuOuvert.value = null;
    if (fournisseur) {
        ouvrirEdition(fournisseur);
    }
}

function supprimerDepuisMenu(): void {
    const fournisseur = menuOuvert.value?.fournisseur;
    menuOuvert.value = null;
    if (fournisseur) {
        suppression.value = fournisseur;
    }
}

function reinitialiserFiltres(): void {
    recherche.value = '';
    filtreStatut.value = '';
    filtreCategorie.value = '';
    filtreVille.value = '';
    page.value = 1;
    void charger();
}

watch(recherche, () => {
    if (rechercheTimer) {
        clearTimeout(rechercheTimer);
    }
    rechercheTimer = setTimeout(() => {
        page.value = 1;
        void charger();
    }, 350);
});

watch([filtreStatut, filtreCategorie, filtreVille], () => {
    page.value = 1;
    void charger();
});

watch(activeFormTab, () => {
    fermerCompte();
});

function changerPage(nouvellePage: number): void {
    if (nouvellePage < 1 || nouvellePage > dernierePage.value) {
        return;
    }
    page.value = nouvellePage;
    void charger();
}

onMounted(() => {
    void Promise.all([charger(), chargerStatistiques(), chargerDonneesFormulaire()]);
    document.addEventListener('pointerdown', surPointeurDocument, true);
    window.addEventListener('scroll', rePositionnerCompte, true);
    window.addEventListener('resize', rePositionnerCompte);
});

onBeforeUnmount(() => {
    if (rechercheTimer) {
        clearTimeout(rechercheTimer);
    }

    document.removeEventListener('pointerdown', surPointeurDocument, true);
    window.removeEventListener('scroll', rePositionnerCompte, true);
    window.removeEventListener('resize', rePositionnerCompte);
});
</script>

<template>
    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6">
        <AchatsToast :toast="toast" />

        <header class="mx-auto max-w-7xl">
            <div class="rounded-3xl bg-gradient-to-r from-emerald-700 via-teal-700 to-cyan-700 p-6 text-white shadow-lg">
                <p class="text-xs font-medium tracking-widest text-emerald-100 uppercase">Gestion commerciale · Achats</p>
                <h1 class="mt-2 text-2xl font-semibold">Référentiel fournisseurs</h1>
                <p class="mt-1 max-w-3xl text-sm text-emerald-50">
                    Gérez l’identité, les coordonnées, les conditions de paiement et les informations financières de vos fournisseurs.
                </p>
            </div>
        </header>

        <main class="mx-auto mt-6 max-w-7xl space-y-4">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Total fournisseurs</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ statistiques.total }}</p>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
                    <p class="text-xs font-medium text-emerald-700">Actifs</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-800">{{ statistiques.actifs }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Inactifs</p>
                    <p class="mt-1 text-2xl font-bold text-slate-700">{{ statistiques.inactifs }}</p>
                </div>
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 shadow-sm">
                    <p class="text-xs font-medium text-rose-700">Solde dû</p>
                    <p class="mt-1 text-2xl font-bold text-rose-800">{{ formatMoney(statistiques.solde_total) }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Fournisseurs</h2>
                        <p class="text-xs text-slate-500">{{ total }} fournisseur(s) enregistré(s)</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50"
                            title="Exporter le plan tiers fournisseurs (PDF ou CSV)"
                            @click="planTiersOpen = true"
                        >
                            <BookOpen class="h-4 w-4" />
                            Plan tiers
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
                            @click="ouvrirCreation"
                        >
                            <UserPlus class="h-4 w-4" />
                            Nouveau fournisseur
                        </button>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    <label class="relative block sm:col-span-2">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="recherche"
                            type="search"
                            placeholder="Nom, abrégé, code, contact, téléphone ou e-mail..."
                            :class="[inputClass, 'pl-9']"
                        />
                    </label>
                    <select v-model="filtreStatut" :class="inputClass">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                    <select v-model="filtreCategorie" :class="inputClass">
                        <option value="">Toutes les catégories</option>
                        <option v-for="categorie in categories" :key="categorie" :value="categorie">
                            {{ categorie }}
                        </option>
                    </select>
                    <select v-model="filtreVille" :class="inputClass">
                        <option value="">Toutes les villes</option>
                        <option v-for="ville in villes" :key="ville.id" :value="ville.id">{{ ville.nom }}</option>
                    </select>
                </div>

                <div v-if="recherche || filtreStatut || filtreCategorie || filtreVille" class="mt-2 flex justify-end">
                    <button type="button" class="text-xs font-medium text-slate-500 hover:text-slate-700" @click="reinitialiserFiltres">
                        Réinitialiser les filtres
                    </button>
                </div>

                <div v-if="loading" class="mt-4 animate-pulse space-y-2">
                    <div v-for="n in 5" :key="n" class="h-14 rounded-xl bg-slate-100"></div>
                </div>

                <p v-else-if="!fournisseurs.length" class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">
                    Aucun fournisseur trouvé. Créez votre premier fournisseur pour commencer les achats.
                </p>

                <div v-else class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                                <th class="py-2 pr-4">Code</th>
                                <th class="py-2 pr-4">Fournisseur</th>
                                <th class="py-2 pr-4">Compte tiers</th>
                                <th class="py-2 pr-4">Contact</th>
                                <th class="py-2 pr-4">Conditions</th>
                                <th class="py-2 pr-4 text-right">Solde / dette</th>
                                <th class="py-2 pr-4">Statut</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="fournisseur in fournisseurs"
                                :key="fournisseur.id"
                                class="border-b border-slate-100 last:border-0 hover:bg-slate-50"
                            >
                                <td class="py-2 pr-4 font-mono text-xs text-slate-500">
                                    <p>{{ fournisseur.code }}</p>
                                    <p v-if="fournisseur.code_fournisseur" class="text-[10px] text-slate-400">{{ fournisseur.code_fournisseur }}</p>
                                </td>
                                <td class="py-2 pr-4">
                                    <p class="font-medium text-slate-800">{{ fournisseur.nom }}</p>
                                    <p class="text-xs text-slate-500">{{ fournisseur.abrege || fournisseur.raison_sociale || '—' }}</p>
                                    <p
                                        v-if="fournisseur.categorie_fournisseur"
                                        class="mt-1 inline-flex rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-medium text-sky-700"
                                    >
                                        {{ fournisseur.categorie_fournisseur }}
                                    </p>
                                </td>
                                <td class="py-2 pr-4">
                                    <span
                                        v-if="fournisseur.compte_auxiliaire"
                                        class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-100"
                                    >
                                        {{ fournisseur.compte_auxiliaire }}
                                    </span>
                                    <span v-else class="text-xs text-slate-400">—</span>
                                </td>
                                <td class="py-2 pr-4 text-xs text-slate-600">
                                    <p>{{ fournisseur.contact_nom || fournisseur.telephone || '—' }}</p>
                                    <p class="text-slate-400">{{ fournisseur.email || fournisseur.telephone || '—' }}</p>
                                </td>
                                <td class="py-2 pr-4 text-xs text-slate-600">
                                    <p>{{ fournisseur.conditions_paiement || fournisseur.mode_paiement || 'Non précisé' }}</p>
                                    <p class="text-slate-400">{{ fournisseur.delai_echeance }} jour(s)</p>
                                </td>
                                <td class="py-2 pr-4 text-right">
                                    <span :class="Number(fournisseur.solde) > 0 ? 'text-rose-600' : 'text-emerald-600'" class="font-semibold">
                                        {{ formatMoney(Math.abs(Number(fournisseur.solde ?? 0))) }}
                                    </span>
                                    <p class="text-[10px] text-slate-400">{{ Number(fournisseur.solde) > 0 ? 'Dette' : 'Avance / soldé' }}</p>
                                </td>
                                <td class="py-2 pr-4">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-medium"
                                        :class="fournisseur.statut === 'actif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                    >
                                        {{ fournisseur.statut }}
                                    </span>
                                </td>
                                <td class="py-2 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                        title="Actions"
                                        @click="ouvrirMenu($event, fournisseur)"
                                    >
                                        <MoreHorizontal class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex items-center justify-between text-xs text-slate-500">
                    <span>{{ total }} fournisseur(s)</span>
                    <div class="flex items-center gap-2">
                        <button
                            class="rounded-lg border px-2 py-1 hover:bg-slate-50 disabled:opacity-40"
                            :disabled="page <= 1"
                            @click="changerPage(page - 1)"
                        >
                            Précédent
                        </button>
                        <span>Page {{ page }} / {{ dernierePage }}</span>
                        <button
                            class="rounded-lg border px-2 py-1 hover:bg-slate-50 disabled:opacity-40"
                            :disabled="page >= dernierePage"
                            @click="changerPage(page + 1)"
                        >
                            Suivant
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <div v-if="modalOuvert" class="fixed inset-0 z-[80] flex items-start justify-center overflow-auto bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="my-8 w-full max-w-5xl rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200/60">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">
                            {{ formulaire.id ? 'Modifier le fournisseur' : 'Nouveau fournisseur' }}
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">Le code interne est généré automatiquement s’il n’est pas renseigné.</p>
                    </div>
                    <span
                        class="rounded-full px-3 py-1 text-xs font-medium"
                        :class="formulaire.statut === 'actif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                    >
                        {{ formulaire.statut === 'actif' ? 'Actif' : 'Inactif' }}
                    </span>
                </div>

                <div class="mt-5 flex gap-1 rounded-xl bg-slate-100 p-1">
                    <button
                        v-for="section in sections"
                        :key="section.id"
                        type="button"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-sm font-semibold whitespace-nowrap transition"
                        :class="
                            activeFormTab === section.id
                                ? 'bg-emerald-600 text-white shadow-sm'
                                : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700'
                        "
                        @click="activeFormTab = section.id"
                    >
                        <component :is="section.icon" class="h-4 w-4" />
                        {{ section.label }}
                    </button>
                </div>

                <div class="mt-4 max-h-[65vh] space-y-4 overflow-y-auto pr-1">
                    <div v-if="activeFormTab === 'identite'" class="space-y-4">
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                    <Building2 class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Identité du fournisseur</h3>
                                    <p class="text-[11px] text-slate-400">Informations légales et administratives du fournisseur.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass">Nom <span class="text-rose-500">*</span></label>
                                    <input v-model="formulaire.nom" type="text" required :class="inputClass" placeholder="Nom du fournisseur" />
                                </div>
                                <div>
                                    <label :class="labelClass">Raison sociale</label>
                                    <input v-model="formulaire.raison_sociale" type="text" :class="inputClass" placeholder="Raison sociale légale" />
                                </div>
                                <div>
                                    <label :class="labelClass">Abrégé</label>
                                    <input v-model="formulaire.abrege" type="text" :class="inputClass" placeholder="Nom abrégé" />
                                </div>
                                <div>
                                    <label :class="labelClass">Sigle</label>
                                    <input v-model="formulaire.sigle" type="text" :class="inputClass" placeholder="Ex : SODECOTON" />
                                </div>
                                <div>
                                    <label :class="labelClass">Forme juridique</label>
                                    <select v-model="formulaire.forme_juridique" :class="inputClass">
                                        <option value="">-- Sélectionner --</option>
                                        <option v-for="option in formeJuridiqueOptions" :key="option" :value="option">{{ option }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label :class="labelClass">Catégorie fournisseur</label>
                                    <input
                                        v-model="formulaire.categorie_fournisseur"
                                        type="text"
                                        list="categories-fournisseur"
                                        :class="inputClass"
                                        placeholder="Ex : Matières premières"
                                    />
                                    <datalist id="categories-fournisseur">
                                        <option v-for="categorie in categories" :key="categorie" :value="categorie"></option>
                                    </datalist>
                                </div>
                                <div class="md:col-span-2">
                                    <label :class="labelClass">Secteur d’activité</label>
                                    <input
                                        v-model="formulaire.secteur_activite"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Ex : Commerce, BTP, Industrie..."
                                    />
                                </div>
                                <div>
                                    <label :class="labelClass">Date de création</label>
                                    <input v-model="formulaire.date_creation_entreprise" type="date" :class="inputClass" />
                                </div>
                            </div>
                        </div>

                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                    <IdCard class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Identification légale</h3>
                                    <p class="text-[11px] text-slate-400">Références fiscales et registres officiels.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass">NUI</label>
                                    <input v-model="formulaire.nui" type="text" :class="inputClass" placeholder="Numéro Unique d'Identification" />
                                </div>
                                <div>
                                    <label :class="labelClass">SIRET</label>
                                    <input v-model="formulaire.siret" type="text" :class="inputClass" placeholder="Numéro SIRET" />
                                </div>
                                <div>
                                    <label :class="labelClass">RCCM</label>
                                    <input v-model="formulaire.rcc" type="text" :class="inputClass" placeholder="Registre du commerce" />
                                </div>
                                <div>
                                    <label :class="labelClass">Numéro contribuable</label>
                                    <input v-model="formulaire.numero_contribuable" type="text" :class="inputClass" placeholder="Numéro fiscal" />
                                </div>
                                <div>
                                    <label :class="labelClass">Code fournisseur</label>
                                    <input
                                        v-model="formulaire.code_fournisseur"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Code fournisseur interne"
                                    />
                                </div>
                                <div>
                                    <label :class="labelClass">Code interne</label>
                                    <input v-model="formulaire.code" type="text" :class="inputClass" placeholder="Auto (FOU-000001)" />
                                    <p class="mt-1 text-[11px] text-slate-400">Laisser vide pour générer automatiquement.</p>
                                </div>
                            </div>
                        </div>

                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-600">
                                    <Hash class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Compte comptable</h3>
                                    <p class="text-[11px] text-slate-400">Rattachement du fournisseur au plan comptable.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label :class="labelClass">Compte collectif (commun)</label>
                                    <div class="relative">
                                        <input
                                            ref="compteInput"
                                            v-model="compteRecherche"
                                            type="text"
                                            role="combobox"
                                            aria-autocomplete="list"
                                            aria-controls="comptes-collectifs-fournisseur"
                                            :aria-expanded="compteOuvert"
                                            :class="[inputClass, 'pr-10']"
                                            placeholder="Ex : 401100 ou Fournisseurs"
                                            @focus="ouvrirCompte"
                                            @click="ouvrirCompte"
                                            @input="surSaisieCompte"
                                            @keydown="surToucheCompte"
                                        />
                                        <button
                                            ref="compteToggle"
                                            type="button"
                                            tabindex="-1"
                                            aria-label="Afficher les comptes collectifs"
                                            class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-400 transition-colors hover:text-emerald-600"
                                            @click="basculerCompte"
                                        >
                                            <ChevronDown
                                                class="h-4 w-4 transition-transform duration-200"
                                                :class="compteOuvert ? 'rotate-180' : ''"
                                            />
                                        </button>
                                    </div>
                                    <p
                                        v-if="formulaire.compte_collectif"
                                        class="mt-1.5 flex items-center gap-1 text-[11px] font-medium text-emerald-700"
                                    >
                                        <Check class="h-3 w-3" />
                                        {{ libelleCompteCollectif }}
                                    </p>
                                    <p class="mt-1 text-[11px] text-slate-400">Compte général commun à tous les fournisseurs (ex : 401000).</p>
                                    <Teleport to="body">
                                        <Transition name="compte-pop">
                                            <div
                                                v-if="compteOuvert"
                                                id="comptes-collectifs-fournisseur"
                                                ref="comptePanel"
                                                role="listbox"
                                                class="fixed z-[2000] overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-lg ring-1 shadow-slate-900/10 ring-slate-900/5"
                                                :style="compteStyle"
                                            >
                                                <div class="max-h-52 overflow-y-auto overscroll-contain p-1">
                                                    <button
                                                        v-for="(compte, index) in comptesFiltres"
                                                        :key="compte.numero"
                                                        type="button"
                                                        role="option"
                                                        :aria-selected="compte.numero === formulaire.compte_collectif"
                                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left transition-colors"
                                                        :class="index === compteIndex ? 'bg-emerald-50' : 'hover:bg-slate-50'"
                                                        @mouseenter="compteIndex = index"
                                                        @click="choisirCompte(compte)"
                                                    >
                                                        <span
                                                            class="rounded-md px-1.5 py-0.5 font-mono text-[11px] font-semibold"
                                                            :class="
                                                                compte.numero === formulaire.compte_collectif
                                                                    ? 'bg-emerald-100 text-emerald-700'
                                                                    : 'bg-slate-100 text-slate-500'
                                                            "
                                                        >
                                                            {{ compte.numero }}
                                                        </span>
                                                        <span class="min-w-0 flex-1 truncate text-xs text-slate-600">{{ compte.libelle }}</span>
                                                        <Check
                                                            v-if="compte.numero === formulaire.compte_collectif"
                                                            class="h-3.5 w-3.5 shrink-0 text-emerald-600"
                                                        />
                                                    </button>
                                                    <p v-if="comptesFiltres.length === 0" class="px-3 py-5 text-center text-xs text-slate-400">
                                                        Aucun compte ne correspond à « {{ compteRecherche }} »
                                                    </p>
                                                </div>
                                                <div
                                                    v-if="comptesFiltres.length > 0"
                                                    class="flex items-center justify-between border-t border-slate-100 bg-slate-50/80 px-3 py-1 text-[10px] text-slate-400"
                                                >
                                                    <span>{{ comptesFiltres.length }} compte(s)</span>
                                                    <span class="font-medium">↑↓ puis Entrée</span>
                                                </div>
                                            </div>
                                        </Transition>
                                    </Teleport>
                                </div>
                                <div>
                                    <label :class="labelClass">Compte du tiers (auxiliaire)</label>
                                    <input v-model="formulaire.compte_auxiliaire" type="text" :class="inputClass" placeholder="Ex : 40100001" />
                                    <p class="mt-1 text-[11px] text-slate-400">Numéro de compte propre à ce fournisseur (un par fournisseur).</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else-if="activeFormTab === 'coordonnees'" class="space-y-4">
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-600">
                                    <MapPin class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Adresse principale</h3>
                                    <p class="text-[11px] text-slate-400">Localisation géographique et postale du fournisseur.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div class="md:col-span-2">
                                    <label :class="labelClass">Adresse</label>
                                    <input
                                        v-model="formulaire.adresse"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Adresse complète du fournisseur"
                                    />
                                </div>
                                <div>
                                    <label :class="labelClass">Ville</label>
                                    <select v-model="formulaire.ville_id" :class="inputClass">
                                        <option value="">-- Sélectionner une ville --</option>
                                        <option v-for="ville in villes" :key="ville.id" :value="ville.id">
                                            {{ ville.nom }}{{ ville.pays ? ` (${ville.pays})` : '' }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label :class="labelClass">Pays</label>
                                    <input v-model="formulaire.pays" type="text" :class="inputClass" placeholder="Ex : Cameroun" />
                                </div>
                                <div>
                                    <label :class="labelClass">Région</label>
                                    <input v-model="formulaire.region" type="text" :class="inputClass" placeholder="Ex : Littoral" />
                                </div>
                                <div>
                                    <label :class="labelClass">Département</label>
                                    <input v-model="formulaire.departement" type="text" :class="inputClass" placeholder="Ex : Wouri" />
                                </div>
                                <div>
                                    <label :class="labelClass">Quartier</label>
                                    <input v-model="formulaire.quartier" type="text" :class="inputClass" placeholder="Quartier" />
                                </div>
                                <div>
                                    <label :class="labelClass">Rue</label>
                                    <input v-model="formulaire.rue" type="text" :class="inputClass" placeholder="Rue / avenue" />
                                </div>
                                <div>
                                    <label :class="labelClass">Code postal</label>
                                    <input v-model="formulaire.code_postal" type="text" :class="inputClass" placeholder="Code postal" />
                                </div>
                                <div>
                                    <label :class="labelClass">BP</label>
                                    <input v-model="formulaire.bp" type="text" :class="inputClass" placeholder="Ex : BP 1234 Douala" />
                                </div>
                                <div class="md:col-span-3">
                                    <label :class="labelClass">Adresse de facturation</label>
                                    <textarea
                                        v-model="formulaire.adresse_facturation"
                                        rows="2"
                                        :class="inputClass"
                                        placeholder="Adresse utilisée sur les factures fournisseur..."
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-600">
                                    <Contact class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Contacts</h3>
                                    <p class="text-[11px] text-slate-400">Canaux de communication du fournisseur.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass">Téléphone</label>
                                    <input v-model="formulaire.telephone" type="tel" :class="inputClass" placeholder="Numéro principal" />
                                </div>
                                <div>
                                    <label :class="labelClass">Téléphone 2</label>
                                    <input v-model="formulaire.telephone_2" type="tel" :class="inputClass" placeholder="Numéro secondaire" />
                                </div>
                                <div>
                                    <label :class="labelClass">WhatsApp</label>
                                    <input v-model="formulaire.whatsapp" type="tel" :class="inputClass" placeholder="Numéro WhatsApp" />
                                </div>
                                <div>
                                    <label :class="labelClass">Fax</label>
                                    <input v-model="formulaire.fax" type="tel" :class="inputClass" placeholder="Numéro fax" />
                                </div>
                                <div>
                                    <label :class="labelClass">E-mail</label>
                                    <input v-model="formulaire.email" type="email" :class="inputClass" placeholder="exemple@email.com" />
                                </div>
                                <div>
                                    <label :class="labelClass">Site web</label>
                                    <input v-model="formulaire.site_web" type="url" :class="inputClass" placeholder="https://..." />
                                </div>
                            </div>
                        </div>

                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-100 text-orange-600">
                                    <UserPlus class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Contact principal</h3>
                                    <p class="text-[11px] text-slate-400">Personne de référence chez le fournisseur.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label :class="labelClass">Nom du contact</label>
                                    <input v-model="formulaire.contact_nom" type="text" :class="inputClass" placeholder="Nom complet du contact" />
                                </div>
                                <div>
                                    <label :class="labelClass">Fonction</label>
                                    <input
                                        v-model="formulaire.contact_fonction"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Ex : Directeur commercial"
                                    />
                                </div>
                            </div>
                        </div>

                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                    <UsersRound class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Contact secondaire</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass">Nom</label>
                                    <input v-model="formulaire.contact_2_nom" type="text" :class="inputClass" placeholder="Nom du second contact" />
                                </div>
                                <div>
                                    <label :class="labelClass">Téléphone</label>
                                    <input v-model="formulaire.contact_2_tel" type="tel" :class="inputClass" placeholder="Téléphone" />
                                </div>
                                <div>
                                    <label :class="labelClass">E-mail</label>
                                    <input v-model="formulaire.contact_2_email" type="email" :class="inputClass" placeholder="exemple@email.com" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else-if="activeFormTab === 'financier'" class="space-y-4">
                        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-5">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                    <Wallet class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-emerald-900">Conditions & crédit</h3>
                                    <p class="text-[11px] text-emerald-700/70">Modalités de règlement, échéances et plafonds du fournisseur.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass">Mode de paiement</label>
                                    <select v-model="formulaire.mode_paiement" :class="inputClass">
                                        <option value="">-- Sélectionner --</option>
                                        <option
                                            v-if="
                                                formulaire.mode_paiement && !modesPaiement.some((mode) => mode.libelle === formulaire.mode_paiement)
                                            "
                                            :value="formulaire.mode_paiement"
                                        >
                                            {{ formulaire.mode_paiement }}
                                        </option>
                                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.libelle">
                                            {{ mode.icone ? `${mode.icone} ` : '' }}{{ mode.libelle }}
                                        </option>
                                    </select>
                                    <p v-if="modesPaiement.length === 0" class="mt-1 text-[11px] text-amber-600">
                                        Aucun mode de paiement actif. Ajoutez-en dans « Modes de Paiement ».
                                    </p>
                                </div>
                                <div>
                                    <label :class="labelClass">Conditions de paiement</label>
                                    <input
                                        v-model="formulaire.conditions_paiement"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Ex : 30 jours fin de mois"
                                    />
                                </div>
                                <div>
                                    <label :class="labelClass">Délai d’échéance (jours)</label>
                                    <input v-model.number="formulaire.delai_echeance" type="number" min="0" :class="inputClass" />
                                </div>
                                <div>
                                    <label :class="labelClass">Plafond de crédit (FCFA)</label>
                                    <input v-model.number="formulaire.plafond_credit" type="number" min="0" step="0.01" :class="inputClass" />
                                </div>
                                <div>
                                    <label :class="labelClass">Statut du crédit</label>
                                    <select v-model="formulaire.statut_credit" :class="inputClass">
                                        <option v-for="option in statutCreditOptions" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label :class="labelClass">Minimum de commande (FCFA)</label>
                                    <input v-model.number="formulaire.minimum_commande" type="number" min="0" step="0.01" :class="inputClass" />
                                </div>
                                <div>
                                    <label :class="labelClass">Escompte de paiement (%)</label>
                                    <input
                                        v-model.number="formulaire.escompte_paiement"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        :class="inputClass"
                                    />
                                </div>
                                <div>
                                    <label :class="labelClass">Pénalité de retard (%)</label>
                                    <input
                                        v-model.number="formulaire.penalite_retard"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        :class="inputClass"
                                    />
                                </div>
                                <div class="flex items-end">
                                    <label
                                        class="flex w-full cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3"
                                    >
                                        <input
                                            v-model="formulaire.blocage_automatique"
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        <span class="text-sm font-medium text-slate-700">Blocage automatique</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                    <Landmark class="h-4 w-4" />
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Coordonnées bancaires</h3>
                                    <p class="text-[11px] text-slate-400">Informations de règlement et de virement.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label :class="labelClass">Banque</label>
                                    <input v-model="formulaire.banque" type="text" :class="inputClass" placeholder="Nom de la banque" />
                                </div>
                                <div>
                                    <label :class="labelClass">RIB</label>
                                    <input v-model="formulaire.rib" type="text" :class="inputClass" placeholder="Relevé d'identité bancaire" />
                                </div>
                                <div>
                                    <label :class="labelClass">IBAN</label>
                                    <input v-model="formulaire.iban" type="text" :class="inputClass" placeholder="IBAN" />
                                </div>
                                <div>
                                    <label :class="labelClass">Numéro de compte bancaire</label>
                                    <input
                                        v-model="formulaire.numero_compte_bancaire"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Numéro de compte"
                                    />
                                </div>
                            </div>
                        </div>

                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                                    <Percent class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Statut & notes</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label :class="labelClass">Statut du fournisseur</label>
                                    <select v-model="formulaire.statut" :class="inputClass">
                                        <option value="actif">Actif</option>
                                        <option value="inactif">Inactif</option>
                                    </select>
                                </div>
                                <div>
                                    <label :class="labelClass">Solde actuel</label>
                                    <input
                                        :value="formatMoney(formulaire.solde)"
                                        type="text"
                                        readonly
                                        :class="[inputClass, 'cursor-not-allowed bg-slate-100 text-slate-500']"
                                    />
                                </div>
                                <div class="md:col-span-2">
                                    <label :class="labelClass">Notes</label>
                                    <textarea
                                        v-model="formulaire.notes"
                                        rows="3"
                                        :class="inputClass"
                                        placeholder="Notes internes sur le fournisseur..."
                                    ></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        :disabled="saving"
                        @click="modalOuvert = false"
                    >
                        Annuler
                    </button>
                    <button
                        v-if="!formulaire.id"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:opacity-60"
                        :disabled="saving"
                        @click="enregistrer({ nouveau: true })"
                    >
                        <Plus class="h-4 w-4" />
                        {{ saving && enregistrerPuisNouveau ? 'Enregistrement...' : 'Nouveau' }}
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:opacity-60"
                        :disabled="saving"
                        @click="enregistrer()"
                    >
                        {{ saving && !enregistrerPuisNouveau ? 'Enregistrement...' : formulaire.id ? 'Mettre à jour' : 'Enregistrer' }}
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="erreurFormulaire"
            class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
            @click.self="erreurFormulaire = null"
        >
            <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200/60">
                <div class="flex items-start gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"
                            />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-slate-800">{{ erreurFormulaire.titre }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ erreurFormulaire.message }}</p>
                    </div>
                </div>
                <ul v-if="erreurFormulaire.details.length" class="mt-4 space-y-2 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">
                    <li v-for="(detail, index) in erreurFormulaire.details" :key="index" class="flex gap-2">
                        <span class="mt-0.5 text-rose-400">•</span>
                        <span>{{ detail }}</span>
                    </li>
                </ul>
                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
                        @click="erreurFormulaire = null"
                    >
                        Compris
                    </button>
                </div>
            </div>
        </div>

        <PlanTiersExportModal :show="planTiersOpen" type="fournisseurs" :filters="filtresPlanTiers" @close="planTiersOpen = false" />

        <div v-if="menuOuvert" class="fixed inset-0 z-[1990]" @click="menuOuvert = null"></div>
        <div
            v-if="menuOuvert"
            class="fixed z-[2000] w-44 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-xl shadow-slate-900/10"
            :style="{ top: menuOuvert.top + 'px', left: menuOuvert.left + 'px' }"
        >
            <button
                type="button"
                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                @click="modifierDepuisMenu"
            >
                <Pencil class="h-4 w-4 text-indigo-500" />
                Modifier
            </button>
            <button
                type="button"
                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-rose-600 transition hover:bg-rose-50"
                @click="supprimerDepuisMenu"
            >
                <Trash2 class="h-4 w-4" />
                Supprimer
            </button>
        </div>

        <AchatsConfirmModal
            :show="Boolean(suppression)"
            title="Supprimer le fournisseur"
            :message="`Confirmez la suppression de ${suppression?.nom ?? ''}. Un fournisseur lié à des ordres d’achat ne peut pas être supprimé.`"
            confirm-label="Supprimer"
            confirm-class="bg-rose-600 hover:bg-rose-700"
            :processing="saving"
            @cancel="suppression = null"
            @confirm="supprimer"
        />
    </div>
</template>

<style scoped>
.compte-pop-enter-active,
.compte-pop-leave-active {
    transition:
        opacity 0.15s ease,
        transform 0.15s ease;
}

.compte-pop-enter-from,
.compte-pop-leave-to {
    opacity: 0;
    transform: translateY(-4px) scale(0.98);
}
</style>
