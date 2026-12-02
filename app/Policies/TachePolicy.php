<?php

namespace App\Policies;

use App\Models\TacheProjet;
use App\Models\User;

class TachePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view.projets');
    }

    public function view(User $user, TacheProjet $tache): bool
    {
        return $user->hasPermission('view.projets');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('create.projets');
    }

    public function update(User $user, TacheProjet $tache): bool
    {
        return $user->hasPermission('action.projets');
    }

    public function delete(User $user, TacheProjet $tache): bool
    {
        return $user->hasPermission('action.projets') && $tache->statut === TacheProjet::STATUT_A_FAIRE;
    }

    public function demarrer(User $user, TacheProjet $tache): bool
    {
        return $user->hasPermission('action.projets');
    }

    public function cloturer(User $user, TacheProjet $tache): bool
    {
        return $user->hasPermission('cloturer.projets') || $user->hasPermission('action.projets');
    }

    public function restore(User $user, TacheProjet $tache): bool
    {
        return false;
    }

    public function forceDelete(User $user, TacheProjet $tache): bool
    {
        return false;
    }
}
