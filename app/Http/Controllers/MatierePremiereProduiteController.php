<?php

namespace App\Http\Controllers;

use App\Models\MatierePremiereProduite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MatierePremiereProduiteController extends Controller
{
    public function index(Request $request)
    {
        if ($request->filled('matiere_premiere_uuid') && ! $request->filled('matiere_premiere_id')) {
            $request->merge(['matiere_premiere_id' => \App\Services\UuidForeignKeyResolver::value($request, 'matiere_premiere', 'matieres_premieres')]);
        }
        try {
            $query = MatierePremiereProduite::with(['ordreProduction', 'matierePremiere']);

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_production', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_production', '<=', $request->date_fin);
            }

            if ($request->filled('matiere_premiere_uuid')) {
                $query->where('matiere_premiere_uuid', $request->matiere_premiere_uuid);
            } elseif ($request->filled('matiere_premiere_id')) {
                $query->where('matiere_premiere_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('matieres_premieres', $request->matiere_premiere_id));
            }

            if ($request->has('statut_qualite')) {
                $query->where('statut_qualite', $request->statut_qualite);
            }

            if ($request->has('operateur')) {
                $query->where('operateur', 'like', '%'.$request->operateur.'%');
            }

            if ($request->filled('numero_production')) {
                $query->where('numero_production', 'like', '%'.$request->numero_production.'%');
            }

            // Tri
            $sortableColumns = \App\Services\UuidForeignKeyResolver::existingColumns('matieres_premieres_produites', [
                'date_production', 'numero_production', 'quantite_produite', 'qualite', 'cout_total', 'created_at',
            ]);
            $requestedSort = $request->get('sort_by', 'date_production');
            $sortBy = in_array($requestedSort, $sortableColumns, true) ? $requestedSort : 'date_production';
            $sortOrder = strtolower((string) $request->get('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
            $query->orderBy($sortBy, $sortOrder);

            $productions = $query->paginate(20);

            return response()->json($productions);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des productions: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des productions'], 500);
        }
    }

    public function statistiques(Request $request)
    {
        try {
            $query = MatierePremiereProduite::query();

            // Filtres de date
            if ($request->has('date_debut')) {
                $query->whereDate('date_production', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_production', '<=', $request->date_fin);
            }

            $stats = [
                'total_productions' => $query->count(),
                'quantite_totale_produite' => $query->sum('quantite_produite'),
                'quantite_totale_prevue' => $query->sum('quantite_prevue'),
                'rendement_moyen' => $query->avg('rendement'),
                'qualite_moyenne' => $query->avg('qualite'),
                'temps_total_production' => $query->sum('temps_production_heures'),
                'cout_total' => $query->sum('cout_total'),
                'productions_conformes' => $query->where('statut_qualite', 'conforme')->count(),
                'productions_non_conformes' => $query->where('statut_qualite', 'non_conforme')->count(),
                'productions_a_controler' => $query->where('statut_qualite', 'a_controler')->count(),
            ];

            // Statistiques par matière première
            $groupColumn = \Illuminate\Support\Facades\Schema::hasColumn('matieres_premieres_produites', 'matiere_premiere_uuid')
                ? 'matiere_premiere_uuid'
                : 'matiere_premiere_id';
            $stats_par_mp = $query->with('matierePremiere')
                ->selectRaw($groupColumn.', COUNT(*) as nb_productions, SUM(quantite_produite) as total_produit, AVG(rendement) as rendement_moyen')
                ->groupBy($groupColumn)
                ->get();

            return response()->json([
                'statistiques_generales' => $stats,
                'statistiques_par_matiere_premiere' => $stats_par_mp,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    public function export(Request $request)
    {
        if ($request->filled('matiere_premiere_uuid') && ! $request->filled('matiere_premiere_id')) {
            $request->merge(['matiere_premiere_id' => \App\Services\UuidForeignKeyResolver::value($request, 'matiere_premiere', 'matieres_premieres')]);
        }
        try {
            $query = MatierePremiereProduite::with(['ordreProduction', 'matierePremiere']);

            // Appliquer les mêmes filtres que index()
            if ($request->has('date_debut')) {
                $query->whereDate('date_production', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_production', '<=', $request->date_fin);
            }

            if ($request->filled('matiere_premiere_uuid')) {
                $query->where('matiere_premiere_uuid', $request->matiere_premiere_uuid);
            } elseif ($request->filled('matiere_premiere_id')) {
                $query->where('matiere_premiere_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('matieres_premieres', $request->matiere_premiere_id));
            }

            $productions = $query->get();

            $filename = 'productions_mp_'.date('Y-m-d_H-i-s').'.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ];

            $callback = function () use ($productions) {
                $file = fopen('php://output', 'w');

                // En-têtes CSV
                fputcsv($file, [
                    'Numéro Production',
                    'Ordre de Production',
                    'Matière Première',
                    'Quantité Produite',
                    'Quantité Prévue',
                    'Écart Quantité',
                    'Rendement (%)',
                    'Temps Production (h)',
                    'Temps Prévu (h)',
                    'Écart Temps (h)',
                    'Coût Unitaire',
                    'Coût Total',
                    'Qualité (%)',
                    'Statut Qualité',
                    'Opérateur',
                    'Atelier',
                    'Machine',
                    'Date Production',
                    'Observations',
                ]);

                // Données
                foreach ($productions as $production) {
                    fputcsv($file, [
                        $production->numero_production,
                        $production->ordreProduction->numero ?? '',
                        $production->matierePremiere->nom ?? $production->matierePremiere->libelle ?? '',
                        $production->quantite_produite,
                        $production->quantite_prevue,
                        $production->ecart_quantite,
                        $production->rendement,
                        $production->temps_production_heures,
                        $production->temps_prevue_heures,
                        $production->ecart_temps,
                        $production->cout_unitaire,
                        $production->cout_total,
                        $production->qualite,
                        $production->statut_qualite_label,
                        $production->operateur,
                        $production->atelier,
                        $production->machine,
                        $production->date_production->format('d/m/Y H:i'),
                        $production->observations,
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des productions: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }
}
