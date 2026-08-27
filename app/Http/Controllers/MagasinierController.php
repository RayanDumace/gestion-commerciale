<?php

namespace App\Http\Controllers;

use App\Models\Magasinier;
use App\Models\Agence;
use Illuminate\Http\Request;

class MagasinierController extends Controller
{
    /**
     * Afficher la liste des magasiniers
     */
    public function index(Request $request)
    {
        $query = Magasinier::with('agence')
            ->filterByAgency(); // Filtre automatique par agence selon le rôle
        
        // Exclure les magasiniers des agences en construction
        $validAgencyIds = Agence::getValidAgencyIds();
        if (!empty($validAgencyIds)) {
            $query->whereIn('agence_id', $validAgencyIds);
        } else {
            // Si aucune agence valide, ne rien retourner
            $query->whereRaw('1 = 0');
        }

        // Filtres
        if ($request->has('recherche') && $request->recherche) {
            $recherche = $request->recherche;
            $query->where(function($q) use ($recherche) {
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
        if ($user && $user->canViewAllAgencies() && $request->has('agence_id') && $request->agence_id) {
            // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
            if (in_array($request->agence_id, $validAgencyIds)) {
                $query->where('agence_id', $request->agence_id);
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
                'nom' => $magasinier->nom,
                'prenom' => $magasinier->prenom,
                'nom_complet' => $magasinier->nom_complet,
                'initials' => $magasinier->initials,
                'email' => $magasinier->email,
                'telephone' => $magasinier->telephone,
                'matricule' => $magasinier->matricule,
                'agence_id' => $magasinier->agence_id,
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
                'agence_id' => 'required|exists:agences,id',
                'statut' => 'nullable|in:actif,inactif,suspendu',
                'role' => 'nullable|in:magasinier,superviseur,chef_magasin',
                'date_affectation' => 'required|date',
                'notes' => 'nullable|string',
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
                'message' => 'Erreur lors de la création du magasinier: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'un magasinier
     */
    public function show($id)
    {
        try {
            $magasinier = Magasinier::with('agence')->findOrFail($id);

            $data = [
                'id' => $magasinier->id,
                'nom' => $magasinier->nom,
                'prenom' => $magasinier->prenom,
                'nom_complet' => $magasinier->nom_complet,
                'initials' => $magasinier->initials,
                'email' => $magasinier->email,
                'telephone' => $magasinier->telephone,
                'matricule' => $magasinier->matricule,
                'agence_id' => $magasinier->agence_id,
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
    public function update(Request $request, $id)
    {
        try {
            $magasinier = Magasinier::findOrFail($id);

            $validated = $request->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => 'required|email|unique:magasiniers,email,' . $id,
                'telephone' => 'nullable|string|max:255',
                'matricule' => 'nullable|string|max:255|unique:magasiniers,matricule,' . $id,
                'agence_id' => 'required|exists:agences,id',
                'statut' => 'nullable|in:actif,inactif,suspendu',
                'role' => 'nullable|in:magasinier,superviseur,chef_magasin',
                'date_affectation' => 'required|date',
                'notes' => 'nullable|string',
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
                'message' => 'Erreur lors de la modification du magasinier: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer un magasinier
     */
    public function destroy($id)
    {
        try {
            $magasinier = Magasinier::findOrFail($id);
            $magasinier->delete();

            return response()->json([
                'success' => true,
                'message' => 'Magasinier supprimé avec succès!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du magasinier: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Suspendre/Activer un magasinier
     */
    public function suspendre($id)
    {
        try {
            $magasinier = Magasinier::findOrFail($id);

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
                'message' => 'Erreur lors de la modification du statut: ' . $e->getMessage(),
            ], 500);
        }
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
            if (!empty($validAgencyIds)) {
                $magasiniersQuery->whereIn('agence_id', $validAgencyIds);
            } else {
                $magasiniersQuery->whereRaw('1 = 0');
            }
            
            $stats = [
                'total_magasiniers' => (clone $magasiniersQuery)->count(),
                'magasiniers_actifs' => (clone $magasiniersQuery)->where('statut', 'actif')->count(),
                'magasiniers_suspendus' => (clone $magasiniersQuery)->where('statut', 'suspendu')->count(),
                'superviseurs' => (clone $magasiniersQuery)->where('role', 'superviseur')->count(),
                'chefs_magasin' => (clone $magasiniersQuery)->where('role', 'chef_magasin')->count(),
                'agences_associees' => (clone $magasiniersQuery)->distinct('agence_id')->count('agence_id'),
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
