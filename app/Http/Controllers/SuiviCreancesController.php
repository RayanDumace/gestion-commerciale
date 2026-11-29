<?php

namespace App\Http\Controllers;

use App\Models\AlerteCreance;
use App\Models\Client;
use App\Models\FactureVenteDirect;
use App\Models\ModePaiement;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use App\Models\SuiviCreance;
use App\Models\Vendeur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SuiviCreancesController extends Controller
{
    /**
     * Afficher le tableau de bord des créances
     */
    public function tableauBord(): JsonResponse
    {
        try {
            // Statistiques générales
            $stats = [
                'total_creances' => SuiviCreance::count(),
                'creances_actives' => SuiviCreance::actives()->count(),
                'creances_en_retard' => SuiviCreance::enRetard()->count(),
                'creances_soldees' => SuiviCreance::soldees()->count(),
                'montant_total_restant' => SuiviCreance::sum('montant_restant'),
                'pourcentage_moyen_paye' => SuiviCreance::avg('pourcentage_paye'),
            ];

            // Créances récentes
            $creancesRecentes = SuiviCreance::with(['facture', 'client'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            // Alertes en attente
            $alertesEnAttente = AlerteCreance::with('creance')
                ->where('statut_alerte', 'envoyee')
                ->orderBy('date_alerte', 'desc')
                ->limit(5)
                ->get();

            return response()->json([
                'success' => true,
                'stats' => $stats,
                'creances_recentes' => $creancesRecentes,
                'alertes_en_attente' => $alertesEnAttente,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement du tableau de bord',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Créer une nouvelle créance manuellement
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        if ($request->filled('caisse_uuid') && ! $request->filled('caisse_id')) {
            $request->merge(['caisse_id' => \App\Services\UuidForeignKeyResolver::value($request, 'caisse', 'caisses')]);
        }
        try {
            $request->validate([
                'client_id' => 'required_without:client_uuid|nullable|exists:clients,id',

                'client_uuid' => 'required_without:client_id|nullable|exists:clients,uuid',
                'vendeur_id' => 'required_without:vendeur_uuid|nullable|exists:vendeurs,id',

                'vendeur_uuid' => 'required_without:vendeur_id|nullable|exists:vendeurs,uuid',
                'mode_paiement_id' => 'required_without:mode_paiement_uuid|nullable|exists:mode_paiements,id',

                'mode_paiement_uuid' => 'required_without:mode_paiement_id|nullable|exists:mode_paiements,uuid',
                'montant_initial' => 'required|numeric|min:0.01',
                'montant_restant' => 'required|numeric|min:0',
                'date_echeance' => 'required|date',
                'date_facture' => 'required|date',
                'acompte_initial' => 'nullable|numeric|min:0',
                'statut_suivi' => 'nullable|in:actif,en_retard,recouvrement,solde',
                'date_dernier_paiement' => 'nullable|date',
                'commentaires_suivi' => 'nullable|string|max:1000',
                'agence_id' => 'nullable|exists:agences,id',

                'agence_uuid' => 'nullable|exists:agences,uuid',
                'commercial_id' => 'nullable|exists:commerciaux,id',

                'commercial_uuid' => 'nullable|exists:commerciaux,uuid',
                'numero_facture' => 'nullable|string|max:255',
                'code_facture' => 'nullable|string|max:255',
                'caisse_id' => 'nullable|exists:caisses,id',

                'caisse_uuid' => 'nullable|exists:caisses,uuid',
            ]);

            // Caisse obligatoire si acompte > 0 (pour enregistrer en mouvements de caisse)
            $acompte = (float) ($request->acompte_initial ?? 0);
            if ($acompte > 0 && ! $request->caisse_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Veuillez sélectionner une caisse pour enregistrer l\'acompte en mouvements de caisse',
                    'errors' => ['caisse_id' => 'La caisse est obligatoire lorsque un acompte est saisi'],
                ], 422);
            }

            // Vérifier que montant_restant <= montant_initial
            if ($request->montant_restant > $request->montant_initial) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le montant restant ne peut pas être supérieur au montant initial',
                    'errors' => ['montant_restant' => 'Le montant restant ne peut pas être supérieur au montant initial'],
                ], 400);
            }

            // À la création, sans paiement enregistré le reste doit être montant_initial - acompte
            $acompte = (float) ($request->acompte_initial ?? 0);
            $attenduRestant = max(0, (float) $request->montant_initial - $acompte);
            $montantRestantCreance = (float) $request->montant_restant;
            if ($attenduRestant > 2 && $montantRestantCreance < 2) {
                $montantRestantCreance = $attenduRestant;
            }

            DB::beginTransaction();

            // Récupérer l'agence par défaut si non fournie
            $agenceId = $request->agence_id;
            if (! $agenceId) {
                $user = Auth::user();
                $agenceId = $user ? $user->agence_id : null;
                if (! $agenceId) {
                    $agenceId = \App\Models\Agence::first()?->id;
                }
            }

            // Trouver ou créer la facture
            $facture = null;
            if ($request->code_facture) {
                $facture = FactureVenteDirect::where('code_facture', $request->code_facture)->first();
            }

            if (! $facture) {
                // Récupérer le client pour obtenir son nom
                $client = Client::find($request->client_id);
                $nomClient = $client ? $client->nom : 'Non spécifié';

                // Récupérer le vendeur pour obtenir son nom
                $vendeur = Vendeur::find($request->vendeur_id);
                $nomVendeur = $vendeur ? trim($vendeur->nom.' '.($vendeur->prenom ?? '')) : 'Non spécifié';

                // Récupérer le mode de paiement pour obtenir son libellé
                $modePaiement = ModePaiement::find($request->mode_paiement_id);
                $libelleModePaiement = $modePaiement ? $modePaiement->libelle : 'Non spécifié';

                // Créer une nouvelle facture
                $facture = FactureVenteDirect::create([
                    'code_facture' => $request->code_facture ?: FactureVenteDirect::genererNumeroFacture(),
                    'reference_externe' => $request->numero_facture,
                    'client_id' => $request->client_id,
                    'client_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id) ?? $request->client_uuid),
                    'agence_id' => $agenceId,
                    'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                    'commercial_id' => $request->commercial_id,
                    'commercial_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $request->commercial_id) ?? $request->commercial_uuid),
                    'vendeur_id' => $request->vendeur_id,
                    'vendeur_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $request->vendeur_id) ?? $request->vendeur_uuid),
                    'acheteur' => $nomClient,
                    'vendeur' => $nomVendeur,
                    'mode_paiement' => $libelleModePaiement,
                    'mode_paiement_id' => $request->mode_paiement_id,
                    'mode_paiement_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->mode_paiement_id) ?? $request->mode_paiement_uuid),
                    'acompte' => $request->acompte_initial ?? 0,
                    'total_ttc' => $request->montant_initial,
                    'montant_ttc' => $request->montant_initial,
                    'total_ht' => $request->montant_initial,
                    'montant_ht' => $request->montant_initial,
                    'date_facture' => $request->date_facture,
                    'date_echeance' => $request->date_echeance,
                    'statut' => 'validee',
                    // Facture validée car c'est une créance existante
                    'type_document' => 'creance_manuelle', // FVD créée pour une créance (pas vente directe payée caisse)
                    'created_by' => Auth::id(),
                    'created_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                    'valide_par' => Auth::id(),
                    'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                ]);
            }

            // Calculer le pourcentage payé
            $pourcentagePaye = $request->montant_initial > 0
                ? (($request->montant_initial - $montantRestantCreance) / $request->montant_initial) * 100
                : 0;

            // Créer la créance
            $suiviCreance = SuiviCreance::create([
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'client_id' => $request->client_id,
                'client_uuid' => $request->client_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id),
                'montant_initial' => $request->montant_initial,
                'acompte_initial' => $request->acompte_initial ?? 0,
                'montant_restant' => $montantRestantCreance,
                'pourcentage_paye' => $pourcentagePaye,
                'statut_suivi' => $request->statut_suivi ?? 'actif',
                'date_dernier_paiement' => $request->date_dernier_paiement ? \Carbon\Carbon::parse($request->date_dernier_paiement) : null,
                'nombre_relances' => 0,
                'nombre_rappel' => 0,
                'commentaires_suivi' => $request->commentaires_suivi,
            ]);

            // Si acompte > 0 et caisse fournie : créer Paiement + MouvementCaisse pour traçabilité
            if ($acompte > 0 && $request->caisse_id) {
                $caisse = \App\Models\Caisse::find($request->caisse_id);
                if ($caisse) {
                    $caissier = \App\Models\Caissier::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id))
                        ->where('statut', 'actif')
                        ->first();
                    if (! $caissier) {
                        $caissier = \App\Models\Caissier::where('statut', 'actif')->first();
                    }
                    if ($caissier) {
                        $datePaiement = $request->date_dernier_paiement
                            ? \Carbon\Carbon::parse($request->date_dernier_paiement)
                            : \Carbon\Carbon::parse($request->date_facture);
                        $montantInitial = (float) $request->montant_initial;
                        $resteApres = max(0, $montantInitial - $acompte);
                        $typePaiement = $resteApres < 2.0 ? 'paiement_final' : 'acompte';

                        $paiement = Paiement::create([
                            'facture_vente_direct_id' => $facture->id, 'facture_vente_direct_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id),
                            'facture_id' => null, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', null),
                            'suivi_creance_id' => $suiviCreance->id, 'suivi_creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id),
                            'mode_paiement_id' => $request->mode_paiement_id,
                            'mode_paiement_uuid' => $request->mode_paiement_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->mode_paiement_id),
                            'montant' => $acompte,
                            'type_paiement' => $typePaiement,
                            'montant_avant_paiement' => $montantInitial,
                            'montant_apres_paiement' => $montantInitial - $acompte,
                            'reste_a_payer_avant' => $montantInitial,
                            'reste_a_payer_apres' => $resteApres,
                            'date_paiement' => $datePaiement,
                            'reference' => MouvementCaisse::genererReference(),
                            'observations' => 'Acompte initial - Créance manuelle',
                            'utilisateur_id' => Auth::id(),
                            'utilisateur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                            'date_validation' => now(),
                        ]);

                        $modePaiement = ModePaiement::find($request->mode_paiement_id);
                        $clientAcompte = Client::find($request->client_id);
                        $nomClient = $clientAcompte ? $clientAcompte->nom : ($facture->acheteur ?? 'N/A');
                        $description = sprintf(
                            'Encaissement acompte créance - Facture %s - Client: %s - Mode: %s',
                            $facture->code_facture ?? 'N/A',
                            $nomClient,
                            $modePaiement->libelle ?? 'N/A'
                        );

                        $reference = $paiement->reference ?? MouvementCaisse::genererReference();
                        if (MouvementCaisse::where('reference', $reference)->exists()) {
                            $reference = $reference.'-'.strtoupper(substr(uniqid(), -6));
                        }

                        MouvementCaisse::create([
                            'caisse_id' => $request->caisse_id,
                            'caisse_uuid' => $request->caisse_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $request->caisse_id),
                            'type_mouvement' => 'entree',
                            'montant' => $acompte,
                            'description' => $description,
                            'caissier_id' => $caissier->id, 'caissier_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caissier->id),
                            'date_operation' => $datePaiement,
                            'reference' => $reference,
                            'statut' => 'valide',
                            'motif' => 'Encaissement acompte créance manuelle',
                            'document' => $facture->code_facture ?? null,
                        ]);

                        Log::info('Acompte créance manuelle enregistré en caisse', [
                            'suivi_creance_id' => $suiviCreance->id, 'suivi_creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id),
                            'paiement_id' => $paiement->id,
                            'caisse_id' => $request->caisse_id,
                            'caisse_uuid' => $request->caisse_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $request->caisse_id),
                            'montant' => $acompte,
                        ]);
                    }
                }
            }

            DB::commit();

            Log::info('Créance créée manuellement', [
                'creance_id' => $suiviCreance->id, 'creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $suiviCreance->id),
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'client_id' => $request->client_id,
                'client_uuid' => $request->client_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id),
                'montant_initial' => $request->montant_initial,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Créance enregistrée avec succès',
                'creance' => $suiviCreance->load(['facture', 'client']),
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de la créance', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement de la créance: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'une créance spécifique
     */
    public function show($id): JsonResponse
    {
        try {
            $suiviCreance = SuiviCreance::with([
                'facture.paiements.modePaiement',
                'facture.alertesCreances',
                'facture.commercial',
                'facture.vendeur',
                'client',
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'suivi_creance' => $suiviCreance,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des détails de la créance',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lister toutes les créances avec filtres
     * Par défaut, exclut les créances soldées
     * Utilisez ?inclure_soldees=true pour voir toutes les créances
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = SuiviCreance::with(['facture.commercial', 'facture.vendeur', 'client']);

            // Par défaut, exclure les créances soldées sauf si on demande explicitement à les voir
            if (! $request->filled('statut') && ! $request->filled('inclure_soldees')) {
                $query->where('statut_suivi', '!=', 'solde');
            }

            // Filtres
            if ($request->filled('statut')) {
                $query->where('statut_suivi', $request->statut);
            }

            if ($request->filled('client_id')) {
                $colonneClient = \App\Services\UuidForeignKeyResolver::columnFor('suivi_creances', 'client_id');
                $valeurClient = str_ends_with($colonneClient, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValue('clients', $request->client_id)
                    : \App\Services\UuidForeignKeyResolver::idForUuid('clients', $request->client_id);
                $query->where($colonneClient, $valeurClient);
            }

            if ($request->filled('date_debut')) {
                $query->whereHas('facture', function ($q) use ($request) {
                    $q->whereDate('date_echeance', '>=', $request->date_debut);
                });
            }

            if ($request->filled('date_fin')) {
                $query->whereHas('facture', function ($q) use ($request) {
                    $q->whereDate('date_echeance', '<=', $request->date_fin);
                });
            }

            if ($request->filled('montant_min')) {
                $query->where('montant_restant', '>=', $request->montant_min);
            }

            if ($request->filled('montant_max')) {
                $query->where('montant_restant', '<=', $request->montant_max);
            }

            // Filtre par date de création : mois courant (serveur) ou intervalle personnalisé
            $periodeDebut = null;
            $periodeFin = null;
            if ($request->filled('mois_courant')) {
                $periodeDebut = \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d');
                $periodeFin = \Carbon\Carbon::now()->endOfMonth()->format('Y-m-d');
                $query->whereDate('created_at', '>=', $periodeDebut);
                $query->whereDate('created_at', '<=', $periodeFin);
            } else {
                if ($request->filled('date_creation_debut')) {
                    $periodeDebut = $request->date_creation_debut;
                    $query->whereDate('created_at', '>=', $request->date_creation_debut);
                }
                if ($request->filled('date_creation_fin')) {
                    $periodeFin = $request->date_creation_fin;
                    $query->whereDate('created_at', '<=', $request->date_creation_fin);
                }
            }

            // Recherche par nom client
            if ($request->filled('nom_client')) {
                $query->whereHas('client', function ($q) use ($request) {
                    $q->where('nom', 'like', '%'.trim($request->nom_client).'%');
                });
            }

            // Recherche par code client
            if ($request->filled('code_client')) {
                $query->whereHas('client', function ($q) use ($request) {
                    $q->where('code', 'like', '%'.trim($request->code_client).'%');
                });
            }

            // Recherche par code facture
            if ($request->filled('code_facture')) {
                $query->whereHas('facture', function ($q) use ($request) {
                    $q->where('code_facture', 'like', '%'.trim($request->code_facture).'%');
                });
            }

            // Filtre par agence (via la facture)
            if ($request->filled('agence_id')) {
                $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_id');
                $valeurAgence = str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $request->agence_id)
                    : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $request->agence_id);
                $query->whereHas('facture', function ($q) use ($colonneAgence, $valeurAgence) {
                    $q->where($colonneAgence, $valeurAgence);
                });
            }

            // Filtre par caisse (créances dont la facture est de l'agence de cette caisse)
            if ($request->filled('caisse_id')) {
                $caisse = \App\Services\UuidForeignKeyResolver::findModel(\App\Models\Caisse::class, $request->caisse_id);
                $agenceIdentifier = $caisse?->agence_uuid ?: $caisse?->agence_id;
                if ($agenceIdentifier) {
                    $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_id');
                    $valeurAgence = str_ends_with($colonneAgence, '_uuid')
                        ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $agenceIdentifier)
                        : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceIdentifier);
                    $query->whereHas('facture', function ($q) use ($colonneAgence, $valeurAgence) {
                        $q->where($colonneAgence, $valeurAgence);
                    });
                }
            }

            // Tri
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $creances = $query->paginate($perPage);

            $payload = [
                'success' => true,
                'data' => $creances->items(),
                'pagination' => [
                    'current_page' => $creances->currentPage(),
                    'last_page' => $creances->lastPage(),
                    'per_page' => $creances->perPage(),
                    'total' => $creances->total(),
                ],
            ];
            if ($periodeDebut !== null || $periodeFin !== null) {
                $payload['periode_debut'] = $periodeDebut;
                $payload['periode_fin'] = $periodeFin;
            }

            return response()->json($payload);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des créances',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lister les créances soldées
     */
    public function creancesSoldees(Request $request): JsonResponse
    {
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        try {
            $query = SuiviCreance::with(['facture.commercial', 'facture.vendeur', 'client'])
                ->where('statut_suivi', 'solde');

            // Filtres additionnels
            if ($request->filled('client_id')) {
                $query->where('client_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id));
            }

            if ($request->filled('date_debut')) {
                $query->whereHas('facture', function ($q) use ($request) {
                    $q->whereDate('date_echeance', '>=', $request->date_debut);
                });
            }

            if ($request->filled('date_fin')) {
                $query->whereHas('facture', function ($q) use ($request) {
                    $q->whereDate('date_echeance', '<=', $request->date_fin);
                });
            }

            // Tri
            $sortBy = $request->get('sort_by', 'date_dernier_paiement');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $creances = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $creances->items(),
                'pagination' => [
                    'current_page' => $creances->currentPage(),
                    'last_page' => $creances->lastPage(),
                    'per_page' => $creances->perPage(),
                    'total' => $creances->total(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des créances soldées',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enregistrer un paiement pour une créance
     */
    public function enregistrerPaiement(Request $request): JsonResponse
    {
        if ($request->filled('mode_paiement_uuid') && ! $request->filled('mode_paiement_id')) {
            $request->merge(['mode_paiement_id' => \App\Services\UuidForeignKeyResolver::value($request, 'mode_paiement', 'mode_paiements')]);
        }
        try {
            // Validation renforcée
            $request->validate([
                'suivi_creance_id' => 'required_without:suivi_creance_uuid|nullable|exists:suivi_creances,id',

                'suivi_creance_uuid' => 'required_without:suivi_creance_id|nullable|exists:suivi_creances,uuid',
                'montant' => 'required|numeric|min:0.01',
                'mode_paiement_id' => 'required_without:mode_paiement_uuid|nullable|exists:mode_paiements,id',

                'mode_paiement_uuid' => 'required_without:mode_paiement_id|nullable|exists:mode_paiements,uuid',
                'date_paiement' => 'required|date|before_or_equal:today',
                'reference' => 'nullable|string|max:255',
                'observations' => 'nullable|string|max:1000',
                'type_paiement' => 'nullable|in:acompte,paiement_partiel,paiement_final',
                'numero_cheque' => 'nullable|string|max:50',
                'banque_emetteur' => 'nullable|string|max:100',
                'valide_par' => 'nullable|exists:users,id',
                'valide_par_uuid' => 'nullable|exists:users,uuid',
                'date_validation' => 'nullable|date',
            ]);

            DB::beginTransaction();

            $suiviCreanceId = \App\Services\UuidForeignKeyResolver::value($request, 'suivi_creance', 'suivi_creances') ?? $request->input('suivi_creance_id');
            $suiviCreance = SuiviCreance::with('facture')->findOrFail($suiviCreanceId);
            $facture = $suiviCreance->facture;

            // Validation renforcée du montant
            if ($request->montant > $suiviCreance->montant_restant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le montant dépasse le reste à payer ('.number_format((float) $suiviCreance->montant_restant, 0, ',', ' ').' FCFA)',
                ], 400);
            }

            // Calculs avec validation
            $paiementsAvant = $facture->paiements()->sum('montant');
            $montantAvantPaiement = $facture->acompte + $paiementsAvant;
            $montantApresPaiement = $montantAvantPaiement + $request->montant;
            $resteAvantPaiement = $facture->total_ttc - $montantAvantPaiement;
            $resteApresPaiement = $facture->total_ttc - $montantApresPaiement;

            // Validation des calculs
            if ($montantAvantPaiement + $request->montant !== $montantApresPaiement) {
                throw new \Exception('Erreur de calcul dans les montants');
            }

            // Détermination du type de paiement avec logique améliorée
            $typePaiement = 'paiement_partiel';
            if ($resteApresPaiement <= 0) {
                $typePaiement = 'paiement_final';
            } elseif ($request->montant == $facture->acompte && $paiementsAvant == 0) {
                $typePaiement = 'acompte';
            }

            // Création du paiement avec tous les champs (lié à la créance manuelle)
            $paiement = $facture->paiements()->create([
                'suivi_creance_id' => $suiviCreance->id,
                'suivi_creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id),
                'montant' => $request->montant,
                'mode_paiement_id' => $request->mode_paiement_id,
                'mode_paiement_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->mode_paiement_id) ?? $request->mode_paiement_uuid),
                'type_paiement' => $typePaiement,
                'montant_avant_paiement' => $montantAvantPaiement,
                'montant_apres_paiement' => $montantApresPaiement,
                'reste_a_payer_avant' => $resteAvantPaiement,
                'reste_a_payer_apres' => $resteApresPaiement,
                'numero_cheque' => $request->numero_cheque,
                'banque_emetteur' => $request->banque_emetteur,
                'date_paiement' => $request->date_paiement,
                'reference' => $request->reference,
                'observations' => $request->observations,
                'valide_par' => $request->valide_par ?? Auth::id(),
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->valide_par ?? Auth::id()),
                'date_validation' => $request->date_validation ? \Carbon\Carbon::parse($request->date_validation) : now(),
            ]);

            // Mise à jour du suivi avec validation
            $nouveauReste = $suiviCreance->montant_restant - $request->montant;

            // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
            $toleranceArrondi = 2.0;
            if ($nouveauReste < 0 || $nouveauReste < $toleranceArrondi) {
                $nouveauReste = 0; // Éviter les valeurs négatives et les montants résiduels dus aux arrondis
            }

            $nouveauPourcentage = $facture->total_ttc > 0 ? (($facture->acompte + $facture->paiements()->sum('montant')) / $facture->total_ttc) * 100 : 0;

            // Si le reste est à 0, mettre le pourcentage à 100%
            if ($nouveauReste == 0 && $facture->total_ttc > 0) {
                $nouveauPourcentage = 100.00;
            }

            $suiviCreance->update([
                'montant_restant' => $nouveauReste,
                'pourcentage_paye' => $nouveauPourcentage,
                'date_dernier_paiement' => $request->date_paiement,
            ]);

            // Mise à jour du statut (marquer comme soldé si reste <= 0 ou < tolérance)
            $suiviCreance->updateStatut();

            // Mise à jour de la facture si soldée
            if ($nouveauReste <= 0) {
                $facture->update(['statut' => 'payée']);
            }

            DB::commit();

            // Log du paiement
            Log::info('Paiement enregistré', [
                'paiement_id' => $paiement->id,
                'creance_id' => $suiviCreance->id,
                'creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $suiviCreance->id),
                'montant' => $request->montant,
                'type' => $typePaiement,
                'reste_apres' => $resteApresPaiement,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Paiement enregistré avec succès',
                'paiement' => $paiement,
                'suivi_creance' => $suiviCreance->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'enregistrement du paiement', [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement du paiement',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Créer une alerte pour une créance
     */
    public function creerAlerte(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'suivi_creance_id' => 'required_without:suivi_creance_uuid|nullable|exists:suivi_creances,id',

                'suivi_creance_uuid' => 'required_without:suivi_creance_id|nullable|exists:suivi_creances,uuid',
                'type_alerte' => 'required|in:rappel,relance,mise_en_demeure,recouvrement',
                'mode_envoi' => 'required|in:email,sms,courrier,telephone',
                'contenu_message' => 'nullable|string',
            ]);

            $suiviCreanceId = \App\Services\UuidForeignKeyResolver::value($request, 'suivi_creance', 'suivi_creances') ?? $request->input('suivi_creance_id');
            $suiviCreance = SuiviCreance::with('facture')->findOrFail($suiviCreanceId);
            $facture = $suiviCreance->facture;

            $alerte = AlerteCreance::create([
                'creance_id' => $facture->id,
                'creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id),
                'type_alerte' => $request->type_alerte,
                'date_alerte' => now(),
                'date_echeance' => $facture->date_echeance,
                'montant_du' => $suiviCreance->montant_restant,
                'jours_retard' => $suiviCreance->getJoursRetard(),
                'statut_alerte' => 'envoyee',
                'mode_envoi' => $request->mode_envoi,
                'contenu_message' => $request->contenu_message,
            ]);

            // Incrémenter le compteur de relances
            if (in_array($request->type_alerte, ['relance', 'mise_en_demeure', 'recouvrement'])) {
                $suiviCreance->incrementerRelance();
            } else {
                $suiviCreance->incrementerRappel();
            }

            return response()->json([
                'success' => true,
                'message' => 'Alerte créée avec succès',
                'alerte' => $alerte,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'alerte',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Marquer une alerte comme lue ou traitée
     */
    public function marquerAlerte(Request $request, $alerteId): JsonResponse
    {
        try {
            $request->validate([
                'action' => 'required|in:lue,traitee',
            ]);

            $alerte = AlerteCreance::findOrFail($alerteId);

            if ($request->action === 'lue') {
                $alerte->marquerCommeLue();
                $message = 'Alerte marquée comme lue';
            } else {
                $alerte->marquerCommeTraitee();
                $message = 'Alerte marquée comme traitée';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'alerte' => $alerte->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour de l\'alerte',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques détaillées
     */
    public function statistiques(): JsonResponse
    {
        try {
            // Statistiques par statut
            $statsParStatut = SuiviCreance::selectRaw(' statut_suivi, COUNT(*) as nombre, SUM(montant_restant) as montant_total ')
                ->groupBy('statut_suivi')
                ->get();

            // Statistiques par client (la colonne porteuse dépend du schéma)
            $colonneClientStatistiques = \App\Services\UuidForeignKeyResolver::columnFor('suivi_creances', 'client_id');
            $statsParClient = SuiviCreance::with('client')
                ->selectRaw(" {$colonneClientStatistiques} as client_id, COUNT(*) as nombre_creances, SUM(montant_restant) as montant_total, AVG(pourcentage_paye) as pourcentage_moyen ")
                ->groupBy($colonneClientStatistiques)
                ->orderBy('montant_total', 'desc')
                ->limit(10)
                ->get();

            // Évolution des créances sur les 30 derniers jours
            $evolution = SuiviCreance::selectRaw(' DATE(created_at) as date, COUNT(*) as nouvelles_creances, SUM(montant_restant) as montant_total ')
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            return response()->json([
                'success' => true,
                'stats_par_statut' => $statsParStatut,
                'stats_par_client' => $statsParClient,
                'evolution' => $evolution,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des statistiques',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Exporter les créances
     */
    public function exporter(Request $request): JsonResponse
    {
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        try {
            $query = SuiviCreance::with(['facture.commercial', 'facture.vendeur', 'client']);

            // Appliquer les mêmes filtres que pour l'index
            if ($request->filled('statut')) {
                $query->where('statut_suivi', $request->statut);
            }

            if ($request->filled('client_id')) {
                $query->where('client_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id));
            }

            $creances = $query->get();

            $data = $creances->map(function ($suivi) {
                return [
                    'code_facture' => $suivi->facture->code_facture,
                    'client' => $suivi->client ? $suivi->client->nom : 'N/A',
                    'montant_initial' => $suivi->montant_initial,
                    'montant_restant' => $suivi->montant_restant,
                    'pourcentage_paye' => $suivi->pourcentage_paye,
                    'statut' => $suivi->statut_suivi,
                    'date_echeance' => $suivi->facture->date_echeance,
                    'date_dernier_paiement' => $suivi->date_dernier_paiement,
                    'nombre_relances' => $suivi->nombre_relances,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'total' => $data->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'export',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher l'historique détaillé d'une créance (montants et paiements liés à la créance manuelle uniquement)
     */
    public function historique($id): JsonResponse
    {
        try {
            $suiviCreance = SuiviCreance::with([
                'facture.client',
                'facture.commercial',
                'facture.vendeur',
            ])->findOrFail($id);

            $facture = $suiviCreance->facture;

            $montantInitial = (float) ($suiviCreance->montant_initial ?? 0);
            $montantRestant = (float) ($suiviCreance->montant_restant ?? 0);
            $acompteInitial = (float) ($suiviCreance->acompte_initial ?? 0);
            $totalPaye = $montantInitial > 0 ? max(0, $montantInitial - $montantRestant) : 0;
            $pourcentagePaye = $montantInitial > 0 ? round(($totalPaye / $montantInitial) * 100, 2) : 0;

            // Historique : uniquement les paiements liés à cette créance (suivi_creance_id)
            $historique = [];
            $cumulPaye = $acompteInitial;

            if ($acompteInitial > 0) {
                $dateAcompte = $suiviCreance->created_at ?? $facture->date_facture;
                $historique[] = [
                    'id' => 'acompte-'.($facture->id ?? $suiviCreance->id),
                    'date' => $dateAcompte,
                    'date_paiement' => $dateAcompte ? (\Carbon\Carbon::parse($dateAcompte)->format('Y-m-d')) : null,
                    'type' => 'acompte',
                    'montant' => $acompteInitial,
                    'total_paye' => $cumulPaye,
                    'reste_apres' => $montantInitial - $cumulPaye,
                    'pourcentage_paye' => $montantInitial > 0 ? ($cumulPaye / $montantInitial) * 100 : 0,
                    'description' => 'Acompte initial',
                ];
            }

            // Inclure : paiements liés par suivi_creance_id, facture_vente_direct_id, code_facture (FVD) ou table factures (même code)
            $codeFacture = $facture->code_facture ?? '';
            $paiementsCreance = Paiement::where(function ($q) use ($suiviCreance, $facture, $codeFacture) {
                $q->where('suivi_creance_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id))
                    ->orWhere(function ($q2) use ($facture) {
                        $q2->where('facture_vente_direct_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))->whereNull('suivi_creance_uuid');
                    });
                if ($codeFacture !== '') {
                    $q->orWhereHas('factureVenteDirect', function ($q3) use ($codeFacture) {
                        $q3->where('code_facture', $codeFacture);
                    })
                        ->orWhereHas('facture', function ($q4) use ($codeFacture) {
                            $q4->where('code_facture', $codeFacture);
                        });
                }
            })
                ->with(['modePaiement', 'utilisateur'])
                ->orderBy('date_paiement')
                ->get()
                ->unique('id')
                ->values();

            Log::debug('Historique créance: paiements chargés', [
                'suivi_creance_id' => $suiviCreance->id,
                'suivi_creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id),
                'code_facture' => $codeFacture,
                'nombre_paiements' => $paiementsCreance->count(),
            ]);

            foreach ($paiementsCreance as $paiement) {
                $cumulPaye += (float) $paiement->montant;
                $historique[] = [
                    'id' => $paiement->id,
                    'date' => $paiement->date_paiement,
                    'date_paiement' => $paiement->date_paiement,
                    'type' => $paiement->type_paiement,
                    'montant' => $paiement->montant,
                    'mode_paiement' => $paiement->modePaiement->libelle ?? 'N/A',
                    'reference' => $paiement->reference,
                    'total_paye' => $cumulPaye,
                    'reste_apres' => max(0, $montantInitial - $cumulPaye),
                    'pourcentage_paye' => $montantInitial > 0 ? ($cumulPaye / $montantInitial) * 100 : 0,
                    'description' => $this->getDescriptionPaiement($paiement),
                    'utilisateur' => $paiement->utilisateur->name ?? 'N/A',
                ];
            }

            $historique = $this->mergeEncaissementsCaisseDansHistorique($facture->code_facture ?? '', $historique, $montantInitial, $acompteInitial);

            // Rattacher les paiements orphelins (même facture ou même code_facture) pour les prochains chargements
            $rattachementPaiement = \App\Services\UuidForeignKeyResolver::pivotAttributes('paiements', [
                'suivi_creance_id' => $suiviCreance->id,
                'suivi_creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id),
            ]);
            Paiement::where('facture_vente_direct_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))
                ->whereNull('suivi_creance_uuid')
                ->update($rattachementPaiement);
            if ($codeFacture !== '') {
                $paiementIds = Paiement::whereHas('factureVenteDirect', function ($q) use ($codeFacture) {
                    $q->where('code_facture', $codeFacture);
                })->whereNull('suivi_creance_uuid')->pluck('id');
                if ($paiementIds->isNotEmpty()) {
                    Paiement::whereIn('id', $paiementIds)->update($rattachementPaiement);
                }
                // Rattacher les paiements liés à la table factures (même code_facture)
                Paiement::whereNotNull('facture_uuid')
                    ->whereNull('facture_vente_direct_uuid')
                    ->whereNull('suivi_creance_uuid')
                    ->whereHas('facture', function ($q) use ($codeFacture) {
                        $q->where('code_facture', $codeFacture);
                    })
                    ->update($rattachementPaiement);
            }

            // Recalculer total_paye, montant_restant, pourcentage_paye à partir de l'historique complet (cohérence avec les encaissements affichés)
            $totalPaye = $acompteInitial;
            $dernierDate = $suiviCreance->date_dernier_paiement;
            if (! empty($historique)) {
                $withTotal = collect($historique)->filter(fn ($h) => isset($h['total_paye']))->sortBy(function ($h) {
                    $d = $h['date'] ?? $h['date_paiement'] ?? null;

                    return $d ? (\Carbon\Carbon::parse($d)->timestamp ?? 0) : 0;
                });
                if ($withTotal->isNotEmpty()) {
                    $lastEntry = $withTotal->last();
                    $totalPaye = (float) ($lastEntry['total_paye'] ?? $totalPaye);
                }
                $last = collect($historique)->sortByDesc(function ($h) {
                    $d = $h['date'] ?? $h['date_paiement'] ?? null;

                    return $d ? (\Carbon\Carbon::parse($d)->timestamp ?? 0) : 0;
                })->first();
                if (! empty($last['date'] ?? $last['date_paiement'])) {
                    $dernierDate = \Carbon\Carbon::parse($last['date'] ?? $last['date_paiement']);
                }
            }
            $montantRestant = max(0, $montantInitial - $totalPaye);
            $pourcentagePaye = $montantInitial > 0 ? round(($totalPaye / $montantInitial) * 100, 2) : 0;

            // Paiements réels = acompte (1 si > 0) + enregistrements table paiements pour cette créance
            $nombrePaiementsReels = $paiementsCreance->count() + ($acompteInitial > 0 ? 1 : 0);
            $toleranceArrondi = 2.0;
            $aucunPaiementReel = $nombrePaiementsReels === 0;
            $resteIncoherent = $suiviCreance->montant_restant < $toleranceArrondi && $montantInitial > 0 && $totalPaye > $acompteInitial;

            // Réparer la ligne suivi en base si incohérent (ex. encaissements non rattachés)
            if ($aucunPaiementReel && $montantRestant < $toleranceArrondi && $montantInitial > 0) {
                $montantRestant = max(0, $montantInitial - $acompteInitial);
                $totalPaye = $acompteInitial;
                $pourcentagePaye = $montantInitial > 0 ? round(($totalPaye / $montantInitial) * 100, 2) : 0;
                $suiviCreance->update([
                    'montant_restant' => $montantRestant,
                    'pourcentage_paye' => $pourcentagePaye,
                    'statut_suivi' => 'actif',
                ]);
            } elseif ($resteIncoherent || abs((float) $suiviCreance->montant_restant - $montantRestant) > $toleranceArrondi) {
                $suiviCreance->update([
                    'montant_restant' => $montantRestant,
                    'pourcentage_paye' => $pourcentagePaye,
                    'date_dernier_paiement' => $dernierDate,
                ]);
                $suiviCreance->updateStatut();
            }

            $stats = [
                'montant_initial' => $montantInitial,
                'acompte_initial' => $acompteInitial,
                'total_paye' => $totalPaye,
                'montant_restant' => $montantRestant,
                'reste_a_payer' => $montantRestant,
                'pourcentage_paye' => $pourcentagePaye,
                'nombre_paiements' => count($historique),
                'nombre_paiements_reels' => $nombrePaiementsReels,
                'statut_actuel' => $suiviCreance->fresh()->statut_suivi ?? $suiviCreance->statut_suivi,
                'jours_retard' => $suiviCreance->getJoursRetard(),
                'date_echeance' => $facture->date_echeance,
                'date_dernier_paiement' => $dernierDate,
            ];

            return response()->json([
                'success' => true,
                'creance' => $suiviCreance,
                'facture' => $facture,
                'historique' => $historique,
                'statistiques' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement de l\'historique',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer une description pour un paiement
     */
    private function getDescriptionPaiement($paiement): string
    {
        $description = 'Paiement de '.number_format($paiement->montant, 0, ',', ' ').' FCFA';

        if ($paiement->type_paiement === 'paiement_final') {
            $description .= ' (Paiement final - Créance soldée)';
        } elseif ($paiement->type_paiement === 'acompte') {
            $description .= ' (Acompte)';
        } else {
            $description .= ' (Paiement partiel)';
        }

        if ($paiement->reference) {
            $description .= " - Réf: {$paiement->reference}";
        }

        if ($paiement->numero_cheque) {
            $description .= " - Chèque: {$paiement->numero_cheque}";
        }

        return $description;
    }

    /**
     * Fusionne les encaissements caisse (sans Paiement associé) dans l'historique pour affichage détail créance.
     */
    private function mergeEncaissementsCaisseDansHistorique(string $codeFacture, array $historique, float $montantInitial, float $acompteInitial): array
    {
        if ($codeFacture === '') {
            return $historique;
        }
        $mouvements = MouvementCaisse::with('caissier')
            ->where('document', $codeFacture)
            ->whereIn('type_mouvement', ['encaissement', 'entree'])
            ->where('statut', 'valide')
            ->orderBy('date_operation')
            ->get();
        $refsPaiementsFacture = $codeFacture !== ''
            ? Paiement::where(function ($q) use ($codeFacture) {
                $q->whereHas('factureVenteDirect', fn ($q2) => $q2->where('code_facture', $codeFacture))
                    ->orWhereHas('facture', fn ($q2) => $q2->where('code_facture', $codeFacture));
            })->pluck('reference')
            : collect();
        $cumulPaye = $acompteInitial;
        if (! empty($historique)) {
            $withTotal = collect($historique)->filter(fn ($h) => isset($h['total_paye']))->sortBy(function ($h) {
                $d = $h['date'] ?? $h['date_paiement'] ?? null;

                return $d ? (\Carbon\Carbon::parse($d)->timestamp ?? 0) : 0;
            });
            if ($withTotal->isNotEmpty()) {
                $cumulPaye = (float) $withTotal->last()['total_paye'];
            }
        }
        foreach ($mouvements as $m) {
            // Exclure si déjà lié via référence MC-xxx (encaissement Saisie encaissement)
            if (Paiement::where('reference', 'MC-'.($m->reference ?? $m->id))->exists()) {
                continue;
            }
            // Exclure si Mouvement créé par paiement créance (FactureController) : le Paiement a la ref
            // utilisateur (ex: "1234") et le Mouvement a "1234" ou "1234-XXXXXX" — même paiement
            if ($refsPaiementsFacture->isNotEmpty()) {
                $mRef = (string) ($m->reference ?? '');
                $paiementLie = $refsPaiementsFacture->contains($mRef)
                    || $refsPaiementsFacture->contains(fn ($pRef) => $pRef !== '' && str_starts_with($mRef, $pRef.'-'));
                if ($paiementLie) {
                    continue;
                }
            }
            $montant = (float) $m->montant;
            $dateOp = $m->date_operation ? \Carbon\Carbon::parse($m->date_operation) : null;
            $cumulPaye += $montant;
            $historique[] = [
                'date' => $dateOp,
                'date_paiement' => $dateOp ? $dateOp->format('Y-m-d') : null,
                'type' => 'encaissement_caisse',
                'montant' => $montant,
                'mode_paiement' => 'Caisse',
                'reference' => $m->reference ?? ('MV-'.$m->id),
                'total_paye' => $cumulPaye,
                'reste_apres' => max(0, $montantInitial - $cumulPaye),
                'pourcentage_paye' => $montantInitial > 0 ? ($cumulPaye / $montantInitial) * 100 : 0,
                'description' => 'Encaissement caisse - Ref: '.($m->reference ?? $m->id),
                'utilisateur' => $m->caissier ? $m->caissier->nom_complet : 'N/A',
            ];
        }

        return collect($historique)->sortBy(function ($h) {
            $d = $h['date'] ?? $h['date_paiement'] ?? null;
            if ($d instanceof \DateTimeInterface) {
                return $d->getTimestamp();
            }

            return $d ? (\Carbon\Carbon::parse($d)->timestamp ?? 0) : 0;
        })->values()->all();
    }

    /**
     * Générer le PDF du reçu d'acompte pour une créance manuelle (FactureVenteDirect).
     * Appelé quand l'id du paiement dans l'historique est "acompte-{factureId}".
     */
    public function pdfRecuAcompte($factureId)
    {
        try {
            if (! Auth::check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $facture = FactureVenteDirect::with(['client'])->findOrFail($factureId);
            $colonneFacture = \App\Services\UuidForeignKeyResolver::columnFor('suivi_creances', 'facture_id');
            $valeurFacture = str_ends_with($colonneFacture, '_uuid')
                ? \App\Services\UuidForeignKeyResolver::keyValue('facture_vente_directs', $facture->id)
                : \App\Services\UuidForeignKeyResolver::idForUuid('facture_vente_directs', $facture->id);
            $suiviCreance = SuiviCreance::where($colonneFacture, $valeurFacture)->first();

            if (! $suiviCreance || ($suiviCreance->acompte_initial ?? 0) <= 0) {
                return response()->json(['error' => 'Aucun acompte trouvé pour cette créance'], 404);
            }

            $montantAcompte = (float) ($suiviCreance->acompte_initial ?? 0);
            $montantInitial = (float) ($suiviCreance->montant_initial ?? $facture->total_ttc ?? 0);
            $resteApres = max(0, $montantInitial - $montantAcompte);
            $dateAcompte = $suiviCreance->created_at ?? $facture->date_facture;

            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.recu-acompte', [
                'facture' => $facture,
                'montant_acompte' => $montantAcompte,
                'montant_initial' => $montantInitial,
                'reste_apres' => $resteApres,
                'date_acompte' => $dateAcompte,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'portrait');
            $filename = 'recu_acompte_'.($facture->code_facture ?? $facture->id).'_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF reçu acompte', [
                'facture_id' => $factureId,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $factureId),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
