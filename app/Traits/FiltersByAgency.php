<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait FiltersByAgency
{
    /**
     * Appliquer le filtre par agence selon le rôle de l'utilisateur
     * 
     * @param Builder $query
     * @param string $agenceColumn Le nom de la colonne agence_id dans la table (par défaut 'agence_id')
     * @return Builder
     */
    public function scopeFilterByAgency(Builder $query, string $agenceColumn = 'agence_id'): Builder
    {
        $user = Auth::user();

        if (!$user) {
            // Si pas d'utilisateur authentifié, ne rien retourner
            return $query->whereRaw('1 = 0');
        }

        // Super Admin ou Superviseur : voir toutes les agences
        if ($user->canViewAllAgencies()) {
            return $query; // Pas de filtre, voir tout
        }

        // Utilisateur simple : voir uniquement son agence
        $agenceId = $user->getAgenceId();
        
        if ($agenceId) {
            // Si la colonne est 'entrepot_id', utiliser entrepot_id, sinon agence_id
            // Note: entrepot_id et agence_id sont souvent la même chose dans ce système
            if ($agenceColumn === 'entrepot_id') {
                return $query->where('entrepot_id', $agenceId);
            }
            return $query->where($agenceColumn, $agenceId);
        }

        // Si l'utilisateur n'a pas d'agence, ne rien retourner
        return $query->whereRaw('1 = 0');
    }

    /**
     * Appliquer le filtre par agence avec possibilité de forcer un filtre spécifique
     * Utile quand on veut permettre un filtre manuel en plus du filtre automatique
     * 
     * @param Builder $query
     * @param int|null $forcedAgencyId Si fourni, utilise cet ID au lieu du filtre automatique
     * @param string $agenceColumn Le nom de la colonne agence_id dans la table
     * @return Builder
     */
    public function scopeFilterByAgencyOrForced(Builder $query, ?int $forcedAgencyId = null, string $agenceColumn = 'agence_id'): Builder
    {
        // Si un filtre forcé est fourni, l'utiliser
        if ($forcedAgencyId !== null) {
            return $query->where($agenceColumn, $forcedAgencyId);
        }

        // Sinon, appliquer le filtre automatique
        return $this->scopeFilterByAgency($query, $agenceColumn);
    }
}

