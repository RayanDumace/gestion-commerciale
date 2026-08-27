<?php

namespace App\Observers;

use App\Models\EntreeStock;
use Illuminate\Support\Facades\Auth;

class EntreeStockObserver
{
    /**
     * Handle the EntreeStock "creating" event.
     * Rempli automatiquement le champ cree_par
     */
    public function creating(EntreeStock $entreeStock): void
    {
        // Rempli automatiquement mais le contrôleur le fait déjà
        // Gardé pour cohérence si création directe via Eloquent
        if (Auth::check() && empty($entreeStock->cree_par)) {
            $entreeStock->cree_par = Auth::id();
        }
    }

    /**
     * Handle the EntreeStock "updating" event.
     * Rempli automatiquement le champ modifie_par
     */
    public function updating(EntreeStock $entreeStock): void
    {
        // Rempli automatiquement mais le contrôleur le fait déjà
        // Gardé pour cohérence si modification directe via Eloquent
        if (Auth::check() && empty($entreeStock->modifie_par)) {
            $entreeStock->modifie_par = Auth::id();
        }
    }

    /**
     * Handle the EntreeStock "deleting" event.
     * Rempli automatiquement les champs supprime_par et supprime_le
     */
    public function deleting(EntreeStock $entreeStock): void
    {
        // Le contrôleur le fait déjà avant d'appeler delete()
        // Gardé pour cohérence si suppression directe via Eloquent
        if (Auth::check() && empty($entreeStock->supprime_par)) {
            $entreeStock->supprime_par = Auth::id();
            $entreeStock->supprime_le = now();
        }
    }

    /**
     * Handle the EntreeStock "restored" event.
     */
    public function restored(EntreeStock $entreeStock): void
    {
        // Réinitialiser les champs de suppression lors de la restauration
        $entreeStock->updateQuietly([
            'supprime_par' => null,
            'supprime_le' => null
        ]);
    }
}
