<?php

namespace App\Http\Controllers;

use App\Models\CompteBancaire;
use App\Models\OperationBancaire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OperationBancaireController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Afficher la liste des opérations bancaires
     */
    public function index(Request $request)
    {
        $query = OperationBancaire::with(['compteBancaire.banque']);

        // Filtres
        if ($request->filled('compte_bancaire_id')) {
            $query->where('compte_bancaire_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('comptes_bancaires', \App\Services\UuidForeignKeyResolver::value($request, 'compte_bancaire', 'comptes_bancaires') ?? $request->input('compte_bancaire_id')));
        }

        if ($request->filled('type_operation')) {
            $query->parType($request->type_operation);
        }

        if ($request->filled('statut')) {
            $query->parStatut($request->statut);
        }

        if ($request->filled('categorie')) {
            $query->parCategorie($request->categorie);
        }

        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->parPeriode($request->date_debut, $request->date_fin);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('libelle', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%");
            });
        }

        // Tri
        $sortBy = $request->get('sort_by', 'date_operation');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $operations = $query->paginate(20);
        $comptes = CompteBancaire::actif()->with('banque')->get();

        if ($request->wantsJson()) {
            return response()->json($operations);
        }

        return view('operations-bancaires.index', compact('operations', 'comptes'));
    }

    /**
     * Afficher le formulaire de création
     */
    public function create()
    {
        $comptes = CompteBancaire::actif()->with('banque')->get();
        $typesOperations = $this->getTypesOperations();
        $categories = $this->getCategories();
        $devises = $this->getDevisesList();

        return view('operations-bancaires.create', compact('comptes', 'typesOperations', 'categories', 'devises'));
    }

    /**
     * Enregistrer une nouvelle opération bancaire
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'compte_bancaire_id' => 'required_without:compte_bancaire_uuid|nullable|exists:comptes_bancaires,id',

                'compte_bancaire_uuid' => 'required_without:compte_bancaire_id|nullable|exists:comptes_bancaires,uuid',
                'type_operation' => 'required|in:credit,debit,versement,retrait,virement_entrant,virement_sortant',
                'montant' => 'required|numeric|min:0.01',
                'devise' => 'required|string|max:3',
                'date_operation' => 'required|date',
                'date_valeur' => 'nullable|date|after_or_equal:date_operation',
                'libelle' => 'required|string|max:200',
                'reference' => 'nullable|string|max:100',
                'categorie' => 'required|in:salaires,fournisseurs,clients,impots,charges,divers',
                'notes' => 'nullable|string|max:500',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'compte_bancaire' => 'comptes_bancaires',
            ]);

            $validated['statut'] = 'en_cours';
            $validated['date_valeur'] = $validated['date_valeur'] ?? $validated['date_operation'];

            DB::beginTransaction();

            $operation = OperationBancaire::create($validated);

            // Mettre à jour le solde du compte
            $compte = $operation->compteBancaire;
            if ($operation->isCredit()) {
                $compte->crediter($operation->montant);
            } else {
                if (! $compte->debiter($operation->montant)) {
                    throw new \Exception('Solde insuffisant pour cette opération');
                }
            }

            DB::commit();

            Log::info('Opération bancaire créée', [
                'operation_id' => $operation->id,
                'compte_id' => $operation->compte_bancaire_id,
                'montant' => $operation->montant,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Opération bancaire créée avec succès',
                    'operation' => $operation->load('compteBancaire.banque'),
                ], 201);
            }

            return redirect()->route('operations-bancaires.index')
                ->with('success', 'Opération bancaire créée avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création opération bancaire', ['error' => $e->getMessage()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création de l\'opération',
                    'errors' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => 'Erreur lors de la création']);
        }
    }

    /**
     * Afficher les détails d'une opération bancaire
     */
    public function show(OperationBancaire $operationBancaire)
    {
        $operationBancaire->load(['compteBancaire.banque']);

        if (request()->wantsJson()) {
            return response()->json($operationBancaire);
        }

        return view('operations-bancaires.show', compact('operationBancaire'));
    }

    /**
     * Afficher le formulaire de modification
     */
    public function edit(OperationBancaire $operationBancaire)
    {
        $comptes = CompteBancaire::actif()->with('banque')->get();
        $typesOperations = $this->getTypesOperations();
        $categories = $this->getCategories();
        $devises = $this->getDevisesList();

        return view('operations-bancaires.edit', compact('operationBancaire', 'comptes', 'typesOperations', 'categories', 'devises'));
    }

    /**
     * Mettre à jour une opération bancaire
     */
    public function update(Request $request, OperationBancaire $operationBancaire)
    {
        try {
            $validated = $request->validate([
                'compte_bancaire_id' => 'required_without:compte_bancaire_uuid|nullable|exists:comptes_bancaires,id',

                'compte_bancaire_uuid' => 'required_without:compte_bancaire_id|nullable|exists:comptes_bancaires,uuid',
                'type_operation' => 'required|in:credit,debit,versement,retrait,virement_entrant,virement_sortant',
                'montant' => 'required|numeric|min:0.01',
                'devise' => 'required|string|max:3',
                'date_operation' => 'required|date',
                'date_valeur' => 'nullable|date|after_or_equal:date_operation',
                'libelle' => 'required|string|max:200',
                'reference' => 'nullable|string|max:100',
                'categorie' => 'required|in:salaires,fournisseurs,clients,impots,charges,divers',
                'notes' => 'nullable|string|max:500',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'compte_bancaire' => 'comptes_bancaires',
            ]);

            $validated['date_valeur'] = $validated['date_valeur'] ?? $validated['date_operation'];

            DB::beginTransaction();

            // Annuler l'ancienne opération sur le solde
            $ancienCompte = $operationBancaire->compteBancaire;
            if ($operationBancaire->isCredit()) {
                $ancienCompte->debiter($operationBancaire->montant);
            } else {
                $ancienCompte->crediter($operationBancaire->montant);
            }

            // Mettre à jour l'opération
            $operationBancaire->update($validated);

            // Appliquer la nouvelle opération sur le solde
            $nouveauCompte = $operationBancaire->compteBancaire;
            if ($operationBancaire->isCredit()) {
                $nouveauCompte->crediter($operationBancaire->montant);
            } else {
                if (! $nouveauCompte->debiter($operationBancaire->montant)) {
                    throw new \Exception('Solde insuffisant pour cette opération');
                }
            }

            DB::commit();

            Log::info('Opération bancaire modifiée', [
                'operation_id' => $operationBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Opération bancaire mise à jour avec succès',
                    'operation' => $operationBancaire,
                ]);
            }

            return redirect()->route('operations-bancaires.index')
                ->with('success', 'Opération bancaire mise à jour avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur modification opération bancaire', ['error' => $e->getMessage()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la modification',
                    'errors' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => 'Erreur lors de la modification']);
        }
    }

    /**
     * Supprimer une opération bancaire
     */
    public function destroy(OperationBancaire $operationBancaire)
    {
        try {
            DB::beginTransaction();

            // Annuler l'opération sur le solde
            $compte = $operationBancaire->compteBancaire;
            if ($operationBancaire->isCredit()) {
                $compte->debiter($operationBancaire->montant);
            } else {
                $compte->crediter($operationBancaire->montant);
            }

            $operationBancaire->delete();

            DB::commit();

            Log::info('Opération bancaire supprimée', [
                'operation_id' => $operationBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Opération bancaire supprimée avec succès',
                ]);
            }

            return redirect()->route('operations-bancaires.index')
                ->with('success', 'Opération bancaire supprimée avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur suppression opération bancaire', ['error' => $e->getMessage()]);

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
     * Valider une opération bancaire
     */
    public function valider(OperationBancaire $operationBancaire)
    {
        try {
            $operationBancaire->valider();

            Log::info('Opération bancaire validée', [
                'operation_id' => $operationBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Opération bancaire validée avec succès',
                    'statut' => $operationBancaire->statut,
                ]);
            }

            return back()->with('success', 'Opération bancaire validée avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur validation opération bancaire', ['error' => $e->getMessage()]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la validation',
                ], 422);
            }

            return back()->withErrors(['error' => 'Erreur lors de la validation']);
        }
    }

    /**
     * Rejeter une opération bancaire
     */
    public function rejeter(OperationBancaire $operationBancaire)
    {
        try {
            $operationBancaire->rejeter();

            Log::info('Opération bancaire rejetée', [
                'operation_id' => $operationBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Opération bancaire rejetée avec succès',
                    'statut' => $operationBancaire->statut,
                ]);
            }

            return back()->with('success', 'Opération bancaire rejetée avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur rejet opération bancaire', ['error' => $e->getMessage()]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors du rejet',
                ], 422);
            }

            return back()->withErrors(['error' => 'Erreur lors du rejet']);
        }
    }

    /**
     * Obtenir la liste des types d'opérations
     */
    private function getTypesOperations()
    {
        return [
            'credit' => 'Crédit',
            'debit' => 'Débit',
            'versement' => 'Versement',
            'retrait' => 'Retrait',
            'virement_entrant' => 'Virement Entrant',
            'virement_sortant' => 'Virement Sortant',
        ];
    }

    /**
     * Obtenir la liste des catégories
     */
    private function getCategories()
    {
        return [
            'salaires' => 'Salaires',
            'fournisseurs' => 'Fournisseurs',
            'clients' => 'Clients',
            'impots' => 'Impôts et Taxes',
            'charges' => 'Charges',
            'divers' => 'Divers',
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
}
