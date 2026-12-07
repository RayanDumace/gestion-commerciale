import { onBeforeUnmount, reactive } from 'vue';

export type ToastType = 'success' | 'error' | 'warning';

export type ToastState = {
    show: boolean;
    message: string;
    type: ToastType;
};

export const STATUTS_ACHAT: Record<string, { label: string; classe: string }> = {
    brouillon: { label: 'Brouillon', classe: 'bg-slate-100 text-slate-600' },
    en_attente_validation: { label: 'En attente de validation', classe: 'bg-amber-100 text-amber-700' },
    valide: { label: 'Validé', classe: 'bg-sky-100 text-sky-700' },
    rejete: { label: 'Rejeté', classe: 'bg-rose-100 text-rose-700' },
    partiellement_recu: { label: 'Partiellement reçu', classe: 'bg-indigo-100 text-indigo-700' },
    recu: { label: 'Reçu', classe: 'bg-emerald-100 text-emerald-700' },
    cloture: { label: 'Clôturé', classe: 'bg-slate-200 text-slate-700' },
    annule: { label: 'Annulé', classe: 'bg-rose-100 text-rose-700' },
};

export const MODES_REGLEMENT: Record<string, string> = {
    comptant: 'Comptant',
    avance: 'Avance',
    credit: 'Crédit fournisseur',
};

export const MODES_PAIEMENT: Record<string, string> = {
    espece: 'Espèces',
    cheque: 'Chèque',
    virement: 'Virement',
    mobile: 'Mobile money',
    carte: 'Carte',
};

export function useAchats() {
    const toast = reactive<ToastState>({ show: false, message: '', type: 'success' });
    let toastTimer: ReturnType<typeof setTimeout> | null = null;

    function showToast(message: string, type: ToastType = 'success'): void {
        toast.message = message;
        toast.type = type;
        toast.show = true;
        if (toastTimer) {
            clearTimeout(toastTimer);
        }
        toastTimer = setTimeout(() => {
            toast.show = false;
        }, 3500);
    }

    function apiMessage(error: unknown, fallback = 'Une erreur est survenue.'): string {
        const response = (error as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })?.response;
        const errors = response?.data?.errors;
        if (errors) {
            const first = Object.values(errors).flat().filter(Boolean)[0];
            if (first) {
                return first;
            }
        }
        return response?.data?.message || fallback;
    }

    function formatMoney(value: unknown): string {
        const amount = Number(value ?? 0);
        return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number.isFinite(amount) ? amount : 0) + ' FCFA';
    }

    function formatDate(value: unknown): string {
        if (!value) {
            return '—';
        }
        const date = new Date(String(value));
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('fr-FR');
    }

    function statutLabel(statut: unknown): string {
        return STATUTS_ACHAT[String(statut)]?.label ?? String(statut ?? '—');
    }

    function statutClasse(statut: unknown): string {
        return STATUTS_ACHAT[String(statut)]?.classe ?? 'bg-slate-100 text-slate-600';
    }

    onBeforeUnmount(() => {
        if (toastTimer) {
            clearTimeout(toastTimer);
        }
    });

    return { toast, showToast, apiMessage, formatMoney, formatDate, statutLabel, statutClasse };
}
