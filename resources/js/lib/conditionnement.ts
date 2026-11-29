type ArticleConditionne = {
    conditionnement?: string | null;
    conditionnement_nom?: string | null;
    unite?: string | null;
    conditionnement_libelle?: string | null;
    conditionnement_multiplicateur?: number | string | null;
    categorie?: { conditionnement?: string | null } | null;
};

export type ConditionnementArticle = {
    conditionnement: string;
    libelle: string;
    multiplicateur: number;
};

export function conditionnementArticle(article?: ArticleConditionne | null): ConditionnementArticle {
    const conditionnement =
        article?.conditionnement_nom || article?.categorie?.conditionnement || article?.conditionnement || article?.unite || 'Pack';
    const libelle = article?.conditionnement_libelle || conditionnement;
    const multiplicateurConfigure = Number(article?.conditionnement_multiplicateur);

    if (Number.isFinite(multiplicateurConfigure) && multiplicateurConfigure >= 1) {
        return { conditionnement, libelle, multiplicateur: multiplicateurConfigure };
    }

    const multiplicateurHistorique = Number(
        String(libelle)
            .match(/(?:^|\D)(\d+(?:[.,]\d+)?)\s*$/)?.[1]
            ?.replace(',', '.'),
    );

    return {
        conditionnement,
        libelle,
        multiplicateur: Number.isFinite(multiplicateurHistorique) && multiplicateurHistorique >= 1 ? multiplicateurHistorique : 1,
    };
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
