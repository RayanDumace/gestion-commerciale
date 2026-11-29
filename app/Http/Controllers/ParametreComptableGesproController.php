<?php

namespace App\Http\Controllers;

use App\Models\ParametreComptableGespro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        $data = $this->payload($request);

        if (isset($data['parametres'])) {
            return $this->sauvegarderParametres($request);
        }

        $validator = Validator::make($data, [
            'cle' => 'required|string|unique:parametres_comptables_gespro,cle',
            'valeur' => 'required|string',
            'description' => 'nullable|string',
            'categorie' => 'required|string',
            'actif' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $parametre = ParametreComptableGespro::create($data);

        return response()->json([
            'message' => 'Paramètre créé avec succès',
            'parametre' => $parametre,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $parametre = \App\Services\UuidForeignKeyResolver::findModel(ParametreComptableGespro::class, $id);
        if (! $parametre) {
            return response()->json(['message' => 'Paramètre introuvable'], 404);
        }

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
        $parametre = \App\Services\UuidForeignKeyResolver::findModel(ParametreComptableGespro::class, $id);
        if (! $parametre) {
            return response()->json(['message' => 'Paramètre introuvable'], 404);
        }

        $data = $this->payload($request);

        $validator = Validator::make($data, [
            'cle' => 'required|string|unique:parametres_comptables_gespro,cle,'.\App\Services\UuidForeignKeyResolver::idForUuid('parametres_comptables_gespro', $id),
            'valeur' => 'required|string',
            'description' => 'nullable|string',
            'categorie' => 'required|string',
            'actif' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $parametre->update($data);

        return response()->json([
            'message' => 'Paramètre mis à jour avec succès',
            'parametre' => $parametre,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $parametre = \App\Services\UuidForeignKeyResolver::findModel(ParametreComptableGespro::class, $id);
            if (! $parametre) {
                return response()->json(['message' => 'Paramètre introuvable'], 404);
            }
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
        $data = $this->payload($request);

        $validator = Validator::make($data, [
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
            foreach ($data['parametres'] as $parametre) {
                ParametreComptableGespro::updateOrCreate(
                    ['cle' => $parametre['cle']],
                    [
                        'valeur' => $parametre['valeur'],
                        'description' => $parametre['description'] ?? null,
                        'categorie' => $parametre['categorie'],
                        'actif' => true,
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
    private function payload(Request $request): array
    {
        $data = $request->all();

        if (array_is_list($data)) {
            return ['parametres' => $data];
        }

        if (isset($data['parametres']) && is_array($data['parametres'])) {
            return $data;
        }

        if ($data !== [] && ! array_key_exists('parametres', $data) && ! array_key_exists('cle', $data)) {
            $parametres = [];
            foreach ($data as $cle => $valeur) {
                if (is_string($cle) && is_scalar($valeur)) {
                    $parametres[] = [
                        'cle' => $cle,
                        'valeur' => is_bool($valeur) ? ($valeur ? '1' : '0') : (string) $valeur,
                        'categorie' => 'general',
                    ];
                }
            }

            return ['parametres' => $parametres];
        }

        return $data;
    }

    public function export(): JsonResponse
    {
        return response()->json(ParametreComptableGespro::orderBy('categorie')->orderBy('cle')->get());
    }

    public function tester(Request $request): JsonResponse
    {
        $data = $this->payload($request);
        $parametres = $data['parametres'] ?? [];
        $invalides = [];

        foreach ($parametres as $parametre) {
            if (empty($parametre['cle']) || ! array_key_exists('valeur', $parametre)) {
                $invalides[] = $parametre['cle'] ?? ' parametre sans cle';
            }
        }

        return response()->json([
            'valid' => $invalides === [],
            'message' => $invalides === [] ? 'Tous les paramètres sont valides' : 'Paramètres invalides: '.implode(', ', $invalides),
        ]);
    }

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
                    'statut' => 'success',
                ]);
            } else {
                return response()->json([
                    'message' => 'Configuration incomplète',
                    'statut' => 'warning',
                    'comptes_manquants' => $comptesManquants,
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors du test de configuration',
                'statut' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
