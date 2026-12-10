<?php

namespace App\Http\Controllers;

use App\Models\Banque;
use App\Models\CompteBancaire;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BanqueController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(?Banque $banque = null): array
    {
        $rules = Banque::rules($banque?->id);

        return array_filter(
            $rules,
            fn (string $column): bool => \App\Services\UuidForeignKeyResolver::hasColumn('banques', $column),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributesForSchema(array $validated): array
    {
        return array_intersect_key(
            $validated,
            array_flip(\App\Services\UuidForeignKeyResolver::existingColumns('banques', array_keys($validated)))
        );
    }

    /**
     * Afficher la liste des banques avec pagination et filtres
     */
    public function index(Request $request)
    {
        $query = Banque::with(['comptesBancaires' => function ($q) {
            $q->select('banque_uuid', DB::raw('count(*) as total_comptes'), DB::raw('sum(solde) as total_solde'));
        }]);

        // Filtres
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('libelle', 'like', "%{$search}%");
                if (\App\Services\UuidForeignKeyResolver::hasColumn('banques', 'pays')) {
                    $q->orWhere('pays', 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('pays')) {
            $query->parPays($request->pays);
        }

        if ($request->filled('devise')) {
            $query->parDevise($request->devise);
        }

        if ($request->filled('statut') && \App\Services\UuidForeignKeyResolver::hasColumn('banques', 'actif')) {
            $query->where('actif', $request->statut === 'actif');
        }

        // Tri
        $sortBy = $request->get('sort_by', 'code');
        if (! \App\Services\UuidForeignKeyResolver::hasColumn('banques', $sortBy)) {
            $sortBy = 'code';
        }
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, in_array(strtolower((string) $sortOrder), ['asc', 'desc'], true) ? $sortOrder : 'asc');

        $banques = $query->paginate(15);

        if ($request->wantsJson()) {
            return response()->json($banques);
        }

        return view('banques.index', compact('banques'));
    }

    /**
     * Afficher le formulaire de création
     */
    public function create()
    {
        $pays = $this->getPaysList();
        $devises = $this->getDevisesList();

        return view('banques.create', compact('pays', 'devises'));
    }

    /**
     * Enregistrer une nouvelle banque
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate($this->validationRules(), Banque::messages());

            DB::beginTransaction();

            $banque = Banque::create($this->attributesForSchema($validated));

            // Créer un compte bancaire par défaut si demandé
            if ($request->boolean('creer_compte_defaut')) {
                CompteBancaire::create([
                    'banque_id' => $banque->id, 'banque_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('banques', $banque->id),
                    'numero_compte' => $banque->code.'001',
                    'intitule' => 'Compte principal '.$banque->libelle,
                    'type_compte' => 'courant',
                    'devise' => $banque->devise ?: 'FCFA',
                    'date_ouverture' => now(),
                    'statut' => 'actif',
                ]);
            }

            DB::commit();

            Log::info('Banque créée', ['banque_id' => $banque->id, 'banque_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('banques', $banque->id), 'user_id' => auth()->id()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Banque créée avec succès',
                    'banque' => $banque->load('comptesBancaires'),
                ], 201);
            }

            return redirect()->route('banques.index')
                ->with('success', 'Banque créée avec succès');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Les données fournies sont invalides.',
                    'errors' => $e->errors(),
                ], 422);
            }

            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création banque', ['error' => $e->getMessage()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création de la banque',
                    'errors' => ['general' => [$e->getMessage()]],
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => 'Erreur lors de la création']);
        }
    }

    /**
     * Afficher les détails d'une banque
     */
    public function show(Banque $banque)
    {
        $banque->load(['comptesBancaires' => function ($q) {
            $q->orderBy('solde', 'desc');
        }, 'comptesBancaires.operations' => function ($q) {
            $q->latest()->take(10);
        }]);

        $statistiques = $this->getBanqueStatistiques($banque);

        if (request()->wantsJson()) {
            return response()->json([
                'banque' => $banque,
                'statistiques' => $statistiques,
            ]);
        }

        return view('banques.show', compact('banque', 'statistiques'));
    }

    /**
     * Afficher le formulaire de modification
     */
    public function edit(Banque $banque)
    {
        $pays = $this->getPaysList();
        $devises = $this->getDevisesList();

        return view('banques.edit', compact('banque', 'pays', 'devises'));
    }

    /**
     * Mettre à jour une banque
     */
    public function update(Request $request, Banque $banque)
    {
        try {
            $validated = $request->validate($this->validationRules($banque), Banque::messages());

            $banque->update($this->attributesForSchema($validated));

            Log::info('Banque modifiée', ['banque_id' => $banque->id, 'banque_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('banques', $banque->id), 'user_id' => auth()->id()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Banque mise à jour avec succès',
                    'banque' => $banque,
                ]);
            }

            return redirect()->route('banques.index')
                ->with('success', 'Banque mise à jour avec succès');
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Les données fournies sont invalides.',
                    'errors' => $e->errors(),
                ], 422);
            }

            throw $e;
        } catch (\Exception $e) {
            Log::error('Erreur modification banque', ['error' => $e->getMessage()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la modification',
                    'errors' => ['general' => [$e->getMessage()]],
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => 'Erreur lors de la modification']);
        }
    }

    /**
     * Supprimer une banque
     */
    public function destroy(Banque $banque)
    {
        try {
            // Vérifier si la banque a des comptes actifs
            if ($banque->comptesBancaires()->where('statut', 'actif')->exists()) {
                throw new \Exception('Impossible de supprimer une banque avec des comptes actifs');
            }

            $banque->delete();

            Log::info('Banque supprimée', ['banque_id' => $banque->id, 'banque_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('banques', $banque->id), 'user_id' => auth()->id()]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Banque supprimée avec succès',
                ]);
            }

            return redirect()->route('banques.index')
                ->with('success', 'Banque supprimée avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur suppression banque', ['error' => $e->getMessage()]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Activer/Désactiver une banque
     */
    public function toggleStatus(Banque $banque)
    {
        try {
            if ($banque->actif) {
                $banque->deactivate();
                $message = 'Banque désactivée';
            } else {
                $banque->activate();
                $message = 'Banque activée';
            }

            Log::info('Statut banque modifié', [
                'banque_id' => $banque->id, 'banque_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('banques', $banque->id),
                'nouveau_statut' => $banque->actif,
                'user_id' => auth()->id(),
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'actif' => $banque->actif,
                ]);
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Erreur modification statut banque', ['error' => $e->getMessage()]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la modification du statut',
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
            $filtres = $request->only(['search', 'pays', 'devise', 'statut']);

            $query = Banque::query();

            // Appliquer les filtres
            foreach ($filtres as $filtre => $valeur) {
                if ($valeur) {
                    switch ($filtre) {
                        case 'pays':
                            $query->parPays($valeur);
                            break;
                        case 'search':
                            $query->where(function ($q) use ($valeur) {
                                $q->where('code', 'like', "%{$valeur}%")
                                    ->orWhere('libelle', 'like', "%{$valeur}%")
                                    ->orWhere('pays', 'like', "%{$valeur}%");
                            });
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

            $banques = $query->with('comptesBancaires')->get();

            if (in_array($type, ['csv', 'txt'])) {
                return $this->exportCSV($banques, $type);
            }

            return $this->exportPDF($banques);
        } catch (\Exception $e) {
            Log::error('Erreur export banques', ['error' => $e->getMessage()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de l\'export',
                ], 500);
            }

            return back()->withErrors(['error' => 'Erreur lors de l\'export']);
        }
    }

    /**
     * Obtenir les statistiques d'une banque
     */
    private function getBanqueStatistiques(Banque $banque)
    {
        $comptes = $banque->comptesBancaires;

        return [
            'total_comptes' => $comptes->count(),
            'comptes_actifs' => $comptes->where('statut', 'actif')->count(),
            'total_solde' => $comptes->sum('solde'),
            'solde_moyen' => $comptes->avg('solde'),
            'operations_mois' => $banque->operations()
                ->whereMonth('date_operation', now()->month)
                ->count(),
            'montant_operations_mois' => $banque->operations()
                ->whereMonth('date_operation', now()->month)
                ->sum('montant'),
        ];
    }

    /**
     * Obtenir la liste des pays
     */
    private function getPaysList()
    {
        return [
            'Burkina Faso' => 'Burkina Faso',
            'Côte d\'Ivoire' => 'Côte d\'Ivoire',
            'Mali' => 'Mali',
            'Niger' => 'Niger',
            'Sénégal' => 'Sénégal',
            'Togo' => 'Togo',
            'Bénin' => 'Bénin',
            'Guinée-Bissau' => 'Guinée-Bissau',
        ];
    }

    /**
     * Obtenir la liste des devises
     */
    private function getDevisesList()
    {
        return [
            'FCFA' => 'FCFA (Franc CFA)',
            'EUR' => 'EUR (Euro)',
            'USD' => 'USD (Dollar US)',
            'GBP' => 'GBP (Livre Sterling)',
        ];
    }

    /**
     * Export CSV/TXT
     */
    private function exportCSV($banques, $type)
    {
        $delimiter = ';';
        $mime = $type === 'csv' ? 'text/csv' : 'text/plain';

        $headers = [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="banques.'.$type.'"',
            'Cache-Control' => 'no-store, no-cache',
            'Pragma' => 'no-cache',
        ];

        $callback = function () use ($banques, $delimiter) {
            $output = fopen('php://output', 'w');

            // En-têtes
            fputcsv($output, [
                'Code',
                'Libellé',
                'Journal',
                'Compte',
                'Classe',
                'Pays',
                'Devise',
                'Statut',
                'Nombre Comptes',
                'Total Solde',
            ], $delimiter);

            // Données
            foreach ($banques as $banque) {
                fputcsv($output, [
                    $banque->code,
                    $banque->libelle,
                    $banque->code_journal,
                    $banque->compte,
                    $banque->classe,
                    $banque->pays,
                    $banque->devise,
                    $banque->actif ? 'Actif' : 'Inactif',
                    $banque->comptesBancaires->count(),
                    number_format($banque->comptesBancaires->sum('solde'), 2, ',', ' '),
                ], $delimiter);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export PDF
     */
    private function exportPDF($banques)
    {
        $entreprise = \App\Models\ParametreSociete::first();

        $pdf = Pdf::loadView('pdf.banques', [
            'banques' => $banques,
            'date_export' => now()->format('d/m/Y H:i'),
            'total_banques' => $banques->count(),
            'total_solde' => $banques->sum(function ($banque) {
                return $banque->comptesBancaires->sum('solde');
            }),
            'entreprise' => $entreprise,
            'code_document' => 'BNQ-'.now()->format('YmdHis'),
        ]);

        return $pdf->download('banques_'.now()->format('Y-m-d').'.pdf');
    }
}
