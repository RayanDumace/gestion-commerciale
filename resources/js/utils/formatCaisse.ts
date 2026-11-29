export function formatMontant(montant: number | string | null | undefined): string {
    const valeur = typeof montant === 'number' ? montant : Number(String(montant ?? '').replace(/\s/g, '').replace('FCFA', '').trim());
    if (!Number.isFinite(valeur) || valeur === 0) {
        return '0 FCFA';
    }
    const signe = valeur < 0 ? '-' : '';
    return `${signe}${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.abs(valeur))} FCFA`;
}

export function typeMouvementLabel(type: string | null | undefined): string {
    const libelles: Record<string, string> = {
        encaissement: 'Encaissement',
        entree: 'Encaissement',
        'Entrée': 'Encaissement',
        decaissement: 'Décaissement',
        Decaissement: 'Décaissement',
        sortie: 'Décaissement',
        Sortie: 'Décaissement',
        avance: 'Avance',
        transfert: 'Transfert',
        Transfert: 'Transfert',
    };
    return (type && libelles[type]) || type || 'Mouvement';
}

export function statutMouvementLabel(statut: string | null | undefined): string {
    const libelles: Record<string, string> = {
        valide: 'Validé',
        Valide: 'Validé',
        Validé: 'Validé',
        en_attente: 'En attente',
        'En attente': 'En attente',
        rejete: 'Rejeté',
        Rejeté: 'Rejeté',
        annule: 'Annulé',
        Annulé: 'Annulé',
    };
    return (statut && libelles[statut]) || statut || 'Inconnu';
}

export function estEnAttente(statut: string | null | undefined): boolean {
    return statut === 'en_attente' || statut === 'En attente';
}

export function estValide(statut: string | null | undefined): boolean {
    return statut === 'valide' || statut === 'Valide' || statut === 'Validé';
}

export function estEntree(type: string | null | undefined): boolean {
    return ['encaissement', 'entree', 'Entrée'].includes(String(type));
}

export function estSortie(type: string | null | undefined): boolean {
    return ['decaissement', 'Decaissement', 'sortie', 'Sortie', 'avance'].includes(String(type));
}

export function classeType(type: string | null | undefined): string {
    if (estEntree(type)) return 'bg-emerald-100 text-emerald-700';
    if (estSortie(type)) return 'bg-rose-100 text-rose-700';
    if (String(type) === 'transfert' || String(type) === 'Transfert') return 'bg-violet-100 text-violet-700';
    return 'bg-slate-100 text-slate-600';
}

export function classeStatut(statut: string | null | undefined): string {
    if (estValide(statut)) return 'bg-emerald-100 text-emerald-700';
    if (estEnAttente(statut)) return 'bg-amber-100 text-amber-700';
    if (statut === 'rejete' || statut === 'Rejeté') return 'bg-rose-100 text-rose-700';
    if (statut === 'annule' || statut === 'Annulé') return 'bg-slate-200 text-slate-600';
    return 'bg-slate-100 text-slate-500';
}
