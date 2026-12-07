<?php

namespace App\Http\Controllers;

use App\Models\ModePaiement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ModePaiementController extends Controller
{
    /**
     * Afficher la liste des modes de paiement
     */
    public function index()
    {
        $modesPaiement = ModePaiement::parOrdre()->get();

        return response()->json($modesPaiement);
    }

    /**
     * Afficher un mode de paiement spécifique
     */
    public function show(ModePaiement $modePaiement)
    {
        return response()->json($modePaiement);
    }

    /**
     * Créer un nouveau mode de paiement
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'libelle' => 'required|string|max:255|unique:mode_paiements',
            'description' => 'nullable|string',
            'delai_echeance' => 'required|integer|min:0|max:365',
            'actif' => 'boolean',
            // Champs de gestion comptable
            'compte_comptable' => 'nullable|string|max:20',
            'type_comptabilisation' => 'nullable|in:debit,credit',
            'journal_comptable' => 'nullable|string|max:10',
            // Champs de sécurité et traçabilité
            'securise' => 'boolean',
            'exige_reference' => 'boolean',
            'exige_justificatif' => 'boolean',
            // Champs de gestion des commissions
            'commission_fixe' => 'nullable|numeric|min:0',
            'commission_pourcentage' => 'nullable|numeric|min:0|max:100',
            'frais_fixes' => 'nullable|numeric|min:0',
            // Champs de configuration avancée
            'ordre_affichage' => 'nullable|integer|min:0',
            'couleur' => 'nullable|string|max:7',
            'icone' => 'nullable|string|max:50',
            'groupe' => 'nullable|string|max:50',
            // Champs de validation et limites
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0',
            'valide_automatiquement' => 'boolean',
            // Champs de configuration bancaire
            'banque_associee' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:50',
            'swift_code' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:50',
            // Champs de métadonnées
            'parametres_specifiques' => 'nullable|array',
            'notes_internes' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        // Valider et nettoyer la couleur
        if (isset($data['couleur'])) {
            $data['couleur'] = ModePaiement::validerCouleur($data['couleur']);
        }

        $modePaiement = ModePaiement::create($data);

        return response()->json($modePaiement, 201);
    }

    /**
     * Mettre à jour un mode de paiement
     */
    public function update(Request $request, ModePaiement $modePaiement): JsonResponse
    {
        $request->validate([
            'libelle' => 'required|string|max:255|unique:mode_paiements,libelle,'.$modePaiement->id,
            'description' => 'nullable|string',
            'delai_echeance' => 'required|integer|min:0|max:365',
            'actif' => 'boolean',
            // Champs de gestion comptable
            'compte_comptable' => 'nullable|string|max:20',
            'type_comptabilisation' => 'nullable|in:debit,credit',
            'journal_comptable' => 'nullable|string|max:10',
            // Champs de sécurité et traçabilité
            'securise' => 'boolean',
            'exige_reference' => 'boolean',
            'exige_justificatif' => 'boolean',
            // Champs de gestion des commissions
            'commission_fixe' => 'nullable|numeric|min:0',
            'commission_pourcentage' => 'nullable|numeric|min:0|max:100',
            'frais_fixes' => 'nullable|numeric|min:0',
            // Champs de configuration avancée
            'ordre_affichage' => 'nullable|integer|min:0',
            'couleur' => 'nullable|string|max:7',
            'icone' => 'nullable|string|max:50',
            'groupe' => 'nullable|string|max:50',
            // Champs de validation et limites
            'montant_minimum' => 'nullable|numeric|min:0',
            'montant_maximum' => 'nullable|numeric|min:0',
            'valide_automatiquement' => 'boolean',
            // Champs de configuration bancaire
            'banque_associee' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:50',
            'swift_code' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:50',
            // Champs de métadonnées
            'parametres_specifiques' => 'nullable|array',
            'notes_internes' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['updated_by'] = Auth::id();

        // Valider et nettoyer la couleur
        if (isset($data['couleur'])) {
            $data['couleur'] = ModePaiement::validerCouleur($data['couleur']);
        }

        $modePaiement->update($data);

        return response()->json($modePaiement);
    }

    /**
     * Supprimer définitivement un mode de paiement
     */
    public function destroy(ModePaiement $modePaiement): JsonResponse
    {
        if ($modePaiement->systeme) {
            return response()->json([
                'message' => 'Ce mode de paiement est un mode système et ne peut pas être supprimé.',
            ], 422);
        }

        // Vérifier si le mode de paiement est utilisé dans des paiements
        if ($modePaiement->paiements()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer ce mode de paiement car il est utilisé dans des paiements existants',
            ], 422);
        }

        $modePaiement->delete();

        return response()->json(['message' => 'Mode de paiement supprimé définitivement']);
    }

    /**
     * Désactiver un mode de paiement
     */
    public function desactiver(ModePaiement $modePaiement): JsonResponse
    {
        $modePaiement->update(['actif' => false, 'updated_by' => Auth::id(),
            'updated_by_uuid' => auth()->user()?->uuid, ]);

        return response()->json(['message' => 'Mode de paiement désactivé avec succès']);
    }

    /**
     * Réactiver un mode de paiement
     */
    public function reactiver(ModePaiement $modePaiement): JsonResponse
    {
        $modePaiement->update(['actif' => true, 'updated_by' => Auth::id(),
            'updated_by_uuid' => auth()->user()?->uuid, ]);

        return response()->json(['message' => 'Mode de paiement réactivé avec succès']);
    }

    /**
     * Obtenir les modes de paiement actifs
     */
    public function getActifs(): JsonResponse
    {
        $modesPaiement = ModePaiement::actifs()->parOrdre()->get();

        return response()->json($modesPaiement);
    }

    /**
     * Obtenir les modes de paiement par groupe
     */
    public function getParGroupe(Request $request): JsonResponse
    {
        $groupe = $request->get('groupe');
        $modesPaiement = ModePaiement::parGroupe($groupe)->actifs()->parOrdre()->get();

        return response()->json($modesPaiement);
    }

    /**
     * Obtenir les statistiques des modes de paiement
     */
    public function getStatistiques(): JsonResponse
    {
        $stats = [
            'total' => ModePaiement::count(),
            'actifs' => ModePaiement::actifs()->count(),
            'securises' => ModePaiement::securises()->count(),
            'par_groupe' => ModePaiement::selectRaw('groupe, COUNT(*) as count')
                ->whereNotNull('groupe')
                ->groupBy('groupe')
                ->get(),
        ];

        return response()->json($stats);
    }
}
