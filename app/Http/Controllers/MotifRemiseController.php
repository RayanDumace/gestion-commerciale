<?php

namespace App\Http\Controllers;

use App\Models\MotifRemise;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MotifRemiseController extends Controller
{
    public function index(): JsonResponse
    {
        $motifs = MotifRemise::with(['createdBy', 'updatedBy'])
            ->ordonnes()
            ->get();

        // Ajouter les accesseurs calculés
        $motifs->each(function ($motif) {
            $motif->categorie_label = $motif->categorie_label;
            $motif->categorie_class = $motif->categorie_class;
            $motif->couleur_class = $motif->couleur_class;
            $motif->affichage_complet = $motif->affichage_complet;
            $motif->nombre_remises = $motif->nombre_remises;
        });

        return response()->json($motifs);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:motifs_remise,code',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'required|string|max:50',
            'icone' => 'nullable|string|max:50',
            'couleur' => 'required|string|max:20',
            'actif' => 'boolean',
            'ordre' => 'nullable|integer|min:0',
        ]);

        $validated['created_by'] = Auth::id();

        $motif = MotifRemise::create($validated);
        $motif->load(['createdBy']);

        // Ajouter les accesseurs calculés
        $motif->categorie_label = $motif->categorie_label;
        $motif->categorie_class = $motif->categorie_class;
        $motif->couleur_class = $motif->couleur_class;
        $motif->affichage_complet = $motif->affichage_complet;

        return response()->json($motif, 201);
    }

    public function show(MotifRemise $motifRemise): JsonResponse
    {
        $motifRemise->load(['createdBy', 'updatedBy', 'remises']);

        // Ajouter les accesseurs calculés
        $motifRemise->categorie_label = $motifRemise->categorie_label;
        $motifRemise->categorie_class = $motifRemise->categorie_class;
        $motifRemise->couleur_class = $motifRemise->couleur_class;
        $motifRemise->affichage_complet = $motifRemise->affichage_complet;
        $motifRemise->nombre_remises = $motifRemise->nombre_remises;

        return response()->json($motifRemise);
    }

    public function update(Request $request, MotifRemise $motifRemise): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:motifs_remise,code,' . $motifRemise->id . ',id',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'required|string|max:50',
            'icone' => 'nullable|string|max:50',
            'couleur' => 'required|string|max:20',
            'actif' => 'boolean',
            'ordre' => 'nullable|integer|min:0',
        ]);

        $validated['updated_by'] = Auth::id();

        $motifRemise->update($validated);
        $motifRemise->load(['createdBy', 'updatedBy']);

        // Ajouter les accesseurs calculés
        $motifRemise->categorie_label = $motifRemise->categorie_label;
        $motifRemise->categorie_class = $motifRemise->categorie_class;
        $motifRemise->couleur_class = $motifRemise->couleur_class;
        $motifRemise->affichage_complet = $motifRemise->affichage_complet;

        return response()->json($motifRemise);
    }

    public function destroy(MotifRemise $motifRemise): JsonResponse
    {
        // Vérifier si le motif est utilisé
        if ($motifRemise->estUtilise()) {
            return response()->json([
                'message' => 'Impossible de supprimer ce motif car il est utilisé par des remises'
            ], 422);
        }

        $motifRemise->delete();
        return response()->json(['message' => 'Motif supprimé avec succès']);
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatut(MotifRemise $motifRemise): JsonResponse
    {
        $motifRemise->update([
            'actif' => !$motifRemise->actif,
            'updated_by' => Auth::id()
        ]);

        $message = $motifRemise->actif ? 'Motif activé' : 'Motif désactivé';

        return response()->json([
            'data' => $motifRemise,
            'message' => $message . ' avec succès'
        ]);
    }

    /**
     * Obtenir les motifs actifs pour sélection
     */
    public function getMotifsActifs(): JsonResponse
    {
        try {
            $motifs = MotifRemise::actifs()
                ->ordonnes()
                ->get(['id', 'code', 'libelle', 'description', 'icone', 'couleur', 'categorie']);

            // Ajouter les accesseurs calculés
            $motifs->each(function ($motif) {
                try {
                    $motif->categorie_label = $motif->categorie_label;
                    $motif->couleur_class = $motif->couleur_class;
                    $motif->affichage_complet = $motif->affichage_complet;
                } catch (\Exception $e) {
                    Log::error('Erreur lors du calcul des accesseurs pour motif', [
                        'motif_id' => $motif->id,
                        'error' => $e->getMessage()
                    ]);
                    // Valeurs par défaut en cas d'erreur
                    $motif->categorie_label = $motif->categorie ?? 'Autre';
                    $motif->couleur_class = 'bg-gray-100 text-gray-800 border-gray-200';
                    $motif->affichage_complet = ($motif->icone ?? '') . ' ' . ($motif->libelle ?? '');
                }
            });

            return response()->json($motifs);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des motifs actifs', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de la récupération des motifs de remise',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir les motifs par catégorie
     */
    public function getMotifsParCategorie(string $categorie): JsonResponse
    {
        $motifs = MotifRemise::actifs()
            ->parCategorie($categorie)
            ->ordonnes()
            ->get(['id', 'code', 'libelle', 'description', 'icone', 'couleur']);

        // Ajouter les accesseurs calculés
        $motifs->each(function ($motif) {
            $motif->couleur_class = $motif->couleur_class;
            $motif->affichage_complet = $motif->affichage_complet;
        });

        return response()->json($motifs);
    }

    /**
     * Obtenir les statistiques des motifs
     */
    public function getStatistiques(): JsonResponse
    {
        $total = MotifRemise::count();
        $actifs = MotifRemise::actifs()->count();
        $inactifs = MotifRemise::where('actif', false)->count();

        $parCategorie = [];
        foreach (MotifRemise::getCategories() as $categorie => $label) {
            $parCategorie[$categorie] = MotifRemise::parCategorie($categorie)->count();
        }

        $plusUtilises = MotifRemise::withCount('remises')
            ->orderBy('remises_count', 'desc')
            ->limit(5)
            ->get(['id', 'libelle', 'icone', 'remises_count']);

        return response()->json([
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'par_categorie' => $parCategorie,
            'plus_utilises' => $plusUtilises
        ]);
    }

    /**
     * Obtenir les options pour les formulaires
     */
    public function getOptions(): JsonResponse
    {
        return response()->json([
            'categories' => MotifRemise::getCategories(),
            'couleurs' => MotifRemise::getCouleurs(),
        ]);
    }
}
