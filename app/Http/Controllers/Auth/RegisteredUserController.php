<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Vérifier si c'est le premier utilisateur
        $isFirstUser = User::count() === 0;

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            // Le premier utilisateur n'a pas d'authenticatable_type (root user)
            'authenticatable_type' => $isFirstUser ? null : null,
            'authenticatable_uuid' => $isFirstUser ? null : null,
        ]);

        // Si c'est le premier utilisateur, assigner automatiquement le rôle super_admin
        if ($isFirstUser) {
            $superAdminRole = Role::where('name', 'super_admin')->first();

            // Si le rôle n'existe pas encore, le créer
            if (! $superAdminRole) {
                $superAdminRole = Role::create([
                    'name' => 'super_admin',
                    'display_name' => 'Super Administrateur',
                    'description' => 'Accès total à l\'application, gestion des rôles et permissions',
                    'parent_id' => null, 'parent_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('roles', null),
                    'level' => 0,
                    'is_system' => true,
                    'is_active' => true,
                ]);
            }

            // Assigner le rôle au premier utilisateur
            $user->assignRole($superAdminRole);
        }

        event(new Registered($user));

        Auth::login($user);

        return to_route('accueil');
    }
}
