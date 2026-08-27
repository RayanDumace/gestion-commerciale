<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Commercial;
use App\Models\Vendeur;
use App\Models\Caissier;
use App\Models\Magasinier;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserPasswordController extends Controller
{
    /**
     * Obtenir la liste de tous les comptes utilisateurs avec leurs informations
     */
    public function index()
    {
        $users = User::whereNotNull('authenticatable_type')
            ->with('authenticatable')
            ->get()
            ->filter(function ($user) {
                // Filtrer uniquement les comptes qui ont un authenticatable valide
                return $user->authenticatable !== null;
            })
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'type' => $user->user_type,
                    'authenticatable_id' => $user->authenticatable_id,
                    'created_at' => $user->created_at,
                    'has_logged_in' => false, // TODO: ajouter un système de tracking de connexion
                ];
            })
            ->values(); // Réindexer le tableau après le filter

        return response()->json($users);
    }

    /**
     * Réinitialiser le mot de passe d'un utilisateur
     */
    public function resetPassword(Request $request)
    {
        // Log pour debug
        Log::info('Route resetPassword appelée', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'path' => $request->path(),
            'all' => $request->all()
        ]);
        
        $request->validate([
            'user_type' => 'required|in:commercial,vendeur,caissier,magasinier',
            'user_id' => 'required|integer',
            'new_password' => 'nullable|string|min:6',
            'auto_generate' => 'boolean',
        ]);

        // Trouver l'utilisateur selon son type
        $authenticatable = $this->findAuthenticatable($request->user_type, $request->user_id);

        if (!$authenticatable) {
            return response()->json(['error' => 'Utilisateur non trouvé'], 404);
        }

        // Si l'utilisateur n'a pas de compte User, le créer automatiquement
        if (!$authenticatable->user) {
            try {
                // Générer un email si nécessaire
                $email = $authenticatable->email;
                if (!$email) {
                    $identifiant = $authenticatable->matricule ?? $authenticatable->code ?? strtolower(str_replace(' ', '-', $authenticatable->nom_complet ?? 'user'));
                    $email = $identifiant . '@exsafe.cm';
                    
                    // Vérifier que l'email n'existe pas déjà
                    $counter = 1;
                    while (User::where('email', $email)->exists()) {
                        $email = $identifiant . '-' . $counter . '@exsafe.cm';
                        $counter++;
                    }
                }
                
                // Vérifier que l'email n'existe pas déjà dans la table users
                if (User::where('email', $email)->exists()) {
                    return response()->json([
                        'error' => 'Un compte avec cet email existe déjà. Veuillez utiliser la fonctionnalité de réinitialisation de mot de passe existante.',
                        'email' => $email
                    ], 400);
                }
                
                // Générer un mot de passe initial (sera remplacé par celui fourni si présent)
                $passwordInitial = $this->generatePassword($authenticatable);
                
                // Utiliser le mot de passe fourni s'il existe, sinon utiliser le mot de passe initial
                $passwordToUse = $request->new_password ?: $passwordInitial;
                
                // Créer le compte User
                $user = User::create([
                    'name' => $authenticatable->nom_complet ?? $authenticatable->nom ?? 'Utilisateur',
                    'email' => $email,
                    'password' => Hash::make($passwordToUse),
                    'authenticatable_type' => get_class($authenticatable),
                    'authenticatable_id' => $authenticatable->id,
                ]);
                
                // Recharger la relation user
                $authenticatable->load('user');
                
                // Si le compte vient d'être créé et qu'un mot de passe a été fourni, le retourner
                if ($request->new_password) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Compte utilisateur créé et mot de passe défini avec succès',
                        'new_password' => $request->new_password,
                        'account_created' => true,
                        'user' => [
                            'name' => $authenticatable->nom_complet ?? $authenticatable->nom,
                            'email' => $email,
                            'type' => $request->user_type,
                        ],
                    ]);
                }
                
                Log::info('Compte User créé automatiquement', [
                    'user_type' => $request->user_type,
                    'user_id' => $request->user_id,
                    'email' => $email,
                    'user_id_created' => $user->id
                ]);
            } catch (\Exception $e) {
                Log::error('Erreur lors de la création automatique du compte User', [
                    'user_type' => $request->user_type,
                    'user_id' => $request->user_id,
                    'error' => $e->getMessage()
                ]);
                
                return response()->json([
                    'error' => 'Impossible de créer le compte utilisateur automatiquement. Veuillez créer le compte manuellement.',
                    'details' => $e->getMessage()
                ], 500);
            }
        }

        // Générer ou utiliser le mot de passe fourni
        $newPassword = $request->auto_generate || !$request->new_password
            ? $this->generatePassword($authenticatable)
            : $request->new_password;

        // Mettre à jour le mot de passe
        $authenticatable->user->update([
            'password' => Hash::make($newPassword),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe réinitialisé avec succès',
            'new_password' => $newPassword,
            'user' => [
                'name' => $authenticatable->nom_complet,
                'email' => $authenticatable->user->email,
                'type' => $request->user_type,
            ],
        ]);
    }

    /**
     * Réinitialiser plusieurs mots de passe en masse
     */
    public function bulkReset(Request $request)
    {
        $request->validate([
            'users' => 'required|array',
            'users.*.type' => 'required|in:commercial,vendeur,caissier,magasinier',
            'users.*.id' => 'required|integer',
        ]);

        $results = [];

        foreach ($request->users as $userData) {
            $authenticatable = $this->findAuthenticatable($userData['type'], $userData['id']);

            if ($authenticatable && $authenticatable->user) {
                $newPassword = $this->generatePassword($authenticatable);

                $authenticatable->user->update([
                    'password' => Hash::make($newPassword),
                ]);

                $results[] = [
                    'type' => $userData['type'],
                    'name' => $authenticatable->nom_complet,
                    'email' => $authenticatable->user->email,
                    'new_password' => $newPassword,
                    'success' => true,
                ];
            } else {
                $results[] = [
                    'type' => $userData['type'],
                    'id' => $userData['id'],
                    'success' => false,
                    'error' => 'Utilisateur non trouvé',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    /**
     * Obtenir les statistiques des comptes utilisateurs
     */
    public function statistics()
    {
        try {
            // Créer automatiquement les comptes manquants pour les vendeurs qui ont un email
            $vendeursSansCompte = Vendeur::doesntHave('user')
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->get();
            
            foreach ($vendeursSansCompte as $vendeur) {
                try {
                    // Vérifier que l'email n'existe pas déjà dans la table users
                    $emailExists = User::where('email', $vendeur->email)->exists();
                    if ($emailExists) {
                        continue;
                    }
                    
                    // Générer un mot de passe initial
                    $passwordInitial = $vendeur->matricule ?: $vendeur->code ?: Str::random(10);
                    
                    User::create([
                        'name' => $vendeur->nom_complet,
                        'email' => $vendeur->email,
                        'password' => Hash::make($passwordInitial),
                        'authenticatable_type' => Vendeur::class,
                        'authenticatable_id' => $vendeur->id,
                    ]);
                } catch (\Exception $e) {
                    // Ignorer les erreurs individuelles et continuer
                    \Log::warning("Erreur lors de la création du compte pour le vendeur {$vendeur->id}: " . $e->getMessage());
                    continue;
                }
            }

            $totalCommerciaux = Commercial::has('user')->count();
            $totalVendeurs = Vendeur::has('user')->count();
            $totalCaissiers = Caissier::has('user')->count();
            $totalMagasiniers = Magasinier::has('user')->count();

            return response()->json([
                'total_users' => $totalCommerciaux + $totalVendeurs + $totalCaissiers + $totalMagasiniers,
                'commerciaux' => [
                    'total' => Commercial::count(),
                    'with_account' => $totalCommerciaux,
                    'without_account' => Commercial::count() - $totalCommerciaux,
                ],
                'vendeurs' => [
                    'total' => Vendeur::count(),
                    'with_account' => $totalVendeurs,
                    'without_account' => Vendeur::count() - $totalVendeurs,
                ],
                'caissiers' => [
                    'total' => Caissier::count(),
                    'with_account' => $totalCaissiers,
                    'without_account' => Caissier::count() - $totalCaissiers,
                ],
                'magasiniers' => [
                    'total' => Magasinier::count(),
                    'with_account' => $totalMagasiniers,
                    'without_account' => Magasinier::count() - $totalMagasiniers,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error("Erreur dans statistics(): " . $e->getMessage());
            \Log::error($e->getTraceAsString());
            
            return response()->json([
                'error' => 'Erreur lors du chargement des statistiques',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer un rapport d'identifiants
     */
    public function generateReport(Request $request)
    {
        $request->validate([
            'user_type' => 'nullable|in:all,commercial,vendeur,caissier,magasinier',
        ]);

        $type = $request->user_type ?? 'all';
        $users = [];

        if ($type === 'all' || $type === 'commercial') {
            $commerciaux = Commercial::has('user')->with('user')->get();
            foreach ($commerciaux as $commercial) {
                $users[] = [
                    'type' => 'Commercial',
                    'nom' => $commercial->nom_complet,
                    'email' => $commercial->user->email,
                    'matricule' => $commercial->matricule,
                ];
            }
        }

        if ($type === 'all' || $type === 'vendeur') {
            $vendeurs = Vendeur::has('user')->with('user')->get();
            foreach ($vendeurs as $vendeur) {
                $users[] = [
                    'type' => 'Vendeur',
                    'nom' => $vendeur->nom_complet,
                    'email' => $vendeur->user->email,
                    'matricule' => $vendeur->matricule,
                ];
            }
        }

        if ($type === 'all' || $type === 'caissier') {
            $caissiers = Caissier::has('user')->with('user')->get();
            foreach ($caissiers as $caissier) {
                $users[] = [
                    'type' => 'Caissier',
                    'nom' => $caissier->nom_complet,
                    'email' => $caissier->user->email,
                    'matricule' => $caissier->matricule,
                ];
            }
        }

        if ($type === 'all' || $type === 'magasinier') {
            $magasiniers = Magasinier::has('user')->with('user')->get();
            foreach ($magasiniers as $magasinier) {
                $users[] = [
                    'type' => 'Magasinier',
                    'nom' => $magasinier->nom_complet,
                    'email' => $magasinier->user->email,
                    'matricule' => $magasinier->matricule,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'users' => $users,
            'total' => count($users),
        ]);
    }

    /**
     * Trouver l'entité authentifiable selon le type
     */
    private function findAuthenticatable($type, $id)
    {
        return match($type) {
            'commercial' => Commercial::find($id),
            'vendeur' => Vendeur::find($id),
            'caissier' => Caissier::find($id),
            'magasinier' => Magasinier::find($id),
            default => null,
        };
    }

    /**
     * Générer un mot de passe automatique
     */
    private function generatePassword($authenticatable)
    {
        // Utiliser le matricule si disponible, sinon générer aléatoirement
        if (isset($authenticatable->matricule) && $authenticatable->matricule) {
            return $authenticatable->matricule;
        }

        return Str::random(10);
    }

    /**
     * Créer des comptes User pour les vendeurs, commerciaux et caissiers qui n'en ont pas
     */
    public function createMissingAccounts()
    {
        $created = 0;
        $details = [
            'vendeurs' => 0,
            'commerciaux' => 0,
            'caissiers' => 0,
            'magasiniers' => 0,
        ];

        // Créer des comptes pour les vendeurs sans compte
        $vendeursSansCompte = Vendeur::doesntHave('user')->get();
        foreach ($vendeursSansCompte as $vendeur) {
            try {
                // Générer un email si le vendeur n'en a pas
                $email = $vendeur->email;
                if (!$email) {
                    $identifiant = $vendeur->code ?: $vendeur->matricule ?: 'vendeur-' . $vendeur->id;
                    $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '@exsafe.cm';
                    
                    // Vérifier que l'email n'existe pas déjà
                    $counter = 1;
                    while (User::where('email', $email)->exists()) {
                        $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '-' . $counter . '@exsafe.cm';
                        $counter++;
                    }
                    
                    // Mettre à jour l'email du vendeur
                    $vendeur->update(['email' => $email]);
                } else {
                    // Vérifier que l'email n'existe pas déjà dans la table users
                    if (User::where('email', $email)->exists()) {
                        continue;
                    }
                }
                
                // Générer un mot de passe initial
                $passwordInitial = $vendeur->matricule ?: $vendeur->code ?: Str::random(10);
                
                User::create([
                    'name' => $vendeur->nom_complet,
                    'email' => $email,
                    'password' => Hash::make($passwordInitial),
                    'authenticatable_type' => Vendeur::class,
                    'authenticatable_id' => $vendeur->id,
                ]);
                
                $created++;
                $details['vendeurs']++;
            } catch (\Exception $e) {
                \Log::warning("Erreur lors de la création du compte pour le vendeur {$vendeur->id}: " . $e->getMessage());
                continue;
            }
        }

        // Créer des comptes pour les commerciaux sans compte
        $commerciauxSansCompte = Commercial::doesntHave('user')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get();
        
        foreach ($commerciauxSansCompte as $commercial) {
            try {
                $email = $commercial->email;
                
                // Vérifier que l'email n'existe pas déjà dans la table users
                if (User::where('email', $email)->exists()) {
                    continue;
                }
                
                // Générer un mot de passe initial
                $passwordInitial = $commercial->matricule ?: Str::random(10);
                
                User::create([
                    'name' => $commercial->nom_complet,
                    'email' => $email,
                    'password' => Hash::make($passwordInitial),
                    'authenticatable_type' => Commercial::class,
                    'authenticatable_id' => $commercial->id,
                ]);
                
                $created++;
                $details['commerciaux']++;
            } catch (\Exception $e) {
                \Log::warning("Erreur lors de la création du compte pour le commercial {$commercial->id}: " . $e->getMessage());
                continue;
            }
        }

        // Créer des comptes pour les caissiers sans compte
        $caissiersSansCompte = Caissier::doesntHave('user')->get();
        foreach ($caissiersSansCompte as $caissier) {
            try {
                // Générer un email si le caissier n'en a pas
                $email = $caissier->email;
                if (!$email) {
                    $identifiant = $caissier->matricule ?: 'caissier-' . $caissier->id;
                    $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '@exsafe.cm';
                    
                    // Vérifier que l'email n'existe pas déjà
                    $counter = 1;
                    while (User::where('email', $email)->exists()) {
                        $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '-' . $counter . '@exsafe.cm';
                        $counter++;
                    }
                    
                    // Mettre à jour l'email du caissier
                    $caissier->update(['email' => $email]);
                } else {
                    // Vérifier que l'email n'existe pas déjà dans la table users
                    if (User::where('email', $email)->exists()) {
                        continue;
                    }
                }
                
                // Générer un mot de passe initial
                $passwordInitial = $caissier->matricule ?: 'caissier' . $caissier->id;
                
                User::create([
                    'name' => $caissier->nom_complet,
                    'email' => $email,
                    'password' => Hash::make($passwordInitial),
                    'authenticatable_type' => Caissier::class,
                    'authenticatable_id' => $caissier->id,
                ]);
                
                $created++;
                $details['caissiers']++;
            } catch (\Exception $e) {
                \Log::warning("Erreur lors de la création du compte pour le caissier {$caissier->id}: " . $e->getMessage());
                continue;
            }
        }

        // Créer des comptes pour les magasiniers sans compte
        $magasiniersSansCompte = Magasinier::doesntHave('user')->get();
        foreach ($magasiniersSansCompte as $magasinier) {
            try {
                // Générer un email si le magasinier n'en a pas
                $email = $magasinier->email;
                if (!$email) {
                    $identifiant = $magasinier->matricule ?: 'magasinier-' . $magasinier->id;
                    $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '@exsafe.cm';
                    
                    // Vérifier que l'email n'existe pas déjà
                    $counter = 1;
                    while (User::where('email', $email)->exists()) {
                        $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)) . '-' . $counter . '@exsafe.cm';
                        $counter++;
                    }
                    
                    // Mettre à jour l'email du magasinier
                    $magasinier->update(['email' => $email]);
                } else {
                    // Vérifier que l'email n'existe pas déjà dans la table users
                    if (User::where('email', $email)->exists()) {
                        continue;
                    }
                }
                
                // Générer un mot de passe initial
                $passwordInitial = $magasinier->matricule ?: 'magasinier' . $magasinier->id;
                
                User::create([
                    'name' => $magasinier->nom_complet,
                    'email' => $email,
                    'password' => Hash::make($passwordInitial),
                    'authenticatable_type' => Magasinier::class,
                    'authenticatable_id' => $magasinier->id,
                ]);
                
                $created++;
                $details['magasiniers']++;
            } catch (\Exception $e) {
                \Log::warning("Erreur lors de la création du compte pour le magasinier {$magasinier->id}: " . $e->getMessage());
                continue;
            }
        }

        $message = "{$created} compte(s) créé(s) : ";
        $parts = [];
        if ($details['vendeurs'] > 0) $parts[] = "{$details['vendeurs']} vendeur(s)";
        if ($details['commerciaux'] > 0) $parts[] = "{$details['commerciaux']} commercial(aux)";
        if ($details['caissiers'] > 0) $parts[] = "{$details['caissiers']} caissier(s)";
        if ($details['magasiniers'] > 0) $parts[] = "{$details['magasiniers']} magasinier(s)";
        $message .= implode(', ', $parts);

        return response()->json([
            'success' => true,
            'message' => $message,
            'created_count' => $created,
            'details' => $details,
        ]);
    }

    /**
     * Nettoyer les comptes orphelins (Users sans authenticatable valide)
     * 
     * IMPORTANT : Cette méthode ne supprime QUE les comptes avec authenticatable_type non null
     * Les comptes super admin (authenticatable_type = NULL) sont PROTÉGÉS et ne seront JAMAIS supprimés
     */
    public function cleanupOrphanedAccounts()
    {
        // Sécurité : whereNotNull('authenticatable_type') garantit que les super admin (NULL) sont exclus
        $orphanedUsers = User::whereNotNull('authenticatable_type')
            ->with('authenticatable')
            ->get()
            ->filter(function ($user) {
                // Double vérification : ne supprimer que si l'authenticatable n'existe plus
                return $user->authenticatable === null;
            });

        $count = $orphanedUsers->count();
        
        foreach ($orphanedUsers as $user) {
            // Vérification finale de sécurité : ne jamais supprimer un compte sans authenticatable_type
            if ($user->authenticatable_type !== null) {
                $user->delete();
            }
        }

        return response()->json([
            'success' => true,
            'message' => "{$count} compte(s) orphelin(s) supprimé(s)",
            'deleted_count' => $count,
            'note' => 'Les comptes super admin (sans authenticatable_type) sont protégés et n\'ont pas été affectés',
        ]);
    }
}
