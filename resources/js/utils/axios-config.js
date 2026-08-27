import axiosInstance from '../lib/axios';
import { redirectTo } from './url';

// Configuration globale d'Axios pour l'authentification
export const setupAxiosAuth = () => {
    // Cette fonction est maintenant obsolète car axiosInstance est déjà configuré dans lib/axios.js
    // On garde cette fonction pour la compatibilité mais elle ne fait plus rien
    // car axiosInstance est déjà configuré avec le baseURL et les intercepteurs CSRF
    
    // Ajouter un intercepteur pour gérer les erreurs 401
    axiosInstance.interceptors.response.use(
        (response) => response,
        (error) => {
            if (error.response?.status === 401) {
                // Redirection vers la page de connexion avec le chemin de base
                setTimeout(() => {
                    redirectTo('/login');
                }, 2000);
            }
            return Promise.reject(error);
        },
    );
};

// Fonction utilitaire pour vérifier l'authentification
export const checkAuth = async() => {
    try {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        if (!token) {
            throw new Error('Token CSRF manquant');
        }

        // Test simple pour vérifier l'authentification en utilisant axiosInstance
        await axiosInstance.get('/banques', {
            params: { page: 1 },
            timeout: 5000,
        });

        return true;
    } catch (error) {
        return false;
    }
};

// Réexporter redirectTo depuis url.js pour la compatibilité
export { redirectTo } from './url';

export default axiosInstance;