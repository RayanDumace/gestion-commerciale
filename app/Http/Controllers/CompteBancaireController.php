<?php

namespace App\Http\Controllers;

use App\Models\Banque;
use App\Models\CompteBancaire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompteBancaireController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Afficher la liste des comptes bancaires
     */
    public function index(Request $request)
    {
        $query = CompteBancaire::with(['banque', 'operations' => function ($q) {
            $q->latest()->take(5);
        }]);

        // Filtres
        if ($request->filled('banque_id')) {
            $query->parBanque(\App\Services\UuidForeignKeyResolver::value($request, 'banque', 'banques') ?? $request->input('banque_id'));
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('type_compte')) {
            $query->where('type_compte', $request->type_compte);
        }

        if ($request->filled('devise')) {
            $query->parDevise($request->devise);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('numero_compte', 'like', "%{$search}%")
                    ->orWhere('intitule', 'like', "%{$search}%");
            });
        }

        // Tri
        $sortBy = $request->get('sort_by', 'numero_compte');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        $comptes = $query->paginate(15);
        $banques = Banque::actif()->get();

        if ($request->wantsJson()) {
            return response()->json($comptes);
        }

        return view('comptes-bancaires.index', compact('comptes', 'banques'));
    }

    /**
     * Afficher le formulaire de création
     */
    public function create()
    {
        $banques = Banque::actif()->get();
        $typesComptes = $this->getTypesComptes();
        $devises = $this->getDevisesList();

        return view('comptes-bancaires.create', compact('banques', 'typesComptes', 'devises'));
    }

    /**
     * Enregistrer un nouveau compte bancaire
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'banque_id' => 'required_without:banque_uuid|nullable|exists:banques,id',

                'banque_uuid' => 'required_without:banque_id|nullable|exists:banques,uuid',
                'numero_compte' => 'required|string|max:50|unique:comptes_bancaires',
                'intitule' => 'required|string|max:100',
                'type_compte' => 'required|in:courant,epargne,professionnel',
                'devise' => 'required|string|max:3',
                'date_ouverture' => 'required|date',
                'plafond_retrait' => 'nullable|numeric|min:0',
                'plafond_virement' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string|max:500',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'banque' => 'banques',
            ]);

            $validated['statut'] = 'actif';
            $validated['solde'] = 0.00;

            DB::beginTransaction();

            $compte = CompteBancaire::create($validated);

            DB::commit();

            Log::info('Compte bancaire créé', [
                'compte_id' => $compte->id,
                'banque_id' => $compte->banque_id, 'banque_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('banques', $compte->banque_id),
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte bancaire créé avec succès',
                    'compte' => $compte->load('banque'),
                ], 201);
            }

            return redirect()->route('comptes-bancaires.index')
                ->with('success', 'Compte bancaire créé avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création compte bancaire', ['error' => $e->getMessage()]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création du compte',
                    'errors' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => 'Erreur lors de la création']);
        }
    }

    /**
     * Afficher les détails d'un compte bancaire
     */
    public function show(CompteBancaire $compteBancaire)
    {
        $compteBancaire->load(['banque', 'operations' => function ($q) {
            $q->latest()->paginate(20);
        }]);

        $statistiques = $this->getCompteStatistiques($compteBancaire);

        if (request()->wantsJson()) {
            return response()->json([
                'compte' => $compteBancaire,
                'statistiques' => $statistiques,
            ]);
        }

        return view('comptes-bancaires.show', compact('compteBancaire', 'statistiques'));
    }

    /**
     * Afficher le formulaire de modification
     */
    public function edit(CompteBancaire $compteBancaire)
    {
        $banques = Banque::actif()->get();
        $typesComptes = $this->getTypesComptes();
        $devises = $this->getDevisesList();

        return view('comptes-bancaires.edit', compact('compteBancaire', 'banques', 'typesComptes', 'devises'));
    }

    /**
     * Mettre à jour un compte bancaire
     */
    public function update(Request $request, CompteBancaire $compteBancaire)
    {
        try {
            $validated = $request->validate([
                'banque_id' => 'required_without:banque_uuid|nullable|exists:banques,id',

                'banque_uuid' => 'required_without:banque_id|nullable|exists:banques,uuid',
                'numero_compte' => 'required|string|max:50|unique:comptes_bancaires,numero_compte,'.$compteBancaire->id,
                'intitule' => 'required|string|max:100',
                'type_compte' => 'required|in:courant,epargne,professionnel',
                'devise' => 'required|string|max:3',
                'date_ouverture' => 'required|date',
                'plafond_retrait' => 'nullable|numeric|min:0',
                'plafond_virement' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string|max:500',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'banque' => 'banques',
            ]);

            $compteBancaire->update($validated);

            Log::info('Compte bancaire modifié', [
                'compte_id' => $compteBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte bancaire mis à jour avec succès',
                    'compte' => $compteBancaire,
                ]);
            }

            return redirect()->route('comptes-bancaires.index')
                ->with('success', 'Compte bancaire mis à jour avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur modification compte bancaire', ['error' => $e->getMessage()]);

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
     * Supprimer un compte bancaire
     */
    public function destroy(CompteBancaire $compteBancaire)
    {
        try {
            // Vérifier si le compte a des opérations
            if ($compteBancaire->operations()->exists()) {
                throw new \Exception('Impossible de supprimer un compte avec des opérations');
            }

            $compteBancaire->delete();

            Log::info('Compte bancaire supprimé', [
                'compte_id' => $compteBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte bancaire supprimé avec succès',
                ]);
            }

            return redirect()->route('comptes-bancaires.index')
                ->with('success', 'Compte bancaire supprimé avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur suppression compte bancaire', ['error' => $e->getMessage()]);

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
     * Fermer un compte bancaire
     */
    public function fermer(CompteBancaire $compteBancaire)
    {
        try {
            $compteBancaire->fermer();

            Log::info('Compte bancaire fermé', [
                'compte_id' => $compteBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte bancaire fermé avec succès',
                    'statut' => $compteBancaire->statut,
                ]);
            }

            return back()->with('success', 'Compte bancaire fermé avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur fermeture compte bancaire', ['error' => $e->getMessage()]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la fermeture',
                ], 422);
            }

            return back()->withErrors(['error' => 'Erreur lors de la fermeture']);
        }
    }

    /**
     * Réactiver un compte bancaire
     */
    public function reactiver(CompteBancaire $compteBancaire)
    {
        try {
            $compteBancaire->reactiver();

            Log::info('Compte bancaire réactivé', [
                'compte_id' => $compteBancaire->id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Compte bancaire réactivé avec succès',
                    'statut' => $compteBancaire->statut,
                ]);
            }

            return back()->with('success', 'Compte bancaire réactivé avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur réactivation compte bancaire', ['error' => $e->getMessage()]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la réactivation',
                ], 422);
            }

            return back()->withErrors(['error' => 'Erreur lors de la réactivation']);
        }
    }

    /**
     * Obtenir les statistiques d'un compte
     */
    private function getCompteStatistiques(CompteBancaire $compte)
    {
        $operations = $compte->operations;

        return [
            'total_operations' => $operations->count(),
            'operations_mois' => $operations->whereMonth('date_operation', now()->month)->count(),
            'total_credits' => $operations->where('type_operation', 'credit')->sum('montant'),
            'total_debits' => $operations->where('type_operation', 'debit')->sum('montant'),
            'solde_actuel' => $compte->solde,
            'derniere_operation' => $operations->first()?->date_operation,
        ];
    }

    /**
     * Obtenir la liste des types de comptes
     */
    private function getTypesComptes()
    {
        return [
            'courant' => 'Compte Courant',
            'epargne' => 'Compte Épargne',
            'professionnel' => 'Compte Professionnel',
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
