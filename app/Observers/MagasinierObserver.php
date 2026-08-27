<?php

namespace App\Observers;

use App\Models\Magasinier;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MagasinierObserver
{
    /**
     * Handle the Magasinier "created" event.
     */
    public function created(Magasinier $magasinier): void
    {
        // Générer un email si manquant
        $email = $magasinier->email;
        if (!$email) {
            // Générer un email temporaire basé sur le matricule ou l'ID
            $email = $magasinier->matricule 
                ? strtolower($magasinier->matricule) . '@exsafe.cm'
                : 'magasinier-' . $magasinier->id . '@exsafe.cm';
            
            // Mettre à jour le magasinier avec l'email généré
            $magasinier->update(['email' => $email]);
        }
        
        // Créer le User si n'existe pas déjà
        if (!$magasinier->user) {
            // Générer un mot de passe initial
            $passwordInitial = $magasinier->matricule ?: 'magasinier' . $magasinier->id;
            
            User::create([
                'name' => $magasinier->nom_complet,
                'email' => $email,
                'password' => Hash::make($passwordInitial),
                'authenticatable_type' => Magasinier::class,
                'authenticatable_id' => $magasinier->id,
            ]);
            
            // TODO: Envoyer un email avec les identifiants
            // Mail::to($email)->send(new CompteCreeMail($magasinier, $passwordInitial));
        }
    }

    /**
     * Handle the Magasinier "updated" event.
     */
    public function updated(Magasinier $magasinier): void
    {
        // Si l'email a changé, mettre à jour le User
        if ($magasinier->isDirty('email') && $magasinier->user) {
            $magasinier->user->update([
                'email' => $magasinier->email,
            ]);
        }
        
        // Si le nom a changé, mettre à jour le User
        if (($magasinier->isDirty('nom') || $magasinier->isDirty('prenom')) && $magasinier->user) {
            $magasinier->user->update([
                'name' => $magasinier->nom_complet,
            ]);
        }
    }

    /**
     * Handle the Magasinier "deleted" event.
     */
    public function deleted(Magasinier $magasinier): void
    {
        // Supprimer le compte User associé
        if ($magasinier->user) {
            $magasinier->user->delete();
        }
    }

    /**
     * Handle the Magasinier "restored" event.
     */
    public function restored(Magasinier $magasinier): void
    {
        //
    }

    /**
     * Handle the Magasinier "force deleted" event.
     */
    public function forceDeleted(Magasinier $magasinier): void
    {
        // Supprimer définitivement le compte User
        if ($magasinier->user) {
            $magasinier->user->forceDelete();
        }
    }
}
