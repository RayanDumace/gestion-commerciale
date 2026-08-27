<?php

namespace App\Http\Controllers;

use App\Models\ParametreComptableGespro;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ParametreComptableGesproController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ParametreComptableGespro::query();

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }

        if ($request->filled('actif')) {
            $query->where('actif', $request->actif);
        }

        $parametres = $query->orderBy('categorie')->orderBy('cle')->get();

        return response()->json($parametres);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'cle' => 'required|string|unique:parametres_comptables_gespro,cle',
            'valeur' => 'required|string',
            'description' => 'nullable|string',
            'categorie' => 'required|string',
            'actif' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $parametre = ParametreComptableGespro::create($request->all());

        return response()->json([
            'message' => 'Paramètre créé avec succès',
            'parametre' => $parametre
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $parametre = ParametreComptableGespro::findOrFail($id);
        return response()->json($parametre);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $parametre = ParametreComptableGespro::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'cle' => 'required|string|unique:parametres_comptables_gespro,cle,' . $id,
            'valeur' => 'required|string',
            'description' => 'nullable|string',
            'categorie' => 'required|string',
            'actif' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $parametre->update($request->all());

        return response()->json([
            'message' => 'Paramètre mis à jour avec succès',
            'parametre' => $parametre
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $parametre = ParametreComptableGespro::findOrFail($id);
            $parametre->delete();

            return response()->json(['message' => 'Paramètre supprimé avec succès']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Erreur lors de la suppression', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Sauvegarder tous les paramètres comptables
     */
    public function sauvegarderParametres(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'parametres' => 'required|array',
            'parametres.*.cle' => 'required|string',
            'parametres.*.valeur' => 'required|string',
            'parametres.*.description' => 'nullable|string',
            'parametres.*.categorie' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            foreach ($request->parametres as $parametre) {
                ParametreComptableGespro::updateOrCreate(
                    ['cle' => $parametre['cle']],
                    [
                        'valeur' => $parametre['valeur'],
                        'description' => $parametre['description'] ?? null,
                        'categorie' => $parametre['categorie'],
                        'actif' => true
                    ]
                );
            }

            return response()->json(['message' => 'Paramètres sauvegardés avec succès']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Erreur lors de la sauvegarde', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Charger les paramètres par catégorie
     */
    public function getParametresByCategorie(string $categorie): JsonResponse
    {
        $parametres = ParametreComptableGespro::where('categorie', $categorie)
            ->where('actif', true)
            ->orderBy('cle')
            ->get();

        return response()->json($parametres);
    }

    /**
     * Obtenir tous les comptes de production
     */
    public function getComptesProduction(): JsonResponse
    {
        $comptes = ParametreComptableGespro::getComptesProduction();
        return response()->json($comptes);
    }

    /**
     * Tester la configuration
     */
    public function testerConfiguration(): JsonResponse
    {
        try {
            $comptes = ParametreComptableGespro::getComptesProduction();
            $comptesManquants = [];

            foreach ($comptes as $cle => $valeur) {
                if (empty($valeur)) {
                    $comptesManquants[] = $cle;
                }
            }

            if (empty($comptesManquants)) {
                return response()->json([
                    'message' => 'Configuration valide',
                    'statut' => 'success'
                ]);
            } else {
                return response()->json([
                    'message' => 'Configuration incomplète',
                    'statut' => 'warning',
                    'comptes_manquants' => $comptesManquants
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors du test de configuration',
                'statut' => 'error',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
