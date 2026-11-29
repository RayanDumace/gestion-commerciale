<?php

namespace App\Services;

use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CaisseAccessService
{
    public function isRestricted(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return false;
        }

        if ($user->hasRole('superviseur_caissier') || $user->hasRole('superviseur_caisse')) {
            return false;
        }

        $caissier = $this->resolveCaissier($user);
        if ($caissier) {
            return in_array($caissier->role, ['caissier', 'chef_caisse'], true);
        }

        // Fallback RBAC direct sur le user
        return $user->hasRole('caissier') || $user->hasRole('chef_caisse');
    }

    public function resolveCaissier(?User $user): ?Caissier
    {
        if (! $user) {
            return null;
        }

        if ($user->relationLoaded('authenticatable')) {
            $auth = $user->authenticatable;
        } else {
            $auth = $user->authenticatable;
        }

        return $auth instanceof Caissier ? $auth : null;
    }

    /**
     * @return array<int, int>
     */
    public function assignedCaisseIds(?User $user): array
    {
        $caissier = $this->resolveCaissier($user);
        if (! $caissier) {
            return [];
        }

        return $caissier->getAssignedCaisseIds();
    }

    public function hasAssignedCaisses(?User $user): bool
    {
        $caissier = $this->resolveCaissier($user);
        if (! $caissier) {
            return false;
        }

        return $caissier->hasAssignedCaisses();
    }

    /**
     * Applique la restriction aux caisses attribuées pour les rôles limités.
     */
    public function applyAssignedCaisseScope(Builder $query, ?User $user, string $column = 'caisses.id'): Builder
    {
        if (! $this->isRestricted($user)) {
            return $query;
        }

        $ids = $this->assignedCaisseIds($user);
        if (empty($ids)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($column, $ids);
    }

    /**
     * Vérifie si l'utilisateur peut accéder à la caisse.
     */
    public function canAccessCaisse(?User $user, int|string|null $caisseId): bool
    {
        if ($caisseId === null || $caisseId === '') {
            return ! $this->isRestricted($user) || $this->hasAssignedCaisses($user);
        }

        if (! $this->isRestricted($user)) {
            return true;
        }

        return in_array((int) $caisseId, $this->assignedCaisseIds($user), true);
    }

    /**
     * @return Collection<int, Caisse>
     */
    public function accessibleCaisses(?User $user): Collection
    {
        $query = Caisse::query()->where('statut', 'active');
        $this->applyAssignedCaisseScope($query, $user);

        return $query->get();
    }

    public function restrictionMessage(): string
    {
        return 'Aucune caisse ne vous est attribuée. Contactez un administrateur pour obtenir un accès.';
    }
}
