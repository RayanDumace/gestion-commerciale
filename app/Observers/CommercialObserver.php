<?php

namespace App\Observers;

use App\Models\Commercial;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CommercialObserver
{
    /**
     * Handle the Commercial "created" event.
     */
    public function created(Commercial $commercial): void
    {
        // Ne créer un User que si le commercial a un email et n'a pas déjà de compte
        if ($commercial->email && !$commercial->user) {
            // Générer un mot de passe initial (matricule ou aléatoire)
            $passwordInitial = $commercial->matricule ?: Str::random(10);
            
            User::create([
                'name' => $commercial->nom_complet,
                'email' => $commercial->email,
                'password' => Hash::make($passwordInitial),
                'authenticatable_type' => Commercial::class,
                'authenticatable_id' => $commercial->id,
            ]);
            
            // TODO: Envoyer un email avec les identifiants
            // Mail::to($commercial->email)->send(new CompteCreeMail($commercial, $passwordInitial));
        }
    }

    /**
     * Handle the Commercial "updated" event.
     */
    public function updated(Commercial $commercial): void
    {
        // Si l'email a changé, mettre à jour le User
        if ($commercial->isDirty('email') && $commercial->user) {
            $commercial->user->update([
                'email' => $commercial->email,
            ]);
        }
        
        // Si le nom a changé, mettre à jour le User
        if (($commercial->isDirty('nom') || $commercial->isDirty('prenom')) && $commercial->user) {
            $commercial->user->update([
                'name' => $commercial->nom_complet,
            ]);
        }
    }

    /**
     * Handle the Commercial "deleted" event.
     */
    public function deleted(Commercial $commercial): void
    {
        // Supprimer le compte User associé
        if ($commercial->user) {
            $commercial->user->delete();
        }
    }

    /**
     * Handle the Commercial "restored" event.
     */
    public function restored(Commercial $commercial): void
    {
        //
    }

    /**
     * Handle the Commercial "force deleted" event.
     */
    public function forceDeleted(Commercial $commercial): void
    {
        // Supprimer définitivement le compte User
        if ($commercial->user) {
            $commercial->user->forceDelete();
        }
    }
}
