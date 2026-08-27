<?php

namespace App\Http\Controllers;

use App\Models\OrdreProductionMarchandise;
use App\Models\LigneOrdreProductionMarchandise;
use App\Models\Marchandise;
use App\Models\MatierePremiere;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class OrdreProductionMarchandiseController extends Controller
{
    /**
     * Afficher la liste des ordres de production
     */
    public function index(Request $request)
    {
        $query = OrdreProductionMarchandise::with(['marchandise', 'responsable', 'lignes']);

        // Filtres
        if ($request->filled('statut')) {
            $query->parStatut($request->statut);
        }

        if ($request->filled('priorite')) {
            $query->parPriorite($request->priorite);
        }

        if ($request->filled('responsable_id')) {
            $query->parResponsable($request->responsable_id);
        }

        if ($request->filled('marchandise_id')) {
            $query->parMarchandise($request->marchandise_id);
        }

        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->parDate($request->date_debut, $request->date_fin);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                    ->orWhereHas('marchandise', function ($q2) use ($search) {
                        $q2->where('nom', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        // Tri
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $ordres = $query->get();

        return response()->json($ordres);
    }

    /**
     * Afficher un ordre de production spécifique
     */
    public function show($id)
    {
        $ordre = OrdreProductionMarchandise::with([
            'marchandise',
            'responsable',
            'lignes.matierePremiere',
            'lignes.marchandise',
            'productions'
        ])->findOrFail($id);

        return response()->json($ordre);
    }

    /**
     * Créer un nouvel ordre de production
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'numero' => 'required|string|unique:ordre_production_marchandises,numero',
            'marchandise_id' => 'required|exists:marchandises,id',
            'quantite_a_produire' => 'required|numeric|min:0.01',
            'date_debut' => 'required|date',
            'date_fin_prevue' => 'required|date|after:date_debut',
            'statut' => 'nullable|in:en_attente,en_cours,termine,annule',
            'priorite' => 'nullable|in:basse,normale,haute,urgente',
            'instructions' => 'nullable|string',
            'observations' => 'nullable|string',
            'lignes' => 'nullable|array',
            'lignes.*.composant_id' => 'required|integer',
            'lignes.*.quantite_requise' => 'required|numeric|min:0.01',
            'lignes.*.unite' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            Log::error('Erreur de validation ordre production marchandise (store)', [
                'errors' => $validator->errors()->toArray(),
                'data' => $request->all()
            ]);
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();

        try {
            // Créer l'ordre de production
            $ordre = OrdreProductionMarchandise::create([
                'numero' => $request->numero,
                'marchandise_id' => $request->marchandise_id,
                'quantite_a_produire' => $request->quantite_a_produire,
                'date_debut' => $request->date_debut,
                'date_fin_prevue' => $request->date_fin_prevue,
                'statut' => $request->statut ?? 'en_attente',
                'priorite' => $request->priorite ?? 'normale',
                'instructions' => $request->instructions,
                'observations' => $request->observations,
                'created_by' => Auth::id()
            ]);

            // Créer les lignes de l'ordre
            if ($request->lignes && count($request->lignes) > 0) {
                foreach ($request->lignes as $ligne) {
                    LigneOrdreProductionMarchandise::create([
                        'ordre_production_marchandise_id' => $ordre->id,
                        'composant_id' => $ligne['composant_id'],
                        'quantite_requise' => $ligne['quantite_requise'],
                        'unite' => $ligne['unite'] ?? ''
                    ]);
                }
            }

            DB::commit();

            $ordre->load(['marchandise', 'responsable', 'lignes.matierePremiere', 'lignes.marchandise']);

            Log::info('Ordre de production marchandise créé', ['ordre_id' => $ordre->id]);

            return response()->json($ordre, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de l\'ordre de production marchandise', [
                'erreur' => $e->getMessage(),
                'donnees' => $request->all()
            ]);

            return response()->json(['message' => 'Erreur lors de la création de l\'ordre de production'], 500);
        }
    }

    /**
     * Mettre à jour un ordre de production
     */
    public function update(Request $request, $id)
    {
        $ordre = OrdreProductionMarchandise::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'numero' => 'sometimes|required|string|unique:ordre_production_marchandises,numero,' . $id,
            'marchandise_id' => 'sometimes|required|exists:marchandises,id',
            'quantite_a_produire' => 'sometimes|required|numeric|min:0.01',
            'date_debut' => 'sometimes|required|date',
            'date_fin_prevue' => 'sometimes|required|date|after:date_debut',
            'statut' => 'nullable|in:en_attente,en_cours,termine,annule',
            'priorite' => 'nullable|in:basse,normale,haute,urgente',
            'instructions' => 'nullable|string',
            'observations' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Vérifier que l'ordre n'est pas terminé
        if ($ordre->statut === 'termine') {
            return response()->json(['message' => 'Impossible de modifier un ordre terminé'], 422);
        }

        $ordre->update(array_merge($request->all(), ['updated_by' => Auth::id()]));

        $ordre->load(['marchandise', 'responsable', 'lignes.matierePremiere', 'lignes.marchandise']);

        Log::info('Ordre de production marchandise mis à jour', ['ordre_id' => $ordre->id]);

        return response()->json($ordre);
    }

    /**
     * Supprimer un ordre de production
     */
    public function destroy($id)
    {
        $ordre = OrdreProductionMarchandise::findOrFail($id);

        // Vérifier que l'ordre n'est pas en cours ou terminé
        if (in_array($ordre->statut, ['en_cours', 'termine'])) {
            return response()->json(['message' => 'Impossible de supprimer un ordre en cours ou terminé'], 422);
        }

        $ordre->delete();

        Log::info('Ordre de production marchandise supprimé', ['ordre_id' => $ordre->id]);

        return response()->json(['message' => 'Ordre de production supprimé avec succès']);
    }

    /**
     * Démarrer un ordre de production
     */
    public function demarrer($id)
    {
        try {
            $ordre = OrdreProductionMarchandise::findOrFail($id);

            if ($ordre->statut !== 'en_attente') {
                return response()->json(['message' => 'Seuls les ordres en attente peuvent être démarrés'], 400);
            }

            $ordre->update([
                'statut' => 'en_cours',
                'date_debut_reelle' => now()
            ]);

            return response()->json(['message' => 'Ordre de production démarré avec succès']);
        } catch (\Exception $e) {
            Log::error('Erreur lors du démarrage de l\'ordre de production', [
                'ordre_id' => $id,
                'erreur' => $e->getMessage()
            ]);

            return response()->json(['message' => 'Erreur lors du démarrage de l\'ordre de production'], 500);
        }
    }

    /**
     * Terminer un ordre de production
     */
    public function terminer(Request $request, $id)
    {
        $ordre = OrdreProductionMarchandise::with(['lignes', 'marchandise'])->findOrFail($id);

        if ($ordre->statut === 'termine') {
            return response()->json(['message' => 'L\'ordre est déjà terminé'], 422);
        }

        $validator = Validator::make($request->all(), [
            'quantite_produite' => 'required|numeric|min:0.01',
            'cout_reel' => 'nullable|numeric|min:0',
            'cout_total' => 'nullable|numeric|min:0',
            'temps_reel_heures' => 'nullable|numeric|min:0',
            'qualite_reelle' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'composants_consommes' => 'nullable|array',
            'composants_consommes.*' => 'numeric|min:0',
            'composants_couts' => 'nullable|array',
            'composants_couts.*' => 'numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $donneesProduction = $request->only([
                'quantite_produite',
                'cout_reel',
                'cout_total',
                'temps_reel_heures',
                'qualite_reelle',
                'notes',
                'composants_consommes',
                'composants_couts'
            ]);

            // Ajouter l'ID de l'utilisateur connecté
            $donneesProduction['operateur_id'] = Auth::id();

            $marchandiseProduite = $ordre->terminer($donneesProduction);

            return response()->json([
                'message' => 'Ordre de production terminé avec succès',
                'marchandise_produite' => $marchandiseProduite
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la finalisation de l\'ordre de production', [
                'ordre_id' => $ordre->id,
                'erreur' => $e->getMessage()
            ]);

            return response()->json(['message' => 'Erreur lors de la finalisation de l\'ordre'], 500);
        }
    }

    /**
     * Annuler un ordre de production
     */
    public function annuler($id)
    {
        $ordre = OrdreProductionMarchandise::findOrFail($id);

        if ($ordre->statut === 'termine') {
            return response()->json(['message' => 'Impossible d\'annuler un ordre terminé'], 422);
        }

        $ordre->annuler();

        return response()->json(['message' => 'Ordre de production annulé avec succès']);
    }

    /**
     * Reprendre un ordre de production
     */
    public function reprendre($id)
    {
        $ordre = OrdreProductionMarchandise::findOrFail($id);

        if ($ordre->statut !== 'en_pause') {
            return response()->json(['message' => 'Seuls les ordres en pause peuvent être repris'], 422);
        }

        $ordre->reprendre();

        return response()->json(['message' => 'Ordre de production repris avec succès']);
    }

    /**
     * Générer un numéro d'ordre
     */
    public function genererNumero()
    {
        $numero = OrdreProductionMarchandise::genererNumero();
        return response()->json(['code' => $numero]);
    }

    /**
     * Obtenir les marchandises disponibles
     */
    public function getMarchandises()
    {
        $marchandises = Marchandise::where('actif', true)
            ->orderBy('libelle')
            ->get(['id', 'code', 'libelle', 'unite_mesure', 'stock_actuel']);

        return response()->json($marchandises);
    }

    /**
     * Obtenir les matières premières disponibles
     */
    public function getMatieresPremieres()
    {
        $matieresPremieres = MatierePremiere::where('actif', true)
            ->orderBy('nom')
            ->get(['id', 'code', 'nom', 'unite', 'stock_actuel']);

        return response()->json($matieresPremieres);
    }

    /**
     * Obtenir les utilisateurs responsables
     */
    public function getResponsables()
    {
        $responsables = User::orderBy('name')->get(['id', 'name', 'email']);
        return response()->json($responsables);
    }

    /**
     * Statistiques des ordres de production
     */
    public function statistiques()
    {
        $stats = [
            'total' => OrdreProductionMarchandise::count(),
            'planifies' => OrdreProductionMarchandise::where('statut', 'planifie')->count(),
            'en_cours' => OrdreProductionMarchandise::where('statut', 'en_cours')->count(),
            'termines' => OrdreProductionMarchandise::where('statut', 'termine')->count(),
            'annules' => OrdreProductionMarchandise::where('statut', 'annule')->count(),
            'en_pause' => OrdreProductionMarchandise::where('statut', 'en_pause')->count(),
            'par_priorite' => [
                'basse' => OrdreProductionMarchandise::where('priorite', 'basse')->count(),
                'normale' => OrdreProductionMarchandise::where('priorite', 'normale')->count(),
                'haute' => OrdreProductionMarchandise::where('priorite', 'haute')->count(),
                'urgente' => OrdreProductionMarchandise::where('priorite', 'urgente')->count()
            ],
            'cout_total_prevue' => OrdreProductionMarchandise::sum('cout_prevue'),
            'cout_total_reel' => OrdreProductionMarchandise::whereNotNull('cout_reel')->sum('cout_reel'),
            'quantite_totale_prevue' => OrdreProductionMarchandise::sum('quantite_prevue'),
            'quantite_totale_produite' => OrdreProductionMarchandise::sum('quantite_produite')
        ];

        return response()->json($stats);
    }

    /**
     * Exporter les données
     */
    public function export(Request $request)
    {
        $query = OrdreProductionMarchandise::with(['marchandise', 'responsable']);

        // Appliquer les mêmes filtres que dans index()
        if ($request->filled('statut')) {
            $query->parStatut($request->statut);
        }

        if ($request->filled('priorite')) {
            $query->parPriorite($request->priorite);
        }

        if ($request->filled('responsable_id')) {
            $query->parResponsable($request->responsable_id);
        }

        if ($request->filled('marchandise_id')) {
            $query->parMarchandise($request->marchandise_id);
        }

        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->parDate($request->date_debut, $request->date_fin);
        }

        $ordres = $query->get();

        $format = $request->get('format', 'csv');

        if ($format === 'csv') {
            return $this->exportCsv($ordres);
        } else {
            return $this->exportPdf($ordres);
        }
    }

    private function exportCsv($ordres)
    {
        $filename = 'ordres_production_marchandises_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($ordres) {
            $file = fopen('php://output', 'w');

            // En-têtes
            fputcsv($file, [
                'Numéro',
                'Marchandise',
                'Quantité prévue',
                'Quantité produite',
                'Date début prévue',
                'Date fin prévue',
                'Statut',
                'Priorité',
                'Responsable',
                'Coût prévu',
                'Coût réel',
                'Temps prévu (h)',
                'Temps réel (h)',
                'Qualité prévue',
                'Qualité réelle'
            ]);

            // Données
            foreach ($ordres as $ordre) {
                fputcsv($file, [
                    $ordre->numero,
                    $ordre->marchandise?->nom,
                    $ordre->quantite_prevue,
                    $ordre->quantite_produite,
                    $ordre->date_debut_prevue?->format('d/m/Y H:i'),
                    $ordre->date_fin_prevue?->format('d/m/Y H:i'),
                    $ordre->statut_label,
                    $ordre->priorite_label,
                    $ordre->responsable?->name,
                    $ordre->cout_prevue,
                    $ordre->cout_reel,
                    $ordre->temps_prevue_heures,
                    $ordre->temps_reel_heures,
                    $ordre->qualite_prevue,
                    $ordre->qualite_reelle
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportPdf($ordres)
    {
        // Implémentation PDF si nécessaire
        return response()->json(['message' => 'Export PDF non implémenté']);
    }
}
