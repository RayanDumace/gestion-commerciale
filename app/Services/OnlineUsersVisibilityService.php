<?php

namespace App\Services;

use App\Models\ParametreSociete;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class OnlineUsersVisibilityService
{
    /**
     * Déterminer si l'utilisateur peut voir la liste des personnes connectées.
     *
     * Les super administrateurs y ont toujours accès. Les autres utilisateurs
     * doivent posséder l'un des rôles autorisés dans les paramètres de la
     * société active.
     */
    public function canView(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! Schema::hasTable('parametre_societes') || ! Schema::hasColumn('parametre_societes', 'presence_visible_roles')) {
            return false;
        }

        $societe = ParametreSociete::active()->first() ?? ParametreSociete::query()->first();

        return $societe?->allowsOnlineUsersVisibilityFor($user) ?? false;
    }
}
