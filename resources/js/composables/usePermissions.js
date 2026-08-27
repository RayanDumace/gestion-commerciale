import {
    ref,
    computed
} from 'vue';
import axiosInstance from '../lib/axios';
import { getPermissionsForMenuLabel } from '@/utils/menuPermissions';

// État global des permissions
const userPermissions = ref([]);
const userRoles = ref([]);
const isLoading = ref(false);
const userAuthenticatableType = ref(null);

export function usePermissions() {
    /**
     * Charger les permissions de l'utilisateur connecté
     */
    const loadUserPermissions = async () => {
        if (isLoading.value) return;

        isLoading.value = true;
        try {
            // Essayer de récupérer l'utilisateur depuis l'API
            let currentUserEmail = null;
            try {
                const userResponse = await axiosInstance.get('/api/user');
                currentUserEmail = userResponse.data?.email;
                // Mettre à jour authenticatable_type depuis l'API si disponible
                if (userResponse.data?.authenticatable_type !== undefined) {
                    userAuthenticatableType.value = userResponse.data.authenticatable_type || null;
                }
            } catch (apiError) {
                console.warn('API /api/user non disponible:', apiError.message);
                // Si l'API échoue, on utilisera les données déjà initialisées via initializeFromProps
            }

            // Si l'email n'est pas disponible depuis l'API, essayer depuis les props Inertia
            // Pour les root users, on peut continuer sans email car le menu fonctionne déjà
            if (!currentUserEmail) {
                console.warn('Impossible de récupérer l\'email depuis l\'API');
                // Pour les root users, on peut continuer sans email car le menu fonctionne déjà
                if (userAuthenticatableType.value === null) {
                    console.log('Root user détecté, chargement des permissions ignoré (menu déjà disponible)');
                    isLoading.value = false;
                    return;
                }
                // Si ce n'est pas un root user et qu'on n'a pas d'email, on ne peut pas continuer
                console.warn('Impossible de récupérer l\'email de l\'utilisateur, arrêt du chargement');
                isLoading.value = false;
                return;
            }

            // Récupérer tous les utilisateurs et trouver celui qui correspond
            const response = await axiosInstance.get('/api/security/users');
            const currentUser = response.data.find(user => user.email === currentUserEmail);

            if (currentUser) {
                userPermissions.value = Array.isArray(currentUser.permissions) ? currentUser.permissions : [];
                userRoles.value = Array.isArray(currentUser.roles) ? currentUser.roles : [];
                userAuthenticatableType.value = currentUser.authenticatable_type || null;
                console.log('Utilisateur connecté:', currentUserEmail);
                console.log('Données utilisateur complètes:', currentUser);
                console.log('Permissions chargées:', userPermissions.value.length, 'permissions');
                console.log('Rôles chargés:', userRoles.value.length, 'rôles');
                console.log('Authenticatable type:', userAuthenticatableType.value);
                console.log('Détail permissions:', userPermissions.value);
                console.log('Détail rôles:', userRoles.value);
            } else {
                console.warn('Utilisateur non trouvé dans la liste des utilisateurs');
                console.log('Liste complète des utilisateurs:', response.data);
                // Ne pas vider les données si c'est un root user
                if (userAuthenticatableType.value === null) {
                    console.log('Utilisateur root détecté, conservation des données');
                } else {
                    userPermissions.value = [];
                    userRoles.value = [];
                }
            }
        } catch (error) {
            console.error('Erreur lors du chargement des permissions:', error);
            // En cas d'erreur, ne pas vider les données si c'est un root user
            if (userAuthenticatableType.value !== null) {
                userPermissions.value = [];
                userRoles.value = [];
            }
        } finally {
            isLoading.value = false;
        }
    };

    /**
     * Vérifier si l'utilisateur a une permission spécifique
     */
    const hasPermission = (permissionName) => {
        // Les super admins ont toutes les permissions
        if (isSuperAdmin.value) {
            return true;
        }
        
        // Vérifier si les permissions sont chargées
        if (!userPermissions.value || !Array.isArray(userPermissions.value) || !userPermissions.value.length) {
            console.log(`hasPermission('${permissionName}'): Permissions non chargées`, {
                userPermissions: userPermissions.value,
                isLoading: isLoading.value,
                permissionsCount: userPermissions.value?.length || 0
            });
            return false;
        }

        const hasPermissionResult = userPermissions.value.some(permission =>
            permission.name === permissionName
        );
        
        if (!hasPermissionResult) {
            console.log(`hasPermission('${permissionName}'): Permission non trouvée`, {
                permissionsAvailable: userPermissions.value.map(p => p.name),
                permissionSearched: permissionName
            });
        }
        
        return hasPermissionResult;
    };

    /**
     * Vérifier si l'utilisateur a un rôle spécifique
     */
    const hasRole = (roleName) => {
        if (!userRoles.value || !Array.isArray(userRoles.value) || !userRoles.value.length) return false;

        return userRoles.value.some(role =>
            role.name === roleName
        );
    };

    /**
     * Vérifier si l'utilisateur est un super administrateur
     */
    const isSuperAdmin = computed(() => {
        // Un utilisateur est super admin s'il a le rôle super_admin
        const hasSuperAdminRole = hasRole('super_admin');
        
        // OU si c'est un root user (sans authenticatable_type) - comme le backend
        // Cela permet au premier utilisateur d'avoir les privilèges même si le rôle n'est pas encore assigné
        const isRootUser = userAuthenticatableType.value === null || userAuthenticatableType.value === '';
        
        const result = hasSuperAdminRole || isRootUser;
        console.log('isSuperAdmin check:', {
            userRoles: Array.isArray(userRoles.value) ? userRoles.value.map(r => r.name) : [],
            userPermissions: Array.isArray(userPermissions.value) ? userPermissions.value.map(p => p.name) : [],
            hasSuperAdminRole,
            isRootUser,
            authenticatableType: userAuthenticatableType.value,
            isLoading: isLoading.value,
            result
        });
        return result;
    });

    /**
     * Obtenir toutes les permissions de l'utilisateur
     */
    const getAllPermissions = computed(() => {
        return Array.isArray(userPermissions.value) ? userPermissions.value.map(p => p.name) : [];
    });

    /**
     * Obtenir tous les rôles de l'utilisateur
     */
    const getAllRoles = computed(() => {
        return Array.isArray(userRoles.value) ? userRoles.value.map(r => r.name) : [];
    });

    /**
     * Vérifier si l'utilisateur peut accéder à une vue spécifique
     */
    const canView = (viewName) => {
        // Les super admins peuvent tout voir
        if (isSuperAdmin.value) return true;

        // S'assurer que viewName est une chaîne
        if (typeof viewName !== 'string') {
            console.warn('canView: viewName doit être une chaîne', viewName);
            return false;
        }

        // Paramètre réseau nécessite la permission view.parametre_reseau
        if (viewName === 'Paramètre réseau') {
            return hasPermission('view.parametre_reseau');
        }

        // Utiliser la fonction centralisée de menuPermissions.js
        // Elle gère à la fois les mappings spéciaux et la génération automatique
        const permissions = getPermissionsForMenuLabel(viewName);
        if (permissions.length > 0) {
            const hasAnyPermission = permissions.some(permission => hasPermission(permission));
            console.log(`canView: "${viewName}" → vérifie: [${permissions.join(', ')}] → ${hasAnyPermission ? '✅ AUTORISÉ' : '❌ REFUSÉ'}`);
            return hasAnyPermission;
        }

        // Vérifier les permissions spécifiques
        let permissionName = viewName.toLowerCase()
            .replace(/\s*'\s*/g, '_') // Espaces + apostrophe + espaces → underscore
            .replace(/\s+/g, '_') // Espaces → underscores
            .replace(/\//g, '_') // Slash → underscore
            .replace(/→/g, '_') // Flèche → underscore
            .replace(/é/g, 'e') // é → e
            .replace(/è/g, 'e') // è → e
            .replace(/ê/g, 'e') // ê → e
            .replace(/à/g, 'a') // à → a
            .replace(/â/g, 'a') // â → a
            .replace(/ç/g, 'c') // ç → c
            .replace(/ù/g, 'u') // ù → u
            .replace(/ô/g, 'o') // ô → o
            .replace(/î/g, 'i') // î → i
            .replace(/ï/g, 'i') // ï → i
            .replace(/ü/g, 'u') // ü → u
            .replace(/ö/g, 'o'); // ö → o

        permissionName = `view.${permissionName}`;

        console.log(`canView: "${viewName}" → "${permissionName}"`);
        return hasPermission(permissionName);
    };

    /**
     * Filtrer les éléments du menu selon les permissions
     * Retourne une nouvelle structure de menu avec seulement les éléments autorisés
     */
    const filterMenuItems = (menuItems) => {
        console.log('filterMenuItems called, isSuperAdmin:', isSuperAdmin.value, 'userRoles:', userRoles.value);
        console.log('userPermissions:', Array.isArray(userPermissions.value) ? userPermissions.value.map(p => p.name) : []);
        console.log('authenticatableType:', userAuthenticatableType.value, 'isLoading:', isLoading.value);

        // Les super admins (avec le rôle super_admin) voient tout le menu
        if (isSuperAdmin.value) {
            console.log('Super admin détecté (rôle super_admin), retour du menu complet');
            return menuItems;
        }

        // Si les données sont en cours de chargement, afficher un menu minimal
        if (isLoading.value) {
            console.log('Chargement en cours, menu minimal affiché');
            return menuItems.filter(item => {
                // Afficher seulement les éléments de base pendant le chargement
                return item.label === 'Tableau de Bord';
            });
        }

        // Si pas encore de données chargées après le chargement, menu vide (sécurité)
        // Le menu s'affiche uniquement selon les rôles et permissions réels de l'utilisateur
        if ((!Array.isArray(userRoles.value) || userRoles.value.length === 0) &&
            (!Array.isArray(userPermissions.value) || userPermissions.value.length === 0)) {
            console.log('⚠️ Aucune donnée chargée (rôles/permissions), menu vide pour sécurité');
            return [];
        }

        console.log('🔍 Filtrage du menu pour utilisateur normal');
        console.log('📊 État actuel:', {
            permissionsCount: Array.isArray(userPermissions.value) ? userPermissions.value.length : 0,
            rolesCount: Array.isArray(userRoles.value) ? userRoles.value.length : 0,
            permissions: Array.isArray(userPermissions.value) ? userPermissions.value.map(p => p.name) : [],
            roles: Array.isArray(userRoles.value) ? userRoles.value.map(r => r.name) : []
        });

        /**
         * Fonction récursive pour filtrer les éléments et leurs enfants
         */
        const filterItemRecursive = (item) => {
            // Si c'est une chaîne, vérifier la permission
            if (typeof item === 'string') {
                return canView(item) ? item : null;
            }

            // Si c'est un objet avec des enfants
            if (item.children && Array.isArray(item.children)) {
                // Filtrer récursivement tous les enfants
                const filteredChildren = item.children
                    .map(child => filterItemRecursive(child))
                    .filter(child => child !== null);

                // Si après filtrage, il reste des enfants, retourner l'élément avec les enfants filtrés
                if (filteredChildren.length > 0) {
                    console.log(`  📊 '${item.label}': ${filteredChildren.length} enfant(s) autorisé(s) sur ${item.children.length}`);
                    return {
                        ...item,
                        children: filteredChildren
                    };
                } else {
                    console.log(`  ❌ '${item.label}': Aucun enfant autorisé, section masquée`);
                    return null;
                }
            }

            // Si c'est un objet sans enfants, vérifier la permission sur le label
            if (item.label) {
                const hasAccess = canView(item.label);
                console.log(`  📋 '${item.label}': ${hasAccess ? '✅ AUTORISÉ' : '❌ REFUSÉ'}`);
                return hasAccess ? item : null;
            }

            return null;
        };

        // Filtrer tous les éléments du menu
        const filteredItems = menuItems
            .map(item => {
                console.log(`🔍 Vérification de l'élément: "${item.label || item}"`);
                return filterItemRecursive(item);
            })
            .filter(item => item !== null);

        console.log(`✅ Menu filtré: ${filteredItems.length} élément(s) sur ${menuItems.length}`);
        return filteredItems;
    };

    /**
     * Obtenir les permissions par module
     */
    const getPermissionsByModule = computed(() => {
        const grouped = {};
        if (Array.isArray(userPermissions.value)) {
            userPermissions.value.forEach(permission => {
                const module = permission.module || 'Autres';
                if (!grouped[module]) {
                    grouped[module] = [];
                }
                grouped[module].push(permission);
            });
        }
        return grouped;
    });

    /**
     * Vérifier si l'utilisateur a des permissions pour un module
     */
    const hasModuleAccess = (moduleName) => {
        if (isSuperAdmin.value) return true;

        if (!Array.isArray(userPermissions.value)) return false;

        return userPermissions.value.some(permission =>
            permission.module === moduleName
        );
    };

    /**
     * Recharger les permissions
     */
    const refreshPermissions = async () => {
        await loadUserPermissions();
    };

    /**
     * Initialiser authenticatable_type depuis les props Inertia
     * Cette fonction doit être appelée depuis un composant Vue qui a accès à usePage()
     */
    const initializeFromProps = (user) => {
        if (user) {
            userAuthenticatableType.value = user.authenticatable_type || null;
            console.log('Authenticatable type initialisé depuis props:', userAuthenticatableType.value);
            // Si c'est un root user, on peut aussi initialiser les rôles/permissions depuis les props si disponibles
            if (userAuthenticatableType.value === null && user.roles) {
                userRoles.value = Array.isArray(user.roles) ? user.roles : [];
            }
            if (userAuthenticatableType.value === null && user.permissions) {
                userPermissions.value = Array.isArray(user.permissions) ? user.permissions : [];
            }
        }
    };

    /**
     * Déconnecter l'utilisateur (vider les permissions)
     */
    const clearPermissions = () => {
        userPermissions.value = [];
        userRoles.value = [];
        userAuthenticatableType.value = null;
    };

    // Charger les permissions au démarrage
    loadUserPermissions();

    // Debug: Ajouter un délai pour s'assurer que les permissions se chargent
    setTimeout(() => {
        console.log('🔍 DEBUG: Vérification des permissions après 2 secondes');
        console.log('Permissions chargées:', Array.isArray(userPermissions.value) ? userPermissions.value.length : 0);
        console.log('Rôles chargés:', Array.isArray(userRoles.value) ? userRoles.value.length : 0);
        console.log('Détail des permissions:', Array.isArray(userPermissions.value) ? userPermissions.value.map(p => p.name) : []);
    }, 2000);

    return {
        // État
        userPermissions: computed(() => userPermissions.value),
        userRoles: computed(() => userRoles.value),
        isLoading: computed(() => isLoading.value),

        // Méthodes
        loadUserPermissions,
        hasPermission,
        hasRole,
        isSuperAdmin,
        getAllPermissions,
        getAllRoles,
        canView,
        filterMenuItems,
        getPermissionsByModule,
        hasModuleAccess,
        refreshPermissions,
        clearPermissions,
        initializeFromProps,
    };
}

/**
 * Helper pour vérifier les permissions dans les composants
 */
export function usePermissionCheck() {
    const {
        hasPermission,
        hasRole,
        isSuperAdmin,
        canView
    } = usePermissions();

    return {
        hasPermission,
        hasRole,
        isSuperAdmin,
        canView,
    };
}

/**
 * Helper pour filtrer les éléments du menu
 */
export function useMenuFilter() {
    const {
        filterMenuItems,
        canView,
        initializeFromProps
    } = usePermissions();

    return {
        filterMenuItems,
        canView,
        initializeFromProps,
    };
}