<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReglementController extends Controller
{
    /**
     * Afficher la liste des règlements avec filtres
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Paiement::with(['facture.client', 'modePaiement', 'utilisateur'])
                ->orderBy('created_at', 'desc');

            // Filtres
            if ($request->filled('client')) {
                $query->whereHas('facture.client', function ($clientQuery) use ($request) {
                    $clientQuery->where('nom', 'like', "%{$request->client}%");
                });
            }

            if ($request->filled('numeroReglement')) {
                $query->where('reference', 'like', "%{$request->numeroReglement}%");
            }

            if ($request->filled('modePaiement')) {
                $query->where('mode_paiement_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->modePaiement));
            }

            if ($request->filled('dateDebut')) {
                $query->whereDate('date_paiement', '>=', $request->dateDebut);
            }

            if ($request->filled('dateFin')) {
                $query->whereDate('date_paiement', '<=', $request->dateFin);
            }

            $reglements = $query->paginate(15);

            // Formater les données pour le frontend
            $formattedReglements = $reglements->getCollection()->map(function ($reglement) {
                return [
                    'id' => $reglement->id,
                    'numero_reglement' => $reglement->reference,
                    'client_nom' => $reglement->facture->client->nom ?? 'Client inconnu',
                    'date_reglement' => $reglement->date_paiement,
                    'montant' => $reglement->montant,
                    'mode_paiement' => $reglement->modePaiement->nom ?? 'Mode inconnu',
                    'reference_paiement' => $reglement->reference,
                    'statut' => 'valide', // Par défaut, un paiement est validé
                    'observations' => $reglement->observations,
                    'factures' => [
                        [
                            'id' => $reglement->facture->id,
                            'numero' => $reglement->facture->code_facture,
                            'montant_reglement' => $reglement->montant,
                        ],
                    ],
                ];
            });

            return response()->json([
                'data' => $formattedReglements,
                'pagination' => [
                    'current_page' => $reglements->currentPage(),
                    'last_page' => $reglements->lastPage(),
                    'per_page' => $reglements->perPage(),
                    'total' => $reglements->total(),
                    'from' => $reglements->firstItem(),
                    'to' => $reglements->lastItem(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des règlements', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des règlements'], 500);
        }
    }

    /**
     * Obtenir les statistiques des règlements
     */
    public function statistiques(): JsonResponse
    {
        try {
            $stats = [
                'totalReglements' => Paiement::count(),
                'montantTotal' => Paiement::sum('montant'),
                'enAttente' => 0, // Les paiements sont toujours validés
                'valides' => Paiement::count(),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    /**
     * Créer un nouveau règlement
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->filled('facture_uuid') && ! $request->filled('facture_id')) {
            $request->merge(['facture_id' => \App\Services\UuidForeignKeyResolver::value($request, 'facture', 'factures')]);
        }
        if ($request->filled('mode_paiement_uuid') && ! $request->filled('mode_paiement_id')) {
            $request->merge(['mode_paiement_id' => \App\Services\UuidForeignKeyResolver::value($request, 'mode_paiement', 'mode_paiements')]);
        }
        try {
            $request->validate([
                'facture_id' => 'required_without:facture_uuid|nullable|exists:facture_vente_directs,id',

                'facture_uuid' => 'required_without:facture_id|nullable|exists:facture_vente_directs,uuid',
                'mode_paiement_id' => 'required_without:mode_paiement_uuid|nullable|exists:mode_paiements,id',

                'mode_paiement_uuid' => 'required_without:mode_paiement_id|nullable|exists:mode_paiements,uuid',
                'montant' => 'required|numeric|min:0',
                'date_paiement' => 'required|date',
                'reference' => 'required|string|max:255',
                'observations' => 'nullable|string',
            ]);

            DB::beginTransaction();

            // Créer le règlement
            $reglement = Paiement::create([
                'facture_vente_direct_id' => $request->facture_id, 'facture_vente_direct_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $request->facture_id),
                'mode_paiement_id' => $request->mode_paiement_id, 'mode_paiement_uuid' => $request->mode_paiement_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->mode_paiement_id),
                'montant' => $request->montant,
                'date_paiement' => $request->date_paiement,
                'reference' => $request->reference,
                'observations' => $request->observations,
                'utilisateur_id' => 1, 'utilisateur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', 1), // ID utilisateur par défaut,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Règlement créé avec succès',
                'reglement' => $reglement,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création du règlement', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de la création du règlement'], 500);
        }
    }

    /**
     * Afficher les détails d'un règlement
     */
    public function show($id): JsonResponse
    {
        try {
            $reglement = Paiement::with(['facture.client', 'modePaiement', 'utilisateur'])->findOrFail($id);

            return response()->json([
                'id' => $reglement->id,
                'numero_reglement' => $reglement->reference,
                'client_nom' => $reglement->facture->client->nom ?? 'Client inconnu',
                'date_reglement' => $reglement->date_paiement,
                'montant' => $reglement->montant,
                'mode_paiement' => $reglement->modePaiement->nom ?? 'Mode inconnu',
                'reference_paiement' => $reglement->reference,
                'statut' => 'valide',
                'observations' => $reglement->observations,
                'factures' => [
                    [
                        'id' => $reglement->facture->id,
                        'numero' => $reglement->facture->code_facture,
                        'montant_reglement' => $reglement->montant,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Règlement non trouvé'], 404);
        }
    }

    /**
     * Mettre à jour un règlement
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $reglement = Paiement::findOrFail($id);

            $request->validate([
                'mode_paiement_id' => 'required_without:mode_paiement_uuid|nullable|exists:mode_paiements,id',

                'mode_paiement_uuid' => 'required_without:mode_paiement_id|nullable|exists:mode_paiements,uuid',
                'montant' => 'required|numeric|min:0',
                'date_paiement' => 'required|date',
                'reference' => 'required|string|max:255',
                'observations' => 'nullable|string',
            ]);

            $reglement->update($request->only([
                'mode_paiement_id',
                'mode_paiement_uuid',
                'montant',
                'date_paiement',
                'reference',
                'observations',
            ]));

            return response()->json([
                'message' => 'Règlement mis à jour avec succès',
                'reglement' => $reglement,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du règlement', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de la mise à jour du règlement'], 500);
        }
    }

    /**
     * Supprimer un règlement
     */
    public function destroy($id): JsonResponse
    {
        try {
            $reglement = Paiement::findOrFail($id);
            $reglement->delete();

            return response()->json([
                'message' => 'Règlement supprimé avec succès',
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du règlement', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de la suppression du règlement'], 500);
        }
    }
}
