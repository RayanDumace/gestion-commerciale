<?php

namespace App\Http\Controllers;

use App\Http\Requests\CaisseRequest;
use App\Models\Agence;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Services\CaisseAccessService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;

class CaisseController extends Controller
{
    private function resolveCaisse(mixed $identifiant): ?Caisse
    {
        return UuidForeignKeyResolver::findModel(Caisse::class, $identifiant);
    }

    /**
     * Afficher la liste des caisses
     */
    public function index(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        $query = Caisse::with(['agence', 'caissier', 'caissiers'])
            ->filterByAgency();

        $validAgencyIds = Agence::getValidAgencyIds();
        if (! empty($validAgencyIds)) {
            $query->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            $query->whereRaw('1 = 0');
        }

        $user = $request->user() ?? auth()->user();
        $access = app(CaisseAccessService::class);
        if ($access->isRestricted($user)) {
            $access->applyAssignedCaisseScope($query, $user);
        }

        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where('nom_caisse', 'like', "%{$recherche}%");
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('agence_id')) {
            $agenceId = (int) $request->agence_id;
            if (in_array($agenceId, array_map('intval', $validAgencyIds), true)) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            }
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $caisses = $query->orderBy('created_at', 'desc')->get()->map(function (Caisse $caisse) {
            $encaissements = $caisse->mouvements()
                ->whereIn('type_mouvement', ['encaissement', 'entree'])
                ->where('statut', 'valide')
                ->sum('montant');

            $decaissements = $caisse->mouvements()
                ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
                ->where('statut', 'valide')
                ->sum('montant');

            $transfertsRecus = \App\Models\MouvementCaisse::where('caisse_destination_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id))
                ->where('type_mouvement', 'transfert')
                ->where('statut', 'valide')
                ->sum('montant');

            $transfertsEmis = $caisse->mouvements()
                ->where('type_mouvement', 'transfert')
                ->where('statut', 'valide')
                ->sum('montant');

            $soldeMouvements = $encaissements - $decaissements + $transfertsRecus - $transfertsEmis;
            $caissiers = $caisse->caissiers->map(fn (Caissier $caissier) => [
                'id' => $caissier->id,
                'nom' => $caissier->nom_complet,
                'is_principale' => (bool) ($caissier->pivot?->is_principale),
            ])->values();

            return [
                'id' => $caisse->id,
                'nom' => $caisse->nom_caisse,
                'description' => $caisse->description,
                'agence_id' => $caisse->agence_id, 'agence_uuid' => $caisse->agence_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id),
                'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                'caissier_id' => $caisse->caissier_id, 'caissier_uuid' => $caisse->caissier_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caisse->caissier_id),
                'caissier' => $caissiers->pluck('nom')->implode(', ') ?: ($caisse->caissier ? $caisse->caissier->nom_complet : 'Non assigné'),
                'caissier_ids' => $caissiers->pluck('id')->values()->all(),
                'caissiers' => $caissiers->all(),
                'type' => $caisse->type,
                'statut' => $caisse->statut,
                'solde' => number_format((float) $caisse->solde_actuel, 0, ',', ' ').' FCFA',
                'solde_actuel' => $caisse->solde_actuel,
                'solde_initial' => $caisse->solde_initial,
                'solde_initial_formate' => number_format((float) $caisse->solde_initial, 0, ',', ' ').' FCFA',
                'solde_mouvements' => $soldeMouvements,
                'solde_mouvements_formate' => number_format((float) $soldeMouvements, 0, ',', ' ').' FCFA',
                'limite' => $caisse->limite_journaliere !== null ? number_format((float) $caisse->limite_journaliere, 0, ',', ' ').' FCFA' : 'Aucune limite',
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
            $user = $request->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if ($access->isRestricted($user)) {
                return response()->json(['success' => false, 'message' => 'Action non autorisée.'], 403);
            }

            $data = $request->validated();
            [$caissierIds, $legacyCaissierId] = $this->extraireCaissiers($data);

            if (! isset($data['solde_initial']) && isset($data['solde_actuel'])) {
                $data['solde_initial'] = $data['solde_actuel'];
            }

            if (isset($data['solde_initial']) && ! isset($data['solde_actuel'])) {
                $data['solde_actuel'] = $data['solde_initial'];
            } elseif (isset($data['solde_initial']) && isset($data['solde_actuel'])) {
                $data['solde_actuel'] = $data['solde_initial'];
            }

            $data['caissier_id'] = $legacyCaissierId;
            $caisse = Caisse::create($data);
            $this->syncCaissiers($caisse, $caissierIds);

            return response()->json([
                'success' => true,
                'message' => 'Caisse créée avec succès!',
                'caisse' => $caisse->load(['agence', 'caissier', 'caissiers']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de la caisse: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'une caisse
     */
    public function show($id)
    {
        try {
            $caisse = $this->resolveCaisse($id);

            if ($caisse === null) {
                return response()->json(['success' => false, 'message' => 'Caisse non trouvée'], 404);
            }

            $caisse->load(['agence', 'caissier', 'caissiers', 'mouvements' => function ($query) {
                $query->orderBy('date_operation', 'desc')->limit(10);
            }]);

            $user = request()->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if (! $access->canAccessCaisse($user, $caisse->id)) {
                return response()->json(['success' => false, 'message' => 'Accès non autorisé à cette caisse.'], 403);
            }

            $caissiers = $caisse->caissiers->map(fn (Caissier $caissier) => [
                'id' => $caissier->id,
                'nom' => $caissier->nom_complet,
                'is_principale' => (bool) ($caissier->pivot?->is_principale),
            ])->values();

            $data = [
                'id' => $caisse->id,
                'nom' => $caisse->nom_caisse,
                'nom_caisse' => $caisse->nom_caisse,
                'description' => $caisse->description,
                'agence_id' => $caisse->agence_id, 'agence_uuid' => $caisse->agence_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id),
                'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                'caissier_id' => $caisse->caissier_id, 'caissier_uuid' => $caisse->caissier_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caisse->caissier_id),
                'caissier' => $caissiers->pluck('nom')->implode(', ') ?: ($caisse->caissier ? $caisse->caissier->nom_complet : 'Non assigné'),
                'caissier_ids' => $caissiers->pluck('id')->values()->all(),
                'caissiers' => $caissiers->all(),
                'type' => $caisse->type,
                'statut' => $caisse->statut,
                'solde' => number_format((float) $caisse->solde_actuel, 0, ',', ' ').' FCFA',
                'solde_initial' => $caisse->solde_initial,
                'solde_initial_formate' => number_format((float) $caisse->solde_initial, 0, ',', ' ').' FCFA',
                'solde_actuel' => $caisse->solde_actuel,
                'limite' => $caisse->limite_journaliere !== null ? number_format((float) $caisse->limite_journaliere, 0, ',', ' ').' FCFA' : 'Aucune limite',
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
            $caisse = $this->resolveCaisse($id);

            if ($caisse === null) {
                return response()->json(['success' => false, 'message' => 'Caisse non trouvée'], 404);
            }

            $user = $request->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if (! $access->canAccessCaisse($user, $caisse->id)) {
                return response()->json(['success' => false, 'message' => 'Accès non autorisé à cette caisse.'], 403);
            }
            if ($access->isRestricted($user)) {
                return response()->json(['success' => false, 'message' => 'Action non autorisée.'], 403);
            }

            $data = $request->validated();
            [$caissierIds, $legacyCaissierId] = $this->extraireCaissiers($data);

            $soldeInitialModifie = isset($data['solde_initial']) &&
                                   (float) $data['solde_initial'] !== (float) $caisse->solde_initial;

            unset($data['solde_actuel']);
            $data['caissier_id'] = $legacyCaissierId;
            $caisse->update($data);
            $this->syncCaissiers($caisse, $caissierIds);

            if ($soldeInitialModifie) {
                $caisse->recalculerSoldeActuel();
            }

            return response()->json([
                'success' => true,
                'message' => 'Caisse modifiée avec succès!',
                'caisse' => $caisse->load(['agence', 'caissier', 'caissiers']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification de la caisse: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer une caisse
     */
    public function destroy($id)
    {
        try {
            $caisse = $this->resolveCaisse($id);

            if ($caisse === null) {
                return response()->json(['success' => false, 'message' => 'Caisse non trouvée'], 404);
            }

            $user = request()->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if (! $access->canAccessCaisse($user, $caisse->id)) {
                return response()->json(['success' => false, 'message' => 'Accès non autorisé à cette caisse.'], 403);
            }
            if ($access->isRestricted($user)) {
                return response()->json(['success' => false, 'message' => 'Action non autorisée.'], 403);
            }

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
                'message' => 'Erreur lors de la suppression de la caisse: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques des caisses
     */
    public function statistiques()
    {
        try {
            $validAgencyIds = Agence::getValidAgencyIds();
            $caissesQuery = Caisse::query();
            if (! empty($validAgencyIds)) {
                $caissesQuery->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                $caissesQuery->whereRaw('1 = 0');
            }

            $user = request()->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if ($access->isRestricted($user)) {
                $access->applyAssignedCaisseScope($caissesQuery, $user);
            }

            $stats = [
                'total_caisses' => (clone $caissesQuery)->count(),
                'caisses_actives' => (clone $caissesQuery)->where('statut', 'active')->count(),
                'total_pieces' => 0, // À implémenter si nécessaire
                'valeur_totale' => number_format((clone $caissesQuery)->sum('solde_actuel'), 0, ',', ' ').' FCFA',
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
            $query = Agence::where('type_agence', 'agence')
                ->excludeConstruction();

            $user = request()->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if ($access->isRestricted($user)) {
                $ids = $access->assignedCaisseIds($user);
                if (empty($ids)) {
                    return response()->json([]);
                }
                $agenceIds = Caisse::whereIn('id', $ids)->pluck('agence_uuid')->filter()->unique()->values()->all();
                $query->whereIn('id', $agenceIds);
            }

            $agences = $query->get()->map(function ($agence) {
                if ($agence->ville) {
                    $ville = \App\Models\Ville::where('nom', $agence->ville)->first();
                    $agence->ville_id = $ville ? $ville->id : null;
                } else {
                    $agence->ville_id = null;
                }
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
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            $query = Caissier::where('statut', 'actif');

            $validAgencyIds = Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                $query->whereRaw('1 = 0');
            }

            $user = $request->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if ($access->isRestricted($user)) {
                $caissier = $access->resolveCaissier($user);
                if ($caissier) {
                    $query->where('id', $caissier->id);
                } else {
                    $query->whereRaw('1 = 0');
                }
            } elseif ($request->filled('agence_id')) {
                $agenceId = (int) $request->agence_id;
                if (in_array($agenceId, array_map('intval', $validAgencyIds), true)) {
                    $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
                }
            }

            $caissiers = $query->select(\App\Services\UuidForeignKeyResolver::selectColumns('caissiers', ['id', 'nom', 'prenom', 'agence_id', 'agence_uuid']))
                ->get()
                ->map(function ($caissier) {
                    return [
                        'id' => $caissier->id,
                        'nom' => $caissier->nom_complet,
                        'agence_id' => $caissier->agence_id,
                        'agence_uuid' => $caissier->agence_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caissier->agence_id),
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
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            $query = Caisse::with('agence:id,libelle')
                ->where('statut', 'active')
                ->withSum(['mouvements as total_encaissements' => fn ($mouvements) => $mouvements
                    ->whereIn('type_mouvement', ['encaissement', 'entree'])
                    ->where('statut', 'valide')], 'montant')
                ->withSum(['mouvements as total_decaissements' => fn ($mouvements) => $mouvements
                    ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
                    ->where('statut', 'valide')], 'montant')
                ->withSum(['mouvements as total_transferts_emis' => fn ($mouvements) => $mouvements
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')], 'montant')
                ->withSum(['mouvementsDestination as total_transferts_recus' => fn ($mouvements) => $mouvements
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')], 'montant');

            $validAgencyIds = Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                $query->whereRaw('1 = 0');
            }

            $user = $request->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if ($access->isRestricted($user)) {
                $access->applyAssignedCaisseScope($query, $user);
            } elseif ($user && ! $user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
                } else {
                    $query->whereRaw('1 = 0');
                }
            } elseif ($request->filled('agence_id')) {
                $agenceId = (int) $request->input('agence_id');
                if (in_array($agenceId, array_map('intval', $validAgencyIds), true)) {
                    $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
                }
            }

            $caisses = $query->orderBy('type', 'asc')
                ->orderBy('nom_caisse', 'asc')
                ->get()
                ->map(function ($caisse) {
                    $soldeFinal = (float) $caisse->solde_initial
                        + (float) ($caisse->total_encaissements ?? 0)
                        - (float) ($caisse->total_decaissements ?? 0)
                        + (float) ($caisse->total_transferts_recus ?? 0)
                        - (float) ($caisse->total_transferts_emis ?? 0);

                    return [
                        'id' => $caisse->id,
                        'nom' => $caisse->nom_caisse,
                        'nom_caisse' => $caisse->nom_caisse,
                        'type' => $caisse->type,
                        'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                        'agence_id' => $caisse->agence_id, 'agence_uuid' => $caisse->agence_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id),
                        'solde_actuel' => $caisse->solde_actuel,
                        'solde_final' => $soldeFinal,
                        'solde_final_formatted' => number_format($soldeFinal, 0, ',', ' ').' FCFA',
                        'libelle_complet' => $caisse->nom_caisse.' ('.ucfirst($caisse->type).')',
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
            $caisse = $this->resolveCaisse($id);

            if ($caisse === null) {
                return response()->json(['success' => false, 'message' => 'Caisse non trouvée'], 404);
            }

            $user = $request->user() ?? auth()->user();
            $access = app(CaisseAccessService::class);
            if (! $access->canAccessCaisse($user, $caisse->id)) {
                return response()->json(['success' => false, 'message' => 'Accès non autorisé à cette caisse.'], 403);
            }

            // Récupérer tous les mouvements validés, triés par date (du plus ancien au plus récent)
            $mouvements = $caisse->mouvements()
                ->where('statut', 'valide')
                ->orderBy('date_operation', 'asc')
                ->orderBy('id', 'asc')
                ->with(['caissier', 'caisseDestination'])
                ->get();

            // Calculer le solde cumulé pour chaque mouvement
            $soldeCumule = (float) $caisse->solde_initial;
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
                    'montant_formate' => number_format((float) $mouvement->montant, 0, ',', ' ').' FCFA',
                    'impact' => $impact,
                    'impact_formate' => ($impact >= 0 ? '+' : '').number_format($impact, 0, ',', ' ').' FCFA',
                    'solde_cumule' => $soldeCumule,
                    'solde_cumule_formate' => number_format($soldeCumule, 0, ',', ' ').' FCFA',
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
                'caisse_id' => $caisse->id, 'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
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
                'message' => 'Erreur lors du chargement de l\'historique: '.$e->getMessage(),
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

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<int, int>, 1: int|null}
     */
    private function extraireCaissiers(array &$data): array
    {
        $ids = [];
        if (array_key_exists('caissier_ids', $data)) {
            $ids = collect($data['caissier_ids'] ?? [])
                ->filter(fn ($id) => $id !== null && $id !== '')
                ->map(fn ($id) => UuidForeignKeyResolver::idForUuid('caissiers', $id))
                ->filter(fn ($id) => $id !== null)
                ->unique()
                ->values()
                ->all();
        } elseif (array_key_exists('caissier_id', $data) && $data['caissier_id']) {
            $ids = [UuidForeignKeyResolver::idForUuid('caissiers', $data['caissier_id'])];
        }

        unset($data['caissier_ids']);

        $legacy = $data['caissier_id'] ?? null;
        $legacy = $legacy !== null && $legacy !== '' ? UuidForeignKeyResolver::idForUuid('caissiers', $legacy) : null;
        if ($legacy !== null && ! in_array($legacy, $ids, true)) {
            $ids[] = $legacy;
        }
        if ($legacy === null && count($ids) === 1) {
            $legacy = $ids[0];
        }

        return [$ids, $legacy];
    }

    /**
     * @param  array<int, mixed>  $caissierIds
     */
    private function syncCaissiers(Caisse $caisse, array $caissierIds): void
    {
        $sync = [];
        foreach ($caissierIds as $caissierId) {
            $uuid = UuidForeignKeyResolver::pivotValue('caissier_caisse', 'caissier_uuid', 'caissiers', $caissierId);
            $caissier = UuidForeignKeyResolver::findModel(Caissier::class, $caissierId);
            $current = $uuid !== null && $caissier
                ? $caisse->caissiers()->where('caissiers.uuid', $caissier->uuid)->first()
                : null;

            $sync[$uuid ?? $caissierId] = UuidForeignKeyResolver::pivotAttributes('caissier_caisse', [
                'caisse_id' => $caisse->id,
                'caisse_uuid' => UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
                'caissier_id' => $caissier?->id,
                'caissier_uuid' => $caissier?->uuid,
                'is_principale' => (bool) ($current?->pivot?->is_principale),
            ]);
        }
        $caisse->caissiers()->sync($sync);

        // Si la colonne legacy pointe vers un caissier non attribué, la vider.
        $legacyIds = array_map(fn (mixed $id): int => (int) UuidForeignKeyResolver::idForUuid('caissiers', $id), $caissierIds);
        if ($caisse->caissier_id && ! in_array((int) $caisse->caissier_id, $legacyIds, true)) {
            $caisse->caissier_id = null;
            $caisse->saveQuietly();
        }
    }
}
