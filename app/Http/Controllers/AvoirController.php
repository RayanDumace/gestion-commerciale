<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Avoir;
use App\Models\LigneAvoir;
use App\Models\FactureVenteDirect;
use App\Models\Facture;
use App\Models\Client;
use App\Models\Article;
use App\Services\ComptabilisationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class AvoirController extends Controller
{
    /**
     * Afficher la liste des avoirs avec filtres
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Avoir::with([
                'client', 
                'facture', 
                'factureConvertie',
                'lignes.article',
                'creePar' => function($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function($query) {
                    $query->with('authenticatable');
                }
            ])
                ->orderBy('created_at', 'desc');

            // Filtre par agence via la facture associée
            // Les avoirs peuvent être liés à FactureVenteDirect ou Facture
            $user = auth()->user();
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            
            // Vérifier si la colonne facture_type existe
            $hasFactureTypeColumn = Schema::hasColumn('avoirs', 'facture_type');
            
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    // Filtrer par agence via la facture vente directe OU facture convertie
                    // Utiliser une sous-requête pour vérifier les deux tables
                    $query->where(function ($q) use ($agenceId, $hasFactureTypeColumn) {
                        // Avoirs liés à une FactureVenteDirect de cette agence
                        $q->whereExists(function ($subQuery) use ($agenceId, $hasFactureTypeColumn) {
                            $subQuery->select(DB::raw(1))
                                ->from('facture_vente_directs')
                                ->whereColumn('facture_vente_directs.id', 'avoirs.facture_reference');
                            
                            if ($hasFactureTypeColumn) {
                                $subQuery->whereRaw("(avoirs.facture_type = 'facture_vente_direct' OR avoirs.facture_type IS NULL)");
                            }
                            
                            $subQuery->where('facture_vente_directs.agence_id', $agenceId);
                        })
                        // OU avoirs liés à une Facture (convertie) de cette agence
                        ->orWhereExists(function ($subQuery) use ($agenceId, $hasFactureTypeColumn) {
                            $subQuery->select(DB::raw(1))
                                ->from('factures')
                                ->whereColumn('factures.id', 'avoirs.facture_reference');
                            
                            if ($hasFactureTypeColumn) {
                                $subQuery->whereRaw("(avoirs.facture_type = 'facture' OR avoirs.facture_type IS NULL)");
                            }
                            
                            $subQuery->where('factures.agence_id', $agenceId);
                        });
                    });
                } else {
                    // Si l'utilisateur n'a pas d'agence ou si l'agence est en construction, ne rien retourner
                    $query->whereRaw('1 = 0');
                }
            } else {
                // Pour les super admins/superviseurs, exclure les avoirs des agences en construction
                if (!empty($validAgencyIds)) {
                    $query->where(function ($q) use ($validAgencyIds, $hasFactureTypeColumn) {
                        // Avoirs avec FactureVenteDirect dans une agence valide
                        $q->whereExists(function ($subQuery) use ($validAgencyIds, $hasFactureTypeColumn) {
                            $subQuery->select(DB::raw(1))
                                ->from('facture_vente_directs')
                                ->whereColumn('facture_vente_directs.id', 'avoirs.facture_reference');
                            
                            if ($hasFactureTypeColumn) {
                                $subQuery->whereRaw("(avoirs.facture_type = 'facture_vente_direct' OR avoirs.facture_type IS NULL)");
                            }
                            
                            $subQuery->whereIn('facture_vente_directs.agence_id', $validAgencyIds);
                        })
                        // OU avoirs avec Facture (convertie) dans une agence valide
                        ->orWhereExists(function ($subQuery) use ($validAgencyIds, $hasFactureTypeColumn) {
                            $subQuery->select(DB::raw(1))
                                ->from('factures')
                                ->whereColumn('factures.id', 'avoirs.facture_reference');
                            
                            if ($hasFactureTypeColumn) {
                                $subQuery->whereRaw("(avoirs.facture_type = 'facture' OR avoirs.facture_type IS NULL)");
                            }
                            
                            $subQuery->whereIn('factures.agence_id', $validAgencyIds);
                        });
                    });
                } else {
                    // Si aucune agence valide, ne rien retourner
                    $query->whereRaw('1 = 0');
                }
            }

            if ($request->filled('agence_id')) {
                $this->appliquerFiltreAgenceSpecifique($query, (int) $request->agence_id, $hasFactureTypeColumn);
            }

            // Filtres
            if ($request->filled('client')) {
                $query->whereHas('client', function ($clientQuery) use ($request) {
                    $clientQuery->where('nom', 'like', "%{$request->client}%");
                });
            }

            if ($request->filled('numeroAvoir')) {
                $query->where('code_avoir', 'like', "%{$request->numeroAvoir}%");
            }

            if ($request->filled('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->filled('dateDebut')) {
                $query->whereDate('date_avoir', '>=', $request->dateDebut);
            }

            if ($request->filled('dateFin')) {
                $query->whereDate('date_avoir', '<=', $request->dateFin);
            }

            // Log pour déboguer
            Log::info('Chargement des avoirs', [
                'user_id' => $user ? $user->id : null,
                'can_view_all' => $user ? $user->canViewAllAgencies() : false,
                'valid_agencies' => $validAgencyIds,
                'total_before_paginate' => $query->count()
            ]);

            $avoirs = $query->paginate(15);

            Log::info('Avoirs paginés', [
                'total' => $avoirs->total(),
                'current_page' => $avoirs->currentPage(),
                'per_page' => $avoirs->perPage(),
                'count' => $avoirs->count()
            ]);

            // Formater les données pour le frontend
            $formattedAvoirs = $avoirs->getCollection()->map(function ($avoir) {
                return [
                    'id' => $avoir->id,
                    'code_avoir' => $avoir->code_avoir,
                    'numero_avoir' => $avoir->code_avoir,
                    'client_nom' => $avoir->client ? $avoir->client->nom : 'Client inconnu',
                    'client' => $avoir->client,
                    'date_avoir' => $avoir->date_avoir,
                    'created_at' => $avoir->created_at,
                    'montant_ht' => $avoir->montant_ht,
                    'montant_tva' => $avoir->montant_tva,
                    'montant_precompte' => $avoir->montant_precompte,
                    'montant_ttc' => $avoir->montant_ttc,
                    'statut' => $avoir->statut,
                    'motif' => $avoir->motif,
                    'cree_par_nom' => $avoir->cree_par_nom ?? '-',
                    'valide_par_nom' => $avoir->valide_par_nom ?? '-',
                    'annule_par_nom' => $avoir->annule_par_nom ?? '-',
                    'facture_reference' => ($avoir->facture ? $avoir->facture->code_facture : ($avoir->factureConvertie ? $avoir->factureConvertie->code_facture : 'N/A')),
                    'facture' => $avoir->facture ? [
                        'id' => $avoir->facture->id,
                        'code_facture' => $avoir->facture->code_facture,
                        'date_facture' => $avoir->facture->date_facture,
                        'total_ttc' => $avoir->facture->total_ttc,
                        'agence_id' => $avoir->facture->agence_id ?? null
                    ] : ($avoir->factureConvertie ? [
                        'id' => $avoir->factureConvertie->id,
                        'code_facture' => $avoir->factureConvertie->code_facture,
                        'date_facture' => $avoir->factureConvertie->date_facture,
                        'total_ttc' => $avoir->factureConvertie->total_ttc,
                        'agence_id' => $avoir->factureConvertie->agence_id ?? null
                    ] : null),
                    'lignes' => $avoir->lignes
                ];
            });

            return response()->json([
                'data' => $formattedAvoirs,
                'pagination' => [
                    'current_page' => $avoirs->currentPage(),
                    'last_page' => $avoirs->lastPage(),
                    'per_page' => $avoirs->perPage(),
                    'total' => $avoirs->total(),
                    'from' => $avoirs->firstItem(),
                    'to' => $avoirs->lastItem()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des avoirs', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Erreur lors du chargement des avoirs'], 500);
        }
    }

    /**
     * Créer un nouvel avoir
     */
    public function store(Request $request): JsonResponse
    {
        $avoir = null;

        try {
            // Récupérer la facture de référence (vente directe ou convertie) selon le type envoyé par le front
            // pour éviter de charger la mauvaise table quand les deux ont le même id (ex. id=1)
            $facture = null;
            $typeDemande = $request->get('facture_type', $request->get('type'));

            if ($typeDemande === 'convertie') {
                $facture = Facture::with(['lignes.article'])->find($request->facture_reference);
                if (!$facture) {
                    $facture = FactureVenteDirect::with(['lignes.article'])->find($request->facture_reference);
                }
            } else {
                $facture = FactureVenteDirect::with(['lignes.article'])->find($request->facture_reference);
                if (!$facture) {
                    $facture = Facture::with(['lignes.article'])->find($request->facture_reference);
                }
            }

            if (!$facture) {
                return response()->json([
                    'error' => 'Facture de référence non trouvée'
                ], 404);
            }
            
            // Si client_id n'est pas fourni dans la requête, utiliser celui de la facture
            $clientId = $request->client_id ?? $facture->client_id;
            
            // Validation : client_id est requis seulement si la facture a un client_id
            // La validation de facture_reference doit accepter les deux tables
            $validationRules = [
                'date_avoir' => 'required|date',
                'facture_reference' => 'required', // Validation personnalisée ci-dessous
                'motif' => 'required|string',
                'motif_specifique' => 'nullable|string',
                'montant_ht' => 'required|numeric|min:0',
                'montant_tva' => 'required|numeric|min:0',
                'montant_precompte' => 'required|numeric|min:0',
                'montant_ttc' => 'required|numeric|min:0',
                'montant_avoir_direct' => 'nullable|numeric|min:0',
                'donnees_motif' => 'nullable|array',
                'observations' => 'required|string|min:1',
                'lignes' => 'required|array|min:1',
                'lignes.*.article_id' => 'required|exists:articles,id',
                'lignes.*.quantite_avoir' => 'required|numeric|min:0',
                'lignes.*.prix_unitaire' => 'required|numeric|min:0',
                'lignes.*.prix_unitaire_corrige' => 'nullable|numeric|min:0',
                'lignes.*.montant_ht' => 'required|numeric|min:0',
                'lignes.*.taux_tva' => 'required|numeric|min:0',
                'lignes.*.taux_tva_corrige' => 'nullable|numeric|min:0',
                'lignes.*.montant_tva' => 'required|numeric|min:0',
                'lignes.*.pourcentage_remise' => 'nullable|numeric|min:0|max:100',
                'lignes.*.selectionne' => 'nullable|boolean'
            ];
            
            // Ajouter la validation client_id : nullable et exists seulement si non null
            // Utiliser sometimes pour que exists ne soit vérifié que si client_id est présent et non null
            $validationRules['client_id'] = 'nullable';
            if ($request->filled('client_id')) {
                $validationRules['client_id'] = 'nullable|exists:clients,id';
            }
            
            $request->validate($validationRules);

            // Type de facture pour filtrer les avoirs (évite de sommer avoirs d'une autre table)
            $factureType = $facture instanceof Facture ? 'facture' : 'facture_vente_direct';
            $hasFactureTypeColumn = Schema::hasColumn('avoirs', 'facture_type');

            // --- Vérification du reste avoirisable (montant TTC) ---
            $queryMontant = Avoir::where('facture_reference', $facture->id)
                ->where('statut', 'valide');
            
            if ($hasFactureTypeColumn) {
                $queryMontant->where('facture_type', $factureType);
            }
            
            $montantTtcDejaAvoirise = (float) $queryMontant->sum('montant_ttc');
            $totalTtcFacture = (float) ($facture->total_ttc ?? 0);
            $resteTtcAvoirisable = $totalTtcFacture - $montantTtcDejaAvoirise;

            Log::info('Validation montant TTC avoir', [
                'facture_id' => $facture->id,
                'total_ttc_facture' => $totalTtcFacture,
                'montant_ttc_deja_avoirise' => $montantTtcDejaAvoirise,
                'reste_ttc_avoirisable' => $resteTtcAvoirisable,
                'montant_ttc_demande' => $request->montant_ttc,
            ]);

            if ($resteTtcAvoirisable <= 0) {
                Log::warning('Tentative de créer un avoir sur facture entièrement avoirisée', [
                    'facture_id' => $facture->id,
                    'reste_ttc_avoirisable' => $resteTtcAvoirisable,
                ]);
                return response()->json([
                    'error' => 'Cette facture a déjà été entièrement avoirisée. Il n\'est pas possible de créer un nouvel avoir.',
                ], 400);
            }

            $montantTtcDemande = round((float) $request->montant_ttc, 2);
            $resteTtcArrondi = round($resteTtcAvoirisable, 2);

            // Les prix unitaires des lignes sont stockés avec une précision qui peut faire
            // varier leur somme de quelques centimes par rapport au total canonique de la facture.
            // Dans cette marge strictement bornée, ramener l'avoir au reste exact au lieu de le rejeter.
            $ecartArrondi = round($montantTtcDemande - $resteTtcArrondi, 2);
            if ($ecartArrondi > 0 && $ecartArrondi <= 0.05) {
                $request->merge([
                    'montant_tva' => round(max(0, (float) $request->montant_tva - $ecartArrondi), 2),
                    'montant_ttc' => $resteTtcArrondi,
                ]);
                $montantTtcDemande = $resteTtcArrondi;
            }

            $limiteTtc = $resteTtcArrondi;
            if (round($montantTtcDemande, 2) > $limiteTtc) {
                Log::warning('Montant avoir dépasse reste avoirisable', [
                    'facture_id' => $facture->id,
                    'montant_ttc_demande' => $montantTtcDemande,
                    'reste_ttc_avoirisable' => $resteTtcAvoirisable,
                ]);
                return response()->json([
                    'error' => 'Le montant de l\'avoir dépasse le montant restant pouvant être avoirisé sur cette facture (' . number_format(round($resteTtcAvoirisable, 2), 2, ',', ' ') . ' FCFA).',
                ], 400);
            }

            // --- Pour motif retour_article : vérification des quantités par article ---
            if ($request->motif === 'retour_article') {
                $quantitesDejaAvoiriseesParArticle = $this->getQuantitesDejaAvoiriseesPieces($facture->id, $factureType);
                $quantitesFacturePiecesParArticle = $this->getQuantitesFactureEnPieces($facture);

                Log::info('Validation quantités retour_article', [
                    'facture_id' => $facture->id,
                    'quantites_deja_avoirisees' => $quantitesDejaAvoiriseesParArticle,
                    'quantites_facture_pieces' => $quantitesFacturePiecesParArticle,
                    'lignes_demandees' => $request->lignes,
                ]);

                $quantitesDemandeesParArticle = [];
                foreach ($request->lignes as $ligne) {
                    $qte = (float) ($ligne['quantite_avoir'] ?? 0);
                    if ($qte <= 0) {
                        continue;
                    }
                    $articleId = (int) $ligne['article_id'];
                    $typeSaisie = $ligne['type_saisie_retour'] ?? 'piece';
                    $multiplicateur = (float) ($ligne['multiplicateur_retour'] ?? ($typeSaisie === 'pack' ? 24 : 1));
                    $qtePieces = $typeSaisie === 'pack' ? $qte * $multiplicateur : $qte;
                    $quantitesDemandeesParArticle[$articleId] = ($quantitesDemandeesParArticle[$articleId] ?? 0) + $qtePieces;
                }

                foreach ($quantitesDemandeesParArticle as $articleId => $qteDemandeePieces) {
                    $qteFacturePieces = (float) ($quantitesFacturePiecesParArticle[$articleId] ?? 0);
                    $qteDejaAvoiriseePieces = (float) ($quantitesDejaAvoiriseesParArticle[$articleId] ?? 0);
                    $qteRestanteAvoirisable = $qteFacturePieces - $qteDejaAvoiriseePieces;

                    Log::info('Vérification quantité article', [
                        'article_id' => $articleId,
                        'qte_demandee_pieces' => $qteDemandeePieces,
                        'qte_facture_pieces' => $qteFacturePieces,
                        'qte_deja_avoirisee_pieces' => $qteDejaAvoiriseePieces,
                        'qte_restante_avoirisable' => $qteRestanteAvoirisable,
                    ]);

                    // Vérifier que l'article existe sur la facture
                    if ($qteFacturePieces <= 0) {
                        $article = Article::find($articleId);
                        $designation = $article ? $article->nom : 'Article #' . $articleId;
                        return response()->json([
                            'error' => 'L\'article « ' . $designation . ' » n\'est pas présent sur cette facture.',
                        ], 400);
                    }

                    if ($qteDemandeePieces > $qteRestanteAvoirisable + 0.001) {
                        $article = Article::find($articleId);
                        $designation = $article ? $article->nom : 'Article #' . $articleId;
                        return response()->json([
                            'error' => 'La quantité en avoir pour l\'article « ' . $designation . ' » dépasse la quantité restante avoirisable (' . number_format($qteDejaAvoiriseePieces, 0, ',', ' ') . ' déjà avoirisée, ' . number_format($qteRestanteAvoirisable, 0, ',', ' ') . ' restante).',
                        ], 400);
                    }
                }
            }

            DB::beginTransaction();

            // Générer le code avoir : numéro de facture mais commencé par FA
            $codeFacture = $facture->code_facture;
            if (str_starts_with($codeFacture, 'FA')) {
                $codeAvoir = $codeFacture;
            } elseif (strpos($codeFacture, 'FV') === 0) {
                $codeAvoir = str_replace('FV', 'FA', $codeFacture);
            } elseif (strpos($codeFacture, 'FAC') === 0) {
                $codeAvoir = str_replace('FAC', 'FA', $codeFacture);
            } else {
                $codeAvoir = 'FA' . $codeFacture;
            }

            // Vérifier si le code avoir existe déjà et ajouter un suffixe si nécessaire
            $codeAvoirOriginal = $codeAvoir;
            $compteur = 1;
            while (Avoir::where('code_avoir', $codeAvoir)->exists()) {
                $codeAvoir = $codeAvoirOriginal . '-' . str_pad($compteur, 2, '0', STR_PAD_LEFT);
                $compteur++;
            }

            // Debug pour vérifier la génération du code
            Log::info('Génération du code avoir', [
                'code_facture_original' => $facture->code_facture,
                'code_avoir_genere' => $codeAvoir,
                'code_avoir_original' => $codeAvoirOriginal,
                'compteur' => $compteur - 1
            ]);

            // Utiliser le client_id de la facture si non fourni dans la requête
            $clientIdFinal = $clientId ?? $facture->client_id;
            
            // Créer l'avoir
            $avoirData = [
                'code_avoir' => $codeAvoir,
                'date_avoir' => $request->date_avoir,
                'client_id' => $clientIdFinal,
                'facture_reference' => $request->facture_reference,
                'motif' => $request->motif,
                'motif_specifique' => $request->motif_specifique,
                'montant_ht' => $request->montant_ht,
                'montant_tva' => $request->montant_tva,
                'montant_precompte' => $request->montant_precompte,
                'montant_ttc' => $request->montant_ttc,
                'montant_avoir_direct' => $request->montant_avoir_direct,
                'donnees_motif' => $request->donnees_motif,
                'observations' => $request->observations,
                'statut' => 'en_attente'
            ];

            // Ajouter facture_type seulement si la colonne existe
            if ($hasFactureTypeColumn) {
                $avoirData['facture_type'] = $factureType;
            }
            
            // Ajouter created_by seulement si le champ existe dans la table
            if (Schema::hasColumn('avoirs', 'created_by') && Auth::check()) {
                $avoirData['created_by'] = Auth::id(); // L'utilisateur connecté qui crée le document
            }

            $avoir = Avoir::create($avoirData);

            // Créer les lignes d'avoir
            foreach ($request->lignes as $ligne) {
                // Pour les motifs "remise_commerciale" et "autre", inclure même avec quantite_avoir = 0
                // Pour les autres motifs, seulement si quantite_avoir > 0
                if ($request->motif === 'remise_commerciale' || $request->motif === 'autre' || $ligne['quantite_avoir'] > 0) {
                    $ligneData = [
                        'article_id' => $ligne['article_id'],
                        'quantite_avoir' => $ligne['quantite_avoir'],
                        'prix_unitaire' => $ligne['prix_unitaire'],
                        'montant_ht' => $ligne['montant_ht'],
                        'taux_tva' => $ligne['taux_tva'],
                        'montant_tva' => $ligne['montant_ht'] * ($ligne['taux_tva'] / 100),
                        'taux_precompte' => $ligne['taux_precompte'] ?? 0,
                        'montant_precompte' => $ligne['montant_precompte'] ?? 0
                    ];

                    // Ajouter les champs optionnels selon le motif
                    if (isset($ligne['prix_unitaire_corrige'])) {
                        $ligneData['prix_unitaire_corrige'] = $ligne['prix_unitaire_corrige'];
                    }
                    if (isset($ligne['taux_tva_corrige'])) {
                        $ligneData['taux_tva_corrige'] = $ligne['taux_tva_corrige'];
                    }
                    if (isset($ligne['pourcentage_remise'])) {
                        $ligneData['pourcentage_remise'] = $ligne['pourcentage_remise'];
                    }
                    if (isset($ligne['selectionne'])) {
                        $ligneData['selectionne'] = $ligne['selectionne'];
                    }
                    
                    // Ajouter les champs pour le type de retour (pack/pièce)
                    // Toujours enregistrer ces champs pour les retours d'articles
                    if ($request->motif === 'retour_article') {
                        // Utiliser la valeur fournie ou 'piece' par défaut
                        $ligneData['type_saisie_retour'] = $ligne['type_saisie_retour'] ?? 'piece';
                        // Pour le multiplicateur, utiliser la valeur fournie ou calculer selon le type
                        if (isset($ligne['multiplicateur_retour']) && $ligne['multiplicateur_retour'] !== null) {
                            $ligneData['multiplicateur_retour'] = floatval($ligne['multiplicateur_retour']);
                        } else {
                            // Si pas de multiplicateur fourni, utiliser 1 pour 'piece' ou 24 pour 'pack'
                            $ligneData['multiplicateur_retour'] = ($ligneData['type_saisie_retour'] === 'pack') ? 24 : 1;
                        }
                    } else {
                        // Pour les autres motifs, utiliser les valeurs si fournies
                        if (isset($ligne['type_saisie_retour'])) {
                            $ligneData['type_saisie_retour'] = $ligne['type_saisie_retour'];
                        }
                        if (isset($ligne['multiplicateur_retour'])) {
                            $ligneData['multiplicateur_retour'] = floatval($ligne['multiplicateur_retour']);
                        }
                    }

                    $ligneCreee = $avoir->lignes()->create($ligneData);
                    Log::info('Ligne avoir créée', [
                        'avoir_id' => $avoir->id,
                        'ligne_id' => $ligneCreee->id,
                        'article_id' => $ligne['article_id'],
                        'quantite_avoir' => $ligne['quantite_avoir'],
                        'type_saisie_retour' => $ligneData['type_saisie_retour'] ?? 'non défini',
                        'multiplicateur_retour' => $ligneData['multiplicateur_retour'] ?? 'non défini',
                        'donnees_recues' => [
                            'type_saisie_retour' => $ligne['type_saisie_retour'] ?? 'non fourni',
                            'multiplicateur_retour' => $ligne['multiplicateur_retour'] ?? 'non fourni',
                        ],
                        'motif' => $request->motif,
                        'montant_ht' => $ligne['montant_ht']
                    ]);

                    // NOTE: Le stock sera modifié lors de la validation de l'avoir, pas lors de la création
                }
            }

            DB::commit();
            
            // Vérifier que created_by est bien enregistré
            $createdByFromDb = DB::table('avoirs')->where('id', $avoir->id)->value('created_by');
            Log::info('Avoir créé avec succès', [
                'id' => $avoir->id,
                'code_avoir' => $avoir->code_avoir,
                'created_by_in_data' => $avoirData['created_by'] ?? 'NOT SET',
                'created_by_in_model' => $avoir->created_by,
                'created_by_from_db' => $createdByFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('avoirs', 'created_by'),
            ]);
            
            // Recharger l'avoir avec toutes les relations nécessaires pour l'affichage
            $avoir->refresh();
            $avoir->load([
                'client',
                'facture',
                'lignes.article',
                'creePar' => function($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function($query) {
                    $query->with('authenticatable');
                }
            ]);
            
            Log::info('Avoir après rechargement avec relations', [
                'avoir_id' => $avoir->id,
                'created_by' => $avoir->created_by,
                'cree_par_nom' => $avoir->cree_par_nom,
                'creePar_loaded' => $avoir->relationLoaded('creePar'),
            ]);

            return response()->json([
                'message' => 'Avoir créé avec succès',
                'avoir' => $avoir
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            // Certaines installations historiques utilisent encore un moteur de table
            // non transactionnel. Nettoyer explicitement l'en-tête et ses éventuelles
            // lignes afin qu'un échec ne laisse jamais un avoir orphelin.
            if ($avoir && $avoir->exists) {
                try {
                    $avoir->lignes()->delete();
                    $avoir->delete();
                } catch (\Exception $cleanupException) {
                    Log::critical('Impossible de nettoyer un avoir incomplet', [
                        'avoir_id' => $avoir->id,
                        'erreur' => $cleanupException->getMessage(),
                    ]);
                }
            }

            Log::error('Erreur lors de la création de l\'avoir', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Erreur lors de la création de l\'avoir'], 500);
        }
    }

    /**
     * Valider un avoir
     */
    public function valider($id): JsonResponse
    {
        try {
            // Vérifier que l'utilisateur est authentifié
            if (!Auth::check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $user = Auth::user();

            // Log pour déboguer
            Log::info('Validation avoir - Vérification permissions', [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'is_super_admin' => $user->isSuperAdmin(),
                'has_role_super_admin' => $user->hasRole('super_admin'),
                'authenticatable_type' => $user->authenticatable_type,
                'has_permission_validate_avoirs' => $user->hasPermission('validate.avoirs'),
                'active_roles' => $user->activeRoles()->pluck('name')->toArray(),
            ]);

            // Vérifier que l'utilisateur a la permission de valider les avoirs
            // hasPermission() vérifie déjà si l'utilisateur est super admin
            if (!$user->hasPermission('validate.avoirs')) {
                Log::warning('Validation avoir refusée - Permission manquante', [
                    'user_id' => $user->id,
                    'permission_required' => 'validate.avoirs',
                ]);
                return response()->json([
                    'error' => 'Accès refusé. Vous n\'avez pas la permission de valider des avoirs. Permission requise: validate.avoirs'
                ], 403);
            }

            $avoir = Avoir::with([
                'lignes.article', 
                'facture.lignes',
                'factureConvertie.lignes',
                'facture' => function($query) {
                    $query->with('agence');
                },
                'factureConvertie' => function($query) {
                    $query->with('agence');
                },
                'client'
            ])->findOrFail($id);

            if ($avoir->statut !== 'en_attente') {
                return response()->json(['error' => 'Cet avoir ne peut pas être validé'], 400);
            }

            DB::beginTransaction();

            // 1. Gérer les mouvements de stock pour retour d'articles
            if ($avoir->motif === 'retour_article') {
                // Récupérer la facture (peut être FactureVenteDirect ou Facture)
                $facture = $avoir->facture ?? $avoir->factureConvertie;
                
                // Si la facture n'est pas chargée, essayer de la charger manuellement
                if (!$facture && $avoir->facture_reference) {
                    // Essayer d'abord FactureVenteDirect
                    $facture = \App\Models\FactureVenteDirect::with('lignes')->find($avoir->facture_reference);
                    if (!$facture) {
                        // Essayer Facture (convertie)
                        $facture = \App\Models\Facture::with('lignes')->find($avoir->facture_reference);
                    }
                }
                
                Log::info('✅ DÉBUT - Validation avoir avec retour d\'article', [
                    'avoir_id' => $avoir->id,
                    'code_avoir' => $avoir->code_avoir,
                    'motif' => $avoir->motif,
                    'statut_avant' => $avoir->statut,
                    'nombre_lignes' => $avoir->lignes->count(),
                    'facture_reference' => $avoir->facture_reference,
                    'facture_id' => $facture ? $facture->id : 'N/A',
                    'facture_type' => $avoir->facture ? 'FactureVenteDirect' : ($avoir->factureConvertie ? 'Facture' : ($facture ? get_class($facture) : 'Aucune')),
                    'facture_agence_id' => $facture ? ($facture->agence_id ?? 'N/A') : 'N/A',
                    'facture_loaded' => $facture ? true : false
                ]);

                foreach ($avoir->lignes as $ligne) {
                    Log::info('Traitement de la ligne d\'avoir', [
                        'ligne_id' => $ligne->id,
                        'article_id' => $ligne->article_id,
                        'quantite_avoir' => $ligne->quantite_avoir,
                        'stock_actuel_avant' => $ligne->article->stock_actuel
                    ]);

                    if ($ligne->quantite_avoir > 0) {
                        $article = $ligne->article;

                        // Calculer la quantité réelle en pièces en tenant compte du type de retour (pack/pièce)
                        $typeSaisieRetour = $ligne->type_saisie_retour ?? 'piece';
                        $multiplicateurRetour = floatval($ligne->multiplicateur_retour ?? 1);
                        
                        if ($typeSaisieRetour === 'pack') {
                            // Si c'est un pack, convertir en pièces en multipliant par le multiplicateur
                            // Si le multiplicateur est 1 (défaut), utiliser 24 (1 pack = 24 pièces)
                            $multiplicateurPack = ($multiplicateurRetour == 1) ? 24 : $multiplicateurRetour;
                            $quantiteEnPieces = $ligne->quantite_avoir * $multiplicateurPack;
                        } else {
                            // Si c'est déjà en pièces, la quantité est directement en pièces (pas de multiplication)
                            $quantiteEnPieces = $ligne->quantite_avoir;
                        }

                        Log::info('Conversion quantité retour en pièces', [
                            'ligne_id' => $ligne->id,
                            'quantite_avoir' => $ligne->quantite_avoir,
                            'type_saisie_retour' => $typeSaisieRetour,
                            'multiplicateur_retour' => $multiplicateurRetour,
                            'quantite_en_pieces' => $quantiteEnPieces
                        ]);

                        // Trouver le prix d'achat original depuis l'article ou la facture
                        $ligneFacture = null;
                        // Utiliser la facture déjà récupérée au début de la boucle
                        if ($facture && method_exists($facture, 'lignes')) {
                            // Si les lignes sont déjà chargées, utiliser la collection
                            if ($facture->relationLoaded('lignes')) {
                                $ligneFacture = $facture->lignes->firstWhere('article_id', $ligne->article_id);
                            } else {
                                // Sinon, faire une requête
                                $ligneFacture = $facture->lignes()
                                    ->where('article_id', $ligne->article_id)
                                    ->first();
                            }
                        }

                        // Utiliser le prix d'achat de l'article, sinon le prix de vente de la facture
                        $prixAchat = $ligne->article->prix_achat ??
                            ($ligneFacture ? ($ligneFacture->prix_vente_ht ?? $ligneFacture->prix_unitaire ?? null) : null) ??
                            $ligne->prix_unitaire;

                        Log::info('Prix d\'achat déterminé', [
                            'prix_achat_article' => $ligne->article->prix_achat,
                            'prix_achat_facture' => $ligneFacture ? $ligneFacture->prix_vente_ht : null,
                            'prix_achat_final' => $prixAchat
                        ]);

                        // Mettre à jour le stock (en pièces)
                        $stockAvant = $article->stock_actuel;
                        $nouveauStock = $article->stock_actuel + $quantiteEnPieces;

                        Log::info('Mise à jour du stock de l\'article', [
                            'article_id' => $article->id,
                            'stock_avant' => $stockAvant,
                            'quantite_ajoutee_pieces' => $quantiteEnPieces,
                            'stock_apres' => $nouveauStock
                        ]);

                        $article->update(['stock_actuel' => $nouveauStock]);

                        Log::info('Stock de l\'article mis à jour', [
                            'article_id' => $article->id,
                            'stock_apres_mise_a_jour' => $article->fresh()->stock_actuel
                        ]);

                        // Mettre à jour le stock dans la table stocks_par_agence
                        // Utiliser la facture déjà récupérée au début de la boucle
                        $entrepotId = $facture ? ($facture->agence_id ?? null) : null;
                        if (!$entrepotId) {
                            $entrepotId = 1; // Valeur par défaut si aucune agence trouvée
                        }
                        Log::info('Gestion du stock par entrepôt', [
                            'article_id' => $ligne->article_id,
                            'entrepot_id' => $entrepotId,
                            'quantite_avoir' => $ligne->quantite_avoir,
                            'type_saisie_retour' => $typeSaisieRetour,
                            'quantite_ajoutee_pieces' => $quantiteEnPieces
                        ]);

                        $stockParEntrepot = \App\Models\StockParEntrepot::firstOrCreate(
                            [
                                'article_id' => $ligne->article_id,
                                'entrepot_id' => $entrepotId
                            ],
                            [
                                'stock_actuel' => 0,
                                'stock_min' => $article->stock_min,
                                'stock_max' => $article->stock_max,
                                'seuil_alerte' => $article->seuil_alerte
                            ]
                        );

                        Log::info('Stock par entrepôt avant ajout', [
                            'stock_par_entrepot_id' => $stockParEntrepot->id,
                            'stock_actuel_avant' => $stockParEntrepot->stock_actuel
                        ]);

                        $stockParEntrepot->ajouterStock($quantiteEnPieces);

                        Log::info('Stock par entrepôt après ajout', [
                            'stock_par_entrepot_id' => $stockParEntrepot->id,
                            'stock_actuel_apres' => $stockParEntrepot->fresh()->stock_actuel
                        ]);

                        // Créer une entrée en stock dans le système entrees_stock
                        try {
                            // Vérifier si une entrée en stock existe déjà pour cet avoir
                            $entreeStockExistante = \App\Models\EntreeStock::where('numero', $avoir->code_avoir)->first();
                            
                            if ($entreeStockExistante) {
                                Log::info('Entrée en stock déjà existante pour cet avoir, réutilisation', [
                                    'avoir_id' => $avoir->id,
                                    'code_avoir' => $avoir->code_avoir,
                                    'entree_stock_id' => $entreeStockExistante->id
                                ]);
                                $entreeStock = $entreeStockExistante;
                            } else {
                                // Créer l'entrée principale
                                // Utiliser la facture déjà récupérée au début de la boucle
                                $factureCode = $facture ? $facture->code_facture : 'N/A';
                                $factureDate = $facture ? $facture->date_facture : $avoir->date_avoir;
                                $factureAgenceId = $facture ? ($facture->agence_id ?? null) : null;
                                
                                $entreeStock = \App\Models\EntreeStock::create([
                                    'numero' => $avoir->code_avoir,
                                    'date_entree' => $avoir->date_avoir,
                                    'motif' => 'Retour Client',
                                    'document_source' => 'Avoir ' . $avoir->code_avoir,
                                    'entrepot_id' => $factureAgenceId ?? $entrepotId ?? 1,
                                    'commentaire' => 'Retour d\'article suite à avoir validé',
                                    'statut' => 'validee', // Directement validée car l'avoir est déjà validé
                                    'valide_par' => Auth::id(), // Utilisateur connecté qui valide l'avoir
                                    'date_validation' => now(),
                                    // Champs spécifiques pour Retour Client
                                    'client' => $avoir->client->nom ?? 'Client inconnu',
                                    'numero_facture_client' => $factureCode,
                                    'date_facture_client' => $factureDate,
                                    'motif_retour' => $avoir->motif === 'erreur_facturation' ? 'erreur_commande' : 'autre', // Adapter selon le motif de l'avoir
                                    'etat_produit' => 'bon_etat', // Par défaut, pourrait être adapté
                                    'remise_stock_possible' => 'oui' // Par défaut
                                ]);
                            }

                            // Vérifier si la ligne d'entrée existe déjà
                            $ligneEntreeExistante = \App\Models\LigneEntreeStock::where('entree_stock_id', $entreeStock->id)
                                ->where('article_id', $ligne->article_id)
                                ->first();
                            
                            if (!$ligneEntreeExistante) {
                                // Créer la ligne d'entrée (en pièces)
                                \App\Models\LigneEntreeStock::create([
                                    'entree_stock_id' => $entreeStock->id,
                                    'article_id' => $ligne->article_id,
                                    'categorie_id' => $ligne->article->categorie_id,
                                    'quantite' => $quantiteEnPieces,
                                    'unite' => $ligne->article->unite ?? 'unité',
                                    'prix_achat' => $prixAchat,
                                    'montant_total_ht' => $quantiteEnPieces * $prixAchat,
                                    'date_peremption' => null // Pas de date de péremption pour les retours
                                ]);
                            }

                            Log::info('✅ Entrée en stock créée avec succès', [
                                'avoir_id' => $avoir->id,
                                'code_avoir' => $avoir->code_avoir,
                                'entree_stock_id' => $entreeStock->id,
                                'numero_entree' => $entreeStock->numero,
                                'article_id' => $ligne->article_id,
                                'article_nom' => $ligne->article->nom ?? 'N/A',
                                'quantite_pieces' => $quantiteEnPieces,
                                'quantite_avoir' => $ligne->quantite_avoir,
                                'type_saisie_retour' => $typeSaisieRetour,
                                'prix_achat' => $prixAchat,
                                'entrepot_id' => $entreeStock->entrepot_id
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Erreur lors de la création de l\'entrée en stock', [
                                'avoir_id' => $avoir->id,
                                'article_id' => $ligne->article_id,
                                'code_avoir' => $avoir->code_avoir,
                                'erreur' => $e->getMessage(),
                                'trace' => $e->getTraceAsString()
                            ]);
                            // Ne pas bloquer la validation de l'avoir si l'entrée de stock échoue
                            // L'avoir sera quand même validé et le stock mis à jour
                        }

                        // Créer un mouvement de stock dans la table mouvements_stock
                        try {
                            // Utiliser la facture déjà récupérée au début de la boucle
                            $agenceId = $facture ? ($facture->agence_id ?? null) : null;
                            
                            // Utiliser DB::table() car le modèle utilise entrepot_id mais la migration utilise agence_id
                            DB::table('mouvements_stock')->insert([
                                'type' => 'entrée',
                                'date' => $avoir->date_avoir,
                                'numero' => $avoir->code_avoir,
                                'article_id' => $ligne->article_id,
                                'agence_id' => $agenceId,
                                'quantite' => $quantiteEnPieces,
                                'prix_unitaire' => $prixAchat,
                                'montant_total_ht' => $quantiteEnPieces * $prixAchat,
                                'created_at' => now(),
                                'updated_at' => now()
                            ]);

                            Log::info('✅ Mouvement de stock créé avec succès', [
                                'avoir_id' => $avoir->id,
                                'code_avoir' => $avoir->code_avoir,
                                'article_id' => $ligne->article_id,
                                'article_nom' => $ligne->article->nom ?? 'N/A',
                                'quantite_pieces' => $quantiteEnPieces,
                                'type' => 'entrée',
                                'numero' => $avoir->code_avoir,
                                'agence_id' => $agenceId,
                                'prix_unitaire' => $prixAchat,
                                'montant_total_ht' => $quantiteEnPieces * $prixAchat
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Erreur lors de la création du mouvement de stock', [
                                'avoir_id' => $avoir->id,
                                'article_id' => $ligne->article_id,
                                'code_avoir' => $avoir->code_avoir,
                                'agence_id' => $agenceId,
                                'erreur' => $e->getMessage(),
                                'trace' => $e->getTraceAsString()
                            ]);
                            // Ne pas bloquer la validation de l'avoir si le mouvement de stock échoue
                        }

                        Log::info('Mouvement d\'entrée en stock créé pour retour d\'article', [
                            'avoir_id' => $avoir->id,
                            'article_id' => $ligne->article_id,
                            'quantite' => $ligne->quantite_avoir,
                            'prix_achat' => $prixAchat
                        ]);
                    }
                }
            }

            // 2. Générer et enregistrer les écritures comptables
            try {
                // S'assurer que la facture est chargée pour la comptabilisation
                if (!$avoir->relationLoaded('facture') && !$avoir->relationLoaded('factureConvertie')) {
                    $avoir->load(['facture', 'factureConvertie']);
                }
                
                $comptabilisationService = new ComptabilisationService();
                $ecritures = $comptabilisationService->genererEcrituresAvoir($avoir);
                $comptabilisationService->enregistrerEcritures($ecritures, null, 'avoir', $avoir->id);

                Log::info('Écritures comptables créées pour l\'avoir', [
                    'avoir_id' => $avoir->id,
                    'nombre_ecritures' => count($ecritures)
                ]);
            } catch (\Exception $e) {
                Log::warning('Avoir validé mais comptabilisation échouée', [
                    'avoir_id' => $avoir->id,
                    'erreur' => $e->getMessage()
                ]);
            }

            // 3. Mettre à jour le statut de l'avoir et enregistrer qui a validé
            $updateData = ['statut' => 'valide'];
            
            // Ajouter valide_par si la colonne existe
            if (Schema::hasColumn('avoirs', 'valide_par') && Auth::check()) {
                $updateData['valide_par'] = Auth::id();
            }
            
            $avoir->update($updateData);
            
            // Vérifier que valide_par est bien enregistré
            $valideParFromDb = DB::table('avoirs')->where('id', $avoir->id)->value('valide_par');
            Log::info('Avoir validé avec valide_par', [
                'avoir_id' => $avoir->id,
                'code_avoir' => $avoir->code_avoir,
                'valide_par_in_data' => $updateData['valide_par'] ?? 'NOT SET',
                'valide_par_in_model' => $avoir->valide_par,
                'valide_par_from_db' => $valideParFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('avoirs', 'valide_par'),
            ]);

            // 4. Mettre à jour le montant restant de la créance (SuiviCreance)
            try {
                // Récupérer la facture associée à l'avoir
                $factureAvoir = $avoir->facture ?? $avoir->factureConvertie;
                
                if ($factureAvoir && $avoir->facture_reference) {
                    // Chercher le SuiviCreance associé à cette facture
                    $suiviCreance = \App\Models\SuiviCreance::where('facture_id', $avoir->facture_reference)->first();
                    
                    if ($suiviCreance) {
                        // Calculer le nouveau montant restant en soustrayant le montant TTC de l'avoir
                        $montantAvoir = (float) $avoir->montant_ttc;
                        $nouveauMontantRestant = (float) $suiviCreance->montant_restant - $montantAvoir;
                        
                        // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
                        $toleranceArrondi = 2.0;
                        if ($nouveauMontantRestant < 0 || $nouveauMontantRestant < $toleranceArrondi) {
                            $nouveauMontantRestant = 0; // Éviter les valeurs négatives et les montants résiduels
                        }
                        
                        // Recalculer le pourcentage payé
                        // Total payé = montant initial - montant restant
                        $totalPaye = (float) $suiviCreance->montant_initial - $nouveauMontantRestant;
                        $nouveauPourcentage = $suiviCreance->montant_initial > 0 
                            ? round(($totalPaye / $suiviCreance->montant_initial) * 100, 2) 
                            : 0;
                        
                        // Si le reste est à 0, mettre le pourcentage à 100%
                        if ($nouveauMontantRestant == 0 && $suiviCreance->montant_initial > 0) {
                            $nouveauPourcentage = 100.00;
                        }
                        
                        // Mettre à jour le suivi de créance
                        $suiviCreance->update([
                            'montant_restant' => $nouveauMontantRestant,
                            'pourcentage_paye' => $nouveauPourcentage,
                        ]);
                        
                        // Mettre à jour le statut (marquer comme soldé si reste <= 0 ou < tolérance)
                        $suiviCreance->updateStatut();
                        
                        Log::info('SuiviCreance mis à jour après validation avoir', [
                            'suivi_creance_id' => $suiviCreance->id,
                            'facture_id' => $avoir->facture_reference,
                            'montant_avoir' => $montantAvoir,
                            'montant_restant_avant' => $suiviCreance->getOriginal('montant_restant'),
                            'montant_restant_apres' => $nouveauMontantRestant,
                            'pourcentage_paye_apres' => $nouveauPourcentage,
                            'nouveau_statut' => $suiviCreance->statut_suivi,
                        ]);
                    } else {
                        Log::warning('Aucun SuiviCreance trouvé pour la facture de l\'avoir', [
                            'avoir_id' => $avoir->id,
                            'facture_reference' => $avoir->facture_reference,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Erreur lors de la mise à jour du SuiviCreance après validation avoir', [
                    'avoir_id' => $avoir->id,
                    'erreur' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // Ne pas bloquer la validation de l'avoir si la mise à jour du suivi échoue
            }

            DB::commit();
            
            // Recharger l'avoir avec toutes les relations nécessaires pour l'affichage
            $avoir->refresh();
            $avoir->load([
                'client',
                'facture',
                'lignes.article',
                'creePar' => function($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function($query) {
                    $query->with('authenticatable');
                }
            ]);
            
            Log::info('Avoir après validation et rechargement', [
                'avoir_id' => $avoir->id,
                'code_avoir' => $avoir->code_avoir,
                'valide_par' => $avoir->valide_par,
                'valide_par_nom' => $avoir->valide_par_nom,
                'validePar_loaded' => $avoir->relationLoaded('validePar'),
            ]);

            return response()->json([
                'message' => 'Avoir validé avec succès',
                'avoir' => $avoir
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'avoir', [
                'avoir_id' => $id,
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Erreur lors de la validation'], 500);
        }
    }

    /**
     * Annuler un avoir
     */
    public function annuler(Request $request, $id): JsonResponse
    {
        try {
            $request->validate([
                'motif_annulation' => 'required|string|max:255'
            ]);

            $avoir = Avoir::with([
                'lignes.article',
                'facture',
                'factureConvertie',
                'client'
            ])->findOrFail($id);

            if ($avoir->statut === 'annule') {
                return response()->json(['error' => 'Cet avoir est déjà annulé'], 400);
            }

            DB::beginTransaction();

            // Remettre les articles en stock seulement si l'avoir était validé
            if ($avoir->statut === 'valide' && $avoir->motif === 'retour_article') {
                // Récupérer la facture (peut être FactureVenteDirect ou Facture)
                $facture = $avoir->facture ?? $avoir->factureConvertie;
                
                // Si la facture n'est pas chargée, essayer de la charger manuellement
                if (!$facture && $avoir->facture_reference) {
                    // Essayer d'abord FactureVenteDirect
                    $facture = \App\Models\FactureVenteDirect::find($avoir->facture_reference);
                    if (!$facture) {
                        // Essayer Facture (convertie)
                        $facture = \App\Models\Facture::find($avoir->facture_reference);
                    }
                }
                foreach ($avoir->lignes as $ligne) {
                    if ($ligne->quantite_avoir > 0) {
                        // Calculer la quantité réelle en pièces en tenant compte du type de retour (pack/pièce)
                        $typeSaisieRetour = $ligne->type_saisie_retour ?? 'piece';
                        $multiplicateurRetour = floatval($ligne->multiplicateur_retour ?? 1);
                        
                        if ($typeSaisieRetour === 'pack') {
                            // Si c'est un pack, convertir en pièces en multipliant par le multiplicateur
                            // Si le multiplicateur est 1 (défaut), utiliser 24 (1 pack = 24 pièces)
                            $multiplicateurPack = ($multiplicateurRetour == 1) ? 24 : $multiplicateurRetour;
                            $quantiteEnPieces = $ligne->quantite_avoir * $multiplicateurPack;
                        } else {
                            // Si c'est déjà en pièces, la quantité est directement en pièces (pas de multiplication)
                            $quantiteEnPieces = $ligne->quantite_avoir;
                        }

                        $article = Article::find($ligne->article_id);
                        $nouveauStock = $article->stock_actuel - $quantiteEnPieces;
                        $article->update(['stock_actuel' => $nouveauStock]);

                        // Retirer le stock de la table stocks_par_agence
                        // Utiliser la facture déjà récupérée au début de la boucle
                        $factureAgenceId = $facture ? ($facture->agence_id ?? null) : null;
                        
                        $stockParEntrepot = \App\Models\StockParEntrepot::where('article_id', $ligne->article_id)
                            ->where('entrepot_id', $factureAgenceId ?? 1)
                            ->first();

                        if ($stockParEntrepot) {
                            $stockParEntrepot->retirerStock($quantiteEnPieces);
                        }

                        // Supprimer le mouvement de stock créé lors de la validation
                        try {
                            DB::table('mouvements_stock')
                                ->where('numero', $avoir->code_avoir)
                                ->where('article_id', $ligne->article_id)
                                ->where('type', 'entrée')
                                ->delete();

                            Log::info('Mouvement de stock supprimé lors de l\'annulation de l\'avoir', [
                                'avoir_id' => $avoir->id,
                                'article_id' => $ligne->article_id,
                                'numero' => $avoir->code_avoir
                            ]);
                        } catch (\Exception $e) {
                            Log::warning('Erreur lors de la suppression du mouvement de stock', [
                                'avoir_id' => $avoir->id,
                                'article_id' => $ligne->article_id,
                                'erreur' => $e->getMessage()
                            ]);
                        }

                        Log::info('Stock remis à jour lors de l\'annulation de l\'avoir', [
                            'avoir_id' => $avoir->id,
                            'article_id' => $ligne->article_id,
                            'quantite_retiree_pieces' => $quantiteEnPieces,
                            'quantite_avoir' => $ligne->quantite_avoir,
                            'type_saisie_retour' => $typeSaisieRetour,
                            'nouveau_stock' => $nouveauStock
                        ]);
                    }
                }
            }

            // Générer et enregistrer les écritures de contre-passation seulement si l'avoir était validé
            if ($avoir->statut === 'valide') {
                try {
                    $comptabilisationService = new ComptabilisationService();
                    $ecritures = $comptabilisationService->genererEcrituresAnnulationAvoir($avoir);
                    $comptabilisationService->enregistrerEcritures($ecritures, null, 'annulation_avoir', $avoir->id);

                    Log::info('Écritures de contre-passation créées pour l\'annulation de l\'avoir', [
                        'avoir_id' => $avoir->id,
                        'nombre_ecritures' => count($ecritures)
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Avoir annulé mais comptabilisation échouée', [
                        'avoir_id' => $avoir->id,
                        'erreur' => $e->getMessage()
                    ]);
                }
            }

            $updateData = [
                'statut' => 'annule',
                'date_annulation' => now(),
                'motif_annulation' => $request->motif_annulation
            ];
            
            // Ajouter annule_par si la colonne existe
            if (Schema::hasColumn('avoirs', 'annule_par') && Auth::check()) {
                $updateData['annule_par'] = Auth::id();
            }
            
            $avoir->update($updateData);
            
            // Vérifier que annule_par est bien enregistré
            $annuleParFromDb = DB::table('avoirs')->where('id', $avoir->id)->value('annule_par');
            Log::info('Avoir annulé avec succès', [
                'avoir_id' => $avoir->id,
                'code_avoir' => $avoir->code_avoir,
                'annule_par_in_data' => $updateData['annule_par'] ?? 'NOT SET',
                'annule_par_in_model' => $avoir->annule_par,
                'annule_par_from_db' => $annuleParFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('avoirs', 'annule_par'),
            ]);

            DB::commit();
            
            // Recharger l'avoir avec toutes les relations nécessaires pour l'affichage
            $avoir->refresh();
            $avoir->load([
                'client',
                'facture',
                'lignes.article',
                'creePar' => function($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function($query) {
                    $query->with('authenticatable');
                }
            ]);
            
            Log::info('Avoir après annulation et rechargement', [
                'avoir_id' => $avoir->id,
                'code_avoir' => $avoir->code_avoir,
                'annule_par' => $avoir->annule_par,
                'annule_par_nom' => $avoir->annule_par_nom,
                'annulePar_loaded' => $avoir->relationLoaded('annulePar'),
            ]);

            return response()->json([
                'message' => 'Avoir annulé avec succès',
                'avoir' => $avoir
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'avoir', [
                'avoir_id' => $id,
                'erreur' => $e->getMessage()
            ]);
            return response()->json(['error' => 'Erreur lors de l\'annulation'], 500);
        }
    }

    /**
     * Afficher les détails d'un avoir
     */
    public function update(Request $request, $id): JsonResponse
    {
        $avoir = Avoir::with('lignes')->findOrFail($id);
        if ($avoir->statut !== 'en_attente') {
            return response()->json(['error' => 'Seul un avoir en attente peut être modifié.'], 422);
        }

        $validated = $request->validate([
            'date_avoir' => 'required|date',
            'client_id' => 'nullable|exists:clients,id',
            'facture_reference' => 'required',
            'motif' => 'required|string',
            'motif_specifique' => 'nullable|string',
            'montant_ht' => 'required|numeric|min:0',
            'montant_tva' => 'required|numeric|min:0',
            'montant_precompte' => 'required|numeric|min:0',
            'montant_ttc' => 'required|numeric|min:0',
            'montant_avoir_direct' => 'nullable|numeric|min:0',
            'donnees_motif' => 'nullable|array',
            'observations' => 'required|string|min:1',
            'lignes' => 'required|array|min:1',
            'lignes.*.article_id' => 'required|exists:articles,id',
            'lignes.*.quantite_avoir' => 'required|numeric|min:0',
            'lignes.*.prix_unitaire' => 'required|numeric|min:0',
            'lignes.*.prix_unitaire_corrige' => 'nullable|numeric|min:0',
            'lignes.*.montant_ht' => 'required|numeric|min:0',
            'lignes.*.taux_tva' => 'required|numeric|min:0',
            'lignes.*.taux_tva_corrige' => 'nullable|numeric|min:0',
            'lignes.*.montant_tva' => 'required|numeric|min:0',
            'lignes.*.taux_precompte' => 'nullable|numeric|min:0',
            'lignes.*.montant_precompte' => 'nullable|numeric|min:0',
            'lignes.*.pourcentage_remise' => 'nullable|numeric|min:0|max:100',
            'lignes.*.selectionne' => 'nullable|boolean',
            'lignes.*.type_saisie_retour' => 'nullable|in:piece,pack',
            'lignes.*.multiplicateur_retour' => 'nullable|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($avoir, $validated) {
            $avoir->update(collect($validated)->except('lignes')->all());
            $avoir->lignes()->delete();
            foreach ($validated['lignes'] as $ligne) {
                $avoir->lignes()->create([
                    ...$ligne,
                    'montant_tva' => $ligne['montant_tva'],
                    'type_saisie_retour' => $ligne['type_saisie_retour'] ?? 'piece',
                    'multiplicateur_retour' => $ligne['multiplicateur_retour'] ?? 1,
                ]);
            }
        });

        return response()->json([
            'message' => 'Avoir modifié avec succès.',
            'avoir' => $avoir->fresh(['client', 'facture', 'factureConvertie', 'lignes.article']),
        ]);
    }

    /**
     * Afficher les détails d'un avoir
     */
    public function show($id): JsonResponse
    {
        try {
            $avoir = Avoir::with(['client', 'facture', 'factureConvertie', 'lignes.article'])->findOrFail($id);
            return response()->json($avoir);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Avoir non trouvé'], 404);
        }
    }

    /**
     * Obtenir les statistiques des avoirs
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            $query = Avoir::query();
            $this->appliquerRestrictionsAgencesAvoirs($query, $request);
            $this->appliquerFiltresAvoirs($query, $request);

            $stats = [
                'totalAvoirs' => (clone $query)->count(),
                'montantHT' => (clone $query)->sum('montant_ht'),
                'montantTVA' => (clone $query)->sum('montant_tva'),
                'montantPrecompte' => (clone $query)->sum('montant_precompte'),
                'montantTTC' => (clone $query)->sum('montant_ttc'),
                'montantTotal' => (clone $query)->sum('montant_ttc'),
                'enAttente' => (clone $query)->where('statut', 'en_attente')->count(),
                'valides' => (clone $query)->where('statut', 'valide')->count()
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques', [
                'erreur' => $e->getMessage()
            ]);
            return response()->json(['error' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    /**
     * Obtenir les factures d'un client (vente directe et converties)
     */
    public function facturesClient($clientId): JsonResponse
    {
        try {
            // Factures vente directe
            $facturesVenteDirect = FactureVenteDirect::where('client_id', $clientId)
                ->whereIn('statut', ['validee', 'validée']) // Accepter les deux formats
                ->select('id', 'code_facture', 'date_facture', 'total_ht', 'total_ttc')
                ->orderBy('date_facture', 'desc')
                ->get()
                ->map(function ($facture) {
                    return [
                        'id' => $facture->id,
                        'code_facture' => $facture->code_facture,
                        'date_facture' => $facture->date_facture,
                        'total_ht' => $facture->total_ht,
                        'total_ttc' => $facture->total_ttc,
                        'type' => 'vente_direct'
                    ];
                });

            // Factures converties (depuis bordereaux, proformas, etc.)
            $facturesConverties = Facture::where('client_id', $clientId)
                ->whereIn('statut', ['validee', 'validée'])
                ->select('id', 'code_facture', 'date_facture', 'total_ht', 'total_ttc')
                ->orderBy('date_facture', 'desc')
                ->get()
                ->map(function ($facture) {
                    return [
                        'id' => $facture->id,
                        'code_facture' => $facture->code_facture,
                        'date_facture' => $facture->date_facture,
                        'total_ht' => $facture->total_ht,
                        'total_ttc' => $facture->total_ttc,
                        'type' => 'convertie'
                    ];
                });

            // Combiner et trier par date décroissante
            $toutesFactures = $facturesVenteDirect->concat($facturesConverties)
                ->sortByDesc('date_facture')
                ->values();

            return response()->json($toutesFactures);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des factures client', [
                'client_id' => $clientId,
                'erreur' => $e->getMessage()
            ]);
            return response()->json(['error' => 'Erreur lors du chargement des factures'], 500);
        }
    }

    /**
     * Obtenir les détails d'une facture (vente directe ou convertie)
     */
    public function detailsFacture($factureId, Request $request): JsonResponse
    {
        try {
            $facture = null;
            $typeFacture = null;
            
            // Récupérer le type de facture depuis la requête si disponible
            $typeDemande = $request->get('type');
            $codeFactureDemande = $request->get('code_facture');

            // Si le type est fourni, chercher directement dans la bonne table
            if ($typeDemande === 'vente_direct') {
                $factureVenteDirect = FactureVenteDirect::with(['lignes.article', 'client.tauxTva', 'client.tauxPrecompte'])
                    ->find($factureId);
                
                if ($factureVenteDirect) {
                    // Vérifier que le code facture correspond si fourni
                    if ($codeFactureDemande && $factureVenteDirect->code_facture !== $codeFactureDemande) {
                        return response()->json(['error' => 'Facture non trouvée'], 404);
                    }
                    $facture = $factureVenteDirect;
                    $typeFacture = 'vente_direct';
                }
            } elseif ($typeDemande === 'convertie') {
                $factureConvertie = Facture::with(['lignes.article', 'client.tauxTva', 'client.tauxPrecompte'])
                    ->find($factureId);
                
                if ($factureConvertie) {
                    // Vérifier que le code facture correspond si fourni
                    if ($codeFactureDemande && $factureConvertie->code_facture !== $codeFactureDemande) {
                        return response()->json(['error' => 'Facture non trouvée'], 404);
                    }
                    $facture = $factureConvertie;
                    $typeFacture = 'convertie';
                }
            } else {
                // Si le type n'est pas fourni, chercher dans les deux tables
                // Mais utiliser le code facture pour identifier la bonne facture si disponible
                if ($codeFactureDemande) {
                    // Chercher par code facture d'abord pour éviter les conflits d'ID
                    $factureVenteDirect = FactureVenteDirect::with(['lignes.article', 'client.tauxTva', 'client.tauxPrecompte'])
                        ->where('code_facture', $codeFactureDemande)
                        ->where('id', $factureId)
                        ->first();
                    
                    if ($factureVenteDirect) {
                        $facture = $factureVenteDirect;
                        $typeFacture = 'vente_direct';
                    } else {
                        $factureConvertie = Facture::with(['lignes.article', 'client.tauxTva', 'client.tauxPrecompte'])
                            ->where('code_facture', $codeFactureDemande)
                            ->where('id', $factureId)
                            ->first();
                        
                        if ($factureConvertie) {
                            $facture = $factureConvertie;
                            $typeFacture = 'convertie';
                        }
                    }
                } else {
                    // Fallback : chercher dans les deux tables (ancien comportement)
                    $factureVenteDirect = FactureVenteDirect::with(['lignes.article', 'client.tauxTva', 'client.tauxPrecompte'])
                        ->find($factureId);

                    if ($factureVenteDirect) {
                        $facture = $factureVenteDirect;
                        $typeFacture = 'vente_direct';
                    } else {
                        $factureConvertie = Facture::with(['lignes.article', 'client.tauxTva', 'client.tauxPrecompte'])
                            ->find($factureId);

                        if ($factureConvertie) {
                            $facture = $factureConvertie;
                            $typeFacture = 'convertie';
                        }
                    }
                }
            }

            if (!$facture) {
                return response()->json(['error' => 'Facture non trouvée'], 404);
            }

            // Type de facture pour filtrer les avoirs (même logique que store)
            $factureTypeFilter = $typeFacture === 'convertie' ? 'facture' : 'facture_vente_direct';
            $hasFactureTypeColumn = Schema::hasColumn('avoirs', 'facture_type');

            // Restes avoirisables : montant TTC et quantités par article (avoirs validés uniquement)
            $totalTtcFacture = (float) ($facture->total_ttc ?? 0);
            $queryMontant = Avoir::where('facture_reference', $facture->id)
                ->where('statut', 'valide');
            
            if ($hasFactureTypeColumn) {
                $queryMontant->where('facture_type', $factureTypeFilter);
            }
            
            $montantTtcDejaAvoirise = (float) $queryMontant->sum('montant_ttc');
            $montantTtcRestantAvoirisable = $totalTtcFacture - $montantTtcDejaAvoirise;
            $factureEntierementAvoirisee = $montantTtcRestantAvoirisable <= 0;
            $quantitesDejaAvoirisees = $this->getQuantitesDejaAvoiriseesPieces($facture->id, $factureTypeFilter);
            $quantitesFacturePieces = $this->getQuantitesFactureEnPieces($facture);

            // Calculer les montants totaux selon le type de facture
            if ($typeFacture === 'vente_direct') {
                // Utiliser les montants totaux de la facture si disponibles
                if ($facture->total_ht && $facture->total_ht > 0) {
                    $montantHT = $facture->total_ht;
                } else {
                    $montantHT = $facture->lignes->sum(function ($ligne) {
                        return $ligne->quantite * $ligne->prix_vente_ht;
                    });
                }

                if ($facture->montant_tva && $facture->montant_tva > 0) {
                    $montantTVA = $facture->montant_tva;
                } else {
                    $montantTVA = $facture->lignes->sum(function ($ligne) {
                        return ($ligne->quantite * $ligne->prix_vente_ht) * ($ligne->tva / 100);
                    });
                }

                // Récupérer le montant de précompte de la facture
                $montantPrecompte = $facture->montant_precompte ?? 0;

                // Utiliser total_ttc si disponible, sinon calculer
                if ($facture->total_ttc && $facture->total_ttc > 0) {
                    $montantTTC = $facture->total_ttc;
                } else {
                    $montantTTC = $montantHT + $montantTVA + $montantPrecompte;
                }

                // Récupérer les taux TVA et précompte depuis le client
                $tauxTVA = 0;
                $tauxPrecompte = 0;
                if ($facture->client && $facture->client->tauxTva) {
                    $tauxTVA = $facture->client->tauxTva->taux_tva ?? 0;
                }
                if ($facture->client && $facture->client->tauxPrecompte) {
                    $tauxPrecompte = $facture->client->tauxPrecompte->taux_precompte ?? 0;
                }

                // Log pour déboguer les montants
                \Log::info('Détails facture vente direct', [
                    'facture_id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'total_ht_db' => $facture->total_ht,
                    'total_ttc_db' => $facture->total_ttc,
                    'montant_tva_db' => $facture->montant_tva,
                    'montant_precompte_db' => $facture->montant_precompte,
                    'montantHT_calcule' => $montantHT,
                    'montantTTC_calcule' => $montantTTC,
                    'montantTVA_calcule' => $montantTVA,
                    'montantPrecompte_calcule' => $montantPrecompte,
                ]);

                // Formater les données pour l'affichage (avec restes avoirisables)
                $details = [
                    'id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture ? date('d/m/Y', strtotime($facture->date_facture)) : 'N/A',
                    'date_facture_iso' => $facture->date_facture,
                    'montant_ht' => number_format($montantHT, 2, ',', ' '),
                    'montant_ht_valeur' => $montantHT,
                    'montant_ttc' => number_format($montantTTC, 2, ',', ' '),
                    'montant_ttc_valeur' => $montantTTC,
                    'montant_tva' => number_format($montantTVA, 2, ',', ' '),
                    'montant_tva_valeur' => $montantTVA,
                    'montant_precompte' => number_format($montantPrecompte, 2, ',', ' '),
                    'montant_precompte_valeur' => $montantPrecompte,
                    'taux_tva' => $tauxTVA,
                    'taux_precompte' => $tauxPrecompte,
                    'client' => $facture->client,
                    'type' => $typeFacture,
                    'montant_ttc_deja_avoirise' => $montantTtcDejaAvoirise,
                    'montant_ttc_restant_avoirisable' => max(0, $montantTtcRestantAvoirisable),
                    'facture_entièrement_avoirisee' => $factureEntierementAvoirisee,
                    'articles' => $facture->lignes->map(function ($ligne) use ($quantitesDejaAvoirisees, $quantitesFacturePieces) {
                        $prixPour = $ligne->prix_pour ?? 'pack';
                        $multiplicateur = floatval($ligne->multiplicateur ?? 24);
                        $articleId = $ligne->article->id ?? 0;
                        $qteFacturePieces = (float) ($quantitesFacturePieces[$articleId] ?? 0);
                        $qteDejaAvoirisee = (float) ($quantitesDejaAvoirisees[$articleId] ?? 0);
                        $qteRestanteAvoirisable = max(0, $qteFacturePieces - $qteDejaAvoirisee);
                        return [
                            'id' => $ligne->article->id,
                            'article_id' => $ligne->article->id,
                            'code_article' => $ligne->article->code,
                            'designation' => $ligne->article->nom,
                            'quantite' => $ligne->quantite,
                            'prix_unitaire' => $ligne->prix_vente_ht,
                            'prix_vente_ht' => $ligne->prix_vente_ht,
                            'prix_pour' => $prixPour,
                            'multiplicateur' => $multiplicateur,
                            'montant_ht' => $ligne->quantite * $ligne->prix_vente_ht,
                            'taux_tva' => $ligne->tva,
                            'montant_tva' => ($ligne->quantite * $ligne->prix_vente_ht) * ($ligne->tva / 100),
                            'montant_ttc' => ($ligne->quantite * $ligne->prix_vente_ht) * (1 + $ligne->tva / 100),
                            'quantite_deja_avoirisee' => $qteDejaAvoirisee,
                            'quantite_restante_avoirisable' => $qteRestanteAvoirisable,
                        ];
                    })
                ];
            } else {
                // Facture convertie - utiliser les montants totaux de la facture si disponibles
                // Sinon calculer depuis les lignes
                if ($facture->total_ht && $facture->total_ht > 0) {
                    $montantHT = $facture->total_ht;
                } else {
                    // Calculer depuis les lignes en utilisant total_ligne_ht si disponible
                    $montantHT = $facture->lignes->sum(function ($ligne) {
                        if ($ligne->total_ligne_ht && $ligne->total_ligne_ht > 0) {
                            return $ligne->total_ligne_ht;
                        }
                        // Sinon calculer avec remise
                        $sousTotal = $ligne->quantite * $ligne->prix_vente_ht;
                        $remise = $ligne->remise ?? 0;
                        return $sousTotal - ($sousTotal * ($remise / 100));
                    });
                }

                // Calculer la TVA
                if ($facture->montant_tva && $facture->montant_tva > 0) {
                    $montantTVA = $facture->montant_tva;
                } else {
                    $montantTVA = $facture->lignes->sum(function ($ligne) {
                        $tauxTVA = $ligne->taux_tva ?? 0;
                        $htLigne = $ligne->total_ligne_ht ?? ($ligne->quantite * $ligne->prix_vente_ht);
                        return $htLigne * ($tauxTVA / 100);
                    });
                }

                // Récupérer le montant de précompte de la facture
                $montantPrecompte = $facture->montant_precompte ?? 0;

                // Utiliser total_ttc si disponible, sinon calculer
                if ($facture->total_ttc && $facture->total_ttc > 0) {
                    $montantTTC = $facture->total_ttc;
                } else {
                    $montantTTC = $montantHT + $montantTVA + $montantPrecompte;
                }

                // Récupérer les taux TVA et précompte depuis le client
                $tauxTVA = 0;
                $tauxPrecompte = 0;
                if ($facture->client && $facture->client->tauxTva) {
                    $tauxTVA = $facture->client->tauxTva->taux_tva ?? 0;
                }
                if ($facture->client && $facture->client->tauxPrecompte) {
                    $tauxPrecompte = $facture->client->tauxPrecompte->taux_precompte ?? 0;
                }

                // Log pour déboguer les montants
                \Log::info('Détails facture convertie', [
                    'facture_id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'total_ht_db' => $facture->total_ht,
                    'total_ttc_db' => $facture->total_ttc,
                    'montant_tva_db' => $facture->montant_tva,
                    'montant_precompte_db' => $facture->montant_precompte,
                    'montantHT_calcule' => $montantHT,
                    'montantTTC_calcule' => $montantTTC,
                    'montantTVA_calcule' => $montantTVA,
                    'montantPrecompte_calcule' => $montantPrecompte,
                ]);

                // Formater les données pour l'affichage (avec restes avoirisables)
                $details = [
                    'id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture ? date('d/m/Y', strtotime($facture->date_facture)) : 'N/A',
                    'date_facture_iso' => $facture->date_facture,
                    'montant_ht' => number_format($montantHT, 2, ',', ' '),
                    'montant_ht_valeur' => $montantHT,
                    'montant_ttc' => number_format($montantTTC, 2, ',', ' '),
                    'montant_ttc_valeur' => $montantTTC,
                    'montant_tva' => number_format($montantTVA, 2, ',', ' '),
                    'montant_tva_valeur' => $montantTVA,
                    'montant_precompte' => number_format($montantPrecompte, 2, ',', ' '),
                    'montant_precompte_valeur' => $montantPrecompte,
                    'taux_tva' => $tauxTVA,
                    'taux_precompte' => $tauxPrecompte,
                    'client' => $facture->client,
                    'type' => $typeFacture,
                    'montant_ttc_deja_avoirise' => $montantTtcDejaAvoirise,
                    'montant_ttc_restant_avoirisable' => max(0, $montantTtcRestantAvoirisable),
                    'facture_entièrement_avoirisee' => $factureEntierementAvoirisee,
                    'articles' => $facture->lignes->map(function ($ligne) use ($quantitesDejaAvoirisees, $quantitesFacturePieces) {
                        $tauxTVA = $ligne->taux_tva ?? 0;
                        $htLigne = $ligne->total_ligne_ht ?? 0;
                        if ($htLigne == 0) {
                            $sousTotal = $ligne->quantite * $ligne->prix_vente_ht;
                            $remise = $ligne->remise ?? 0;
                            $htLigne = $sousTotal - ($sousTotal * ($remise / 100));
                        }
                        $tvaLigne = $htLigne * ($tauxTVA / 100);
                        $ttcLigne = $htLigne + $tvaLigne;
                        $typeUnite = $ligne->type_unite ?? 'pack';
                        $multiplicateur = 24;
                        if ($ligne->article && $ligne->article->conditionnement && preg_match('/P(\d+)/i', $ligne->article->conditionnement, $matches)) {
                            $multiplicateur = intval($matches[1]);
                        }
                        $articleId = $ligne->article->id ?? 0;
                        $qteFacturePieces = (float) ($quantitesFacturePieces[$articleId] ?? 0);
                        $qteDejaAvoirisee = (float) ($quantitesDejaAvoirisees[$articleId] ?? 0);
                        $qteRestanteAvoirisable = max(0, $qteFacturePieces - $qteDejaAvoirisee);
                        return [
                            'id' => $ligne->article->id,
                            'article_id' => $ligne->article->id,
                            'code_article' => $ligne->article->code,
                            'designation' => $ligne->article->nom ?? $ligne->nom,
                            'quantite' => $ligne->quantite,
                            'prix_unitaire' => $ligne->prix_vente_ht,
                            'prix_vente_ht' => $ligne->prix_vente_ht,
                            'prix_pour' => $typeUnite,
                            'multiplicateur' => $multiplicateur,
                            'montant_ht' => $htLigne,
                            'taux_tva' => $tauxTVA,
                            'montant_tva' => $tvaLigne,
                            'montant_ttc' => $ttcLigne,
                            'quantite_deja_avoirisee' => $qteDejaAvoirisee,
                            'quantite_restante_avoirisable' => $qteRestanteAvoirisable,
                        ];
                    })
                ];
            }

            return response()->json($details);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des détails de la facture', [
                'facture_id' => $factureId,
                'erreur' => $e->getMessage()
            ]);
            return response()->json(['error' => 'Facture non trouvée'], 404);
        }
    }

    /**
     * Générer le PDF de la liste des avoirs filtrés
     */
    public function pdfListe(Request $request)
    {
        try {
            // Vérifier l'authentification
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les avoirs avec les mêmes filtres que l'index
            $query = Avoir::with(['client', 'lignes']);
            $this->appliquerRestrictionsAgencesAvoirs($query, $request);

            // Appliquer les filtres
            if ($request->filled('client')) {
                $query->whereHas('client', function ($q) use ($request) {
                    $q->where('nom', 'like', '%' . $request->client . '%');
                });
            }

            if ($request->filled('numero_avoir')) {
                $query->where('code_avoir', 'like', '%' . $request->numero_avoir . '%');
            }

            if ($request->filled('statut') && $request->statut !== '') {
                $query->where('statut', $request->statut);
            }

            if ($request->filled('dateDebut')) {
                $query->whereDate('date_avoir', '>=', $request->dateDebut);
            }

            if ($request->filled('dateFin')) {
                $query->whereDate('date_avoir', '<=', $request->dateFin);
            }

            $avoirs = $query->orderBy('date_avoir', 'desc')->get();

            // Calculer les statistiques
            $statistiques = [
                'total' => $avoirs->count(),
                'en_attente' => $avoirs->where('statut', 'en_attente')->count(),
                'valides' => $avoirs->where('statut', 'valide')->count(),
                'annules' => $avoirs->where('statut', 'annule')->count(),
                'montant_total' => $avoirs->where('statut', 'valide')->sum('montant_ttc'),
            ];

            // Récupérer la note temporaire
            $note = $request->input('note');

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-avoirs', [
                'avoirs' => $avoirs,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now()
            ]);

            $pdf->setPaper('a4', 'landscape');

            $filename = 'liste_avoirs_' . date('Y-m-d_His') . '.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste avoirs', [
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
     * Générer le PDF d'un avoir individuel
     */
    public function pdf($id)
    {
        try {
            $avoir = Avoir::with(['client', 'lignes.article', 'facture.lignes'])->findOrFail($id);
            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.avoir-detail', [
                'avoir' => $avoir,
                'entreprise' => $entreprise
            ]);

            $pdf->setPaper('a4', 'portrait');
            
            // Configurer les marges directement via DomPDF (comme pour la liste de clients)
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            return $pdf->download('avoir_' . $avoir->code_avoir . '.pdf');

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF avoir', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Erreur lors de la génération du PDF'], 500);
        }
    }

    /**
     * Obtenir le commentaire d'impression d'un avoir
     */
    public function getCommentaireImpression($id)
    {
        try {
            $avoir = Avoir::findOrFail($id);
            
            return response()->json([
                'commentaire_impression' => $avoir->commentaire_impression
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du commentaire d\'impression', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de la récupération du commentaire'
            ], 500);
        }
    }

    /**
     * Mettre à jour le commentaire d'impression d'un avoir
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $avoir = Avoir::findOrFail($id);
            
            $avoir->update([
                'commentaire_impression' => $request->commentaire_impression
            ]);
            
            return response()->json([
                'message' => 'Commentaire d\'impression sauvegardé avec succès',
                'avoir' => $avoir
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du commentaire d\'impression', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de la sauvegarde du commentaire'
            ], 500);
        }
    }

    /**
     * Quantités déjà avoirisées par article_id (en pièces) pour une facture donnée (avoirs validés uniquement).
     * Même logique de conversion que dans valider (type_saisie_retour pack/pièce + multiplicateur_retour).
     */
    private function getQuantitesDejaAvoiriseesPieces(int $factureReferenceId, ?string $factureType = null): array
    {
        $query = Avoir::where('facture_reference', $factureReferenceId)
            ->where('statut', 'valide');
        
        $hasFactureTypeColumn = Schema::hasColumn('avoirs', 'facture_type');
        if ($factureType !== null && $hasFactureTypeColumn) {
            $query->where('facture_type', $factureType);
        }
        
        $avoirIds = $query->pluck('id');

        if ($avoirIds->isEmpty()) {
            return [];
        }

        $lignes = LigneAvoir::whereIn('avoir_id', $avoirIds)->get();
        $parArticle = [];

        foreach ($lignes as $ligne) {
            $qte = (float) ($ligne->quantite_avoir ?? 0);
            if ($qte <= 0) {
                continue;
            }
            $typeSaisie = $ligne->type_saisie_retour ?? 'piece';
            $multiplicateur = (float) ($ligne->multiplicateur_retour ?? ($typeSaisie === 'pack' ? 24 : 1));
            $qtePieces = $typeSaisie === 'pack' ? $qte * $multiplicateur : $qte;
            $articleId = (int) $ligne->article_id;
            $parArticle[$articleId] = ($parArticle[$articleId] ?? 0) + $qtePieces;
        }

        return $parArticle;
    }

    /**
     * Quantités de la facture par article_id en pièces (même logique que pour affichage / validation).
     * FactureVenteDirect : prix_pour + multiplicateur sur la ligne.
     * Facture (convertie) : type_unite + multiplicateur (24 ou depuis article).
     */
    private function appliquerRestrictionsAgencesAvoirs($query, Request $request)
    {
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $user = auth()->user();

        if ($user && !$user->canViewAllAgencies()) {
            $userAgenceId = $user->getAgenceId();
            $agencyIds = $userAgenceId && in_array($userAgenceId, $validAgencyIds) ? [(int) $userAgenceId] : [];
        } else {
            $agencyIds = array_map('intval', $validAgencyIds);
        }

        if ($request->filled('agence_id')) {
            $agenceId = (int) $request->agence_id;
            $agencyIds = in_array($agenceId, $agencyIds, true) ? [$agenceId] : [];
        }

        if (empty($agencyIds)) {
            $query->whereRaw('1 = 0');
            return $query;
        }

        $hasFactureTypeColumn = Schema::hasColumn('avoirs', 'facture_type');
        return $this->appliquerFiltreAgenceSpecifique($query, $agencyIds, $hasFactureTypeColumn);
    }

    private function appliquerFiltreAgenceSpecifique($query, int|array $agenceIds, bool $hasFactureTypeColumn)
    {
        $agenceIds = array_values(array_map('intval', (array) $agenceIds));

        return $query->where(function ($q) use ($agenceIds, $hasFactureTypeColumn) {
            $q->whereExists(function ($subQuery) use ($agenceIds, $hasFactureTypeColumn) {
                $subQuery->select(DB::raw(1))
                    ->from('facture_vente_directs')
                    ->whereColumn('facture_vente_directs.id', 'avoirs.facture_reference');

                if ($hasFactureTypeColumn) {
                    $subQuery->whereRaw("(avoirs.facture_type = 'facture_vente_direct' OR avoirs.facture_type IS NULL)");
                }

                $subQuery->whereIn('facture_vente_directs.agence_id', $agenceIds);
            })
            ->orWhereExists(function ($subQuery) use ($agenceIds, $hasFactureTypeColumn) {
                $subQuery->select(DB::raw(1))
                    ->from('factures')
                    ->whereColumn('factures.id', 'avoirs.facture_reference');

                if ($hasFactureTypeColumn) {
                    $subQuery->whereRaw("(avoirs.facture_type = 'facture' OR avoirs.facture_type IS NULL)");
                }

                $subQuery->whereIn('factures.agence_id', $agenceIds);
            });
        });
    }

    private function appliquerFiltresAvoirs($query, Request $request)
    {
        if ($request->filled('client')) {
            $query->whereHas('client', function ($clientQuery) use ($request) {
                $clientQuery->where('nom', 'like', "%{$request->client}%");
            });
        }

        $numeroAvoir = $request->input('numeroAvoir', $request->input('numero_avoir'));
        if (!empty($numeroAvoir)) {
            $query->where('code_avoir', 'like', "%{$numeroAvoir}%");
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('dateDebut')) {
            $query->whereDate('date_avoir', '>=', $request->dateDebut);
        }

        if ($request->filled('dateFin')) {
            $query->whereDate('date_avoir', '<=', $request->dateFin);
        }

        return $query;
    }

    private function getQuantitesFactureEnPieces($facture): array
    {
        $parArticle = [];
        // Utiliser la relation chargée si disponible, sinon charger avec les articles
        if ($facture->relationLoaded('lignes')) {
            $lignes = $facture->lignes;
        } else {
            $lignes = $facture->lignes()->with('article')->get();
        }

        foreach ($lignes as $ligne) {
            $qte = (float) ($ligne->quantite ?? 0);
            if ($qte <= 0) {
                continue;
            }
            $articleId = (int) ($ligne->article_id ?? 0);
            if (!$articleId) {
                continue;
            }

            if ($facture instanceof FactureVenteDirect) {
                $prixPour = $ligne->prix_pour ?? 'pack';
                $multiplicateur = (float) ($ligne->multiplicateur ?? 24);
                $qtePieces = $prixPour === 'pack' ? $qte * $multiplicateur : $qte;
            } else {
                $typeUnite = $ligne->type_unite ?? 'pack';
                $multiplicateur = 24;
                // Charger l'article si pas déjà chargé
                if (!$ligne->relationLoaded('article') && $articleId) {
                    $ligne->load('article');
                }
                if ($ligne->article && $ligne->article->conditionnement && preg_match('/P(\d+)/i', $ligne->article->conditionnement, $matches)) {
                    $multiplicateur = (int) $matches[1];
                }
                $qtePieces = $typeUnite === 'pack' ? $qte * $multiplicateur : $qte;
            }

            $parArticle[$articleId] = ($parArticle[$articleId] ?? 0) + $qtePieces;
        }

        return $parArticle;
    }
}
