<?php

namespace App\Http\Controllers;

use App\Models\OrdreProductionMP;
use App\Models\MatierePremiere;
use App\Models\Marchandise;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class OrdreProductionMPController extends Controller
{
    public function index()
    {
        try {
            $ordres = OrdreProductionMP::with(['matierePremiere', 'responsable', 'lignes.composant'])
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json($ordres);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des ordres de production MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la récupération des ordres'], 500);
        }
    }

    public function show($id)
    {
        try {
            $ordre = OrdreProductionMP::with(['matierePremiere', 'responsable', 'lignes.composant'])
                ->findOrFail($id);

            return response()->json($ordre);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'ordre de production MP: ' . $e->getMessage());
            return response()->json(['message' => 'Ordre de production non trouvé'], 404);
        }
    }

    public function store(Request $request)
    {
        try {
            Log::info('Données reçues pour création:', $request->all());

            $validated = $request->validate([
                'numero' => 'required|string|unique:ordre_production_m_p_s,numero|max:50',
                'matiere_premiere_id' => 'required|exists:matieres_premieres,id',
                'quantite_a_produire' => 'required|numeric|min:0.01',
                'date_debut' => 'required|date',
                'date_fin_prevue' => 'required|date|after:date_debut',
                'statut' => 'required|in:en_attente,en_cours,termine,annule',
                'priorite' => 'required|in:basse,normale,haute,urgente',
                'instructions' => 'nullable|string',
                'observations' => 'nullable|string',
                'cout_estime' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',
                'temps_estime_heures' => 'nullable|numeric|min:0',
                'lignes' => 'nullable|array',
                'lignes.*.composant_id' => 'required_with:lignes|integer',
                'lignes.*.quantite_requise' => 'required_with:lignes|numeric|min:0.01',
                'lignes.*.unite' => 'required_with:lignes|string',
            ]);

            DB::beginTransaction();

            $ordre = OrdreProductionMP::create($validated);

            if (!empty($validated['lignes'])) {
                foreach ($validated['lignes'] as $ligne) {
                    // Déterminer automatiquement le type de composant
                    $composantType = 'matiere_premiere'; // Par défaut pour les ordres de production MP

                    // Vérifier si c'est une marchandise
                    $marchandise = \App\Models\Marchandise::find($ligne['composant_id']);
                    if ($marchandise) {
                        $composantType = 'marchandise';
                    }

                    $ligne['composant_type'] = $composantType;
                    $ordre->lignes()->create($ligne);
                }
            }

            DB::commit();

            $ordre->load(['matierePremiere', 'responsable', 'lignes.composant']);

            return response()->json([
                'message' => 'Ordre de production créé avec succès',
                'ordre' => $ordre
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erreur de validation', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de l\'ordre de production MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la création de l\'ordre'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $ordre = OrdreProductionMP::findOrFail($id);

            $validated = $request->validate([
                'numero' => ['required', 'string', Rule::unique('ordre_production_m_p_s')->ignore($id), 'max:50'],
                'matiere_premiere_id' => 'required|exists:matieres_premieres,id',
                'quantite_a_produire' => 'required|numeric|min:0.01',
                'date_debut' => 'required|date',
                'date_fin_prevue' => 'required|date|after:date_debut',
                'statut' => 'required|in:en_attente,en_cours,termine,annule',
                'priorite' => 'required|in:basse,normale,haute,urgente',
                'instructions' => 'nullable|string',
                'observations' => 'nullable|string',
                'cout_estime' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',
                'temps_estime_heures' => 'nullable|numeric|min:0',
                'lignes' => 'nullable|array',
                'lignes.*.composant_id' => 'required_with:lignes|integer',
                'lignes.*.quantite_requise' => 'required_with:lignes|numeric|min:0.01',
                'lignes.*.unite' => 'required_with:lignes|string',
            ]);

            DB::beginTransaction();

            $ordre->update($validated);

            if (isset($validated['lignes'])) {
                $ordre->lignes()->delete();
                foreach ($validated['lignes'] as $ligne) {
                    // Déterminer automatiquement le type de composant
                    $composantType = 'matiere_premiere'; // Par défaut pour les ordres de production MP

                    // Vérifier si c'est une marchandise
                    $marchandise = \App\Models\Marchandise::find($ligne['composant_id']);
                    if ($marchandise) {
                        $composantType = 'marchandise';
                    }

                    $ligne['composant_type'] = $composantType;
                    $ordre->lignes()->create($ligne);
                }
            }

            DB::commit();

            $ordre->load(['matierePremiere', 'responsable', 'lignes.composant']);

            return response()->json([
                'message' => 'Ordre de production mis à jour avec succès',
                'ordre' => $ordre
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erreur de validation', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour de l\'ordre de production MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la mise à jour de l\'ordre'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $ordre = OrdreProductionMP::findOrFail($id);

            if (!$ordre->peutEtreModifie()) {
                return response()->json(['message' => 'Cet ordre ne peut pas être supprimé'], 422);
            }

            $ordre->delete();

            return response()->json(['message' => 'Ordre de production supprimé avec succès']);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression de l\'ordre de production MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la suppression de l\'ordre'], 500);
        }
    }

    public function demarrer($id)
    {
        try {
            $ordre = OrdreProductionMP::findOrFail($id);
            $ordre->demarrer();

            $ordre->load(['matierePremiere', 'responsable', 'lignes.composant']);

            return response()->json([
                'message' => 'Ordre de production démarré avec succès',
                'ordre' => $ordre
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du démarrage de l\'ordre de production MP: ' . $e->getMessage());
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function terminer(Request $request, $id)
    {
        try {
            $ordre = OrdreProductionMP::findOrFail($id);

            // Valider les données de production si fournies
            $donneesProduction = null;
            if ($request->has('quantite_produite')) {
                $validated = $request->validate([
                    'quantite_produite' => 'required|numeric|min:0.01',
                    'temps_production_heures' => 'nullable|numeric|min:0',
                    'cout_unitaire' => 'nullable|numeric|min:0',
                    'qualite' => 'nullable|numeric|min:0|max:100',
                    'observations' => 'nullable|string',
                    'operateur' => 'nullable|string',
                    'atelier' => 'nullable|string',
                    'machine' => 'nullable|string',
                    'statut_qualite' => 'nullable|in:conforme,non_conforme,a_controler',
                    'notes_qualite' => 'nullable|string',
                    'composants_consommes' => 'nullable|array',
                    'composants_consommes.*' => 'numeric|min:0'
                ]);

                $donneesProduction = $validated;
            }

            $ordre->terminer($donneesProduction);

            $ordre->load(['matierePremiere', 'responsable', 'lignes.composant', 'productions']);

            return response()->json([
                'message' => 'Ordre de production terminé avec succès',
                'ordre' => $ordre
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la finalisation de l\'ordre de production MP: ' . $e->getMessage());
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function genererCode()
    {
        try {
            Log::info('Méthode genererCode appelée');

            $dernierOrdre = OrdreProductionMP::where('numero', 'like', 'OPM' . date('Y') . '%')
                ->orderBy('numero', 'desc')
                ->first();

            $annee = date('Y');
            $sequence = 1;

            if ($dernierOrdre) {
                $derniereSequence = (int) substr($dernierOrdre->numero, -4);
                $sequence = $derniereSequence + 1;
            }

            $numero = 'OPM' . $annee . str_pad($sequence, 4, '0', STR_PAD_LEFT);

            Log::info('Numéro généré: ' . $numero);
            return response()->json(['numero' => $numero]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du numéro d\'ordre: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la génération du numéro'], 500);
        }
    }

    public function getMatieresPremieres()
    {
        try {
            Log::info('Méthode getMatieresPremieres appelée');

            $matieresPremieres = MatierePremiere::where('actif', true)
                ->orderBy('nom')
                ->get();

            Log::info('Matières premières récupérées: ' . $matieresPremieres->count());
            return response()->json($matieresPremieres);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des matières premières: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la récupération des matières premières'], 500);
        }
    }

    public function getComposants()
    {
        try {
            $matieresPremieres = MatierePremiere::where('actif', true)
                ->select('id', 'nom', 'unite', 'stock_actuel', 'prix_achat_moyen as prix_unitaire_moyen')
                ->get()
                ->map(function ($mp) {
                    $mp->composant_type = 'matiere_premiere';
                    return $mp;
                });

            $marchandises = Marchandise::where('actif', true)
                ->select('id', 'libelle as nom', 'unite_mesure as unite', 'stock_actuel', 'prix_unitaire_moyen')
                ->get()
                ->map(function ($march) {
                    $march->composant_type = 'marchandise';
                    return $march;
                });

            $composants = $matieresPremieres->concat($marchandises);

            return response()->json($composants);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des composants: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la récupération des composants'], 500);
        }
    }

    public function getUtilisateurs()
    {
        try {
            $utilisateurs = User::where('actif', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email']);

            return response()->json($utilisateurs);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des utilisateurs: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la récupération des utilisateurs'], 500);
        }
    }
}
