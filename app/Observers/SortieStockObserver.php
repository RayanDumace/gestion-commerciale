<?php

namespace App\Observers;

use App\Models\SortieStock;
use Illuminate\Support\Facades\Auth;

class SortieStockObserver
{
    /**
     * Handle the SortieStock "creating" event.
     * Rempli automatiquement le champ cree_par
     */
    public function creating(SortieStock $sortieStock): void
    {
        // Rempli automatiquement mais le contrôleur le fait déjà
        // Gardé pour cohérence si création directe via Eloquent
        if (Auth::check() && empty($sortieStock->cree_par)) {
            $sortieStock->cree_par = Auth::id();
        }
    }

    /**
     * Handle the SortieStock "updating" event.
     * Rempli automatiquement le champ modifie_par
     */
    public function updating(SortieStock $sortieStock): void
    {
        // Rempli automatiquement mais le contrôleur le fait déjà
        // Gardé pour cohérence si modification directe via Eloquent
        if (Auth::check() && empty($sortieStock->modifie_par)) {
            $sortieStock->modifie_par = Auth::id();
        }
    }

    /**
     * Handle the SortieStock "deleting" event.
     * Rempli automatiquement les champs supprime_par et supprime_le
     */
    public function deleting(SortieStock $sortieStock): void
    {
        // Le contrôleur le fait déjà avant d'appeler delete()
        // Gardé pour cohérence si suppression directe via Eloquent
        if (Auth::check() && empty($sortieStock->supprime_par)) {
            $sortieStock->supprime_par = Auth::id();
            $sortieStock->supprime_le = now();
        }
    }
}
