<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SuperUtilisateurController extends Controller
{
    /**
     * Afficher la liste des super utilisateurs (sans authenticatable_type)
     */
    public function index()
    {
        $superUsers = User::whereNull('authenticatable_type')
            ->select('id', 'name', 'email', 'created_at', 'updated_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($superUsers);
    }

    /**
     * Créer un nouveau super utilisateur
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:6',
        ]);

        // Hasher le mot de passe
        $validated['password'] = Hash::make($validated['password']);

        // S'assurer que l'utilisateur n'est lié à aucune entité métier
        $validated['authenticatable_type'] = null;
        $validated['authenticatable_uuid'] = null;

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Super utilisateur créé avec succès',
            'user' => $user,
        ], 201);
    }

    /**
     * Mettre à jour un super utilisateur
     */
    public function update(Request $request, mixed $id)
    {
        $user = User::whereNull('authenticatable_type')->findOrFail($this->resolveUserKey($id));

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Super utilisateur mis à jour avec succès',
            'user' => $user,
        ]);
    }

    /**
     * Supprimer un super utilisateur avec protection
     */
    public function destroy(mixed $id)
    {
        // Vérifier s'il y a plus d'un super utilisateur
        $totalSuperUsers = User::whereNull('authenticatable_type')->count();

        if ($totalSuperUsers <= 1) {
            return response()->json([
                'success' => false,
                'message' => '⚠️ Impossible de supprimer le dernier super utilisateur. Il doit toujours y avoir au moins un super utilisateur dans le système.',
            ], 403);
        }

        $user = User::whereNull('authenticatable_type')->findOrFail($this->resolveUserKey($id));
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Super utilisateur supprimé avec succès',
        ]);
    }

    /**
     * Mettre à jour le mot de passe d'un super utilisateur
     */
    public function updatePassword(Request $request, mixed $id)
    {
        $user = User::whereNull('authenticatable_type')->findOrFail($this->resolveUserKey($id));

        $validated = $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $user->password = Hash::make($validated['password']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe mis à jour avec succès',
            'password' => $validated['password'], // Retourner le mot de passe en clair pour affichage
        ]);
    }

    private function resolveUserKey(mixed $identifier): mixed
    {
        if (! UuidForeignKeyResolver::isUuid($identifier)) {
            return $identifier;
        }

        $user = UuidForeignKeyResolver::findModel(User::class, $identifier);
        if ($user === null || $user->authenticatable_type !== null) {
            abort(404, 'Super utilisateur introuvable');
        }

        return $user->getKey();
    }

    /**
     * Obtenir les statistiques des super utilisateurs
     */
    public function statistics()
    {
        $total = User::whereNull('authenticatable_type')->count();

        return response()->json([
            'total_super_users' => $total,
        ]);
    }
}
