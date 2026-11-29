<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AutresUtilisateursController extends Controller
{
    /**
     * Récupérer la liste de tous les utilisateurs "autres" (sans authenticatable_type)
     */
    public function index()
    {
        $utilisateurs = User::whereNull('authenticatable_type')
            ->select('id', 'uuid', 'name', 'email', 'role', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($utilisateurs);
    }

    /**
     * Récupérer la liste des rôles existants (pour l'autocomplétion)
     */
    public function getRoles()
    {
        $roles = User::whereNull('authenticatable_type')
            ->whereNotNull('role')
            ->distinct()
            ->pluck('role')
            ->filter()
            ->values();

        return response()->json($roles);
    }

    /**
     * Créer un nouvel utilisateur
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', 'min:8'],
            'role' => 'nullable|string|max:255',
        ]);

        $utilisateur = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? null,
            'authenticatable_type' => null,
            'authenticatable_uuid' => null,
        ]);

        return response()->json([
            'message' => 'Utilisateur créé avec succès',
            'utilisateur' => $utilisateur,
        ], 201);
    }

    /**
     * Afficher un utilisateur spécifique
     */
    public function show(mixed $id)
    {
        $utilisateur = User::whereNull('authenticatable_type')
            ->findOrFail($this->resolveUserKey($id));

        return response()->json($utilisateur);
    }

    /**
     * Mettre à jour un utilisateur
     */
    public function update(Request $request, mixed $id)
    {
        $utilisateur = User::whereNull('authenticatable_type')
            ->findOrFail($this->resolveUserKey($id));

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($utilisateur)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => 'nullable|string|max:255',
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $utilisateur->update($validated);

        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès',
            'utilisateur' => $utilisateur,
        ]);
    }

    /**
     * Supprimer un utilisateur
     */
    public function destroy(mixed $id)
    {
        $utilisateur = User::whereNull('authenticatable_type')
            ->findOrFail($this->resolveUserKey($id));

        $utilisateur->delete();

        return response()->json([
            'message' => 'Utilisateur supprimé avec succès',
        ]);
    }

    private function resolveUserKey(mixed $identifier): mixed
    {
        if (! UuidForeignKeyResolver::isUuid($identifier)) {
            return $identifier;
        }

        $user = UuidForeignKeyResolver::findModel(User::class, $identifier);
        if ($user === null || $user->authenticatable_type !== null) {
            abort(404, 'Utilisateur introuvable');
        }

        return $user->getKey();
    }
}
