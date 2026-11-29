<?php

namespace App\Traits;

use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

trait FiltersByAgency
{
    /**
     * Appliquer le filtre par agence selon le rôle de l'utilisateur
     *
     * @param  string  $agenceColumn  Le nom de la colonne agence_id dans la table (par défaut 'agence_id')
     */
    public function scopeFilterByAgency(Builder $query, string $agenceColumn = 'agence_id'): Builder
    {
        $user = Auth::user();

        if (! $user) {
            // Si pas d'utilisateur authentifié, ne rien retourner
            return $query->whereRaw('1 = 0');
        }

        // Super Admin ou Superviseur : voir toutes les agences
        if ($user->canViewAllAgencies()) {
            return $query; // Pas de filtre, voir tout
        }

        // Utilisateur simple : voir uniquement son agence
        $agenceId = $user->getAgenceId();

        if (! $agenceId) {
            // Si l'utilisateur n'a pas d'agence, ne rien retourner
            return $query->whereRaw('1 = 0');
        }

        // Les clés entières ont été supprimées sur les tables synchronisées :
        // utiliser la colonne UUID lorsque le schéma courant la contient.
        $table = $query->getModel()->getTable();
        $uuidColumn = match ($agenceColumn) {
            'entrepot_id' => 'entrepot_uuid',
            'agence_id' => 'agence_uuid',
            default => null,
        };

        if ($uuidColumn !== null && Schema::hasColumn($table, $uuidColumn)) {
            return $query->where($uuidColumn, UuidForeignKeyResolver::uuidForId('agences', $agenceId));
        }

        return $query->where($agenceColumn, $agenceId);
    }

    /**
     * Appliquer le filtre par agence avec possibilité de forcer un filtre spécifique
     * Utile quand on veut permettre un filtre manuel en plus du filtre automatique
     *
     * @param  int|null  $forcedAgencyId  Si fourni, utilise cet ID au lieu du filtre automatique
     * @param  string  $agenceColumn  Le nom de la colonne agence_id dans la table
     */
    public function scopeFilterByAgencyOrForced(Builder $query, ?int $forcedAgencyId = null, string $agenceColumn = 'agence_id'): Builder
    {
        // Si un filtre forcé est fourni, l'utiliser
        if ($forcedAgencyId !== null) {
            $table = $query->getModel()->getTable();
            $uuidColumn = match ($agenceColumn) {
                'entrepot_id' => 'entrepot_uuid',
                'agence_id' => 'agence_uuid',
                default => null,
            };

            if ($uuidColumn !== null && Schema::hasColumn($table, $uuidColumn)) {
                return $query->where($uuidColumn, UuidForeignKeyResolver::uuidForId('agences', $forcedAgencyId));
            }

            return $query->where($agenceColumn, $forcedAgencyId);
        }

        // Sinon, appliquer le filtre automatique
        return $this->scopeFilterByAgency($query, $agenceColumn);
    }
}
