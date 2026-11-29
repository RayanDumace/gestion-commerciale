<?php

namespace App\Http\Controllers;

use App\Models\TypeAvoir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TypeAvoirController extends Controller
{
    /**
     * Afficher la liste des types d'avoir
     */
    public function index(): JsonResponse
    {
        $typesAvoir = TypeAvoir::with(['createur', 'modificateur'])
            ->parOrdre()
            ->get();

        return response()->json([
            'data' => $typesAvoir,
            'success' => true,
        ]);
    }

    /**
     * Afficher un type d'avoir spécifique
     */
    public function show(TypeAvoir $typeAvoir): JsonResponse
    {
        $typeAvoir->load(['createur', 'modificateur']);

        return response()->json($typeAvoir);
    }

    /**
     * Créer un nouveau type d'avoir
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:20|unique:types_avoir',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'required|in:retour_produit,erreur_facturation,remise_commerciale,erreur_prix,autre',
            'actif' => 'boolean',
            'exige_justificatif' => 'boolean',
            'exige_autorisation' => 'boolean',
            'delai_maximum_jours' => 'nullable|integer|min:0|max:365',
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0',
            'compte_comptable' => 'nullable|string|max:20',
            'journal_comptable' => 'nullable|string|max:10',
            'ordre_affichage' => 'nullable|integer|min:0',
            'couleur' => 'nullable|string|max:7',
            'icone' => 'nullable|string|max:50',
            'parametres_specifiques' => 'nullable|array',
            'notes_internes' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        $typeAvoir = TypeAvoir::create($data);

        return response()->json([
            'data' => $typeAvoir,
            'message' => 'Type d\'avoir créé avec succès',
        ], 201);
    }

    /**
     * Mettre à jour un type d'avoir
     */
    public function update(Request $request, TypeAvoir $typeAvoir): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:20|unique:types_avoir,code,'.$typeAvoir->id,
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'required|in:retour_produit,erreur_facturation,remise_commerciale,erreur_prix,autre',
            'actif' => 'boolean',
            'exige_justificatif' => 'boolean',
            'exige_autorisation' => 'boolean',
            'delai_maximum_jours' => 'nullable|integer|min:0|max:365',
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0',
            'compte_comptable' => 'nullable|string|max:20',
            'journal_comptable' => 'nullable|string|max:10',
            'ordre_affichage' => 'nullable|integer|min:0',
            'couleur' => 'nullable|string|max:7',
            'icone' => 'nullable|string|max:50',
            'parametres_specifiques' => 'nullable|array',
            'notes_internes' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['updated_by'] = Auth::id();

        $typeAvoir->update($data);

        return response()->json([
            'data' => $typeAvoir,
            'message' => 'Type d\'avoir mis à jour avec succès',
        ]);
    }

    /**
     * Supprimer un type d'avoir
     */
    public function destroy(TypeAvoir $typeAvoir): JsonResponse
    {
        // Vérifier s'il y a des avoirs associés
        if ($typeAvoir->avoirs()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer ce type d\'avoir car il est utilisé par des avoirs existants',
            ], 422);
        }

        $typeAvoir->delete();

        return response()->json([
            'message' => 'Type d\'avoir supprimé avec succès',
        ]);
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatut(TypeAvoir $typeAvoir): JsonResponse
    {
        $typeAvoir->update([
            'actif' => ! $typeAvoir->actif,
            'updated_by' => Auth::id(),
            'updated_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
        ]);

        $message = $typeAvoir->actif ? 'Type d\'avoir activé' : 'Type d\'avoir désactivé';

        return response()->json([
            'data' => $typeAvoir,
            'message' => $message.' avec succès',
        ]);
    }

    /**
     * Obtenir les types d'avoir actifs
     */
    public function getActifs(): JsonResponse
    {
        $typesAvoir = TypeAvoir::actifs()
            ->parOrdre()
            ->get();

        return response()->json([
            'data' => $typesAvoir,
            'success' => true,
        ]);
    }

    /**
     * Obtenir les types d'avoir par catégorie
     */
    public function getParCategorie(Request $request): JsonResponse
    {
        $categorie = $request->get('categorie');

        $typesAvoir = TypeAvoir::parCategorie($categorie)
            ->actifs()
            ->parOrdre()
            ->get();

        return response()->json([
            'data' => $typesAvoir,
            'success' => true,
        ]);
    }

    /**
     * Valider un type d'avoir pour un montant et un délai
     */
    public function valider(Request $request): JsonResponse
    {
        $request->validate([
            'type_avoir_id' => 'required_without:type_avoir_uuid|nullable|exists:types_avoir,id',

            'type_avoir_uuid' => 'required_without:type_avoir_id|nullable|exists:types_avoir,uuid',
            'montant' => 'required|numeric|min:0',
            'jours_depuis_facture' => 'required|integer|min:0',
        ]);

        $typeAvoir = TypeAvoir::findOrFail(\App\Services\UuidForeignKeyResolver::value($request, 'type_avoir', 'type_avoirs') ?? $request->input('type_avoir_id'));

        $validation = [
            'valide' => true,
            'erreurs' => [],
        ];

        // Vérification du montant
        if (! $typeAvoir->estValidePourMontant($request->montant)) {
            $validation['valide'] = false;
            $validation['erreurs'][] = 'Montant hors limites autorisées';
        }

        // Vérification du délai
        if (! $typeAvoir->estValidePourDelai($request->jours_depuis_facture)) {
            $validation['valide'] = false;
            $validation['erreurs'][] = 'Délai dépassé pour ce type d\'avoir';
        }

        // Vérification si actif
        if (! $typeAvoir->actif) {
            $validation['valide'] = false;
            $validation['erreurs'][] = 'Type d\'avoir inactif';
        }

        return response()->json($validation);
    }

    /**
     * Obtenir les statistiques des types d'avoir
     */
    public function getStatistiques(): JsonResponse
    {
        $stats = [
            'total' => TypeAvoir::count(),
            'actifs' => TypeAvoir::actifs()->count(),
            'par_categorie' => TypeAvoir::selectRaw('categorie, COUNT(*) as count')
                ->groupBy('categorie')
                ->get(),
            'exige_justificatif' => TypeAvoir::exigeJustificatif()->count(),
            'exige_autorisation' => TypeAvoir::exigeAutorisation()->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Générer un code automatique
     */
    public function genererCode(Request $request): JsonResponse
    {
        $request->validate([
            'libelle' => 'required|string|max:255',
        ]);

        $libelle = $request->libelle;
        $prefix = strtoupper(substr($libelle, 0, 3));

        // Trouver le prochain numéro
        $dernierType = TypeAvoir::where('code', 'like', $prefix.'%')
            ->orderBy('code', 'desc')
            ->first();

        if ($dernierType) {
            $numero = (int) substr($dernierType->code, 3) + 1;
        } else {
            $numero = 1;
        }

        $code = $prefix.str_pad($numero, 3, '0', STR_PAD_LEFT);

        return response()->json([
            'code' => $code,
        ]);
    }
}
