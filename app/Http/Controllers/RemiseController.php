<?php

namespace App\Http\Controllers;

use App\Models\Remise;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RemiseController extends Controller
{
    public function index(): JsonResponse
    {
        $remises = Remise::with(['createdBy', 'updatedBy', 'motifs'])
            ->orderBy('code')
            ->get();

        // Ajouter les accesseurs calculés
        $remises->each(function ($remise) {
            $remise->type_remise_label = $remise->type_remise_label;
            $remise->type_remise_class = $remise->type_remise_class;
            $remise->categorie_client_label = $remise->categorie_client_label;
            $remise->categorie_client_class = $remise->categorie_client_class;
            $remise->statut = $remise->statut;
            $remise->statut_class = $remise->statut_class;
            $remise->montant_remise_formate = $remise->montant_remise_formate;
            $remise->motifs_liste = $remise->motifs_liste;
            $remise->motifs_affichage = $remise->motifs_affichage;
        });

        return response()->json($remises);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:20|unique:remises,code',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'taux_remise' => 'required|numeric|min:0',
            'type_remise' => 'required|in:pourcentage,montant_fixe,quantite',
            'categorie_client' => 'required|in:particulier,professionnel,gros_client,distributeur,tous',
            'actif' => 'boolean',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0|gte:montant_minimum',
            'quantite_minimum' => 'nullable|integer|min:0',
            'quantite_maximum' => 'nullable|integer|min:0|gte:quantite_minimum',
            'cumulable' => 'boolean',
            'compte_comptable' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
            'motifs' => 'nullable|array',
            'motifs.*' => 'exists:motifs_remise,id',
        ]);

        // Générer le code automatiquement si non fourni
        if (empty($validated['code'])) {
            $validated['code'] = $this->genererCode($validated['type_remise']);
        }

        $validated['created_by'] = Auth::id();

        // Extraire les motifs pour les traiter séparément
        $motifs = $validated['motifs'] ?? [];
        unset($validated['motifs']);

        $remise = Remise::create($validated);

        // Associer les motifs
        if (! empty($motifs)) {
            $pivot = collect($motifs)
                ->mapWithKeys(fn ($motifId) => [
                    UuidForeignKeyResolver::pivotValue('remise_motif', 'motif_remise_uuid', 'motifs_remise', $motifId) => UuidForeignKeyResolver::pivotAttributes('remise_motif', [
                        'remise_id' => $remise->id,
                        'remise_uuid' => $remise->uuid,
                        'motif_remise_id' => $motifId,
                        'motif_remise_uuid' => UuidForeignKeyResolver::uuidForId('motifs_remise', $motifId),
                    ]),
                ])
                ->toArray();
            $remise->motifs()->attach($pivot);
        }

        $remise->load(['createdBy', 'motifs']);

        // Ajouter les accesseurs calculés
        $remise->type_remise_label = $remise->type_remise_label;
        $remise->type_remise_class = $remise->type_remise_class;
        $remise->categorie_client_label = $remise->categorie_client_label;
        $remise->categorie_client_class = $remise->categorie_client_class;
        $remise->statut = $remise->statut;
        $remise->statut_class = $remise->statut_class;
        $remise->montant_remise_formate = $remise->montant_remise_formate;
        $remise->motifs_liste = $remise->motifs_liste;
        $remise->motifs_affichage = $remise->motifs_affichage;

        return response()->json($remise, 201);
    }

    public function show(Remise $remise): JsonResponse
    {
        $remise->load(['createdBy', 'updatedBy', 'motifs']);

        // Ajouter les accesseurs calculés
        $remise->type_remise_label = $remise->type_remise_label;
        $remise->type_remise_class = $remise->type_remise_class;
        $remise->categorie_client_label = $remise->categorie_client_label;
        $remise->categorie_client_class = $remise->categorie_client_class;
        $remise->statut = $remise->statut;
        $remise->statut_class = $remise->statut_class;
        $remise->montant_remise_formate = $remise->montant_remise_formate;
        $remise->motifs_liste = $remise->motifs_liste;
        $remise->motifs_affichage = $remise->motifs_affichage;

        return response()->json($remise);
    }

    public function update(Request $request, Remise $remise): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:20|unique:remises,code,'.$remise->id.',id',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'taux_remise' => 'required|numeric|min:0',
            'type_remise' => 'required|in:pourcentage,montant_fixe,quantite',
            'categorie_client' => 'required|in:particulier,professionnel,gros_client,distributeur,tous',
            'actif' => 'boolean',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0|gte:montant_minimum',
            'quantite_minimum' => 'nullable|integer|min:0',
            'quantite_maximum' => 'nullable|integer|min:0|gte:quantite_minimum',
            'cumulable' => 'boolean',
            'compte_comptable' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
            'motifs' => 'nullable|array',
            'motifs.*' => 'exists:motifs_remise,id',
        ]);

        $validated['updated_by'] = Auth::id();

        // Extraire les motifs pour les traiter séparément
        $motifs = $validated['motifs'] ?? [];
        unset($validated['motifs']);

        $remise->update($validated);

        // Synchroniser les motifs
        $pivot = collect($motifs)
            ->mapWithKeys(fn ($motifId) => [
                UuidForeignKeyResolver::pivotValue('remise_motif', 'motif_remise_uuid', 'motifs_remise', $motifId) => UuidForeignKeyResolver::pivotAttributes('remise_motif', [
                    'remise_id' => $remise->id,
                    'remise_uuid' => $remise->uuid,
                    'motif_remise_id' => $motifId,
                    'motif_remise_uuid' => UuidForeignKeyResolver::uuidForId('motifs_remise', $motifId),
                ]),
            ])
            ->toArray();
        $remise->motifs()->sync($pivot);

        $remise->load(['createdBy', 'updatedBy', 'motifs']);

        // Ajouter les accesseurs calculés
        $remise->type_remise_label = $remise->type_remise_label;
        $remise->type_remise_class = $remise->type_remise_class;
        $remise->categorie_client_label = $remise->categorie_client_label;
        $remise->categorie_client_class = $remise->categorie_client_class;
        $remise->statut = $remise->statut;
        $remise->statut_class = $remise->statut_class;
        $remise->montant_remise_formate = $remise->montant_remise_formate;
        $remise->motifs_liste = $remise->motifs_liste;
        $remise->motifs_affichage = $remise->motifs_affichage;

        return response()->json($remise);
    }

    public function destroy(Remise $remise): JsonResponse
    {
        // Vérifier si la remise est utilisée
        // TODO: Ajouter une vérification si la remise est utilisée dans des factures

        $remise->delete();

        return response()->json(['message' => 'Remise supprimée avec succès']);
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatut(Remise $remise): JsonResponse
    {
        $remise->update([
            'actif' => ! $remise->actif,
            'updated_by' => Auth::id(),
            'updated_by_uuid' => auth()->user()?->uuid,
        ]);

        $message = $remise->actif ? 'Remise activée' : 'Remise désactivée';

        return response()->json([
            'data' => $remise,
            'message' => $message.' avec succès',
        ]);
    }

    public function genererCodeRemise(Request $request): JsonResponse
    {
        $request->validate([
            'type_remise' => 'required|in:pourcentage,montant_fixe,quantite',
        ]);

        $code = $this->genererCode($request->type_remise);

        return response()->json(['code' => $code]);
    }

    public function getRemisesActives(): JsonResponse
    {
        try {
            $remises = Remise::actifs()
                ->valides()
                ->orderBy('taux_remise')
                ->get(['id', 'code', 'libelle', 'taux_remise', 'type_remise', 'categorie_client']);

            // Ajouter les accesseurs calculés
            $remises->each(function ($remise) {
                try {
                    $remise->type_remise_label = $remise->type_remise_label;
                    $remise->type_remise_class = $remise->type_remise_class;
                    $remise->categorie_client_label = $remise->categorie_client_label;
                    $remise->categorie_client_class = $remise->categorie_client_class;
                    $remise->montant_remise_formate = $remise->montant_remise_formate;
                } catch (\Exception $e) {
                    // Ignorer les erreurs d'accesseurs pour cette remise
                }
            });

            return response()->json($remises);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des remises actives', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des remises'], 500);
        }
    }

    public function getStatistiques(): JsonResponse
    {
        $total = Remise::count();
        $actifs = Remise::actifs()->count();
        $inactifs = Remise::where('actif', false)->count();
        $expires = Remise::where('date_fin', '<', now())->count();
        $enAttente = Remise::where('date_debut', '>', now())->count();

        $parType = [
            'pourcentage' => Remise::parType('pourcentage')->count(),
            'montant_fixe' => Remise::parType('montant_fixe')->count(),
            'quantite' => Remise::parType('quantite')->count(),
        ];

        $parCategorie = [
            'particulier' => Remise::parCategorieClient('particulier')->count(),
            'professionnel' => Remise::parCategorieClient('professionnel')->count(),
            'gros_client' => Remise::parCategorieClient('gros_client')->count(),
            'distributeur' => Remise::parCategorieClient('distributeur')->count(),
            'tous' => Remise::parCategorieClient('tous')->count(),
        ];

        return response()->json([
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'expires' => $expires,
            'en_attente' => $enAttente,
            'par_type' => $parType,
            'par_categorie' => $parCategorie,
        ]);
    }

    private function genererCode(string $typeRemise): string
    {
        $prefixes = [
            'pourcentage' => 'REM-PCT',
            'montant_fixe' => 'REM-FIX',
            'quantite' => 'REM-QTE',
        ];

        $prefix = $prefixes[$typeRemise] ?? 'REM';

        // Trouver le dernier code avec ce préfixe
        $dernierCode = Remise::where('code', 'like', $prefix.'%')
            ->orderBy('code', 'desc')
            ->value('code');

        if ($dernierCode) {
            // Extraire le numéro et l'incrémenter
            $numero = (int) substr($dernierCode, strlen($prefix));
            $nouveauNumero = $numero + 1;
        } else {
            $nouveauNumero = 1;
        }

        // Formater avec des zéros de tête
        return $prefix.str_pad($nouveauNumero, 3, '0', STR_PAD_LEFT);
    }
}
