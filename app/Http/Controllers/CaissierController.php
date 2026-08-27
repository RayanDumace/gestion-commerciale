<?php

namespace App\Http\Controllers;

use App\Models\Caissier;
use App\Models\Agence;
use App\Http\Requests\CaissierRequest;
use Illuminate\Http\Request;

class CaissierController extends Controller
{
    /**
     * Afficher la liste des caissiers
     */
    public function index(Request $request)
    {
        $query = Caissier::with('agence')
            ->filterByAgency(); // Filtre automatique par agence selon le rôle
        
        // Exclure les caissiers des agences en construction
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

        $caissiers = $query->orderBy('created_at', 'desc')->get();

        // Formater les données pour le frontend
        $caissiers = $caissiers->map(function ($caissier) {
            return [
                'id' => $caissier->id,
                'nom' => $caissier->nom,
                'prenom' => $caissier->prenom,
                'nom_complet' => $caissier->nom_complet,
                'initials' => $caissier->initials,
                'email' => $caissier->email,
                'telephone' => $caissier->telephone,
                'matricule' => $caissier->matricule,
                'agence_id' => $caissier->agence_id,
                'agence' => $caissier->agence ? $caissier->agence->libelle : 'N/A',
                'statut' => $caissier->statut,
                'role' => $caissier->role,
                'limite' => number_format((float)$caissier->limite_journaliere, 0, ',', ' ') . ' FCFA',
                'limite_journaliere' => $caissier->limite_journaliere,
                'date_affectation' => $caissier->date_affectation ? $caissier->date_affectation->format('Y-m-d') : '',
                'date_affectation_formatee' => $caissier->date_affectation ? $caissier->date_affectation->format('d/m/Y') : '',
                'notes' => $caissier->notes,
            ];
        });

        if ($request->wantsJson()) {
            return response()->json($caissiers);
        }

        return view('caissiers.index', compact('caissiers'));
    }

    /**
     * Créer un nouveau caissier
     */
    public function store(CaissierRequest $request)
    {
        try {
            $caissier = Caissier::create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Caissier créé avec succès!',
                'caissier' => $caissier->load('agence'),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du caissier: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'un caissier
     */
    public function show($id)
    {
        try {
            $caissier = Caissier::with('agence')->findOrFail($id);

            $data = [
                'id' => $caissier->id,
                'nom' => $caissier->nom,
                'prenom' => $caissier->prenom,
                'nom_complet' => $caissier->nom_complet,
                'initials' => $caissier->initials,
                'email' => $caissier->email,
                'telephone' => $caissier->telephone,
                'matricule' => $caissier->matricule,
                'agence_id' => $caissier->agence_id,
                'agence' => $caissier->agence ? $caissier->agence->libelle : 'N/A',
                'statut' => $caissier->statut,
                'role' => $caissier->role,
                'limite_journaliere' => $caissier->limite_journaliere,
                'date_affectation' => $caissier->date_affectation ? $caissier->date_affectation->format('Y-m-d') : '',
                'notes' => $caissier->notes,
                'created_at' => $caissier->created_at->format('d/m/Y H:i'),
                'updated_at' => $caissier->updated_at->format('d/m/Y H:i'),
            ];

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return view('caissiers.show', compact('caissier'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Caissier non trouvé',
            ], 404);
        }
    }

    /**
     * Mettre à jour un caissier
     */
    public function update(CaissierRequest $request, $id)
    {
        try {
            $caissier = Caissier::findOrFail($id);
            $caissier->update($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Caissier modifié avec succès!',
                'caissier' => $caissier->load('agence'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du caissier: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer un caissier
     */
    public function destroy($id)
    {
        try {
            $caissier = Caissier::findOrFail($id);
            $caissier->delete();

            return response()->json([
                'success' => true,
                'message' => 'Caissier supprimé avec succès!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du caissier: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Suspendre/Activer un caissier
     */
    public function suspendre($id)
    {
        try {
            $caissier = Caissier::findOrFail($id);

            // Alterner entre suspendu et actif
            $nouveauStatut = $caissier->statut === 'suspendu' ? 'actif' : 'suspendu';
            $caissier->update(['statut' => $nouveauStatut]);

            return response()->json([
                'success' => true,
                'message' => $nouveauStatut === 'suspendu'
                    ? 'Caissier suspendu avec succès!'
                    : 'Caissier réactivé avec succès!',
                'caissier' => $caissier,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du statut: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques des caissiers
     */
    public function statistiques()
    {
        try {
            // Exclure les caissiers des agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            $caissiersQuery = Caissier::query();
            if (!empty($validAgencyIds)) {
                $caissiersQuery->whereIn('agence_id', $validAgencyIds);
            } else {
                $caissiersQuery->whereRaw('1 = 0');
            }
            
            $stats = [
                'total_caissiers' => (clone $caissiersQuery)->count(),
                'caissiers_actifs' => (clone $caissiersQuery)->where('statut', 'actif')->count(),
                'ordonnateurs' => 0, // À implémenter si nécessaire
                'caisses_associees' => (clone $caissiersQuery)->distinct('agence_id')->count('agence_id'),
                'caissiers_suspendus' => (clone $caissiersQuery)->where('statut', 'suspendu')->count(),
                'superviseurs' => (clone $caissiersQuery)->where('role', 'superviseur')->count(),
                'chefs_caisse' => (clone $caissiersQuery)->where('role', 'chef_caisse')->count(),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des statistiques',
            ], 500);
        }
    }

    /**
     * Obtenir la liste des agences pour les sélecteurs
     * Récupère uniquement les agences dont le type_agence est 'agence'
     */
    public function agences(Request $request)
    {
        try {
            // Exclure les agences en construction selon les paramètres société
            $query = Agence::query()->excludeConstruction();

            // Filtres
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('identifiant', 'like', "%{$search}%")
                        ->orWhere('libelle', 'like', "%{$search}%")
                        ->orWhere('ville', 'like', "%{$search}%")
                        ->orWhere('responsable', 'like', "%{$search}%");
                });
            }

            if ($request->filled('type')) {
                $query->where('type_agence', $request->type);
            } elseif ($request->get('tous_types') == '1') {
                // Si tous_types=1 : charger tous les types sans filtre
            } else {
                // Par défaut : seulement les agences
                $query->where('type_agence', 'agence');
            }

            if ($request->filled('statut')) {
                // Vérifier si l'option est activée dans les paramètres société
                $parametreSociete = \App\Models\ParametreSociete::first();
                $afficherAgencesConstruction = $parametreSociete && $parametreSociete->afficher_agences_construction;
                
                // Si l'option n'est pas activée et que l'utilisateur essaie de filtrer par "en_construction", ignorer ce filtre
                if ($afficherAgencesConstruction || $request->statut !== 'en_construction') {
                    $query->where('statut', $request->statut);
                }
            }

            if ($request->filled('region')) {
                $query->where(function ($q) use ($request) {
                    $q->where('region', 'like', "%{$request->region}%")
                        ->orWhere('ville', 'like', "%{$request->region}%");
                });
            }

            if ($request->filled('ville')) {
                $query->where('ville', 'like', "%{$request->ville}%");
            }

            $agences = $query->get();

            // Enrichir chaque agence avec l'ID de la ville et ajouter l'alias 'nom'
            $agences = $agences->map(function ($agence) {
                // Récupérer l'ID de la ville depuis le nom de la ville
                if ($agence->ville) {
                    $ville = \App\Models\Ville::where('nom', $agence->ville)->first();
                    $agence->ville_id = $ville ? $ville->id : null;
                } else {
                    $agence->ville_id = null;
                }

                // Ajouter l'alias 'nom' pour le frontend
                $agence->nom = $agence->libelle;

                return $agence;
            });

            return response()->json($agences);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des agences',
            ], 500);
        }
    }
}
