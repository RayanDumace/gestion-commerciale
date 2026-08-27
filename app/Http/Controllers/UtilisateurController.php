<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UtilisateurController extends Controller
{
    public function index()
    {
        return Utilisateur::all();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string',
            'login' => 'required|string|unique:utilisateurs',
            'password' => 'required|string',
            'privilege' => 'required|string|in:A,B,C,D,E',
            'access' => 'nullable|array',
        ]);

        // ✅ Ajouter automatiquement la valeur de "nom" dans "access"
        // $validated['access'] = [$validated['password']];

        $validated['password'] = Hash::make($validated['password']);

        return Utilisateur::create($validated);
    }

    public function update(Request $request, $id)
    {
        $utilisateur = Utilisateur::findOrFail($id);

        $validated = $request->validate([
            'nom' => 'sometimes|string',
            'login' => 'sometimes|string|unique:utilisateurs,login,' . $id,
            'password' => 'nullable|string',
            'privilege' => 'sometimes|string|in:A,B,C,D,E',
            'access' => 'nullable|array',
        ]);

        if (!empty($validated['password'])) {
            // $validated['access'] = [$validated['password']];

            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $utilisateur->update($validated);

        return $utilisateur;
    }

    public function destroy($id)
    {
        $utilisateur = Utilisateur::findOrFail($id);
        $utilisateur->delete();

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }
}