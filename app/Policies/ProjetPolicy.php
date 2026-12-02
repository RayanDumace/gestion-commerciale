<?php

namespace App\Policies;

use App\Models\Projet;
use App\Models\User;

class ProjetPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view.projets');
    }

    public function view(User $user, Projet $projet): bool
    {
        return $user->hasPermission('view.projets');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('create.projets');
    }

    public function update(User $user, Projet $projet): bool
    {
        return $user->hasPermission('action.projets') && $projet->peutEtreModifie();
    }

    public function delete(User $user, Projet $projet): bool
    {
        return $user->hasPermission('action.projets') && $projet->peutEtreSupprime();
    }

    public function demarrer(User $user, Projet $projet): bool
    {
        return $user->hasPermission('action.projets');
    }

    public function annuler(User $user, Projet $projet): bool
    {
        return $user->hasPermission('action.projets');
    }

    public function cloner(User $user, Projet $projet): bool
    {
        return $user->hasPermission('create.projets');
    }

    public function restore(User $user, Projet $projet): bool
    {
        return false;
    }

    public function forceDelete(User $user, Projet $projet): bool
    {
        return false;
    }
}
