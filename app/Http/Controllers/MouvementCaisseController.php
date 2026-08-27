<?php

namespace App\Http\Controllers;

use App\Models\MouvementCaisse;
use App\Models\Caisse;
use App\Models\BonCommande;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\ConversionBordereauFacture;
use App\Models\Paiement;
use App\Models\ModePaiement;
use App\Models\Proforma;
use App\Models\BordereauLivraison;
use App\Models\ClotureJournaliere;
use App\Models\SuiviCreance;
use App\Http\Requests\MouvementCaisseRequest;
use App\Http\Requests\AvanceAchatRequest;
use App\Http\Requests\EncaissementRequest;
use App\Http\Requests\DecaissementRequest;
use App\Http\Requests\TransfertCaisseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MouvementCaisseController extends Controller
{
    /**
     * Afficher la liste des mouvements
     */
    public function index(Request $request)
    {
        $query = MouvementCaisse::with(['caisse', 'caissier', 'caisseDestination', 'modifiedBy']);

        // Filtre par agence via la relation caisse
        $user = auth()->user();
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        
        if ($user && !$user->canViewAllAgencies()) {
            $agenceId = $user->getAgenceId();
            if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                $query->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                    $caisseQuery->where('agence_id', $agenceId);
                });
            } else {
                // Si l'utilisateur n'a pas d'agence ou si l'agence est en construction, ne rien retourner
                $query->whereRaw('1 = 0');
            }
        } else {
            // Pour les super admins/superviseurs, exclure les caisses des agences en construction
            if (!empty($validAgencyIds)) {
                $query->whereHas('caisse', function ($caisseQuery) use ($validAgencyIds) {
                    $caisseQuery->whereIn('agence_id', $validAgencyIds);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Filtres
        if ($request->has('caisse_id') && $request->caisse_id) {
            $query->where('caisse_id', $request->caisse_id);
        }

        if ($request->has('type_mouvement') && $request->type_mouvement) {
            $type = $request->type_mouvement;
            // Gérer la compatibilité avec les anciens types
            if ($type === 'encaissement') {
                $query->whereIn('type_mouvement', ['encaissement', 'entree']);
            } elseif ($type === 'decaissement') {
                $query->whereIn('type_mouvement', ['decaissement', 'sortie']);
            } else {
                $query->where('type_mouvement', $type);
            }
        }

        if ($request->has('statut') && $request->statut) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('date_debut') && $request->date_debut) {
            $query->whereDate('date_operation', '>=', $request->date_debut);
        }

        if ($request->has('date_fin') && $request->date_fin) {
            $query->whereDate('date_operation', '<=', $request->date_fin);
        }

        if ($request->has('caissier_id') && $request->caissier_id) {
            $query->where('caissier_id', $request->caissier_id);
        }

        if ($request->has('document') && trim($request->document) !== '') {
            $doc = trim($request->document);
            $query->where(function ($q) use ($doc) {
                $q->where('document', 'like', '%' . $doc . '%')
                    ->orWhere('reference', 'like', '%' . $doc . '%');
            });
        }

        if ($request->has('nom_client') && trim($request->nom_client) !== '') {
            $query->where('description', 'like', '%' . trim($request->nom_client) . '%');
        }

        $mouvements = $query->orderBy('date_operation', 'desc')->get();

        // Précharger les clients corrects pour les encaissements créance (factures issues de BL)
        $documentsEncaissementCreance = $mouvements
            ->filter(fn ($m) => str_contains($m->description ?? '', 'Encaissement créance') && $m->document)
            ->pluck('document')
            ->unique()
            ->values();
        $clientsParDocument = [];
        if ($documentsEncaissementCreance->isNotEmpty()) {
            $factures = Facture::with('bordereauSource.client')
                ->whereIn('code_facture', $documentsEncaissementCreance)
                ->get();
            foreach ($factures as $f) {
                if ($f->bordereauSource && $f->bordereauSource->client) {
                    $clientsParDocument[$f->code_facture] = $f->bordereauSource->client->nom;
                }
            }
        }

        // Formater les données pour le frontend
        $mouvements = $mouvements->map(function ($mouvement) use ($clientsParDocument) {
            $description = $mouvement->description;
            $correctClient = $clientsParDocument[$mouvement->document ?? ''] ?? null;
            if ($correctClient && str_contains($description ?? '', 'Encaissement créance')) {
                $description = preg_replace(
                    '/(Client: ).+?( - Mode:)/',
                    '${1}' . $correctClient . '${2}',
                    $description
                );
            }

            return [
                'id' => $mouvement->id,
                'reference' => $mouvement->reference,
                'caisse' => $mouvement->caisse ? $mouvement->caisse->nom_caisse : 'N/A',
                'caisse_id' => $mouvement->caisse_id,
                'type' => $mouvement->type_mouvement,
                'montant' => number_format((float)$mouvement->montant, 0, ',', ' ') . ' FCFA',
                'montant_brut' => $mouvement->montant,
                'description' => $description,
                'caissier' => $mouvement->caissier ? $mouvement->caissier->nom_complet : 'N/A',
                'caissier_id' => $mouvement->caissier_id,
                'date' => $mouvement->date_operation->format('d/m/Y'),
                'heure' => $mouvement->date_operation->format('H:i'),
                'date_operation' => $mouvement->date_operation->format('Y-m-d H:i:s'),
                'statut' => $mouvement->statut,
                'caisse_destination' => $mouvement->caisseDestination ? $mouvement->caisseDestination->nom_caisse : null,
                'motif' => $mouvement->motif,
                'document' => $mouvement->document,
                'modified_by' => $mouvement->modifiedBy ? $mouvement->modifiedBy->name : null,
                'modified_at' => $mouvement->modified_at ? $mouvement->modified_at->format('d/m/Y H:i') : null,
            ];
        });

        if ($request->wantsJson()) {
            return response()->json($mouvements);
        }

        return view('mouvements.index', compact('mouvements'));
    }

    /**
     * Créer un nouveau mouvement
     */
    public function store(MouvementCaisseRequest $request)
    {
        try {
            $data = $request->validated();

            // Vérifier le solde pour les sorties et transferts
            $caisse = Caisse::findOrFail($data['caisse_id']);

            if (in_array($data['type_mouvement'], ['sortie', 'transfert'])) {
                if ($caisse->solde_actuel < $data['montant']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Solde insuffisant dans la caisse. Solde actuel: ' .
                                   number_format($caisse->solde_actuel, 0, ',', ' ') . ' FCFA',
                    ], 400);
                }
            }

            $mouvement = MouvementCaisse::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Mouvement enregistré avec succès!',
                'mouvement' => $mouvement->load(['caisse', 'caissier', 'caisseDestination']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement du mouvement: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'un mouvement
     */
    public function show($id)
    {
        try {
            $mouvement = MouvementCaisse::with(['caisse', 'caissier', 'caisseDestination', 'modifiedBy'])->findOrFail($id);

            $data = [
                'id' => $mouvement->id,
                'reference' => $mouvement->reference,
                'caisse' => $mouvement->caisse ? $mouvement->caisse->nom_caisse : 'N/A',
                'caisse_id' => $mouvement->caisse_id,
                'type_mouvement' => $mouvement->type_mouvement,
                'montant' => $mouvement->montant,
                'description' => $mouvement->description,
                'caissier' => $mouvement->caissier ? $mouvement->caissier->nom_complet : 'N/A',
                'caissier_id' => $mouvement->caissier_id,
                'date_operation' => $mouvement->date_operation->format('Y-m-d H:i:s'),
                'statut' => $mouvement->statut,
                'caisse_destination' => $mouvement->caisseDestination ? $mouvement->caisseDestination->nom_caisse : null,
                'caisse_destination_id' => $mouvement->caisse_destination_id,
                'motif' => $mouvement->motif,
                'document' => $mouvement->document,
                'created_at' => $mouvement->created_at->format('d/m/Y H:i'),
                'modified_by' => $mouvement->modifiedBy ? $mouvement->modifiedBy->name : null,
                'modified_at' => $mouvement->modified_at ? $mouvement->modified_at->format('d/m/Y H:i') : null,
            ];

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return view('mouvements.show', compact('mouvement'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Mouvement non trouvé',
            ], 404);
        }
    }

    /**
     * Mettre à jour un mouvement de caisse
     */
    public function update($id, Request $request)
    {
        try {
            $mouvement = MouvementCaisse::findOrFail($id);
            
            // Vérifier que le mouvement peut être modifié (seulement si en_attente)
            if ($mouvement->statut !== 'en_attente') {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les mouvements en attente peuvent être modifiés. Les mouvements validés ou rejetés ne peuvent plus être modifiés.',
                ], 400);
            }

            // Validation des données
            $validated = $request->validate([
                'caisse_id' => 'sometimes|exists:caisses,id',
                'type_mouvement' => 'sometimes|in:entree,sortie,transfert,encaissement,decaissement,avance',
                'montant' => 'sometimes|numeric|min:0',
                'description' => 'nullable|string|max:1000',
                'caissier_id' => 'sometimes|exists:caissiers,id',
                'date_operation' => 'sometimes|date',
                'caisse_destination_id' => 'nullable|exists:caisses,id',
                'document' => 'nullable|string|max:255',
            ]);

            // Vérifier le solde pour les décaissements/transferts (les mouvements en attente n'ont pas encore été appliqués au solde)
            $nouveauMontant = $validated['montant'] ?? $mouvement->montant;
            $nouveauType = $validated['type_mouvement'] ?? $mouvement->type_mouvement;
            $nouvelleCaisseId = $validated['caisse_id'] ?? $mouvement->caisse_id;
            
            if (in_array($nouveauType, ['sortie', 'decaissement', 'avance', 'transfert'])) {
                $nouvelleCaisse = Caisse::findOrFail($nouvelleCaisseId);
                $soldeDisponible = $nouvelleCaisse->solde_calcule;
                
                if ($soldeDisponible < $nouveauMontant) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Solde insuffisant dans la caisse. Solde disponible: ' .
                                   number_format($soldeDisponible, 0, ',', ' ') . ' FCFA',
                    ], 400);
                }
            }

            // Mettre à jour le mouvement
            $mouvement->fill($validated);
            
            // Enregistrer qui a modifié et quand
            $mouvement->modified_by = auth()->id();
            $mouvement->modified_at = now();
            
            $mouvement->save();

            // Note: Le mouvement reste en attente, donc le solde ne sera pas modifié jusqu'à validation

            return response()->json([
                'success' => true,
                'message' => 'Mouvement modifié avec succès!',
                'mouvement' => $mouvement->load(['caisse', 'caissier', 'caisseDestination', 'modifiedBy']),
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du mouvement: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Valider ou rejeter un mouvement
     */
    public function valider($id, Request $request)
    {
        try {
            $mouvement = MouvementCaisse::findOrFail($id);
            $statut = $request->input('statut', 'valide');

            if (!in_array($statut, ['valide', 'rejete', 'annule'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Statut invalide.',
                ], 400);
            }

            // Si on valide, vérifier le solde pour les décaissements
            if ($statut === 'valide' && in_array($mouvement->type_mouvement, ['decaissement', 'sortie', 'avance'])) {
                $caisse = $mouvement->caisse;
                
                // Utiliser le solde calculé (solde_initial + mouvements validés) pour la vérification
                // Cela garantit que le solde_initial est pris en compte
                $soldeDisponible = $caisse->solde_calcule;
                
                if ($soldeDisponible < $mouvement->montant) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Solde insuffisant dans la caisse. Solde disponible: ' .
                                   number_format($soldeDisponible, 0, ',', ' ') . ' FCFA (Solde initial: ' .
                                   number_format($caisse->solde_initial, 0, ',', ' ') . ' FCFA)',
                    ], 400);
                }
            }

            // Si on rejette, le motif est OBLIGATOIRE
            if ($statut === 'rejete') {
                $motif = $request->input('motif');
                if (empty($motif) || trim($motif) === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Le motif de rejet est obligatoire. Veuillez indiquer la raison du rejet.',
                    ], 400);
                }
                // Enregistrer le motif de rejet
                $mouvement->motif = ($mouvement->motif ? $mouvement->motif . ' | ' : '') . 'REJET: ' . trim($motif);
            }

            // Si le mouvement était validé et qu'on change le statut, inverser l'effet
            if ($mouvement->statut === 'valide' && $statut !== 'valide') {
                // Inverser l'effet du mouvement
                $caisse = $mouvement->caisse;
                if (in_array($mouvement->type_mouvement, ['entree', 'encaissement'])) {
                    $caisse->solde_actuel -= $mouvement->montant;
                } elseif (in_array($mouvement->type_mouvement, ['sortie', 'decaissement', 'avance'])) {
                    $caisse->solde_actuel += $mouvement->montant;
                }
                $caisse->save();
            }

            // Appliquer le nouveau statut
            $mouvement->statut = $statut;
            $mouvement->save();

            // Si on valide maintenant, appliquer l'effet
            if ($statut === 'valide') {
                $mouvement->appliquerMouvement();
            }

            $action = $statut === 'valide' ? 'validé' : ($statut === 'rejete' ? 'rejeté' : 'annulé');

            return response()->json([
                'success' => true,
                'message' => "Mouvement {$action} avec succès!",
                'mouvement' => $mouvement->load(['caisse', 'caissier']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation: ' . $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Obtenir les statistiques des mouvements
     */
    public function statistiques(Request $request)
    {
        try {
            $query = MouvementCaisse::where('statut', 'valide');

            // Filtre par agence via la relation caisse (aligné avec index())
            $user = auth()->user();
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();

            if ($user && ! $user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    $query->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                        $caisseQuery->where('agence_id', $agenceId);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            } else {
                if (! empty($validAgencyIds)) {
                    $query->whereHas('caisse', function ($caisseQuery) use ($validAgencyIds) {
                        $caisseQuery->whereIn('agence_id', $validAgencyIds);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            // Filtrer par période si fournie
            if ($request->has('date_debut') && $request->date_debut) {
                $query->whereDate('date_operation', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && $request->date_fin) {
                $query->whereDate('date_operation', '<=', $request->date_fin);
            }

            // Filtrer par caisse si fournie
            if ($request->has('caisse_id') && $request->caisse_id) {
                $query->where('caisse_id', $request->caisse_id);
            }

            $stats = [
                'total_entrees' => $query->clone()->whereIn('type_mouvement', ['entree', 'encaissement'])->sum('montant'),
                'total_sorties' => $query->clone()->whereIn('type_mouvement', ['sortie', 'decaissement', 'avance'])->sum('montant'),
                'total_transferts' => $query->clone()->where('type_mouvement', 'transfert')->sum('montant'),
                'total_avances' => $query->clone()->where('type_mouvement', 'avance')->sum('montant'),
                'total_encaissements' => $query->clone()->whereIn('type_mouvement', ['encaissement', 'entree'])->sum('montant'),
                'total_decaissements' => $query->clone()->whereIn('type_mouvement', ['decaissement', 'sortie'])->sum('montant'),
                'nombre_entrees' => $query->clone()->whereIn('type_mouvement', ['entree', 'encaissement'])->count(),
                'nombre_sorties' => $query->clone()->whereIn('type_mouvement', ['sortie', 'decaissement', 'avance'])->count(),
                'nombre_transferts' => $query->clone()->where('type_mouvement', 'transfert')->count(),
                'nombre_encaissements' => $query->clone()->whereIn('type_mouvement', ['encaissement', 'entree'])->count(),
                'nombre_decaissements' => $query->clone()->whereIn('type_mouvement', ['decaissement', 'sortie'])->count(),
                'nombre_avances' => $query->clone()->where('type_mouvement', 'avance')->count(),
                'solde_net' => $query->clone()->whereIn('type_mouvement', ['entree', 'encaissement'])->sum('montant') -
                              $query->clone()->whereIn('type_mouvement', ['sortie', 'decaissement', 'avance'])->sum('montant'),
            ];

            // Formater les montants
            $stats['total_entrees_format'] = number_format($stats['total_entrees'], 0, ',', ' ') . ' FCFA';
            $stats['total_sorties_format'] = number_format($stats['total_sorties'], 0, ',', ' ') . ' FCFA';
            $stats['total_transferts_format'] = number_format($stats['total_transferts'], 0, ',', ' ') . ' FCFA';
            $stats['total_avances_format'] = number_format($stats['total_avances'], 0, ',', ' ') . ' FCFA';
            $stats['total_encaissements_format'] = number_format($stats['total_encaissements'], 0, ',', ' ') . ' FCFA';
            $stats['total_decaissements_format'] = number_format($stats['total_decaissements'], 0, ',', ' ') . ' FCFA';
            $stats['solde_net_format'] = number_format($stats['solde_net'], 0, ',', ' ') . ' FCFA';

            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des statistiques',
            ], 500);
        }
    }

    /**
     * Enregistrer une avance sur achat
     */
    public function storeAvance(AvanceAchatRequest $request)
    {
        try {
            $data = $request->validated();

            // Vérifier le solde de la caisse
            $caisse = Caisse::findOrFail($data['caisse_id']);

            // Utiliser le solde calculé (solde_initial + mouvements validés) pour la vérification
            $soldeDisponible = $caisse->solde_calcule;

            if ($soldeDisponible < $data['montant']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solde insuffisant dans la caisse. Solde disponible: ' .
                               number_format($soldeDisponible, 0, ',', ' ') . ' FCFA (Solde initial: ' .
                               number_format($caisse->solde_initial, 0, ',', ' ') . ' FCFA)',
                ], 400);
            }

            $mouvement = MouvementCaisse::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Avance sur achat enregistrée avec succès!',
                'mouvement' => $mouvement->load(['caisse', 'caissier']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement de l\'avance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enregistrer un encaissement.
     * Si document (code facture) est renseigné, crée un Paiement lié et met à jour SuiviCreance si applicable.
     */
    public function storeEncaissement(EncaissementRequest $request)
    {
        try {
            $data = $request->validated();

            $document = $data['document'] ?? null;
            $facturePourPaiement = null;
            if (!empty($document)) {
                $facturePourPaiement = Facture::where('code_facture', $document)->first();
                if (!$facturePourPaiement) {
                    $factureVenteDirect = FactureVenteDirect::where('code_facture', $document)->first();
                    if ($factureVenteDirect && !$factureVenteDirect->isDocumentCreance()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Ce document n\'est pas une créance. Les encaissements avec code facture ne peuvent être appliqués qu\'aux créances (factures en crédit / proformas / créances manuelles).',
                        ], 400);
                    }
                    $facturePourPaiement = $factureVenteDirect;
                }
            }

            DB::beginTransaction();

            $mouvement = MouvementCaisse::create($data);

            if (!empty($document) && $facturePourPaiement) {
                $facture = $facturePourPaiement;
                $montant = (float) $mouvement->montant;
                $dateOperation = $mouvement->date_operation instanceof \DateTimeInterface
                    ? Carbon::parse($mouvement->date_operation)
                    : Carbon::parse($mouvement->date_operation);

                $resteAvant = $facture->reste_a_payer;
                $resteApres = max(0, $resteAvant - $montant);
                $typePaiement = $resteApres < 2.0 ? 'paiement_final' : 'paiement_partiel';

                $modePaiementId = null;
                if ($facture->mode_paiement_id) {
                    $modePaiementId = $facture->mode_paiement_id;
                } else {
                    $modeActif = ModePaiement::where('actif', true)->first();
                    $modePaiementId = $modeActif ? $modeActif->id : null;
                }

                $paiementData = [
                    'montant' => $montant,
                    'mode_paiement_id' => $modePaiementId,
                    'type_paiement' => $typePaiement,
                    'reste_a_payer_avant' => $resteAvant,
                    'reste_a_payer_apres' => $resteApres,
                    'date_paiement' => $dateOperation->format('Y-m-d'),
                    'reference' => 'MC-' . ($mouvement->reference ?? $mouvement->id),
                    'date_validation' => now(),
                    'valide_par' => auth()->id(),
                    'utilisateur_id' => auth()->id(),
                ];

                if ($facture instanceof FactureVenteDirect) {
                    $paiementData['facture_vente_direct_id'] = $facture->id;
                    $paiementData['facture_id'] = null;
                    $suiviCreance = SuiviCreance::where('facture_id', $facture->id)->first();
                    if ($suiviCreance) {
                        $paiementData['suivi_creance_id'] = $suiviCreance->id;
                    }
                } else {
                    $paiementData['facture_id'] = $facture->id;
                    $paiementData['facture_vente_direct_id'] = null;
                }

                Paiement::create($paiementData);

                if ($facture instanceof FactureVenteDirect) {
                    $suiviCreance = SuiviCreance::where('facture_id', $facture->id)->first();
                    if ($suiviCreance) {
                        $nouveauReste = max(0, (float) $suiviCreance->montant_restant - $montant);
                        $toleranceArrondi = 2.0;
                        if ($nouveauReste < $toleranceArrondi) {
                            $nouveauReste = 0;
                        }
                        $totalPaye = (float) $suiviCreance->montant_initial - $nouveauReste;
                        $nouveauPourcentage = $suiviCreance->montant_initial > 0
                            ? round(($totalPaye / (float) $suiviCreance->montant_initial) * 100, 2)
                            : 0;
                        if ($nouveauReste == 0 && $suiviCreance->montant_initial > 0) {
                            $nouveauPourcentage = 100.00;
                        }
                        $suiviCreance->update([
                            'montant_restant' => $nouveauReste,
                            'pourcentage_paye' => $nouveauPourcentage,
                            'date_dernier_paiement' => $dateOperation,
                        ]);
                        $suiviCreance->updateStatut();
                    }
                } else {
                    $totalPaiements = $facture->paiements()->sum('montant');
                    $facture->update([
                        'avance' => $totalPaiements,
                        'dernier_versement' => $montant,
                        'date_dernier_versement' => $dateOperation,
                    ]);
                }

                Log::info('Paiement créé depuis encaissement caisse', [
                    'mouvement_id' => $mouvement->id,
                    'document' => $document,
                    'montant' => $montant,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Encaissement enregistré avec succès!',
                'mouvement' => $mouvement->load(['caisse', 'caissier']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'enregistrement de l\'encaissement', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement de l\'encaissement: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enregistrer un décaissement
     */
    public function storeDecaissement(DecaissementRequest $request)
    {
        try {
            $data = $request->validated();

            // Vérifier le solde de la caisse
            $caisse = Caisse::findOrFail($data['caisse_id']);

            // Utiliser le solde calculé (solde_initial + mouvements validés) pour la vérification
            $soldeDisponible = $caisse->solde_calcule;

            if ($soldeDisponible < $data['montant']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solde insuffisant dans la caisse. Solde disponible: ' .
                               number_format($soldeDisponible, 0, ',', ' ') . ' FCFA (Solde initial: ' .
                               number_format($caisse->solde_initial, 0, ',', ' ') . ' FCFA)',
                ], 400);
            }

            $mouvement = MouvementCaisse::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Décaissement enregistré avec succès!',
                'mouvement' => $mouvement->load(['caisse', 'caissier']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement du décaissement: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enregistrer un transfert entre caisses
     */
    public function storeTransfert(TransfertCaisseRequest $request)
    {
        try {
            $data = $request->validated();

            // Vérifier le solde de la caisse source
            $caisse = Caisse::findOrFail($data['caisse_id']);

            // Utiliser le solde calculé (solde_initial + mouvements validés) pour la vérification
            $soldeDisponible = $caisse->solde_calcule;

            if ($soldeDisponible < $data['montant']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solde insuffisant dans la caisse source. Solde disponible: ' .
                               number_format($soldeDisponible, 0, ',', ' ') . ' FCFA (Solde initial: ' .
                               number_format($caisse->solde_initial, 0, ',', ' ') . ' FCFA)',
                ], 400);
            }

            $mouvement = MouvementCaisse::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Transfert enregistré avec succès!',
                'mouvement' => $mouvement->load(['caisse', 'caissier', 'caisseDestination']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement du transfert: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer les documents disponibles pour référence (BC, Factures, Proformas, BL)
     * Utilisé pour le champ "document" dans les formulaires de mouvements de caisse
     */
    public function getDocumentsDisponibles(Request $request)
    {
        try {
            $agenceId = $request->query('agence_id');
            $documents = [];

            // Bons de commande (non annulés)
            $bonsCommande = BonCommande::with(['client', 'agence'])
                ->where('statut', '!=', 'annule')
                ->when($agenceId, function($query) use ($agenceId) {
                    $query->where('agence_id', $agenceId);
                })
                ->orderBy('date_bon_commande', 'desc')
                ->limit(50)
                ->get()
                ->map(function($bc) {
                    return [
                        'code' => $bc->code_bon_commande,
                        'type' => 'bon_commande',
                        'type_label' => 'Bon de commande',
                        'client' => $bc->client ? $bc->client->nom : ($bc->client_detail ?? 'N/A'),
                        'montant' => $bc->total_ttc,
                        'montant_format' => number_format($bc->total_ttc, 0, ',', ' ') . ' FCFA',
                        'date' => $bc->date_bon_commande->format('d/m/Y'),
                        'statut' => $bc->statut,
                        'agence' => $bc->agence ? $bc->agence->libelle : 'N/A',
                    ];
                });

            // Factures (validées ou en attente, non soldées uniquement). Reste à payer = total TTC − acompte − paiements − avoirs validés.
            $factures = Facture::with(['client', 'agence', 'paiements', 'avoirsValides'])
                ->whereIn('statut', ['validee', 'en_attente'])
                ->when($agenceId, function($query) use ($agenceId) {
                    $query->where('agence_id', $agenceId);
                })
                ->orderBy('date_facture', 'desc')
                ->limit(100)
                ->get()
                ->filter(function($facture) {
                    return $facture->reste_a_payer > 0;
                })
                ->take(50)
                ->map(function($facture) {
                    $resteAPayer = $facture->reste_a_payer;
                    return [
                        'code' => $facture->code_facture,
                        'type' => 'facture',
                        'type_label' => 'Facture',
                        'client' => $facture->client ? $facture->client->nom : ($facture->client_detail ?? 'N/A'),
                        'montant' => $facture->total_ttc,
                        'montant_format' => number_format($facture->total_ttc, 0, ',', ' ') . ' FCFA',
                        'reste_a_payer' => $resteAPayer,
                        'reste_a_payer_format' => number_format($resteAPayer, 0, ',', ' ') . ' FCFA',
                        'date' => $facture->date_facture->format('d/m/Y'),
                        'statut' => $facture->statut,
                        'agence' => $facture->agence ? $facture->agence->libelle : 'N/A',
                    ];
                })
                ->values(); // Réindexer le tableau après filter

            // Proformas (validés, non convertis)
            $proformas = Proforma::with(['client', 'agence'])
                ->where('statut', 'valide')
                ->where('converti', false)
                ->when($agenceId, function($query) use ($agenceId) {
                    $query->where('agence_id', $agenceId);
                })
                ->orderBy('date_proforma', 'desc')
                ->limit(50)
                ->get()
                ->map(function($proforma) {
                    return [
                        'code' => $proforma->code_proforma,
                        'type' => 'proforma',
                        'type_label' => 'Proforma',
                        'client' => $proforma->client ? $proforma->client->nom : ($proforma->client_detail ?? 'N/A'),
                        'montant' => $proforma->total_ttc,
                        'montant_format' => number_format($proforma->total_ttc, 0, ',', ' ') . ' FCFA',
                        'date' => $proforma->date_proforma->format('d/m/Y'),
                        'statut' => $proforma->statut,
                        'agence' => $proforma->agence ? $proforma->agence->libelle : 'N/A',
                    ];
                });

            // Bordereaux de livraison (validés)
            $bordereaux = BordereauLivraison::with(['client', 'agence'])
                ->where('statut', 'valide')
                ->when($agenceId, function($query) use ($agenceId) {
                    $query->where('agence_id', $agenceId);
                })
                ->orderBy('date_livraison', 'desc')
                ->limit(50)
                ->get()
                ->map(function($bl) {
                    return [
                        'code' => $bl->code_bordereau,
                        'type' => 'bordereau_livraison',
                        'type_label' => 'Bordereau de livraison',
                        'client' => $bl->client ? $bl->client->nom : ($bl->client_detail ?? 'N/A'),
                        'montant' => $bl->total_ttc,
                        'montant_format' => number_format($bl->total_ttc, 0, ',', ' ') . ' FCFA',
                        'date' => $bl->date_livraison->format('d/m/Y'),
                        'statut' => $bl->statut,
                        'agence' => $bl->agence ? $bl->agence->libelle : 'N/A',
                    ];
                });

            // Fusionner tous les documents
            $documents = [
                'bons_commande' => $bonsCommande,
                'factures' => $factures,
                'proformas' => $proformas,
                'bordereaux_livraison' => $bordereaux,
            ];

            return response()->json([
                'success' => true,
                'documents' => $documents,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des documents: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer le PDF du reçu d'encaissement ou de décaissement
     */
    public function printRecu($id)
    {
        try {
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $mouvement = MouvementCaisse::with(['caisse.agence', 'caissier'])->findOrFail($id);

            // Vérifier que c'est un encaissement ou un décaissement
            $isEncaissement = in_array($mouvement->type_mouvement, ['encaissement', 'entree']);
            $isDecaissement = in_array($mouvement->type_mouvement, ['decaissement', 'sortie']);
            
            if (!$isEncaissement && !$isDecaissement) {
                return response()->json([
                    'error' => 'Type de mouvement non supporté',
                    'message' => 'Seuls les encaissements et décaissements peuvent être imprimés'
                ], 400);
            }

            $entreprise = \App\Models\ParametreSociete::first();

            // Corriger le client pour les encaissements créance dont la facture provient d'un bordereau
            $description = $mouvement->description;
            if (str_contains($description ?? '', 'Encaissement créance') && $mouvement->document) {
                $facture = Facture::with('bordereauSource.client')
                    ->where('code_facture', $mouvement->document)
                    ->first();
                if ($facture && $facture->bordereauSource && $facture->bordereauSource->client) {
                    $correctClient = $facture->bordereauSource->client->nom;
                    $description = preg_replace(
                        '/(Client: ).+?( - Mode:)/',
                        '${1}' . $correctClient . '${2}',
                        $description
                    );
                }
            }
            $mouvement->description = $description;

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.recu-encaissement', [
                'mouvement' => $mouvement,
                'entreprise' => $entreprise,
                'date_generation' => now(),
                'isEncaissement' => $isEncaissement
            ]);

            $pdf->setPaper('a4', 'portrait');
            $typeLabel = $isEncaissement ? 'encaissement' : 'decaissement';
            $filename = 'recu_' . $typeLabel . '_' . ($mouvement->reference ?? $mouvement->id) . '_' . date('Y-m-d_His') . '.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de la génération du PDF reçu encaissement', [
                'mouvement_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les mouvements de la journée
     */
    public function mouvementsJournee(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            
            $query = MouvementCaisse::with(['caisse', 'caissier'])
                ->whereDate('date_operation', $date);

            // Filtre par agence
            $user = auth()->user();
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $query->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                        $caisseQuery->where('agence_id', $agenceId);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            // Filtres optionnels
            if ($request->has('caissier_id') && $request->caissier_id) {
                $query->where('caissier_id', $request->caissier_id);
            }

            if ($request->has('type_mouvement') && $request->type_mouvement) {
                $type = $request->type_mouvement;
                // Gérer la compatibilité avec les anciens types
                if ($type === 'encaissement') {
                    $query->whereIn('type_mouvement', ['encaissement', 'entree']);
                } elseif ($type === 'decaissement') {
                    $query->whereIn('type_mouvement', ['decaissement', 'sortie']);
                } else {
                    $query->where('type_mouvement', $type);
                }
            }

            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            $mouvements = $query->orderBy('date_operation', 'asc')->orderBy('id', 'asc')->get();

            // Calculer le solde initial de la journée (solde de la caisse au début de la journée)
            // On récupère le solde de la caisse et on soustrait tous les mouvements validés de la journée
            $soldeInitialJournee = null;
            $caissesTraitees = [];
            
            // Formater les données avec calcul des soldes
            $mouvements = $mouvements->map(function ($mouvement, $index) use (&$soldeInitialJournee, &$caissesTraitees) {
                $caisse = $mouvement->caisse;
                $caisseId = $caisse ? $caisse->id : null;
                
                // Calculer le solde initial pour cette caisse si pas encore fait
                // Pour une clôture journalière, le solde initial = solde final de la caisse à la fin de la journée précédente
                // C'est-à-dire : le solde calculé de la caisse au début du jour N (avant les mouvements du jour N)
                if ($caisseId && !isset($caissesTraitees[$caisseId])) {
                    $dateMouvement = $mouvement->date_operation->format('Y-m-d');
                    
                    // Le solde de fin de la journée précédente = solde calculé actuel - mouvements validés du jour actuel
                    $soldeCalculeActuel = (float)$caisse->solde_calcule;
                    
                    // Soustraire les mouvements validés de la journée actuelle
                    // Inclure les mouvements de cette caisse (source) et les transferts reçus (destination)
                    $mouvementsJournee = MouvementCaisse::where('caisse_id', $caisseId)
                        ->whereDate('date_operation', $dateMouvement)
                        ->where('statut', 'valide')
                        ->get()
                        ->sum(function ($mvt) {
                            if (in_array($mvt->type_mouvement, ['encaissement', 'entree'])) {
                                return $mvt->montant;
                            } elseif (in_array($mvt->type_mouvement, ['decaissement', 'sortie', 'avance'])) {
                                return -$mvt->montant;
                            } elseif ($mvt->type_mouvement === 'transfert') {
                                return -$mvt->montant; // Transfert émis (débit)
                            }
                            return 0;
                        });
                    
                    // Ajouter les transferts reçus de la journée actuelle (où cette caisse est destination)
                    $transfertsRecusJournee = MouvementCaisse::where('caisse_destination_id', $caisseId)
                        ->whereDate('date_operation', $dateMouvement)
                        ->where('type_mouvement', 'transfert')
                        ->where('statut', 'valide')
                        ->sum('montant');
                    
                    // Le solde initial = solde calculé actuel - mouvements de la journée
                    // mouvementsJournee est négatif pour les décaissements/transferts émis, positif pour encaissements
                    // transfertsRecusJournee est positif (crédit)
                    $soldeInitialJournee = $soldeCalculeActuel - $mouvementsJournee - $transfertsRecusJournee;
                    
                    $caissesTraitees[$caisseId] = $soldeInitialJournee;
                } else {
                    $soldeInitialJournee = $caissesTraitees[$caisseId] ?? 0;
                }
                
                // Le "Solde Initial" affiché = solde après l'opération précédente (cumul)
                // Partir du solde initial de la caisse au début de la journée
                $soldeInitialMouvement = $soldeInitialJournee;
                
                // Récupérer tous les mouvements précédents de cette caisse (même jour, avant ce mouvement)
                $mouvementsPrecedents = MouvementCaisse::where('caisse_id', $caisseId)
                    ->whereDate('date_operation', $mouvement->date_operation->format('Y-m-d'))
                    ->where('statut', 'valide')
                    ->where(function ($q) use ($mouvement) {
                        $q->where('date_operation', '<', $mouvement->date_operation)
                          ->orWhere(function ($q2) use ($mouvement) {
                              $q2->where('date_operation', '=', $mouvement->date_operation)
                                 ->where('id', '<', $mouvement->id);
                          });
                    })
                    ->get();
                
                // Appliquer les mouvements précédents pour obtenir le solde après l'opération précédente
                foreach ($mouvementsPrecedents as $mvtPrec) {
                    if (in_array($mvtPrec->type_mouvement, ['encaissement', 'entree'])) {
                        $soldeInitialMouvement += $mvtPrec->montant;
                    } elseif (in_array($mvtPrec->type_mouvement, ['decaissement', 'sortie', 'avance'])) {
                        $soldeInitialMouvement -= $mvtPrec->montant;
                    } elseif ($mvtPrec->type_mouvement === 'transfert') {
                        // Transfert émis : débit
                        $soldeInitialMouvement -= $mvtPrec->montant;
                    }
                }
                
                // Ajouter les transferts reçus précédents (où cette caisse est destination)
                $transfertsRecusPrecedents = MouvementCaisse::where('caisse_destination_id', $caisseId)
                    ->whereDate('date_operation', $mouvement->date_operation->format('Y-m-d'))
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')
                    ->where(function ($q) use ($mouvement) {
                        $q->where('date_operation', '<', $mouvement->date_operation)
                          ->orWhere(function ($q2) use ($mouvement) {
                              $q2->where('date_operation', '=', $mouvement->date_operation)
                                 ->where('id', '<', $mouvement->id);
                          });
                    })
                    ->sum('montant');
                
                $soldeInitialMouvement += $transfertsRecusPrecedents;
                
                // Calculer le solde final après ce mouvement (seulement si le mouvement est validé)
                $soldeFinalMouvement = $soldeInitialMouvement;
                if ($mouvement->statut === 'valide') {
                    if (in_array($mouvement->type_mouvement, ['encaissement', 'entree'])) {
                        $soldeFinalMouvement += $mouvement->montant;
                    } elseif (in_array($mouvement->type_mouvement, ['decaissement', 'sortie', 'avance'])) {
                        $soldeFinalMouvement -= $mouvement->montant;
                    } elseif ($mouvement->type_mouvement === 'transfert') {
                        if ($mouvement->caisse_id == $caisseId) {
                            // Transfert émis : débit
                            $soldeFinalMouvement -= $mouvement->montant;
                        } elseif ($mouvement->caisse_destination_id == $caisseId) {
                            // Transfert reçu : crédit
                            $soldeFinalMouvement += $mouvement->montant;
                        }
                    }
                }
                
                return [
                    'id' => $mouvement->id,
                    'heure' => $mouvement->date_operation->format('H:i'),
                    'caissier' => $mouvement->caissier ? $mouvement->caissier->nom_complet : 'N/A',
                    'type' => $mouvement->type_mouvement,
                    'libelle' => $mouvement->description ?? 'N/A',
                    'montant' => number_format((float)$mouvement->montant, 0, ',', ' ') . ' FCFA',
                    'montant_brut' => $mouvement->montant,
                    'solde_initial' => number_format($soldeInitialMouvement, 0, ',', ' ') . ' FCFA',
                    'solde_final' => number_format($soldeFinalMouvement, 0, ',', ' ') . ' FCFA',
                    'solde' => number_format($soldeFinalMouvement, 0, ',', ' ') . ' FCFA', // Pour compatibilité
                    'statut' => ucfirst($mouvement->statut),
                ];
            });

            return response()->json($mouvements);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des mouvements',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les statistiques de la journée
     */
    public function statistiquesJournee(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id'); // Filtrer par caisse si spécifié
            
            // Base query pour tous les mouvements (pas seulement validés)
            $queryAll = MouvementCaisse::whereDate('date_operation', $date);
            
            // Query pour les mouvements validés (pour les montants)
            $queryValides = MouvementCaisse::whereDate('date_operation', $date)
                ->where('statut', 'valide');

            // Filtre par caisse si spécifié
            if ($caisseId) {
                $queryAll->where('caisse_id', $caisseId);
                $queryValides->where('caisse_id', $caisseId);
            }

            // Filtre par agence
            $user = auth()->user();
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $queryAll->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                        $caisseQuery->where('agence_id', $agenceId);
                    });
                    $queryValides->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                        $caisseQuery->where('agence_id', $agenceId);
                    });
                } else {
                    $queryAll->whereRaw('1 = 0');
                    $queryValides->whereRaw('1 = 0');
                }
            }

            // Compter TOUS les mouvements (tous statuts)
            $nombreMouvements = $queryAll->count();

            // Calculer les montants seulement pour les mouvements validés
            $encaissements = (clone $queryValides)
                ->whereIn('type_mouvement', ['encaissement', 'entree'])
                ->sum('montant');

            $decaissements = (clone $queryValides)
                ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
                ->sum('montant');

            // Calculer le solde initial de la journée
            // Solde initial = solde de fin de la veille pour chaque caisse concernée par la clôture
            $soldeInitialJournee = 0;

            $queryCaisses = Caisse::where('statut', 'active');

            if ($caisseId) {
                $queryCaisses->where('id', $caisseId);
            } elseif ($user && ! $user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $queryCaisses->where('agence_id', $agenceId);
                } else {
                    $queryCaisses->whereRaw('1 = 0');
                }
            }
            
            $caisses = $queryCaisses->get();
            
            foreach ($caisses as $caisse) {
                // Le solde de fin de la journée précédente = solde calculé actuel - mouvements validés du jour actuel
                $soldeCalculeActuel = (float)$caisse->solde_calcule;
                
                // Calculer les mouvements validés de la journée actuelle pour cette caisse
                // Encaissements et entrées
                $encaissementsJournee = MouvementCaisse::where('caisse_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->whereIn('type_mouvement', ['encaissement', 'entree'])
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                // Décaissements, sorties et avances
                $decaissementsJournee = MouvementCaisse::where('caisse_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                // Transferts émis (caisse source)
                $transfertsEmisJournee = MouvementCaisse::where('caisse_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                // Transferts reçus (caisse destination)
                $transfertsRecusJournee = MouvementCaisse::where('caisse_destination_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                // Impact net des mouvements de la journée
                $impactMouvementsJournee = $encaissementsJournee - $decaissementsJournee - $transfertsEmisJournee + $transfertsRecusJournee;
                
                // Le solde initial = solde calculé actuel - impact des mouvements de la journée
                // Cela donne le solde de fin de la journée précédente
                $soldeInitialJournee += ($soldeCalculeActuel - $impactMouvementsJournee);
            }

            // Le solde final = solde initial + encaissements - décaissements
            $soldeFinJournee = $soldeInitialJournee + $encaissements - $decaissements;

            return response()->json([
                'encaissements' => number_format($encaissements, 0, ',', ' ') . ' FCFA',
                'encaissements_brut' => $encaissements,
                'decaissements' => number_format($decaissements, 0, ',', ' ') . ' FCFA',
                'decaissements_brut' => $decaissements,
                'solde_initial_journee' => number_format($soldeInitialJournee, 0, ',', ' ') . ' FCFA',
                'solde_initial_journee_brut' => $soldeInitialJournee,
                'solde_fin_journee' => number_format($soldeFinJournee, 0, ',', ' ') . ' FCFA',
                'solde_fin_journee_brut' => $soldeFinJournee,
                'nombre_mouvements' => $nombreMouvements,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des statistiques',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer le statut de la clôture
     */
    public function statutCloture(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id');
            
            $user = auth()->user();
            $agenceId = null;
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
            }
            
            if ($caisseId) {
                $caisse = Caisse::find($caisseId);
                if ($caisse) {
                    $agenceId = $caisse->agence_id;
                }
            }

            // Vérifier s'il existe une clôture validée pour cette date
            $queryCloture = ClotureJournaliere::whereDate('date_cloture', $date)
                ->where('statut', 'validee');
            
            if ($caisseId) {
                $queryCloture->where('caisse_id', $caisseId);
            } elseif ($agenceId) {
                $queryCloture->where(function ($q) use ($agenceId) {
                    $q->where('agence_id', $agenceId)
                      ->whereNull('caisse_id');
                });
            }
            
            $cloture = $queryCloture->with('validePar')->first();
            
            // Récupérer la dernière clôture validée
            $derniereCloture = ClotureJournaliere::where('statut', 'validee')
                ->orderBy('date_cloture', 'desc')
                ->orderBy('created_at', 'desc')
                ->with('validePar')
                ->first();
            
            $derniereClotureStr = 'Aucune clôture précédente';
            if ($derniereCloture) {
                $dateFormatee = \Carbon\Carbon::parse($derniereCloture->date_cloture)->format('d/m/Y');
                $validePar = $derniereCloture->validePar ? $derniereCloture->validePar->name : 'N/A';
                $derniereClotureStr = "{$dateFormatee} par {$validePar}";
            }
            
            return response()->json([
                'ouverte' => !$cloture, // Ouverte si aucune clôture validée
                'date' => \Carbon\Carbon::parse($date)->format('d/m/Y'),
                'cloturee' => !!$cloture,
                'cloture' => $cloture ? [
                    'id' => $cloture->id,
                    'date_validation' => $cloture->date_validation ? $cloture->date_validation->format('d/m/Y H:i') : null,
                    'valide_par' => $cloture->validePar ? $cloture->validePar->name : null,
                ] : null,
                'derniere_cloture' => $derniereClotureStr,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération du statut',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ouvrir la clôture journalière
     */
    public function ouvrirCloture(Request $request)
    {
        try {
            // Implémenter la logique d'ouverture de clôture
            // Pour l'instant, on retourne juste un succès
            return response()->json([
                'success' => true,
                'message' => 'Clôture ouverte avec succès',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de l\'ouverture de la clôture',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Fermer la clôture journalière
     */
    public function fermerCloture(Request $request)
    {
        try {
            // Implémenter la logique de fermeture de clôture
            // Pour l'instant, on retourne juste un succès
            return response()->json([
                'success' => true,
                'message' => 'Clôture fermée avec succès',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la fermeture de la clôture',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Détecter les écarts pour la clôture
     */
    public function detecterEcarts(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id');
            
            $user = auth()->user();
            $agenceId = null;
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
            }
            
            if ($caisseId) {
                $caisse = Caisse::find($caisseId);
                if (!$caisse) {
                    return response()->json([
                        'error' => 'Caisse introuvable'
                    ], 404);
                }
                $agenceId = $caisse->agence_id;
            }

            $queryCaisses = Caisse::where('statut', 'active');
            if ($caisseId) {
                $queryCaisses->where('id', $caisseId);
            } elseif ($agenceId) {
                $queryCaisses->where('agence_id', $agenceId);
            }
            
            $caisses = $queryCaisses->with('agence')->get();
            $ecarts = [];

            foreach ($caisses as $caisse) {
                // Calculer le solde théorique final
                $soldeActuel = (float)$caisse->solde_actuel;
                
                $sommeMouvementsJournee = MouvementCaisse::where('caisse_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->where('statut', 'valide')
                    ->get()
                    ->sum(function ($mvt) {
                        if (in_array($mvt->type_mouvement, ['encaissement', 'entree'])) {
                            return $mvt->montant;
                        } elseif (in_array($mvt->type_mouvement, ['decaissement', 'sortie', 'avance'])) {
                            return -$mvt->montant;
                        }
                        return 0;
                    });
                
                // Solde théorique = solde actuel (qui inclut déjà tous les mouvements validés)
                // Donc le solde théorique devrait être égal au solde actuel
                // Mais on veut vérifier s'il y a eu des mouvements non enregistrés
                // L'écart serait détecté si on compare avec un solde compté manuellement
                // Pour l'instant, on considère que le solde théorique = solde actuel
                // Un écart pourrait être détecté lors d'un rapprochement bancaire ou d'un comptage manuel
                
                // Pour détecter un écart, on doit avoir une référence externe (comptage manuel, relevé bancaire, etc.)
                // Pour l'instant, on retourne une structure vide, mais on la prépare pour l'avenir
                // L'utilisateur pourra saisir manuellement les écarts dans le frontend
                
                $ecarts[] = [
                    'caisse_id' => $caisse->id,
                    'caisse_nom' => $caisse->nom_caisse,
                    'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                    'solde_theorique' => $soldeActuel,
                    'solde_reel' => null, // À saisir manuellement
                    'ecart' => null, // À calculer après saisie
                    'justifie' => false,
                    'details' => '',
                    'note' => '', // Note d'information sur l'écart
                ];
            }

            return response()->json([
                'ecarts' => $ecarts,
                'date' => $date,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de la détection des écarts', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'error' => 'Erreur lors de la détection des écarts',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Valider la clôture journalière
     */
    public function validerCloture(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('Début validation clôture', [
            'date' => $request->input('date'),
            'caisse_id' => $request->input('caisse_id'),
            'ecarts' => $request->input('ecarts'),
        ]);

        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id'); // Optionnel : null pour clôture globale
            
            $user = auth()->user();
            if (!$user) {
                \Illuminate\Support\Facades\Log::warning('Validation clôture: utilisateur non authentifié');
                return response()->json([
                    'error' => 'Non authentifié'
                ], 401);
            }

            // Déterminer l'agence_id
            $agenceId = null;
            if ($caisseId) {
                $caisse = Caisse::find($caisseId);
                if (!$caisse) {
                    return response()->json([
                        'error' => 'Caisse introuvable'
                    ], 404);
                }
                $agenceId = $caisse->agence_id;
                
                // Vérifier les permissions
                if (!$user->canViewAllAgencies() && $user->getAgenceId() != $agenceId) {
                    return response()->json([
                        'error' => 'Vous n\'avez pas les permissions pour cette caisse'
                    ], 403);
                }
            } else {
                // Clôture globale
                if (!$user->canViewAllAgencies()) {
                    $agenceId = $user->getAgenceId();
                }
            }

            // Vérifier qu'il n'y a pas déjà une clôture pour cette date/caisse ou date/agence
            $queryClotureExistante = ClotureJournaliere::whereDate('date_cloture', $date)
                ->where('statut', 'validee');
            
            if ($caisseId) {
                $queryClotureExistante->where('caisse_id', $caisseId);
            } elseif ($agenceId) {
                $queryClotureExistante->where('agence_id', $agenceId)
                    ->whereNull('caisse_id');
            }
            
            if ($queryClotureExistante->exists()) {
                return response()->json([
                    'error' => 'Une clôture a déjà été validée pour cette date',
                    'message' => 'Vous ne pouvez pas valider deux clôtures pour la même date'
                ], 400);
            }

            // Vérifier que tous les mouvements de la journée sont validés
            $queryMouvements = MouvementCaisse::whereDate('date_operation', $date);
            if ($caisseId) {
                $queryMouvements->where('caisse_id', $caisseId);
            } elseif ($agenceId) {
                $queryMouvements->whereHas('caisse', function ($q) use ($agenceId) {
                    $q->where('agence_id', $agenceId);
                });
            }
            
            $mouvementsNonValides = $queryMouvements->clone()
                ->whereNotIn('statut', ['valide', 'rejete', 'annule'])
                ->count();
            
            if ($mouvementsNonValides > 0) {
                return response()->json([
                    'error' => 'Tous les mouvements doivent être validés avant de clôturer',
                    'message' => "Il reste {$mouvementsNonValides} mouvement(s) en attente"
                ], 400);
            }

            // Récupérer les statistiques
            $statsRequest = new Request(['date' => $date, 'caisse_id' => $caisseId]);
            $statsResponse = $this->statistiquesJournee($statsRequest);
            $stats = json_decode($statsResponse->getContent(), true);
            
            \Illuminate\Support\Facades\Log::info('Statistiques récupérées pour validation', [
                'date' => $date,
                'caisse_id' => $caisseId,
                'stats' => $stats,
            ]);
            
            if (isset($stats['error'])) {
                return response()->json([
                    'error' => 'Erreur lors de la récupération des statistiques',
                    'message' => $stats['message'] ?? $stats['error']
                ], 500);
            }

            // Récupérer les données détaillées
            $facturesRequest = new Request(['date' => $date, 'caisse_id' => $caisseId]);
            $facturesResponse = $this->facturesJournee($facturesRequest);
            $factures = json_decode($facturesResponse->getContent(), true);
            
            $encaissementsRequest = new Request(['date' => $date, 'caisse_id' => $caisseId]);
            $encaissementsResponse = $this->encaissementsParMode($encaissementsRequest);
            $encaissements = json_decode($encaissementsResponse->getContent(), true);
            
            $decaissementsRequest = new Request(['date' => $date, 'caisse_id' => $caisseId]);
            $decaissementsResponse = $this->decaissementsParNature($decaissementsRequest);
            $decaissements = json_decode($decaissementsResponse->getContent(), true);
            
            // Récupérer les IDs des mouvements
            $mouvementsIds = $queryMouvements->clone()
                ->where('statut', 'valide')
                ->pluck('id')
                ->toArray();

            // Créer l'enregistrement de clôture
            $donneesCloture = [
                'date_cloture' => $date,
                'agence_id' => $agenceId,
                'caisse_id' => $caisseId,
                'encaissements' => (float)($stats['encaissements_brut'] ?? 0),
                'decaissements' => (float)($stats['decaissements_brut'] ?? 0),
                'solde_initial' => (float)($stats['solde_initial_journee_brut'] ?? 0),
                'solde_final' => (float)($stats['solde_fin_journee_brut'] ?? 0),
                'nombre_mouvements' => (int)($stats['nombre_mouvements'] ?? 0),
                'statut' => 'validee',
                'valide_par' => $user->id,
                'date_validation' => now(),
                'donnees_factures' => $factures,
                'donnees_encaissements' => $encaissements,
                'donnees_decaissements' => $decaissements,
                'mouvements_ids' => $mouvementsIds,
                'ecarts' => $request->input('ecarts', []),
                'commentaire' => $request->input('commentaire'),
            ];
            
            \Illuminate\Support\Facades\Log::info('Données de clôture à créer', [
                'encaissements_brut' => $stats['encaissements_brut'] ?? 'N/A',
                'decaissements_brut' => $stats['decaissements_brut'] ?? 'N/A',
                'solde_initial_brut' => $stats['solde_initial_journee_brut'] ?? 'N/A',
                'solde_final_brut' => $stats['solde_fin_journee_brut'] ?? 'N/A',
                'nombre_mouvements' => $stats['nombre_mouvements'] ?? 'N/A',
                'donnees_cloture' => $donneesCloture,
            ]);
            
            $cloture = ClotureJournaliere::create($donneesCloture);
            
            \Illuminate\Support\Facades\Log::info('Clôture créée avec succès', [
                'cloture_id' => $cloture->id,
                'encaissements' => $cloture->encaissements,
                'decaissements' => $cloture->decaissements,
                'solde_initial' => $cloture->solde_initial,
                'solde_final' => $cloture->solde_final,
                'nombre_mouvements' => $cloture->nombre_mouvements,
            ]);

            // Loguer l'activité
            \App\Models\ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'validate',
                'model_type' => ClotureJournaliere::class,
                'model_id' => $cloture->id,
                'resource' => 'cloture_journaliere',
                'description' => "Clôture journalière validée pour le {$date}" . ($caisseId ? " (Caisse ID: {$caisseId})" : " (Global)"),
                'properties' => [
                    'date_cloture' => $date,
                    'caisse_id' => $caisseId,
                    'agence_id' => $agenceId,
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Clôture validée avec succès',
                'cloture' => $cloture->load(['caisse', 'agence', 'validePar']),
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de la validation de la clôture', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'error' => 'Erreur lors de la validation de la clôture',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer l'historique des clôtures validées
     */
    public function historiqueClotures(Request $request)
    {
        try {
            $user = auth()->user();
            $agenceId = null;
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
            }

            $query = ClotureJournaliere::where('statut', 'validee')
                ->with(['caisse', 'agence', 'validePar'])
                ->orderBy('date_cloture', 'desc')
                ->orderBy('created_at', 'desc');

            // Filtrer par agence si l'utilisateur ne peut pas voir toutes les agences
            if ($agenceId) {
                $query->where(function ($q) use ($agenceId) {
                    $q->where('agence_id', $agenceId)
                      ->orWhereNull('agence_id');
                });
            }

            // Limiter le nombre de résultats (optionnel)
            $limit = $request->input('limit', 50);
            $clotures = $query->limit($limit)->get();

            $historique = $clotures->map(function ($cloture) {
                return [
                    'id' => $cloture->id,
                    'date_cloture' => $cloture->date_cloture->format('Y-m-d'),
                    'date_cloture_formatee' => $cloture->date_cloture->format('d/m/Y'),
                    'agence' => $cloture->agence ? $cloture->agence->libelle : 'N/A',
                    'caisse' => $cloture->caisse ? $cloture->caisse->nom_caisse : 'Global',
                    'encaissements' => (float)$cloture->encaissements,
                    'decaissements' => (float)$cloture->decaissements,
                    'solde_initial' => (float)$cloture->solde_initial,
                    'solde_final' => (float)$cloture->solde_final,
                    'nombre_mouvements' => $cloture->nombre_mouvements,
                    'valide_par' => $cloture->validePar ? $cloture->validePar->name : 'N/A',
                    'date_validation' => $cloture->date_validation ? $cloture->date_validation->format('d/m/Y H:i') : null,
                    'commentaire' => $cloture->commentaire,
                ];
            });

            return response()->json([
                'historique' => $historique,
                'total' => $historique->count(),
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de la récupération de l\'historique des clôtures', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'error' => 'Erreur lors de la récupération de l\'historique',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les rapprochements de la journée
     */
    public function rapprochementsJournee(Request $request)
    {
        try {
            // Pour l'instant, on retourne un tableau vide
            // Vous pouvez implémenter la logique de rapprochement plus tard
            return response()->json([            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des rapprochements',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les factures de la journée (vente direct, à terme, conversion BL)
     */
    public function facturesJournee(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id');
            
            $user = auth()->user();
            $agenceId = null;
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
            }
            
            // Si une caisse est spécifiée, récupérer son agence_id pour filtrer les factures
            $agenceIdFiltre = $agenceId;
            if ($caisseId) {
                $caisse = Caisse::find($caisseId);
                if ($caisse) {
                    // Si l'utilisateur peut voir toutes les agences, utiliser l'agence de la caisse
                    // Sinon, vérifier que la caisse appartient à son agence
                    if ($user && $user->canViewAllAgencies()) {
                        $agenceIdFiltre = $caisse->agence_id;
                    } elseif ($agenceId && $caisse->agence_id != $agenceId) {
                        // L'utilisateur ne peut pas voir cette caisse
                        return response()->json([
                            'vente_direct' => [],
                            'terme' => [],
                        ]);
                    }
                }
            }

            // Factures vente direct
            $queryVenteDirect = FactureVenteDirect::with(['client', 'agence', 'lignes'])
                ->whereDate('date_facture', $date)
                ->where('statut', '!=', 'annulée');
            
            if ($agenceIdFiltre) {
                $queryVenteDirect->where('agence_id', $agenceIdFiltre);
            }
            
            // Filtrer par caisse si spécifié (via les mouvements de caisse liés aux factures)
            if ($caisseId) {
                $codesFacturesCaisse = MouvementCaisse::where('caisse_id', $caisseId)
                    ->whereDate('date_operation', $date)
                    ->whereNotNull('document')
                    ->pluck('document')
                    ->unique();
                
                if ($codesFacturesCaisse->count() > 0) {
                    $queryVenteDirect->whereIn('code_facture', $codesFacturesCaisse);
                } else {
                    // Aucune facture liée à cette caisse
                    $queryVenteDirect->whereRaw('1 = 0');
                }
            }

            $facturesVenteDirect = $queryVenteDirect->get()->map(function ($facture) {
                // Utiliser les accesseurs qui calculent automatiquement si null
                // Les accesseurs utilisent $this->articles qui est un alias de $this->lignes
                $montantHT = (float)($facture->total_ht ?? $facture->montant_ht ?? 0);
                $montantTTC = (float)($facture->total_ttc ?? $facture->montant_ttc ?? 0);
                
                // Si les montants sont 0 ou null, calculer depuis les lignes
                if (($montantHT == 0 || $montantHT == null) && $facture->lignes && $facture->lignes->count() > 0) {
                    $montantHT = (float)$facture->lignes->sum(function ($ligne) {
                        $totalLigne = $ligne->total_ligne_ht ?? $ligne->montant_ht ?? 0;
                        if ($totalLigne == 0) {
                            $totalLigne = ($ligne->quantite ?? 0) * ($ligne->prix_vente_ht ?? 0);
                            if ($ligne->remise && $ligne->remise > 0) {
                                $totalLigne = $totalLigne * (1 - ($ligne->remise / 100));
                            }
                        }
                        return $totalLigne;
                    });
                }
                
                if (($montantTTC == 0 || $montantTTC == null) && $facture->lignes && $facture->lignes->count() > 0) {
                    $montantTTC = (float)$facture->lignes->sum(function ($ligne) {
                        $totalLigne = $ligne->total_ligne_ttc ?? $ligne->montant_ttc ?? 0;
                        if ($totalLigne == 0) {
                            // Calculer depuis HT de la ligne
                            $htLigne = $ligne->total_ligne_ht ?? $ligne->montant_ht ?? (($ligne->quantite ?? 0) * ($ligne->prix_vente_ht ?? 0));
                            if ($ligne->remise && $ligne->remise > 0) {
                                $htLigne = $htLigne * (1 - ($ligne->remise / 100));
                            }
                            $tvaLigne = $htLigne * (($ligne->tva ?? 0) / 100);
                            $totalLigne = $htLigne + $tvaLigne;
                        }
                        return $totalLigne;
                    });
                    
                    // Si TTC est toujours 0 mais HT > 0, calculer depuis HT avec remise/escompte/TVA globale
                    if ($montantTTC == 0 && $montantHT > 0) {
                        $remise = $montantHT * (($facture->remise ?? 0) / 100);
                        $escompte = ($montantHT - $remise) * (($facture->escompte ?? 0) / 100);
                        $baseTVA = $montantHT - $remise - $escompte;
                        $tva = $baseTVA * (($facture->tva ?? 0) / 100);
                        $montantTTC = $baseTVA + $tva;
                    }
                }
                
                // Calculer TVA et Précompte
                $tva = $montantTTC - $montantHT;
                $precompte = (float)($facture->precompte ?? 0);
                
                return [
                    'id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'type' => 'vente_direct',
                    'type_label' => 'Vente Direct',
                    'client' => $facture->client ? $facture->client->nom : ($facture->client_detail ?? 'N/A'),
                    'date_facture' => $facture->date_facture->format('d/m/Y'),
                    'montant_ht' => $montantHT,
                    'montant_ttc' => $montantTTC,
                    'tva' => $tva,
                    'precompte' => $precompte,
                    'mode_paiement' => $facture->mode_paiement ?? 'N/A',
                    'statut' => $facture->statut,
                ];
            });

            // Factures à terme (table factures)
            $queryFactures = Facture::with(['client', 'agence', 'lignes'])
                ->whereDate('date_facture', $date)
                ->where('statut', '!=', 'annulee');
            
            if ($agenceIdFiltre) {
                $queryFactures->where('agence_id', $agenceIdFiltre);
            }
            
            // Filtrer par caisse si spécifié (via les mouvements de caisse liés aux factures)
            if ($caisseId) {
                $codesFacturesCaisse = MouvementCaisse::where('caisse_id', $caisseId)
                    ->whereDate('date_operation', $date)
                    ->whereNotNull('document')
                    ->pluck('document')
                    ->unique();
                
                if ($codesFacturesCaisse->count() > 0) {
                    $queryFactures->whereIn('code_facture', $codesFacturesCaisse);
                } else {
                    // Aucune facture liée à cette caisse
                    $queryFactures->whereRaw('1 = 0');
                }
            }

            $facturesTerme = $queryFactures->get()->map(function ($facture) {
                // Utiliser les accesseurs qui calculent automatiquement si null
                $montantHT = (float)($facture->total_ht ?? $facture->montant_ht ?? 0);
                $montantTTC = (float)($facture->total_ttc ?? $facture->montant_ttc ?? 0);
                
                // Si les montants sont 0 ou null, calculer depuis les lignes
                if (($montantHT == 0 || $montantHT == null) && $facture->lignes && $facture->lignes->count() > 0) {
                    $montantHT = (float)$facture->lignes->sum(function ($ligne) {
                        $totalLigne = $ligne->total_ligne_ht ?? $ligne->montant_ht ?? 0;
                        if ($totalLigne == 0) {
                            $totalLigne = ($ligne->quantite ?? 0) * ($ligne->prix_vente_ht ?? 0);
                            if ($ligne->remise && $ligne->remise > 0) {
                                $totalLigne = $totalLigne * (1 - ($ligne->remise / 100));
                            }
                        }
                        return $totalLigne;
                    });
                }
                
                if (($montantTTC == 0 || $montantTTC == null) && $facture->lignes && $facture->lignes->count() > 0) {
                    $montantTTC = (float)$facture->lignes->sum(function ($ligne) {
                        $totalLigne = $ligne->total_ligne_ttc ?? $ligne->montant_ttc ?? 0;
                        if ($totalLigne == 0) {
                            // Calculer depuis HT de la ligne
                            $htLigne = $ligne->total_ligne_ht ?? $ligne->montant_ht ?? (($ligne->quantite ?? 0) * ($ligne->prix_vente_ht ?? 0));
                            if ($ligne->remise && $ligne->remise > 0) {
                                $htLigne = $htLigne * (1 - ($ligne->remise / 100));
                            }
                            $tvaLigne = $htLigne * (($ligne->tva ?? 0) / 100);
                            $totalLigne = $htLigne + $tvaLigne;
                        }
                        return $totalLigne;
                    });
                    
                    // Si TTC est toujours 0 mais HT > 0, calculer depuis HT avec remise/escompte/TVA globale
                    if ($montantTTC == 0 && $montantHT > 0) {
                        $remise = $montantHT * (($facture->remise ?? 0) / 100);
                        $escompte = ($montantHT - $remise) * (($facture->escompte ?? 0) / 100);
                        $baseTVA = $montantHT - $remise - $escompte;
                        $tva = $baseTVA * (($facture->tva ?? 0) / 100);
                        $montantTTC = $baseTVA + $tva;
                    }
                }
                
                // Calculer TVA et Précompte
                $tva = $montantTTC - $montantHT;
                $precompte = (float)($facture->precompte ?? 0);
                
                return [
                    'id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'type' => 'terme',
                    'type_label' => 'Facture à Terme',
                    'client' => $facture->client ? $facture->client->nom : ($facture->acheteur ?? 'N/A'),
                    'date_facture' => $facture->date_facture->format('d/m/Y'),
                    'montant_ht' => $montantHT,
                    'montant_ttc' => $montantTTC,
                    'tva' => $tva,
                    'precompte' => $precompte,
                    'mode_paiement' => $facture->mode_paiement ?? 'N/A',
                    'statut' => $facture->statut,
                    'source_bordereau_id' => $facture->source_bordereau_id,
                ];
            });

            return response()->json([
                'vente_direct' => $facturesVenteDirect,
                'terme' => $facturesTerme,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des factures',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les encaissements par mode de paiement
     */
    public function encaissementsParMode(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id');
            
            $query = MouvementCaisse::with(['caisse', 'caissier'])
                ->whereDate('date_operation', $date)
                ->whereIn('type_mouvement', ['encaissement', 'entree'])
                ->where('statut', 'valide');

            // Filtre par caisse si spécifié
            if ($caisseId) {
                $query->where('caisse_id', $caisseId);
            }

            // Filtre par agence
            $user = auth()->user();
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $query->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                        $caisseQuery->where('agence_id', $agenceId);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            $mouvements = $query->get();

            // Extraire le mode de paiement de la description ou via les paiements
            $encaissementsParMode = [];
            $modesPaiement = ModePaiement::where('actif', true)->get()->keyBy('id');

            foreach ($mouvements as $mouvement) {
                $modePaiement = 'Non spécifié';
                $modePaiementId = null;

                // Essayer d'extraire le mode de paiement de la description
                if (preg_match('/Mode:\s*([^-\n]+)/i', $mouvement->description ?? '', $matches)) {
                    $modePaiement = trim($matches[1]);
                }

                // Essayer de trouver via le document (code facture)
                if ($mouvement->document && empty($modePaiement) || $modePaiement === 'Non spécifié') {
                    // Chercher directement dans les factures vente direct
                    $factureVD = FactureVenteDirect::where('code_facture', $mouvement->document)->first();
                    if ($factureVD) {
                        if ($factureVD->mode_paiement_id) {
                            $modePaiementObj = ModePaiement::find($factureVD->mode_paiement_id);
                            if ($modePaiementObj) {
                                $modePaiement = $modePaiementObj->libelle;
                                $modePaiementId = $factureVD->mode_paiement_id;
                            }
                        } elseif ($factureVD->mode_paiement) {
                            $modePaiement = $factureVD->mode_paiement;
                        }
                    } else {
                        // Chercher dans les factures à terme
                        $facture = Facture::where('code_facture', $mouvement->document)->first();
                        if ($facture) {
                            if ($facture->mode_paiement_id) {
                                $modePaiementObj = ModePaiement::find($facture->mode_paiement_id);
                                if ($modePaiementObj) {
                                    $modePaiement = $modePaiementObj->libelle;
                                    $modePaiementId = $facture->mode_paiement_id;
                                }
                            } elseif ($facture->mode_paiement) {
                                $modePaiement = $facture->mode_paiement;
                            }
                        } else {
                            // Chercher dans les paiements (pour les encaissements de créances)
                            $paiement = Paiement::whereHas('facture', function ($q) use ($mouvement) {
                                $q->where('code_facture', $mouvement->document);
                            })->orWhereHas('factureVenteDirect', function ($q) use ($mouvement) {
                                $q->where('code_facture', $mouvement->document);
                            })->whereDate('date_paiement', $date)->first();

                            if ($paiement && $paiement->modePaiement) {
                                $modePaiement = $paiement->modePaiement->libelle;
                                $modePaiementId = $paiement->mode_paiement_id;
                            }
                        }
                    }
                }

                if (!isset($encaissementsParMode[$modePaiement])) {
                    $encaissementsParMode[$modePaiement] = [
                        'mode_paiement' => $modePaiement,
                        'mode_paiement_id' => $modePaiementId,
                        'montant_total' => 0,
                        'nombre' => 0,
                        'mouvements' => []
                    ];
                }

                $encaissementsParMode[$modePaiement]['montant_total'] += $mouvement->montant;
                $encaissementsParMode[$modePaiement]['nombre']++;
                $encaissementsParMode[$modePaiement]['mouvements'][] = [
                    'id' => $mouvement->id,
                    'reference' => $mouvement->reference,
                    'document' => $mouvement->document,
                    'description' => $mouvement->description,
                    'montant' => $mouvement->montant,
                    'caissier' => $mouvement->caissier ? $mouvement->caissier->nom_complet : 'N/A',
                    'caisse' => $mouvement->caisse ? $mouvement->caisse->nom : 'N/A',
                    'heure' => $mouvement->date_operation->format('H:i'),
                ];
            }

            return response()->json(array_values($encaissementsParMode));
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des encaissements',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les décaissements par nature
     */
    public function decaissementsParNature(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id');
            
            $query = MouvementCaisse::with(['caisse', 'caissier'])
                ->whereDate('date_operation', $date)
                ->whereIn('type_mouvement', ['decaissement', 'sortie'])
                ->where('statut', 'valide');

            // Filtre par caisse si spécifié
            if ($caisseId) {
                $query->where('caisse_id', $caisseId);
            }

            // Filtre par agence
            $user = auth()->user();
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $query->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                        $caisseQuery->where('agence_id', $agenceId);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            $mouvements = $query->get();

            // Grouper par nature (motif ou description)
            $decaissementsParNature = [];

            foreach ($mouvements as $mouvement) {
                $nature = 'Non spécifié';
                
                // Utiliser le motif si disponible
                if ($mouvement->motif) {
                    $nature = $mouvement->motif;
                } elseif ($mouvement->description) {
                    // Extraire la nature de la description
                    $nature = $mouvement->description;
                }

                if (!isset($decaissementsParNature[$nature])) {
                    $decaissementsParNature[$nature] = [
                        'nature' => $nature,
                        'montant_total' => 0,
                        'nombre' => 0,
                        'mouvements' => []
                    ];
                }

                $decaissementsParNature[$nature]['montant_total'] += $mouvement->montant;
                $decaissementsParNature[$nature]['nombre']++;
                $decaissementsParNature[$nature]['mouvements'][] = [
                    'id' => $mouvement->id,
                    'reference' => $mouvement->reference,
                    'description' => $mouvement->description,
                    'montant' => $mouvement->montant,
                    'caissier' => $mouvement->caissier ? $mouvement->caissier->nom_complet : 'N/A',
                    'caisse' => $mouvement->caisse ? $mouvement->caisse->nom : 'N/A',
                    'heure' => $mouvement->date_operation->format('H:i'),
                ];
            }

            return response()->json(array_values($decaissementsParNature));
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des décaissements',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * État de synthèse récapitulatif
     */
    public function etatSynthese(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            
            $user = auth()->user();
            $agenceId = null;
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
            }

            // Totaux factures
            $queryFacturesVD = FactureVenteDirect::whereDate('date_facture', $date)
                ->where('statut', '!=', 'annulée');
            $queryFacturesT = Facture::whereDate('date_facture', $date)
                ->where('statut', '!=', 'annulee');
            
            if ($agenceId) {
                $queryFacturesVD->where('agence_id', $agenceId);
                $queryFacturesT->where('agence_id', $agenceId);
            }

            $totalFacturesVD = $queryFacturesVD->sum('total_ttc');
            $totalFacturesT = $queryFacturesT->sum('total_ttc');

            // Totaux encaissements par mode
            $encaissements = $this->encaissementsParMode($request);
            $encaissementsData = json_decode($encaissements->getContent(), true);
            $totalEncaissements = array_sum(array_column($encaissementsData, 'montant_total'));

            // Totaux décaissements par nature
            $decaissements = $this->decaissementsParNature($request);
            $decaissementsData = json_decode($decaissements->getContent(), true);
            $totalDecaissements = array_sum(array_column($decaissementsData, 'montant_total'));

            // Solde net
            $soldeNet = $totalEncaissements - $totalDecaissements;

            return response()->json([
                'date' => $date,
                'factures' => [
                    'vente_direct' => [
                        'total' => $totalFacturesVD,
                        'total_formatted' => number_format($totalFacturesVD, 0, ',', ' ') . ' FCFA',
                        'nombre' => $queryFacturesVD->count(),
                    ],
                    'terme' => [
                        'total' => $totalFacturesT,
                        'total_formatted' => number_format($totalFacturesT, 0, ',', ' ') . ' FCFA',
                        'nombre' => $queryFacturesT->count(),
                    ],
                    'total' => $totalFacturesVD + $totalFacturesT,
                    'total_formatted' => number_format($totalFacturesVD + $totalFacturesT, 0, ',', ' ') . ' FCFA',
                ],
                'encaissements' => [
                    'total' => $totalEncaissements,
                    'total_formatted' => number_format($totalEncaissements, 0, ',', ' ') . ' FCFA',
                    'par_mode' => $encaissementsData,
                ],
                'decaissements' => [
                    'total' => $totalDecaissements,
                    'total_formatted' => number_format($totalDecaissements, 0, ',', ' ') . ' FCFA',
                    'par_nature' => $decaissementsData,
                ],
                'solde_net' => [
                    'total' => $soldeNet,
                    'total_formatted' => number_format($soldeNet, 0, ',', ' ') . ' FCFA',
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération de l\'état de synthèse',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Arrêté des caisses
     */
    public function arreteCaisses(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            
            $user = auth()->user();
            $agenceId = null;
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
            }

            $queryCaisses = Caisse::where('statut', 'active');
            if ($agenceId) {
                $queryCaisses->where('agence_id', $agenceId);
            }

            $caisses = $queryCaisses->with('agence')->get();

            $arrete = [];

            foreach ($caisses as $caisse) {
                // Calculer le solde initial = solde final de la caisse à la fin de la journée précédente
                // C'est-à-dire : le solde calculé de la caisse au début du jour N (avant les mouvements du jour N)
                $soldeCalculeActuel = (float)$caisse->solde_calcule;
                
                // Soustraire les mouvements validés de la journée actuelle
                // Inclure les mouvements de cette caisse (source) et les transferts reçus (destination)
                $mouvementsJournee = MouvementCaisse::where('caisse_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->where('statut', 'valide')
                    ->get()
                    ->sum(function ($mvt) {
                        if (in_array($mvt->type_mouvement, ['encaissement', 'entree'])) {
                            return $mvt->montant;
                        } elseif (in_array($mvt->type_mouvement, ['decaissement', 'sortie', 'avance'])) {
                            return -$mvt->montant;
                        } elseif ($mvt->type_mouvement === 'transfert') {
                            return -$mvt->montant; // Transfert émis (débit)
                        }
                        return 0;
                    });
                
                // Ajouter les transferts reçus de la journée actuelle (où cette caisse est destination)
                $transfertsRecusJournee = MouvementCaisse::where('caisse_destination_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                // Le solde initial = solde calculé actuel - mouvements de la journée
                // mouvementsJournee est négatif pour les décaissements/transferts émis, positif pour encaissements
                // transfertsRecusJournee est positif (crédit)
                $soldeInitial = $soldeCalculeActuel - $mouvementsJournee - $transfertsRecusJournee;
                
                // Le solde final = solde initial + mouvements de la journée
                $mouvementsJournee = MouvementCaisse::where('caisse_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->where('statut', 'valide')
                    ->get()
                    ->sum(function ($mvt) {
                        if (in_array($mvt->type_mouvement, ['encaissement', 'entree'])) {
                            return $mvt->montant;
                        } elseif (in_array($mvt->type_mouvement, ['decaissement', 'sortie', 'avance'])) {
                            return -$mvt->montant;
                        } elseif ($mvt->type_mouvement === 'transfert') {
                            if ($mvt->caisse_id == $caisse->id) {
                                return -$mvt->montant; // Transfert émis
                            } elseif ($mvt->caisse_destination_id == $caisse->id) {
                                return $mvt->montant; // Transfert reçu
                            }
                        }
                        return 0;
                    });
                
                $soldeFinal = $soldeInitial + $mouvementsJournee;

                // Mouvements de la journée
                $mouvements = MouvementCaisse::where('caisse_id', $caisse->id)
                    ->whereDate('date_operation', $date)
                    ->with('caissier')
                    ->orderBy('date_operation', 'asc')
                    ->get()
                    ->map(function ($mvt) {
                        return [
                            'id' => $mvt->id,
                            'reference' => $mvt->reference,
                            'type' => $mvt->type_mouvement,
                            'description' => $mvt->description,
                            'montant' => $mvt->montant,
                            'statut' => $mvt->statut,
                            'caissier' => $mvt->caissier ? $mvt->caissier->nom_complet : 'N/A',
                            'heure' => $mvt->date_operation->format('H:i'),
                        ];
                    });

                $arrete[] = [
                    'caisse_id' => $caisse->id,
                    'caisse_nom' => $caisse->nom_caisse ?? $caisse->nom ?? 'Caisse non identifiée',
                    'nom_caisse' => $caisse->nom_caisse ?? $caisse->nom ?? 'Caisse non identifiée',
                    'agence' => $caisse->agence ? ($caisse->agence->libelle ?? $caisse->agence->nom ?? '') : '',
                    'agence_nom' => $caisse->agence ? ($caisse->agence->libelle ?? $caisse->agence->nom ?? '') : '',
                    'solde_initial' => $soldeInitial,
                    'solde_initial_formatted' => number_format($soldeInitial, 0, ',', ' ') . ' FCFA',
                    'solde_final' => $soldeFinal,
                    'solde_final_formatted' => number_format($soldeFinal, 0, ',', ' ') . ' FCFA',
                    'variation' => $sommeMouvementsJournee,
                    'variation_formatted' => number_format($sommeMouvementsJournee, 0, ',', ' ') . ' FCFA',
                    'nombre_mouvements' => $mouvements->count(),
                    'mouvements' => $mouvements,
                ];
            }

            return response()->json($arrete);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération de l\'arrêté des caisses',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Générer le rapport PDF de clôture journalière
     */
    public function genererRapportCloture(Request $request)
    {
        try {
            $date = $request->input('date', now()->format('Y-m-d'));
            $caisseId = $request->input('caisse_id');
            
            // Récupérer toutes les données nécessaires en appelant les méthodes directement
            $statsResponse = $this->statistiquesJournee($request);
            $stats = json_decode($statsResponse->getContent(), true);
            
            // Factures
            $facturesRequest = new Request(['date' => $date, 'caisse_id' => $caisseId]);
            $facturesResponse = $this->facturesJournee($facturesRequest);
            $factures = json_decode($facturesResponse->getContent(), true);
            
            // Encaissements
            $encaissementsRequest = new Request(['date' => $date, 'caisse_id' => $caisseId]);
            $encaissementsResponse = $this->encaissementsParMode($encaissementsRequest);
            $encaissements = json_decode($encaissementsResponse->getContent(), true);
            
            // Décaissements
            $decaissementsRequest = new Request(['date' => $date, 'caisse_id' => $caisseId]);
            $decaissementsResponse = $this->decaissementsParNature($decaissementsRequest);
            $decaissements = json_decode($decaissementsResponse->getContent(), true);
            
            // Synthèse
            $syntheseRequest = new Request(['date' => $date]);
            $syntheseResponse = $this->etatSynthese($syntheseRequest);
            $synthese = json_decode($syntheseResponse->getContent(), true);
            
            // Arrêté des caisses
            $arreteRequest = new Request(['date' => $date]);
            $arreteResponse = $this->arreteCaisses($arreteRequest);
            $arrete = json_decode($arreteResponse->getContent(), true);
            
            // Mouvements
            $mouvementsRequest = new Request(['date' => $date]);
            $mouvementsResponse = $this->mouvementsJournee($mouvementsRequest);
            $mouvements = json_decode($mouvementsResponse->getContent(), true);
            
            // Informations entreprise
            $entreprise = \App\Models\ParametreSociete::first();
            
            // Informations sur la caisse si spécifiée
            $caisseInfo = null;
            if ($caisseId) {
                $caisse = Caisse::with('agence')->find($caisseId);
                if ($caisse) {
                    $caisseInfo = [
                        'nom' => $caisse->nom_caisse,
                        'agence' => $caisse->agence ? $caisse->agence->libelle : 'N/A',
                    ];
                }
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.rapport-cloture', [
                'date' => $date,
                'stats' => $stats,
                'factures' => $factures,
                'encaissements' => $encaissements,
                'decaissements' => $decaissements,
                'synthese' => $synthese,
                'arrete' => $arrete,
                'mouvements' => $mouvements,
                'entreprise' => $entreprise,
                'caisseInfo' => $caisseInfo,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');
            
            $filename = 'rapport_cloture_' . $date . ($caisseId ? '_caisse_' . $caisseId : '') . '.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de la génération du rapport de clôture', [
                'date' => $date ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du rapport',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exporter les mouvements de caisse
     */
    public function export(Request $request, $format)
    {
        try {
            // Vérifier l'authentification
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les mouvements filtrés (même logique que index)
            $query = MouvementCaisse::with(['caisse', 'caissier', 'caisseDestination']);

            // Filtre par agence via la relation caisse
            $user = auth()->user();
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $query->whereHas('caisse', function ($caisseQuery) use ($agenceId) {
                        $caisseQuery->where('agence_id', $agenceId);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            // Appliquer les filtres
            if ($request->has('caisse_id') && $request->caisse_id) {
                $query->where('caisse_id', $request->caisse_id);
            }

            if ($request->has('type_mouvement') && $request->type_mouvement) {
                $type = $request->type_mouvement;
                if ($type === 'encaissement') {
                    $query->whereIn('type_mouvement', ['encaissement', 'entree']);
                } elseif ($type === 'decaissement') {
                    $query->whereIn('type_mouvement', ['decaissement', 'sortie']);
                } else {
                    $query->where('type_mouvement', $type);
                }
            }

            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('date_debut') && $request->date_debut) {
                $query->whereDate('date_operation', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && $request->date_fin) {
                $query->whereDate('date_operation', '<=', $request->date_fin);
            }

            if ($request->has('caissier_id') && $request->caissier_id) {
                $query->where('caissier_id', $request->caissier_id);
            }

            // Filtre par montant
            if ($request->has('montant_min') && $request->montant_min) {
                $query->where('montant', '>=', $request->montant_min);
            }

            if ($request->has('montant_max') && $request->montant_max) {
                $query->where('montant', '<=', $request->montant_max);
            }

            // Filtre par recherche (référence, description, document)
            if ($request->has('recherche') && $request->recherche) {
                $search = $request->recherche;
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'LIKE', '%' . $search . '%')
                      ->orWhere('description', 'LIKE', '%' . $search . '%')
                      ->orWhere('document', 'LIKE', '%' . $search . '%');
                });
            }

            $mouvements = $query->orderBy('date_operation', 'desc')->get();

            // Préparer les filtres pour l'affichage
            $filtres = [
                'caisse_id' => $request->caisse_id,
                'type_mouvement' => $request->type_mouvement,
                'statut' => $request->statut,
                'date_debut' => $request->date_debut,
                'date_fin' => $request->date_fin,
                'caissier_id' => $request->caissier_id,
                'montant_min' => $request->montant_min,
                'montant_max' => $request->montant_max,
                'recherche' => $request->recherche,
            ];

            // Séparer les mouvements validés pour les calculs de montants
            $mouvementsValides = $mouvements->where('statut', 'valide');

            // Calculer les statistiques
            // Pour les montants : seulement les mouvements validés
            // Pour les nombres : tous les mouvements (pour l'affichage)
            $stats = [
                'total' => $mouvements->count(),
                'encaissements' => $mouvementsValides->whereIn('type_mouvement', ['encaissement', 'entree'])->sum('montant'),
                'decaissements' => $mouvementsValides->whereIn('type_mouvement', ['decaissement', 'sortie'])->sum('montant'),
                'avances' => $mouvementsValides->where('type_mouvement', 'avance')->sum('montant'),
                'transferts' => $mouvementsValides->where('type_mouvement', 'transfert')->sum('montant'),
                'nombre_encaissements' => $mouvements->whereIn('type_mouvement', ['encaissement', 'entree'])->count(),
                'nombre_decaissements' => $mouvements->whereIn('type_mouvement', ['decaissement', 'sortie'])->count(),
                'nombre_avances' => $mouvements->where('type_mouvement', 'avance')->count(),
                'nombre_transferts' => $mouvements->where('type_mouvement', 'transfert')->count(),
            ];

            if ($format === 'pdf') {
                // Créer le log pour traçabilité
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des mouvements de caisse (PDF)",
                    properties: [
                        'format' => 'pdf',
                        'total_mouvements' => $mouvements->count(),
                        'exported_at' => now()->toISOString()
                    ]
                );

                $codeDocument = $log->code;
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                $entreprise = \App\Models\ParametreSociete::first();

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.mouvements-caisse', [
                    'mouvements' => $mouvements,
                    'stats' => $stats,
                    'entreprise' => $entreprise,
                    'code_document' => $codeDocument,
                    'filtres' => $filtres,
                    'date_generation' => now(),
                ]);

                $pdf->setPaper('a4', 'landscape');
                $filename = 'mouvements_caisse_' . $codeDocument . '.pdf';
                return $pdf->download($filename);
            }

            if ($format === 'excel' || $format === 'csv') {
                $filename = 'mouvements_caisse_' . date('Y-m-d_His') . '.csv';
                
                $headers = [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'Pragma' => 'no-cache',
                    'Expires' => '0'
                ];

                $callback = function () use ($mouvements) {
                    $file = fopen('php://output', 'w');
                    
                    // Ajouter BOM pour Excel UTF-8
                    fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

                    // En-têtes
                    fputcsv($file, [
                        'Référence',
                        'Date & Heure',
                        'Type',
                        'Caisse',
                        'Caissier',
                        'Document',
                        'Montant (FCFA)',
                        'Statut',
                        'Description',
                        'Motif'
                    ], ';');

                    // Données
                    foreach ($mouvements as $mouvement) {
                        $typeLabel = match($mouvement->type_mouvement) {
                            'encaissement', 'entree' => 'Encaissement',
                            'decaissement', 'sortie' => 'Décaissement',
                            'avance' => 'Avance',
                            'transfert' => 'Transfert',
                            default => ucfirst($mouvement->type_mouvement)
                        };

                        $statutLabel = match($mouvement->statut) {
                            'valide' => 'Validé',
                            'en_attente' => 'En attente',
                            'rejete' => 'Rejeté',
                            'annule' => 'Annulé',
                            default => ucfirst($mouvement->statut)
                        };

                        fputcsv($file, [
                            $mouvement->reference ?? '-',
                            $mouvement->date_operation->format('d/m/Y H:i'),
                            $typeLabel,
                            $mouvement->caisse ? $mouvement->caisse->nom_caisse : '-',
                            $mouvement->caissier ? $mouvement->caissier->nom_complet : '-',
                            $mouvement->document ?? '-',
                            number_format($mouvement->montant, 0, ',', ' '),
                            $statutLabel,
                            $mouvement->description ?? '-',
                            $mouvement->motif ?? '-'
                        ], ';');
                    }

                    fclose($file);
                };

                return response()->stream($callback, 200, $headers);
            }

            return response()->json(['error' => 'Format invalide'], 400);

        } catch (\Exception $e) {
            \Log::error('Erreur export mouvements caisse: ' . $e->getMessage(), [
                'format' => $format ?? 'unknown',
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de l\'export',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
