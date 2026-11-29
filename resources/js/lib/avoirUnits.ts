import { conditionnementArticle } from './conditionnement';

type LigneAvoir = Record<string, any>;

export function conditionnementAvoir(ligne: LigneAvoir) {
    const article = conditionnementArticle(ligne?.article || ligne);
    return {
        conditionnement: ligne?.conditionnement || article.conditionnement,
        libelle: ligne?.conditionnement_libelle || article.libelle,
        multiplicateur: Number(ligne?.multiplicateur_retour ?? ligne?.multiplicateur) || article.multiplicateur,
    };
}

export function prixUnitaireAvoir(ligne: LigneAvoir): number {
    if (ligne.prix_unitaire_retour != null) return Number(ligne.prix_unitaire_retour);
    const quantite = Number(ligne.quantite_avoir);
    return quantite > 0 && ligne.montant_ht != null ? Number(ligne.montant_ht) / quantite : Number(ligne.prix_unitaire || 0);
}

export function formaterNombreAvoir(valeur: number | string | null | undefined, maximumFractionDigits = 4): string {
    const nombre = typeof valeur === 'string' ? Number(valeur.replace(/\s/g, '').replace(',', '.')) : Number(valeur);
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits }).format(Number.isFinite(nombre) ? nombre : 0);
}
