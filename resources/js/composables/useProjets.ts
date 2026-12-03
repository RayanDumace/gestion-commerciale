import axiosInstance from '@/lib/axios';
import type { BoardData, GanttData, ProjetData } from '@/types/projets';

type Params = Record<string, unknown>;

function extraireDonnees<T>(reponse: unknown): T {
    const data = (reponse as { data?: unknown })?.data;

    if (data && typeof data === 'object' && 'data' in (data as Record<string, unknown>)) {
        return (data as { data: T }).data;
    }

    return data as T;
}

export function useProjets() {
    const listProjets = async (params: Params = {}): Promise<{ data: ProjetData[]; meta: Record<string, number> }> => {
        const reponse = await axiosInstance.get('/api/projets', { params });
        return reponse.data as { data: ProjetData[]; meta: Record<string, number> };
    };

    const getProjet = async (uuid: string): Promise<{ projet: ProjetData; resume: ProjetData['resume'] }> => {
        const reponse = await axiosInstance.get(`/api/projets/${uuid}`);
        return reponse.data as { projet: ProjetData; resume: ProjetData['resume'] };
    };

    const getCodes = async (type = 'projet'): Promise<string> => {
        const reponse = await axiosInstance.get(`/api/projets/codes/${type}`);
        return reponse.data.code as string;
    };

    const createProjet = async (payload: Params): Promise<{ message: string; projet: ProjetData }> => {
        const reponse = await axiosInstance.post('/api/projets', payload);
        return reponse.data;
    };

    const updateProjet = async (uuid: string, payload: Params) => {
        const reponse = await axiosInstance.put(`/api/projets/${uuid}`, payload);
        return reponse.data;
    };

    const supprimerProjet = async (uuid: string) => {
        const reponse = await axiosInstance.delete(`/api/projets/${uuid}`);
        return reponse.data;
    };

    const demarrerProjet = async (uuid: string) => {
        const reponse = await axiosInstance.post(`/api/projets/${uuid}/demarrer`);
        return reponse.data;
    };

    const annulerProjet = async (uuid: string, motif: string) => {
        const reponse = await axiosInstance.post(`/api/projets/${uuid}/annuler`, { motif_annulation: motif });
        return reponse.data;
    };

    const arreterProjet = async (uuid: string, motif?: string) => {
        const reponse = await axiosInstance.post(`/api/projets/${uuid}/arreter`, { motif: motif ?? '' });
        return reponse.data;
    };

    const archiverProjet = async (uuid: string) => {
        const reponse = await axiosInstance.post(`/api/projets/${uuid}/archiver`);
        return reponse.data;
    };

    const desarchiverProjet = async (uuid: string) => {
        const reponse = await axiosInstance.post(`/api/projets/${uuid}/desarchiver`);
        return reponse.data;
    };

    const clonerProjet = async (uuid: string) => {
        const reponse = await axiosInstance.post(`/api/projets/${uuid}/cloner`);
        return reponse.data;
    };

    const addEtape = async (projetUuid: string, payload: Params) => {
        const reponse = await axiosInstance.post(`/api/projets/${projetUuid}/etapes`, payload);
        return reponse.data;
    };

    const updateEtape = async (uuid: string, payload: Params) => {
        const reponse = await axiosInstance.put(`/api/projets/etapes/${uuid}`, payload);
        return reponse.data;
    };

    const deleteEtape = async (uuid: string) => {
        const reponse = await axiosInstance.delete(`/api/projets/etapes/${uuid}`);
        return reponse.data;
    };

    const addTache = async (etapeUuid: string, payload: Params) => {
        const reponse = await axiosInstance.post(`/api/projets/etapes/${etapeUuid}/taches`, payload);
        return reponse.data;
    };

    const updateTache = async (uuid: string, payload: Params) => {
        const reponse = await axiosInstance.put(`/api/projets/taches/${uuid}`, payload);
        return reponse.data;
    };

    const deleteTache = async (uuid: string) => {
        const reponse = await axiosInstance.delete(`/api/projets/taches/${uuid}`);
        return reponse.data;
    };

    const affecterTache = async (uuid: string, payload: Params) => {
        const reponse = await axiosInstance.post(`/api/projets/taches/${uuid}/affecter`, payload);
        return reponse.data;
    };

    const attribuerArticles = async (uuid: string, articles: unknown[]) => {
        const reponse = await axiosInstance.post(`/api/projets/taches/${uuid}/articles`, { articles });
        return reponse.data;
    };

    const demarrerTache = async (uuid: string) => {
        const reponse = await axiosInstance.post(`/api/projets/taches/${uuid}/demarrer`);
        return reponse.data;
    };

    const cloturerTache = async (uuid: string, payload: Params) => {
        const reponse = await axiosInstance.post(`/api/projets/taches/${uuid}/cloturer`, payload);
        return reponse.data;
    };

    const changerStatutTache = async (uuid: string, statut: string) => {
        const reponse = await axiosInstance.post(`/api/projets/taches/${uuid}/statut`, { statut });
        return reponse.data;
    };

    const getDocuments = async (uuid: string) => {
        const reponse = await axiosInstance.get(`/api/projets/taches/${uuid}/documents`);
        return reponse.data;
    };

    const getGantt = async (uuid: string): Promise<GanttData> => {
        const reponse = await axiosInstance.get(`/api/projets/${uuid}/gantt`);
        return reponse.data as GanttData;
    };

    const getBoard = async (uuid: string): Promise<BoardData> => {
        const reponse = await axiosInstance.get(`/api/projets/${uuid}/board`);
        return reponse.data as BoardData;
    };

    const getAgences = async (): Promise<Array<Record<string, unknown>>> => {
        const reponse = await axiosInstance.get('/agences');
        return extraireDonnees<Array<Record<string, unknown>>>(reponse) ?? [];
    };

    const getUtilisateurs = async (): Promise<Array<Record<string, unknown>>> => {
        const reponse = await axiosInstance.get('/api/security/users');
        return extraireDonnees<Array<Record<string, unknown>>>(reponse) ?? [];
    };

    const getArticles = async (): Promise<Array<Record<string, unknown>>> => {
        const reponse = await axiosInstance.get('/articles', { params: { per_page: 500 } });
        return extraireDonnees<Array<Record<string, unknown>>>(reponse) ?? [];
    };

    return {
        listProjets,
        getProjet,
        getCodes,
        createProjet,
        updateProjet,
        supprimerProjet,
        demarrerProjet,
        annulerProjet,
        arreterProjet,
        archiverProjet,
        desarchiverProjet,
        clonerProjet,
        addEtape,
        updateEtape,
        deleteEtape,
        addTache,
        updateTache,
        deleteTache,
        affecterTache,
        attribuerArticles,
        demarrerTache,
        cloturerTache,
        changerStatutTache,
        getDocuments,
        getGantt,
        getBoard,
        getAgences,
        getUtilisateurs,
        getArticles,
    };
}
