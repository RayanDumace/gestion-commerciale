/**
 * Génère automatiquement les noms de permissions depuis la structure du menu
 * Convention: {resource}.{action}
 * 
 * Exemples:
 * - "Créer Entrée stock" -> ["entree_stock.create"]
 * - "Action Articles" -> ["articles.action"]
 * - "Afficher Familles articles" -> ["familles_articles.view"]
 */

/**
 * Convertit un label de menu en nom de ressource
 * @param {string} label - Le label du menu (ex: "Entrée stock", "Familles articles")
 * @returns {string} - Le nom de ressource (ex: "entree_stock", "familles_articles")
 */
function labelToResource(label) {
    return label
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '') // Supprime les accents
        .replace(/\s+/g, '_') // Remplace les espaces par des underscores
        .replace(/[^a-z0-9_]/g, ''); // Supprime les caractères spéciaux
}

/**
 * Détecte l'action depuis le label du menu
 * @param {string} label - Le label du menu (ex: "Créer Entrée stock", "Action Articles")
 * @returns {string|null} - L'action détectée ("create", "action", "view") ou null
 */
function detectAction(label) {
    const lowerLabel = label.toLowerCase();
    
    if (lowerLabel.includes('créer') || lowerLabel.includes('creer')) {
        return 'create';
    }
    if (lowerLabel.includes('action')) {
        return 'action';
    }
    if (lowerLabel.includes('afficher')) {
        return 'view';
    }
    
    return null;
}

/**
 * Extrait le nom de ressource depuis un label de menu
 * @param {string} label - Le label du menu (ex: "Créer Entrée stock")
 * @returns {string|null} - Le nom de ressource (ex: "entree_stock") ou null
 */
function extractResource(label) {
    // Supprime les préfixes d'action
    let resourceLabel = label
        .replace(/^(Créer|Action|Afficher)\s+/i, '')
        .trim();
    
    // Cas spéciaux pour les ressources composées
    const specialCases = {
        'entrée stock': 'entree_stock',
        'sortie stock': 'sortie_stock',
        'liste mouvements': 'liste_mouvements',
        'familles articles': 'familles_articles',
    };
    
    const lowerResource = resourceLabel.toLowerCase();
    if (specialCases[lowerResource]) {
        return specialCases[lowerResource];
    }
    
    return labelToResource(resourceLabel);
}

/**
 * Génère le nom de permission depuis un label de menu
 * @param {string} label - Le label du menu (ex: "Créer Entrée stock")
 * @returns {string[]} - Tableau de permissions (ex: ["entree_stock.create"])
 */
export function generatePermissionFromMenuLabel(label) {
    if (!label || typeof label !== 'string') {
        return [];
    }
    
    const action = detectAction(label);
    const resource = extractResource(label);
    
    if (!action || !resource) {
        return [];
    }
    
    return [`${resource}.${action}`];
}

/**
 * Génère automatiquement les permissions pour tous les éléments d'un menu
 * @param {Array} menuItems - Structure du menu (peut être récursive)
 * @returns {Object} - Mapping des labels vers les permissions
 */
export function generatePermissionsFromMenu(menuItems) {
    const mapping = {};
    
    function processMenuItems(items, path = []) {
        if (!Array.isArray(items)) {
            return;
        }
        
        items.forEach((item) => {
            if (typeof item === 'string') {
                // C'est un élément de menu simple
                const permissions = generatePermissionFromMenuLabel(item);
                if (permissions.length > 0) {
                    mapping[item] = permissions;
                }
            } else if (item.label && item.children) {
                // C'est un élément avec des enfants
                processMenuItems(item.children, [...path, item.label]);
            }
        });
    }
    
    processMenuItems(menuItems);
    
    return mapping;
}
