<?php

namespace App\Http\Controllers;

use App\Models\ParametreComptable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParametreComptableController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ParametreComptable::current(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'longueur_compte_general' => ['required', 'integer', 'min:3', 'max:15'],
            'longueur_compte_analytique' => ['required', 'integer', 'min:3', 'max:15'],
            'longueur_compte_auxiliaire' => ['required', 'integer', 'min:3', 'max:15'],
            'monnaie_nom' => ['required', 'string', 'max:100'],
            'monnaie_sigle' => ['required', 'string', 'max:20'],
            'monnaie_code_iso' => ['required', 'string', 'max:10'],
            'monnaie_decimales_active' => ['required', 'boolean'],
            'monnaie_decimales' => ['nullable', 'integer', 'min:0', 'max:6'],
        ]);

        if (! ($validated['monnaie_decimales_active'] ?? false)) {
            $validated['monnaie_decimales'] = 0;
        } else {
            $validated['monnaie_decimales'] = (int) ($validated['monnaie_decimales'] ?? 0);
        }

        $parametre = ParametreComptable::current();
        $parametre->fill($validated);
        $parametre->save();

        return response()->json([
            'success' => true,
            'message' => 'Paramètres comptables enregistrés avec succès.',
            'data' => $parametre->fresh(),
        ]);
    }
}
