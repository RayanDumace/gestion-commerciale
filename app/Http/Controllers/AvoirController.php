<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Avoir;
use App\Models\Client;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneAvoir;
use App\Services\ComptabilisationService;
use App\Services\ConditionnementResolver;
use App\Support\AvoirUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AvoirController extends Controller
{
    /**
     * Afficher la liste des avoirs avec filtres
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Avoir::with([
                'client:id,code,nom',
                'facture:id,code_facture,date_facture,total_ttc,agence_uuid',
                'factureConvertie:id,code_facture,date_facture,total_ttc,agence_uuid',
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ])
                ->orderBy('created_at', 'desc');

            $this->appliquerRestrictionsAgencesAvoirs($query, $request);
            $this->appliquerFiltresAvoirs($query, $request);

            $perPage = min(max((int) $request->get('per_page', 15), 1), 100);
            $avoirs = $query->paginate($perPage);

            // Formater les données pour le frontend : les lignes sont chargées via /avoirs/{id}
            $formattedAvoirs = $avoirs->getCollection()->map(function ($avoir) {
                $facture = $avoir->facture ?? $avoir->factureConvertie;

                return [
                    'id' => $avoir->id,
                    'code_avoir' => $avoir->code_avoir,
                    'numero_avoir' => $avoir->code_avoir,
                    'client_nom' => $avoir->client ? $avoir->client->nom : 'Client inconnu',
                    'client' => $avoir->client ? [
                        'id' => $avoir->client->id,
                        'code' => $avoir->client->code,
                        'nom' => $avoir->client->nom,
                    ] : null,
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
                    'facture_reference' => $facture ? $facture->code_facture : 'N/A',
                    'facture' => $facture ? [
                        'id' => $facture->id,
                        'code_facture' => $facture->code_facture,
                        'date_facture' => $facture->date_facture,
                        'total_ttc' => $facture->total_ttc,
                        'agence_id' => null,
                        'agence_uuid' => $facture->agence_uuid ?? null,
                    ] : null,
                ];
            });

            return response()->json([
                'data' => $formattedAvoirs->values(),
                'pagination' => [
                    'current_page' => $avoirs->currentPage(),
                    'last_page' => $avoirs->lastPage(),
                    'per_page' => $avoirs->perPage(),
                    'total' => $avoirs->total(),
                    'from' => $avoirs->firstItem(),
                    'to' => $avoirs->lastItem(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des avoirs', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des avoirs'], 500);
        }
    }

    /**
     * Créer un nouvel avoir
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        $avoir = null;

        try {
            // Récupérer la facture de référence (vente directe ou convertie) selon le type envoyé par le front
            // pour éviter de charger la mauvaise table quand les deux ont le même id (ex. id=1)
            $facture = null;
            $typeDemande = $request->get('facture_type', $request->get('type'));

            if ($typeDemande === 'convertie') {
                $facture = Facture::with(['lignes.article'])->find($request->facture_reference);
                if (! $facture) {
                    $facture = FactureVenteDirect::with(['lignes.article'])->find($request->facture_reference);
                }
            } else {
                $facture = FactureVenteDirect::with(['lignes.article'])->find($request->facture_reference);
                if (! $facture) {
                    $facture = Facture::with(['lignes.article'])->find($request->facture_reference);
                }
            }

            if (! $facture) {
                return response()->json([
                    'error' => 'Facture de référence non trouvée',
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
                'lignes.*.selectionne' => 'nullable|boolean',
            ];

            // Ajouter la validation client_id : nullable et exists seulement si non null
            // Utiliser sometimes pour que exists ne soit vérifié que si client_id est présent et non null
            $validationRules['client_id'] = 'nullable';
            if ($request->filled('client_id')) {
                $validationRules['client_id'] = 'nullable|exists:clients,id';
            }

            $request->validate($validationRules);
            $facture->loadMissing('lignes.article.categorie');
            $request->merge(['lignes' => $this->normaliserUnitesAvoir($request->lignes, $facture)]);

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
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'total_ttc_facture' => $totalTtcFacture,
                'montant_ttc_deja_avoirise' => $montantTtcDejaAvoirise,
                'reste_ttc_avoirisable' => $resteTtcAvoirisable,
                'montant_ttc_demande' => $request->montant_ttc,
            ]);

            if ($resteTtcAvoirisable <= 0) {
                Log::warning('Tentative de créer un avoir sur facture entièrement avoirisée', [
                    'facture_id' => $facture->id,
                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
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
                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                    'montant_ttc_demande' => $montantTtcDemande,
                    'reste_ttc_avoirisable' => $resteTtcAvoirisable,
                ]);

                return response()->json([
                    'error' => 'Le montant de l\'avoir dépasse le montant restant pouvant être avoirisé sur cette facture ('.\App\Support\NumberDisplay::format(round($resteTtcAvoirisable, 2), 2, ',', ' ').' FCFA).',
                ], 400);
            }

            // --- Pour motif retour_article : vérification des quantités par article ---
            if ($request->motif === 'retour_article') {
                $quantitesDejaAvoiriseesParArticle = $this->getQuantitesDejaAvoiriseesPieces($facture->id, $factureType);
                $quantitesFacturePiecesParArticle = $this->getQuantitesFactureEnPieces($facture);

                Log::info('Validation quantités retour_article', [
                    'facture_id' => $facture->id,
                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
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
                    $multiplicateur = $typeSaisie === 'pack'
                        ? (float) $ligne['multiplicateur_retour']
                        : 1.0;
                    $qtePieces = $typeSaisie === 'pack' ? $qte * $multiplicateur : $qte;
                    $quantitesDemandeesParArticle[$articleId] = ($quantitesDemandeesParArticle[$articleId] ?? 0) + $qtePieces;
                }

                foreach ($quantitesDemandeesParArticle as $articleId => $qteDemandeePieces) {
                    $qteFacturePieces = (float) ($quantitesFacturePiecesParArticle[$articleId] ?? 0);
                    $qteDejaAvoiriseePieces = (float) ($quantitesDejaAvoiriseesParArticle[$articleId] ?? 0);
                    $qteRestanteAvoirisable = $qteFacturePieces - $qteDejaAvoiriseePieces;

                    Log::info('Vérification quantité article', [
                        'article_id' => $articleId,
                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleId),
                        'qte_demandee_pieces' => $qteDemandeePieces,
                        'qte_facture_pieces' => $qteFacturePieces,
                        'qte_deja_avoirisee_pieces' => $qteDejaAvoiriseePieces,
                        'qte_restante_avoirisable' => $qteRestanteAvoirisable,
                    ]);

                    // Vérifier que l'article existe sur la facture
                    if ($qteFacturePieces <= 0) {
                        $article = Article::find($articleId);
                        $designation = $article ? $article->nom : 'Article #'.$articleId;

                        return response()->json([
                            'error' => 'L\'article « '.$designation.' » n\'est pas présent sur cette facture.',
                        ], 400);
                    }

                    if ($qteDemandeePieces > $qteRestanteAvoirisable + 0.001) {
                        $article = Article::find($articleId);
                        $designation = $article ? $article->nom : 'Article #'.$articleId;

                        return response()->json([
                            'error' => 'La quantité en avoir pour l\'article « '.$designation.' » dépasse la quantité restante avoirisable ('.number_format($qteDejaAvoiriseePieces, 0, ',', ' ').' déjà avoirisée, '.number_format($qteRestanteAvoirisable, 0, ',', ' ').' restante).',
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
                $codeAvoir = 'FA'.$codeFacture;
            }

            // Vérifier si le code avoir existe déjà et ajouter un suffixe si nécessaire
            $codeAvoirOriginal = $codeAvoir;
            $compteur = 1;
            while (Avoir::where('code_avoir', $codeAvoir)->exists()) {
                $codeAvoir = $codeAvoirOriginal.'-'.str_pad($compteur, 2, '0', STR_PAD_LEFT);
                $compteur++;
            }

            // Debug pour vérifier la génération du code
            Log::info('Génération du code avoir', [
                'code_facture_original' => $facture->code_facture,
                'code_avoir_genere' => $codeAvoir,
                'code_avoir_original' => $codeAvoirOriginal,
                'compteur' => $compteur - 1,
            ]);

            // Utiliser le client_id de la facture si non fourni dans la requête
            $clientIdFinal = $clientId ?? $facture->client_id;

            // Créer l'avoir
            $avoirData = [
                'code_avoir' => $codeAvoir,
                'date_avoir' => $request->date_avoir,
                'client_id' => $clientIdFinal,
                'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $clientIdFinal),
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
                'statut' => 'en_attente',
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
                        'article_uuid' => $ligne['article_uuid'] ?? null,
                        'quantite_avoir' => $ligne['quantite_avoir'],
                        'prix_unitaire' => $ligne['prix_unitaire'],
                        'montant_ht' => $ligne['montant_ht'],
                        'taux_tva' => $ligne['taux_tva'],
                        'montant_tva' => $ligne['montant_ht'] * ($ligne['taux_tva'] / 100),
                        'taux_precompte' => $ligne['taux_precompte'] ?? 0,
                        'montant_precompte' => $ligne['montant_precompte'] ?? 0,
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

                    $ligneData = array_merge($ligneData, array_intersect_key($ligne, array_flip([
                        'type_saisie_retour', 'multiplicateur_retour', 'conditionnement', 'conditionnement_libelle',
                    ])));

                    $ligneCreee = $avoir->lignes()->create($ligneData);
                    Log::info('Ligne avoir créée', [
                        'avoir_id' => $avoir->id,
                        'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                        'ligne_id' => $ligneCreee->id,
                        'article_id' => $ligne['article_id'],
                        'article_uuid' => $ligne['article_uuid'] ?? null,
                        'quantite_avoir' => $ligne['quantite_avoir'],
                        'type_saisie_retour' => $ligneData['type_saisie_retour'] ?? 'non défini',
                        'multiplicateur_retour' => $ligneData['multiplicateur_retour'] ?? 'non défini',
                        'donnees_recues' => [
                            'type_saisie_retour' => $ligne['type_saisie_retour'] ?? 'non fourni',
                            'multiplicateur_retour' => $ligne['multiplicateur_retour'] ?? 'non fourni',
                        ],
                        'motif' => $request->motif,
                        'montant_ht' => $ligne['montant_ht'],
                    ]);

                    // NOTE: Le stock sera modifié lors de la validation de l'avoir, pas lors de la création
                }
            }

            DB::commit();

            // Vérifier que created_by est bien enregistré
            $createdByColumn = \App\Services\UuidForeignKeyResolver::hasColumn('avoirs', 'created_by') ? 'created_by' : 'created_by_uuid';
            $createdByFromDb = DB::table('avoirs')->where('id', $avoir->id)->value($createdByColumn);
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
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ]);

            Log::info('Avoir après rechargement avec relations', [
                'avoir_id' => $avoir->id,
                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                'created_by' => $avoir->created_by,
                'created_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $avoir->created_by),
                'cree_par_nom' => $avoir->cree_par_nom,
                'creePar_loaded' => $avoir->relationLoaded('creePar'),
            ]);

            return response()->json([
                'message' => 'Avoir créé avec succès',
                'avoir' => $avoir,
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
                        'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                        'erreur' => $cleanupException->getMessage(),
                    ]);
                }
            }

            Log::error('Erreur lors de la création de l\'avoir', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return response()->json(['error' => $e->getMessage(), 'errors' => $e->errors()], 422);
            }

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
            if (! Auth::check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $user = Auth::user();

            // Log pour déboguer
            Log::info('Validation avoir - Vérification permissions', [
                'user_id' => $user->id,
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                'user_name' => $user->name,
                'is_super_admin' => $user->isSuperAdmin(),
                'has_role_super_admin' => $user->hasRole('super_admin'),
                'authenticatable_type' => $user->authenticatable_type,
                'has_permission_validate_avoirs' => $user->hasPermission('validate.avoirs'),
                'active_roles' => $user->activeRoles()->pluck('name')->toArray(),
            ]);

            // Vérifier que l'utilisateur a la permission de valider les avoirs
            // hasPermission() vérifie déjà si l'utilisateur est super admin
            if (! $user->hasPermission('validate.avoirs')) {
                Log::warning('Validation avoir refusée - Permission manquante', [
                    'user_id' => $user->id,
                    'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                    'permission_required' => 'validate.avoirs',
                ]);

                return response()->json([
                    'error' => 'Accès refusé. Vous n\'avez pas la permission de valider des avoirs. Permission requise: validate.avoirs',
                ], 403);
            }

            $avoir = Avoir::with([
                'lignes.article',
                'facture.lignes',
                'factureConvertie.lignes',
                'facture' => function ($query) {
                    $query->with('agence');
                },
                'factureConvertie' => function ($query) {
                    $query->with('agence');
                },
                'client',
            ])->findOrFail($id);

            if ($avoir->statut !== 'en_attente') {
                return response()->json(['error' => 'Cet avoir ne peut pas être validé'], 400);
            }

            if ($avoir->motif === 'retour_article') {
                $factureRetour = $avoir->facture_type === 'facture' ? $avoir->factureConvertie : ($avoir->facture ?? $avoir->factureConvertie);
                if (! $factureRetour) {
                    return response()->json(['error' => 'Facture de référence introuvable.'], 422);
                }
                try {
                    $this->verifierQuantitesRetour($avoir->lignes->toArray(), $factureRetour);
                } catch (\Illuminate\Validation\ValidationException $exception) {
                    return response()->json(['error' => $exception->getMessage(), 'errors' => $exception->errors()], 422);
                }
            }

            DB::beginTransaction();

            // 1. Gérer les mouvements de stock pour retour d'articles
            if ($avoir->motif === 'retour_article') {
                // Récupérer la facture (peut être FactureVenteDirect ou Facture)
                $facture = ($avoir->facture_type === 'facture' ? $avoir->factureConvertie : ($avoir->facture ?? $avoir->factureConvertie));

                // Si la facture n'est pas chargée, essayer de la charger manuellement
                if (! $facture && $avoir->facture_reference) {
                    // Essayer d'abord FactureVenteDirect
                    $facture = \App\Models\FactureVenteDirect::with('lignes')->find($avoir->facture_reference);
                    if (! $facture) {
                        // Essayer Facture (convertie)
                        $facture = \App\Models\Facture::with('lignes')->find($avoir->facture_reference);
                    }
                }

                Log::info('✅ DÉBUT - Validation avoir avec retour d\'article', [
                    'avoir_id' => $avoir->id,
                    'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                    'code_avoir' => $avoir->code_avoir,
                    'motif' => $avoir->motif,
                    'statut_avant' => $avoir->statut,
                    'nombre_lignes' => $avoir->lignes->count(),
                    'facture_reference' => $avoir->facture_reference,
                    'facture_id' => $facture ? $facture->id : 'N/A',
                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture ? $facture->id : 'N/A'),
                    'facture_type' => $avoir->facture ? 'FactureVenteDirect' : ($avoir->factureConvertie ? 'Facture' : ($facture ? get_class($facture) : 'Aucune')),
                    'facture_agence_id' => $facture ? ($facture->agence_id ?? 'N/A') : 'N/A',
                    'facture_loaded' => $facture ? true : false,
                ]);

                foreach ($avoir->lignes as $ligne) {
                    Log::info('Traitement de la ligne d\'avoir', [
                        'ligne_id' => $ligne->id,
                        'article_id' => $ligne->article_id,
                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                        'quantite_avoir' => $ligne->quantite_avoir,
                        'stock_actuel_avant' => $ligne->article->stock_actuel,
                    ]);

                    if ($ligne->quantite_avoir > 0) {
                        $article = $ligne->article;

                        // Calculer la quantité réelle en pièces en tenant compte du type de retour (pack/pièce)
                        $typeSaisieRetour = $ligne->type_saisie_retour ?? 'piece';
                        $multiplicateurRetour = AvoirUnit::multiplicateurRetour($ligne);

                        $quantiteEnPieces = AvoirUnit::quantiteStock($ligne);
                        $conditionnementRetour = $ligne->conditionnement ?: $article->conditionnement_nom;
                        $libelleRetour = $ligne->conditionnement_libelle ?: $article->conditionnement_libelle;

                        Log::info('Conversion quantité retour en pièces', [
                            'ligne_id' => $ligne->id,
                            'quantite_avoir' => $ligne->quantite_avoir,
                            'type_saisie_retour' => $typeSaisieRetour,
                            'multiplicateur_retour' => $multiplicateurRetour,
                            'quantite_en_pieces' => $quantiteEnPieces,
                        ]);

                        // Trouver le prix d'achat original depuis l'article ou la facture
                        $ligneFacture = null;
                        // Utiliser la facture déjà récupérée au début de la boucle
                        if ($facture && method_exists($facture, 'lignes')) {
                            // Si les lignes sont déjà chargées, utiliser la collection
                            if ($facture->relationLoaded('lignes')) {
                                $ligneFacture = $facture->lignes->firstWhere('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id));
                            } else {
                                // Sinon, faire une requête
                                $ligneFacture = $facture->lignes()
                                    ->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                                    ->first();
                            }
                        }

                        // Le montant HT de la ligne d'avoir est la référence : le prix d'entrée
                        // doit être ramené au prix unitaire en pièces pour rester cohérent.
                        $montantLigneHt = (float) $ligne->montant_ht;
                        $prixAchat = $quantiteEnPieces > 0 && $montantLigneHt > 0
                            ? $montantLigneHt / $quantiteEnPieces
                            : ($ligne->article->prix_achat ??
                                ($ligneFacture ? ($ligneFacture->prix_vente_ht ?? $ligneFacture->prix_unitaire ?? null) : null) ??
                                $ligne->prix_unitaire);
                        $montantEntreeHt = $montantLigneHt > 0 ? $montantLigneHt : $quantiteEnPieces * (float) $prixAchat;

                        Log::info('Prix d\'achat déterminé', [
                            'prix_achat_article' => $ligne->article->prix_achat,
                            'prix_achat_facture' => $ligneFacture ? $ligneFacture->prix_vente_ht : null,
                            'prix_achat_final_piece' => $prixAchat,
                            'montant_ligne_ht' => $montantEntreeHt,
                        ]);

                        // Mettre à jour le stock (en pièces)
                        $stockAvant = $article->stock_actuel;
                        $nouveauStock = $article->stock_actuel + $quantiteEnPieces;

                        Log::info('Mise à jour du stock de l\'article', [
                            'article_id' => $article->id,
                            'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),
                            'stock_avant' => $stockAvant,
                            'quantite_ajoutee_pieces' => $quantiteEnPieces,
                            'stock_apres' => $nouveauStock,
                        ]);

                        $article->update(['stock_actuel' => $nouveauStock]);

                        Log::info('Stock de l\'article mis à jour', [
                            'article_id' => $article->id,
                            'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),
                            'stock_apres_mise_a_jour' => $article->fresh()->stock_actuel,
                        ]);

                        // Mettre à jour le stock dans la table stocks_par_agence
                        // Utiliser la facture déjà récupérée au début de la boucle
                        $entrepotId = $facture ? ($facture->agence_id ?? null) : null;
                        if (! $entrepotId) {
                            $entrepotId = 1; // Valeur par défaut si aucune agence trouvée
                        }
                        Log::info('Gestion du stock par entrepôt', [
                            'article_id' => $ligne->article_id,
                            'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                            'entrepot_id' => $entrepotId,
                            'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotId),
                            'quantite_avoir' => $ligne->quantite_avoir,
                            'type_saisie_retour' => $typeSaisieRetour,
                            'quantite_ajoutee_pieces' => $quantiteEnPieces,
                        ]);

                        $stockParEntrepot = \App\Models\StockParEntrepot::firstOrCreate(
                            \App\Models\StockParEntrepot::identityAttributes($ligne->article_id, $entrepotId),
                            [
                                'stock_actuel' => 0,
                                'stock_min' => $article->stock_min,
                                'stock_max' => $article->stock_max,
                                'seuil_alerte' => $article->seuil_alerte,
                            ]
                        );

                        Log::info('Stock par entrepôt avant ajout', [
                            'stock_par_entrepot_id' => $stockParEntrepot->id,
                            'stock_actuel_avant' => $stockParEntrepot->stock_actuel,
                        ]);

                        $stockParEntrepot->ajouterStock($quantiteEnPieces);

                        Log::info('Stock par entrepôt après ajout', [
                            'stock_par_entrepot_id' => $stockParEntrepot->id,
                            'stock_actuel_apres' => $stockParEntrepot->fresh()->stock_actuel,
                        ]);

                        // Créer une entrée en stock dans le système entrees_stock
                        try {
                            // Vérifier si une entrée en stock existe déjà pour cet avoir
                            $entreeStockExistante = \App\Models\EntreeStock::where('numero', $avoir->code_avoir)->first();

                            if ($entreeStockExistante) {
                                Log::info('Entrée en stock déjà existante pour cet avoir, réutilisation', [
                                    'avoir_id' => $avoir->id,
                                    'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                                    'code_avoir' => $avoir->code_avoir,
                                    'entree_stock_id' => $entreeStockExistante->id,
                                    'entree_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('entrees_stock', $entreeStockExistante->id),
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
                                    'document_source' => 'Avoir '.$avoir->code_avoir,
                                    'entrepot_id' => $factureAgenceId ?? $entrepotId ?? 1, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $factureAgenceId ?? $entrepotId ?? 1),
                                    'commentaire' => 'Retour d\'article suite à avoir validé',
                                    'statut' => 'validee', // Directement validée car l'avoir est déjà validé
                                    'valide_par' => Auth::id(), // Utilisateur connecté qui valide l'avoir, 'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                                    'date_validation' => now(),
                                    // Champs spécifiques pour Retour Client
                                    'client' => $avoir->client->nom ?? 'Client inconnu',
                                    'numero_facture_client' => $factureCode,
                                    'date_facture_client' => $factureDate,
                                    'motif_retour' => $avoir->motif === 'erreur_facturation' ? 'erreur_commande' : 'autre', // Adapter selon le motif de l'avoir
                                    'etat_produit' => 'bon_etat', // Par défaut, pourrait être adapté
                                    'remise_stock_possible' => 'oui', // Par défaut
                                ]);
                            }

                            // Vérifier si la ligne d'entrée existe déjà
                            $ligneEntreeExistante = \App\Models\LigneEntreeStock::where('entree_stock_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('entrees_stock', $entreeStock->id))
                                ->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                                ->first();

                            if (! $ligneEntreeExistante) {
                                // Créer la ligne d'entrée (quantité en pièces, conditionnement mémorisé)
                                \App\Models\LigneEntreeStock::create([
                                    'entree_stock_id' => $entreeStock->id,
                                    'entree_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('entrees_stock', $entreeStock->id),
                                    'article_id' => $ligne->article_id,
                                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                                    'categorie_id' => $ligne->article->categorie_id,
                                    'categorie_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('categorie_articles', $ligne->article->categorie_id),
                                    'quantite' => $quantiteEnPieces,
                                    'unite' => $libelleRetour ?: ($ligne->article->unite ?? 'unité'),
                                    'type_saisie' => $typeSaisieRetour,
                                    'multiplicateur' => $multiplicateurRetour,
                                    'conditionnement' => $conditionnementRetour,
                                    'prix_achat' => $prixAchat,
                                    'montant_total_ht' => $montantEntreeHt,
                                    'date_peremption' => null,
                                    // Pas de date de péremption pour les retours
                                ]);
                            }

                            Log::info('✅ Entrée en stock créée avec succès', [
                                'avoir_id' => $avoir->id,
                                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                                'code_avoir' => $avoir->code_avoir,
                                'entree_stock_id' => $entreeStock->id,
                                'entree_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('entrees_stock', $entreeStock->id),
                                'numero_entree' => $entreeStock->numero,
                                'article_id' => $ligne->article_id,
                                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                                'article_nom' => $ligne->article->nom ?? 'N/A',
                                'quantite_pieces' => $quantiteEnPieces,
                                'quantite_avoir' => $ligne->quantite_avoir,
                                'type_saisie_retour' => $typeSaisieRetour,
                                'prix_achat' => $prixAchat,
                                'entrepot_id' => $entreeStock->entrepot_id,
                                'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entreeStock->entrepot_id),
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Erreur lors de la création de l\'entrée en stock', [
                                'avoir_id' => $avoir->id,
                                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                                'article_id' => $ligne->article_id,
                                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                                'code_avoir' => $avoir->code_avoir,
                                'erreur' => $e->getMessage(),
                                'trace' => $e->getTraceAsString(),
                            ]);
                            // Ne pas bloquer la validation de l'avoir si l'entrée de stock échoue
                            // L'avoir sera quand même validé et le stock mis à jour
                        }

                        // Créer un mouvement de stock dans la table mouvements_stock
                        try {
                            // Utiliser la facture déjà récupérée au début de la boucle
                            $agenceId = $facture ? ($facture->agence_uuid ?? $facture->agence_id ?? null) : null;
                            $articleId = $ligne->article_uuid ?? $ligne->article_id ?? null;

                            // Utiliser DB::table() car le modèle utilise entrepot_id mais la migration utilise agence_id
                            $mouvement = [
                                'type' => 'entrée',
                                'date' => $avoir->date_avoir,
                                'numero' => $avoir->code_avoir,
                                'article_id' => \App\Services\UuidForeignKeyResolver::idForUuid('articles', $articleId),
                                'article_uuid' => \App\Services\UuidForeignKeyResolver::keyValue('articles', $articleId),
                                'agence_id' => \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceId),
                                'agence_uuid' => \App\Services\UuidForeignKeyResolver::keyValue('agences', $agenceId),
                                'quantite' => $quantiteEnPieces,
                                'prix_unitaire' => $prixAchat,
                                'montant_total_ht' => $montantEntreeHt,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                            DB::table('mouvements_stock')->insert(
                                \App\Services\UuidForeignKeyResolver::pivotAttributes('mouvements_stock', $mouvement),
                            );

                            Log::info('✅ Mouvement de stock créé avec succès', [
                                'avoir_id' => $avoir->id,
                                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                                'code_avoir' => $avoir->code_avoir,
                                'article_id' => $ligne->article_id,
                                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                                'article_nom' => $ligne->article->nom ?? 'N/A',
                                'quantite_pieces' => $quantiteEnPieces,
                                'type' => 'entrée',
                                'numero' => $avoir->code_avoir,
                                'agence_id' => $agenceId,
                                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                                'prix_unitaire' => $prixAchat,
                                'montant_total_ht' => $montantEntreeHt,
                            ]);
                        } catch (\Exception $e) {
                            Log::error('Erreur lors de la création du mouvement de stock', [
                                'avoir_id' => $avoir->id,
                                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                                'article_id' => $ligne->article_id,
                                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                                'code_avoir' => $avoir->code_avoir,
                                'agence_id' => $agenceId,
                                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                                'erreur' => $e->getMessage(),
                                'trace' => $e->getTraceAsString(),
                            ]);
                            // Ne pas bloquer la validation de l'avoir si le mouvement de stock échoue
                        }

                        Log::info('Mouvement d\'entrée en stock créé pour retour d\'article', [
                            'avoir_id' => $avoir->id,
                            'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                            'article_id' => $ligne->article_id,
                            'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                            'quantite' => $ligne->quantite_avoir,
                            'prix_achat' => $prixAchat,
                        ]);
                    }
                }
            }

            // 2. Générer et enregistrer les écritures comptables
            try {
                // S'assurer que la facture est chargée pour la comptabilisation
                if (! $avoir->relationLoaded('facture') && ! $avoir->relationLoaded('factureConvertie')) {
                    $avoir->load(['facture', 'factureConvertie']);
                }

                $comptabilisationService = new ComptabilisationService;
                $ecritures = $comptabilisationService->genererEcrituresAvoir($avoir);
                $comptabilisationService->enregistrerEcritures($ecritures, null, 'avoir', $avoir->id);

                Log::info('Écritures comptables créées pour l\'avoir', [
                    'avoir_id' => $avoir->id,
                    'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                    'nombre_ecritures' => count($ecritures),
                ]);
            } catch (\Exception $e) {
                Log::warning('Avoir validé mais comptabilisation échouée', [
                    'avoir_id' => $avoir->id,
                    'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                    'erreur' => $e->getMessage(),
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
            $valideParColumn = \App\Services\UuidForeignKeyResolver::hasColumn('avoirs', 'valide_par') ? 'valide_par' : 'valide_par_uuid';
            $valideParFromDb = DB::table('avoirs')->where('id', $avoir->id)->value($valideParColumn);
            Log::info('Avoir validé avec valide_par', [
                'avoir_id' => $avoir->id,
                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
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
                $factureAvoir = ($avoir->facture_type === 'facture' ? $avoir->factureConvertie : ($avoir->facture ?? $avoir->factureConvertie));

                if ($factureAvoir && $avoir->facture_reference) {
                    // Chercher le SuiviCreance associé à cette facture
                    $suiviCreance = \App\Models\SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $avoir->facture_reference))->first();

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
                            'suivi_creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id),
                            'facture_id' => $avoir->facture_reference,
                            'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $avoir->facture_reference),
                            'montant_avoir' => $montantAvoir,
                            'montant_restant_avant' => $suiviCreance->getOriginal('montant_restant'),
                            'montant_restant_apres' => $nouveauMontantRestant,
                            'pourcentage_paye_apres' => $nouveauPourcentage,
                            'nouveau_statut' => $suiviCreance->statut_suivi,
                        ]);
                    } else {
                        Log::warning('Aucun SuiviCreance trouvé pour la facture de l\'avoir', [
                            'avoir_id' => $avoir->id,
                            'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                            'facture_reference' => $avoir->facture_reference,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Erreur lors de la mise à jour du SuiviCreance après validation avoir', [
                    'avoir_id' => $avoir->id,
                    'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                    'erreur' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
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
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ]);

            Log::info('Avoir après validation et rechargement', [
                'avoir_id' => $avoir->id,
                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                'code_avoir' => $avoir->code_avoir,
                'valide_par' => $avoir->valide_par,
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $avoir->valide_par),
                'valide_par_nom' => $avoir->valide_par_nom,
                'validePar_loaded' => $avoir->relationLoaded('validePar'),
            ]);

            return response()->json([
                'message' => 'Avoir validé avec succès',
                'avoir' => $avoir,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'avoir', [
                'avoir_id' => $id,
                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $id),
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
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
                'motif_annulation' => 'required|string|max:255',
            ]);

            $avoir = Avoir::with([
                'lignes.article',
                'facture',
                'factureConvertie',
                'client',
            ])->findOrFail($id);

            if ($avoir->statut === 'annule') {
                return response()->json(['error' => 'Cet avoir est déjà annulé'], 400);
            }

            DB::beginTransaction();

            // Remettre les articles en stock seulement si l'avoir était validé
            if ($avoir->statut === 'valide' && $avoir->motif === 'retour_article') {
                // Récupérer la facture (peut être FactureVenteDirect ou Facture)
                $facture = ($avoir->facture_type === 'facture' ? $avoir->factureConvertie : ($avoir->facture ?? $avoir->factureConvertie));

                // Si la facture n'est pas chargée, essayer de la charger manuellement
                if (! $facture && $avoir->facture_reference) {
                    // Essayer d'abord FactureVenteDirect
                    $facture = \App\Models\FactureVenteDirect::find($avoir->facture_reference);
                    if (! $facture) {
                        // Essayer Facture (convertie)
                        $facture = \App\Models\Facture::find($avoir->facture_reference);
                    }
                }
                foreach ($avoir->lignes as $ligne) {
                    if ($ligne->quantite_avoir > 0) {
                        // Calculer la quantité réelle en pièces en tenant compte du type de retour (pack/pièce)
                        $typeSaisieRetour = $ligne->type_saisie_retour ?? 'piece';
                        $multiplicateurRetour = AvoirUnit::multiplicateurRetour($ligne);

                        $quantiteEnPieces = AvoirUnit::quantiteStock($ligne);

                        $article = Article::find($ligne->article_id);
                        $nouveauStock = $article->stock_actuel - $quantiteEnPieces;
                        $article->update(['stock_actuel' => $nouveauStock]);

                        // Retirer le stock de la table stocks_par_agence
                        // Utiliser la facture déjà récupérée au début de la boucle
                        $factureAgenceId = $facture ? ($facture->agence_id ?? null) : null;

                        $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                            ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $factureAgenceId ?? 1))
                            ->first();

                        if ($stockParEntrepot) {
                            $stockParEntrepot->retirerStock($quantiteEnPieces);
                        }

                        // Supprimer le mouvement de stock créé lors de la validation
                        try {
                            DB::table('mouvements_stock')
                                ->where('numero', $avoir->code_avoir)
                                ->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                                ->where('type', 'entrée')
                                ->delete();

                            Log::info('Mouvement de stock supprimé lors de l\'annulation de l\'avoir', [
                                'avoir_id' => $avoir->id,
                                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                                'article_id' => $ligne->article_id,
                                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                                'numero' => $avoir->code_avoir,
                            ]);
                        } catch (\Exception $e) {
                            Log::warning('Erreur lors de la suppression du mouvement de stock', [
                                'avoir_id' => $avoir->id,
                                'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                                'article_id' => $ligne->article_id,
                                'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                                'erreur' => $e->getMessage(),
                            ]);
                        }

                        Log::info('Stock remis à jour lors de l\'annulation de l\'avoir', [
                            'avoir_id' => $avoir->id,
                            'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                            'article_id' => $ligne->article_id,
                            'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                            'quantite_retiree_pieces' => $quantiteEnPieces,
                            'quantite_avoir' => $ligne->quantite_avoir,
                            'type_saisie_retour' => $typeSaisieRetour,
                            'nouveau_stock' => $nouveauStock,
                        ]);
                    }
                }

                // Supprimer l'entrée en stock créée lors de la validation (et ses lignes)
                $entreesStock = \App\Models\EntreeStock::where('numero', $avoir->code_avoir)->get();
                foreach ($entreesStock as $entreeStock) {
                    $entreeStock->lignes()->delete();
                    $entreeStock->delete();
                }

                Log::info('Entrées en stock supprimées lors de l\'annulation de l\'avoir', [
                    'avoir_id' => $avoir->id,
                    'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                    'code_avoir' => $avoir->code_avoir,
                    'nombre_entrees' => $entreesStock->count(),
                ]);
            }

            // Générer et enregistrer les écritures de contre-passation seulement si l'avoir était validé
            if ($avoir->statut === 'valide') {
                try {
                    $comptabilisationService = new ComptabilisationService;
                    $ecritures = $comptabilisationService->genererEcrituresAnnulationAvoir($avoir);
                    $comptabilisationService->enregistrerEcritures($ecritures, null, 'annulation_avoir', $avoir->id);

                    Log::info('Écritures de contre-passation créées pour l\'annulation de l\'avoir', [
                        'avoir_id' => $avoir->id,
                        'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                        'nombre_ecritures' => count($ecritures),
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Avoir annulé mais comptabilisation échouée', [
                        'avoir_id' => $avoir->id,
                        'avoir_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('avoirs', $avoir->id),
                        'erreur' => $e->getMessage(),
                    ]);
                }
            }

            $updateData = [
                'statut' => 'annule',
                'date_annulation' => now(),
                'motif_annulation' => $request->motif_annulation,
            ];

            // Ajouter annule_par si la colonne existe
            $annuleParColumn = \App\Services\UuidForeignKeyResolver::columnFor('avoirs', 'annule_par');
            if (\App\Services\UuidForeignKeyResolver::hasColumn('avoirs', $annuleParColumn) && Auth::check()) {
                $updateData[$annuleParColumn] = $annuleParColumn === 'annule_par_uuid'
                    ? \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id())
                    : Auth::id();
            }

            $avoir->update($updateData);

            // Vérifier que annule_par est bien enregistré
            $annuleParFromDb = DB::table('avoirs')->where('id', $avoir->id)
                ->value(\App\Services\UuidForeignKeyResolver::columnFor('avoirs', 'annule_par'));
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
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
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
                'avoir' => $avoir,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'avoir', [
                'avoir_id' => $id,
                'erreur' => $e->getMessage(),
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
                'total_avoirs' => (clone $query)->count(),
                'montantHT' => (clone $query)->sum('montant_ht'),
                'montantTVA' => (clone $query)->sum('montant_tva'),
                'montantPrecompte' => (clone $query)->sum('montant_precompte'),
                'montantTTC' => (clone $query)->sum('montant_ttc'),
                'montantTotal' => (clone $query)->sum('montant_ttc'),
                'enAttente' => (clone $query)->where('statut', 'en_attente')->count(),
                'valides' => (clone $query)->where('statut', 'valide')->count(),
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
     * Obtenir les factures d'un client (vente directe et converties)
     */
    public function facturesClient($clientId): JsonResponse
    {
        try {
            $colonneClientDirect = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'client_uuid');
            $colonneClientConverti = \App\Services\UuidForeignKeyResolver::columnFor('factures', 'client_uuid');
            $valeurClientDirect = str_ends_with($colonneClientDirect, '_uuid')
                ? \App\Services\UuidForeignKeyResolver::keyValue('clients', $clientId)
                : \App\Services\UuidForeignKeyResolver::idForUuid('clients', $clientId);
            $valeurClientConverti = str_ends_with($colonneClientConverti, '_uuid')
                ? \App\Services\UuidForeignKeyResolver::keyValue('clients', $clientId)
                : \App\Services\UuidForeignKeyResolver::idForUuid('clients', $clientId);

            // Factures vente directe
            $facturesVenteDirect = FactureVenteDirect::where($colonneClientDirect, $valeurClientDirect)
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
                        'type' => 'vente_direct',
                    ];
                });

            // Factures converties (depuis bordereaux, proformas, etc.)
            $facturesConverties = Facture::where($colonneClientConverti, $valeurClientConverti)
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
                        'type' => 'convertie',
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
                'erreur' => $e->getMessage(),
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

            if (! $facture) {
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
                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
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
                    'montant_ht' => \App\Support\NumberDisplay::format($montantHT, 2, ',', ' '),
                    'montant_ht_valeur' => $montantHT,
                    'montant_ttc' => \App\Support\NumberDisplay::format($montantTTC, 2, ',', ' '),
                    'montant_ttc_valeur' => $montantTTC,
                    'montant_tva' => \App\Support\NumberDisplay::format($montantTVA, 2, ',', ' '),
                    'montant_tva_valeur' => $montantTVA,
                    'montant_precompte' => \App\Support\NumberDisplay::format($montantPrecompte, 2, ',', ' '),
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
                        $articleId = $ligne->article->id ?? 0;
                        $multiplicateur = AvoirUnit::multiplicateurFacture($ligne);
                        $qteFacturePieces = (float) ($quantitesFacturePieces[$articleId] ?? 0);
                        $qteDejaAvoirisee = (float) ($quantitesDejaAvoirisees[$articleId] ?? 0);
                        $qteRestanteAvoirisable = max(0, $qteFacturePieces - $qteDejaAvoirisee);

                        return [
                            'id' => $ligne->article->id,
                            'article_id' => $ligne->article->id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article->id),
                            'code_article' => $ligne->article->code,
                            'designation' => $ligne->article->nom,
                            'quantite' => $ligne->quantite,
                            'prix_unitaire' => $ligne->prix_vente_ht,
                            'prix_vente_ht' => $ligne->prix_vente_ht,
                            'prix_pour' => $prixPour,
                            'multiplicateur' => $multiplicateur,
                            'conditionnement' => $ligne->article->conditionnement_nom,
                            'conditionnement_libelle' => $ligne->article->conditionnement_libelle,
                            'conditionnement_multiplicateur' => $ligne->article->conditionnement_multiplicateur,
                            'montant_ht' => $ligne->quantite * $ligne->prix_vente_ht,
                            'taux_tva' => $ligne->tva,
                            'montant_tva' => ($ligne->quantite * $ligne->prix_vente_ht) * ($ligne->tva / 100),
                            'montant_ttc' => ($ligne->quantite * $ligne->prix_vente_ht) * (1 + $ligne->tva / 100),
                            'quantite_deja_avoirisee' => $qteDejaAvoirisee,
                            'quantite_restante_avoirisable' => $qteRestanteAvoirisable,
                        ];
                    }),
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
                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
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
                    'montant_ht' => \App\Support\NumberDisplay::format($montantHT, 2, ',', ' '),
                    'montant_ht_valeur' => $montantHT,
                    'montant_ttc' => \App\Support\NumberDisplay::format($montantTTC, 2, ',', ' '),
                    'montant_ttc_valeur' => $montantTTC,
                    'montant_tva' => \App\Support\NumberDisplay::format($montantTVA, 2, ',', ' '),
                    'montant_tva_valeur' => $montantTVA,
                    'montant_precompte' => \App\Support\NumberDisplay::format($montantPrecompte, 2, ',', ' '),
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
                        $multiplicateur = AvoirUnit::multiplicateurFacture($ligne);
                        $articleId = $ligne->article->id ?? 0;
                        $qteFacturePieces = (float) ($quantitesFacturePieces[$articleId] ?? 0);
                        $qteDejaAvoirisee = (float) ($quantitesDejaAvoirisees[$articleId] ?? 0);
                        $qteRestanteAvoirisable = max(0, $qteFacturePieces - $qteDejaAvoirisee);

                        return [
                            'id' => $ligne->article->id,
                            'article_id' => $ligne->article->id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article->id),
                            'code_article' => $ligne->article->code,
                            'designation' => $ligne->article->nom ?? $ligne->nom,
                            'quantite' => $ligne->quantite,
                            'prix_unitaire' => $ligne->prix_vente_ht,
                            'prix_vente_ht' => $ligne->prix_vente_ht,
                            'prix_pour' => $typeUnite,
                            'multiplicateur' => $multiplicateur,
                            'conditionnement' => $ligne->article->conditionnement_nom,
                            'conditionnement_libelle' => $ligne->article->conditionnement_libelle,
                            'conditionnement_multiplicateur' => $ligne->article->conditionnement_multiplicateur,
                            'montant_ht' => $htLigne,
                            'taux_tva' => $tauxTVA,
                            'montant_tva' => $tvaLigne,
                            'montant_ttc' => $ttcLigne,
                            'quantite_deja_avoirisee' => $qteDejaAvoirisee,
                            'quantite_restante_avoirisable' => $qteRestanteAvoirisable,
                        ];
                    }),
                ];
            }

            return response()->json($details);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des détails de la facture', [
                'facture_id' => $factureId,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $factureId),
                'erreur' => $e->getMessage(),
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
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les avoirs avec les mêmes filtres que l'index
            $query = Avoir::with(['client', 'lignes']);
            $this->appliquerRestrictionsAgencesAvoirs($query, $request);

            // Appliquer les filtres
            if ($request->filled('client')) {
                $query->whereHas('client', function ($q) use ($request) {
                    $q->where('nom', 'like', '%'.$request->client.'%');
                });
            }

            if ($request->filled('numero_avoir')) {
                $query->where('code_avoir', 'like', '%'.$request->numero_avoir.'%');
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
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');

            $filename = 'liste_avoirs_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste avoirs', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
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
                'entreprise' => $entreprise,
            ]);

            $pdf->setPaper('a4', 'portrait');

            // Configurer les marges directement via DomPDF (comme pour la liste de clients)
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            return $pdf->download('avoir_'.$avoir->code_avoir.'.pdf');

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF avoir', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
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
                'commentaire_impression' => $avoir->commentaire_impression,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du commentaire d\'impression', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la récupération du commentaire',
            ], 500);
        }
    }

    /**
     * Mettre à jour le commentaire d'impression d'un avoir
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            $avoir = Avoir::findOrFail($id);

            $avoir->update([
                'commentaire_impression' => $request->commentaire_impression,
            ]);

            return response()->json([
                'message' => 'Commentaire d\'impression sauvegardé avec succès',
                'avoir' => $avoir,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du commentaire d\'impression', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la sauvegarde du commentaire',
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
            ->where('statut', 'valide')
            ->where('motif', 'retour_article');

        $hasFactureTypeColumn = Schema::hasColumn('avoirs', 'facture_type');
        if ($factureType !== null && $hasFactureTypeColumn) {
            $query->where('facture_type', $factureType);
        }

        $avoirIds = $query->pluck('id');

        if ($avoirIds->isEmpty()) {
            return [];
        }

        $lignes = LigneAvoir::whereIn('avoir_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('avoirs', $avoirIds))->get();
        $parArticle = [];

        foreach ($lignes as $ligne) {
            $qte = (float) ($ligne->quantite_avoir ?? 0);
            if ($qte <= 0) {
                continue;
            }
            $qtePieces = AvoirUnit::quantiteStock($ligne);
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

        if ($user && ! $user->canViewAllAgencies()) {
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

        $valeursPourTable = function (string $table, array $ids): array {
            $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor($table, 'agence_id');

            return [
                'colonne' => $colonneAgence,
                'valeurs' => str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValues('agences', $ids)
                    : \App\Services\UuidForeignKeyResolver::ids('agences', $ids),
            ];
        };

        return $query->where(function ($q) use ($agenceIds, $hasFactureTypeColumn, $valeursPourTable) {
            $q->whereExists(function ($subQuery) use ($agenceIds, $hasFactureTypeColumn, $valeursPourTable) {
                $subQuery->select(DB::raw(1))
                    ->from('facture_vente_directs')
                    ->whereColumn('facture_vente_directs.id', 'avoirs.facture_reference');

                if ($hasFactureTypeColumn) {
                    $subQuery->whereRaw("(avoirs.facture_type = 'facture_vente_direct' OR avoirs.facture_type IS NULL)");
                }

                $agence = $valeursPourTable('facture_vente_directs', $agenceIds);
                $subQuery->whereIn('facture_vente_directs.'.$agence['colonne'], $agence['valeurs']);
            })
                ->orWhereExists(function ($subQuery) use ($agenceIds, $hasFactureTypeColumn, $valeursPourTable) {
                    $subQuery->select(DB::raw(1))
                        ->from('factures')
                        ->whereColumn('factures.id', 'avoirs.facture_reference');

                    if ($hasFactureTypeColumn) {
                        $subQuery->whereRaw("(avoirs.facture_type = 'facture' OR avoirs.facture_type IS NULL)");
                    }

                    $agence = $valeursPourTable('factures', $agenceIds);
                    $subQuery->whereIn('factures.'.$agence['colonne'], $agence['valeurs']);
                });
        });
    }

    private function appliquerFiltresAvoirs($query, Request $request)
    {
        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($subQuery) use ($recherche) {
                $subQuery->where('code_avoir', 'like', "%{$recherche}%")
                    ->orWhereHas('client', function ($clientQuery) use ($recherche) {
                        $clientQuery->where('nom', 'like', "%{$recherche}%")
                            ->orWhere('code', 'like', "%{$recherche}%");
                    });
            });
        }

        if ($request->filled('client')) {
            $query->whereHas('client', function ($clientQuery) use ($request) {
                $clientQuery->where('nom', 'like', "%{$request->client}%");
            });
        }

        $numeroAvoir = $request->input('numeroAvoir', $request->input('numero_avoir'));
        if (! empty($numeroAvoir)) {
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

    private function getQuantitesFactureEnPieces(Facture|FactureVenteDirect $facture): array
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
            if (! $articleId) {
                continue;
            }

            if ($facture instanceof FactureVenteDirect) {
                $prixPour = $ligne->prix_pour ?? 'pack';
                $multiplicateur = AvoirUnit::multiplicateurFacture($ligne);
                $qtePieces = $prixPour === 'pack' ? $qte * $multiplicateur : $qte;
            } else {
                $typeUnite = $ligne->type_unite ?? 'pack';
                $multiplicateur = AvoirUnit::multiplicateurFacture($ligne);
                // Charger l'article si pas déjà chargé
                if (! $ligne->relationLoaded('article') && $articleId) {
                    $ligne->load('article');
                }
                $qtePieces = $typeUnite === 'pack' ? $qte * $multiplicateur : $qte;
            }

            $parArticle[$articleId] = ($parArticle[$articleId] ?? 0) + $qtePieces;
        }

        return $parArticle;
    }

    private function verifierQuantitesRetour(array $lignes, Facture|FactureVenteDirect $facture): void
    {
        $facture->loadMissing('lignes.article.categorie');
        $factureType = $facture instanceof Facture ? 'facture' : 'facture_vente_direct';
        $facturePieces = $this->getQuantitesFactureEnPieces($facture);
        $dejaRetournees = $this->getQuantitesDejaAvoiriseesPieces($facture->id, $factureType);
        $demandes = [];
        foreach ($lignes as $ligne) {
            $articleId = (int) $ligne['article_id'];
            $demandes[$articleId] = ($demandes[$articleId] ?? 0) + AvoirUnit::quantiteStock(new LigneAvoir($ligne));
            if ($demandes[$articleId] > max(0, ($facturePieces[$articleId] ?? 0) - ($dejaRetournees[$articleId] ?? 0)) + 0.00001) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'lignes' => 'La quantité à retourner dépasse le reste avoirisable de la facture.',
                ]);
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function normaliserUnitesAvoir(array $lignes, Facture|FactureVenteDirect $facture, ?Avoir $avoir = null): array
    {
        return array_map(function (array $ligne) use ($facture, $avoir): array {
            $source = $this->trouverLigneParArticle($facture->lignes, (int) ($ligne['article_id'] ?? 0));
            $type = $ligne['type_saisie_retour'] ?? null;
            if (! $source || ($type !== null && ! in_array($type, ['piece', 'pack'], true))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'lignes' => "L'article et son unité de retour doivent correspondre à la facture.",
                ]);
            }

            $sourceAvoir = $avoir?->lignes ? $this->trouverLigneParArticle($avoir->lignes, (int) ($ligne['article_id'] ?? 0)) : null;

            return array_merge($ligne, AvoirUnit::retour($source, $type, $sourceAvoir));
        }, $lignes);
    }

    private function trouverLigneParArticle(iterable $lignes, int $articleId): ?\Illuminate\Database\Eloquent\Model
    {
        if ($articleId <= 0) {
            return null;
        }

        $articleUuid = \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleId);

        foreach ($lignes as $ligne) {
            $ligneUuid = $ligne->getAttribute('article_uuid');
            if ($articleUuid && $ligneUuid && (string) $ligneUuid === (string) $articleUuid) {
                return $ligne;
            }

            if ((int) ($ligne->getAttribute('article_id') ?? 0) === $articleId) {
                return $ligne;
            }
        }

        return null;
    }

    private function multiplicateurArticle(int $articleId): float
    {
        if ($articleId <= 0) {
            return 1.0;
        }

        $article = Article::with('categorie')->find($articleId);

        return app(ConditionnementResolver::class)->forArticle($article)['multiplicateur'];
    }
}
