type ArticleConditionne = {
    conditionnement?: string | null;
    conditionnement_nom?: string | null;
    unite?: string | null;
    conditionnement_libelle?: string | null;
    conditionnement_multiplicateur?: number | string | null;
    sous_conditionnement_nom?: string | null;
    sous_conditionnement_libelle?: string | null;
    sous_conditionnement_multiplicateur?: number | string | null;
    categorie?: { conditionnement?: string | null } | null;
};

export type ConditionnementArticle = {
    conditionnement: string;
    libelle: string;
    multiplicateur: number;
    sousConditionnement: {
        conditionnement: string;
        libelle: string;
        multiplicateur: number;
    } | null;
};

export function conditionnementArticle(article?: ArticleConditionne | null): ConditionnementArticle {
    const conditionnement =
        article?.conditionnement_nom || article?.categorie?.conditionnement || article?.conditionnement || article?.unite || 'Pack';
    const libelle = article?.conditionnement_libelle || conditionnement;
    const multiplicateurConfigure = Number(article?.conditionnement_multiplicateur);

    const sousNom = article?.sous_conditionnement_nom || '';
    const sousLibelle = article?.sous_conditionnement_libelle || sousNom;
    const sousMultiplicateur = Number(article?.sous_conditionnement_multiplicateur);
    const sousConditionnement =
        sousNom && Number.isFinite(sousMultiplicateur) && sousMultiplicateur >= 1
            ? { conditionnement: sousNom, libelle: sousLibelle, multiplicateur: sousMultiplicateur }
            : null;

    // Si le sous-conditionnement a multiplicateur 1, c'est l'unité de base réelle
    const libelleEffectif =
        sousConditionnement && sousConditionnement.multiplicateur === 1 && sousConditionnement.libelle ? sousConditionnement.libelle : libelle;

    if (Number.isFinite(multiplicateurConfigure) && multiplicateurConfigure >= 1) {
        return { conditionnement, libelle: libelleEffectif, multiplicateur: multiplicateurConfigure, sousConditionnement };
    }

    const multiplicateurHistorique = Number(
        String(libelleEffectif)
            .match(/(?:^|\D)(\d+(?:[.,]\d+)?)\s*$/)?.[1]
            ?.replace(',', '.'),
    );

    return {
        conditionnement,
        libelle: libelleEffectif,
        multiplicateur: Number.isFinite(multiplicateurHistorique) && multiplicateurHistorique >= 1 ? multiplicateurHistorique : 1,
        sousConditionnement,
    };
}

export function libelleConditionnementComplet(article?: ArticleConditionne | null): string {
    const details = conditionnementArticle(article);
    const conditionnement = details.conditionnement.trim();
    const sous = details.sousConditionnement;
    if (sous && !memeLibelle(sous.libelle || sous.conditionnement, conditionnement) && !memeLibelle(sous.conditionnement, conditionnement)) {
        return `${conditionnement} / ${sous.libelle || sous.conditionnement}`;
    }
    return conditionnement;
}

function memeLibelle(a: string, b: string): boolean {
    return normaliserLibelle(a) === normaliserLibelle(b);
}

export function uniteConditionnee(article: ArticleConditionne | null | undefined, type: 'piece' | 'pack'): string {
    return type === 'piece' ? 'Pièce' : conditionnementArticle(article).conditionnement;
}

export function conversionConditionnement(
    article: ArticleConditionne | null | undefined,
    quantite: number | string | null | undefined,
    multiplicateur?: number | string | null,
): string {
    const details = conditionnementArticle(article);
    const facteurEnregistre = Number(multiplicateur);
    const facteur = Number.isFinite(facteurEnregistre) && facteurEnregistre >= 1 ? facteurEnregistre : details.multiplicateur;
    const quantiteNumerique = Number(quantite) || 0;

    if (facteur <= 1) {
        return '';
    }

    const nomConditionnementNormalise = normaliserLibelle(details.conditionnement).replace(/[\s\-\/]?\d+(?:[.,]\d+)?$/, '');
    if (nomConditionnementNormalise === normaliserLibelle(details.libelle)) {
        return '';
    }

    return `— total : ${formaterNombre(quantiteNumerique * facteur)} ${details.libelle}`;
}

export function totalConditionnement(
    article: ArticleConditionne | null | undefined,
    quantite: number | string | null | undefined,
    multiplicateur?: number | string | null,
): string {
    return conversionConditionnement(article, quantite, multiplicateur);
}

function normaliserLibelle(libelle: string): string {
    return libelle.trim().toLocaleLowerCase('fr-FR');
}

function formaterNombre(nombre: number): string {
    return Number.isInteger(nombre) ? nombre.toFixed(0) : nombre.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
}
