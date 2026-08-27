<?php

namespace App\Http\Controllers;

use App\Models\Caisse;
use App\Models\Agence;
use App\Models\Caissier;
use App\Http\Requests\CaisseRequest;
use Illuminate\Http\Request;

class CaisseController extends Controller
{
    /**
     * Afficher la liste des caisses
     */
    public function index(Request $request)
    {
        $query = Caisse::with(['agence', 'caissier'])
            ->filterByAgency(); // Filtre automatique par agence selon le rôle
        
        // Exclure les caisses des agences en construction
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
            $query->where('nom_caisse', 'like', "%{$recherche}%");
        }

        if ($request->has('statut') && $request->statut) {
            $query->where('statut', $request->statut);
        }

        // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
        if ($request->filled('agence_id')) {
            // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
            if (in_array((int) $request->agence_id, array_map('intval', $validAgencyIds), true)) {
                $query->where('agence_id', (int) $request->agence_id);
            }
        }

        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        $caisses = $query->orderBy('created_at', 'desc')->get();

        // Formater les données pour le frontend
        $caisses = $caisses->map(function ($caisse) {
            // Calculer le solde des mouvements (encaissements - décaissements validés)
            $encaissements = $caisse->mouvements()
                ->whereIn('type_mouvement', ['encaissement', 'entree'])
                ->where('statut', 'valide')
                ->sum('montant');
            
            $decaissements = $caisse->mouvements()
                ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
                ->where('statut', 'valide')
                ->sum('montant');
            
            // Ajouter les transferts reçus
            $transfertsRecus = \App\Models\MouvementCaisse::where('caisse_destination_id', $caisse->id)
                ->where('type_mouvement', 'transfert')
                ->where('statut', 'valide')
                ->sum('montant');
            
            // Soustraire les transferts émis
            $transfertsEmis = $caisse->mouvements()
                ->where('type_mouvement', 'transfert')
                ->where('statut', 'valide')
                ->sum('montant');
            
            $soldeMouvements = $encaissements - $decaissements + $transfertsRecus - $transfertsEmis;
            
            return [
                'id' => $caisse->id,
                'nom' => $caisse->nom_caisse,
                'description' => $caisse->description,
                'agence_id' => $caisse->agence_id,
                'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                'caissier_id' => $caisse->caissier_id,
                'caissier' => $caisse->caissier ? $caisse->caissier->nom_complet : 'Non assigné',
                'type' => $caisse->type,
                'statut' => $caisse->statut,
                'solde' => number_format((float)$caisse->solde_actuel, 0, ',', ' ') . ' FCFA',
                'solde_actuel' => $caisse->solde_actuel,
                'solde_initial' => $caisse->solde_initial,
                'solde_initial_formate' => number_format((float)$caisse->solde_initial, 0, ',', ' ') . ' FCFA',
                'solde_mouvements' => $soldeMouvements,
                'solde_mouvements_formate' => number_format((float)$soldeMouvements, 0, ',', ' ') . ' FCFA',
                'limite' => $caisse->limite_journaliere !== null ? number_format((float)$caisse->limite_journaliere, 0, ',', ' ') . ' FCFA' : 'Aucune limite',
                'limite_journaliere' => $caisse->limite_journaliere,
                'created_at' => $caisse->created_at->format('d/m/Y'),
            ];
        });

        if ($request->wantsJson()) {
            return response()->json($caisses);
        }

        return view('caisses.index', compact('caisses'));
    }

    /**
     * Créer une nouvelle caisse
     */
    public function store(CaisseRequest $request)
    {
        try {
            $data = $request->validated();

            // Si le solde initial n'est pas fourni, utiliser le solde actuel
            if (!isset($data['solde_initial']) && isset($data['solde_actuel'])) {
                $data['solde_initial'] = $data['solde_actuel'];
            }

            // S'assurer que solde_actuel = solde_initial au départ
            if (isset($data['solde_initial']) && !isset($data['solde_actuel'])) {
                $data['solde_actuel'] = $data['solde_initial'];
            } elseif (isset($data['solde_initial']) && isset($data['solde_actuel'])) {
                // Si les deux sont fournis, utiliser solde_initial comme base
                $data['solde_actuel'] = $data['solde_initial'];
            }

            $caisse = Caisse::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Caisse créée avec succès!',
                'caisse' => $caisse->load(['agence', 'caissier']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de la caisse: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'une caisse
     */
    public function show($id)
    {
        try {
            $caisse = Caisse::with(['agence', 'caissier', 'mouvements' => function($query) {
                $query->orderBy('date_operation', 'desc')->limit(10);
            }])->findOrFail($id);

            $data = [
                'id' => $caisse->id,
                'nom' => $caisse->nom_caisse,
                'nom_caisse' => $caisse->nom_caisse,
                'description' => $caisse->description,
                'agence_id' => $caisse->agence_id,
                'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                'caissier_id' => $caisse->caissier_id,
                'caissier' => $caisse->caissier ? $caisse->caissier->nom_complet : 'Non assigné',
                'type' => $caisse->type,
                'statut' => $caisse->statut,
                'solde' => number_format((float)$caisse->solde_actuel, 0, ',', ' ') . ' FCFA',
                'solde_initial' => $caisse->solde_initial,
                'solde_initial_formate' => number_format((float)$caisse->solde_initial, 0, ',', ' ') . ' FCFA',
                'solde_actuel' => $caisse->solde_actuel,
                'limite' => $caisse->limite_journaliere !== null ? number_format((float)$caisse->limite_journaliere, 0, ',', ' ') . ' FCFA' : 'Aucune limite',
                'limite_journaliere' => $caisse->limite_journaliere,
                'total_entrees' => $caisse->total_entrees,
                'total_sorties' => $caisse->total_sorties,
                'mouvements_recents' => $caisse->mouvements,
                'created_at' => $caisse->created_at->format('d/m/Y H:i'),
                'updated_at' => $caisse->updated_at->format('d/m/Y H:i'),
            ];

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return view('caisses.show', compact('caisse'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Caisse non trouvée',
            ], 404);
        }
    }

    /**
     * Mettre à jour une caisse
     */
    public function update(CaisseRequest $request, $id)
    {
        try {
            $caisse = Caisse::findOrFail($id);
            $data = $request->validated();
            
            // Si le solde_initial est modifié, recalculer le solde_actuel
            $soldeInitialModifie = isset($data['solde_initial']) && 
                                   (float)$data['solde_initial'] !== (float)$caisse->solde_initial;
            
            // Ne pas permettre la modification directe du solde_actuel
            // Il doit toujours être calculé à partir de solde_initial + mouvements
            unset($data['solde_actuel']);
            
            $caisse->update($data);
            
            // Si le solde initial a été modifié, recalculer le solde actuel
            if ($soldeInitialModifie) {
                $caisse->recalculerSoldeActuel();
            }

            return response()->json([
                'success' => true,
                'message' => 'Caisse modifiée avec succès!',
                'caisse' => $caisse->load(['agence', 'caissier']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification de la caisse: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer une caisse
     */
    public function destroy($id)
    {
        try {
            $caisse = Caisse::findOrFail($id);

            // Vérifier si la caisse a des mouvements
            if ($caisse->mouvements()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer une caisse avec des mouvements enregistrés.',
                ], 400);
            }

            $caisse->delete();

            return response()->json([
                'success' => true,
                'message' => 'Caisse supprimée avec succès!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression de la caisse: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques des caisses
     */
    public function statistiques()
    {
        try {
            // Exclure les caisses des agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            $caissesQuery = Caisse::query();
            if (!empty($validAgencyIds)) {
                $caissesQuery->whereIn('agence_id', $validAgencyIds);
            } else {
                $caissesQuery->whereRaw('1 = 0');
            }
            
            $stats = [
                'total_caisses' => (clone $caissesQuery)->count(),
                'caisses_actives' => (clone $caissesQuery)->where('statut', 'active')->count(),
                'total_pieces' => 0, // À implémenter si nécessaire
                'valeur_totale' => number_format((clone $caissesQuery)->sum('solde_actuel'), 0, ',', ' ') . ' FCFA',
                'caisses_principales' => (clone $caissesQuery)->where('type', 'principale')->count(),
                'caisses_secondaires' => (clone $caissesQuery)->where('type', 'secondaire')->count(),
                'caisses_mobiles' => (clone $caissesQuery)->where('type', 'mobile')->count(),
                'total_solde' => (clone $caissesQuery)->sum('solde_actuel'),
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
     */
    public function agences()
    {
        try {
            // Exclure les agences en construction selon les paramètres société
            $query = Agence::where('type_agence', 'agence')
                ->excludeConstruction();
            
            $agences = $query->get();

            // Enrichir chaque agence avec l'ID de la ville et ajouter l'alias 'nom'
            $agences = $agences->map(function ($agence) {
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

    /**
     * Obtenir la liste des caissiers pour les sélecteurs
     * Peut être filtré par agence_id
     */
    public function caissiers(Request $request)
    {
        try {
            $query = Caissier::where('statut', 'actif');
            
            // Exclure les caissiers des agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            if (!empty($validAgencyIds)) {
                $query->whereIn('agence_id', $validAgencyIds);
            } else {
                $query->whereRaw('1 = 0');
            }

            // Filtrer par agence si le paramètre est fourni
            if ($request->has('agence_id') && $request->agence_id) {
                // Vérifier que l'agence n'est pas en construction
                if (in_array($request->agence_id, $validAgencyIds)) {
                    $query->where('agence_id', $request->agence_id);
                }
            }

            $caissiers = $query->select('id', 'nom', 'prenom', 'agence_id')
                ->get()
                ->map(function($caissier) {
                    return [
                        'id' => $caissier->id,
                        'nom' => $caissier->nom_complet,
                        'agence_id' => $caissier->agence_id
                    ];
                });
            return response()->json($caissiers);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des caissiers',
            ], 500);
        }
    }

    /**
     * Obtenir la liste des caisses actives pour les sélecteurs
     * Utilisé pour le formulaire de paiement de créances
     */
    public function caissesActives(Request $request)
    {
        try {
            $query = Caisse::with('agence')->where('statut', 'active');
            
            // Exclure les caisses des agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            if (!empty($validAgencyIds)) {
                $query->whereIn('agence_id', $validAgencyIds);
            } else {
                $query->whereRaw('1 = 0');
            }
            
            // Filtre automatique par agence selon le rôle
            $user = auth()->user();
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    $query->where('agence_id', $agenceId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            } elseif ($request->has('agence_id') && $request->agence_id) {
                // Filtrer par agence si le paramètre est fourni (pour les super admins)
                // Vérifier que l'agence n'est pas en construction
                if (in_array($request->agence_id, $validAgencyIds)) {
                    $query->where('agence_id', $request->agence_id);
                }
            }

            $caisses = $query->orderBy('type', 'asc')
                ->orderBy('nom_caisse', 'asc')
                ->get()
                ->map(function($caisse) {
                    // Calculer le solde final (solde calculé actuel)
                    $soldeFinal = (float)$caisse->solde_calcule;
                    
                    return [
                        'id' => $caisse->id,
                        'nom' => $caisse->nom_caisse,
                        'nom_caisse' => $caisse->nom_caisse,
                        'type' => $caisse->type,
                        'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                        'agence_id' => $caisse->agence_id,
                        'solde_actuel' => $caisse->solde_actuel,
                        'solde_final' => $soldeFinal,
                        'solde_final_formatted' => number_format($soldeFinal, 0, ',', ' ') . ' FCFA',
                        'libelle_complet' => $caisse->nom_caisse . ' (' . ucfirst($caisse->type) . ')',
                    ];
                });

            return response()->json($caisses);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des caisses',
            ], 500);
        }
    }

    /**
     * Obtenir l'historique complet des mouvements d'une caisse avec solde cumulé
     */
    public function historiqueMouvements($id, Request $request)
    {
        try {
            $caisse = Caisse::findOrFail($id);
            
            // Récupérer tous les mouvements validés, triés par date (du plus ancien au plus récent)
            $mouvements = $caisse->mouvements()
                ->where('statut', 'valide')
                ->orderBy('date_operation', 'asc')
                ->orderBy('id', 'asc')
                ->with(['caissier', 'caisseDestination'])
                ->get();

            // Calculer le solde cumulé pour chaque mouvement
            $soldeCumule = (float)$caisse->solde_initial;
            $historique = $mouvements->map(function ($mouvement) use (&$soldeCumule) {
                // Calculer l'impact sur le solde
                $impact = 0;
                if (in_array($mouvement->type_mouvement, ['entree', 'encaissement'])) {
                    $impact = $mouvement->montant;
                    $soldeCumule += $mouvement->montant;
                } elseif (in_array($mouvement->type_mouvement, ['sortie', 'decaissement', 'avance'])) {
                    $impact = -$mouvement->montant;
                    $soldeCumule -= $mouvement->montant;
                } elseif ($mouvement->type_mouvement === 'transfert') {
                    // Pour un transfert, on débite la caisse source
                    $impact = -$mouvement->montant;
                    $soldeCumule -= $mouvement->montant;
                }

                return [
                    'id' => $mouvement->id,
                    'reference' => $mouvement->reference,
                    'type_mouvement' => $mouvement->type_mouvement,
                    'type_libelle' => $this->getTypeMouvementLibelle($mouvement->type_mouvement),
                    'montant' => $mouvement->montant,
                    'montant_formate' => number_format((float)$mouvement->montant, 0, ',', ' ') . ' FCFA',
                    'impact' => $impact,
                    'impact_formate' => ($impact >= 0 ? '+' : '') . number_format($impact, 0, ',', ' ') . ' FCFA',
                    'solde_cumule' => $soldeCumule,
                    'solde_cumule_formate' => number_format($soldeCumule, 0, ',', ' ') . ' FCFA',
                    'description' => $mouvement->description,
                    'motif' => $mouvement->motif,
                    'caissier' => $mouvement->caissier ? $mouvement->caissier->nom_complet : 'N/A',
                    'date_operation' => $mouvement->date_operation->format('d/m/Y H:i'),
                    'date_operation_iso' => $mouvement->date_operation->format('Y-m-d H:i:s'),
                    'caisse_destination' => $mouvement->caisseDestination ? $mouvement->caisseDestination->nom_caisse : null,
                    'statut' => $mouvement->statut,
                ];
            });

            return response()->json([
                'success' => true,
                'caisse_id' => $caisse->id,
                'caisse_nom' => $caisse->nom_caisse,
                'solde_initial' => $caisse->solde_initial,
                'solde_actuel' => $caisse->solde_actuel,
                'total_entrees' => $caisse->total_entrees,
                'total_sorties' => $caisse->total_sorties,
                'nombre_mouvements' => $historique->count(),
                'historique' => $historique->values(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement de l\'historique: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir le libellé d'un type de mouvement
     */
    private function getTypeMouvementLibelle($type)
    {
        $libelles = [
            'entree' => 'Entrée',
            'sortie' => 'Sortie',
            'transfert' => 'Transfert',
            'encaissement' => 'Encaissement',
            'decaissement' => 'Décaissement',
            'avance' => 'Avance',
        ];

        return $libelles[$type] ?? ucfirst($type);
    }

}
