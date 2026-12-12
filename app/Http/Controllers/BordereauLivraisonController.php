<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\BordereauLivraison;
use App\Models\Client;
use App\Models\ConversionBordereauFacture;
use App\Models\FactureVenteDirect;
use App\Models\ModePaiement;
use App\Models\Vendeur;
use App\Services\ConditionnementResolver;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BordereauLivraisonController extends Controller
{
    /**
     * Afficher la liste des bordereaux
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = BordereauLivraison::with([
                'client:id,uuid,nom',
                'facture:id,uuid,code_facture',
                'factureVenteDirecte:id,uuid,acheteur',
                'agence:id,uuid,libelle',
                'livraisons:id,uuid,'.UuidForeignKeyResolver::columnFor('livraisons', 'bordereau_id').',statut,code_livraison',
                'creeur:id,uuid,name',
                'valideur:id,uuid,name',
                'annuleur:id,uuid,name',
            ])
                ->filterByAgency(); // Filtre automatique par agence selon le rôle

            // Exclure les agences en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn($this->colonneBordereau('agence_uuid'), $this->valeursAgence($validAgencyIds));
            } else {
                // Si aucune agence valide, ne rien retourner
                $query->whereRaw('1 = 0');
            }

            if ($agenceId = (UuidForeignKeyResolver::value($request, 'agence', 'agences') ?? $request->input('agence_id'))) {
                $query->where($this->colonneBordereau('agence_uuid'), $this->valeurAgence($agenceId));
            }

            // Recherche par numéro bordereau, client
            if ($request->has('recherche') && ! empty($request->recherche)) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->where('numero_bordereau', 'like', "%{$recherche}%")
                        ->orWhereHas('client', function ($clientQuery) use ($recherche) {
                            $clientQuery->where('nom', 'like', "%{$recherche}%")
                                ->orWhere('code', 'like', "%{$recherche}%");
                        });
                });
            }

            // Filtre par statut
            if ($request->has('statut') && ! empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            // Filtre par type de document
            if ($request->has('type_document') && ! empty($request->type_document)) {
                $query->where('type_document', $request->type_document);
            }

            // Filtre par statut de bordereau (pour les conversions)
            // Par défaut, exclure les bordereaux convertis sauf si on demande explicitement les convertis
            if ($request->has('statut_bordereau') && ! empty($request->statut_bordereau)) {
                switch ($request->statut_bordereau) {
                    case 'livre':
                        // Inclure les bordereaux livrés OU ayant une livraison en cours, mais EXCLURE les convertis
                        $query->where(function ($q) {
                            $q->where('statut', 'livre')
                                ->orWhereHas('livraisons', function ($livraisonQuery) {
                                    $livraisonQuery->where('statut', 'en_cours');
                                });
                        })
                            ->whereNull($this->colonneBordereau('facture_uuid'))
                            ->whereNull($this->colonneBordereau('facture_normale_uuid'))
                            ->whereNull($this->colonneBordereau('facture_vente_direct_uuid')); // Exclure les BL issus de FVD
                        break;
                    case 'converti':
                        $query->where('statut', 'converti');
                        break;
                    case 'annule':
                        $query->where('statut', 'annule');
                        break;
                    case 'non_converti':
                        // Inclure les bordereaux livrés OU ayant une livraison en cours non convertis
                        $query->where(function ($q) {
                            $q->where('statut', 'livre')
                                ->orWhereHas('livraisons', function ($livraisonQuery) {
                                    $livraisonQuery->where('statut', 'en_cours');
                                });
                        })
                            ->whereNull($this->colonneBordereau('facture_uuid'))
                            ->whereNull($this->colonneBordereau('facture_vente_direct_uuid')); // Exclure les BL issus de FVD
                        break;
                }
            }

            // Filtre par date début
            if ($request->has('date_debut') && ! empty($request->date_debut)) {
                $query->where('date_bordereau', '>=', $request->date_debut);
            }

            // Filtre par date fin
            if ($request->has('date_fin') && ! empty($request->date_fin)) {
                $query->where('date_bordereau', '<=', $request->date_fin);
            }

            // Par défaut, inclure tous les bordereaux (convertis et non convertis)
            // L'exclusion des convertis ne s'applique que si on demande explicitement 'non_converti'
            if ($request->has('statut_bordereau') && $request->statut_bordereau === 'non_converti') {
                $query->where(function ($q) {
                    $q->whereNull($this->colonneBordereau('facture_uuid'))
                        ->whereNull($this->colonneBordereau('facture_normale_uuid'));
                });
            } elseif ($request->has('statut_bordereau') && $request->statut_bordereau === 'converti') {
                // Si on demande explicitement les convertis
                $query->where(function ($q) {
                    $q->whereNotNull($this->colonneBordereau('facture_uuid'))
                        ->orWhereNotNull($this->colonneBordereau('facture_normale_uuid'));
                });
            }
            // Sinon, on inclut tous les bordereaux (pas d'exclusion par défaut)

            $formaterBordereau = function ($bordereau) {
                // Déterminer le nom du client
                $nomClient = 'N/A';
                if ($bordereau->client) {
                    $nomClient = $bordereau->client->nom;
                } elseif ($bordereau->factureVenteDirecte && $bordereau->factureVenteDirecte->acheteur) {
                    $nomClient = $bordereau->factureVenteDirecte->acheteur;
                }

                // Formater les livraisons pour inclure seulement les informations nécessaires
                $livraisons = $bordereau->livraisons ? $bordereau->livraisons->map(function ($livraison) {
                    return [
                        'id' => $livraison->id,
                        'statut' => $livraison->statut,
                        'code_livraison' => $livraison->code_livraison,
                    ];
                })->toArray() : [];

                // Déterminer qui a effectué l'action selon le statut
                $actionPar = null;
                $actionLabel = null;
                switch ($bordereau->statut) {
                    case 'valide':
                        if ($bordereau->valideur) {
                            $actionPar = $bordereau->valideur->name;
                            $actionLabel = 'Validé par';
                        }
                        break;
                    case 'annule':
                    case 'annulé':
                        if ($bordereau->annuleur) {
                            $actionPar = $bordereau->annuleur->name;
                            $actionLabel = 'Annulé par';
                        }
                        break;
                    case 'livre':
                        if ($bordereau->valideur) {
                            $actionPar = $bordereau->valideur->name;
                            $actionLabel = 'Validé par';
                        }
                        break;
                    case 'en_cours':
                        // Si le bordereau est en cours via une livraison, on pourrait afficher qui a créé la livraison
                        // Pour l'instant, on affiche qui a validé le bordereau
                        if ($bordereau->valideur) {
                            $actionPar = $bordereau->valideur->name;
                            $actionLabel = 'Validé par';
                        }
                        break;
                }

                return [
                    'id' => $bordereau->id,
                    'numero_bordereau' => $bordereau->numero_bordereau,
                    'date_bordereau' => $bordereau->date_bordereau->format('d/m/Y'),
                    'client' => $nomClient,
                    'facture_reference' => $bordereau->facture ? $bordereau->facture->code_facture : 'N/A',
                    'nombre_articles' => $bordereau->total_articles,
                    'montant_ttc' => number_format($bordereau->montant_ttc, 0, ',', ' '),
                    'statut' => $bordereau->statut,
                    'converti' => $bordereau->statut === 'converti',
                    'facture_id' => $bordereau->facture_id, 'facture_uuid' => $bordereau->facture_uuid,
                    'facture_normale_id' => $bordereau->facture_normale_id, 'facture_normale_uuid' => $bordereau->facture_normale_uuid,
                    'facture_vente_direct_id' => $bordereau->facture_vente_direct_id, 'facture_vente_direct_uuid' => $bordereau->facture_vente_direct_uuid,
                    'bon_commande_id' => $bordereau->bon_commande_id, 'bon_commande_uuid' => $bordereau->bon_commande_uuid,
                    'type_document' => $bordereau->type_document,
                    'date_livraison' => $bordereau->date_livraison_prevue ? $bordereau->date_livraison_prevue->format('d/m/Y') : 'N/A',
                    'agence_id' => $bordereau->agence_id, 'agence_uuid' => $bordereau->agence_uuid,
                    'agence_nom' => $bordereau->agence ? $bordereau->agence->libelle : 'N/A',
                    'cree_par' => $bordereau->creeur ? $bordereau->creeur->name : null, 'cree_par_uuid' => $bordereau->cree_par_uuid,
                    'cree_par_id' => $bordereau->cree_par,
                    'valide_par' => $bordereau->valideur ? $bordereau->valideur->name : null, 'valide_par_uuid' => $bordereau->valide_par_uuid,
                    'annule_par' => $bordereau->annuleur ? $bordereau->annuleur->name : null, 'annule_par_uuid' => $bordereau->annule_par_uuid,
                    'action_par' => $actionPar,
                    'action_label' => $actionLabel,
                    'livraisons' => $livraisons,
                ];
            };

            $query->orderBy('created_at', 'desc');

            if ($request->boolean('paginate')) {
                $parPage = (int) $request->integer('per_page', 10);
                $parPage = $parPage > 0 ? min($parPage, 100) : 10;

                $paginateur = $query->paginate($parPage);
                $paginateur->through($formaterBordereau);

                return response()->json($paginateur);
            }

            $bordereaux = $query->get()->map($formaterBordereau);

            return response()->json($bordereaux);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des bordereaux', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des bordereaux'], 500);
        }
    }

    /**
     * Afficher un bordereau spécifique
     */
    public function show($id): JsonResponse
    {
        try {
            $bordereauModel = UuidForeignKeyResolver::findModel(BordereauLivraison::class, $id);

            if ($bordereauModel === null) {
                Log::warning('Bordereau non trouvé', ['id_recherche' => $id]);

                return response()->json(['error' => 'Bordereau non trouvé'], 404);
            }

            Log::info('Bordereau trouvé', ['id' => $bordereauModel->id, 'numero' => $bordereauModel->numero_bordereau]);

            Log::info('Méthode show appelée', ['id' => $bordereauModel->id, 'numero' => $bordereauModel->numero_bordereau]);

            $bordereauModel->load([
                'client',
                'facture',
                'factureNormale',
                'bonCommande',
                'transporteur',
                'articles.article.categorie', // Charger la relation article avec categorie
                'agence',
            ]);

            // Fonction helper pour nettoyer une valeur numérique
            $nettoyerMontant = function ($value) {
                if (is_null($value) || $value === '') {
                    return 0;
                }
                // Si c'est une chaîne, remplacer toutes les virgules par des points et supprimer les caractères non numériques sauf un point
                if (is_string($value)) {
                    $value = str_replace(',', '.', $value);
                    // Supprimer tous les caractères non numériques sauf un seul point
                    $cleaned = preg_replace('/[^0-9.]/', '', $value);
                    // S'il y a plusieurs points, ne garder que le premier
                    $parts = explode('.', $cleaned);
                    if (count($parts) > 2) {
                        $cleaned = $parts[0].'.'.implode('', array_slice($parts, 1));
                    }
                    $value = $cleaned;
                }
                $floatValue = floatval($value);

                return is_nan($floatValue) || is_infinite($floatValue) ? 0 : $floatValue;
            };

            // Construire les données manuellement pour éviter les erreurs de cast sur données corrompues
            $data = [
                'id' => $bordereauModel->id,
                'numero_bordereau' => $bordereauModel->numero_bordereau,
                'date_bordereau' => $bordereauModel->date_bordereau,
                'statut' => $bordereauModel->statut,
                'client_id' => $bordereauModel->client_id, 'client_uuid' => $bordereauModel->client_uuid,
                'agence_id' => $bordereauModel->agence_id, 'agence_uuid' => $bordereauModel->agence_uuid,
                'bon_commande_id' => $bordereauModel->bon_commande_id, 'bon_commande_uuid' => $bordereauModel->bon_commande_uuid,
                'facture_id' => $bordereauModel->facture_id, 'facture_uuid' => $bordereauModel->facture_uuid,
                'facture_normale_id' => $bordereauModel->facture_normale_id, 'facture_normale_uuid' => $bordereauModel->facture_normale_uuid,
                'adresse_livraison' => $bordereauModel->adresse_livraison,
                'contact_livraison' => $bordereauModel->contact_livraison,
                'transporteur_id' => $bordereauModel->transporteur_id, 'transporteur_uuid' => $bordereauModel->transporteur_uuid,
                'date_livraison_prevue' => $bordereauModel->date_livraison_prevue,
                'heure_livraison' => $bordereauModel->heure_livraison,
                'observations' => $bordereauModel->observations,
                'montant_ht' => $nettoyerMontant($bordereauModel->getAttributes()['montant_ht'] ?? null),
                'montant_tva' => $nettoyerMontant($bordereauModel->getAttributes()['montant_tva'] ?? null),
                'montant_precompte' => $nettoyerMontant($bordereauModel->getAttributes()['montant_precompte'] ?? null),
                'montant_ttc' => $nettoyerMontant($bordereauModel->getAttributes()['montant_ttc'] ?? null),
                'total_articles' => $bordereauModel->total_articles ?? 0,
                'created_at' => $bordereauModel->created_at ? $bordereauModel->created_at->toDateTimeString() : null,
                'updated_at' => $bordereauModel->updated_at ? $bordereauModel->updated_at->toDateTimeString() : null,
                'converti' => $bordereauModel->statut === 'converti',
                'client' => $bordereauModel->client ? [
                    'id' => $bordereauModel->client->id,
                    'nom' => $bordereauModel->client->nom,
                    'code' => $bordereauModel->client->code ?? null,
                ] : null,
                'agence' => $bordereauModel->agence ? [
                    'id' => $bordereauModel->agence->id,
                    'nom' => $bordereauModel->agence->nom,
                ] : null,
                'bonCommande' => $bordereauModel->bonCommande ? [
                    'id' => $bordereauModel->bonCommande->id,
                    'numero' => $bordereauModel->bonCommande->numero_bon_commande ?? null,
                ] : null,
                'articles' => [],
            ];

            // Construire les articles manuellement avec nettoyage des montants
            // Utiliser getAttributes() pour obtenir les valeurs brutes avant le cast
            foreach ($bordereauModel->articles as $ligne) {
                $attributes = $ligne->getAttributes();
                $ligneArticle = [
                    'id' => $ligne->id,
                    'article_id' => $ligne->article_id, 'article_uuid' => $ligne->article_uuid,
                    'quantite_commande' => floatval($attributes['quantite_commande'] ?? 0),
                    'quantite_livree' => floatval($attributes['quantite_livree'] ?? 0),
                    'prix_unitaire' => $nettoyerMontant($attributes['prix_unitaire'] ?? null),
                    'taux_tva' => $nettoyerMontant($attributes['taux_tva'] ?? null),
                    'type_unite' => $attributes['type_unite'] ?? 'pack',
                    'conditionnement' => $attributes['conditionnement'] ?? null,
                    'multiplicateur' => (float) ($attributes['multiplicateur'] ?? 1),
                    'montant_ht' => $nettoyerMontant($attributes['montant_ht'] ?? null),
                    'montant_tva' => $nettoyerMontant($attributes['montant_tva'] ?? null),
                    'montant_precompte' => $nettoyerMontant($attributes['montant_precompte'] ?? null),
                    'montant_ttc' => $nettoyerMontant($attributes['montant_ttc'] ?? null),
                    'code_article' => $ligne->article ? ($ligne->article->code ?? 'N/A') : 'N/A',
                    'designation' => $ligne->article ? ($ligne->article->nom ?? 'Article') : 'Article',
                    'article' => $ligne->article ? [
                        'id' => $ligne->article->id,
                        'code' => $ligne->article->code ?? null,
                        'nom' => $ligne->article->nom ?? null,
                        'conditionnement' => $ligne->article->conditionnement ?? null,
                        'conditionnement_libelle' => $ligne->article->conditionnement_libelle,
                        'conditionnement_multiplicateur' => $ligne->article->conditionnement_multiplicateur,
                    ] : null,
                ];
                $data['articles'][] = $ligneArticle;
            }

            // Recalculer les montants totaux à partir des lignes pour garantir la cohérence
            if (count($data['articles']) > 0) {
                $totalHT = 0;
                $totalTVA = 0;
                $totalPrecompte = 0;
                $totalTTC = 0;

                // Recalculer le précompte pour chaque ligne si nécessaire
                foreach ($data['articles'] as &$ligneArticle) {
                    $montantHTLigne = floatval($ligneArticle['montant_ht'] ?? 0);
                    $montantTVALigne = floatval($ligneArticle['montant_tva'] ?? 0);
                    $montantPrecompteLigne = floatval($ligneArticle['montant_precompte'] ?? 0);
                    $montantTTCLigne = floatval($ligneArticle['montant_ttc'] ?? 0);

                    // Si le précompte est à 0 mais que le TTC est supérieur à HT + TVA, calculer le précompte
                    if ($montantPrecompteLigne == 0 && $montantTTCLigne > ($montantHTLigne + $montantTVALigne)) {
                        $montantPrecompteLigne = $montantTTCLigne - $montantHTLigne - $montantTVALigne;
                        // Mettre à jour dans le tableau pour que ce soit visible dans les données retournées
                        $ligneArticle['montant_precompte'] = $montantPrecompteLigne;
                    }

                    $totalHT += $montantHTLigne;
                    $totalTVA += $montantTVALigne;
                    $totalPrecompte += $montantPrecompteLigne;

                    // Utiliser le TTC de la ligne si disponible, sinon le calculer
                    if ($montantTTCLigne > 0) {
                        $totalTTC += $montantTTCLigne;
                    } else {
                        $totalTTC += $montantHTLigne + $montantTVALigne + $montantPrecompteLigne;
                    }
                }
                unset($ligneArticle); // Important : détruire la référence

                // Si le précompte total est toujours 0, essayer de le récupérer depuis le bon de commande source
                if ($totalPrecompte == 0 && $bordereauModel->bonCommande) {
                    $bonCommande = $bordereauModel->bonCommande;
                    $bonCommandeAttributes = $bonCommande->getAttributes();
                    $montantPrecompteBC = $nettoyerMontant($bonCommandeAttributes['montant_precompte'] ?? null);
                    $tauxPrecompteBC = $nettoyerMontant($bonCommandeAttributes['precompte'] ?? null);

                    // Si le bon de commande a un précompte, le répartir proportionnellement
                    if ($montantPrecompteBC > 0) {
                        $totalPrecompte = $montantPrecompteBC;
                    } elseif ($tauxPrecompteBC > 0 && $totalHT > 0) {
                        // Calculer le précompte à partir du taux
                        $totalPrecompte = $totalHT * ($tauxPrecompteBC / 100);
                    }

                    // Si on a trouvé un précompte, le répartir proportionnellement sur chaque ligne
                    if ($totalPrecompte > 0 && $totalHT > 0) {
                        foreach ($data['articles'] as &$ligneArticle) {
                            $montantHTLigne = floatval($ligneArticle['montant_ht'] ?? 0);
                            $proportion = $montantHTLigne / $totalHT;
                            $ligneArticle['montant_precompte'] = $totalPrecompte * $proportion;
                        }
                        unset($ligneArticle);
                    }
                }

                // Vérification finale : si le précompte total est toujours 0 mais que le TTC total inclut un précompte,
                // le calculer à partir du TTC stocké dans le bordereau - HT - TVA
                if ($totalPrecompte == 0) {
                    $attributes = $bordereauModel->getAttributes();
                    $montantTTCBordereau = $nettoyerMontant($attributes['montant_ttc'] ?? null);
                    if ($montantTTCBordereau > ($totalHT + $totalTVA)) {
                        $totalPrecompte = $montantTTCBordereau - $totalHT - $totalTVA;

                        // Répartir le précompte proportionnellement sur chaque ligne
                        if ($totalHT > 0 && $totalPrecompte > 0) {
                            foreach ($data['articles'] as &$ligneArticle) {
                                $montantHTLigne = floatval($ligneArticle['montant_ht'] ?? 0);
                                $proportion = $montantHTLigne / $totalHT;
                                $ligneArticle['montant_precompte'] = $totalPrecompte * $proportion;
                            }
                            unset($ligneArticle);
                        }
                    }
                }

                // Mettre à jour les montants globaux avec les totaux calculés depuis les lignes
                $data['montant_ht'] = $totalHT;
                $data['montant_tva'] = $totalTVA;
                $data['montant_precompte'] = $totalPrecompte;
                // Le TTC doit être HT + TVA + Précompte
                $data['montant_ttc'] = $totalHT + $totalTVA + $totalPrecompte;
            }

            return response()->json($data);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement du bordereau', [
                'id_param' => $id,
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement du bordereau: '.$e->getMessage()], 500);
        }
    }

    /**
     * Créer un nouveau bordereau
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->filled('facture_uuid') && ! $request->filled('facture_id')) {
            $request->merge(['facture_id' => \App\Services\UuidForeignKeyResolver::value($request, 'facture', 'factures')]);
        }
        if ($request->filled('facture_vente_direct_uuid') && ! $request->filled('facture_vente_direct_id')) {
            $request->merge(['facture_vente_direct_id' => \App\Services\UuidForeignKeyResolver::value($request, 'facture_vente_direct', 'facture_vente_directs')]);
        }
        if ($request->filled('transporteur_uuid') && ! $request->filled('transporteur_id')) {
            $request->merge(['transporteur_id' => \App\Services\UuidForeignKeyResolver::value($request, 'transporteur', 'transporteurs')]);
        }
        if ($request->filled('bon_commande_uuid') && ! $request->filled('bon_commande_id')) {
            $request->merge(['bon_commande_id' => \App\Services\UuidForeignKeyResolver::value($request, 'bon_commande', 'bons_commande')]);
        }
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            // Debug: afficher les données reçues
            Log::info('Données reçues pour création bordereau:', $request->all());

            DB::beginTransaction();

            $request->validate([
                'date_bordereau' => 'required|date',
                'client_id' => 'nullable|exists:clients,id',

                'client_uuid' => 'nullable|exists:clients,uuid',
                'agence_id' => 'required_without:agence_uuid|nullable|exists:agences,id',

                'agence_uuid' => 'required_without:agence_id|nullable|exists:agences,uuid',
                'facture_id' => 'nullable',
                'bon_commande_id' => 'nullable',
                'facture_normale_id' => 'nullable',
                'facture_vente_direct_id' => 'nullable|exists:facture_vente_directs,id',

                'facture_vente_direct_uuid' => 'nullable|exists:facture_vente_directs,uuid',
                'type_document' => 'nullable|in:facture_vente_directe,bon_commande,facture_normale',
                'numero_bordereau' => 'required|string|max:100',
                'adresse_livraison' => 'required|string|max:500',
                'contact_livraison' => 'nullable|string|max:255',
                'total_articles' => 'required|integer|min:1',
                'montant_ht' => 'required|numeric|min:0',
                'montant_tva' => 'required|numeric|min:0',
                'montant_ttc' => 'required|numeric|min:0',
                'transporteur_id' => 'nullable|exists:transporteurs,id',

                'transporteur_uuid' => 'nullable|exists:transporteurs,uuid',
                'date_livraison_prevue' => 'nullable|date',
                'heure_livraison' => 'nullable|date_format:H:i',
                'observations' => 'nullable|string|max:1000',
                'lignes' => 'required|array|min:1',
            ]);

            $bordereau = BordereauLivraison::create([
                'numero_bordereau' => $request->numero_bordereau,
                'date_bordereau' => $request->date_bordereau,
                'client_id' => $request->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id),
                'agence_id' => $request->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id),
                'facture_id' => $request->facture_id ?: null, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $request->facture_id ?: null),
                'bon_commande_id' => $request->bon_commande_id ?: null, 'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $request->bon_commande_id ?: null),
                'facture_normale_id' => $request->facture_normale_id ?: null, 'facture_normale_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $request->facture_normale_id ?: null),
                'facture_vente_direct_id' => $request->facture_vente_direct_id ?: null, 'facture_vente_direct_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $request->facture_vente_direct_id ?: null),
                'type_document' => $request->type_document ?: null,
                'adresse_livraison' => $request->adresse_livraison ?: null,
                'contact_livraison' => $request->contact_livraison ?: null,
                'total_articles' => $request->total_articles,
                'montant_ht' => $request->montant_ht,
                'montant_tva' => $request->montant_tva,
                'montant_precompte' => $request->montant_precompte ?? 0,
                'montant_ttc' => $request->montant_ttc,
                'transporteur_id' => $request->transporteur_id ?: null, 'transporteur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('transporteurs', $request->transporteur_id ?: null),
                'date_livraison_prevue' => $request->date_livraison_prevue ?: null,
                'heure_livraison' => $request->heure_livraison ?: null,
                'observations' => $request->observations ?: null,
                'statut' => 'brouillon',
                'cree_par' => auth()->id(),
                'cree_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            // Créer les lignes du bordereau
            foreach ($request->lignes as $ligne) {
                if (! empty($ligne['designation']) && $ligne['quantite'] > 0) {
                    $article = Article::with('categorie')->find((int) $ligne['article_id']);
                    $typeUnite = ($ligne['type_unite'] ?? 'pack') === 'pack' ? 'pack' : 'piece';
                    $conditionnement = app(ConditionnementResolver::class)->forArticle($article);
                    Log::info('📦 Création ligne bordereau', [
                        'article_id' => $ligne['article_id'],
                        'article_uuid' => $ligne['article_uuid'] ?? null,
                        'quantite' => $ligne['quantite'],
                        'prix_unitaire' => $ligne['prix_unitaire'],
                        'taux_tva' => $ligne['taux_tva'] ?? 0,
                        'montant_ht' => $ligne['montant_ht'],
                        'montant_tva' => $ligne['montant_tva'],
                        'montant_ttc' => $ligne['montant_ttc'],
                    ]);

                    $conditionnementLibelle = trim((string) ($ligne['conditionnement'] ?? $ligne['unite'] ?? ''));
                    $multiplicateurLigne = (float) ($ligne['multiplicateur'] ?? 0);

                    if ($conditionnementLibelle === '') {
                        $conditionnementLibelle = $typeUnite === 'pack'
                            ? (string) ($conditionnement['libelle'] ?? 'Pack')
                            : (string) ($conditionnement['sousConditionnement']['libelle'] ?? 'Pièce');
                    }

                    if ($multiplicateurLigne <= 0) {
                        $multiplicateurLigne = $typeUnite === 'pack'
                            ? (float) ($conditionnement['multiplicateur'] ?? 1)
                            : 1.0;
                    }

                    $bordereau->articles()->create([
                        'article_id' => (int) $ligne['article_id'],
                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', (int) $ligne['article_id']),
                        'quantite_commande' => (int) $ligne['quantite'],
                        'quantite_livree' => 0,
                        'quantite_partielle' => (int) $ligne['quantite'],
                        'type_unite' => $typeUnite,
                        'conditionnement' => $conditionnementLibelle,
                        'multiplicateur' => $multiplicateurLigne,
                        'prix_unitaire' => (float) $ligne['prix_unitaire'],
                        'taux_tva' => (float) ($ligne['taux_tva'] ?? 0),
                        'montant_ht' => (float) $ligne['montant_ht'],
                        'montant_tva' => (float) $ligne['montant_tva'],
                        'montant_precompte' => (float) ($ligne['montant_precompte'] ?? 0),
                        'montant_ttc' => (float) $ligne['montant_ttc'],
                    ]);
                }
            }

            DB::commit();

            \App\Models\ActivityLog::log(
                action: 'created',
                user: auth()->user(),
                model: $bordereau,
                description: "Bordereau de livraison créé ({$bordereau->numero_bordereau})",
                properties: ['numero_bordereau' => $bordereau->numero_bordereau]
            );

            return response()->json($bordereau, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création bordereau: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());

            return response()->json(['error' => 'Erreur lors de la création du bordereau: '.$e->getMessage()], 500);
        }
    }

    /**
     * Valider un bordereau
     */
    public function valider(BordereauLivraison $bordereau): JsonResponse
    {
        try {
            // Vérifier que le bordereau n'est pas déjà validé
            if ($bordereau->statut === 'valide') {
                return response()->json(['message' => 'Bordereau déjà validé'], 400);
            }

            // Vérifier que le bordereau n'est pas annulé
            if ($bordereau->statut === 'annule') {
                return response()->json(['error' => 'Impossible de valider un bordereau annulé'], 400);
            }

            $bordereau->update([
                'statut' => 'valide',
                'valide_par' => auth()->id() ?? 1,
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id() ?? 1),
                'date_validation' => now(),
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $bordereau,
                description: "Bordereau de livraison validé ({$bordereau->numero_bordereau})",
                properties: ['numero_bordereau' => $bordereau->numero_bordereau]
            );

            Log::info('Bordereau validé', [
                'bordereau_id' => $bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id),
                'numero' => $bordereau->numero_bordereau,
                'valide_par' => auth()->id(),
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            return response()->json(['message' => 'Bordereau validé avec succès']);
        } catch (\Exception $e) {
            Log::error('Erreur validation bordereau: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la validation: '.$e->getMessage()], 500);
        }
    }

    /**
     * Annuler un bordereau
     */
    public function annuler(Request $request, BordereauLivraison $bordereau): JsonResponse
    {
        try {
            // Vérifier que le bordereau n'est pas validé
            if ($bordereau->statut === 'valide') {
                return response()->json(['error' => 'Impossible d\'annuler un bordereau validé. Seuls les bordereaux en brouillon ou en attente peuvent être annulés.'], 400);
            }

            // Vérifier que le bordereau n'est pas déjà livré
            if ($bordereau->statut === 'livre') {
                return response()->json(['error' => 'Impossible d\'annuler un bordereau déjà livré'], 400);
            }

            // Vérifier que le bordereau n'est pas déjà converti
            if ($bordereau->statut === 'converti') {
                return response()->json(['error' => 'Impossible d\'annuler un bordereau déjà converti en facture'], 400);
            }

            // Vérifier que le bordereau n'est pas déjà annulé
            if ($bordereau->statut === 'annule') {
                return response()->json(['message' => 'Bordereau déjà annulé'], 400);
            }

            $request->validate([
                'motif' => 'required|string|max:500',
            ]);

            $bordereau->update([
                'statut' => 'annule',
                'annule_par' => auth()->id() ?? 1,
                'annule_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id() ?? 1),
                'date_annulation' => now(),
                'motif_annulation' => $request->motif,
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $bordereau,
                description: "Bordereau de livraison annulé ({$bordereau->numero_bordereau})",
                properties: ['numero_bordereau' => $bordereau->numero_bordereau]
            );

            Log::info('Bordereau annulé', [
                'bordereau_id' => $bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id),
                'numero' => $bordereau->numero_bordereau,
                'motif' => $request->motif,
                'annule_par' => auth()->id(),
                'annule_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            return response()->json(['message' => 'Bordereau annulé avec succès']);
        } catch (\Exception $e) {
            Log::error('Erreur annulation bordereau: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de l\'annulation: '.$e->getMessage()], 500);
        }
    }

    /**
     * Marquer un bordereau comme livré
     */
    public function marquerLivre($id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $bordereau = BordereauLivraison::with('bonCommande')->findOrFail($id);

            // Vérifier que le bordereau n'est pas déjà converti en facture
            if ($bordereau->converti) {
                DB::rollBack();

                return response()->json([
                    'error' => 'Ce bordereau a déjà été converti en facture',
                ], 400);
            }

            $bordereau->update([
                'statut' => 'livre',
                'date_livraison_effective' => now(),
            ]);

            // Mettre à jour le statut du bon de commande associé en "valide"
            if ($bordereau->bon_commande_id && $bordereau->bonCommande) {
                $bonCommande = $bordereau->bonCommande;
                // Ne mettre à jour que si le BC n'est pas déjà validé ou annulé
                if (! in_array($bonCommande->statut, ['valide', 'validee', 'annule', 'annulee'])) {
                    $bonCommande->update(['statut' => 'valide']);
                    Log::info('Statut du bon de commande mis à jour en "valide" après livraison du bordereau', [
                        'bon_commande_id' => $bonCommande->id, 'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $bonCommande->id),
                        'code_bon_commande' => $bonCommande->code_bon_commande,
                        'bordereau_id' => $bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id),
                    ]);
                }
            }

            Log::info('Bordereau marqué comme livré', [
                'bordereau_id' => $id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $id),
                'numero' => $bordereau->numero_bordereau,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Bordereau marqué comme livré avec succès',
                'bordereau' => $bordereau->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors du marquage du bordereau comme livré', [
                'bordereau_id' => $id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $id),
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la mise à jour du statut'], 500);
        }
    }

    /**
     * Générer un numéro de bordereau unique
     */
    public function genererNumero(): JsonResponse
    {
        try {
            $annee = date('Y');
            $dernierBordereau = BordereauLivraison::where('numero_bordereau', 'like', "BL-{$annee}-%")
                ->orderBy('numero_bordereau', 'desc')
                ->first();

            if ($dernierBordereau) {
                $dernierNumero = (int) substr($dernierBordereau->numero_bordereau, -4);
                $nouveauNumero = $dernierNumero + 1;
            } else {
                $nouveauNumero = 1;
            }

            $numero = sprintf('BL-%s-%04d', $annee, $nouveauNumero);

            return response()->json(['numero' => $numero]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la génération du numéro'], 500);
        }
    }

    /**
     * Vérifier si un numéro de bordereau existe déjà
     */
    public function verifierNumero(Request $request): JsonResponse
    {
        try {
            $numero = $request->get('numero');

            if (! $numero) {
                return response()->json(['error' => 'Numéro requis'], 400);
            }

            $exists = BordereauLivraison::where('numero_bordereau', $numero)->exists();

            return response()->json(['exists' => $exists]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la vérification'], 500);
        }
    }

    /**
     * Obtenir les statistiques
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            $query = BordereauLivraison::query()->filterByAgency();

            $user = auth()->user();
            if ($user && $user->canViewAllAgencies()) {
                $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
                if (! empty($validAgencyIds)) {
                    $query->whereIn($this->colonneBordereau('agence_uuid'), $this->valeursAgence($validAgencyIds));
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            if ($request->filled('recherche')) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->where('numero_bordereau', 'like', "%{$recherche}%")
                        ->orWhereHas('client', function ($clientQuery) use ($recherche) {
                            $clientQuery->where('nom', 'like', "%{$recherche}%")
                                ->orWhere('code', 'like', "%{$recherche}%");
                        });
                });
            }

            if ($request->filled('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->filled('type_document')) {
                $query->where('type_document', $request->type_document);
            }

            if ($request->filled('date_debut')) {
                $query->where('date_bordereau', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->where('date_bordereau', '<=', $request->date_fin);
            }

            if ($request->has('statut_bordereau') && $request->statut_bordereau === 'non_converti') {
                $query->where(function ($q) {
                    $q->whereNull($this->colonneBordereau('facture_uuid'))
                        ->whereNull($this->colonneBordereau('facture_normale_uuid'));
                });
            } elseif ($request->has('statut_bordereau') && $request->statut_bordereau === 'converti') {
                $query->where(function ($q) {
                    $q->whereNotNull($this->colonneBordereau('facture_uuid'))
                        ->orWhereNotNull($this->colonneBordereau('facture_normale_uuid'));
                });
            }

            $colonneBordereauLivraison = UuidForeignKeyResolver::columnFor('livraisons', 'bordereau_uuid');
            $colonneProprietaireBordereau = UuidForeignKeyResolver::keyColumn('bordereaux_livraison');
            $conditionLivraison = "livraisons.{$colonneBordereauLivraison} = bordereaux_livraison.{$colonneProprietaireBordereau}";

            $lignes = (clone $query)
                ->selectRaw('COUNT(*) as total_bordereaux')
                ->selectRaw("SUM(CASE WHEN statut = 'valide' AND NOT EXISTS (SELECT 1 FROM livraisons WHERE {$conditionLivraison} AND livraisons.statut IN ('en_preparation', 'en_cours')) THEN 1 ELSE 0 END) as bordereaux_valides")
                ->selectRaw("SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as bordereaux_en_attente")
                ->selectRaw("SUM(CASE WHEN statut = 'en_preparation' THEN 1 ELSE 0 END) as bordereaux_en_preparation")
                ->selectRaw("SUM(CASE WHEN statut = 'annule' THEN 1 ELSE 0 END) as bordereaux_annules")
                ->selectRaw("SUM(CASE WHEN statut = 'livre' THEN 1 ELSE 0 END) as bordereaux_livres")
                ->selectRaw("SUM(CASE WHEN EXISTS (SELECT 1 FROM livraisons WHERE {$conditionLivraison} AND livraisons.statut = 'en_cours') THEN 1 ELSE 0 END) as bordereaux_avec_livraisons_en_cours")
                ->selectRaw("SUM(CASE WHEN EXISTS (SELECT 1 FROM livraisons WHERE {$conditionLivraison} AND livraisons.statut = 'terminee') THEN 1 ELSE 0 END) as bordereaux_avec_livraisons_terminees")
                ->first();

            $stats = [
                'total_bordereaux' => (int) ($lignes->total_bordereaux ?? 0),
                'bordereaux_valides' => (int) ($lignes->bordereaux_valides ?? 0),
                'bordereaux_en_attente' => (int) ($lignes->bordereaux_en_attente ?? 0),
                'bordereaux_en_preparation' => (int) ($lignes->bordereaux_en_preparation ?? 0),
                'bordereaux_annules' => (int) ($lignes->bordereaux_annules ?? 0),
                'bordereaux_livres' => (int) ($lignes->bordereaux_livres ?? 0),
                'bordereaux_avec_livraisons_en_cours' => (int) ($lignes->bordereaux_avec_livraisons_en_cours ?? 0),
                'bordereaux_avec_livraisons_terminees' => (int) ($lignes->bordereaux_avec_livraisons_terminees ?? 0),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques de bordereaux', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    /**
     * Générer et télécharger le PDF du bordereau
     */
    public function pdf(BordereauLivraison $bordereau)
    {
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Charger toutes les relations nécessaires
            $bordereau->load([
                'client',
                'agence',
                'facture',
                'factureNormale',
                'factureVenteDirecte',
                'bonCommande.commercial',
                'transporteur',
                'articles.article.categorie',
            ]);

            // Créer le log pour avoir un code document unique
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export PDF bordereau de livraison ({$bordereau->numero_bordereau})",
                properties: [
                    'bordereau_id' => $bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id),
                    'numero_bordereau' => $bordereau->numero_bordereau,
                    'exported_at' => now()->toISOString(),
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;

            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.bordereau-livraison', [
                'bordereau' => $bordereau,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Définir les options du PDF
            $pdf->setPaper('a4', 'portrait');

            // Nom du fichier avec code document
            $filename = 'bordereau_livraison_'.$codeDocument.'.pdf';

            // Télécharger le PDF
            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur génération PDF bordereau: '.$e->getMessage(), [
                'bordereau_id' => $bordereau->id ?? 'unknown',
                'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id ?? 'unknown'),
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la génération du PDF: '.$e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les bordereaux validés pour création de livraison
     */
    public function bordereauxValides(): JsonResponse
    {
        try {
            $bordereaux = BordereauLivraison::with(['client', 'factureVenteDirecte'])
                ->where('statut', 'valide')
                // NE PAS exclure les FVD ici - on veut créer des livraisons depuis eux aussi !
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($bordereau) {
                    // Déterminer le nom du client
                    $nomClient = 'N/A';
                    if ($bordereau->client) {
                        $nomClient = $bordereau->client->nom;
                    } elseif ($bordereau->factureVenteDirecte && $bordereau->factureVenteDirecte->acheteur) {
                        $nomClient = $bordereau->factureVenteDirecte->acheteur;
                    }

                    return [
                        'id' => $bordereau->id,
                        'numero_bordereau' => $bordereau->numero_bordereau,
                        'client' => $nomClient,
                        'date_bordereau' => $bordereau->date_bordereau->format('d/m/Y'),
                        'montant_ttc' => number_format($bordereau->montant_ttc, 0, ',', ' '),
                    ];
                });

            return response()->json($bordereaux);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des bordereaux validés'], 500);
        }
    }

    /**
     * Obtenir la liste des conversions bordereau → facture
     */
    public function conversions(Request $request): JsonResponse
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            // Utiliser la table conversions_bordereau_factures comme source de vérité
            // Cela garantit qu'on récupère TOUTES les conversions enregistrées
            $query = ConversionBordereauFacture::with([
                'bordereau',
                'bordereau.client',
                'bordereau.facture',
                'bordereau.facture.paiements',
                'bordereau.factureNormale',
                'bordereau.factureNormale.paiements',
                'facture',
                'facture.client',
                'facture.paiements',
            ]);

            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn(
                    UuidForeignKeyResolver::columnFor('conversions_bordereau_factures', 'agence_uuid'),
                    UuidForeignKeyResolver::keyValues('agences', $validAgencyIds)
                );
            } else {
                $query->whereRaw('1 = 0');
            }

            // Filtres
            if ($agenceId = (\App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences') ?? $request->input('agence_id'))) {
                $query->where(
                    UuidForeignKeyResolver::columnFor('conversions_bordereau_factures', 'agence_uuid'),
                    UuidForeignKeyResolver::pivotValue('conversions_bordereau_factures', 'agence_uuid', 'agences', $agenceId)
                );
            }

            if ($request->has('recherche') && ! empty($request->recherche)) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->whereHas('bordereau', function ($bordereauQuery) use ($recherche) {
                        $bordereauQuery->where('numero_bordereau', 'like', "%{$recherche}%")
                            ->orWhereHas('client', function ($clientQuery) use ($recherche) {
                                $clientQuery->where('nom', 'like', "%{$recherche}%");
                            });
                    })
                        ->orWhereHas('facture', function ($factureQuery) use ($recherche) {
                            $factureQuery->where('code_facture', 'like', "%{$recherche}%");
                        });
                });
            }

            if ($request->has('statut') && ! empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('date_debut') && ! empty($request->date_debut)) {
                $query->where('date_conversion', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && ! empty($request->date_fin)) {
                $query->where('date_conversion', '<=', $request->date_fin);
            }

            $formaterConversion = function ($conversion) {
                $bordereau = $conversion->bordereau;
                $facture = $conversion->facture;

                // Déterminer la FACTURE CRÉÉE
                $documentCree = 'N/A';
                $dateFacture = 'N/A';
                $dateConversion = 'N/A';

                if ($facture) {
                    $documentCree = $facture->code_facture;
                    $dateFacture = $facture->date_facture ? $facture->date_facture->format('d/m/Y') : 'N/A';
                } elseif ($bordereau && $bordereau->factureNormale) {
                    $documentCree = $bordereau->factureNormale->code_facture;
                    $dateFacture = $bordereau->factureNormale->date_facture->format('d/m/Y');
                } elseif ($bordereau && $bordereau->facture) {
                    $documentCree = $bordereau->facture->code_facture;
                    $dateFacture = $bordereau->facture->date_facture->format('d/m/Y');
                }

                if ($conversion->date_conversion) {
                    $dateConversion = $conversion->date_conversion->format('d/m/Y');
                } elseif ($facture && $facture->created_at) {
                    $dateConversion = $facture->created_at->format('d/m/Y');
                }

                // Source de vérité pour l'affichage du client = bordereau ; facture en secours si bordereau/client manquant
                $client = ($bordereau && $bordereau->client)
                    ? $bordereau->client->nom
                    : ($facture && $facture->client ? $facture->client->nom : 'N/A');

                $facturePaiement = $facture ?: ($bordereau ? ($bordereau->factureNormale ?? $bordereau->facture) : null);
                $montantPaye = 0;

                if ($facturePaiement) {
                    $montantPaye = (float) ($facturePaiement->acompte ?? 0);
                    $montantPaye += $facturePaiement->relationLoaded('paiements')
                        ? (float) $facturePaiement->paiements->sum('montant')
                        : (float) $facturePaiement->paiements()->sum('montant');
                }

                return [
                    'id' => $conversion->id,
                    'bordereau' => $bordereau ? $bordereau->numero_bordereau : 'N/A',
                    'facture_creee' => $documentCree,
                    'facture_normale_id' => $bordereau?->getAttributes()['facture_normale_id'] ?? null,
                    'facture_normale_uuid' => $bordereau?->getAttributes()['facture_normale_uuid'] ?? null,
                    'facture_id' => $conversion->getAttributes()['facture_id'] ?? $bordereau?->getAttributes()['facture_id'] ?? null,
                    'facture_uuid' => $conversion->getAttributes()['facture_uuid'] ?? $bordereau?->getAttributes()['facture_uuid'] ?? null,
                    'client' => $client,
                    'date_bordereau' => $bordereau && $bordereau->date_bordereau ? $bordereau->date_bordereau->format('d/m/Y') : 'N/A',
                    'date_facture' => $dateFacture,
                    'date_conversion' => $dateConversion,
                    'montant_ttc' => number_format($conversion->montant_ttc ?? ($bordereau ? $bordereau->montant_ttc : 0), 0, ',', ' '),
                    'montant_paye' => number_format($montantPaye, 0, ',', ' '),
                    'statut' => $conversion->statut ?? 'reussie',
                ];
            };

            $query->orderBy('date_conversion', 'desc')->orderBy('created_at', 'desc');

            if ($request->boolean('paginate')) {
                $parPage = (int) $request->integer('per_page', 10);
                $parPage = $parPage > 0 ? min($parPage, 100) : 10;

                $paginateur = $query->paginate($parPage);
                $paginateur->through($formaterConversion);

                return response()->json($paginateur);
            }

            return response()->json($query->get()->map($formaterConversion)->values());
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des conversions: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors du chargement des conversions'], 500);
        }
    }

    /**
     * Convertir un bordereau en facture
     */
    public function convertirEnFacture(Request $request): JsonResponse
    {
        if ($request->filled('bordereau_uuid') && ! $request->filled('bordereau_id')) {
            $request->merge(['bordereau_id' => \App\Services\UuidForeignKeyResolver::value($request, 'bordereau', 'bordereaux_livraison')]);
        }
        try {
            DB::beginTransaction();

            $request->validate([
                'bordereau_id' => 'required_without:bordereau_uuid|nullable|exists:bordereaux_livraison,id',

                'bordereau_uuid' => 'required_without:bordereau_id|nullable|exists:bordereaux_livraison,uuid',
                'date_facture' => 'required|date',
                'date_echeance' => 'required|date',
                'vendeur_id' => 'required_without:vendeur_uuid|nullable|exists:vendeurs,id',

                'vendeur_uuid' => 'required_without:vendeur_id|nullable|exists:vendeurs,uuid',
                'mode_paiement_id' => 'required_without:mode_paiement_uuid|nullable|exists:mode_paiements,id',

                'mode_paiement_uuid' => 'required_without:mode_paiement_id|nullable|exists:mode_paiements,uuid',
                'agence_id' => 'required_without:agence_uuid|nullable|exists:agences,id',

                'agence_uuid' => 'required_without:agence_id|nullable|exists:agences,uuid',
                'montant_ht' => 'required|numeric|min:0',
                'montant_tva' => 'required|numeric|min:0',
                'montant_ttc' => 'required|numeric|min:0',
                'remise' => 'nullable|numeric|min:0',
                'conditions_paiement' => 'nullable|string',
                'observations' => 'nullable|string',
            ]);

            $bordereau = BordereauLivraison::with([
                'client',
                'agence',
                'bonCommande',
                'factureVenteDirecte',
                'facture',
                'livraisons',
            ])->findOrFail($request->bordereau_id);
            app(\App\Services\LivraisonCreationService::class)->chargerArticles($bordereau);
            $documentSource = $bordereau->bonCommande
                ?? $bordereau->factureVenteDirecte
                ?? $bordereau->facture;

            // Vérifier que le bordereau est livré OU a une livraison en cours
            // Permet au livreur de partir avec la facture au début de la livraison
            $estLivre = $bordereau->statut === 'livre';
            $aUneLivraisonEnCours = $bordereau->livraisons()
                ->where('statut', 'en_cours')
                ->exists();

            if (! $estLivre && ! $aUneLivraisonEnCours) {
                return response()->json([
                    'error' => 'Seuls les bordereaux livrés ou ayant une livraison en cours peuvent être convertis en facture',
                    'statut_actuel' => $bordereau->statut,
                    'livraison_en_cours' => $aUneLivraisonEnCours,
                ], 422);
            }

            // Convertir les montants en nombres
            $montantHT = floatval($documentSource->montant_ht ?? $documentSource->total_ht ?? $request->montant_ht);
            $montantTVA = floatval($documentSource->montant_tva ?? $request->montant_tva);
            $montantTTC = floatval($documentSource->montant_ttc ?? $documentSource->total_ttc ?? $request->montant_ttc);
            $remise = floatval($documentSource->remise ?? $request->remise ?? 0);

            // Calculer le montant précompte du bordereau (somme des précomptes des lignes ou différence TTC - HT - TVA)
            $montantPrecompte = floatval($documentSource->montant_precompte ?? $bordereau->montant_precompte ?? 0);
            if ($montantPrecompte == 0) {
                // Si le précompte n'est pas stocké dans le bordereau, le calculer depuis les lignes
                $montantPrecompte = $bordereau->articles->sum(function ($ligne) {
                    return floatval($ligne->montant_precompte ?? 0);
                });
            }
            // Si toujours 0, calculer depuis le TTC - HT - TVA
            if ($montantPrecompte == 0 && $montantTTC > ($montantHT + $montantTVA)) {
                $montantPrecompte = $montantTTC - $montantHT - $montantTVA;
            }

            // Vérifier que le bordereau n'est pas déjà converti
            if ($bordereau->facture_normale_id) {
                return response()->json(['error' => 'Ce bordereau a déjà été converti en facture'], 422);
            }

            // Récupérer les noms du vendeur et mode de paiement
            $vendeur = Vendeur::find($request->vendeur_id);
            $modePaiement = ModePaiement::find($request->mode_paiement_id);

            // Générer le code facture à partir du code bordereau (remplacer BL par FA)
            $codeFacture = str_replace('BL', 'FA', $bordereau->numero_bordereau);

            // Créer la facture normale (table factures)
            $facture = \App\Models\Facture::create([
                'code_facture' => $codeFacture,
                'date_facture' => $request->date_facture,
                'date_echeance' => $request->date_echeance,
                'reference_externe' => $documentSource->reference_externe ?? $bordereau->numero_bordereau,
                'client_id' => $bordereau->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $bordereau->client_id),
                'agence_id' => $request->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id),
                'commercial_id' => $documentSource->commercial_id ?? null, 'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $documentSource->commercial_id ?? null),
                'acheteur' => $documentSource->acheteur ?? ($bordereau->client ? $bordereau->client->nom : 'Client Bordereau'),
                'vendeur_id' => $request->vendeur_id, 'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $request->vendeur_id),
                'vendeur' => $vendeur ? $vendeur->nom : '',
                'mode_paiement_id' => $request->mode_paiement_id, 'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->mode_paiement_id),
                'mode_paiement' => $modePaiement ? $modePaiement->libelle : '',
                'total_ht' => $montantHT,
                'montant_ht' => $montantHT,
                'montant_tva' => $montantTVA,
                'montant_precompte' => $montantPrecompte,
                'montant_ttc' => $montantTTC,
                'total_ttc' => $montantTTC,
                'remise' => $remise,
                'escompte' => floatval($documentSource->escompte ?? 0),
                'tva' => floatval($documentSource->tva ?? 0),
                'precompte' => floatval($documentSource->precompte ?? 0),
                'acompte' => floatval($documentSource->acompte ?? 0),
                'commentaire' => $request->observations ?: ($documentSource->commentaire ?? $bordereau->observations),
                'commentaire_impression' => $documentSource->commentaire_impression ?? $bordereau->commentaire_impression,
                'conditions_paiement' => $request->conditions_paiement ?: ($documentSource->conditions_paiement ?? null),
                'source_bordereau_id' => $bordereau->id, 'source_bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id),
                'source_bon_commande_id' => $bordereau->bon_commande_id,
                'statut' => 'validee',
            ]);

            // Créer les lignes de facture (table ligne_factures)
            foreach ($bordereau->articles as $ligne) {
                // Récupérer les montants de la ligne du bordereau
                $montantHTLigne = floatval($ligne->montant_ht);
                $montantTVALigne = floatval($ligne->montant_tva ?? 0);
                $montantPrecompteLigne = floatval($ligne->montant_precompte ?? 0);
                $montantTTCLigne = floatval($ligne->montant_ttc ?? 0);

                // Si le précompte de la ligne n'est pas défini, le calculer proportionnellement
                if ($montantPrecompteLigne == 0 && $montantPrecompte > 0 && $montantHT > 0) {
                    $montantPrecompteLigne = ($montantHTLigne / $montantHT) * $montantPrecompte;
                }

                // Si le TTC n'est pas défini ou incorrect, le recalculer
                if ($montantTTCLigne == 0 || abs($montantTTCLigne - ($montantHTLigne + $montantTVALigne + $montantPrecompteLigne)) > 0.01) {
                    $montantTTCLigne = $montantHTLigne + $montantTVALigne + $montantPrecompteLigne;
                }

                \App\Models\LigneFacture::create([
                    'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                    'article_id' => $ligne->article_id, 'article_uuid' => $ligne->article_uuid,
                    'nom' => $ligne->article ? $ligne->article->nom : 'Article',
                    'description' => $ligne->article ? $ligne->article->description : null,
                    'quantite' => $ligne->quantite_commande,
                    'unite' => $ligne->article ? $ligne->article->unite : 'piece',
                    'type_unite' => $ligne->type_unite ?? 'pack',
                    'multiplicateur' => $ligne->multiplicateur ?? 1,
                    'prix_vente_ht' => $ligne->prix_unitaire,
                    'remise' => floatval($ligne->remise ?? 0) > 0 ? $ligne->remise : $remise,
                    'taux_tva' => floatval($ligne->taux_tva ?? 0) > 0
                        ? $ligne->taux_tva
                        : floatval($documentSource->tva ?? 0),
                    'total_ligne_ht' => $montantHTLigne,
                    'total_ligne_ttc' => $montantTTCLigne,
                ]);
            }

            // Enregistrer la conversion dans la table dédiée
            ConversionBordereauFacture::create([
                'bordereau_id' => $bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id),
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'vendeur_id' => $request->vendeur_id, 'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $request->vendeur_id),
                'mode_paiement_id' => $request->mode_paiement_id, 'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->mode_paiement_id),
                'agence_id' => $request->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id),
                'date_conversion' => now(),
                'date_facture' => $request->date_facture,
                'date_echeance' => $request->date_echeance,
                'montant_ht' => $montantHT,
                'montant_tva' => $montantTVA,
                'montant_ttc' => $montantTTC,
                'remise' => $remise,
                'conditions_paiement' => $request->conditions_paiement ?: ($documentSource->conditions_paiement ?? null),
                'observations' => $request->observations ?: ($documentSource->commentaire ?? $bordereau->observations),
                'statut' => 'validée',
            ]);

            // Mettre à jour le bordereau avec la facture normale
            $bordereau->update([
                'facture_normale_id' => $facture->id, 'facture_normale_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'statut' => 'converti',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Bordereau converti en facture avec succès',
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'code_facture' => $facture->code_facture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur conversion bordereau: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la conversion: '.$e->getMessage()], 500);
        }
    }

    /**
     * Afficher les détails d'une conversion spécifique
     */
    public function showConversion($id): JsonResponse
    {
        try {
            // L'identifiant reçu est celui de la conversion (tel que retourné
            // par conversions()). Il ne doit pas être interprété comme l'ID du
            // bordereau : ces deux tables ont des séquences d'identifiants distinctes.
            $conversion = ConversionBordereauFacture::findOrFail($id);

            // Récupérer le bordereau rattaché à cette conversion.
            $bordereau = BordereauLivraison::with([
                'client',
                'facture',
                'factureNormale.vendeur',
                'factureNormale.modePaiement',
                'factureNormale.agence',
                'factureNormale.lignes.article',
                'bonCommande',
                'agence',
            ])->findOrFail($conversion->bordereau_id);

            // Récupérer la livraison associée pour obtenir la date de livraison effective
            $livraison = \App\Models\Livraison::where(
                UuidForeignKeyResolver::columnFor('livraisons', 'bordereau_uuid'),
                UuidForeignKeyResolver::pivotValue('livraisons', 'bordereau_uuid', 'bordereaux_livraison', $bordereau->id)
            )
                ->whereIn('statut', ['terminee', 'livree', 'completee'])
                ->orderBy('date_effective', 'desc')
                ->first();

            // Vérifier que le bordereau a été converti
            if (! $bordereau->facture_normale_id && ! $bordereau->facture_id) {
                return response()->json(['error' => 'Ce bordereau n\'a pas été converti'], 404);
            }

            // La facture enregistrée sur la conversion est la source de vérité.
            // Les relations du bordereau restent des solutions de secours pour les
            // anciennes conversions dont facture_id n'aurait pas été renseigné.
            $facture = $conversion->facture
                ?? $bordereau->factureNormale
                ?? $bordereau->facture;
            $documentSource = $bordereau->bonCommande ?? $bordereau->facture ?? $facture;

            if (! $facture) {
                return response()->json(['error' => 'Facture non trouvée'], 404);
            }

            // Charger les relations si nécessaire
            if ($facture instanceof \App\Models\Facture) {
                $facture->loadMissing(['vendeur', 'commercial', 'modePaiement', 'agence', 'lignes.article']);
            }

            // Récupérer le vendeur - priorité à la conversion
            $vendeurNom = 'N/A';
            if ($conversion && $conversion->vendeur_id) {
                $vendeur = \App\Models\Vendeur::find($conversion->vendeur_id);
                $vendeurNom = $vendeur ? $vendeur->nom : 'N/A';
            } elseif ($facture instanceof \App\Models\Facture) {
                if ($facture->relationLoaded('vendeur') && $facture->vendeur) {
                    $vendeurNom = $facture->vendeur->nom;
                } elseif ($facture->vendeur_id) {
                    $vendeur = \App\Models\Vendeur::find($facture->vendeur_id);
                    $vendeurNom = $vendeur ? $vendeur->nom : 'N/A';
                } else {
                    $vendeurNom = $facture->vendeur ?? 'N/A';
                }
            } else {
                $vendeurNom = $facture->vendeur ?? 'N/A';
            }

            // Récupérer l'agence - priorité à la conversion
            $agenceNom = 'N/A';
            if ($conversion && $conversion->agence_id) {
                $agence = \App\Models\Agence::find($conversion->agence_id);
                $agenceNom = $agence ? $agence->nom : 'N/A';
            } elseif ($facture instanceof \App\Models\Facture) {
                if ($facture->relationLoaded('agence') && $facture->agence) {
                    $agenceNom = $facture->agence->nom;
                } elseif ($facture->agence_id) {
                    $agence = \App\Models\Agence::find($facture->agence_id);
                    $agenceNom = $agence ? $agence->nom : 'N/A';
                }
            } else {
                if ($facture->agence) {
                    $agenceNom = $facture->agence->nom;
                }
            }

            // Fallback sur l'agence du bordereau si toujours N/A
            if ($agenceNom === 'N/A' && $bordereau->agence) {
                $agenceNom = $bordereau->agence->nom;
            }

            // Récupérer le mode de paiement - priorité à la conversion
            $modePaiementLibelle = 'N/A';
            if ($conversion && $conversion->mode_paiement_id) {
                $modePaiement = \App\Models\ModePaiement::find($conversion->mode_paiement_id);
                $modePaiementLibelle = $modePaiement ? $modePaiement->libelle : 'N/A';
            } elseif ($facture instanceof \App\Models\Facture) {
                if ($facture->relationLoaded('modePaiement') && $facture->modePaiement) {
                    $modePaiementLibelle = $facture->modePaiement->libelle;
                } elseif ($facture->mode_paiement_id) {
                    $modePaiement = \App\Models\ModePaiement::find($facture->mode_paiement_id);
                    $modePaiementLibelle = $modePaiement ? $modePaiement->libelle : 'N/A';
                } else {
                    $modePaiementLibelle = $facture->mode_paiement ?? 'N/A';
                }
            } else {
                $modePaiementLibelle = $facture->mode_paiement ?? 'N/A';
            }

            // Construire les données de conversion
            $data = [
                'id' => $conversion->id,
                'date_conversion' => $conversion->date_conversion
                    ? $conversion->date_conversion->format('Y-m-d')
                    : ($facture->created_at ? $facture->created_at->format('Y-m-d') : $bordereau->updated_at->format('Y-m-d')),
                'heure_conversion' => $conversion->created_at
                    ? $conversion->created_at->format('H:i')
                    : ($facture->created_at ? $facture->created_at->format('H:i') : null),
                'statut' => $conversion->statut ?? 'reussie',

                // Informations bordereau
                'bordereau' => $bordereau->numero_bordereau,
                'date_bordereau' => $bordereau->date_bordereau->format('Y-m-d'),
                'date_livraison' => $livraison && $livraison->date_effective ? $livraison->date_effective->format('Y-m-d') : ($livraison && $livraison->date_livraison ? $livraison->date_livraison->format('Y-m-d') : null),

                // Informations facture
                'facture_creee' => $facture->code_facture,
                'date_facture' => $facture->date_facture->format('Y-m-d'),
                'date_echeance' => $conversion ? ($conversion->date_echeance ? $conversion->date_echeance->format('Y-m-d') : null) : ($facture->date_echeance ? $facture->date_echeance->format('Y-m-d') : null),

                // Informations client
                'client' => $bordereau->client ? $bordereau->client->nom : 'N/A',
                'code_client' => $bordereau->client ? ($bordereau->client->code_client ?? 'N/A') : 'N/A',
                'telephone_client' => $bordereau->client ? ($bordereau->client->telephone ?? 'N/A') : 'N/A',

                // Informations commerciales - utiliser les IDs de la conversion si disponibles
                'vendeur' => $vendeurNom,
                'agence' => $agenceNom,
                'mode_paiement' => $modePaiementLibelle,
                'reference_externe' => $facture->reference_externe ?? $documentSource->reference_externe ?? null,
                'acheteur' => $facture->acheteur ?? $documentSource->acheteur ?? null,
                'commercial' => $facture->commercial?->nom_complet ?? $documentSource->commercial?->nom_complet ?? null,

                // Montants - priorité à la table de conversion, sinon facture, sinon bordereau
                'montant_ht' => $conversion ? floatval($conversion->montant_ht) : floatval($facture->montant_ht ?: ($facture->total_ht ?: ($bordereau->montant_ht ?: 0))),
                'montant_tva' => $conversion ? floatval($conversion->montant_tva) : floatval($facture->montant_tva ?: ($bordereau->montant_tva ?: 0)),
                'montant_precompte' => floatval($facture->montant_precompte ?: ($bordereau->montant_precompte ?: 0)),
                'montant_ttc' => $conversion ? floatval($conversion->montant_ttc) : floatval($facture->montant_ttc ?: ($facture->total_ttc ?: ($bordereau->montant_ttc ?: 0))),
                'remise' => floatval($facture->remise ?? $documentSource->remise ?? $conversion->remise ?? 0),
                'escompte' => floatval($facture->escompte ?? $documentSource->escompte ?? 0),
                'tva' => floatval($facture->tva ?? $documentSource->tva ?? 0),
                'precompte' => floatval($facture->precompte ?? $documentSource->precompte ?? 0),
                'acompte' => floatval($facture->acompte ?? $documentSource->acompte ?? 0),

                // Autres informations
                'conditions_paiement' => $facture->conditions_paiement ?? $documentSource->conditions_paiement ?? null,
                'commentaire' => $facture->commentaire ?? $documentSource->commentaire ?? $bordereau->observations,
                'commentaire_impression' => $facture->commentaire_impression ?? $documentSource->commentaire_impression ?? $bordereau->commentaire_impression,
                'observations' => $facture->commentaire ?? $documentSource->commentaire ?? $bordereau->observations,
                'created_at' => $facture->created_at ? $facture->created_at->format('Y-m-d H:i:s') : null,
                'updated_at' => $facture->updated_at ? $facture->updated_at->format('Y-m-d H:i:s') : null,

                // Articles si disponibles
                'articles' => [],
            ];

            // Ajouter les articles de la facture
            if ($facture instanceof \App\Models\Facture) {
                $lignes = $facture->lignes;
                if ($lignes && $lignes->count() > 0) {
                    $data['articles'] = $lignes->map(function ($ligne) use ($facture) {
                        $montantHTLigne = floatval($ligne->total_ligne_ht ?? 0);
                        $montantTVALigne = $montantHTLigne * (floatval($facture->tva ?? 0) / 100);
                        $montantPrecompteLigne = $montantHTLigne * (floatval($facture->precompte ?? 0) / 100);

                        return [
                            'code_article' => $ligne->article ? ($ligne->article->code ?? 'N/A') : 'N/A',
                            'designation' => $ligne->nom ?? ($ligne->article ? $ligne->article->nom : 'Article'),
                            'quantite' => floatval($ligne->quantite ?? 0),
                            'quantite_livree' => floatval($ligne->quantite ?? 0),
                            'prix_unitaire' => floatval($ligne->prix_vente_ht ?? 0),
                            'type_unite' => $ligne->type_unite ?? null, // ✨ Ajouter type_unite
                            'prix_pour' => $ligne->prix_pour ?? null, // ✨ Ajouter prix_pour
                            'multiplicateur' => floatval($ligne->multiplicateur ?? 1), // ✨ Ajouter multiplicateur
                            'montant_ht' => $montantHTLigne,
                            'montant_tva' => $montantTVALigne,
                            'montant_precompte' => $montantPrecompteLigne,
                            'montant_ttc' => floatval($ligne->total_ligne_ttc ?? 0),
                        ];
                    })->toArray();
                }
            }

            // Log pour débogage
            Log::info('Détails conversion récupérés', [
                'bordereau_id' => $bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $bordereau->id),
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'facture_code' => $facture->code_facture,
                'facture_montant_ht' => $facture->montant_ht,
                'facture_montant_tva' => $facture->montant_tva,
                'facture_montant_precompte' => $facture->montant_precompte,
                'facture_montant_ttc' => $facture->montant_ttc,
                'data_montant_ht' => $data['montant_ht'],
                'data_montant_tva' => $data['montant_tva'],
                'data_montant_precompte' => $data['montant_precompte'],
                'data_montant_ttc' => $data['montant_ttc'],
                'vendeur' => $data['vendeur'],
                'agence' => $data['agence'],
                'mode_paiement' => $data['mode_paiement'],
            ]);

            return response()->json($data);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des détails de conversion: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors du chargement des détails'], 500);
        }
    }

    /**
     * Obtenir les statistiques des conversions
     */
    public function statistiquesConversions(Request $request): JsonResponse
    {
        try {
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();

            $appliquerFiltreAgence = function ($query) use ($request, $validAgencyIds) {
                $table = $query->getModel()->getTable();
                $colonneAgence = UuidForeignKeyResolver::columnFor($table, 'agence_uuid');

                if (! empty($validAgencyIds)) {
                    $query->whereIn($colonneAgence, $this->valeursForeignKey($table, 'agence_uuid', 'agences', $validAgencyIds));
                } else {
                    $query->whereRaw('1 = 0');
                }

                $agenceIdentifier = \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences') ?? $request->input('agence_id');
                $agenceIds = UuidForeignKeyResolver::ids('agences', $agenceIdentifier);

                if (! empty($agenceIds)) {
                    $query->where(
                        $colonneAgence,
                        UuidForeignKeyResolver::pivotValue($table, 'agence_uuid', 'agences', $agenceIds[0])
                    );
                }

                return $query;
            };

            // Total bordereaux éligibles pour conversion :
            // - Bordereaux livrés (statut = 'livre') non convertis
            // - Bordereaux avec livraison en cours non convertis
            $totalBordereauxQuery = BordereauLivraison::where(function ($q) {
                $q->where('statut', 'livre')
                    ->where(function ($subQ) {
                        $subQ->whereNull($this->colonneBordereau('facture_uuid'))
                            ->whereNull($this->colonneBordereau('facture_normale_uuid'));
                    })
                    ->orWhereHas('livraisons', function ($livraisonQuery) {
                        $livraisonQuery->where('statut', 'en_cours');
                    })
                    ->where(function ($subQ) {
                        $subQ->whereNull($this->colonneBordereau('facture_uuid'))
                            ->whereNull($this->colonneBordereau('facture_normale_uuid'));
                    });
            })
                ->whereNull($this->colonneBordereau('facture_vente_direct_uuid')); // Exclure les BL issus de FVD

            $totalBordereaux = $appliquerFiltreAgence($totalBordereauxQuery)->count();

            // Compter toutes les conversions enregistrées dans la table conversions_bordereau_factures
            // C'est la source de vérité pour les conversions
            $conversionsReussies = $appliquerFiltreAgence(ConversionBordereauFacture::query())->count();

            // En attente = livrés OU avec livraison en cours mais pas encore convertis
            $bordereauxEnAttenteQuery = BordereauLivraison::where(function ($q) {
                $q->where('statut', 'livre')
                    ->orWhereHas('livraisons', function ($livraisonQuery) {
                        $livraisonQuery->where('statut', 'en_cours');
                    });
            })
                ->whereNull($this->colonneBordereau('facture_uuid'))
                ->whereNull($this->colonneBordereau('facture_normale_uuid'))
                ->whereNull($this->colonneBordereau('facture_vente_direct_uuid')); // Exclure les BL issus de FVD

            $bordereauxEnAttente = $appliquerFiltreAgence($bordereauxEnAttenteQuery)->count();

            // Taux de conversion = conversions réussies / (conversions réussies + en attente)
            $totalEligibles = $conversionsReussies + $bordereauxEnAttente;
            $tauxConversion = $totalEligibles > 0 ? round(($conversionsReussies / $totalEligibles) * 100, 1) : 0;

            return response()->json([
                'total_bordereaux' => $totalBordereaux,
                'conversions_reussies' => $conversionsReussies,
                'bordereaux_en_attente' => $bordereauxEnAttente,
                'taux_conversion' => $tauxConversion,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur statistiques conversions: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'error' => 'Erreur lors du calcul des statistiques',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rechercher tous les types de documents (Factures vente directe, Factures, Bons de commande)
     */
    public function rechercherDocuments(Request $request): JsonResponse
    {
        try {
            $query = $request->get('q', '');

            Log::info('🔍 Recherche de documents', ['query' => $query]);

            if (strlen($query) < 1) {
                return response()->json([]);
            }

            $documents = [];

            // Les factures vente directe sont exclues de la recherche car elles déduisent déjà le stock lors de la validation
            // Si on permettait de créer un bordereau à partir d'une facture vente directe validée,
            // cela causerait une double déduction de stock lors du démarrage de la livraison
            // $facturesVenteDirecte = FactureVenteDirect::with(['client', 'agence'])
            //     ->where(function ($q) use ($query) {
            //         $q->where('code_facture', 'like', '%' . $query . '%')
            //             ->orWhere('acheteur', 'like', '%' . $query . '%')
            //             ->orWhereHas('client', function ($clientQuery) use ($query) {
            //                 $clientQuery->where('nom', 'like', '%' . $query . '%')
            //                     ->orWhere('code', 'like', '%' . $query . '%');
            //             });
            //     })
            //     ->whereIn('statut', ['validee', 'validée', 'brouillon'])
            //     ->orderBy('created_at', 'desc')
            //     ->limit(5)
            //     ->get();
            $facturesVenteDirecte = collect([]);

            // Rechercher dans les factures (table factures) avec statut valide
            $factures = \App\Models\Facture::with(['client', 'agence'])
                ->where(function ($q) use ($query) {
                    $q->where('code_facture', 'like', '%'.$query.'%')
                        ->orWhere('acheteur', 'like', '%'.$query.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($query) {
                            $clientQuery->where('nom', 'like', '%'.$query.'%')
                                ->orWhere('code', 'like', '%'.$query.'%');
                        });
                })
                ->where('statut', 'validee')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            // Rechercher dans les bons de commande avec statut confirmé ou validé (incluant brouillon et en_attente pour affichage)
            $bonsCommande = \App\Models\BonCommande::with(['client', 'agence'])
                ->where(function ($q) use ($query) {
                    $q->where('code_bon_commande', 'like', '%'.$query.'%')
                        ->orWhere('acheteur', 'like', '%'.$query.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($query) {
                            $clientQuery->where('nom', 'like', '%'.$query.'%')
                                ->orWhere('code', 'like', '%'.$query.'%');
                        });
                })
                ->whereIn('statut', ['confirme', 'valide', 'validee', 'en_attente', 'brouillon'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            Log::info('🔍 Bons de commande trouvés pour la recherche', [
                'query' => $query,
                'count' => $bonsCommande->count(),
                'statuts' => $bonsCommande->pluck('statut')->unique()->toArray(),
            ]);

            // Les factures vente directe sont exclues pour éviter la double déduction de stock
            // foreach ($facturesVenteDirecte as $facture) {
            //     try {
            //         // Vérifier si un bordereau existe déjà pour cette facture
            //         // Ne pas utiliser whereNull('deleted_at') si la colonne n'existe pas
            //         $bordereauExistant = BordereauLivraison::where('facture_id', $facture->id)->exists();
            //
            //         $documents[] = [
            //             'id' => 'fvd_' . $facture->id,
            //             'code_facture' => $facture->code_facture ?? '',
            //             'date_facture' => $facture->date_facture ? $facture->date_facture->format('Y-m-d') : null,
            //             'total_ttc' => $facture->total_ttc ?? $facture->montant_ttc ?? 0,
            //             'montant_ttc' => $facture->montant_ttc ?? $facture->total_ttc ?? 0,
            //             'client' => $facture->client ? [
            //                 'id' => $facture->client->id,
            //                 'nom' => $facture->client->nom,
            //                 'code' => $facture->client->code ?? ''
            //             ] : null,
            //             'acheteur' => $facture->acheteur ?? '',
            //             'agence' => $facture->agence ? [
            //                 'id' => $facture->agence->id,
            //                 'libelle' => $facture->agence->libelle ?? ''
            //             ] : null,
            //             'agence_id' => $facture->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $facture->agence_id),
            //             'client_id' => $facture->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $facture->client_id),
            //             'type_document' => 'facture_vente_directe',
            //             'document_id' => $facture->id,
            //             'bordereau_existant' => $bordereauExistant
            //         ];
            //     } catch (\Exception $e) {
            //         Log::error('Erreur lors du formatage d\'une facture vente directe', [
            //             'facture_id' => $facture->id ?? null, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id ?? null),
            //             'erreur' => $e->getMessage()
            //         ]);
            //         continue;
            //     }
            // }

            // Formater les factures
            foreach ($factures as $facture) {
                try {
                    $bordereauExistant = false;

                    $documents[] = [
                        'id' => 'f_'.$facture->id,
                        'code_facture' => $facture->code_facture ?? '',
                        'date_facture' => $facture->date_facture ? $facture->date_facture->format('Y-m-d') : null,
                        'total_ttc' => $facture->total_ttc ?? $facture->montant_ttc ?? 0,
                        'montant_ttc' => $facture->montant_ttc ?? $facture->total_ttc ?? 0,
                        'client' => $facture->client ? [
                            'id' => $facture->client->id,
                            'nom' => $facture->client->nom,
                            'code' => $facture->client->code ?? '',
                        ] : null,
                        'acheteur' => $facture->acheteur ?? '',
                        'agence' => $facture->agence ? [
                            'id' => $facture->agence->id,
                            'libelle' => $facture->agence->libelle ?? '',
                        ] : null,
                        'agence_id' => $facture->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $facture->agence_id),
                        'client_id' => $facture->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $facture->client_id),
                        'type_document' => 'facture',
                        'document_id' => $facture->id,
                        'bordereau_existant' => $bordereauExistant,
                    ];
                } catch (\Exception $e) {
                    Log::error('Erreur lors du formatage d\'une facture', [
                        'facture_id' => $facture->id ?? null, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id ?? null),
                        'erreur' => $e->getMessage(),
                    ]);

                    continue;
                }
            }

            // Formater les bons de commande
            foreach ($bonsCommande as $bon) {
                try {
                    // Vérifier si un bordereau existe déjà pour ce bon de commande
                    $bordereauExistant = BordereauLivraison::where(
                        $this->colonneBordereau('bon_commande_uuid'),
                        UuidForeignKeyResolver::pivotValue('bordereaux_livraison', 'bon_commande_uuid', 'bons_commande', $bon->id)
                    )->exists();

                    $documents[] = [
                        'id' => 'bc_'.$bon->id,
                        'code_facture' => $bon->code_bon_commande ?? '',
                        'date_facture' => $bon->date_bon_commande ? $bon->date_bon_commande->format('Y-m-d') : null,
                        'total_ttc' => $bon->total_ttc ?? $bon->montant_ttc ?? 0,
                        'montant_ttc' => $bon->montant_ttc ?? $bon->total_ttc ?? 0,
                        'client' => $bon->client ? [
                            'id' => $bon->client->id,
                            'nom' => $bon->client->nom,
                            'code' => $bon->client->code ?? '',
                        ] : null,
                        'acheteur' => $bon->acheteur ?? '',
                        'agence' => $bon->agence ? [
                            'id' => $bon->agence->id,
                            'libelle' => $bon->agence->libelle ?? '',
                        ] : null,
                        'agence_id' => $bon->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $bon->agence_id),
                        'client_id' => $bon->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $bon->client_id),
                        'type_document' => 'bon_commande',
                        'document_id' => $bon->id,
                        'statut' => $bon->statut ?? null,
                        'bordereau_existant' => $bordereauExistant,
                    ];
                } catch (\Exception $e) {
                    Log::error('Erreur lors du formatage d\'un bon de commande', [
                        'bon_commande_id' => $bon->id ?? null, 'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $bon->id ?? null),
                        'erreur' => $e->getMessage(),
                    ]);

                    continue;
                }
            }

            Log::info('✅ Résultats de recherche de documents', [
                'count' => count($documents),
                'factures_vd' => 0, // Exclues pour éviter la double déduction de stock
                'factures' => $factures->count(),
                'bons_commande' => $bonsCommande->count(),
            ]);

            return response()->json($documents);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la recherche de documents', [
                'query' => $request->get('q', ''),
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la recherche de documents',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer le PDF de la liste des bordereaux filtrés
     */
    public function pdfListe(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = BordereauLivraison::with(['client', 'agence', 'transporteur'])
                ->orderBy('created_at', 'desc');

            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn($this->colonneBordereau('agence_uuid'), $this->valeursAgence($validAgencyIds));
            } else {
                $query->whereRaw('1 = 0');
            }

            $agenceIds = UuidForeignKeyResolver::ids(
                'agences',
                UuidForeignKeyResolver::value($request, 'agence', 'agences') ?? $request->input('agence_id')
            );
            if (! empty($agenceIds)) {
                $query->where($this->colonneBordereau('agence_uuid'), $this->valeurAgence($agenceIds[0]));
            }

            if ($request->filled('type_document')) {
                $query->where('type_document', $request->type_document);
            }

            // Appliquer les filtres
            if ($request->filled('recherche')) {
                $query->where(function ($q) use ($request) {
                    $q->where('numero_bordereau', 'like', '%'.$request->recherche.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($request) {
                            $clientQuery->where('nom', 'like', '%'.$request->recherche.'%');
                        });
                });
            }

            // Filtre par statut simple
            if ($request->filled('statut') && $request->statut !== '') {
                $query->where('statut', $request->statut);
            }

            // Filtre par statut de bordereau (pour les conversions)
            if ($request->filled('statut_bordereau') && $request->statut_bordereau !== '') {
                switch ($request->statut_bordereau) {
                    case 'livre':
                        $query->where('statut', 'livre');
                        break;
                    case 'converti':
                        $query->where('statut', 'converti');
                        break;
                    case 'annule':
                        $query->where('statut', 'annule');
                        break;
                    case 'non_converti':
                        $query->where('statut', 'livre')->whereNull($this->colonneBordereau('facture_uuid'));
                        break;
                }
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_bordereau', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_bordereau', '<=', $request->date_fin);
            }

            $bordereaux = $query->get();
            $serviceLivraison = app(\App\Services\LivraisonCreationService::class);

            foreach ($bordereaux as $bordereau) {
                $serviceLivraison->chargerArticles($bordereau);
            }

            $statistiques = [
                'total' => $bordereaux->count(),
                'convertis' => $bordereaux->where('statut', 'converti')->count(),
                'en_attente' => $bordereaux->where('statut', 'en_attente')->count(),
                'annules' => $bordereaux->where('statut', 'annule')->count(),
                'montant_total' => $bordereaux->whereNotIn('statut', ['annule'])->sum('montant_ttc'),
            ];

            $note = $request->input('note');
            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-bordereaux', [
                'bordereaux' => $bordereaux,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_bordereaux_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste bordereaux', [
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
     * Générer le PDF de la liste des conversions
     */
    public function pdfConversionsListe(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = BordereauLivraison::with(['client', 'facture.paiements', 'factureNormale.paiements'])
                ->where('statut', 'converti')
                ->where(function ($q) {
                    $q->whereNotNull($this->colonneBordereau('facture_uuid'))
                        ->orWhereNotNull($this->colonneBordereau('facture_normale_uuid'));
                })
                ->orderBy('created_at', 'desc');

            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn($this->colonneBordereau('agence_uuid'), $this->valeursAgence($validAgencyIds));
            } else {
                $query->whereRaw('1 = 0');
            }

            $agenceIds = UuidForeignKeyResolver::ids(
                'agences',
                UuidForeignKeyResolver::value($request, 'agence', 'agences') ?? $request->input('agence_id')
            );
            if (! empty($agenceIds)) {
                $query->where($this->colonneBordereau('agence_uuid'), $this->valeurAgence($agenceIds[0]));
            }

            // Appliquer les filtres
            if ($request->filled('recherche')) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->where('numero_bordereau', 'like', "%{$recherche}%")
                        ->orWhereHas('client', function ($clientQuery) use ($recherche) {
                            $clientQuery->where('nom', 'like', "%{$recherche}%");
                        })
                        ->orWhereHas('facture', function ($factureQuery) use ($recherche) {
                            $factureQuery->where('code_facture', 'like', "%{$recherche}%");
                        });
                });
            }

            if ($request->filled('statut')) {
                // Pour les conversions, on peut filtrer par statut de conversion (réussie, échouée, etc.)
                // Pour l'instant, toutes les conversions sont "reussie" si elles sont dans la liste
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_bordereau', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_bordereau', '<=', $request->date_fin);
            }

            $conversions = $query->get()->map(function ($bordereau) {
                // Déterminer la facture créée
                $factureCreee = 'N/A';
                $dateFacture = 'N/A';
                $dateConversion = 'N/A';

                if ($bordereau->factureNormale) {
                    $factureCreee = $bordereau->factureNormale->code_facture;
                    $dateFacture = $bordereau->factureNormale->date_facture->format('d/m/Y');
                    $dateConversion = $bordereau->factureNormale->created_at->format('d/m/Y');
                } elseif ($bordereau->facture) {
                    $factureCreee = $bordereau->facture->code_facture;
                    $dateFacture = $bordereau->facture->date_facture->format('d/m/Y');
                    $dateConversion = $bordereau->facture->created_at->format('d/m/Y');
                }

                $facturePaiement = $bordereau->factureNormale ?? $bordereau->facture;
                $montantPaye = 0;

                if ($facturePaiement) {
                    $montantPaye = (float) ($facturePaiement->acompte ?? 0);
                    $montantPaye += $facturePaiement->relationLoaded('paiements')
                        ? (float) $facturePaiement->paiements->sum('montant')
                        : (float) $facturePaiement->paiements()->sum('montant');
                }

                return [
                    'numero_bordereau' => $bordereau->numero_bordereau,
                    'date_bordereau' => $bordereau->date_bordereau->format('d/m/Y'),
                    'facture_creee' => $factureCreee,
                    'date_facture' => $dateFacture,
                    'client' => $bordereau->client ? $bordereau->client->nom : 'N/A',
                    'date_conversion' => $dateConversion,
                    'montant_ttc' => $bordereau->montant_ttc,
                    'montant_paye' => $montantPaye,
                    'statut' => 'reussie',
                ];
            });

            $statistiques = [
                'total' => $conversions->count(),
                'montant_total' => $conversions->sum('montant_ttc'),
                'montant_paye' => $conversions->sum('montant_paye'),
            ];

            $note = $request->input('note');
            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-conversions', [
                'conversions' => $conversions,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_conversions_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste conversions', [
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
     * Obtenir le commentaire d'impression d'un bordereau
     */
    public function getCommentaireImpression($id)
    {
        try {
            $bordereau = BordereauLivraison::findOrFail($id);

            return response()->json([
                'commentaire_impression' => $bordereau->commentaire_impression,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du commentaire', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la récupération du commentaire',
            ], 500);
        }
    }

    /**
     * Mettre à jour le commentaire d'impression d'un bordereau
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $bordereau = BordereauLivraison::findOrFail($id);

            $bordereau->update([
                'commentaire_impression' => $request->commentaire_impression,
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $bordereau,
                description: "Bordereau de livraison modifié ({$bordereau->numero_bordereau})",
                properties: ['numero_bordereau' => $bordereau->numero_bordereau]
            );

            return response()->json([
                'message' => 'Commentaire sauvegardé avec succès',
                'bordereau' => $bordereau,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du commentaire', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la sauvegarde du commentaire',
            ], 500);
        }
    }

    private function colonneBordereau(string $colonne): string
    {
        return UuidForeignKeyResolver::columnFor('bordereaux_livraison', $colonne);
    }

    /**
     * @param  iterable<mixed>  $ids
     * @return array<int, mixed>
     */
    private function valeursAgence(iterable $ids): array
    {
        return $this->valeursForeignKey('bordereaux_livraison', 'agence_uuid', 'agences', $ids);
    }

    /**
     * @param  iterable<mixed>  $ids
     * @return array<int, mixed>
     */
    private function valeursForeignKey(string $table, string $uuidColumn, string $referenceTable, iterable $ids): array
    {
        $values = [];

        foreach ($ids as $id) {
            $value = UuidForeignKeyResolver::pivotValue($table, $uuidColumn, $referenceTable, $id);

            if ($value !== null && ! in_array($value, $values, true)) {
                $values[] = $value;
            }
        }

        return $values;
    }

    private function valeurAgence(mixed $agenceId): mixed
    {
        return UuidForeignKeyResolver::pivotValue('bordereaux_livraison', 'agence_uuid', 'agences', $agenceId);
    }
}
