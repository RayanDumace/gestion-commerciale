<?php

namespace App\Http\Controllers;

use App\Models\TauxRemise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TauxRemiseController extends Controller
{
    /**
     * Afficher la liste des taux de remise
     */
    public function index(): JsonResponse
    {
        try {
            $tauxRemises = TauxRemise::with(['createur', 'modificateur'])
                ->orderBy('code')
                ->get();

            return response()->json([
                'data' => $tauxRemises,
                'success' => true,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la récupération des taux de remise', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [],
                'success' => true,
            ], 200);
        }
    }

    /**
     * Afficher un taux de remise spécifique
     */
    public function show(TauxRemise $tauxRemise): JsonResponse
    {
        $tauxRemise->load(['createur', 'modificateur']);

        return response()->json($tauxRemise);
    }

    /**
     * Créer un nouveau taux de remise
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:remises',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type_remise' => 'required|in:pourcentage,montant_fixe,quantite',
            'taux_remise' => 'required|numeric',
            'categorie_client' => 'required|in:particulier,professionnel,gros_client,distributeur,tous',
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after:date_debut',
            'actif' => 'boolean',
            'compte_comptable' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        $tauxRemise = TauxRemise::create($data);

        return response()->json([
            'data' => $tauxRemise,
            'message' => 'Taux de remise créé avec succès',
        ], 201);
    }

    /**
     * Mettre à jour un taux de remise
     */
    public function update(Request $request, TauxRemise $tauxRemise): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:remises,code,'.$tauxRemise->id.',id',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type_remise' => 'required|in:pourcentage,montant_fixe,quantite',
            'taux_remise' => 'required|numeric',
            'categorie_client' => 'required|in:particulier,professionnel,gros_client,distributeur,tous',
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after:date_debut',
            'actif' => 'boolean',
            'compte_comptable' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['updated_by'] = Auth::id();

        $tauxRemise->update($data);

        return response()->json([
            'data' => $tauxRemise,
            'message' => 'Taux de remise mis à jour avec succès',
        ]);
    }

    /**
     * Supprimer un taux de remise
     */
    public function destroy(TauxRemise $tauxRemise): JsonResponse
    {
        $tauxRemise->delete();

        return response()->json([
            'message' => 'Taux de remise supprimé avec succès',
        ]);
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatut(TauxRemise $tauxRemise): JsonResponse
    {
        $tauxRemise->update([
            'actif' => ! $tauxRemise->actif,
            'updated_by' => Auth::id(),
            'updated_by_uuid' => auth()->user()?->uuid,
        ]);

        $message = $tauxRemise->actif ? 'Taux de remise activé' : 'Taux de remise désactivé';

        return response()->json([
            'data' => $tauxRemise,
            'message' => $message.' avec succès',
        ]);
    }

    /**
     * Obtenir les taux de remise actifs
     */
    public function getActifs(): JsonResponse
    {
        try {
            $tauxRemises = TauxRemise::actifs()
                ->valides()
                ->orderBy('code')
                ->get();

            return response()->json([
                'data' => $tauxRemises,
                'success' => true,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la récupération des taux de remise actifs', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [],
                'success' => true,
            ], 200);
        }
    }

    /**
     * Obtenir les taux de remise par type
     */
    public function getParType(Request $request): JsonResponse
    {
        try {
            $type = $request->get('type');

            $tauxRemises = TauxRemise::parType($type)
                ->actifs()
                ->valides()
                ->orderBy('code')
                ->get();

            return response()->json([
                'data' => $tauxRemises,
                'success' => true,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la récupération des taux de remise par type', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [],
                'success' => true,
            ], 200);
        }
    }

    /**
     * Obtenir les taux de remise par catégorie client
     */
    public function getParCategorie(Request $request): JsonResponse
    {
        try {
            $categorie = $request->get('categorie');

            $tauxRemises = TauxRemise::parCategorie($categorie)
                ->actifs()
                ->valides()
                ->orderBy('code')
                ->get();

            return response()->json([
                'data' => $tauxRemises,
                'success' => true,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la récupération des taux de remise par catégorie', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'data' => [],
                'success' => true,
            ], 200);
        }
    }

    /**
     * Calculer la remise applicable
     */
    public function calculerRemise(Request $request): JsonResponse
    {
        $request->validate([
            'montant' => 'required|numeric|min:0',
            'categorie_client' => 'required|string',
            'quantite' => 'nullable|integer|min:1',
        ]);

        $montant = $request->montant;
        $categorie = $request->categorie_client;
        $quantite = $request->quantite ?? 1;

        // Trouver les taux de remise applicables
        $tauxRemises = TauxRemise::actifs()
            ->valides()
            ->where(function ($query) use ($categorie) {
                $query->where('categorie_client', $categorie)
                    ->orWhere('categorie_client', 'tous');
            })
            ->where(function ($query) use ($montant) {
                $query->whereNull('montant_minimum')
                    ->orWhere('montant_minimum', '<=', $montant);
            })
            ->where(function ($query) use ($montant) {
                $query->whereNull('montant_maximum')
                    ->orWhere('montant_maximum', '>=', $montant);
            })
            ->orderBy('taux_remise', 'desc')
            ->get();

        $remisesApplicables = [];
        $remiseTotale = 0;

        foreach ($tauxRemises as $tauxRemise) {
            $montantRemise = $tauxRemise->calculerRemise($montant, $quantite);
            $remiseTotale += $montantRemise;

            $remisesApplicables[] = [
                'id' => $tauxRemise->id,
                'code' => $tauxRemise->code,
                'libelle' => $tauxRemise->libelle,
                'type_remise' => $tauxRemise->type_remise,
                'taux_remise' => $tauxRemise->taux_remise,
                'montant_remise' => $montantRemise,
                'montant_remise_formate' => $tauxRemise->montant_remise_formate,
            ];
        }

        return response()->json([
            'remises_applicables' => $remisesApplicables,
            'remise_totale' => $remiseTotale,
            'montant_apres_remise' => $montant - $remiseTotale,
        ]);
    }

    /**
     * Obtenir les statistiques des taux de remise
     */
    public function getStatistiques(): JsonResponse
    {
        try {
            $stats = [
                'total' => TauxRemise::count(),
                'actifs' => TauxRemise::actifs()->count(),
                'valides' => TauxRemise::actifs()->valides()->count(),
                'par_type' => TauxRemise::selectRaw('type_remise, COUNT(*) as count')
                    ->groupBy('type_remise')
                    ->get(),
                'par_categorie' => TauxRemise::selectRaw('categorie_client, COUNT(*) as count')
                    ->groupBy('categorie_client')
                    ->get(),
            ];

            return response()->json($stats);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la récupération des statistiques des taux de remise', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'total' => 0,
                'actifs' => 0,
                'valides' => 0,
                'par_type' => [],
                'par_categorie' => [],
            ], 200);
        }
    }

    /**
     * Générer un code automatique
     */
    public function genererCode(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'libelle' => 'required|string|max:255',
            ]);

            $libelle = $request->libelle;
            $prefix = strtoupper(substr($libelle, 0, 3));

            // Trouver le prochain numéro
            $dernierTaux = TauxRemise::where('code', 'like', $prefix.'%')
                ->orderBy('code', 'desc')
                ->first();

            if ($dernierTaux) {
                $numero = (int) substr($dernierTaux->code, 3) + 1;
            } else {
                $numero = 1;
            }

            $code = $prefix.str_pad($numero, 3, '0', STR_PAD_LEFT);

            return response()->json([
                'code' => $code,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la génération du code', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'code' => 'ERR-'.strtoupper(substr($request->libelle ?? 'UNK', 0, 3)).'001',
            ], 200);
        }
    }
}
