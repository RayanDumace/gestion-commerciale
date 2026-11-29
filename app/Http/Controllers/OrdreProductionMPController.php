<?php

namespace App\Http\Controllers;

use App\Models\Marchandise;
use App\Models\MatierePremiere;
use App\Models\OrdreProductionMP;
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
            Log::error('Erreur lors de la récupération des ordres de production MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des ordres'], 500);
        }
    }

    public function show($id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProductionMP::class, $id, ['matierePremiere', 'responsable', 'lignes.composant']);
            if (! $ordre) {
                return response()->json(['message' => 'Ordre de production non trouvé'], 404);
            }

            return response()->json($ordre);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'ordre de production MP: '.$e->getMessage());

            return response()->json(['message' => 'Ordre de production non trouvé'], 404);
        }
    }

    public function store(Request $request)
    {
        try {
            Log::info('Données reçues pour création:', $request->all());

            $validated = $request->validate([
                'numero' => 'required|string|unique:ordre_production_m_p_s,numero|max:50',
                'matiere_premiere_id' => 'required_without:matiere_premiere_uuid|nullable|exists:matieres_premieres,id',

                'matiere_premiere_uuid' => 'required_without:matiere_premiere_id|nullable|exists:matieres_premieres,uuid',
                'quantite_a_produire' => 'required|numeric|min:0.01',
                'date_debut' => 'required|date',
                'date_fin_prevue' => 'required|date|after:date_debut',
                'statut' => 'required|in:en_attente,en_cours,termine,annule',
                'priorite' => 'required|in:basse,normale,haute,urgente',
                'instructions' => 'nullable|string',
                'observations' => 'nullable|string',
                'cout_estime' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',

                'responsable_uuid' => 'nullable|exists:users,uuid',
                'temps_estime_heures' => 'nullable|numeric|min:0',
                'lignes' => 'nullable|array',
                'lignes.*.composant_id' => 'required_with:lignes|integer',
                'lignes.*.quantite_requise' => 'required_with:lignes|numeric|min:0.01',
                'lignes.*.unite' => 'required_with:lignes|string',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'matiere_premiere' => 'matieres_premieres',
                'responsable' => 'users',
            ]);

            DB::beginTransaction();

            $ordre = OrdreProductionMP::create($validated);

            if (! empty($validated['lignes'])) {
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
                'ordre' => $ordre,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            return response()->json(['message' => 'Erreur de validation', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de l\'ordre de production MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la création de l\'ordre'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProductionMP::class, $id);
            if (! $ordre) {
                return response()->json(['message' => 'Ordre de production non trouvé'], 404);
            }

            $validated = $request->validate([
                'numero' => ['required', 'string', Rule::unique('ordre_production_m_p_s')->ignore(\App\Services\UuidForeignKeyResolver::idForUuid('ordre_production_m_p_s', $id) ?? $id), 'max:50'],
                'matiere_premiere_id' => 'required_without:matiere_premiere_uuid|nullable|exists:matieres_premieres,id',

                'matiere_premiere_uuid' => 'required_without:matiere_premiere_id|nullable|exists:matieres_premieres,uuid',
                'quantite_a_produire' => 'required|numeric|min:0.01',
                'date_debut' => 'required|date',
                'date_fin_prevue' => 'required|date|after:date_debut',
                'statut' => 'required|in:en_attente,en_cours,termine,annule',
                'priorite' => 'required|in:basse,normale,haute,urgente',
                'instructions' => 'nullable|string',
                'observations' => 'nullable|string',
                'cout_estime' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',

                'responsable_uuid' => 'nullable|exists:users,uuid',
                'temps_estime_heures' => 'nullable|numeric|min:0',
                'lignes' => 'nullable|array',
                'lignes.*.composant_id' => 'required_with:lignes|integer',
                'lignes.*.quantite_requise' => 'required_with:lignes|numeric|min:0.01',
                'lignes.*.unite' => 'required_with:lignes|string',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'matiere_premiere' => 'matieres_premieres',
                'responsable' => 'users',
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
                'ordre' => $ordre,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            return response()->json(['message' => 'Erreur de validation', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour de l\'ordre de production MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la mise à jour de l\'ordre'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProductionMP::class, $id);
            if (! $ordre) {
                return response()->json(['message' => 'Ordre de production non trouvé'], 404);
            }

            if (! $ordre->peutEtreModifie()) {
                return response()->json(['message' => 'Cet ordre ne peut pas être supprimé'], 422);
            }

            $ordre->delete();

            return response()->json(['message' => 'Ordre de production supprimé avec succès']);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression de l\'ordre de production MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la suppression de l\'ordre'], 500);
        }
    }

    public function demarrer($id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProductionMP::class, $id);
            if (! $ordre) {
                return response()->json(['message' => 'Ordre de production non trouvé'], 404);
            }
            $ordre->demarrer();

            $ordre->load(['matierePremiere', 'responsable', 'lignes.composant']);

            return response()->json([
                'message' => 'Ordre de production démarré avec succès',
                'ordre' => $ordre,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du démarrage de l\'ordre de production MP: '.$e->getMessage());

            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function terminer(Request $request, $id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProductionMP::class, $id);
            if (! $ordre) {
                return response()->json(['message' => 'Ordre de production non trouvé'], 404);
            }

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
                    'composants_consommes.*' => 'numeric|min:0',
                ]);

                $donneesProduction = $validated;
            }

            $ordre->terminer($donneesProduction);

            $ordre->load(['matierePremiere', 'responsable', 'lignes.composant', 'productions']);

            return response()->json([
                'message' => 'Ordre de production terminé avec succès',
                'ordre' => $ordre,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la finalisation de l\'ordre de production MP: '.$e->getMessage());

            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function genererCode()
    {
        try {
            Log::info('Méthode genererCode appelée');

            $dernierOrdre = OrdreProductionMP::where('numero', 'like', 'OPM'.date('Y').'%')
                ->orderBy('numero', 'desc')
                ->first();

            $annee = date('Y');
            $sequence = 1;

            if ($dernierOrdre) {
                $derniereSequence = (int) substr($dernierOrdre->numero, -4);
                $sequence = $derniereSequence + 1;
            }

            $numero = 'OPM'.$annee.str_pad($sequence, 4, '0', STR_PAD_LEFT);

            Log::info('Numéro généré: '.$numero);

            return response()->json(['numero' => $numero]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du numéro d\'ordre: '.$e->getMessage());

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

            Log::info('Matières premières récupérées: '.$matieresPremieres->count());

            return response()->json($matieresPremieres);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des matières premières: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des matières premières'], 500);
        }
    }

    public function getComposants()
    {
        try {
            $matieresPremieres = MatierePremiere::where('actif', true)
                ->select('id', 'uuid', 'nom', 'unite', 'stock_actuel', 'prix_achat_moyen as prix_unitaire_moyen')
                ->get()
                ->map(function ($mp) {
                    $mp->composant_type = 'mp';

                    return $mp;
                });

            $marchandises = Marchandise::where('actif', true)
                ->select('id', 'uuid', 'libelle as nom', 'unite_mesure as unite', 'stock_actuel', 'prix_achat_moyen as prix_unitaire_moyen')
                ->get()
                ->map(function ($march) {
                    $march->composant_type = 'marchandise';

                    return $march;
                });

            $composants = $matieresPremieres->concat($marchandises);

            return response()->json($composants);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des composants: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des composants'], 500);
        }
    }

    public function statistiques()
    {
        $stats = [
            'total' => OrdreProductionMP::count(),
            'en_attente' => OrdreProductionMP::where('statut', 'en_attente')->count(),
            'planifies' => OrdreProductionMP::where('statut', 'planifie')->count(),
            'en_cours' => OrdreProductionMP::where('statut', 'en_cours')->count(),
            'termines' => OrdreProductionMP::where('statut', 'termine')->count(),
            'annules' => OrdreProductionMP::where('statut', 'annule')->count(),
            'en_pause' => OrdreProductionMP::where('statut', 'en_pause')->count(),
            'par_priorite' => [
                'basse' => OrdreProductionMP::where('priorite', 'basse')->count(),
                'normale' => OrdreProductionMP::where('priorite', 'normale')->count(),
                'haute' => OrdreProductionMP::where('priorite', 'haute')->count(),
                'urgente' => OrdreProductionMP::where('priorite', 'urgente')->count(),
            ],
            'cout_total_prevu' => OrdreProductionMP::sum('cout_estime'),
            'cout_total_reel' => OrdreProductionMP::sum('cout_reel'),
            'quantite_totale_prevue' => OrdreProductionMP::sum('quantite_a_produire'),
            'quantite_totale_produite' => OrdreProductionMP::sum('quantite_produite'),
        ];

        return response()->json($stats);
    }

    public function getUtilisateurs()
    {
        try {
            $utilisateurs = User::orderBy('name')
                ->get(['id', 'uuid', 'name', 'email']);

            return response()->json($utilisateurs);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des utilisateurs: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des utilisateurs'], 500);
        }
    }
}
