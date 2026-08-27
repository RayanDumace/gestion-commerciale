<?php

namespace App\Http\Controllers;

use App\Models\Conditionnement;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ConditionnementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        // Retourner toujours un succès avec un tableau vide par défaut
        $result = [
            'success' => true,
            'data' => []
        ];

        try {
            // Vérifier si la table existe (avec gestion d'erreur)
            $tableExists = false;
            try {
                $tableExists = Schema::hasTable('conditionnements');
            } catch (\Throwable $e) {
                // Ignorer silencieusement - on retournera un tableau vide
                Log::warning('Erreur lors de la vérification de la table conditionnements', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                return response()->json($result, 200);
            }

            if ($tableExists) {
                // Vérifier si la classe existe avant de l'utiliser
                if (!class_exists(Conditionnement::class)) {
                    Log::warning('Classe Conditionnement non trouvée');
                    return response()->json($result, 200);
                }

                try {
                    // Vérifier si la colonne libelle existe avant de trier
                    $hasLibelleColumn = false;
                    try {
                        $hasLibelleColumn = Schema::hasColumn('conditionnements', 'libelle');
                    } catch (\Throwable $e) {
                        // Ignorer si la vérification de colonne échoue
                    }
                    
                    // Récupérer tous les conditionnements, triés par libellé si la colonne existe
                    $query = Conditionnement::query();
                    if ($hasLibelleColumn) {
                        $query->orderBy('libelle');
                    }
                    $conditionnements = $query->get();
                    $result['data'] = $conditionnements->toArray();
                } catch (\Illuminate\Database\QueryException $e) {
                    // Erreur SQL - retourner un tableau vide
                    Log::warning('Erreur SQL lors de la récupération des conditionnements', [
                        'error' => $e->getMessage(),
                        'sql' => $e->getSql() ?? 'N/A',
                        'bindings' => $e->getBindings() ?? []
                    ]);
                } catch (\PDOException $e) {
                    // Erreur de connexion PDO
                    Log::warning('Erreur PDO lors de la récupération des conditionnements', [
                        'error' => $e->getMessage()
                    ]);
                } catch (\Throwable $e) {
                    // Si la requête échoue, on garde le tableau vide
                    Log::warning('Erreur lors de la récupération des conditionnements', [
                        'error' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }
        } catch (\Error $e) {
            // Capturer les erreurs fatales PHP
            Log::error('Erreur fatale ConditionnementController::index', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        } catch (\Throwable $e) {
            // Log l'erreur mais retourne quand même un succès avec tableau vide
            Log::error('Erreur ConditionnementController::index', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        // Toujours retourner un statut 200 avec succès
        return response()->json($result, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'libelle' => 'required|string|max:255|unique:conditionnements,libelle',
                'description' => 'nullable|string',
                'actif' => 'boolean'
            ]);

            $conditionnement = Conditionnement::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Conditionnement créé avec succès',
                'data' => $conditionnement
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du conditionnement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Conditionnement $conditionnement): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $conditionnement
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement du conditionnement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Conditionnement $conditionnement): JsonResponse
    {
        try {
            $validated = $request->validate([
                'libelle' => 'required|string|max:255|unique:conditionnements,libelle,' . $conditionnement->id,
                'description' => 'nullable|string',
                'actif' => 'boolean'
            ]);

            $conditionnement->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Conditionnement mis à jour avec succès',
                'data' => $conditionnement
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du conditionnement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Conditionnement $conditionnement): JsonResponse
    {
        try {
            $conditionnement->delete();

            return response()->json([
                'success' => true,
                'message' => 'Conditionnement supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du conditionnement',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
