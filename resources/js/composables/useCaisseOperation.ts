import axiosInstance from '@/lib/axios';
import { computed, reactive, ref, watch } from 'vue';
import { useCaisseWorkspace } from './useCaisseWorkspace';

export type TypeOperation = 'encaissement' | 'decaissement';

type FormulaireOperation = {
    caisse_id: string | number;
    caissier_id: string | number;
    montant: string | number;
    description: string;
    date_operation: string;
    document: string;
    motif: string;
    statut: 'valide' | 'en_attente';
};

function dateLocale(): string {
    const maintenant = new Date();
    const decalage = maintenant.getTimezoneOffset() * 60000;
    return new Date(maintenant.getTime() - decalage).toISOString().slice(0, 16);
}

export function useCaisseOperation(type: TypeOperation) {
    const espace = useCaisseWorkspace();
    const libelle = type === 'encaissement' ? 'encaissement' : 'décaissement';

    const form = reactive<FormulaireOperation>({
        caisse_id: '',
        caissier_id: '',
        montant: '',
        description: '',
        date_operation: dateLocale(),
        document: '',
        motif: '',
        statut: 'valide',
    });

    const etape = ref(1);
    const enCours = ref(false);
    const erreurs = reactive<Record<string, string>>({});
    const brouillonsRestaurés = new Set<string>();

    const cleBrouillon = computed(() => `caisse.brouillon.${type}.${espace.contexte.selection.caisse_id ?? 'global'}`);

    const montantSaisi = computed(() => Number(String(form.montant).replace(/\s/g, '').replace('FCFA', '').trim()) || 0);
    const estSortie = computed(() => type === 'decaissement');
    const soldeProjete = computed(() => {
        const solde = espace.soldeActuel.value;
        if (!montantSaisi.value) {
            return solde;
        }
        return estSortie.value ? solde - montantSaisi.value : solde + montantSaisi.value;
    });
    const depassement = computed(() => estSortie.value && montantSaisi.value > espace.soldeActuel.value);

    const doublonDocument = ref<any>(null);
    let timerDoublon: ReturnType<typeof setTimeout> | null = null;

    watch(
        () => form.document,
        (valeur) => {
            if (timerDoublon) {
                clearTimeout(timerDoublon);
            }
            const reference = String(valeur || '').trim();
            if (!reference) {
                doublonDocument.value = null;
                return;
            }
            timerDoublon = setTimeout(async () => {
                try {
                    const reponse = await axiosInstance.get('/mouvements-caisse', { params: { document: reference } });
                    const liste = Array.isArray(reponse.data) ? reponse.data : [];
                    doublonDocument.value =
                        liste.find((mouvement: any) => String(mouvement.document || '').trim().toLowerCase() === reference.toLowerCase()) || null;
                } catch {
                    doublonDocument.value = null;
                }
            }, 250);
        },
        { immediate: true },
    );

    function effacerErreurs(): void {
        Object.keys(erreurs).forEach((cle) => delete erreurs[cle]);
    }

    function sauvegarderBrouillon(): void {
        if (!brouillonsRestaurés.has(cleBrouillon.value) || typeof localStorage === 'undefined') {
            return;
        }
        try {
            localStorage.setItem(cleBrouillon.value, JSON.stringify({ ...form }));
        } catch {
            // Stockage indisponible : le brouillon reste en mémoire.
        }
    }

    function restaurerBrouillon(): void {
        if (brouillonsRestaurés.has(cleBrouillon.value) || typeof localStorage === 'undefined') {
            return;
        }
        try {
            const brut = localStorage.getItem(cleBrouillon.value);
            if (brut) {
                const donnees = JSON.parse(brut);
                Object.assign(form, donnees);
            }
        } catch {
            // Brouillon illisible : on repart d'un formulaire vierge.
        }
        brouillonsRestaurés.add(cleBrouillon.value);
    }

    function initialiserDepuisContexte(): void {
        const caissesAgence = espace.caissesAgence.value;
        const caisseValide = caissesAgence.some((caisse: any) => String(caisse.id) === String(form.caisse_id));
        if (!caisseValide && espace.contexte.selection.caisse_id) {
            form.caisse_id = espace.contexte.selection.caisse_id;
        }
        const caissierValide = espace.contexte.caissiers.some(
            (caissier: any) =>
                String(caissier.id) === String(form.caissier_id) &&
                (!espace.contexte.selection.agence_id || String(caissier.agence_id) === String(espace.contexte.selection.agence_id)),
        );
        if (!caissierValide && espace.contexte.selection.caissier_id) {
            form.caissier_id = espace.contexte.selection.caissier_id;
        }
    }

    watch(
        () => [espace.contexte.selection.caisse_id, espace.contexte.selection.caissier_id],
        () => {
            restaurerBrouillon();
            initialiserDepuisContexte();
        },
        { immediate: true },
    );

    let timerBrouillon: ReturnType<typeof setTimeout> | null = null;
    watch(
        () => ({ ...form }),
        () => {
            if (timerBrouillon) {
                clearTimeout(timerBrouillon);
            }
            timerBrouillon = setTimeout(sauvegarderBrouillon, 350);
        },
        { deep: true },
    );

    function validerEtape(numero: number): boolean {
        effacerErreurs();
        if (numero === 1) {
            if (!form.caisse_id) erreurs.caisse_id = 'Sélectionnez une caisse.';
            if (!form.caissier_id) erreurs.caissier_id = 'Sélectionnez un caissier.';
            if (!form.date_operation) erreurs.date_operation = 'Indiquez la date d’opération.';
        }
        if (numero === 2) {
            if (montantSaisi.value <= 0) erreurs.montant = 'Le montant doit être supérieur à zéro.';
            if (depassement.value) erreurs.montant = 'Le montant dépasse le solde disponible dans la caisse.';
            if (!String(form.description || '').trim()) erreurs.description = 'La description est obligatoire.';
            if (estSortie.value && !String(form.motif || '').trim()) erreurs.motif = 'Le motif est obligatoire pour un décaissement.';
        }
        return Object.keys(erreurs).length === 0;
    }

    function allerEtapeSuivante(): void {
        if (!validerEtape(etape.value)) {
            return;
        }
        etape.value = Math.min(3, etape.value + 1);
    }

    function allerEtapePrecedente(): void {
        etape.value = Math.max(1, etape.value - 1);
    }

    function appliquerDocument(document: any): void {
        const reference = String(document?.reference || '').trim();
        form.document = reference;
        if (!String(form.description || '').trim()) {
            form.description = `${type === 'encaissement' ? 'Encaissement' : 'Décaissement'} sur ${document?.type || 'document'} ${reference}`;
        }
        const montant = Number(document?.montant);
        if (!montantSaisi.value && Number.isFinite(montant) && montant > 0) {
            form.montant = montant.toFixed(2);
        }
        if (estSortie.value && !String(form.motif || '').trim()) {
            form.motif = `Règlement ${document?.type || 'document'} ${reference}`;
        }
        espace.notifier(`Document ${reference} associé à l’opération.`);
    }

    async function soumettre(): Promise<boolean> {
        if (!validerEtape(1) || !validerEtape(2)) {
            etape.value = erreurs.caisse_id || erreurs.caissier_id || erreurs.date_operation ? 1 : 2;
            return false;
        }
        enCours.value = true;
        try {
            const response = await axiosInstance.post(`/mouvements-caisse/${type}`, {
                ...form,
                caisse_id: form.caisse_id || espace.contexte.selection.caisse_id,
                caissier_id: form.caissier_id || espace.contexte.selection.caissier_id,
                montant: montantSaisi.value,
            });
            espace.notifier(response.data?.message || `${libelle[0].toUpperCase()}${libelle.slice(1)} enregistré avec succès.`);
            if (typeof localStorage !== 'undefined') {
                try {
                    localStorage.removeItem(cleBrouillon.value);
                } catch {
                    // Ignore.
                }
            }
            brouillonsRestaurés.delete(cleBrouillon.value);
            reinitialiser();
            await espace.rafraichirTout();
            return true;
        } catch (error: any) {
            console.error(`Erreur lors de l’enregistrement de l’${libelle}:`, error);
            espace.notifier(error.response?.data?.message || `Impossible d’enregistrer l’${libelle}.`, 'error');
            return false;
        } finally {
            enCours.value = false;
        }
    }

    function reinitialiser(): void {
        form.caisse_id = espace.contexte.selection.caisse_id ?? '';
        form.caissier_id = espace.contexte.selection.caissier_id ?? '';
        form.montant = '';
        form.description = '';
        form.date_operation = dateLocale();
        form.document = '';
        form.motif = '';
        form.statut = 'valide';
        etape.value = 1;
        effacerErreurs();
    }

    return {
        form,
        etape,
        enCours,
        erreurs,
        libelle,
        type,
        estSortie,
        montantSaisi,
        soldeProjete,
        depassement,
        doublonDocument,
        allerEtapeSuivante,
        allerEtapePrecedente,
        appliquerDocument,
        soumettre,
        reinitialiser,
    };
}
