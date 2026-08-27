<?php

namespace App\Http\Controllers;

use App\Models\Production;
use App\Models\ComposantProduction;
use App\Models\Article;
use App\Models\OrdreProduction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProductionController extends Controller
{
    /**
     * Afficher la liste des productions
     */
    public function index(Request $request)
    {
        $query = Production::with(['article', 'ordreProduction', 'responsable']);

        // Filtres
        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('numero', 'like', "%{$recherche}%")
                    ->orWhere('notes', 'like', "%{$recherche}%");
            });
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('article_id')) {
            $query->where('article_id', $request->article_id);
        }

        if ($request->filled('periode')) {
            $aujourdhui = now();
            switch ($request->periode) {
                case 'aujourd_hui':
                    $query->whereDate('date_production', $aujourdhui->toDateString());
                    break;
                case 'cette_semaine':
                    $debutSemaine = $aujourdhui->startOfWeek();
                    $query->where('date_production', '>=', $debutSemaine);
                    break;
                case 'ce_mois':
                    $query->whereYear('date_production', $aujourdhui->year)
                        ->whereMonth('date_production', $aujourdhui->month);
                    break;
            }
        }

        $productions = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json($productions);
    }

    /**
     * Afficher une production spécifique
     */
    public function show($id)
    {
        $production = Production::with([
            'article',
            'ordreProduction',
            'responsable',
            'composants.article'
        ])->findOrFail($id);

        return response()->json($production);
    }

    /**
     * Créer une nouvelle production
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'numero' => 'required|string|max:50|unique:productions',
            'ordre_production_id' => 'nullable|exists:ordres_production,id',
            'article_id' => 'required|exists:articles,id',
            'quantite_produite' => 'required|numeric|min:0.01',
            'date_production' => 'required|date',
            'heure_debut' => 'nullable|date_format:H:i',
            'heure_fin' => 'nullable|date_format:H:i',
            'cout_materiaux' => 'nullable|numeric|min:0',
            'cout_main_oeuvre' => 'nullable|numeric|min:0',
            'cout_indirect' => 'nullable|numeric|min:0',
            'quantite_conforme' => 'nullable|numeric|min:0',
            'quantite_defectueuse' => 'nullable|numeric|min:0',
            'observations_qualite' => 'nullable|string',
            'entrepot_id' => 'nullable',
            'emplacement' => 'nullable|string|max:100',
            'statut' => 'required|in:en_cours,termine,annule',
            'responsable_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
            'composants' => 'nullable|array',
            'composants.*.article_id' => 'required_with:composants|exists:articles,id',
            'composants.*.quantite_consommee' => 'required_with:composants|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            // Calculer le coût total
            $coutMaterialux = $request->cout_materiaux ?? 0;
            $coutMainOeuvre = $request->cout_main_oeuvre ?? 0;
            $coutIndirect = $request->cout_indirect ?? 0;
            $coutTotal = $coutMaterialux + $coutMainOeuvre + $coutIndirect;

            // Calculer le coût unitaire
            $quantite = $request->quantite_produite ?? 1;
            $coutUnitaire = $quantite > 0 ? $coutTotal / $quantite : 0;

            $production = Production::create([
                'numero' => $request->numero,
                'ordre_production_id' => $request->ordre_production_id,
                'article_id' => $request->article_id,
                'quantite_produite' => $request->quantite_produite,
                'date_production' => $request->date_production,
                'heure_debut' => $request->heure_debut,
                'heure_fin' => $request->heure_fin,
                'cout_materiaux' => $coutMaterialux,
                'cout_main_oeuvre' => $coutMainOeuvre,
                'cout_indirect' => $coutIndirect,
                'cout_total' => $coutTotal,
                'cout_unitaire' => $coutUnitaire,
                'quantite_conforme' => $request->quantite_conforme ?? 0,
                'quantite_defectueuse' => $request->quantite_defectueuse ?? 0,
                'observations_qualite' => $request->observations_qualite,
                'entrepot_id' => $request->entrepot_id,
                'emplacement' => $request->emplacement,
                'statut' => $request->statut,
                'responsable_id' => $request->responsable_id,
                'notes' => $request->notes,
            ]);

            // Créer les composants si fournis
            if ($request->has('composants') && is_array($request->composants)) {
                foreach ($request->composants as $composantData) {
                    if (!empty($composantData['article_id']) && !empty($composantData['quantite_consommee'])) {
                        $article = Article::find($composantData['article_id']);
                        $coutUnitaire = $article->prix_achat ?? 0;
                        $coutTotal = $coutUnitaire * $composantData['quantite_consommee'];

                        ComposantProduction::create([
                            'production_id' => $production->id,
                            'article_id' => $composantData['article_id'],
                            'quantite_necessaire' => $composantData['quantite_necessaire'] ?? 0,
                            'quantite_consommee' => $composantData['quantite_consommee'],
                            'cout_unitaire' => $coutUnitaire,
                            'cout_total' => $coutTotal,
                        ]);
                    }
                }
            }

            DB::commit();

            $production->load(['article', 'ordreProduction', 'responsable', 'composants.article']);
            return response()->json($production, 201);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['message' => 'Erreur lors de la création: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Mettre à jour une production
     */
    public function update(Request $request, $id)
    {
        $production = Production::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'numero' => 'required|string|max:50|unique:productions,numero,' . $id,
            'ordre_production_id' => 'nullable|exists:ordres_production,id',
            'article_id' => 'required|exists:articles,id',
            'quantite_produite' => 'required|numeric|min:0.01',
            'date_production' => 'required|date',
            'cout_materiaux' => 'nullable|numeric|min:0',
            'cout_main_oeuvre' => 'nullable|numeric|min:0',
            'cout_indirect' => 'nullable|numeric|min:0',
            'quantite_conforme' => 'nullable|numeric|min:0',
            'quantite_defectueuse' => 'nullable|numeric|min:0',
            'observations_qualite' => 'nullable|string',
            'entrepot_id' => 'nullable|exists:entrepots,id',
            'emplacement' => 'nullable|string|max:100',
            'statut' => 'required|in:en_cours,termine,annule',
            'responsable_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            // Calculer le coût total
            $coutMaterialux = $request->cout_materiaux ?? 0;
            $coutMainOeuvre = $request->cout_main_oeuvre ?? 0;
            $coutIndirect = $request->cout_indirect ?? 0;
            $coutTotal = $coutMaterialux + $coutMainOeuvre + $coutIndirect;

            // Calculer le coût unitaire
            $quantite = $request->quantite_produite ?? 1;
            $coutUnitaire = $quantite > 0 ? $coutTotal / $quantite : 0;

            $production->update([
                'numero' => $request->numero,
                'ordre_production_id' => $request->ordre_production_id,
                'article_id' => $request->article_id,
                'quantite_produite' => $request->quantite_produite,
                'date_production' => $request->date_production,
                'cout_materiaux' => $coutMaterialux,
                'cout_main_oeuvre' => $coutMainOeuvre,
                'cout_indirect' => $coutIndirect,
                'cout_total' => $coutTotal,
                'cout_unitaire' => $coutUnitaire,
                'quantite_conforme' => $request->quantite_conforme ?? 0,
                'quantite_defectueuse' => $request->quantite_defectueuse ?? 0,
                'observations_qualite' => $request->observations_qualite,
                'entrepot_id' => $request->entrepot_id,
                'emplacement' => $request->emplacement,
                'statut' => $request->statut,
                'responsable_id' => $request->responsable_id,
                'notes' => $request->notes,
            ]);

            DB::commit();

            $production->load(['article', 'ordreProduction', 'responsable', 'composants.article']);
            return response()->json($production);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Supprimer une production
     */
    public function destroy($id)
    {
        $production = Production::findOrFail($id);

        try {
            $production->delete();
            return response()->json(['message' => 'Production supprimée avec succès']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Erreur lors de la suppression: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Générer un numéro de production unique
     */
    public function genererNumero()
    {
        $annee = date('Y');
        $mois = date('m');

        // Trouver le dernier numéro pour ce mois avec le format PRODYYYYMM####
        $dernierNumero = Production::where('numero', 'like', "PROD{$annee}{$mois}%")
            ->whereRaw('LENGTH(numero) = 15') // Format PRODYYYYMM#### (15 caractères)
            ->orderBy('numero', 'desc')
            ->first();

        if ($dernierNumero) {
            $derniereSequence = (int) substr($dernierNumero->numero, -4);
            $nouvelleSequence = $derniereSequence + 1;
        } else {
            $nouvelleSequence = 1;
        }

        // Générer le numéro et vérifier qu'il n'existe pas déjà
        do {
            $numero = sprintf("PROD%s%s%04d", $annee, $mois, $nouvelleSequence);
            $existe = Production::where('numero', $numero)->exists();
            if ($existe) {
                $nouvelleSequence++;
            }
        } while ($existe);

        return response()->json(['numero' => $numero]);
    }

    /**
     * Obtenir les statistiques de production
     */
    public function getStatistiques()
    {
        $stats = [
            'total_productions' => Production::count(),
            'en_cours' => Production::where('statut', 'en_cours')->count(),
            'terminees' => Production::where('statut', 'termine')->count(),
            'annulees' => Production::where('statut', 'annule')->count(),
            'cout_total' => Production::sum('cout_total'),
            'quantite_totale' => Production::sum('quantite_produite'),
            'taux_conformite' => 0,
        ];

        $quantiteTotale = Production::sum('quantite_produite');
        $quantiteConforme = Production::sum('quantite_conforme');

        if ($quantiteTotale > 0) {
            $stats['taux_conformite'] = round(($quantiteConforme / $quantiteTotale) * 100, 2);
        }

        return response()->json($stats);
    }

    /**
     * Exporter les productions en CSV
     */
    public function exportCSV()
    {
        $productions = Production::with(['article', 'ordreProduction'])
            ->orderBy('date_production', 'desc')
            ->get();

        $filename = 'productions_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($productions) {
            $file = fopen('php://output', 'w');

            // En-têtes
            fputcsv($file, [
                'Numéro',
                'Article',
                'Quantité',
                'Date',
                'Coût Total',
                'Statut',
                'Notes'
            ]);

            // Données
            foreach ($productions as $production) {
                fputcsv($file, [
                    $production->numero,
                    $production->article->libelle ?? $production->article->nom ?? 'N/A',
                    $production->quantite_produite,
                    $production->date_production->format('d/m/Y'),
                    $production->cout_total,
                    $production->statut,
                    $production->notes
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}