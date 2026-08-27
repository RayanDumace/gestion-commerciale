<?php

namespace App\Http\Controllers;

use App\Models\CompteComptableTresorerie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class CompteComptableTresorerieController extends Controller
{
    // Middleware auth retiré temporairement pour le développement
    // public function __construct()
    // {
    //     $this->middleware('auth');
    // }

    /**
     * Afficher la liste des comptes comptables de trésorerie
     */
    public function index(Request $request)
    {
        $query = CompteComptableTresorerie::query();

        // Filtres
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code_comptable', 'like', "%{$search}%")
                    ->orWhere('libelle_comptable', 'like', "%{$search}%")
                    ->orWhere('type_tresorerie', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->parType($request->type);
        }

        if ($request->filled('devise')) {
            $query->parDevise($request->devise);
        }

        if ($request->filled('statut')) {
            $query->where('actif', $request->statut === 'actif');
        }

        // Tri
        $sortBy = $request->get('sort_by', 'ordre_affichage');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $comptes = $query->paginate(15);

        if ($request->wantsJson()) {
            return response()->json($comptes);
        }

        return view('comptes-comptables-tresorerie.index', compact('comptes'));
    }

    /**
     * Enregistrer un nouveau compte comptable de trésorerie
     */
    public function store(Request $request)
    {
        // 🔥🔥🔥 LOG DE TEST TRÈS VISIBLE - MÉTHODE STORE APPELLÉE ! 🔥🔥🔥
        Log::info('🔥🔥🔥 MÉTHODE STORE APPELLÉE ! 🔥🔥🔥', [
            'request_data' => $request->all(),
            'timestamp' => now(),
            'message' => 'Si vous voyez ce message, le contrôleur est rechargé !'
        ]);

        try {
            $validated = $request->validate(
                CompteComptableTresorerie::rules(),
                CompteComptableTresorerie::messages()
            );

            DB::beginTransaction();

            $compte = CompteComptableTresorerie::create($validated);

            DB::commit();

            Log::info('Compte comptable de trésorerie créé', [
                'compte_id' => $compte->id,
                'user_id' => 'dev'
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte comptable de trésorerie créé avec succès',
                    'compte' => $compte
                ], 201);
            }

            return redirect()->route('comptes-comptables-tresorerie.index')
                ->with('success', 'Compte comptable de trésorerie créé avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création compte comptable de trésorerie', [
                'error' => $e->getMessage()
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création du compte comptable de trésorerie',
                    'errors' => $e->getMessage()
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => 'Erreur lors de la création']);
        }
    }

    /**
     * Afficher les détails d'un compte comptable de trésorerie
     */
    public function show($id)
    {
        // Récupérer le modèle manuellement
        $compteComptableTresorerie = CompteComptableTresorerie::findOrFail($id);

        $compteComptableTresorerie->load(['banques', 'comptesBancaires']);

        if (request()->wantsJson()) {
            return response()->json([
                'compte' => $compteComptableTresorerie
            ]);
        }

        return view('comptes-comptables-tresorerie.show', compact('compteComptableTresorerie'));
    }

    /**
     * Mettre à jour un compte comptable de trésorerie
     */
    public function update(Request $request, $id)
    {
        // Récupérer le modèle manuellement
        $compteComptableTresorerie = CompteComptableTresorerie::findOrFail($id);

        // 🔥🔥🔥 LOG DE TEST TRÈS VISIBLE - NOUVEAU CODE UPDATE APPELLÉ ! 🔥🔥🔥
        Log::info('🔥🔥🔥 NOUVEAU CODE UPDATE APPELLÉ ! 🔥🔥🔥', [
            'id' => $id,
            'request_data' => $request->all(),
            'timestamp' => now(),
            'message' => 'Si vous voyez ce message, le contrôleur est rechargé !'
        ]);

        try {
            // Validation avec gestion spécifique des erreurs de validation
            try {
                $validated = $request->validate(
                    CompteComptableTresorerie::rules($compteComptableTresorerie->id),
                    CompteComptableTresorerie::messages()
                );
            } catch (\Illuminate\Validation\ValidationException $e) {
                // Retourner les erreurs de validation en JSON
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Erreurs de validation',
                        'errors' => $e->errors()
                    ], 422);
                }
                throw $e; // Relancer pour la gestion HTML
            }

            $compteComptableTresorerie->update($validated);

            Log::info('Compte comptable de trésorerie modifié', [
                'compte_id' => $compteComptableTresorerie->id,
                'user_id' => 'dev'
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte comptable de trésorerie mis à jour avec succès',
                    'compte' => $compteComptableTresorerie
                ]);
            }

            return redirect()->route('comptes-comptables-tresorerie.index')
                ->with('success', 'Compte comptable de trésorerie mis à jour avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur modification compte comptable de trésorerie', [
                'error' => $e->getMessage()
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la modification',
                    'errors' => $e->getMessage()
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => 'Erreur lors de la modification']);
        }
    }

    /**
     * Supprimer un compte comptable de trésorerie
     */
    public function destroy($id)
    {
        try {
            // Récupérer le modèle manuellement
            $compteComptableTresorerie = CompteComptableTresorerie::findOrFail($id);

            // Vérifier si le compte est utilisé
            if (
                $compteComptableTresorerie->banques()->exists() ||
                $compteComptableTresorerie->comptesBancaires()->exists()
            ) {
                throw new \Exception('Impossible de supprimer un compte comptable utilisé');
            }

            $compteComptableTresorerie->delete();

            Log::info('Compte comptable de trésorerie supprimé', [
                'compte_id' => $compteComptableTresorerie->id,
                'user_id' => 'dev'
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte comptable de trésorerie supprimé avec succès'
                ]);
            }

            return redirect()->route('comptes-comptables-tresorerie.index')
                ->with('success', 'Compte comptable de trésorerie supprimé avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur suppression compte comptable de trésorerie', [
                'error' => $e->getMessage()
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Activer/Désactiver un compte comptable de trésorerie
     */
    public function toggleStatus($id)
    {
        try {
            // Récupérer le modèle manuellement
            $compteComptableTresorerie = CompteComptableTresorerie::findOrFail($id);

            if ($compteComptableTresorerie->actif) {
                $compteComptableTresorerie->deactivate();
                $message = 'Compte comptable de trésorerie désactivé';
            } else {
                $compteComptableTresorerie->activate();
                $message = 'Compte comptable de trésorerie activé';
            }

            Log::info('Statut compte comptable de trésorerie modifié', [
                'compte_id' => $compteComptableTresorerie->id,
                'nouveau_statut' => $compteComptableTresorerie->actif,
                'user_id' => 'dev'
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'actif' => $compteComptableTresorerie->actif
                ]);
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Erreur modification statut compte comptable de trésorerie', [
                'error' => $e->getMessage()
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la modification du statut'
                ], 422);
            }

            return back()->withErrors(['error' => 'Erreur lors de la modification du statut']);
        }
    }

    /**
     * Exporter les données
     */
    public function export(Request $request)
    {
        try {
            $type = $request->input('type', 'pdf');
            $filtres = $request->only(['search', 'type', 'devise', 'statut']);

            $query = CompteComptableTresorerie::query();

            // Appliquer les filtres
            foreach ($filtres as $filtre => $valeur) {
                if ($valeur) {
                    switch ($filtre) {
                        case 'search':
                            $query->where(function ($q) use ($valeur) {
                                $q->where('code_comptable', 'like', "%{$valeur}%")
                                    ->orWhere('libelle_comptable', 'like', "%{$valeur}%")
                                    ->orWhere('type_tresorerie', 'like', "%{$valeur}%");
                            });
                            break;
                        case 'type':
                            $query->parType($valeur);
                            break;
                        case 'devise':
                            $query->parDevise($valeur);
                            break;
                        case 'statut':
                            $query->where('actif', $valeur === 'actif');
                            break;
                    }
                }
            }

            $comptes = $query->orderBy('ordre_affichage')->get();

            if (in_array($type, ['csv', 'txt'])) {
                return $this->exportCSV($comptes, $type);
            }

            return $this->exportPDF($comptes);
        } catch (\Exception $e) {
            Log::error('Erreur export comptes comptables de trésorerie', [
                'error' => $e->getMessage()
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de l\'export'
                ], 500);
            }

            return back()->withErrors(['error' => 'Erreur lors de l\'export']);
        }
    }

    /**
     * Initialiser les comptes par défaut SYSCOHADA
     */
    public function initialiserComptesDefaut()
    {
        try {
            DB::beginTransaction();

            $comptesDefaut = CompteComptableTresorerie::getComptesDefautSYSCOHADA();
            $comptesCrees = [];

            foreach ($comptesDefaut as $compteData) {
                $compte = CompteComptableTresorerie::updateOrCreate(
                    ['code_comptable' => $compteData['code_comptable']],
                    $compteData
                );
                $comptesCrees[] = $compte;
            }

            DB::commit();

            Log::info('Comptes comptables de trésorerie par défaut initialisés', [
                'nombre_comptes' => count($comptesCrees),
                'user_id' => 'dev'
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Comptes comptables de trésorerie par défaut initialisés avec succès',
                    'comptes' => $comptesCrees
                ]);
            }

            return back()->with('success', 'Comptes comptables de trésorerie par défaut initialisés avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur initialisation comptes comptables de trésorerie par défaut', [
                'error' => $e->getMessage()
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de l\'initialisation des comptes par défaut',
                    'errors' => $e->getMessage()
                ], 422);
            }

            return back()->withErrors(['error' => 'Erreur lors de l\'initialisation des comptes par défaut']);
        }
    }

    /**
     * Obtenir les types de trésorerie
     */
    public function getTypes()
    {
        $types = CompteComptableTresorerie::getTypesTresorerie();

        if (request()->wantsJson()) {
            return response()->json($types);
        }

        return $types;
    }

    /**
     * Obtenir les classes comptables
     */
    public function getClasses()
    {
        $classes = CompteComptableTresorerie::getClassesComptables();

        if (request()->wantsJson()) {
            return response()->json($classes);
        }

        return $classes;
    }

    /**
     * Export CSV/TXT
     */
    private function exportCSV($comptes, $type)
    {
        $delimiter = ";";
        $mime = $type === 'csv' ? 'text/csv' : 'text/plain';

        $headers = [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="comptes_comptables_tresorerie.' . $type . '"',
            'Cache-Control' => 'no-store, no-cache',
            'Pragma' => 'no-cache',
        ];

        $callback = function () use ($comptes, $delimiter) {
            $output = fopen("php://output", "w");

            // En-têtes
            fputcsv($output, [
                'Code Comptable',
                'Libellé Comptable',
                'Type Trésorerie',
                'Classe Comptable',
                'Devise',
                'Description',
                'Statut',
                'Ordre Affichage'
            ], $delimiter);

            // Données
            foreach ($comptes as $compte) {
                fputcsv($output, [
                    $compte->code_comptable,
                    $compte->libelle_comptable,
                    $compte->type_label,
                    $compte->classe_label,
                    $compte->devise,
                    $compte->description,
                    $compte->actif ? 'Actif' : 'Inactif',
                    $compte->ordre_affichage
                ], $delimiter);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export PDF
     */
    private function exportPDF($comptes)
    {
        $entreprise = \App\Models\ParametreSociete::first();
        
        $pdf = Pdf::loadView('pdf.comptes-comptables-tresorerie', [
            'comptes' => $comptes,
            'date_export' => now()->format('d/m/Y H:i'),
            'total_comptes' => $comptes->count(),
            'entreprise' => $entreprise,
            'code_document' => 'CCT-' . now()->format('YmdHis')
        ]);

        return $pdf->download('comptes_comptables_tresorerie_' . now()->format('Y-m-d') . '.pdf');
    }
}
