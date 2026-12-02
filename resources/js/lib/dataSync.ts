/**
 * Bus de synchronisation des données entre fenêtres.
 *
 * Modèle lecture / écriture :
 * - une mutation publie les tags qu'elle modifie (ex. `factures`, `stock:12`) ;
 * - une fenêtre s'abonne aux tags qu'elle affiche ;
 * - elle n'est rafraîchie que si les deux ensembles se croisent.
 *
 * Aucun tag global `*`, aucun polling : le coût est proportionnel au nombre
 * de fenêtres réellement concernées par la mutation.
 */

export type DataTag = string;

type TagSource = DataTag[] | (() => DataTag[]);

type DataChangeListener = {
    tags: TagSource;
    handler: (matchedTags: DataTag[], sourceWindowId: string | null) => void;
};

const listeners = new Set<DataChangeListener>();

let mutationSourceWindowId: string | null = null;

/**
 * Identifie la fenêtre qui a déclenché la prochaine mutation.
 * Appelé au pointerdown/focusin dans FloatingWindow.
 */
export function setMutationSource(windowId: string | null): void {
    mutationSourceWindowId = windowId;
}

export function getMutationSource(): string | null {
    return mutationSourceWindowId;
}

function readTags(source: TagSource): DataTag[] {
    return typeof source === 'function' ? source() : source;
}

function tagType(tag: DataTag): string {
    const separator = tag.indexOf(':');

    return separator === -1 ? tag : tag.slice(0, separator);
}

function tagId(tag: DataTag): string | null {
    const separator = tag.indexOf(':');

    return separator === -1 ? null : tag.slice(separator + 1);
}

/**
 * Deux tags se croisent si :
 * - ils sont identiques ;
 * - l'événement est de type large (`factures`) et le lecteur affiche un id (`factures:42`) ;
 * - l'événement est précis (`factures:42`) et le lecteur affiche le type (`factures`) ou le même id.
 */
function matches(eventTag: DataTag, readTag: DataTag): boolean {
    if (eventTag === readTag) {
        return true;
    }

    if (tagType(eventTag) !== tagType(readTag)) {
        return false;
    }

    const eventId = tagId(eventTag);
    const readId = tagId(readTag);

    if (eventId === null) {
        return true;
    }

    return readId === null || readId === eventId;
}

export function normalizeTags(tags: DataTag[]): DataTag[] {
    return [...new Set(tags.map((tag) => tag.trim()).filter(Boolean))];
}

/**
 * Publie les données modifiées par une mutation.
 * `sourceWindowId` permet à la fenêtre émettrice d'ignorer son propre événement
 * (elle a déjà rechargé ses données après son action).
 */
export function notifyDataChanged(tags: DataTag[], sourceWindowId: string | null = getMutationSource()): void {
    const changedTags = normalizeTags(tags);

    if (changedTags.length === 0) {
        return;
    }

    listeners.forEach((listener) => {
        const matchedTags = changedTags.filter((eventTag) => readTags(listener.tags).some((readTag) => matches(eventTag, readTag)));

        if (matchedTags.length > 0) {
            listener.handler(matchedTags, sourceWindowId);
        }
    });
}

export function subscribeDataChanged(
    tags: TagSource,
    handler: (matchedTags: DataTag[], sourceWindowId: string | null) => void,
): () => void {
    const listener: DataChangeListener = { tags, handler };

    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

/**
 * Lit l'en-tête X-Data-Changed posé par le middleware Laravel.
 */
export function parseDataChangedHeader(header: unknown): DataTag[] {
    if (Array.isArray(header)) {
        return normalizeTags(header.flatMap((value) => String(value).split(',')));
    }

    if (typeof header !== 'string' || header.trim() === '') {
        return [];
    }

    return normalizeTags(header.split(','));
}

type FallbackRule = {
    method?: string;
    pattern: RegExp;
    tags: DataTag[];
};

/**
 * Filet de sécurité si l'en-tête n'est pas lisible (redirection Inertia,
 * réponse proxifiée, etc.). Les effets restent ciblés par type de ressource.
 */
const fallbackRules: FallbackRule[] = [
    { method: 'POST', pattern: /^(?:api\/)?(?:new-)?factures$/i, tags: ['factures', 'stock', 'creances', 'clients', 'comptabilite'] },
    { method: 'POST', pattern: /^vente-articles$/i, tags: ['factures', 'stock', 'creances', 'clients', 'comptabilite'] },
    { method: 'POST', pattern: /^factures-vente-direct\/paiement$/i, tags: ['factures', 'creances', 'clients', 'encaissements', 'caisses', 'reglements'] },
    { method: 'POST', pattern: /^api\/factures\/creances\/paiement$/i, tags: ['factures', 'creances', 'clients', 'encaissements', 'caisses', 'reglements'] },
    { pattern: /^(?:api\/)?(?:new-)?factures(?:\/|$)/i, tags: ['factures'] },
    { pattern: /^factures(?:\/|$)/i, tags: ['factures'] },
    { method: 'POST', pattern: /^(?:api\/)?(?:new-)?proformas?$/i, tags: ['proformas', 'clients'] },
    { pattern: /^(?:api\/)?(?:new-)?proformas?(?:\/|$)/i, tags: ['proformas'] },
    { method: 'POST', pattern: /^avoirs$/i, tags: ['avoirs', 'clients', 'creances', 'factures', 'comptabilite'] },
    { pattern: /^avoirs(?:\/|$)/i, tags: ['avoirs'] },
    { pattern: /^api\/bons-commande(?:\/|$)/i, tags: ['bons-commandes', 'clients'] },
    { method: 'POST', pattern: /^bordereaux-livraison$/i, tags: ['bordereaux', 'livraisons'] },
    { pattern: /^bordereaux-livraison(?:\/|$)/i, tags: ['bordereaux', 'livraisons'] },
    { pattern: /^conversions-bordereau-facture(?:\/|$)/i, tags: ['bordereaux', 'factures', 'livraisons'] },
    { pattern: /^(?:api\/)?livraisons(?:\/|$)/i, tags: ['livraisons'] },
    { pattern: /^suivi-livraisons(?:\/|$)/i, tags: ['livraisons'] },
    { method: 'POST', pattern: /^entrees-stock(?:\/|$)/i, tags: ['entrees-stock', 'stock', 'articles'] },
    { method: 'POST', pattern: /^sorties-stock(?:\/|$)/i, tags: ['sorties-stock', 'stock', 'articles'] },
    { pattern: /^inventaire(?:\/|$)/i, tags: ['inventaires', 'stock'] },
    { pattern: /^mouvements-caisse\/decaissement$/i, tags: ['decaissements', 'mouvements-caisse', 'caisses', 'tresorerie'] },
    { pattern: /^mouvements-caisse\/encaissement$/i, tags: ['encaissements', 'mouvements-caisse', 'caisses', 'tresorerie'] },
    { pattern: /^mouvements-caisse(?:\/|$)/i, tags: ['mouvements-caisse', 'caisses', 'tresorerie'] },
    { pattern: /^cloture-journaliere(?:\/|$)/i, tags: ['cloture-journaliere', 'mouvements-caisse', 'caisses', 'tresorerie'] },
    { pattern: /^reglements(?:\/|$)/i, tags: ['reglements', 'creances', 'factures', 'encaissements', 'caisses'] },
    { pattern: /^api\/suivi-creances(?:\/|$)/i, tags: ['creances', 'factures', 'clients'] },
    { pattern: /^(?:api\/)?caisses(?:\/|$)/i, tags: ['caisses'] },
    { pattern: /^(?:api\/bancaire\/)?banques(?:\/|$)/i, tags: ['banques'] },
    { pattern: /^(?:api\/bancaire\/)?comptes-bancaires(?:\/|$)/i, tags: ['banques'] },
    { pattern: /^(?:api\/bancaire\/)?operations-bancaires(?:\/|$)/i, tags: ['operations-bancaires', 'banques', 'tresorerie'] },
    { pattern: /^clients(?:\/|$)/i, tags: ['clients'] },
    { pattern: /^articles(?:\/|$)/i, tags: ['articles'] },
    { pattern: /^(?:api\/)?categories(?:\/|$)/i, tags: ['categories-articles', 'articles'] },
    { pattern: /^api\/(?:ordres-production|productions|ecritures-comptables-production|matieres-premieres|marchandises)/i, tags: ['production'] },
    { pattern: /^api\/projets(?:\/|$)/i, tags: ['projets', 'stock'] },
    { pattern: /^api\/sync\/sync-all$/i, tags: ['import'] },
];

function normalizePath(url: string): string {
    return url
        .replace(/^https?:\/\/[^/]+/i, '')
        .replace(/^\/+/, '')
        .split('?')[0]
        .split('#')[0];
}

/**
 * Retrouve les tags d'une requête quand l'en-tête serveur est absent.
 */
export function resolveTagsFromRequest(method: string, url: string): DataTag[] {
    const path = normalizePath(url ?? '');
    const normalizedMethod = (method ?? '').toUpperCase();

    for (const rule of fallbackRules) {
        if (rule.method && rule.method !== normalizedMethod) {
            continue;
        }

        if (rule.pattern.test(path)) {
            return rule.tags;
        }
    }

    return [];
}
