<?php

namespace App\Http\Controllers;

use App\Models\Ville;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class VilleController extends Controller
{
    /**
     * Afficher la liste des villes avec filtres et pagination
     */
    public function index(Request $request)
    {
        try {
            $query = Ville::query();

            // Filtres
            if ($request->has('recherche') && $request->recherche) {
                $query->recherche($request->recherche);
            }

            if ($request->has('pays') && $request->pays) {
                $query->parPays($request->pays);
            }

            if ($request->has('actif') && $request->actif !== null) {
                $query->where('actif', $request->boolean('actif'));
            }

            if ($request->has('zone_livraison') && $request->zone_livraison !== null) {
                $query->where('zone_livraison', $request->boolean('zone_livraison'));
            }

            // Tri
            $sortBy = $request->get('sort_by', 'nom');
            $sortOrder = $request->get('sort_order', 'asc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $villes = $query->paginate($perPage);

            return response()->json($villes);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des villes: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors du chargement des villes'], 500);
        }
    }

    /**
     * Afficher une ville spécifique
     */
    public function show(string $ville)
    {
        try {
            $villeModel = UuidForeignKeyResolver::findModel(Ville::class, $ville);

            if (! $villeModel) {
                return response()->json(['error' => 'Ville non trouvée'], 404);
            }

            return response()->json($villeModel);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Ville non trouvée'], 404);
        }
    }

    /**
     * Créer une nouvelle ville
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'code' => 'nullable|string|max:20|unique:villes,code',
                'nom' => 'required|string|max:255',
                'pays' => 'required|string|max:100',
                'code_postal' => 'nullable|string|max:20',
                'zone_horaire' => 'nullable|string|max:50',
                'langues_officielles' => 'nullable|array',
                'monnaie' => 'nullable|string|max:10',
                'notes' => 'nullable|string|max:1000',
                'description' => 'nullable|string|max:2000',
                'site_web' => 'nullable|url|max:255',
                'email_contact' => 'nullable|email|max:255',
                'telephone_contact' => 'nullable|string|max:20',
                'adresse_contact' => 'nullable|string|max:500',
                'zone_livraison' => 'nullable|boolean',
                'transporteur_principal' => 'nullable|string|max:255',
                'conditions_livraison' => 'nullable|array',
                'restrictions_livraison' => 'nullable|array',
                'horaires_livraison' => 'nullable|array',
                'actif' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $data = $request->all();
            $data = array_merge($data, $this->auditAttributes('created'));

            $ville = Ville::create($data);

            return response()->json($ville, 201);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de la ville: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la création de la ville'], 500);
        }
    }

    /**
     * Mettre à jour une ville
     */
    public function update(Request $request, string $ville)
    {
        try {
            $villeModel = UuidForeignKeyResolver::findModel(Ville::class, $ville);

            if (! $villeModel) {
                return response()->json(['error' => 'Ville non trouvée'], 404);
            }

            $validator = Validator::make($request->all(), [
                'code' => 'nullable|string|max:20|unique:villes,code,'.$villeModel->getKey(),
                'nom' => 'sometimes|string|max:255',
                'pays' => 'required|string|max:100',
                'code_postal' => 'nullable|string|max:20',
                'zone_horaire' => 'nullable|string|max:50',
                'langues_officielles' => 'nullable|array',
                'monnaie' => 'nullable|string|max:10',
                'notes' => 'nullable|string|max:1000',
                'description' => 'nullable|string|max:2000',
                'site_web' => 'nullable|url|max:255',
                'email_contact' => 'nullable|email|max:255',
                'telephone_contact' => 'nullable|string|max:20',
                'adresse_contact' => 'nullable|string|max:500',
                'zone_livraison' => 'nullable|boolean',
                'transporteur_principal' => 'nullable|string|max:255',
                'conditions_livraison' => 'nullable|array',
                'restrictions_livraison' => 'nullable|array',
                'horaires_livraison' => 'nullable|array',
                'actif' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $data = $request->all();
            $data = array_merge($data, $this->auditAttributes('updated'));

            $villeModel->update($data);

            return response()->json($villeModel);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour de la ville: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la mise à jour de la ville'], 500);
        }
    }

    /**
     * Supprimer une ville
     */
    public function destroy(string $ville)
    {
        try {
            $villeModel = UuidForeignKeyResolver::findModel(Ville::class, $ville);

            if (! $villeModel) {
                return response()->json(['error' => 'Ville non trouvée'], 404);
            }

            // Vérifier s'il y a des relations
            $relations = [
                'agences' => $villeModel->agences()->count(),
                'clients' => $villeModel->clients()->count(),
            ];

            $totalRelations = array_sum($relations);

            if ($totalRelations > 0) {
                return response()->json([
                    'error' => 'Impossible de supprimer cette ville car elle est utilisée dans d\'autres enregistrements',
                    'relations' => $relations,
                ], 422);
            }

            $villeModel->delete();

            return response()->json(['message' => 'Ville supprimée avec succès']);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression de la ville: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la suppression de la ville'], 500);
        }
    }

    /**
     * Obtenir les statistiques des villes
     */
    public function statistiques()
    {
        try {
            $stats = [
                'total_villes' => Ville::count(),
                'villes_actives' => Ville::where('actif', true)->count(),
                'villes_inactives' => Ville::where('actif', false)->count(),
                'villes_zone_livraison' => Ville::where('zone_livraison', true)->count(),
                'villes_sans_zone_livraison' => Ville::where('zone_livraison', false)->count(),
                'par_pays' => Ville::select('pays', DB::raw('count(*) as total'))
                    ->groupBy('pays')
                    ->get(),
                'dernieres_creations' => Ville::orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get(UuidForeignKeyResolver::selectColumns('villes', ['id', 'uuid', 'nom', 'pays', 'created_at'])),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    /**
     * Obtenir les villes pour autocomplétion
     */
    public function autocomplete(Request $request)
    {
        try {
            $query = Ville::select(UuidForeignKeyResolver::selectColumns('villes', ['id', 'uuid', 'nom', 'pays']))
                ->where('actif', true);

            if ($request->has('recherche') && $request->recherche) {
                $query->recherche($request->recherche);
            }

            if ($request->has('pays') && $request->pays) {
                $query->where('pays', $request->pays);
            }

            $villes = $query->limit(20)->get();

            return response()->json($villes);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'autocomplétion des villes: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de l\'autocomplétion'], 500);
        }
    }

    /**
     * Obtenir la liste des pays uniques
     */
    public function pays()
    {
        try {
            $pays = Ville::select('pays')
                ->whereNotNull('pays')
                ->where('pays', '!=', '')
                ->distinct()
                ->orderBy('pays', 'asc')
                ->pluck('pays')
                ->filter()
                ->values()
                ->toArray();

            // Si aucun pays n'est trouvé, retourner un tableau avec "Non spécifié"
            if (empty($pays)) {
                return response()->json(['Non spécifié']);
            }

            return response()->json($pays);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des pays: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la récupération des pays'], 500);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditAttributes(string $action): array
    {
        $columns = UuidForeignKeyResolver::existingColumns('villes', [$action.'_by', $action.'_by_uuid']);
        $attributes = [];

        if (in_array($action.'_by', $columns, true)) {
            $attributes[$action.'_by'] = auth()->id();
        }

        if (in_array($action.'_by_uuid', $columns, true)) {
            $attributes[$action.'_by_uuid'] = auth()->user()?->uuid;
        }

        return $attributes;
    }

    /**
     * Exporter les villes
     */
    public function export(Request $request)
    {
        try {
            $format = $request->get('format', 'csv');
            $query = Ville::query();

            // Appliquer les mêmes filtres que l'index
            if ($request->has('recherche') && $request->recherche) {
                $query->recherche($request->recherche);
            }

            if ($request->has('pays') && $request->pays) {
                $query->parPays($request->pays);
            }

            if ($request->has('actif') && $request->actif !== null && $request->actif !== '') {
                $query->where('actif', $request->boolean('actif'));
            }

            $villes = $query->get();

            switch ($format) {
                case 'csv':
                    return $this->exportCSV($villes);
                case 'pdf':
                    return $this->exportPDF($villes);
                case 'txt':
                    return $this->exportTXT($villes);
                default:
                    return response()->json(['error' => 'Format non supporté'], 400);
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des villes: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de l\'export'], 500);
        }
    }

    /**
     * Export CSV
     */
    private function exportCSV($villes)
    {
        $filename = 'villes_'.date('Y-m-d_H-i-s').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($villes) {
            $file = fopen('php://output', 'w');

            // En-têtes
            fputcsv($file, [
                'ID', 'Code', 'Nom', 'Pays',
                'Code Postal', 'Zone Horaire', 'Monnaie',
                'Zone Livraison', 'Transporteur Principal', 'Statut',
                'Email Contact', 'Téléphone Contact', 'Site Web',
                'Date Création', 'Date Modification',
            ]);

            // Données
            foreach ($villes as $ville) {
                fputcsv($file, [
                    $ville->id,
                    $ville->code,
                    $ville->nom,
                    $ville->pays,
                    $ville->code_postal,
                    $ville->zone_horaire,
                    $ville->monnaie,
                    $ville->zone_livraison ? 'Oui' : 'Non',
                    $ville->transporteur_principal,
                    $ville->actif ? 'Actif' : 'Inactif',
                    $ville->email_contact,
                    $ville->telephone_contact,
                    $ville->site_web,
                    $ville->created_at ? $ville->created_at->format('Y-m-d H:i:s') : '',
                    $ville->updated_at ? $ville->updated_at->format('Y-m-d H:i:s') : '',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export TXT
     */
    private function exportTXT($villes)
    {
        $filename = 'villes_'.date('Y-m-d_H-i-s').'.txt';

        $headers = [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $content = "LISTE DES VILLES\n";
        $content .= "================\n\n";
        $content .= sprintf("%-5s | %-15s | %-30s | %-20s | %-15s | %-10s\n",
            'ID', 'Code', 'Nom', 'Pays', 'Code Postal', 'Statut');
        $content .= str_repeat('-', 120)."\n";

        foreach ($villes as $ville) {
            $content .= sprintf("%-5s | %-15s | %-30s | %-20s | %-15s | %-10s\n",
                $ville->id,
                $ville->code ?? '',
                substr($ville->nom ?? '', 0, 30),
                substr($ville->pays ?? '', 0, 20),
                $ville->code_postal ?? '',
                $ville->actif ? 'Actif' : 'Inactif'
            );
        }

        $content .= "\n\nTotal: ".$villes->count()." ville(s)\n";
        $content .= 'Généré le: '.now()->format('d/m/Y à H:i:s')."\n";

        return response($content, 200, $headers);
    }

    /**
     * Export PDF
     */
    private function exportPDF($villes)
    {
        try {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: 'Export PDF des villes',
                properties: [
                    'format' => 'pdf',
                    'total_villes' => $villes->count(),
                    'exported_at' => now()->toISOString(),
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;

            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            // Récupérer les informations de la société depuis la base de données
            $entreprise = \App\Models\ParametreSociete::first();

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.villes', [
                'villes' => $villes,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Configuration du PDF - Orientation portrait
            $pdf->setPaper('a4', 'portrait');

            $filename = 'villes_'.$codeDocument.'.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export PDF des villes: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de l\'export PDF: '.$e->getMessage()], 500);
        }
    }
}
