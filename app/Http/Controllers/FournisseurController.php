<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFournisseurRequest;
use App\Models\Fournisseur;
use App\Models\ModePaiement;
use App\Models\Ville;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class FournisseurController extends Controller
{
    private function ensurePermission(string ...$permissions): void
    {
        $user = Auth::user();
        abort_unless($user, 403);
        $allowed = collect($permissions)->contains(fn (string $permission) => $user->hasPermission($permission));
        abort_unless($allowed, 403, 'Action non autorisée.');
    }

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        $query = Fournisseur::query()->withCount('ordresAchat');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('nom', 'like', "%{$search}%")
                    ->orWhere('raison_sociale', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('code_fournisseur', 'like', "%{$search}%")
                    ->orWhere('abrege', 'like', "%{$search}%")
                    ->orWhere('sigle', 'like', "%{$search}%")
                    ->orWhere('contact_nom', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->string('statut')->toString());
        }

        if ($request->filled('categorie')) {
            $query->where('categorie_fournisseur', $request->string('categorie')->toString());
        }

        if ($request->filled('ville_id')) {
            $query->where('ville_id', $request->integer('ville_id'));
        }

        $fournisseurs = $query->orderBy('nom')->paginate((int) $request->input('per_page', 15));

        return response()->json($fournisseurs);
    }

    public function stats(): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        return response()->json([
            'total' => Fournisseur::query()->count(),
            'actifs' => Fournisseur::query()->where('statut', 'actif')->count(),
            'inactifs' => Fournisseur::query()->where('statut', 'inactif')->count(),
            'solde_total' => (float) Fournisseur::query()->sum('solde'),
            'plafond_credit_total' => (float) Fournisseur::query()->sum('plafond_credit'),
        ]);
    }

    public function formData(): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        return response()->json([
            'villes' => Ville::query()->orderBy('nom')->get(['id', 'nom', 'pays']),
            'modes_paiement' => ModePaiement::query()
                ->where('actif', true)
                ->orderBy('libelle')
                ->get(['id', 'libelle', 'icone']),
            'categories' => Fournisseur::query()
                ->whereNotNull('categorie_fournisseur')
                ->where('categorie_fournisseur', '!=', '')
                ->distinct()
                ->orderBy('categorie_fournisseur')
                ->pluck('categorie_fournisseur')
                ->values(),
        ]);
    }

    public function options(): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        $fournisseurs = Fournisseur::query()
            ->actifs()
            ->orderBy('nom')
            ->get(['id', 'uuid', 'code', 'nom', 'telephone', 'conditions_paiement', 'delai_echeance', 'solde']);

        return response()->json($fournisseurs);
    }

    public function show(Fournisseur $fournisseur): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        return response()->json(
            $fournisseur->loadCount('ordresAchat')->load([
                'ville',
                'ordresAchat' => fn ($query) => $query->latest('date_commande')->limit(20),
                'paiements' => fn ($query) => $query->latest('date_paiement')->limit(20),
            ])
        );
    }

    public function store(StoreFournisseurRequest $request): JsonResponse
    {
        $this->ensurePermission('achats.create', 'achats.action');

        $fournisseur = Fournisseur::query()->create([
            ...$request->validated(),
            'created_by' => Auth::id(),
        ]);

        return response()->json($fournisseur, 201);
    }

    public function update(StoreFournisseurRequest $request, Fournisseur $fournisseur): JsonResponse
    {
        $this->ensurePermission('achats.create', 'achats.action');

        $fournisseur->update($request->validated());

        return response()->json($fournisseur->fresh());
    }

    public function destroy(Fournisseur $fournisseur): JsonResponse
    {
        $this->ensurePermission('achats.create', 'achats.action');

        if ($fournisseur->ordresAchat()->exists()) {
            throw ValidationException::withMessages([
                'fournisseur' => 'Impossible de supprimer un fournisseur qui possède des ordres d’achat.',
            ]);
        }

        $fournisseur->delete();

        return response()->json(['message' => 'Fournisseur supprimé.']);
    }
}
