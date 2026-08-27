<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EntreeStock;
use App\Models\LigneEntreeStock;
use App\Models\Article;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EntreeStockController extends Controller
{
    public function index(Request $request)
    {
        $query = EntreeStock::with([
            'lignes.article.categorie',
            'lignes.entrepot',
            'entrepot',
            'valideur',
            'createurUtilisateur:id,name',
            'modificateurUtilisateur:id,name',
            'suppresseurUtilisateur:id,name'
        ])
        ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

        // Filtres optionnels
        if ($request->has('statut') && $request->statut) {
            $query->where('statut', $request->statut);
        }

        // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par entrepot
        $user = Auth::user();
        if ($user && $user->canViewAllAgencies() && $request->has('entrepot_id') && $request->entrepot_id) {
            // Vérifier que l'entrepot n'est pas en construction (si l'option n'est pas activée)
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (in_array($request->entrepot_id, $validAgencyIds)) {
                $query->where('entrepot_id', $request->entrepot_id);
            }
        }
        
        // Exclure les entrepôts en construction dans tous les cas
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        if (!empty($validAgencyIds)) {
            $query->whereIn('entrepot_id', $validAgencyIds);
        } else {
            // Si aucune agence valide, ne rien retourner
            $query->whereRaw('1 = 0');
        }

        if ($request->has('date_debut') && $request->date_debut) {
            $query->whereDate('date_entree', '>=', $request->date_debut);
        }

        if ($request->has('date_fin') && $request->date_fin) {
            $query->whereDate('date_entree', '<=', $request->date_fin);
        }

        // Tri
        $sortBy = $request->get('sort_by', 'date_entree');
        $sortDirection = $request->get('sort_direction', 'desc');
        
        // Mapping des champs de tri
        $sortMapping = [
            'numero' => 'numero',
            'motif' => 'motif',
            'statut' => 'statut',
            'date_entree' => 'date_entree',
            // Pour quantite et prix, on triera par date_entree par défaut car ce sont des données agrégées
        ];
        
        $sortField = $sortMapping[$sortBy] ?? 'date_entree';
        $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');

        // Retourner toutes les entrées (pas de pagination pour le composant Vue)
        $entrees = $query->get();

        // Mapper les données pour inclure explicitement createur_utilisateur
        $entrees = $entrees->map(function ($entree) {
            return [
                ...$entree->toArray(),
                'createur_utilisateur' => $entree->createurUtilisateur ? [
                    'id' => $entree->createurUtilisateur->id,
                    'name' => $entree->createurUtilisateur->name,
                ] : null,
                'valideur' => $entree->valideur ? [
                    'id' => $entree->valideur->id,
                    'name' => $entree->valideur->name,
                ] : null,
            ];
        });

        return response()->json($entrees);
    }

    public function store(Request $request)
    {
        // Créer une instance temporaire pour obtenir les règles de validation
        $entree = new EntreeStock();
        $entree->motif = $request->motif;

        // Validation de base
        $baseRules = [
            'numero' => 'required|string|unique:entrees_stock,numero,' . $entree->id,
            'date_entree' => 'required|date',
            'motif' => 'required|string|in:Achat Fournisseur,Retour Client,Approvisionnement,Transfert Interne,Autre,Correction d\'Inventaire',
            'document_source' => 'nullable|string',
            'commentaire' => 'nullable|string',
            'entrepot_id' => 'required|integer|exists:agences,id',
            'lignes' => 'required|array|min:1',
            'lignes.*.article_id' => 'required|exists:articles,id',
            'lignes.*.quantite' => 'required|numeric|min:0',
            'lignes.*.unite' => 'required|string',
            'lignes.*.prix_achat' => 'nullable|numeric|min:0',
            'lignes.*.date_peremption' => 'nullable|date',
            'lignes.*.entrepot_id' => 'nullable|integer|exists:agences,id',
            'lignes.*.production_id' => 'nullable|integer|exists:productions,id',
            // Champs spécifiques au motif
            'fournisseur' => 'nullable|string|max:255',
            'numero_facture_fournisseur' => 'nullable|string|max:255',
            'date_facture_fournisseur' => 'nullable|date',
            'conditions_paiement' => 'nullable|string|in:comptant,30_jours,60_jours,90_jours,autre',
            // Nouveaux champs pour les nouveaux motifs
            'type_approvisionnement' => 'nullable|string|in:agence,depot_principal',
            'agence_origine' => 'nullable|integer|exists:agences,id',
            'agence_destination' => 'nullable|integer|exists:agences,id',
            'responsable_approvisionnement' => 'nullable|string|max:255',
            'agence_source' => 'nullable|integer|exists:agences,id',
            'responsable_transfert' => 'nullable|string|max:255',
            'date_transfert' => 'nullable|date',
            'numero_facture' => 'nullable|string|max:255',
            'date_facture' => 'nullable|date',
            'quantite_retournee' => 'nullable|numeric|min:0',
            'prix_unitaire_retour' => 'nullable|numeric|min:0',
            'motif_retour' => 'nullable|string|max:255',
            'detail_motif' => 'nullable|string|max:255',
            'type_entree' => 'nullable|string|max:255',
            'source_autre' => 'nullable|string|max:255',
        ];

        $data = $request->validate($baseRules);

        // Créer l'entrée avec le statut "en_attente" par défaut
        $data['statut'] = 'en_attente';


        // Filtrer les données pour ne garder que les champs fillables
        $fillableFields = (new EntreeStock())->getFillable();
        $entreeData = array_intersect_key($data, array_flip($fillableFields));

        // S'assurer que entrepot_id est toujours présent
        if (!isset($entreeData['entrepot_id']) && isset($data['entrepot_id'])) {
            $entreeData['entrepot_id'] = $data['entrepot_id'];
        }

        // Solution de contournement : forcer entrepot_id si présent dans les données originales
        if (isset($data['entrepot_id'])) {
            $entreeData['entrepot_id'] = $data['entrepot_id'];
        }

        // Vérifier que entrepot_id n'est pas null ou vide
        if (empty($entreeData['entrepot_id'])) {
            return response()->json([
                'error' => 'Entrepot ID est requis et ne peut pas être vide'
            ], 422);
        }

        // Remplir le champ cree_par avec l'utilisateur connecté
        $entreeData['cree_par'] = Auth::id();

        $entree = EntreeStock::create($entreeData);

        // Validation supplémentaire des champs spécifiques au motif
        $validationErrors = $entree->validateMotifSpecificFields();
        if (!empty($validationErrors)) {
            $entree->delete(); // Supprimer l'entrée créée
            return response()->json([
                'error' => 'Erreurs de validation',
                'details' => $validationErrors
            ], 422);
        }

        // Optimisation N+1 : Charger tous les articles nécessaires en une seule requête
        $articleIds = array_column($data['lignes'], 'article_id');
        $articles = Article::whereIn('id', $articleIds)->pluck('categorie_id', 'id');

        foreach ($data['lignes'] as $ligne) {
            // Récupérer la catégorie depuis l'article (depuis le cache)
            $ligne['categorie_id'] = $articles[$ligne['article_id']] ?? null;
            $ligne['montant_total_ht'] = $ligne['quantite'] * ($ligne['prix_achat'] ?? 0);
            $ligne['entree_stock_id'] = $entree->id;

            // S'assurer que chaque ligne a son propre entrepot_id pour la répartition
            if (!isset($ligne['entrepot_id'])) {
                // Si pas d'entrepot_id dans la ligne, utiliser celui de l'entrée
                $ligne['entrepot_id'] = $entree->entrepot_id;
            }

            // Filtrer les données pour ne garder que les champs fillables
            $ligneData = array_intersect_key($ligne, array_flip((new LigneEntreeStock())->getFillable()));
            LigneEntreeStock::create($ligneData);

            // NE PAS mettre à jour le stock automatiquement - attendre la validation
        }

        return $entree->load(['lignes.article.categorie', 'lignes.entrepot', 'entrepot']);
    }

    public function update(Request $request, EntreeStock $entree_stock)
    {
        // Empêcher la modification si déjà validée ou rejetée
        if (!$entree_stock->estEnAttente()) {
            return response()->json([
                'error' => 'Impossible de modifier une entrée déjà validée ou rejetée'
            ], 400);
        }

        // Mettre à jour le motif pour obtenir les bonnes règles de validation
        $entree_stock->motif = $request->motif;

        // Validation de base
        $baseRules = [
            'numero' => 'required|string|unique:entrees_stock,numero,' . $entree_stock->id,
            'date_entree' => 'required|date',
            'motif' => 'required|string|in:Achat Fournisseur,Retour Client,Approvisionnement,Transfert Interne,Autre,Correction d\'Inventaire',
            'document_source' => 'nullable|string',
            'commentaire' => 'nullable|string',
            'lignes' => 'required|array|min:1',
            'lignes.*.article_id' => 'required|exists:articles,id',
            'lignes.*.quantite' => 'required|numeric|min:0',
            'lignes.*.unite' => 'required|string',
            'lignes.*.prix_achat' => 'nullable|numeric|min:0',
            'lignes.*.date_peremption' => 'nullable|date',
            'lignes.*.production_id' => 'nullable|integer|exists:productions,id',
            // Nouveaux champs pour les nouveaux motifs
            'type_approvisionnement' => 'nullable|string|in:agence,depot_principal',
            'agence_origine' => 'nullable|integer|exists:agences,id',
            'agence_destination' => 'nullable|integer|exists:agences,id',
            'responsable_approvisionnement' => 'nullable|string|max:255',
            'agence_source' => 'nullable|integer|exists:agences,id',
            'responsable_transfert' => 'nullable|string|max:255',
            'date_transfert' => 'nullable|date',
            'numero_facture' => 'nullable|string|max:255',
            'date_facture' => 'nullable|date',
            'quantite_retournee' => 'nullable|numeric|min:0',
            'prix_unitaire_retour' => 'nullable|numeric|min:0',
            'motif_retour' => 'nullable|string|max:255',
            'detail_motif' => 'nullable|string|max:255',
            'type_entree' => 'nullable|string|max:255',
            'source_autre' => 'nullable|string|max:255',
        ];

        // Ajouter la validation d'entrepot_id seulement si pas de répartition par agences
        if ($request->type_destination !== 'agences') {
            $baseRules['entrepot_id'] = 'required|integer|exists:agences,id';
        }

        $data = $request->validate($baseRules);

        // Filtrer les données pour ne garder que les champs fillables
        $fillableFields = $entree_stock->getFillable();
        $entreeData = array_intersect_key($data, array_flip($fillableFields));

        // S'assurer que entrepot_id est toujours présent
        if (!isset($entreeData['entrepot_id']) && isset($data['entrepot_id'])) {
            $entreeData['entrepot_id'] = $data['entrepot_id'];
        }

        // Remplir le champ modifie_par avec l'utilisateur connecté
        $entreeData['modifie_par'] = Auth::id();

        $entree_stock->update($entreeData);

        // Validation supplémentaire des champs spécifiques au motif
        $validationErrors = $entree_stock->validateMotifSpecificFields();
        if (!empty($validationErrors)) {
            return response()->json([
                'error' => 'Erreurs de validation',
                'details' => $validationErrors
            ], 422);
        }

        // Supprimer et recréer les lignes
        $entree_stock->lignes()->delete();

        // Optimisation N+1 : Charger tous les articles nécessaires en une seule requête
        $articleIds = array_column($data['lignes'], 'article_id');
        $articles = Article::whereIn('id', $articleIds)->pluck('categorie_id', 'id');

        foreach ($data['lignes'] as $ligne) {
            // Récupérer la catégorie depuis l'article (depuis le cache)
            $ligne['categorie_id'] = $articles[$ligne['article_id']] ?? null;
            $ligne['montant_total_ht'] = $ligne['quantite'] * ($ligne['prix_achat'] ?? 0);
            $ligne['entree_stock_id'] = $entree_stock->id;

            // Filtrer les données pour ne garder que les champs fillables
            $ligneData = array_intersect_key($ligne, array_flip((new LigneEntreeStock())->getFillable()));
            LigneEntreeStock::create($ligneData);
        }

        return $entree_stock->load(['lignes.article.categorie', 'lignes.entrepot', 'entrepot']);
    }

    public function destroy(EntreeStock $entree_stock)
    {
        // Empêcher la suppression si déjà validée
        if ($entree_stock->estValidee()) {
            return response()->json([
                'error' => 'Impossible de supprimer une entrée déjà validée'
            ], 400);
        }

        // Remplir les champs d'audit et changer le statut avant la suppression
        $entree_stock->supprime_par = Auth::id();
        $entree_stock->supprime_le = now();
        $entree_stock->statut = 'supprimee';
        $entree_stock->save();

        // Supprimer manuellement les lignes associées
        $entree_stock->lignes()->delete();

        // Puis supprimer l'entrée (soft delete)
        $entree_stock->delete();

        return response()->noContent();
    }

    /**
     * Valider une entrée en stock
     */
    public function valider(EntreeStock $entree_stock): JsonResponse
    {
        if (!$entree_stock->peutEtreValidee()) {
            return response()->json([
                'error' => 'Cette entrée ne peut pas être validée'
            ], 400);
        }

        try {
            $entree_stock->valider();

            return response()->json([
                'message' => 'Entrée en stock validée avec succès',
                'entree' => $entree_stock->load(['lignes.article.categorie', 'entrepot', 'valideur'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la validation: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rejeter une entrée en stock
     */
    public function rejeter(Request $request, EntreeStock $entree_stock): JsonResponse
    {
        if (!$entree_stock->peutEtreRejetee()) {
            return response()->json([
                'error' => 'Cette entrée ne peut pas être rejetée'
            ], 400);
        }

        $request->validate([
            'motif_rejet' => 'required|string|max:500'
        ]);

        try {
            $entree_stock->rejeter($request->motif_rejet);

            return response()->json([
                'message' => 'Entrée en stock rejetée',
                'entree' => $entree_stock->load(['lignes.article.categorie', 'entrepot', 'valideur'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors du rejet: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir les entrées en attente
     */
    public function enAttente(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        
        $entrees = EntreeStock::enAttente()
            ->with([
                'lignes.article.categorie',
                'entrepot',
                'createurUtilisateur:id,name',
                'modificateurUtilisateur:id,name'
            ])
            ->orderByDesc('date_entree')
            ->paginate($perPage);

        return response()->json($entrees);
    }

    /**
     * Obtenir les entrées validées
     */
    public function validees(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        
        $entrees = EntreeStock::validees()
            ->with([
                'lignes.article.categorie',
                'entrepot',
                'valideur',
                'createurUtilisateur:id,name',
                'modificateurUtilisateur:id,name'
            ])
            ->orderByDesc('date_validation')
            ->paginate($perPage);

        return response()->json($entrees);
    }

    /**
     * Obtenir les entrées rejetées
     */
    public function rejetees(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        
        $entrees = EntreeStock::rejetees()
            ->with([
                'lignes.article.categorie',
                'entrepot',
                'valideur',
                'createurUtilisateur:id,name',
                'modificateurUtilisateur:id,name'
            ])
            ->orderByDesc('date_validation')
            ->paginate($perPage);

        return response()->json($entrees);
    }

    /**
     * Obtenir les options des champs spécifiques au motif
     */
    public function getMotifOptions(): JsonResponse
    {
        $entree = new EntreeStock();

        $options = [
            'motifs' => [
                'Achat Fournisseur' => 'Achat Fournisseur',
                'Retour Client' => 'Retour Client',
                'Approvisionnement' => 'Approvisionnement',
                'Correction d\'Inventaire' => 'Correction d\'Inventaire'
            ],
            'field_options' => [
                'Achat Fournisseur' => [
                    'conditions_paiement' => [
                        'comptant' => 'Comptant',
                        '30_jours' => '30 jours',
                        '60_jours' => '60 jours',
                        '90_jours' => '90 jours',
                        'autre' => 'Autre'
                    ]
                ],
                'Retour Client' => [
                    'motif_retour' => [
                        'defaut_produit' => 'Défaut produit',
                        'erreur_commande' => 'Erreur de commande',
                        'non_conforme' => 'Produit non conforme',
                        'expire' => 'Produit expiré',
                        'autre' => 'Autre'
                    ],
                    'etat_produit' => [
                        'bon_etat' => 'Bon état',
                        'legerement_endommage' => 'Légèrement endommagé',
                        'tres_endommage' => 'Très endommagé',
                        'inutilisable' => 'Inutilisable'
                    ],
                    'remise_stock_possible' => [
                        'oui' => 'Oui',
                        'non' => 'Non',
                        'partielle' => 'Partielle'
                    ]
                ],
                'Correction d\'Inventaire' => [
                    'type_correction' => [
                        'ajustement_positif' => 'Ajustement positif',
                        'ajustement_negatif' => 'Ajustement négatif',
                        'correction_erreur' => 'Correction d\'erreur',
                        'inventaire_physique' => 'Inventaire physique'
                    ]
                ]
            ],
            'field_labels' => [
                'Achat Fournisseur' => [
                    'fournisseur' => 'Fournisseur',
                    'numero_facture_fournisseur' => 'N° Facture fournisseur',
                    'date_facture_fournisseur' => 'Date facture fournisseur',
                    'conditions_paiement' => 'Conditions de paiement'
                ],
                'Retour Client' => [
                    'client' => 'Client',
                    'numero_facture_client' => 'N° Facture client',
                    'date_facture_client' => 'Date facture client',
                    'motif_retour' => 'Motif du retour',
                    'etat_produit' => 'État du produit',
                    'remise_stock_possible' => 'Remise en stock possible'
                ],
                'Correction d\'Inventaire' => [
                    'type_correction' => 'Type de correction',
                    'stock_theorique' => 'Stock théorique',
                    'stock_physique' => 'Stock physique',
                    'responsable_inventaire' => 'Responsable inventaire',
                    'date_inventaire' => 'Date inventaire'
                ]
            ]
        ];

        return response()->json($options);
    }

    /**
     * Obtenir les productions disponibles pour l'approvisionnement
     */
    public function getProductionsApprovisionnement(): JsonResponse
    {
        try {
            // Récupérer les productions terminées et validées avec stock disponible
            $productions = \App\Models\Production::with(['article.categorie'])
                ->where('statut', 'termine')
                ->where('valide', true)
                ->where('stock_actuel', '>', 0)
                ->orderBy('date_production', 'desc')
                ->get()
                ->map(function ($production) {
                    return [
                        'id' => $production->id,
                        'numero' => $production->numero,
                        'article' => [
                            'id' => $production->article->id,
                            'nom' => $production->article->nom,
                            'code' => $production->article->code,
                            'unite' => $production->article->unite,
                            'categorie' => $production->article->categorie
                        ],
                        'quantite_produite' => $production->quantite_produite,
                        'quantite_conforme' => $production->quantite_conforme,
                        'quantite_defectueuse' => $production->quantite_defectueuse,
                        'quantite_disponible' => $production->stock_actuel, // Utiliser stock_actuel pour la disponibilité
                        'date_production' => $production->date_production,
                        'cout_unitaire' => $production->cout_unitaire,
                        'entrepot_id' => $production->entrepot_id,
                        'emplacement' => $production->emplacement
                    ];
                });

            return response()->json($productions);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des productions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Déduire la quantité d'une production lors de l'approvisionnement
     */
    public function deduireQuantiteProduction(Request $request): JsonResponse
    {
        $request->validate([
            'production_id' => 'required|exists:productions,id',
            'quantite_a_deduire' => 'required|numeric|min:0.001'
        ]);

        try {
            $production = \App\Models\Production::findOrFail($request->production_id);

            // Vérifier que la quantité disponible est suffisante
            if ($production->stock_actuel < $request->quantite_a_deduire) {
                return response()->json([
                    'error' => 'Quantité insuffisante. Disponible: ' . $production->stock_actuel
                ], 422);
            }

            // Déduire la quantité
            $nouvelleQuantite = $production->stock_actuel - $request->quantite_a_deduire;
            $production->update([
                'stock_actuel' => $nouvelleQuantite
            ]);

            return response()->json([
                'message' => 'Quantité déduite avec succès',
                'nouvelle_quantite' => $nouvelleQuantite
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la déduction: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Générer un numéro unique pour une entrée en stock
     * Format: Type document(2) + ID ville(2) + ID agence(2) + Année(2) + Mois(2) + Jour(2) + Minute(2) + Seconde(2) = 18 caractères
     */
    public function genererNumero(Request $request): JsonResponse
    {
        try {
            $aujourdhui = now();

            // Récupérer les informations de l'utilisateur connecté
            $user = auth()->user();
            if (!$user) {
                return response()->json(['error' => 'Utilisateur non connecté'], 401);
            }

            // Récupérer la première agence disponible (approche simplifiée)
            $agence = \App\Models\Agence::first();
            if (!$agence) {
                return response()->json(['error' => 'Aucune agence trouvée'], 400);
            }

            // Récupérer la première ville disponible (approche simplifiée)
            $ville = \App\Models\Ville::first();
            if (!$ville) {
                return response()->json(['error' => 'Aucune ville trouvée'], 400);
            }

            // Type de document (BE par défaut pour Achat Fournisseur)
            $typeDocument = $request->input('type_document', 'BE');
            $typeDocument = str_pad(substr($typeDocument, 0, 2), 2, '0', STR_PAD_LEFT);

            // ID ville (2 caractères)
            $idVille = str_pad(substr($ville->id, -2), 2, '0', STR_PAD_LEFT);

            // ID agence (2 caractères)
            $idAgence = str_pad(substr($agence->id, -2), 2, '0', STR_PAD_LEFT);

            // Année (2 derniers chiffres)
            $annee = $aujourdhui->format('y');

            // Mois, jour, minute, seconde
            $mois = $aujourdhui->format('m');
            $jour = $aujourdhui->format('d');
            $minute = $aujourdhui->format('i');
            $seconde = $aujourdhui->format('s');

            // Construire le numéro selon le nouveau format (18 caractères)
            // Type(2) + Ville(2) + Agence(2) + Année(2) + Mois(2) + Jour(2) + Minute(2) + Seconde(2) + Heure(2)
            $heure = $aujourdhui->format('H');
            $numero = $typeDocument . $idVille . $idAgence . $annee . $mois . $jour . $minute . $seconde . $heure;

            // Vérifier l'unicité du numéro
            $compteur = 1;
            $numeroOriginal = $numero;
            while (EntreeStock::where('numero', $numero)->exists()) {
                // Si le numéro existe, incrémenter les secondes
                $seconde = str_pad((intval($seconde) + $compteur) % 60, 2, '0', STR_PAD_LEFT);
                $numero = $typeDocument . $idVille . $idAgence . $annee . $mois . $jour . $minute . $seconde . $heure;
                $compteur++;

                // Éviter une boucle infinie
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
                    'seconde' => $seconde
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération du numéro: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exporter les entrées de stock en différents formats
     */
    public function export(Request $request, $format)
    {
        try {
            // Vérifier l'authentification
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = EntreeStock::with([
                'lignes.article.categorie',
                'lignes.entrepot',
                'entrepot',
                'valideur',
                'createurUtilisateur:id,name'
            ])
                ->where('statut', '!=', 'rejetee')
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

            // Appliquer les filtres
            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            // Filtre par entrepôt
            // Pour l'export, on permet le filtre par entrepôt même si l'utilisateur n'est pas superviseur
            // car c'est un filtre explicite demandé par l'utilisateur
            if ($request->has('entrepot_id') && $request->entrepot_id) {
                $user = Auth::user();
                // Si l'utilisateur peut voir toutes les agences, on applique le filtre directement
                if ($user && $user->canViewAllAgencies()) {
                    $query->where('entrepot_id', $request->entrepot_id);
                } else {
                    // Sinon, on vérifie que l'entrepôt demandé correspond à celui de l'utilisateur
                    // Le filtre automatique par agence est déjà appliqué via filterByAgency
                    // On ajoute juste une vérification supplémentaire pour sécurité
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

            // Filtre par date début
            if ($request->has('date_debut') && $request->date_debut) {
                $query->whereDate('date_entree', '>=', $request->date_debut);
            }

            // Filtre par date fin
            if ($request->has('date_fin') && $request->date_fin) {
                $query->whereDate('date_entree', '<=', $request->date_fin);
            }

            // Filtre par recherche (n° bon, motif)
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

            // Filtre par prix min/max (via les lignes)
            if ($request->has('prix_min') && $request->prix_min) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('prix_achat', '>=', $request->prix_min);
                });
            }
            if ($request->has('prix_max') && $request->prix_max) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('prix_achat', '<=', $request->prix_max);
                });
            }

            // Filtre par total min/max (via les lignes - montant_total_ht)
            if ($request->has('total_min') && $request->total_min) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('montant_total_ht', '>=', $request->total_min);
                });
            }
            if ($request->has('total_max') && $request->total_max) {
                $query->whereHas('lignes', function ($q) use ($request) {
                    $q->where('montant_total_ht', '<=', $request->total_max);
                });
            }

            // Tri
            $sortBy = $request->get('sort_by', 'date_entree');
            $sortDirection = $request->get('sort_direction', 'desc');
            
            // Mapping des champs de tri
            $sortMapping = [
                'numero' => 'numero',
                'motif' => 'motif',
                'statut' => 'statut',
                'date_entree' => 'date_entree',
            ];
            
            // Pour les champs calculés (quantite, prix), on triera après récupération
            $needsCollectionSort = in_array($sortBy, ['quantite', 'prix']);
            
            if ($needsCollectionSort) {
                // Trier par date_entree d'abord pour avoir un ordre cohérent
                $query->orderBy('date_entree', 'desc');
            } else {
                $sortField = $sortMapping[$sortBy] ?? 'date_entree';
                $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');
            }

            $entrees = $query->get();
            
            // Trier la collection pour les champs calculés
            if ($needsCollectionSort) {
                $entrees = $entrees->sort(function ($a, $b) use ($sortBy, $sortDirection) {
                    $aValue = 0;
                    $bValue = 0;
                    
                    if ($sortBy === 'quantite') {
                        // Prendre la quantité de la première ligne
                        $aValue = $a->lignes->first()->quantite ?? 0;
                        $bValue = $b->lignes->first()->quantite ?? 0;
                    } elseif ($sortBy === 'prix') {
                        // Prendre le prix de la première ligne
                        $aValue = $a->lignes->first()->prix_achat ?? 0;
                        $bValue = $b->lignes->first()->prix_achat ?? 0;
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
            'total' => $entrees->count(),
            'validees' => $entrees->where('statut', 'validee')->count(),
            'en_attente' => $entrees->where('statut', 'en_attente')->count(),
            'rejetees' => $entrees->where('statut', 'rejetee')->count(),
            'total_lignes' => $entrees->sum(function($entree) {
                return $entree->lignes ? $entree->lignes->count() : 0;
            }),
        ];

        if ($format === 'pdf') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des entrées de stock ($format)",
                properties: [
                    'format' => $format,
                    'total_entrees' => $entrees->count(),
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

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.entrees-stock', [
                'entrees' => $entrees,
                'stats' => $stats,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument
            ]);

            // Configuration du PDF - Orientation portrait pour plus de hauteur
            $pdf->setPaper('a4', 'portrait');

            $filename = 'entrees_stock_' . $codeDocument . '.pdf';
            return $pdf->download($filename);
        }

        if ($format === 'csv') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des entrées de stock ($format)",
                properties: [
                    'format' => $format,
                    'total_entrees' => $entrees->count(),
                    'exported_at' => now()->toISOString()
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;
            
            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'entrees_stock_' . $codeDocument . '.csv';

            $callback = function () use ($entrees, $codeDocument) {
                $file = fopen('php://output', 'w');

                // Mentions légales
                $mentionsLegales = [
                    "============================================",
                    "BOZA INVESTMENT",
                    "LISTE DES ENTRÉES DE STOCK",
                    "============================================",
                    "",
                    "CODE DU DOCUMENT : " . $codeDocument,
                    "",
                    "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré",
                    "Version 1.0 - (c) " . date('Y') . " Exceltax Safe X I",
                    "",
                    "Ce document est généré automatiquement par BOZA INVESTMENT",
                    "Toute reproduction ou modification non autorisée est interdite",
                    "============================================",
                    "",
                    "LISTE DES ENTRÉES DE STOCK",
                    ""
                ];

                foreach ($mentionsLegales as $ligne) {
                    fputcsv($file, [$ligne], ';');
                }

                // BOM UTF-8 pour Excel
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

                // En-têtes
                fputcsv($file, [
                    'N° Bon',
                    'Date',
                    'Motif',
                    'Article',
                    'Quantité',
                    'Prix Unitaire (FCFA)',
                    'Total (FCFA)',
                    'Entrepôt',
                    'Statut'
                ], ';');

                // Données
                foreach ($entrees as $entree) {
                    if ($entree->lignes && $entree->lignes->count() > 0) {
                        foreach ($entree->lignes as $ligne) {
                            fputcsv($file, [
                                $entree->numero,
                                $entree->date_entree ? $entree->date_entree->format('d/m/Y') : '',
                                $entree->motif,
                                $ligne->article->nom ?? '',
                                $ligne->quantite ?? 0,
                                number_format($ligne->prix_unitaire ?? 0, 0, ',', ' '),
                                number_format(($ligne->quantite ?? 0) * ($ligne->prix_unitaire ?? 0), 0, ',', ' '),
                                $ligne->entrepot->libelle ?? '',
                                $entree->statut
                            ], ';');
                        }
                    } else {
                        // Entrée sans lignes
                        fputcsv($file, [
                            $entree->numero,
                            $entree->date_entree ? $entree->date_entree->format('d/m/Y') : '',
                            $entree->motif,
                            'N/A',
                            0,
                            0,
                            0,
                            $entree->entrepot->libelle ?? '',
                            $entree->statut
                        ], ';');
                    }
                }

                fclose($file);
            };

            return response()->stream($callback, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=$filename",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);
        }

        if ($format === 'txt') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des entrées de stock ($format)",
                properties: [
                    'format' => $format,
                    'total_entrees' => $entrees->count(),
                    'exported_at' => now()->toISOString()
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;
            
            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'entrees_stock_' . $codeDocument . '.txt';

            $content = str_repeat('=', 80) . "\n";
            $content .= "BOZA INVESTMENT\n";
            $content .= "LISTE DES ENTRÉES DE STOCK\n";
            $content .= str_repeat('=', 80) . "\n\n";
            $content .= "CODE DU DOCUMENT : " . $codeDocument . "\n\n";
            $content .= "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré\n";
            $content .= "Version 1.0 - (c) " . date('Y') . " Exceltax Safe X I\n\n";
            $content .= "Ce document est généré automatiquement par BOZA INVESTMENT\n";
            $content .= "Toute reproduction ou modification non autorisée est interdite\n";
            $content .= str_repeat('=', 80) . "\n\n";
            $content .= "STATISTIQUES :\n";
            $content .= "Total entrées : " . $stats['total'] . "\n";
            $content .= "Validées : " . $stats['validees'] . "\n";
            $content .= "En attente : " . $stats['en_attente'] . "\n";
            $content .= "Rejetées : " . $stats['rejetees'] . "\n\n";
            $content .= str_repeat('=', 80) . "\n\n";

            foreach ($entrees as $index => $entree) {
                $content .= ($index + 1) . ". " . $entree->numero . "\n";
                $content .= str_repeat('-', 80) . "\n";
                $content .= "   Date            : " . ($entree->date_entree ? $entree->date_entree->format('d/m/Y') : 'N/A') . "\n";
                $content .= "   Motif           : " . ($entree->motif ?? 'N/A') . "\n";
                $content .= "   Entrepôt        : " . ($entree->entrepot->libelle ?? 'N/A') . "\n";
                $content .= "   Statut          : " . ($entree->statut ?? 'N/A') . "\n";
                
                if ($entree->lignes && $entree->lignes->count() > 0) {
                    $content .= "   Articles        :\n";
                    foreach ($entree->lignes as $ligne) {
                        $total = ($ligne->quantite ?? 0) * ($ligne->prix_unitaire ?? 0);
                        $content .= "     - " . ($ligne->article->nom ?? 'N/A') . " : " . ($ligne->quantite ?? 0) . " x " . number_format($ligne->prix_unitaire ?? 0, 0, ',', ' ') . " FCFA = " . number_format($total, 0, ',', ' ') . " FCFA\n";
                    }
                } else {
                    $content .= "   Articles        : Aucun\n";
                }
                
                $content .= "\n";
            }

            $content .= str_repeat('=', 80) . "\n";
            $content .= "                     Fin du rapport - BOZA INVESTMENT\n";
            $content .= "                     Logiciel : Exceltax Safe X I\n";
            $content .= str_repeat('=', 80) . "\n";

            return response($content, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=$filename",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);
        }

            return response()->json(['error' => 'Format invalide'], 400);
        } catch (\Exception $e) {
            \Log::error('Erreur export entrées de stock: ' . $e->getMessage(), [
                'format' => $format,
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de l\'export: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Générer le PDF d'une entrée de stock individuelle
     */
    public function pdf($id)
    {
        try {
            $entree = EntreeStock::with([
                'lignes.article.categorie',
                'lignes.entrepot',
                'entrepot',
                'valideur',
                'createurUtilisateur:id,name',
                'modificateurUtilisateur:id,name'
            ])->findOrFail($id);

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Afficher le numéro métier du bon dans l'en-tête du document.
            $codeDocument = $entree->numero;

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.entree-detail', [
                'entree' => $entree,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument
            ]);

            // Configuration du PDF
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            $filename = 'entree_' . $entree->numero . '_' . now()->format('Y-m-d') . '.pdf';

            return $pdf->download($filename);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::warning('Entrée de stock introuvable pour génération PDF', [
                'id' => $id,
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'error' => 'Entrée de stock introuvable',
                'message' => 'L\'entrée de stock demandée n\'existe pas ou a été supprimée.'
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la génération du PDF entrée de stock', [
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
