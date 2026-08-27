<?php

namespace App\Observers;

use App\Models\Vendeur;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VendeurObserver
{
    /**
     * Handle the Vendeur "created" event.
     */
    public function created(Vendeur $vendeur): void
    {
        // Créer un User si le vendeur n'a pas déjà de compte
        if (!$vendeur->user) {
            // Générer un email si le vendeur n'en a pas
            $email = $vendeur->email;
            if (!$email) {
                // Générer un email basé sur le code ou le matricule
                $identifiant = $vendeur->code ?: $vendeur->matricule ?: 'vendeur-' . $vendeur->id;
                $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '@exsafe.cm';
                
                // Vérifier que l'email n'existe pas déjà
                $counter = 1;
                while (User::where('email', $email)->exists()) {
                    $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '-' . $counter . '@exsafe.cm';
                    $counter++;
                }
            }
            
            // Générer un mot de passe initial (matricule, code ou aléatoire)
            $passwordInitial = $vendeur->matricule ?: $vendeur->code ?: Str::random(10);
            
            User::create([
                'name' => $vendeur->nom_complet,
                'email' => $email,
                'password' => Hash::make($passwordInitial),
                'authenticatable_type' => Vendeur::class,
                'authenticatable_id' => $vendeur->id,
            ]);
            
            // Mettre à jour l'email du vendeur si on l'a généré
            if (!$vendeur->email) {
                $vendeur->update(['email' => $email]);
            }
            
            // TODO: Envoyer un email avec les identifiants
            // Mail::to($email)->send(new CompteCreeMail($vendeur, $passwordInitial));
        }
    }

    /**
     * Handle the Vendeur "updated" event.
     */
    public function updated(Vendeur $vendeur): void
    {
        // Si le vendeur n'a pas de compte User, en créer un
        if (!$vendeur->user) {
            $this->created($vendeur);
            return;
        }
        
        // Si l'email a changé, mettre à jour le User
        if ($vendeur->isDirty('email') && $vendeur->user) {
            $vendeur->user->update([
                'email' => $vendeur->email,
            ]);
        }
        
        // Si le nom a changé, mettre à jour le User
        if (($vendeur->isDirty('nom') || $vendeur->isDirty('prenom')) && $vendeur->user) {
            $vendeur->user->update([
                'name' => $vendeur->nom_complet,
            ]);
        }
    }

    /**
     * Handle the Vendeur "deleted" event.
     */
    public function deleted(Vendeur $vendeur): void
    {
        // Supprimer le compte User associé
        if ($vendeur->user) {
            $vendeur->user->delete();
        }
    }

    /**
     * Handle the Vendeur "restored" event.
     */
    public function restored(Vendeur $vendeur): void
    {
        //
    }

    /**
     * Handle the Vendeur "force deleted" event.
     */
    public function forceDeleted(Vendeur $vendeur): void
    {
        // Supprimer définitivement le compte User
        if ($vendeur->user) {
            $vendeur->user->forceDelete();
        }
    }
}
