<?php

namespace App\Http\Controllers;

use App\Models\LigneOrdreProductionMarchandise;
use App\Models\Marchandise;
use App\Models\MatierePremiere;
use App\Models\OrdreProductionMarchandise;
use App\Models\User;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OrdreProductionMarchandiseController extends Controller
{
    private function findOrdre(string $id): ?OrdreProductionMarchandise
    {
        return UuidForeignKeyResolver::findModel(OrdreProductionMarchandise::class, $id);
    }

    private function applyFilters(Request $request, $query): void
    {
        if ($request->filled('statut')) {
            $query->parStatut($request->statut);
        }

        if ($request->filled('priorite')) {
            $query->parPriorite($request->priorite);
        }

        $responsable = UuidForeignKeyResolver::value($request, 'responsable', 'users');
        if ($responsable) {
            $query->parResponsable($responsable);
        }

        $marchandise = UuidForeignKeyResolver::value($request, 'marchandise', 'marchandises');
        if ($marchandise) {
            $query->parMarchandise($marchandise);
        }

        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereBetween('date_debut', [$request->date_debut, $request->date_fin]);
        } elseif ($request->filled('date_debut')) {
            $query->whereDate('date_debut', '>=', $request->date_debut);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('numero', 'like', "%{$search}%")
                    ->orWhereHas('marchandise', function ($query) use ($search): void {
                        $query->where('libelle', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }
    }

    private function sortColumn(Request $request): string
    {
        $allowed = UuidForeignKeyResolver::existingColumns('ordre_production_marchandises', [
            'created_at', 'numero', 'date_debut', 'date_fin_prevue', 'quantite_a_produire', 'statut', 'priorite',
        ]);
        $requested = (string) $request->get('sort_by', 'created_at');

        if (in_array($requested, $allowed, true)) {
            return $requested;
        }

        return in_array('created_at', $allowed, true) ? 'created_at' : ($allowed[0] ?? 'id');
    }

    /**
     * @return array<string, string>
     */
    private function ligneRules(string $prefix): array
    {
        return [
            $prefix.'.composant_id' => 'required|integer',
            $prefix.'.composant_type' => 'required|in:mp,marchandise,matiere_premiere',
            $prefix.'.quantite_requise' => 'required|numeric|min:0.01',
            $prefix.'.unite' => 'nullable|string|max:20',
            $prefix.'.cout_prevue' => 'nullable|numeric|min:0',
            $prefix.'.cout_reel' => 'nullable|numeric|min:0',
            $prefix.'.notes' => 'nullable|string',
        ];
    }

    /**
     * @param  array<string, mixed>  $ligne
     * @return array<string, mixed>
     */
    private function ligneAttributes(array $ligne, string $ordreUuid): array
    {
        $type = $ligne['composant_type'] === 'matiere_premiere' ? 'mp' : $ligne['composant_type'];

        return UuidForeignKeyResolver::pivotAttributes('ligne_ordre_production_marchandises', [
            'ordre_production_marchandise_uuid' => $ordreUuid,
            'composant_id' => $ligne['composant_id'],
            'composant_type' => $type,
            'quantite_requise' => $ligne['quantite_requise'],
            'quantite_consommee' => $ligne['quantite_consommee'] ?? null,
            'unite' => $ligne['unite'] ?? null,
            'cout_prevue' => $ligne['cout_prevue'] ?? null,
            'cout_reel' => $ligne['cout_reel'] ?? null,
            'notes' => $ligne['notes'] ?? null,
        ]);
    }

    public function index(Request $request)
    {
        $query = OrdreProductionMarchandise::with(['marchandise', 'responsable', 'lignes']);
        $this->applyFilters($request, $query);

        $sortOrder = strtolower((string) $request->get('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $ordres = $query->orderBy($this->sortColumn($request), $sortOrder)->get();

        return response()->json($ordres);
    }

    public function show(string $id)
    {
        $ordre = UuidForeignKeyResolver::findModel(OrdreProductionMarchandise::class, $id, [
            'marchandise',
            'responsable',
            'lignes.matierePremiere',
            'lignes.marchandise',
            'productions',
        ]);

        if (! $ordre) {
            return response()->json(['message' => 'Ordre de production introuvable'], 404);
        }

        return response()->json($ordre);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'numero' => 'required|string|unique:ordre_production_marchandises,numero',
            'marchandise_id' => 'required_without:marchandise_uuid|nullable|exists:marchandises,id',
            'marchandise_uuid' => 'required_without:marchandise_id|nullable|exists:marchandises,uuid',
            'quantite_a_produire' => 'required|numeric|min:0.01',
            'date_debut' => 'required|date',
            'date_fin_prevue' => 'required|date|after_or_equal:date_debut',
            'cout_prevue' => 'nullable|numeric|min:0',
            'temps_prevue_heures' => 'nullable|numeric|min:0',
            'qualite_prevue' => 'nullable|numeric|min:0|max:100',
            'statut' => 'nullable|in:en_attente,planifie,en_cours,termine,annule,en_pause',
            'priorite' => 'nullable|in:basse,normale,haute,urgente',
            'instructions' => 'nullable|string',
            'observations' => 'nullable|string',
            'responsable_id' => 'nullable|exists:users,id',
            'responsable_uuid' => 'nullable|exists:users,uuid',
            'lignes' => 'nullable|array',
        ] + $this->ligneRules('lignes.*'));

        if ($validator->fails()) {
            Log::error('Erreur de validation ordre production marchandise (store)', [
                'errors' => $validator->errors()->toArray(),
            ]);

            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();

        try {
            $donnees = UuidForeignKeyResolver::resolve($request->only([
                'numero',
                'marchandise_id',
                'marchandise_uuid',
                'quantite_a_produire',
                'date_debut',
                'date_fin_prevue',
                'cout_prevue',
                'temps_prevue_heures',
                'qualite_prevue',
                'statut',
                'priorite',
                'instructions',
                'observations',
                'responsable_id',
                'responsable_uuid',
            ]), [
                'marchandise' => 'marchandises',
                'responsable' => 'users',
            ]);

            $donnees['statut'] = $donnees['statut'] ?? 'en_attente';
            $donnees['priorite'] = $donnees['priorite'] ?? 'normale';
            $donnees['created_by_uuid'] = UuidForeignKeyResolver::routeIdentifier(Auth::user());
            $donnees = UuidForeignKeyResolver::pivotAttributes('ordre_production_marchandises', $donnees);

            $ordre = OrdreProductionMarchandise::create($donnees);
            $ordreUuid = UuidForeignKeyResolver::routeIdentifier($ordre);

            foreach ($request->input('lignes', []) as $ligne) {
                LigneOrdreProductionMarchandise::create($this->ligneAttributes($ligne, $ordreUuid));
            }

            DB::commit();

            $ordre->load(['marchandise', 'responsable', 'lignes.matierePremiere', 'lignes.marchandise']);
            Log::info('Ordre de production marchandise créé', ['ordre_id' => $ordre->getKey()]);

            return response()->json($ordre, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de l\'ordre de production marchandise', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Erreur lors de la création de l\'ordre de production'], 500);
        }
    }

    public function update(Request $request, string $id)
    {
        $ordre = $this->findOrdre($id);
        if (! $ordre) {
            return response()->json(['message' => 'Ordre de production introuvable'], 404);
        }

        if ($ordre->statut === 'termine') {
            return response()->json(['message' => 'Impossible de modifier un ordre terminé'], 422);
        }

        $validator = Validator::make($request->all(), [
            'numero' => 'sometimes|required|string|unique:ordre_production_marchandises,numero,'.$ordre->getKey(),
            'marchandise_id' => 'sometimes|required_without:marchandise_uuid|nullable|exists:marchandises,id',
            'marchandise_uuid' => 'sometimes|required_without:marchandise_id|nullable|exists:marchandises,uuid',
            'quantite_a_produire' => 'sometimes|required|numeric|min:0.01',
            'date_debut' => 'sometimes|required|date',
            'date_fin_prevue' => 'sometimes|required|date|after_or_equal:date_debut',
            'cout_prevue' => 'nullable|numeric|min:0',
            'temps_prevue_heures' => 'nullable|numeric|min:0',
            'qualite_prevue' => 'nullable|numeric|min:0|max:100',
            'statut' => 'nullable|in:en_attente,planifie,en_cours,termine,annule,en_pause',
            'priorite' => 'nullable|in:basse,normale,haute,urgente',
            'instructions' => 'nullable|string',
            'observations' => 'nullable|string',
            'responsable_id' => 'nullable|exists:users,id',
            'responsable_uuid' => 'nullable|exists:users,uuid',
            'lignes' => 'nullable|array',
        ] + $this->ligneRules('lignes.*'));

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();

        try {
            $donnees = UuidForeignKeyResolver::resolve($request->only([
                'numero',
                'marchandise_id',
                'marchandise_uuid',
                'quantite_a_produire',
                'date_debut',
                'date_fin_prevue',
                'cout_prevue',
                'temps_prevue_heures',
                'qualite_prevue',
                'statut',
                'priorite',
                'instructions',
                'observations',
                'responsable_id',
                'responsable_uuid',
            ]), [
                'marchandise' => 'marchandises',
                'responsable' => 'users',
            ]);
            $donnees['updated_by_uuid'] = UuidForeignKeyResolver::routeIdentifier(Auth::user());
            $donnees = UuidForeignKeyResolver::pivotAttributes('ordre_production_marchandises', $donnees);
            $ordre->update($donnees);

            if ($request->has('lignes')) {
                $ordreUuid = UuidForeignKeyResolver::routeIdentifier($ordre);
                $ordre->lignes()->delete();

                foreach ($request->input('lignes', []) as $ligne) {
                    LigneOrdreProductionMarchandise::create($this->ligneAttributes($ligne, $ordreUuid));
                }
            }

            DB::commit();

            $ordre->load(['marchandise', 'responsable', 'lignes.matierePremiere', 'lignes.marchandise']);
            Log::info('Ordre de production marchandise mis à jour', ['ordre_id' => $ordre->getKey()]);

            return response()->json($ordre);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour de l\'ordre de production marchandise', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Erreur lors de la mise à jour de l\'ordre de production'], 500);
        }
    }

    public function destroy(string $id)
    {
        $ordre = $this->findOrdre($id);
        if (! $ordre) {
            return response()->json(['message' => 'Ordre de production introuvable'], 404);
        }

        if (in_array($ordre->statut, ['en_cours', 'termine'], true)) {
            return response()->json(['message' => 'Impossible de supprimer un ordre en cours ou terminé'], 422);
        }

        $ordre->delete();
        Log::info('Ordre de production marchandise supprimé', ['ordre_id' => $ordre->getKey()]);

        return response()->json(['message' => 'Ordre de production supprimé avec succès']);
    }

    public function demarrer(string $id)
    {
        $ordre = $this->findOrdre($id);
        if (! $ordre) {
            return response()->json(['message' => 'Ordre de production introuvable'], 404);
        }

        if ($ordre->statut !== 'en_attente' && $ordre->statut !== 'planifie') {
            return response()->json(['message' => 'Seuls les ordres en attente peuvent être démarrés'], 400);
        }

        $ordre->update([
            'statut' => 'en_cours',
            'date_debut_reelle' => now(),
        ]);

        return response()->json(['message' => 'Ordre de production démarré avec succès']);
    }

    public function terminer(Request $request, string $id)
    {
        $ordre = UuidForeignKeyResolver::findModel(OrdreProductionMarchandise::class, $id, ['lignes', 'marchandise']);
        if (! $ordre) {
            return response()->json(['message' => 'Ordre de production introuvable'], 404);
        }

        if ($ordre->statut === 'termine') {
            return response()->json(['message' => 'L\'ordre est déjà terminé'], 422);
        }

        $validator = Validator::make($request->all(), [
            'quantite_produite' => 'required|numeric|min:0.01',
            'cout_reel' => 'nullable|numeric|min:0',
            'cout_total' => 'nullable|numeric|min:0',
            'temps_reel_heures' => 'nullable|numeric|min:0',
            'qualite_reelle' => 'nullable|numeric|min:0|max:100',
            'observations' => 'nullable|string',
            'composants_consommes' => 'nullable|array',
            'composants_consommes.*' => 'numeric|min:0',
            'composants_couts' => 'nullable|array',
            'composants_couts.*' => 'numeric|min:0',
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
                'observations',
                'composants_consommes',
                'composants_couts',
            ]);
            $donneesProduction['operateur_uuid'] = UuidForeignKeyResolver::routeIdentifier(Auth::user());

            $marchandiseProduite = $ordre->terminer($donneesProduction);

            return response()->json([
                'message' => 'Ordre de production terminé avec succès',
                'marchandise_produite' => $marchandiseProduite,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la finalisation de l\'ordre de production', [
                'ordre_id' => $ordre->getKey(),
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Erreur lors de la finalisation de l\'ordre'], 500);
        }
    }

    public function annuler(string $id)
    {
        $ordre = $this->findOrdre($id);
        if (! $ordre) {
            return response()->json(['message' => 'Ordre de production introuvable'], 404);
        }

        if ($ordre->statut === 'termine') {
            return response()->json(['message' => 'Impossible d\'annuler un ordre terminé'], 422);
        }

        $ordre->annuler();

        return response()->json(['message' => 'Ordre de production annulé avec succès']);
    }

    public function reprendre(string $id)
    {
        $ordre = $this->findOrdre($id);
        if (! $ordre) {
            return response()->json(['message' => 'Ordre de production introuvable'], 404);
        }

        if ($ordre->statut !== 'en_pause') {
            return response()->json(['message' => 'Seuls les ordres en pause peuvent être repris'], 422);
        }

        $ordre->reprendre();

        return response()->json(['message' => 'Ordre de production repris avec succès']);
    }

    public function genererNumero()
    {
        return response()->json([
            'code' => OrdreProductionMarchandise::genererNumero(),
            'numero' => OrdreProductionMarchandise::genererNumero(),
        ]);
    }

    public function getMarchandises()
    {
        $marchandises = Marchandise::where('actif', true)
            ->orderBy('libelle')
            ->get(UuidForeignKeyResolver::selectColumns('marchandises', [
                'id', 'uuid', 'code', 'libelle', 'unite_mesure', 'stock_actuel', 'prix_achat_moyen',
            ]))
            ->map(function ($marchandise): object {
                $marchandise->nom = $marchandise->libelle;
                $marchandise->unite = $marchandise->unite_mesure;
                $marchandise->prix_unitaire_moyen = $marchandise->prix_achat_moyen;
                $marchandise->composant_type = 'marchandise';

                return $marchandise;
            });

        return response()->json($marchandises);
    }

    public function getMatieresPremieres()
    {
        $matieresPremieres = MatierePremiere::where('actif', true)
            ->orderBy('nom')
            ->get(UuidForeignKeyResolver::selectColumns('matieres_premieres', [
                'id', 'uuid', 'code', 'nom', 'unite', 'stock_actuel', 'prix_achat_moyen',
            ]))
            ->map(function ($matierePremiere): object {
                $matierePremiere->prix_unitaire_moyen = $matierePremiere->prix_achat_moyen;
                $matierePremiere->composant_type = 'mp';

                return $matierePremiere;
            });

        return response()->json($matieresPremieres);
    }

    public function getResponsables()
    {
        $responsables = User::orderBy('name')
            ->get(UuidForeignKeyResolver::selectColumns('users', ['id', 'uuid', 'name', 'email']));

        return response()->json($responsables);
    }

    public function statistiques()
    {
        $stats = [
            'total' => OrdreProductionMarchandise::count(),
            'en_attente' => OrdreProductionMarchandise::where('statut', 'en_attente')->count(),
            'planifies' => OrdreProductionMarchandise::where('statut', 'planifie')->count(),
            'en_cours' => OrdreProductionMarchandise::where('statut', 'en_cours')->count(),
            'termines' => OrdreProductionMarchandise::where('statut', 'termine')->count(),
            'annules' => OrdreProductionMarchandise::where('statut', 'annule')->count(),
            'en_pause' => OrdreProductionMarchandise::where('statut', 'en_pause')->count(),
            'par_priorite' => [
                'basse' => OrdreProductionMarchandise::where('priorite', 'basse')->count(),
                'normale' => OrdreProductionMarchandise::where('priorite', 'normale')->count(),
                'haute' => OrdreProductionMarchandise::where('priorite', 'haute')->count(),
                'urgente' => OrdreProductionMarchandise::where('priorite', 'urgente')->count(),
            ],
            'cout_total_prevue' => OrdreProductionMarchandise::sum('cout_prevue'),
            'cout_total_reel' => OrdreProductionMarchandise::sum('cout_reel'),
            'quantite_totale_prevue' => OrdreProductionMarchandise::sum('quantite_a_produire'),
            'quantite_totale_produite' => OrdreProductionMarchandise::sum('quantite_produite'),
        ];

        return response()->json($stats);
    }

    public function export(Request $request)
    {
        $query = OrdreProductionMarchandise::with(['marchandise', 'responsable']);
        $this->applyFilters($request, $query);

        $ordres = $query->get();

        if ($request->get('format', 'csv') === 'csv') {
            return $this->exportCsv($ordres);
        }

        return response()->json(['message' => 'Export PDF non implémenté']);
    }

    private function exportCsv($ordres)
    {
        $filename = 'ordres_production_marchandises_'.date('Y-m-d_H-i-s').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($ordres): void {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'Numéro',
                'Marchandise',
                'Quantité à produire',
                'Quantité produite',
                'Date début',
                'Date fin prévue',
                'Statut',
                'Priorité',
                'Responsable',
                'Coût prévu',
                'Coût réel',
                'Temps prévu (h)',
                'Temps réel (h)',
                'Qualité prévue',
                'Qualité réelle',
            ]);

            foreach ($ordres as $ordre) {
                fputcsv($file, [
                    $ordre->numero,
                    $ordre->marchandise?->libelle ?? $ordre->marchandise?->nom,
                    $ordre->quantite_a_produire,
                    $ordre->quantite_produite,
                    $ordre->date_debut?->format('d/m/Y H:i'),
                    $ordre->date_fin_prevue?->format('d/m/Y H:i'),
                    $ordre->statut_label,
                    $ordre->priorite_label,
                    $ordre->responsable?->name,
                    $ordre->cout_prevue,
                    $ordre->cout_reel,
                    $ordre->temps_prevue_heures,
                    $ordre->temps_reel_heures,
                    $ordre->qualite_prevue,
                    $ordre->qualite_reelle,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
