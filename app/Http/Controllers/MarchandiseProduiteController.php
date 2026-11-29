<?php

namespace App\Http\Controllers;

use App\Models\MarchandiseProduite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarchandiseProduiteController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = MarchandiseProduite::with([
                'ordreProduction.marchandise',
                'marchandise',
                'operateur',
            ]);

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_production', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_production', '<=', $request->date_fin);
            }

            if ($request->filled('marchandise_uuid')) {
                $query->where('marchandise_uuid', $request->marchandise_uuid);
            } elseif ($request->filled('marchandise_id')) {
                $query->where('marchandise_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('marchandises', $request->marchandise_id));
            }

            if ($request->has('operateur_id')) {
                $query->where('operateur_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('users', \App\Services\UuidForeignKeyResolver::value($request, 'operateur', 'users') ?? $request->input('operateur_id')));
            }

            if ($request->has('qualite_reelle')) {
                $query->where('qualite_reelle', '>=', $request->qualite_reelle);
            }

            if ($request->has('numero')) {
                $query->where('numero', 'like', '%'.$request->numero.'%');
            }

            $ordreUuid = $request->input('ordre_production_uuid') ?: $request->input('ordre_production_id');
            if ($ordreUuid) {
                $query->where('ordre_production_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('ordre_production_marchandises', $ordreUuid));
            }

            // Tri
            $sortableColumns = \App\Services\UuidForeignKeyResolver::existingColumns('marchandises_produites', [
                'date_production', 'numero', 'quantite_produite', 'qualite_reelle', 'cout_total', 'created_at',
            ]);
            $requestedSort = $request->get('sort_by', 'date_production');
            $sortBy = in_array($requestedSort, $sortableColumns, true) ? $requestedSort : 'date_production';
            $sortOrder = strtolower((string) $request->get('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
            $query->orderBy($sortBy, $sortOrder);

            $productions = $query->get();

            // Ajouter les accesseurs calculés explicitement
            $productions->each(function ($production) {
                $production->rendement = $production->getRendementAttribute();
                $production->ecart_quantite = $production->getEcartQuantiteAttribute();
                $production->ecart_cout = $production->getEcartCoutAttribute();
                $production->ecart_temps = $production->getEcartTempsAttribute();
            });

            return response()->json($productions);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des productions de marchandises: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des productions'], 500);
        }
    }

    public function show($id)
    {
        try {
            $production = \App\Services\UuidForeignKeyResolver::findModel(MarchandiseProduite::class, $id, [
                'ordreProduction.marchandise',
                'marchandise',
                'operateur',
                'ecrituresComptables',
            ]);
            if (! $production) {
                return response()->json(['message' => 'Production introuvable'], 404);
            }

            return response()->json($production);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de la production: '.$e->getMessage());

            return response()->json(['message' => 'Production introuvable'], 404);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'ordre_production_id' => 'required_without:ordre_production_uuid|nullable|exists:ordre_production_marchandises,id',

                'ordre_production_uuid' => 'required_without:ordre_production_id|nullable|exists:ordre_production_marchandises,uuid',
                'marchandise_id' => 'required_without:marchandise_uuid|nullable|exists:marchandises,id',

                'marchandise_uuid' => 'required_without:marchandise_id|nullable|exists:marchandises,uuid',
                'quantite_prevue' => 'required|numeric|min:0.01',
                'quantite_produite' => 'required|numeric|min:0.01',
                'cout_prevue' => 'nullable|numeric|min:0',
                'cout_reel' => 'nullable|numeric|min:0',
                'cout_total' => 'nullable|numeric|min:0',
                'temps_prevue_heures' => 'nullable|numeric|min:0',
                'temps_reel_heures' => 'nullable|numeric|min:0',
                'qualite_prevue' => 'nullable|numeric|min:0|max:100',
                'qualite_reelle' => 'nullable|numeric|min:0|max:100',
                'date_production' => 'required|date',
                'operateur_id' => 'nullable|exists:users,id',

                'operateur_uuid' => 'nullable|exists:users,uuid',
                'notes' => 'nullable|string',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'ordre_production' => 'ordre_production_marchandises',
                'marchandise' => 'marchandises',
                'operateur' => 'users',
            ]);

            $production = new MarchandiseProduite($validated);
            $production->numero = MarchandiseProduite::genererNumero();
            $production->save();

            Log::info('Production de marchandise créée', ['production_id' => $production->id, 'production_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('productions', $production->id)]);

            return response()->json($production, 201);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de la production: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la création de la production'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $production = \App\Services\UuidForeignKeyResolver::findModel(MarchandiseProduite::class, $id);
            if (! $production) {
                return response()->json(['message' => 'Production introuvable'], 404);
            }

            $validated = $request->validate([
                'quantite_produite' => 'sometimes|required|numeric|min:0.01',
                'cout_reel' => 'nullable|numeric|min:0',
                'cout_total' => 'nullable|numeric|min:0',
                'temps_reel_heures' => 'nullable|numeric|min:0',
                'qualite_reelle' => 'nullable|numeric|min:0|max:100',
                'notes' => 'nullable|string',
            ]);

            $production->update($validated);

            Log::info('Production de marchandise mise à jour', ['production_id' => $production->id, 'production_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('productions', $production->id)]);

            return response()->json($production);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour de la production: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la mise à jour de la production'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $production = \App\Services\UuidForeignKeyResolver::findModel(MarchandiseProduite::class, $id);
            if (! $production) {
                return response()->json(['message' => 'Production introuvable'], 404);
            }
            $production->delete();

            Log::info('Production de marchandise supprimée', ['production_id' => $production->id, 'production_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('productions', $production->id)]);

            return response()->json(['message' => 'Production supprimée avec succès']);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression de la production: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la suppression de la production'], 500);
        }
    }

    public function statistiques()
    {
        try {
            $stats = [
                'total_productions' => MarchandiseProduite::count(),
                'total_quantite_produite' => MarchandiseProduite::sum('quantite_produite'),
                'total_cout_reel' => MarchandiseProduite::sum('cout_reel'),
                'moyenne_qualite' => MarchandiseProduite::avg('qualite_reelle'),
                'moyenne_rendement' => MarchandiseProduite::avg(DB::raw('(quantite_produite / quantite_prevue) * 100')),
                'productions_par_mois' => MarchandiseProduite::selectRaw('
                    '.(\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite'
                        ? "strftime('%Y-%m', date_production) as mois"
                        : 'DATE_FORMAT(date_production, "%Y-%m") as mois').',
                    COUNT(*) as nombre,
                    SUM(quantite_produite) as quantite_totale,
                    AVG(qualite_reelle) as qualite_moyenne
                ')
                    ->groupBy('mois')
                    ->orderBy('mois', 'desc')
                    ->limit(12)
                    ->get(),
                'top_marchandises' => MarchandiseProduite::selectRaw('
                    '.(\Illuminate\Support\Facades\Schema::hasColumn('marchandises_produites', 'marchandise_uuid') ? 'marchandise_uuid' : 'marchandise_id').',
                    COUNT(*) as nombre_productions,
                    SUM(quantite_produite) as quantite_totale,
                    AVG(qualite_reelle) as qualite_moyenne
                ')
                    ->with('marchandise')
                    ->groupBy(\Illuminate\Support\Facades\Schema::hasColumn('marchandises_produites', 'marchandise_uuid') ? 'marchandise_uuid' : 'marchandise_id')
                    ->orderBy('quantite_totale', 'desc')
                    ->limit(10)
                    ->get(),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    public function export(Request $request)
    {
        try {
            $query = MarchandiseProduite::with([
                'ordreProduction.marchandise',
                'marchandise',
                'operateur',
            ]);

            // Appliquer les mêmes filtres que dans index()
            if ($request->has('date_debut')) {
                $query->whereDate('date_production', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_production', '<=', $request->date_fin);
            }

            if ($request->filled('marchandise_uuid')) {
                $query->where('marchandise_uuid', $request->marchandise_uuid);
            } elseif ($request->filled('marchandise_id')) {
                $query->where('marchandise_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('marchandises', $request->marchandise_id));
            }

            if ($request->has('operateur_id')) {
                $query->where('operateur_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('users', \App\Services\UuidForeignKeyResolver::value($request, 'operateur', 'users') ?? $request->input('operateur_id')));
            }

            $productions = $query->get();

            $format = $request->get('format', 'csv');

            if ($format === 'csv') {
                return $this->exportCsv($productions);
            } else {
                return $this->exportPdf($productions);
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des productions: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }

    private function exportCsv($productions)
    {
        $filename = 'productions_marchandises_'.date('Y-m-d_H-i-s').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($productions) {
            $file = fopen('php://output', 'w');

            // En-têtes
            fputcsv($file, [
                'Numéro',
                'Ordre de production',
                'Marchandise',
                'Quantité prévue',
                'Quantité produite',
                'Écart quantité',
                'Rendement (%)',
                'Coût prévu',
                'Coût réel',
                'Écart coût',
                'Temps prévu (h)',
                'Temps réel (h)',
                'Qualité prévue',
                'Qualité réelle',
                'Date production',
                'Opérateur',
                'Notes',
            ]);

            // Données
            foreach ($productions as $production) {
                fputcsv($file, [
                    $production->numero,
                    $production->ordreProduction->numero ?? '-',
                    $production->marchandise->libelle ?? $production->marchandise->nom ?? '-',
                    $production->quantite_prevue,
                    $production->quantite_produite,
                    $production->ecart_quantite,
                    round($production->rendement, 2),
                    $production->cout_prevue,
                    $production->cout_reel,
                    $production->ecart_cout,
                    $production->temps_prevue_heures,
                    $production->temps_reel_heures,
                    $production->qualite_prevue,
                    $production->qualite_reelle,
                    $production->date_production,
                    $production->operateur->name ?? '-',
                    $production->notes,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportPdf($productions)
    {
        // Implémentation PDF si nécessaire
        return response()->json(['message' => 'Export PDF non implémenté'], 501);
    }
}
