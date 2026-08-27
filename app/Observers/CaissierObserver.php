<?php

namespace App\Observers;

use App\Models\Caissier;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CaissierObserver
{
    /**
     * Handle the Caissier "created" event.
     */
    public function created(Caissier $caissier): void
    {
        // Générer un email si manquant
        $email = $caissier->email;
        if (!$email) {
            // Générer un email temporaire basé sur le matricule ou l'ID
            $email = $caissier->matricule 
                ? strtolower($caissier->matricule) . '@exsafe.cm'
                : 'caissier-' . $caissier->id . '@exsafe.cm';
            
            // Mettre à jour le caissier avec l'email généré
            $caissier->update(['email' => $email]);
        }
        
        // Créer le User si n'existe pas déjà
        if (!$caissier->user) {
            // Générer un mot de passe initial
            $passwordInitial = $caissier->matricule ?: 'caissier' . $caissier->id;
            
            User::create([
                'name' => $caissier->nom_complet,
                'email' => $email,
                'password' => Hash::make($passwordInitial),
                'authenticatable_type' => Caissier::class,
                'authenticatable_id' => $caissier->id,
            ]);
            
            // TODO: Envoyer un email avec les identifiants
            // Mail::to($email)->send(new CompteCreeMail($caissier, $passwordInitial));
        }
    }

    /**
     * Handle the Caissier "updated" event.
     */
    public function updated(Caissier $caissier): void
    {
        // Si l'email a changé, mettre à jour le User
        if ($caissier->isDirty('email') && $caissier->user) {
            $caissier->user->update([
                'email' => $caissier->email,
            ]);
        }
        
        // Si le nom a changé, mettre à jour le User
        if (($caissier->isDirty('nom') || $caissier->isDirty('prenom')) && $caissier->user) {
            $caissier->user->update([
                'name' => $caissier->nom_complet,
            ]);
        }
    }

    /**
     * Handle the Caissier "deleted" event.
     */
    public function deleted(Caissier $caissier): void
    {
        // Supprimer le compte User associé
        if ($caissier->user) {
            $caissier->user->delete();
        }
    }

    /**
     * Handle the Caissier "restored" event.
     */
    public function restored(Caissier $caissier): void
    {
        //
    }

    /**
     * Handle the Caissier "force deleted" event.
     */
    public function forceDeleted(Caissier $caissier): void
    {
        // Supprimer définitivement le compte User
        if ($caissier->user) {
            $caissier->user->forceDelete();
        }
    }
}
