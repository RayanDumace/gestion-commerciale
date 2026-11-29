<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Magasinier;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MagasinierController extends Controller
{
    /**
     * Afficher la liste des magasiniers
     */
    public function index(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        $query = Magasinier::with('agence')
            ->filterByAgency(); // Filtre automatique par agence selon le rôle

        // Exclure les magasiniers des agences en construction
        $validAgencyIds = Agence::getValidAgencyIds();
        if (! empty($validAgencyIds)) {
            $query->whereIn('agence_uuid', UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            // Si aucune agence valide, ne rien retourner
            $query->whereRaw('1 = 0');
        }

        // Filtres
        if ($request->has('recherche') && $request->recherche) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%")
                    ->orWhere('email', 'like', "%{$recherche}%")
                    ->orWhere('matricule', 'like', "%{$recherche}%");
            });
        }

        if ($request->has('statut') && $request->statut) {
            $query->where('statut', $request->statut);
        }

        // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
        $user = \Illuminate\Support\Facades\Auth::user();
        $agenceIdentifier = $request->input('agence_uuid') ?? $request->input('agence_id');
        if ($user && $user->canViewAllAgencies() && $agenceIdentifier) {
            $agenceId = UuidForeignKeyResolver::idForUuid('agences', $agenceIdentifier);
            // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
            if (in_array($agenceId, $validAgencyIds)) {
                $query->where('agence_uuid', UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            }
        }

        if ($request->has('role') && $request->role) {
            $query->where('role', $request->role);
        }

        $magasiniers = $query->orderBy('created_at', 'desc')->get();

        // Formater les données pour le frontend
        $magasiniers = $magasiniers->map(function ($magasinier) {
            return [
                'id' => $magasinier->id,
                'uuid' => UuidForeignKeyResolver::routeIdentifier($magasinier),
                'nom' => $magasinier->nom,
                'prenom' => $magasinier->prenom,
                'nom_complet' => $magasinier->nom_complet,
                'initials' => $magasinier->initials,
                'email' => $magasinier->email,
                'telephone' => $magasinier->telephone,
                'matricule' => $magasinier->matricule,
                'agence_id' => $magasinier->agence_id,
                'agence_uuid' => $magasinier->agence_uuid ?? UuidForeignKeyResolver::uuidForId('agences', $magasinier->agence_id),
                'agence' => $magasinier->agence ? $magasinier->agence->libelle : 'N/A',
                'statut' => $magasinier->statut,
                'role' => $magasinier->role,
                'date_affectation' => $magasinier->date_affectation ? $magasinier->date_affectation->format('Y-m-d') : '',
                'date_affectation_formatee' => $magasinier->date_affectation ? $magasinier->date_affectation->format('d/m/Y') : '',
                'notes' => $magasinier->notes,
            ];
        });

        if ($request->wantsJson()) {
            return response()->json($magasiniers);
        }

        return view('magasiniers.index', compact('magasiniers'));
    }

    /**
     * Créer un nouveau magasinier
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => 'required|email|unique:magasiniers,email',
                'telephone' => 'nullable|string|max:255',
                'matricule' => 'nullable|string|max:255|unique:magasiniers,matricule',
                'agence_id' => 'required_without:agence_uuid|nullable|exists:agences,id',

                'agence_uuid' => 'required_without:agence_id|nullable|exists:agences,uuid',
                'statut' => 'nullable|in:actif,inactif,suspendu',
                'role' => 'nullable|in:magasinier,superviseur,chef_magasin',
                'date_affectation' => 'required|date',
                'notes' => 'nullable|string',
            ]);

            $validated = UuidForeignKeyResolver::resolve($validated, [
                'agence' => 'agences',
            ]);

            $magasinier = Magasinier::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Magasinier créé avec succès!',
                'magasinier' => $magasinier->load('agence'),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du magasinier: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'un magasinier
     */
    public function show(mixed $id)
    {
        try {
            $magasinier = Magasinier::with('agence')->findOrFail($this->resolveMagasinierKey($id));

            $data = [
                'id' => $magasinier->id,
                'uuid' => UuidForeignKeyResolver::routeIdentifier($magasinier),
                'nom' => $magasinier->nom,
                'prenom' => $magasinier->prenom,
                'nom_complet' => $magasinier->nom_complet,
                'initials' => $magasinier->initials,
                'email' => $magasinier->email,
                'telephone' => $magasinier->telephone,
                'matricule' => $magasinier->matricule,
                'agence_id' => $magasinier->agence_id,
                'agence_uuid' => $magasinier->agence_uuid ?? UuidForeignKeyResolver::uuidForId('agences', $magasinier->agence_id),
                'agence' => $magasinier->agence ? $magasinier->agence->libelle : 'N/A',
                'statut' => $magasinier->statut,
                'role' => $magasinier->role,
                'date_affectation' => $magasinier->date_affectation ? $magasinier->date_affectation->format('Y-m-d') : '',
                'notes' => $magasinier->notes,
                'created_at' => $magasinier->created_at->format('d/m/Y H:i'),
                'updated_at' => $magasinier->updated_at->format('d/m/Y H:i'),
            ];

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return view('magasiniers.show', compact('magasinier'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Magasinier non trouvé',
            ], 404);
        }
    }

    /**
     * Mettre à jour un magasinier
     */
    public function update(Request $request, mixed $id)
    {
        try {
            $magasinier = Magasinier::findOrFail($this->resolveMagasinierKey($id));

            $validated = $request->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => ['required', 'email', Rule::unique('magasiniers', 'email')->ignore($magasinier)],
                'telephone' => 'nullable|string|max:255',
                'matricule' => ['nullable', 'string', 'max:255', Rule::unique('magasiniers', 'matricule')->ignore($magasinier)],
                'agence_id' => 'nullable|exists:agences,id',

                'agence_uuid' => 'nullable|exists:agences,uuid',
                'statut' => 'nullable|in:actif,inactif,suspendu',
                'role' => 'nullable|in:magasinier,superviseur,chef_magasin',
                'date_affectation' => 'required|date',
                'notes' => 'nullable|string',
            ]);

            $validated = UuidForeignKeyResolver::resolve($validated, [
                'agence' => 'agences',
            ]);

            $magasinier->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Magasinier modifié avec succès!',
                'magasinier' => $magasinier->load('agence'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du magasinier: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer un magasinier
     */
    public function destroy(mixed $id)
    {
        try {
            $magasinier = Magasinier::findOrFail($this->resolveMagasinierKey($id));
            $magasinier->delete();

            return response()->json([
                'success' => true,
                'message' => 'Magasinier supprimé avec succès!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du magasinier: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Suspendre/Activer un magasinier
     */
    public function suspendre(mixed $id)
    {
        try {
            $magasinier = Magasinier::findOrFail($this->resolveMagasinierKey($id));

            // Alterner entre suspendu et actif
            $nouveauStatut = $magasinier->statut === 'suspendu' ? 'actif' : 'suspendu';
            $magasinier->update(['statut' => $nouveauStatut]);

            return response()->json([
                'success' => true,
                'message' => $nouveauStatut === 'suspendu'
                    ? 'Magasinier suspendu avec succès!'
                    : 'Magasinier réactivé avec succès!',
                'magasinier' => $magasinier,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du statut: '.$e->getMessage(),
            ], 500);
        }
    }

    private function resolveMagasinierKey(mixed $identifier): mixed
    {
        if (! UuidForeignKeyResolver::isUuid($identifier)) {
            return $identifier;
        }

        $magasinier = UuidForeignKeyResolver::findModel(Magasinier::class, $identifier);
        if ($magasinier === null) {
            abort(404, 'Magasinier introuvable');
        }

        return $magasinier->getKey();
    }

    /**
     * Obtenir les statistiques des magasiniers
     */
    public function statistiques()
    {
        try {
            // Exclure les magasiniers des agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            $magasiniersQuery = Magasinier::query();
            if (! empty($validAgencyIds)) {
                $magasiniersQuery->whereIn('agence_uuid', UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                $magasiniersQuery->whereRaw('1 = 0');
            }

            $stats = [
                'total_magasiniers' => (clone $magasiniersQuery)->count(),
                'magasiniers_actifs' => (clone $magasiniersQuery)->where('statut', 'actif')->count(),
                'magasiniers_suspendus' => (clone $magasiniersQuery)->where('statut', 'suspendu')->count(),
                'superviseurs' => (clone $magasiniersQuery)->where('role', 'superviseur')->count(),
                'chefs_magasin' => (clone $magasiniersQuery)->where('role', 'chef_magasin')->count(),
                'agences_associees' => (clone $magasiniersQuery)->distinct()->count(
                    UuidForeignKeyResolver::selectColumns('magasiniers', ['agence_uuid', 'agence_id'])[0]
                ),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des statistiques',
            ], 500);
        }
    }
}
