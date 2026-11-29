<?php

namespace App\Http\Controllers;

use App\Models\TauxPrecompte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TauxPrecompteController extends Controller
{
    /**
     * Afficher la liste des taux de précompte
     */
    public function index(): JsonResponse
    {
        $tauxPrecomptes = TauxPrecompte::with(['createdBy', 'updatedBy'])
            ->orderBy('code')
            ->get();

        // Ajouter les accesseurs calculés
        $tauxPrecomptes->each(function ($taux) {
            $taux->type_precompte_label = $taux->type_precompte_label;
            $taux->type_precompte_class = $taux->type_precompte_class;
            $taux->categorie_client_label = $taux->categorie_client_label;
            $taux->statut = $taux->statut;
            $taux->statut_class = $taux->statut_class;
        });

        return response()->json([
            'data' => $tauxPrecomptes,
            'success' => true,
        ]);
    }

    /**
     * Afficher un taux de précompte spécifique
     */
    public function show(TauxPrecompte $tauxPrecompte): JsonResponse
    {
        $tauxPrecompte->load(['createdBy', 'updatedBy']);

        // Ajouter les accesseurs calculés
        $tauxPrecompte->type_precompte_label = $tauxPrecompte->type_precompte_label;
        $tauxPrecompte->type_precompte_class = $tauxPrecompte->type_precompte_class;
        $tauxPrecompte->categorie_client_label = $tauxPrecompte->categorie_client_label;
        $tauxPrecompte->statut = $tauxPrecompte->statut;
        $tauxPrecompte->statut_class = $tauxPrecompte->statut_class;

        return response()->json($tauxPrecompte);
    }

    /**
     * Créer un nouveau taux de précompte
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:20|unique:taux_precomptes',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'taux_precompte' => 'required|numeric|min:0|max:100',
            'type_precompte' => 'required|in:standard,reduit,exonere,special',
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

        $tauxPrecompte = TauxPrecompte::create($data);
        $tauxPrecompte->load(['createdBy']);

        // Ajouter les accesseurs calculés
        $tauxPrecompte->type_precompte_label = $tauxPrecompte->type_precompte_label;
        $tauxPrecompte->type_precompte_class = $tauxPrecompte->type_precompte_class;
        $tauxPrecompte->categorie_client_label = $tauxPrecompte->categorie_client_label;
        $tauxPrecompte->statut = $tauxPrecompte->statut;
        $tauxPrecompte->statut_class = $tauxPrecompte->statut_class;

        return response()->json([
            'data' => $tauxPrecompte,
            'message' => 'Taux de précompte créé avec succès',
        ], 201);
    }

    /**
     * Mettre à jour un taux de précompte
     */
    public function update(Request $request, TauxPrecompte $tauxPrecompte): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:20|unique:taux_precomptes,code,'.$tauxPrecompte->id.',id',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'taux_precompte' => 'required|numeric|min:0|max:100',
            'type_precompte' => 'required|in:standard,reduit,exonere,special',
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

        $tauxPrecompte->update($data);
        $tauxPrecompte->load(['createdBy', 'updatedBy']);

        // Ajouter les accesseurs calculés
        $tauxPrecompte->type_precompte_label = $tauxPrecompte->type_precompte_label;
        $tauxPrecompte->type_precompte_class = $tauxPrecompte->type_precompte_class;
        $tauxPrecompte->categorie_client_label = $tauxPrecompte->categorie_client_label;
        $tauxPrecompte->statut = $tauxPrecompte->statut;
        $tauxPrecompte->statut_class = $tauxPrecompte->statut_class;

        return response()->json([
            'data' => $tauxPrecompte,
            'message' => 'Taux de précompte mis à jour avec succès',
        ]);
    }

    /**
     * Supprimer un taux de précompte
     */
    public function destroy(TauxPrecompte $tauxPrecompte): JsonResponse
    {
        $tauxPrecompte->delete();

        return response()->json([
            'message' => 'Taux de précompte supprimé avec succès',
        ]);
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatut(TauxPrecompte $tauxPrecompte): JsonResponse
    {
        $tauxPrecompte->update([
            'actif' => ! $tauxPrecompte->actif,
            'updated_by' => Auth::id(),
            'updated_by_uuid' => auth()->user()?->uuid,
        ]);

        $message = $tauxPrecompte->actif ? 'Taux de précompte activé' : 'Taux de précompte désactivé';

        return response()->json([
            'data' => $tauxPrecompte,
            'message' => $message.' avec succès',
        ]);
    }

    /**
     * Obtenir les taux de précompte actifs
     */
    public function getActifs(): JsonResponse
    {
        $tauxPrecomptes = TauxPrecompte::actifs()
            ->valides()
            ->orderBy('code')
            ->get();

        return response()->json([
            'data' => $tauxPrecomptes,
            'success' => true,
        ]);
    }

    /**
     * Obtenir les taux de précompte par type
     */
    public function getParType(Request $request): JsonResponse
    {
        $type = $request->get('type');

        $tauxPrecomptes = TauxPrecompte::parType($type)
            ->actifs()
            ->valides()
            ->orderBy('code')
            ->get();

        return response()->json([
            'data' => $tauxPrecomptes,
            'success' => true,
        ]);
    }

    /**
     * Obtenir les taux de précompte par catégorie client
     */
    public function getParCategorie(Request $request): JsonResponse
    {
        $categorie = $request->get('categorie');

        $tauxPrecomptes = TauxPrecompte::parCategorie($categorie)
            ->actifs()
            ->valides()
            ->orderBy('code')
            ->get();

        return response()->json([
            'data' => $tauxPrecomptes,
            'success' => true,
        ]);
    }

    /**
     * Calculer le précompte applicable
     */
    public function calculerPrecompte(Request $request): JsonResponse
    {
        $request->validate([
            'montant' => 'required|numeric|min:0',
            'categorie_client' => 'required|string',
            'type_precompte' => 'nullable|string',
        ]);

        $montant = $request->montant;
        $categorie = $request->categorie_client;
        $type = $request->get('type_precompte');

        $query = TauxPrecompte::actifs()->valides();

        if ($type) {
            $query->parType($type);
        }

        if ($categorie !== 'tous') {
            $query->where(function ($q) use ($categorie) {
                $q->where('categorie_client', $categorie)
                    ->orWhere('categorie_client', 'tous');
            });
        }

        $tauxApplicable = $query->where(function ($q) use ($montant) {
            $q->whereNull('montant_minimum')
                ->orWhere('montant_minimum', '<=', $montant);
        })->where(function ($q) use ($montant) {
            $q->whereNull('montant_maximum')
                ->orWhere('montant_maximum', '>=', $montant);
        })->orderBy('taux_precompte', 'desc')
            ->first();

        if (! $tauxApplicable) {
            return response()->json([
                'montant_precompte' => 0,
                'taux_applique' => 0,
                'message' => 'Aucun taux de précompte applicable',
            ]);
        }

        $montantPrecompte = ($montant * $tauxApplicable->taux_precompte) / 100;

        return response()->json([
            'montant_precompte' => round($montantPrecompte, 2),
            'taux_applique' => $tauxApplicable->taux_precompte,
            'taux_utilise' => $tauxApplicable,
            'message' => 'Précompte calculé avec succès',
        ]);
    }

    /**
     * Générer un code unique pour un nouveau taux
     */
    public function genererCode(): JsonResponse
    {
        $prefix = 'PRE';
        $count = TauxPrecompte::count() + 1;
        $code = $prefix.'-'.str_pad($count, 3, '0', STR_PAD_LEFT);

        // Vérifier si le code existe déjà
        while (TauxPrecompte::where('code', $code)->exists()) {
            $count++;
            $code = $prefix.'-'.str_pad($count, 3, '0', STR_PAD_LEFT);
        }

        return response()->json([
            'code' => $code,
        ]);
    }

    /**
     * Obtenir les statistiques des taux de précompte
     */
    public function getStatistiques(): JsonResponse
    {
        $total = TauxPrecompte::count();
        $actifs = TauxPrecompte::actifs()->count();
        $inactifs = $total - $actifs;

        $parType = TauxPrecompte::selectRaw('type_precompte, COUNT(*) as count')
            ->groupBy('type_precompte')
            ->get();

        $parCategorie = TauxPrecompte::selectRaw('categorie_client, COUNT(*) as count')
            ->groupBy('categorie_client')
            ->get();

        return response()->json([
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'par_type' => $parType,
            'par_categorie' => $parCategorie,
        ]);
    }
}
