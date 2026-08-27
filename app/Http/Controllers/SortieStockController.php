<?php

namespace App\Http\Controllers;

use App\Models\SortieStock;
use App\Models\LigneSortieStock;
use Illuminate\Http\Request;
use App\Models\Article; // Added this import for Article model
use App\Models\StockParEntrepot;
use App\Models\Agence;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SortieStockController extends Controller
{
    public function index(Request $request)
    {
        $query = SortieStock::with([
            'lignes.article.categorie',
            'entrepot',
            'entrepotDestination',
            'valideur',
            'createurUtilisateur:id,name',
            'modificateurUtilisateur:id,name',
            'suppresseurUtilisateur:id,name'
        ])
            ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle
        
        // Exclure les entrepôts en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        if (!empty($validAgencyIds)) {
            $query->whereIn('entrepot_id', $validAgencyIds);
        } else {
            // Si aucune agence valide, ne rien retourner
            $query->whereRaw('1 = 0');
        }

        // Filtre par client (le champ client est un string dans sorties_stock)
        if ($request->has('client') && $request->client) {
            // Si c'est un ID numérique, chercher le nom du client
            if (is_numeric($request->client)) {
                $client = \App\Models\Client::find($request->client);
                if ($client) {
                    $query->where('client', $client->nom);
                }
            } else {
                // Sinon, chercher directement par nom
                $query->where('client', 'LIKE', '%' . $request->client . '%');
            }
        }

        // Tri
        $sortBy = $request->get('sort_by', 'date_sortie');
        $sortDirection = $request->get('sort_direction', 'desc');
        
        // Mapping des champs de tri
        $sortMapping = [
            'numero' => 'numero',
            'date_sortie' => 'date_sortie',
            'motif' => 'motif',
            'statut' => 'statut',
            // Pour quantite, on triera par date_sortie par défaut car c'est une donnée agrégée
        ];
        
        $sortField = $sortMapping[$sortBy] ?? 'date_sortie';
        $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');

        $sorties = $query->get();
        
        // Log pour déboguer les sorties créées par les livraisons (avant le map)
        $sortiesLivraison = $sorties->filter(fn($s) => $s->motif === 'Livraison Client');
        \Log::info('Sorties de stock avec motif "Livraison Client" trouvées:', [
            'total' => $sortiesLivraison->count(),
            'sorties' => $sortiesLivraison->map(fn($s) => [
                'id' => $s->id,
                'numero' => $s->numero,
                'entrepot_id' => $s->entrepot_id,
                'statut' => $s->statut,
                'lignes_count' => $s->lignes->count(),
                'date_sortie' => $s->date_sortie,
            ])->toArray()
        ]);
        
        // Enrichir les lignes de sortie avec les données de la facture pour les sorties liées à des factures (avant le map)
        foreach ($sorties as $sortie) {
            if (strpos($sortie->motif, 'Vente directe - Facture') === 0) {
                // Extraire le code de facture du numéro de sortie
                $codeFacture = str_replace('SD-', '', $sortie->numero);
                
                // Trouver la facture correspondante
                $facture = \App\Models\FactureVenteDirect::where('code_facture', $codeFacture)
                    ->with('lignes')
                    ->first();
                
                if ($facture) {
                    // Calculer le total HT depuis les lignes si nécessaire
                    $totalHTFacture = $facture->total_ht ?? $facture->montant_ht ?? 0;
                    if ($totalHTFacture == 0) {
                        $totalHTFacture = $facture->lignes->sum('montant_ht');
                    }
                    
                    // Ajouter les informations globales de la facture à la sortie
                    $sortie->setAttribute('facture_tva', $facture->tva ?? 0);
                    $sortie->setAttribute('facture_precompte', $facture->precompte ?? 0);
                    $sortie->setAttribute('facture_escompte', $facture->escompte ?? 0);
                    $sortie->setAttribute('facture_remise', $facture->remise ?? 0);
                    $sortie->setAttribute('facture_montant_ht', $totalHTFacture);
                    $sortie->setAttribute('facture_montant_tva', $facture->montant_tva ?? 0);
                    $sortie->setAttribute('facture_montant_precompte', $facture->montant_precompte ?? 0);
                    $sortie->setAttribute('facture_montant_ttc', $facture->total_ttc ?? $facture->montant_ttc ?? 0);
                    
                    // Enrichir chaque ligne de sortie avec les données de la ligne de facture correspondante
                    foreach ($sortie->lignes as $ligneSortie) {
                        $ligneFacture = $facture->lignes->firstWhere('article_id', $ligneSortie->article_id);
                        
                        if ($ligneFacture) {
                            // Calculer le prix unitaire par pièce
                            $prixPour = $ligneFacture->prix_pour ?? 'pack';
                            $multiplicateur = floatval($ligneFacture->multiplicateur ?? 1);
                            $prixUnitairePiece = $ligneFacture->prix_vente_ht ?? 0;
                            
                            // Si le prix est pour un pack, calculer le prix par pièce
                            if ($prixPour === 'pack') {
                                $multiplicateurPack = ($multiplicateur == 1) ? 24 : $multiplicateur;
                                // Le prix par pièce = prix par pack / nombre de pièces par pack
                                $prixUnitairePiece = $prixUnitairePiece / $multiplicateurPack;
                            }
                            
                            // Utiliser la TVA de la ligne si disponible, sinon celle de la facture
                            $tvaLigne = $ligneFacture->tva ?? $facture->tva ?? 0;
                            
                            // Utiliser setAttribute pour que les attributs soient sérialisés
                            $ligneSortie->setAttribute('remise', $ligneFacture->remise ?? 0);
                            $ligneSortie->setAttribute('tva', $tvaLigne);
                            $ligneSortie->setAttribute('prix_vente_ht', $prixUnitairePiece);
                            $ligneSortie->setAttribute('montant_ht', $ligneFacture->montant_ht ?? 0);
                            $ligneSortie->setAttribute('montant_tva', $ligneFacture->montant_tva ?? 0);
                            $ligneSortie->setAttribute('montant_ttc', $ligneFacture->montant_ttc ?? 0);
                        }
                    }
                }
            }
        }
        
        // Mapper les données pour inclure explicitement les informations d'audit et de validation (après l'enrichissement)
        $sorties = $sorties->map(function ($sortie) {
            return [
                ...$sortie->toArray(),
                'createur_utilisateur' => $sortie->createurUtilisateur ? [
                    'id' => $sortie->createurUtilisateur->id,
                    'name' => $sortie->createurUtilisateur->name,
                ] : null,
                'modificateur_utilisateur' => $sortie->modificateurUtilisateur ? [
                    'id' => $sortie->modificateurUtilisateur->id,
                    'name' => $sortie->modificateurUtilisateur->name,
                ] : null,
                'suppresseur_utilisateur' => $sortie->suppresseurUtilisateur ? [
                    'id' => $sortie->suppresseurUtilisateur->id,
                    'name' => $sortie->suppresseurUtilisateur->name,
                ] : null,
                'valideur' => $sortie->valideur ? [
                    'id' => $sortie->valideur->id,
                    'name' => $sortie->valideur->name,
                ] : null,
            ];
        });
        
        return $sorties;
    }

    public function genererNumero(Request $request): JsonResponse
    {
        try {
            $aujourdhui = now();

            // Utiliser des valeurs par défaut pour éviter les problèmes d'authentification
            $idVille = '01';
            $idAgence = '01';

            $typeDocument = $request->input('type_document', 'BS');
            $typeDocument = str_pad(substr($typeDocument, 0, 2), 2, '0', STR_PAD_LEFT);

            $annee = $aujourdhui->format('y');
            $mois = $aujourdhui->format('m');
            $jour = $aujourdhui->format('d');
            $minute = $aujourdhui->format('i');
            $seconde = $aujourdhui->format('s');
            $heure = $aujourdhui->format('H');
            $numero = $typeDocument . $idVille . $idAgence . $annee . $mois . $jour . $minute . $seconde . $heure;

            $compteur = 1;
            $numeroOriginal = $numero;
            while (SortieStock::where('numero', $numero)->exists()) {
                $seconde = str_pad((intval($seconde) + $compteur) % 60, 2, '0', STR_PAD_LEFT);
                $numero = $typeDocument . $idVille . $idAgence . $annee . $mois . $jour . $minute . $seconde . $heure;
                $compteur++;
                if ($compteur > 60) {
                    $numero = $numeroOriginal . str_pad($compteur, 2, '0', STR_PAD_LEFT);
                    break;
                }
            }

            return response()->json([
                'numero' => $numero,
                'details' => [
                    'type_document' => $typeDocument,
                    'id_ville' => $idVille,
                    'id_agence' => $idAgence,
                    'annee' => $annee,
                    'mois' => $mois,
                    'jour' => $jour,
                    'minute' => $minute,
                    'seconde' => $seconde,
                    'heure' => $heure
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération du numéro: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        // Créer une instance temporaire pour obtenir les règles de validation
        $sortie = new SortieStock();
        $sortie->motif = $request->motif;

        $data = $request->validate($sortie->getValidationRules());

        // Remplir le champ cree_par avec l'utilisateur connecté
        $data['cree_par'] = Auth::id();

        $sortie = SortieStock::create($data);

        // Validation supplémentaire des champs spécifiques au motif
        $validationErrors = $sortie->validateMotifSpecificFields();
        if (!empty($validationErrors)) {
            $sortie->delete(); // Supprimer la sortie créée
            return response()->json([
                'error' => 'Erreurs de validation',
                'details' => $validationErrors
            ], 422);
        }

        foreach ($data['lignes'] as $ligne) {
            $ligne['sortie_stock_id'] = $sortie->id;
            LigneSortieStock::create($ligne);

            // NE PAS déduire le stock automatiquement - attendre la validation
        }

        return $sortie->load(['lignes.article', 'entrepot', 'entrepotDestination', 'valideur', 'createurUtilisateur:id,name', 'modificateurUtilisateur:id,name']);
    }

    public function update(Request $request, SortieStock $sortie_stock)
    {
        // Empêcher la modification des sorties validées ou rejetées
        if (!$sortie_stock->estEnAttente()) {
            return response()->json([
                'message' => 'Impossible de modifier une sortie déjà validée ou rejetée'
            ], 403);
        }

        // Empêcher la modification des sorties avec le motif "vente directe"
        if (strtolower($sortie_stock->motif) === 'vente directe') {
            return response()->json([
                'message' => 'Les sorties avec le motif "vente directe" ne peuvent pas être modifiées.'
            ], 403);
        }

        // Si la sortie était validée, remettre le stock
        if ($sortie_stock->estValidee()) {
            foreach ($sortie_stock->lignes as $ligne) {
                $article = Article::find($ligne->article_id);
                $nouveauStock = $article->stock_actuel + $ligne->quantite;
                $article->update(['stock_actuel' => $nouveauStock]);

                // Remettre le stock dans la table stocks_par_agence
                $stockParEntrepot = \App\Models\StockParEntrepot::where('article_id', $ligne->article_id)
                    ->where('entrepot_id', $sortie_stock->entrepot_id)
                    ->first();

                if ($stockParEntrepot) {
                    $stockParEntrepot->ajouterStock($ligne->quantite);
                }
            }
        }

        // Mettre à jour le motif pour obtenir les bonnes règles de validation
        $sortie_stock->motif = $request->motif;
        $data = $request->validate($sortie_stock->getValidationRules());

        // Remplir le champ modifie_par avec l'utilisateur connecté
        $data['modifie_par'] = Auth::id();

        $sortie_stock->update($data);

        // Validation supplémentaire des champs spécifiques au motif
        $validationErrors = $sortie_stock->validateMotifSpecificFields();
        if (!empty($validationErrors)) {
            return response()->json([
                'error' => 'Erreurs de validation',
                'details' => $validationErrors
            ], 422);
        }

        $sortie_stock->lignes()->delete();

        foreach ($data['lignes'] as $ligne) {
            $ligne['sortie_stock_id'] = $sortie_stock->id;
            LigneSortieStock::create($ligne);

            // NE PAS déduire le stock automatiquement - attendre la validation
        }

        return $sortie_stock->load([
            'lignes.article', 
            'entrepot', 
            'entrepotDestination', 
            'valideur', 
            'createurUtilisateur:id,name', 
            'modificateurUtilisateur:id,name',
            'suppresseurUtilisateur:id,name'
        ]);
    }

    public function destroy(SortieStock $sortie_stock)
    {
        // Empêcher la suppression des sorties validées
        if ($sortie_stock->estValidee()) {
            return response()->json([
                'message' => 'Impossible de supprimer une sortie déjà validée'
            ], 403);
        }

        // Empêcher la suppression des sorties avec le motif "vente directe"
        if (strtolower($sortie_stock->motif) === 'vente directe') {
            return response()->json([
                'message' => 'Les sorties avec le motif "vente directe" ne peuvent pas être supprimées.'
            ], 403);
        }

        // Si la sortie était validée, remettre le stock
        if ($sortie_stock->estValidee()) {
            foreach ($sortie_stock->lignes as $ligne) {
                $article = Article::find($ligne->article_id);
                $nouveauStock = $article->stock_actuel + $ligne->quantite;
                $article->update(['stock_actuel' => $nouveauStock]);

                // Remettre le stock dans la table stocks_par_agence
                $stockParEntrepot = \App\Models\StockParEntrepot::where('article_id', $ligne->article_id)
                    ->where('entrepot_id', $sortie_stock->entrepot_id)
                    ->first();

                if ($stockParEntrepot) {
                    $stockParEntrepot->ajouterStock($ligne->quantite);
                }
            }
        }

        // Remplir les champs d'audit avant la suppression
        $sortie_stock->supprime_par = Auth::id();
        $sortie_stock->supprime_le = now();
        $sortie_stock->save();

        $sortie_stock->delete();

        return response()->json(['message' => 'Sortie supprimée avec succès']);
    }

    // Nouvelle méthode pour obtenir les options de motifs
    public function getMotifOptions(): JsonResponse
    {
        $options = [
            'motifs' => [
                'Livraison Client',
                'Vente commerciale',
                'Livraison client',
                'Retour fournisseur',
                'Échantillon ou promotion',
                'Don commercial',
                'Transfert',
                'Sortie pour usage interne',
                'Correction',
                'Vente Direct'
            ],
            'field_options' => [
                'Livraison Client' => [
                    'mode_livraison' => ['Transporteur', 'Livraison directe', 'Point relais', 'Retrait magasin']
                ],
                'Transfert' => [
                    'motif_transfert' => ['Réapprovisionnement', 'Équilibrage des stocks', 'Fermeture d\'entrepôt', 'Optimisation logistique']
                ],
                'Sortie pour usage interne' => [
                    'type_usage' => ['Maintenance', 'Production', 'Administration', 'Sécurité', 'Nettoyage', 'Autre']
                ],
                'Correction' => [
                    'type_correction' => ['Erreur de saisie', 'Inventaire physique', 'Produit défectueux', 'Péremption', 'Vol/Dégradation']
                ],
                'Vente Direct' => [
                    'mode_paiement' => ['Espèces', 'Carte bancaire', 'Chèque', 'Virement']
                ]
            ],
            'field_labels' => [
                'Livraison Client' => [
                    'client' => 'Client',
                    'numero_commande' => 'Numéro de commande',
                    'date_commande' => 'Date de commande',
                    'mode_livraison' => 'Mode de livraison'
                ],
                'Transfert' => [
                    'entrepot_destination' => 'Entrepôt de destination',
                    'responsable_transfert' => 'Responsable du transfert',
                    'date_transfert' => 'Date de transfert',
                    'motif_transfert' => 'Motif du transfert'
                ],
                'Sortie pour usage interne' => [
                    'service_demandeur' => 'Service demandeur',
                    'responsable_service' => 'Responsable du service',
                    'type_usage' => 'Type d\'usage',
                    'justification' => 'Justification'
                ],
                'Correction' => [
                    'type_correction' => 'Type de correction',
                    'responsable_correction' => 'Responsable de la correction',
                    'date_constat' => 'Date de constat',
                    'commentaire_correction' => 'Commentaire'
                ],
                'Vente Direct' => [
                    'client' => 'Client',
                    'numero_facture' => 'Numéro de facture',
                    'date_facture' => 'Date de facture',
                    'mode_paiement' => 'Mode de paiement'
                ]
            ]
        ];

        return response()->json($options);
    }

    // Méthode pour valider une sortie
    public function valider(SortieStock $sortie_stock)
    {
        // Vérifier que la sortie est en attente
        if (!$sortie_stock->estEnAttente()) {
            return response()->json([
                'error' => 'Cette sortie ne peut pas être validée car elle n\'est pas en attente'
            ], 400);
        }

        // Vérifier le stock disponible
        foreach ($sortie_stock->lignes as $ligne) {
            $article = $ligne->article;
            if ($article->stock_actuel < $ligne->quantite) {
                return response()->json([
                    'error' => "Stock insuffisant pour l'article {$article->nom}. Stock disponible: {$article->stock_actuel}, Quantité demandée: {$ligne->quantite}"
                ], 400);
            }
        }

        // Valider la sortie
        $sortie_stock->valider();

        return response()->json([
            'message' => 'Sortie validée avec succès',
            'sortie' => $sortie_stock->load(['lignes.article', 'entrepot', 'entrepotDestination', 'valideur', 'createurUtilisateur:id,name', 'modificateurUtilisateur:id,name'])
        ]);
    }

    // Méthode pour rejeter une sortie
    public function rejeter(Request $request, SortieStock $sortie_stock)
    {
        // Vérifier que la sortie est en attente
        if (!$sortie_stock->estEnAttente()) {
            return response()->json([
                'error' => 'Cette sortie ne peut pas être rejetée car elle n\'est pas en attente'
            ], 400);
        }

        // Valider le motif de rejet
        $request->validate([
            'motif_rejet' => 'required|string|max:500'
        ]);

        // Rejeter la sortie
        $sortie_stock->rejeter($request->motif_rejet);

        return response()->json([
            'message' => 'Sortie rejetée avec succès',
            'sortie' => $sortie_stock->load(['lignes.article', 'entrepot', 'entrepotDestination', 'valideur', 'createurUtilisateur:id,name', 'modificateurUtilisateur:id,name'])
        ]);
    }

    /**
     * Exporter les sorties de stock en différents formats
     */
    public function export(Request $request, $format)
    {
        try {
            // Vérifier l'authentification
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = SortieStock::with([
                'lignes.article.categorie',
                'entrepot',
                'entrepotDestination',
                'valideur',
                'createurUtilisateur:id,name',
                'modificateurUtilisateur:id,name',
                'suppresseurUtilisateur:id,name'
            ])
                ->where('statut', '!=', 'rejetee')
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

            // Appliquer les filtres
            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            // Filtre par entrepôt
            if ($request->has('entrepot_id') && $request->entrepot_id) {
                $user = auth()->user();
                if ($user && $user->canViewAllAgencies()) {
                    $query->where('entrepot_id', $request->entrepot_id);
                } else {
                    // Le filtre automatique par agence est déjà appliqué, on ajoute juste une vérification
                    $query->where('entrepot_id', $request->entrepot_id);
                }
            }

            // Filtre par motif
            if ($request->has('motif') && $request->motif) {
                $query->where('motif', $request->motif);
            }

            // Filtre par catégorie (via les lignes)
            if ($request->has('categorie_id') && $request->categorie_id) {
                $query->whereHas('lignes.article', function ($q) use ($request) {
                    $q->where('categorie_id', $request->categorie_id);
                });
            }

            // Filtre par article (via les lignes)
            if ($request->has('article_id') && $request->article_id) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('article_id', $request->article_id);
                });
            }

            // Filtre par date début
            if ($request->has('date_debut') && $request->date_debut) {
                $query->whereDate('date_sortie', '>=', $request->date_debut);
            }

            // Filtre par date fin
            if ($request->has('date_fin') && $request->date_fin) {
                $query->whereDate('date_sortie', '<=', $request->date_fin);
            }

            // Filtre par recherche (n° bon, motif, article)
            if ($request->has('recherche') && $request->recherche) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->where('numero', 'LIKE', '%' . $recherche . '%')
                      ->orWhere('motif', 'LIKE', '%' . $recherche . '%')
                      ->orWhereHas('lignes.article', function ($q2) use ($recherche) {
                          $q2->where('nom', 'LIKE', '%' . $recherche . '%');
                      });
                });
            }

            // Filtre par quantité min/max (via les lignes)
            if ($request->has('qte_min') && $request->qte_min) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('quantite', '>=', $request->qte_min);
                });
            }
            if ($request->has('qte_max') && $request->qte_max) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('quantite', '<=', $request->qte_max);
                });
            }

            // Filtre par client (le champ client est un string dans sorties_stock)
            if ($request->has('client') && $request->client) {
                // Si c'est un ID numérique, chercher le nom du client
                if (is_numeric($request->client)) {
                    $client = \App\Models\Client::find($request->client);
                    if ($client) {
                        $query->where('client', $client->nom);
                    }
                } else {
                    // Sinon, chercher directement par nom
                    $query->where('client', 'LIKE', '%' . $request->client . '%');
                }
            }

            // Tri
            $sortBy = $request->get('sort_by', 'date_sortie');
            $sortDirection = $request->get('sort_direction', 'desc');
            
            // Mapping des champs de tri
            $sortMapping = [
                'numero' => 'numero',
                'date_sortie' => 'date_sortie',
                'motif' => 'motif',
                'statut' => 'statut',
            ];
            
            // Pour les champs calculés (quantite), on triera après récupération
            $needsCollectionSort = in_array($sortBy, ['quantite']);
            
            if ($needsCollectionSort) {
                // Trier par date_sortie d'abord pour avoir un ordre cohérent
                $query->orderBy('date_sortie', 'desc');
            } else {
                $sortField = $sortMapping[$sortBy] ?? 'date_sortie';
                $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');
            }

            $sorties = $query->get();
            
            // Trier la collection pour les champs calculés
            if ($needsCollectionSort) {
                $sorties = $sorties->sort(function ($a, $b) use ($sortBy, $sortDirection) {
                    $aValue = 0;
                    $bValue = 0;
                    
                    if ($sortBy === 'quantite') {
                        // Calculer la quantité totale de toutes les lignes
                        $aValue = $a->lignes->sum('quantite') ?? 0;
                        $bValue = $b->lignes->sum('quantite') ?? 0;
                    }
                    
                    if ($sortDirection === 'asc') {
                        return $aValue <=> $bValue;
                    } else {
                        return $bValue <=> $aValue;
                    }
                })->values();
            }

            // Calculer les statistiques
            $stats = [
                'total' => $sorties->count(),
                'validees' => $sorties->where('statut', 'validee')->count(),
                'en_attente' => $sorties->where('statut', 'en_attente')->count(),
                'rejetees' => $sorties->where('statut', 'rejetee')->count(),
                'total_lignes' => $sorties->sum(function($sortie) {
                    return $sortie->lignes ? $sortie->lignes->count() : 0;
                }),
            ];

            if ($format === 'pdf') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des sorties de stock ($format)",
                    properties: [
                        'format' => $format,
                        'total_sorties' => $sorties->count(),
                        'exported_at' => now()->toISOString()
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;
                
                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                // Récupérer les informations de la société depuis la base de données
                $entreprise = \App\Models\ParametreSociete::first();

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sorties-stock', [
                    'sorties' => $sorties,
                    'stats' => $stats,
                    'entreprise' => $entreprise,
                    'code_document' => $codeDocument
                ]);

                // Configuration du PDF - Orientation portrait pour plus de hauteur
                $pdf->setPaper('a4', 'portrait');

                $filename = 'sorties_stock_' . $codeDocument . '.pdf';
                return $pdf->download($filename);
            }

            // Pour les autres formats (CSV, TXT), on peut les implémenter plus tard
            return response()->json([
                'error' => 'Format non supporté',
                'formats_disponibles' => ['pdf']
            ], 400);
        } catch (\Exception $e) {
            \Log::error('Erreur export sorties de stock: ' . $e->getMessage());
            return response()->json([
                'error' => 'Erreur lors de l\'export',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les entrepôts qui ont du stock dans stocks_par_agence
     */
    public function getEntrepotsAvecStock(): JsonResponse
    {
        try {
            // Récupérer les IDs des entrepôts qui ont du stock
            $entrepotIds = StockParEntrepot::where('stock_actuel', '>', 0)
                ->distinct()
                ->pluck('entrepot_id');

            // Récupérer les agences correspondantes
            $entrepots = Agence::whereIn('id', $entrepotIds)
                ->orderBy('libelle')
                ->get(['id', 'libelle', 'identifiant', 'type_agence', 'ville']);

            return response()->json($entrepots);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des entrepôts avec stock',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer les articles d'un entrepôt avec leur quantité disponible
     */
    public function getArticlesParEntrepot($entrepotId): JsonResponse
    {
        try {
            // Récupérer les stocks de l'entrepôt avec les articles
            $stocks = StockParEntrepot::with(['article.categorie'])
                ->where('entrepot_id', $entrepotId)
                ->where('stock_actuel', '>', 0)
                ->get()
                ->map(function ($stock) {
                    return [
                        'id' => $stock->article->id,
                        'code' => $stock->article->code,
                        'nom' => $stock->article->nom,
                        'designation' => $stock->article->designation ?? $stock->article->nom,
                        'categorie' => $stock->article->categorie ? [
                            'id' => $stock->article->categorie->id,
                            'libelle' => $stock->article->categorie->libelle
                        ] : null,
                        'unite' => $stock->article->unite ?? 'unité',
                        'stock_disponible' => (float) $stock->stock_actuel,
                        'stock_min' => $stock->stock_min,
                        'stock_max' => $stock->stock_max,
                        'seuil_alerte' => $stock->seuil_alerte,
                    ];
                })
                ->sortBy('nom')
                ->values();

            return response()->json($stocks);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des articles de l\'entrepôt',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Générer le PDF d'une sortie de stock individuelle
     */
    public function pdf($id)
    {
        try {
            $sortie = SortieStock::with([
                'lignes.article.categorie',
                'entrepot',
                'entrepotDestination',
                'valideur'
            ])->findOrFail($id);

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Afficher le numéro métier du bon dans l'en-tête du document.
            $codeDocument = $sortie->numero;

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sortie-detail', [
                'sortie' => $sortie,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument
            ]);

            // Configuration du PDF
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            $filename = 'sortie_' . $sortie->numero . '_' . now()->format('Y-m-d') . '.pdf';

            return $pdf->download($filename);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::warning('Sortie de stock introuvable pour génération PDF', [
                'id' => $id,
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'error' => 'Sortie de stock introuvable',
                'message' => 'La sortie de stock demandée n\'existe pas ou a été supprimée.'
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la génération du PDF sortie de stock', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);

            $message = 'Une erreur est survenue lors de la génération du PDF.';
            if (config('app.debug')) {
                $message .= ' Détails: ' . $e->getMessage();
            }

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $message
            ], 500);
        }
    }
}
