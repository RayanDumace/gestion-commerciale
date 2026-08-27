<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Livraison;
use App\Models\BordereauLivraison;
use App\Models\BonCommande;
use App\Models\Client;
use App\Models\Transporteur;
use App\Models\SortieStock;
use App\Models\LigneSortieStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LivraisonController extends Controller
{
    /**
     * Afficher la liste des livraisons
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Livraison::with(['bordereau', 'client', 'transporteur', 'commenceur', 'termineur', 'annuleur']);

            // Filtre par agence via la relation bordereau
            $user = auth()->user();
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    $query->whereHas('bordereau', function ($bordereauQuery) use ($agenceId) {
                        $bordereauQuery->where('agence_id', $agenceId);
                    });
                } else {
                    // Si l'utilisateur n'a pas d'agence ou si l'agence est en construction, ne rien retourner
                    $query->whereRaw('1 = 0');
                }
            } else {
                // Pour les super admins/superviseurs, exclure les bordereaux des agences en construction
                if (!empty($validAgencyIds)) {
                    $query->whereHas('bordereau', function ($bordereauQuery) use ($validAgencyIds) {
                        $bordereauQuery->whereIn('agence_id', $validAgencyIds);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            // Recherche par code livraison, client
            if ($request->has('recherche') && !empty($request->recherche)) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->where('code_livraison', 'like', "%{$recherche}%")
                        ->orWhereHas('client', function ($clientQuery) use ($recherche) {
                            $clientQuery->where('nom', 'like', "%{$recherche}%")
                                ->orWhere('code', 'like', "%{$recherche}%");
                        });
                });
            }

            // Filtre par statut
            if ($request->has('statut') && !empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            // Filtre par date début
            if ($request->has('date_debut') && !empty($request->date_debut)) {
                $query->where('date_livraison', '>=', $request->date_debut);
            }

            // Filtre par date fin
            if ($request->has('date_fin') && !empty($request->date_fin)) {
                $query->where('date_livraison', '<=', $request->date_fin);
            }

            $livraisons = $query->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($livraison) {
                    // Déterminer qui a effectué l'action selon le statut
                    $actionPar = null;
                    $actionLabel = null;
                    switch ($livraison->statut) {
                        case 'en_cours':
                            if ($livraison->commenceur) {
                                $actionPar = $livraison->commenceur->name;
                                $actionLabel = 'Commencé par';
                            }
                            break;
                        case 'terminee':
                            if ($livraison->termineur) {
                                $actionPar = $livraison->termineur->name;
                                $actionLabel = 'Terminé par';
                            } elseif ($livraison->commenceur) {
                                // Si pas de termineur mais un commenceur, afficher le commenceur
                                $actionPar = $livraison->commenceur->name;
                                $actionLabel = 'Commencé par';
                            }
                            break;
                        case 'annulee':
                        case 'annulée':
                            if ($livraison->annuleur) {
                                $actionPar = $livraison->annuleur->name;
                                $actionLabel = 'Annulé par';
                            }
                            break;
                    }

                    return [
                        'id' => $livraison->id,
                        'code_livraison' => $livraison->code_livraison,
                        'date_livraison' => $livraison->date_livraison->format('d/m/Y'),
                        'bordereau_reference' => $livraison->bordereau ? $livraison->bordereau->numero_bordereau : 'N/A',
                        'client' => $livraison->client ? $livraison->client->nom : 'N/A',
                        'date_prevue' => $livraison->date_prevue->format('d/m/Y'),
                        'type' => $livraison->type_livraison,
                        'statut' => $livraison->statut,
                        'commence_par' => $livraison->commenceur ? $livraison->commenceur->name : null,
                        'termine_par' => $livraison->termineur ? $livraison->termineur->name : null,
                        'annule_par' => $livraison->annuleur ? $livraison->annuleur->name : null,
                        'action_par' => $actionPar,
                        'action_label' => $actionLabel
                    ];
                });

            return response()->json($livraisons);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des livraisons'], 500);
        }
    }

    /**
     * Afficher une livraison spécifique
     */
    public function show(Livraison $livraison): JsonResponse
    {
        try {
            $livraison->load(['bordereau', 'client', 'transporteur', 'articles.article']);

            return response()->json($livraison);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Livraison non trouvée'], 404);
        }
    }

    /**
     * Créer une nouvelle livraison basée sur un bordereau
     */
    public function store(Request $request): JsonResponse
    {
        try {
            Log::info('Données reçues pour création livraison:', $request->all());

            DB::beginTransaction();

            $request->validate([
                'bordereau_id' => 'required|exists:bordereaux_livraison,id',
                'date_livraison' => 'required|date',
                'type_livraison' => 'required|in:complete,partielle,urgente,programmee',
                'transporteur_id' => 'nullable|exists:transporteurs,id',
                'date_prevue' => 'required|date',
                'heure_prevue' => 'nullable|string',
                'adresse_livraison' => 'required|string|max:500',
                'contact_livraison' => 'required|string|max:255',
                'observations' => 'nullable|string|max:1000',
                'remarques_livraison' => 'nullable|string|max:1000',
                'articles' => 'required|array|min:1'
            ]);

            // Récupérer le bordereau avec ses articles pour récupérer type_unite
            $bordereau = BordereauLivraison::with(['client', 'articles'])->findOrFail($request->bordereau_id);

            // Vérifier que le bordereau est validé
            if ($bordereau->statut !== 'valide') {
                return response()->json(['error' => 'Le bordereau doit être validé pour créer une livraison'], 400);
            }

            // Générer le code de livraison basé sur le bordereau (BL → LI)
            $codeLivraison = str_replace('BL', 'LI', $bordereau->numero_bordereau);

            // Vérifier qu'une livraison active n'existe pas déjà pour ce bordereau
            // (les livraisons annulées ne comptent pas)
            $livraisonExistante = Livraison::where('code_livraison', $codeLivraison)
                ->where('statut', '!=', 'annulee')
                ->first();
            if ($livraisonExistante) {
                return response()->json([
                    'error' => 'Une livraison active existe déjà pour ce bordereau',
                    'livraison_existante' => $livraisonExistante->code_livraison,
                    'statut' => $livraisonExistante->statut
                ], 400);
            }

            $livraison = Livraison::create([
                'code_livraison' => $codeLivraison,
                'bordereau_id' => $request->bordereau_id,
                'client_id' => $bordereau->client_id,
                'facture_id' => null, // Explicitement null car pas encore facturé
                'date_livraison' => $request->date_livraison,
                'type_livraison' => $request->type_livraison,
                'adresse_livraison' => $request->adresse_livraison,
                'contact_livraison' => $request->contact_livraison,
                'transporteur_id' => $request->transporteur_id,
                'date_prevue' => $request->date_prevue,
                'heure_prevue' => $request->heure_prevue,
                'observations' => $request->observations,
                'remarques_livraison' => $request->remarques_livraison,
                'statut' => 'en_preparation'
            ]);

            // Créer les lignes de livraison avec les modifications
            foreach ($request->articles as $article) {
                if (!empty($article['designation']) && $article['quantite_livree'] > 0) {
                    // Récupérer type_unite depuis les données ou depuis le bordereau
                    $typeUnite = $article['type_unite'] ?? 'pack';
                    // Si type_unite n'est pas fourni, le récupérer depuis la ligne correspondante du bordereau
                    if (!$article['type_unite']) {
                        $ligneBordereau = $bordereau->articles->firstWhere('article_id', $article['article_id']);
                        if ($ligneBordereau) {
                            $typeUnite = $ligneBordereau->type_unite ?? 'pack';
                        }
                    }
                    
                    $livraison->articles()->create([
                        'article_id' => $article['article_id'],
                        'quantite' => $article['quantite_livree'],
                        'type_unite' => $typeUnite, // Ajouter type_unite
                        'conditionnement' => null,
                        'statut' => 'en_preparation',
                        'remarques' => "Quantité commandée: {$article['quantite_commande']}, Écart: " . ($article['quantite_livree'] - $article['quantite_commande'])
                    ]);
                }
            }

            // Mettre à jour le statut du bordereau en "en_preparation"
            $bordereau->update(['statut' => 'en_preparation']);
            
            Log::info('Statut du bordereau mis à jour:', [
                'bordereau_id' => $bordereau->id,
                'numero' => $bordereau->numero_bordereau,
                'nouveau_statut' => 'en_preparation'
            ]);

            DB::commit();

            \App\Models\ActivityLog::log(
                action: 'created',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison créée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );

            return response()->json($livraison, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création livraison: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Erreur lors de la création de la livraison: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Commencer une livraison
     * C'est à ce moment que les produits sortent et que le stock est déduit
     */
    public function commencer(Livraison $livraison): JsonResponse
    {
        try {
            Log::info('Démarrage livraison:', ['livraison_id' => $livraison->id, 'statut_actuel' => $livraison->statut]);

            // Vérifier que la livraison est en préparation
            if ($livraison->statut !== 'en_preparation') {
                return response()->json(['error' => 'Seules les livraisons en préparation peuvent être démarrées'], 400);
            }

            DB::beginTransaction();

            // Mettre à jour le statut de la livraison
            $livraison->update([
                'statut' => 'en_cours',
                'date_debut' => now(),
                'commence_par' => auth()->id()
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison démarrée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );

            Log::info('Statut livraison mis à jour:', ['livraison_id' => $livraison->id, 'nouveau_statut' => 'en_cours']);

            // Charger le bordereau avec l'agence et ses articles (lignes)
            $livraison->load('bordereau.agence', 'bordereau.articles', 'bordereau.client', 'bordereau.bonCommande', 'transporteur', 'articles');

            // Si le bordereau est lié à une facture vente directe, NE PAS déduire le stock ni créer de mouvement
            if ($livraison->bordereau->facture_vente_direct_id) {
                Log::info('Livraison issue d\'une facture vente directe : pas de déduction du stock', [
                    'livraison_id' => $livraison->id,
                    'bordereau_id' => $livraison->bordereau->id,
                    'facture_vente_direct_id' => $livraison->bordereau->facture_vente_direct_id
                ]);
            } else {
                // Créer une sortie de stock pour la livraison
                $numeroCommande = $livraison->bordereau->bon_commande_id 
                    ? ($livraison->bordereau->bonCommande->code_bon_commande ?? $livraison->bordereau->numero_bordereau)
                    : ($livraison->bordereau->numero_bordereau ?? $livraison->code_livraison);
                
                $clientNom = $livraison->bordereau->client 
                    ? ($livraison->bordereau->client->nom ?? 'Client inconnu')
                    : 'Client inconnu';
                
                $dateCommande = $livraison->bordereau->date_bordereau ?? now()->toDateString();
                $modeLivraison = $livraison->transporteur 
                    ? ($livraison->transporteur->nom ?? 'Non spécifié')
                    : 'Non spécifié';
                
                // Générer un numéro de sortie de stock basé sur le numéro du bordereau
                // Remplacer le préfixe "BL" par "BS" dans le numéro du bordereau
                $numeroBordereau = $livraison->bordereau->numero_bordereau ?? '';
                if ($numeroBordereau && strpos($numeroBordereau, 'BL') === 0) {
                    // Remplacer BL par BS
                    $numeroSortie = str_replace('BL', 'BS', $numeroBordereau);
                } else {
                    // Fallback si le numéro du bordereau n'est pas au format attendu
                    $numeroSortie = 'BS' . str_pad((string)$livraison->bordereau->agence_id, 2, '0', STR_PAD_LEFT) . 
                                    now()->format('ymdHis') . str_pad((string)$livraison->id, 3, '0', STR_PAD_LEFT);
                }
                
                // Vérifier l'unicité du numéro (au cas où plusieurs sorties seraient créées pour le même bordereau)
                $compteur = 1;
                $numeroOriginal = $numeroSortie;
                while (SortieStock::where('numero', $numeroSortie)->exists()) {
                    $numeroSortie = $numeroOriginal . '-' . str_pad((string)$compteur, 2, '0', STR_PAD_LEFT);
                    $compteur++;
                }
                
                $sortieStock = SortieStock::create([
                    'numero' => $numeroSortie,
                    'date_sortie' => now()->toDateString(),
                    'motif' => 'Livraison Client',
                    'entrepot_id' => $livraison->bordereau->agence_id,
                    'client' => $clientNom,
                    'numero_commande' => $numeroCommande,
                    'date_commande' => $dateCommande,
                    'mode_livraison' => $modeLivraison,
                    'commentaire' => 'Sortie automatique pour livraison ' . $livraison->code_livraison,
                    'statut' => 'validee',
                    'valide_par' => auth()->id(),
                    'date_validation' => now()
                ]);
                
                Log::info('Sortie de stock créée pour livraison:', [
                    'sortie_stock_id' => $sortieStock->id,
                    'numero' => $numeroSortie,
                    'livraison_id' => $livraison->id,
                    'code_livraison' => $livraison->code_livraison
                ]);
                
                // Déduire le stock pour chaque article au démarrage de la livraison
                foreach ($livraison->articles as $articleLigne) {
                    // Utiliser type_unite depuis LigneLivraison si disponible, sinon depuis le bordereau
                    $typeUnite = $articleLigne->type_unite ?? null;
                    if (!$typeUnite) {
                        // Trouver la ligne correspondante dans le bordereau pour obtenir le type_unite
                        $ligneBordereau = $livraison->bordereau->articles->firstWhere('article_id', $articleLigne->article_id);
                        $typeUnite = $ligneBordereau ? ($ligneBordereau->type_unite ?? 'pack') : 'pack';
                    }
                    
                    // Charger l'article pour obtenir le conditionnement
                    $article = DB::table('articles')->find($articleLigne->article_id);
                    
                    // Calculer la quantité en pièces unitaires en fonction du type_unite
                    $quantiteEnPieces = $articleLigne->quantite;
                    
                    // Si c'est un pack, multiplier par le conditionnement
                    if ($typeUnite === 'pack' && $article && $article->conditionnement) {
                        // Parser le conditionnement (ex: P24, P12, etc.)
                        if (preg_match('/P(\d+)/i', $article->conditionnement, $matches)) {
                            $piecesParPack = (int)$matches[1];
                            $quantiteEnPieces = $articleLigne->quantite * $piecesParPack;
                            
                            Log::info('Conversion quantité en pièces (pack):', [
                                'article_id' => $articleLigne->article_id,
                                'conditionnement' => $article->conditionnement,
                                'quantite_packs' => $articleLigne->quantite,
                                'pieces_par_pack' => $piecesParPack,
                                'quantite_pieces' => $quantiteEnPieces,
                                'type_unite' => $typeUnite
                            ]);
                        }
                    } else {
                        // C'est déjà en pièces, pas de conversion nécessaire
                        Log::info('Quantité déjà en pièces:', [
                            'article_id' => $articleLigne->article_id,
                            'quantite_pieces' => $quantiteEnPieces,
                            'type_unite' => $typeUnite
                        ]);
                    }
                    
                    Log::info('Traitement article pour déduction stock:', [
                        'article_id' => $articleLigne->article_id,
                        'quantite_livree' => $articleLigne->quantite,
                        'type_unite' => $typeUnite,
                        'quantite_pieces_a_deduire' => $quantiteEnPieces
                    ]);

                    // Vérifier si le bordereau a une agence
                    if (!$livraison->bordereau->agence_id) {
                        Log::warning('Bordereau sans agence:', ['bordereau_id' => $livraison->bordereau->id]);
                        continue; // Passer à l'article suivant
                    }

                    // Diminuer le stock de l'article (en pièces)
                    $stock = DB::table('stocks_par_agence')
                        ->where('article_id', $articleLigne->article_id)
                        ->where('entrepot_id', $livraison->bordereau->agence_id)
                        ->first();

                    if ($stock) {
                        $nouveauStock = $stock->stock_actuel - $quantiteEnPieces;
                        
                        DB::table('stocks_par_agence')
                            ->where('article_id', $articleLigne->article_id)
                            ->where('entrepot_id', $livraison->bordereau->agence_id)
                            ->update([
                                'stock_actuel' => $nouveauStock,
                                'updated_at' => now()
                            ]);

                        Log::info('Stock déduit:', [
                            'article_id' => $articleLigne->article_id,
                            'ancien_stock' => $stock->stock_actuel,
                            'quantite_deduite_pieces' => $quantiteEnPieces,
                            'nouveau_stock' => $nouveauStock
                        ]);
                    } else {
                        Log::warning('Stock non trouvé:', [
                            'article_id' => $articleLigne->article_id,
                            'entrepot_id' => $livraison->bordereau->agence_id
                        ]);
                    }

                    // Créer un mouvement de stock de sortie (en pièces)
                    DB::table('mouvements_stock')->insert([
                        'article_id' => $articleLigne->article_id,
                        'agence_id' => $livraison->bordereau->agence_id,
                        'type' => 'sortie',
                        'quantite' => $quantiteEnPieces,  // En pièces
                        'date' => now(),
                        'numero' => 'LIV-' . $livraison->code_livraison,
                        'prix_unitaire' => 0,
                        'montant_total_ht' => 0,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    Log::info('Mouvement de stock créé:', [
                        'article_id' => $articleLigne->article_id,
                        'quantite_livree' => $articleLigne->quantite,
                        'type_unite' => $typeUnite,
                        'quantite_pieces' => $quantiteEnPieces,
                        'type' => 'sortie',
                        'numero' => 'LIV-' . $livraison->code_livraison
                    ]);
                    
                    // Créer une ligne de sortie de stock (quantité en pièces)
                    LigneSortieStock::create([
                        'sortie_stock_id' => $sortieStock->id,
                        'article_id' => $articleLigne->article_id,
                        'quantite' => (int)$quantiteEnPieces
                    ]);
                    
                    Log::info('Ligne de sortie de stock créée:', [
                        'sortie_stock_id' => $sortieStock->id,
                        'article_id' => $articleLigne->article_id,
                        'quantite_pieces' => $quantiteEnPieces
                    ]);

                    // Mettre à jour le statut de l'article en "en_cours"
                    $articleLigne->update(['statut' => 'en_cours']);
                }
            }

            // Mettre à jour le statut du bordereau en "en_cours"
            $livraison->bordereau->update(['statut' => 'en_cours']);
            
            Log::info('Statut du bordereau mis à jour:', [
                'bordereau_id' => $livraison->bordereau->id,
                'numero' => $livraison->bordereau->numero_bordereau,
                'nouveau_statut' => 'en_cours'
            ]);

            DB::commit();
            Log::info('Livraison démarrée avec succès et stock déduit:', ['livraison_id' => $livraison->id]);
            
            return response()->json([
                'message' => 'Livraison commencée avec succès. Le stock a été déduit.',
                'livraison' => $livraison->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur démarrage livraison: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Erreur lors du démarrage de la livraison: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Terminer une livraison
     * Note: Le stock a déjà été déduit lors du démarrage de la livraison
     */
    public function terminer(Livraison $livraison): JsonResponse
    {
        try {
            Log::info('Finalisation livraison:', ['livraison_id' => $livraison->id, 'statut_actuel' => $livraison->statut]);

            // Vérifier que la livraison est en cours
            if ($livraison->statut !== 'en_cours') {
                return response()->json(['error' => 'Seules les livraisons en cours peuvent être terminées'], 400);
            }

            DB::beginTransaction();

            // Mettre à jour le statut de la livraison
            $livraison->update([
                'statut' => 'terminee',
                'date_effective' => now(),
                'heure_effective' => now(),
                'termine_par' => auth()->id()
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison terminée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );

            Log::info('Statut livraison mis à jour:', ['livraison_id' => $livraison->id, 'nouveau_statut' => 'terminee']);

            // Mettre à jour le statut de tous les articles en "livre"
            foreach ($livraison->articles as $articleLigne) {
                $articleLigne->update(['statut' => 'livre']);
                
                Log::info('Article marqué comme livré:', [
                    'article_id' => $articleLigne->article_id,
                    'quantite' => $articleLigne->quantite
                ]);
            }

            // Mettre à jour le statut du bordereau en "livre"
            $livraison->load('bordereau.bonCommande');
            $livraison->bordereau->update(['statut' => 'livre']);
            
            Log::info('Statut du bordereau mis à jour:', [
                'bordereau_id' => $livraison->bordereau->id,
                'numero' => $livraison->bordereau->numero_bordereau,
                'nouveau_statut' => 'livre'
            ]);

            // Mettre à jour le statut du bon de commande associé en "valide"
            if ($livraison->bordereau->bon_commande_id && $livraison->bordereau->bonCommande) {
                $bonCommande = $livraison->bordereau->bonCommande;
                // Ne mettre à jour que si le BC n'est pas déjà validé ou annulé
                if (!in_array($bonCommande->statut, ['valide', 'validee', 'annule', 'annulee'])) {
                    $bonCommande->update(['statut' => 'valide']);
                    Log::info('Statut du bon de commande mis à jour en "valide" après livraison terminée', [
                        'bon_commande_id' => $bonCommande->id,
                        'code_bon_commande' => $bonCommande->code_bon_commande,
                        'bordereau_id' => $livraison->bordereau->id,
                        'livraison_id' => $livraison->id
                    ]);
                }
            }

            DB::commit();
            Log::info('Livraison terminée avec succès:', ['livraison_id' => $livraison->id]);
            
            return response()->json([
                'message' => 'Livraison terminée avec succès',
                'livraison' => $livraison->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur finalisation livraison: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Erreur lors de la finalisation de la livraison: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Annuler une livraison
     * Si la livraison était en cours, restaure le stock
     */
    public function annuler(Request $request, Livraison $livraison): JsonResponse
    {
        try {
            Log::info('Annulation livraison:', ['livraison_id' => $livraison->id, 'statut_actuel' => $livraison->statut]);

            // Vérifier que la livraison peut être annulée
            if ($livraison->statut === 'terminee') {
                return response()->json(['error' => 'Une livraison terminée ne peut pas être annulée'], 400);
            }

            if ($livraison->statut === 'annulee') {
                return response()->json(['error' => 'Cette livraison est déjà annulée'], 400);
            }

            // Validation du motif
            $request->validate([
                'motif' => 'required|string|max:500'
            ]);

            DB::beginTransaction();

            // Sauvegarder le statut actuel pour le message
            $statutAvantAnnulation = $livraison->statut;

            // Si la livraison était en cours, restaurer le stock
            // SAUF si le bordereau est lié à une facture vente directe (stock déjà déduit à la validation de la facture)
            if ($livraison->statut === 'en_cours') {
                $livraison->load('bordereau.agence', 'bordereau.articles');
                
                if ($livraison->bordereau->facture_vente_direct_id) {
                    Log::info('Livraison issue d\'une facture vente directe : pas de restauration du stock', [
                        'livraison_id' => $livraison->id,
                        'bordereau_id' => $livraison->bordereau->id,
                        'facture_vente_direct_id' => $livraison->bordereau->facture_vente_direct_id
                    ]);
                } else {
                    Log::info('Restauration du stock pour livraison annulée');
                    
                    foreach ($livraison->articles as $articleLigne) {
                    // Utiliser type_unite depuis LigneLivraison si disponible, sinon depuis le bordereau
                    $typeUnite = $articleLigne->type_unite ?? null;
                    if (!$typeUnite) {
                        // Trouver la ligne correspondante dans le bordereau pour obtenir le type_unite
                        $ligneBordereau = $livraison->bordereau->articles->firstWhere('article_id', $articleLigne->article_id);
                        $typeUnite = $ligneBordereau ? ($ligneBordereau->type_unite ?? 'pack') : 'pack';
                    }
                    
                    // Charger l'article pour obtenir le conditionnement
                    $article = DB::table('articles')->find($articleLigne->article_id);
                    
                    // Calculer la quantité en pièces unitaires en fonction du type_unite
                    $quantiteEnPieces = $articleLigne->quantite;
                    
                    // Si c'est un pack, multiplier par le conditionnement
                    if ($typeUnite === 'pack' && $article && $article->conditionnement) {
                        // Parser le conditionnement (ex: P24, P12, etc.)
                        if (preg_match('/P(\d+)/i', $article->conditionnement, $matches)) {
                            $piecesParPack = (int)$matches[1];
                            $quantiteEnPieces = $articleLigne->quantite * $piecesParPack;
                            
                            Log::info('Conversion quantité en pièces pour restauration (pack):', [
                                'article_id' => $articleLigne->article_id,
                                'conditionnement' => $article->conditionnement,
                                'quantite_packs' => $articleLigne->quantite,
                                'pieces_par_pack' => $piecesParPack,
                                'quantite_pieces' => $quantiteEnPieces,
                                'type_unite' => $typeUnite
                            ]);
                        }
                    } else {
                        // C'est déjà en pièces, pas de conversion nécessaire
                        Log::info('Quantité déjà en pièces pour restauration:', [
                            'article_id' => $articleLigne->article_id,
                            'quantite_pieces' => $quantiteEnPieces,
                            'type_unite' => $typeUnite
                        ]);
                    }
                    
                    // Restaurer le stock (en pièces)
                    $stock = DB::table('stocks_par_agence')
                        ->where('article_id', $articleLigne->article_id)
                        ->where('entrepot_id', $livraison->bordereau->agence_id)
                        ->first();

                    if ($stock) {
                        $nouveauStock = $stock->stock_actuel + $quantiteEnPieces;
                        
                        DB::table('stocks_par_agence')
                            ->where('article_id', $articleLigne->article_id)
                            ->where('entrepot_id', $livraison->bordereau->agence_id)
                            ->update([
                                'stock_actuel' => $nouveauStock,
                                'updated_at' => now()
                            ]);

                        Log::info('Stock restauré:', [
                            'article_id' => $articleLigne->article_id,
                            'ancien_stock' => $stock->stock_actuel,
                            'quantite_restauree_pieces' => $quantiteEnPieces,
                            'nouveau_stock' => $nouveauStock
                        ]);
                    }

                    // Créer un mouvement de stock d'annulation (entrée en pièces)
                    DB::table('mouvements_stock')->insert([
                        'article_id' => $articleLigne->article_id,
                        'agence_id' => $livraison->bordereau->agence_id,
                        'type' => 'entrée',  // Avec accent
                        'quantite' => $quantiteEnPieces,  // En pièces
                        'date' => now(),
                        'numero' => 'ANN-' . $livraison->code_livraison,
                        'prix_unitaire' => 0,
                        'montant_total_ht' => 0,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    Log::info('Mouvement d\'annulation créé:', [
                        'article_id' => $articleLigne->article_id,
                        'quantite_packs' => $articleLigne->quantite,
                        'quantite_pieces' => $quantiteEnPieces,
                        'numero' => 'ANN-' . $livraison->code_livraison
                    ]);
                    }
                }
            }

            // Mettre à jour le statut de la livraison
            $livraison->update([
                'statut' => 'annulee',
                'motif_annulation' => $request->motif,
                'annule_par' => auth()->id(),
                'date_annulation' => now()
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison annulée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );

            // Remettre le bordereau à "valide"
            $livraison->load('bordereau');
            $livraison->bordereau->update(['statut' => 'valide']);
            
            Log::info('Bordereau remis à "valide":', [
                'bordereau_id' => $livraison->bordereau->id,
                'numero' => $livraison->bordereau->numero_bordereau
            ]);

            DB::commit();
            Log::info('Livraison annulée avec succès:', ['livraison_id' => $livraison->id]);
            
            return response()->json([
                'message' => 'Livraison annulée avec succès' . ($statutAvantAnnulation === 'en_cours' ? '. Le stock a été restauré.' : ''),
                'livraison' => $livraison->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur annulation livraison: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Erreur lors de l\'annulation de la livraison: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Générer un code de livraison unique
     */
    private function genererCodeLivraison(): string
    {
        $annee = date('Y');
        $derniereLivraison = Livraison::where('code_livraison', 'like', "LIV-{$annee}-%")
            ->orderBy('code_livraison', 'desc')
            ->first();

        if ($derniereLivraison) {
            $dernierNumero = (int) substr($derniereLivraison->code_livraison, -4);
            $nouveauNumero = $dernierNumero + 1;
        } else {
            $nouveauNumero = 1;
        }

        return sprintf("LIV-%s-%04d", $annee, $nouveauNumero);
    }

    /**
     * Obtenir les statistiques
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            Log::info('Calcul des statistiques de livraison', ['request_params' => $request->all()]);
            
            // Appliquer les filtres d'agence comme dans la méthode index
            $query = Livraison::query();
            
            // Filtre par agence via la relation bordereau
            $user = auth()->user();
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            
            if ($user && !$user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    $query->whereHas('bordereau', function ($bordereauQuery) use ($agenceId) {
                        $bordereauQuery->where('agence_id', $agenceId);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            } else {
                // Pour les super admins/superviseurs, exclure les bordereaux des agences en construction
                if (!empty($validAgencyIds)) {
                    $query->whereHas('bordereau', function ($bordereauQuery) use ($validAgencyIds) {
                        $bordereauQuery->whereIn('agence_id', $validAgencyIds);
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
            
            $stats = [
                'total_livraisons' => (clone $query)->count(),
                'livraisons_en_preparation' => (clone $query)->where('statut', 'en_preparation')->count(),
                'livraisons_en_cours' => (clone $query)->where('statut', 'en_cours')->count(),
                'livraisons_terminees' => (clone $query)->where('statut', 'terminee')->count(),
                'livraisons_annulees' => (clone $query)->where('statut', 'annulee')->count()
            ];

            Log::info('Statistiques calculées avec succès', $stats);
            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques de livraison', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json(['error' => 'Erreur lors du calcul des statistiques: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Générer le PDF d'une livraison
     */
    public function pdf(Livraison $livraison)
    {
        try {
            // Vérifier l'authentification
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Charger toutes les relations nécessaires
            $livraison->load([
                'client',
                'bordereau.agence',
                'bordereau',
                'transporteur',
                'articles.article'
            ]);

            // Créer le log pour avoir un code document unique
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export PDF bon de livraison ({$livraison->code_livraison})",
                properties: [
                    'livraison_id' => $livraison->id,
                    'code_livraison' => $livraison->code_livraison,
                    'exported_at' => now()->toISOString()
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
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.livraison', [
                'livraison' => $livraison,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument
            ]);

            // Définir les options du PDF
            $pdf->setPaper('a4', 'portrait');

            // Nom du fichier avec code document
            $filename = 'bon_livraison_' . $codeDocument . '.pdf';

            // Télécharger le PDF
            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur génération PDF livraison: ' . $e->getMessage(), [
                'livraison_id' => $livraison->id ?? 'unknown',
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Erreur lors de la génération du PDF: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Générer le PDF de la liste des livraisons filtrées
     */
    public function pdfListe(Request $request)
    {
        try {
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = Livraison::with(['client', 'bordereau', 'transporteur'])
                ->orderBy('created_at', 'desc');

            // Appliquer les filtres
            if ($request->filled('recherche')) {
                $query->where(function ($q) use ($request) {
                    $q->where('code_livraison', 'like', '%' . $request->recherche . '%')
                        ->orWhereHas('client', function ($clientQuery) use ($request) {
                            $clientQuery->where('nom', 'like', '%' . $request->recherche . '%');
                        });
                });
            }

            if ($request->filled('statut') && $request->statut !== '') {
                $query->where('statut', $request->statut);
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_livraison', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_livraison', '<=', $request->date_fin);
            }

            $livraisons = $query->get();

            $statistiques = [
                'total' => $livraisons->count(),
                'en_preparation' => $livraisons->where('statut', 'en_preparation')->count(),
                'en_cours' => $livraisons->where('statut', 'en_cours')->count(),
                'terminee' => $livraisons->where('statut', 'terminee')->count(),
                'annulee' => $livraisons->where('statut', 'annulee')->count(),
            ];

            $note = $request->input('note');
            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-livraisons', [
                'livraisons' => $livraisons,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now()
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_livraisons_' . date('Y-m-d_His') . '.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste livraisons', [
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
     * Obtenir le commentaire d'impression d'une livraison
     */
    public function getCommentaireImpression($id)
    {
        try {
            $livraison = Livraison::findOrFail($id);
            
            return response()->json([
                'commentaire_impression' => $livraison->commentaire_impression
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du commentaire', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de la récupération du commentaire'
            ], 500);
        }
    }

    /**
     * Mettre à jour le commentaire d'impression d'une livraison
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $livraison = Livraison::findOrFail($id);
            
            $livraison->update([
                'commentaire_impression' => $request->commentaire_impression
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison modifiée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );
            
            return response()->json([
                'message' => 'Commentaire sauvegardé avec succès',
                'livraison' => $livraison
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du commentaire', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de la sauvegarde du commentaire'
            ], 500);
        }
    }
}
