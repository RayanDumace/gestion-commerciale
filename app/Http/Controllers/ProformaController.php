<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneProforma;
use App\Models\LigneSortieStock;
use App\Models\ModePaiement;
use App\Models\ParametreFacturation;
use App\Models\Proforma;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\TauxRemise;
use App\Models\Vendeur;
use App\Services\ConditionnementResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class ProformaController extends Controller
{
    public function index()
    {
        return Inertia::render('viewsExSafe/SaisieProforma');
    }

    public function store(Request $request)
    {
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        try {
            // Log des données reçues pour debug
            Log::info('Données reçues pour facture manuelle', [
                'client_type' => $request->client_type,
                'client_id' => $request->client_id,
                'client_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id) ?? $request->client_uuid),
                'client_detail' => $request->client_detail,
                'client_detail_type' => gettype($request->client_detail),
                'all_data' => $request->all(),
            ]);

            DB::beginTransaction();

            // Validation des données
            $request->validate([
                'client_type' => 'required|in:client,comptoir',
                'client_id' => 'required_without:client_uuid|nullable|exists:clients,id',
                'client_uuid' => ('required_without:client_id|nullable|exists:clients,uuid' ?? \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_type === 'comptoir' ? null : $request->client_id)),
                'client_detail' => 'required_if:client_type,comptoir|nullable|string',
                'agence_id' => 'required',
                // Peut être un ID d'agence ou un nom de ville
                'commercial_id' => 'nullable|exists:commerciaux,id',

                'commercial_uuid' => 'nullable|exists:commerciaux,uuid',
                'acheteur' => 'nullable|string',
                'vendeur_id' => 'nullable|exists:vendeurs,id',

                'vendeur_uuid' => 'nullable|exists:vendeurs,uuid',
                'vendeur' => 'nullable|string',
                'detailParLigne' => 'boolean',
                'remise_global' => 'nullable|numeric|min:0|max:100',
                'escompte_global' => 'nullable|numeric|min:0|max:100',
                'tva_global' => 'nullable|numeric|min:0|max:100',
                'precompte_global' => 'nullable|numeric|min:0|max:100',
                'mode_paiement' => 'required',
                'acompte' => 'nullable|numeric|min:0',
                'articles' => 'required|array|min:1',
                'articles.*.nom' => 'required|string',
                'articles.*.quantite' => 'required|numeric|min:0.01',
                'articles.*.unite' => 'nullable|string',
                'articles.*.type_unite' => 'nullable|in:piece,pack',
                'articles.*.prix_pour' => 'nullable|in:piece,pack',
                'articles.*.prix_vente_ht' => 'required|numeric|min:0',
                'articles.*.remise' => 'nullable|numeric|min:0|max:100',
                'articles.*.taux_tva' => 'required|numeric|min:0',
                'reference_externe' => 'nullable|string',
                'remise_id' => 'nullable|exists:remises,id',

                'remise_uuid' => 'nullable|exists:remises,uuid',
                'motif_remise_id' => 'nullable|exists:motifs_remise,id',

                'motif_remise_uuid' => 'nullable|exists:motifs_remise,uuid',
                'remise_info.justification' => 'nullable|string|max:1000',
                'commentaire' => 'nullable|string|max:2000',
                'articles.*.multiplicateur' => 'nullable|numeric|min:0.001',
            ]);

            // Récupérer l'utilisateur connecté
            $user = auth()->user();
            $authenticatableId = $user->authenticatableIdentifier() ?? $user->getKey();
            $authenticatableType = $user->authenticatable_type ?? null;

            // Déterminer commercial_id et vendeur_id selon le type d'utilisateur
            $commercialId = null;
            $vendeurId = null;
            $nomVendeur = $user->name;

            if ($authenticatableType === 'App\\Models\\Commercial') {
                // Si c'est un commercial, assigner uniquement commercial_id
                $commercialId = $authenticatableId;
                $commercial = \App\Services\UuidForeignKeyResolver::findModel(Commercial::class, $authenticatableId);
                $nomVendeur = $commercial ? ($commercial->nom_complet ?? $commercial->nom ?? $user->name) : $user->name;
            } elseif ($authenticatableType === 'App\\Models\\Vendeur') {
                // Si c'est un vendeur, assigner uniquement vendeur_id
                $vendeurId = $authenticatableId;
                $vendeur = \App\Services\UuidForeignKeyResolver::findModel(Vendeur::class, $authenticatableId);
                $nomVendeur = $vendeur ? ($vendeur->prenom.' '.$vendeur->nom) : $user->name;
            } else {
                // Pour les autres types (caissier, etc.), laisser commercial_id à null
                // L'utilisateur pourra sélectionner un commercial depuis le frontend si nécessaire
                $commercialId = null;
                $nomVendeur = $user->name;
            }

            // Utiliser commercial_id du request si fourni par le frontend
            if ($request->filled('commercial_id') && $request->commercial_id) {
                $commercialId = $request->commercial_id;
            }

            // Gérer agence_id : si c'est une chaîne (ville), mettre à null, sinon vérifier si c'est un ID valide
            $agenceId = null;
            if ($request->agence_id && is_numeric($request->agence_id)) {
                $agenceId = $request->agence_id;
            }

            // Préparer les données du proforma
            $proformaData = [
                'reference_externe' => $request->reference_externe,
                // Le code_proforma sera généré automatiquement par le modèle
                'client_id' => $request->client_type === 'comptoir' ? null : $request->client_id,
                'client_detail' => $request->client_type === 'comptoir' ? $request->client_detail : null,
                'agence_id' => $agenceId,
                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                'commercial_id' => $commercialId,
                'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercialId),
                'acheteur' => $request->acheteur ?? 'Non spécifié',
                'vendeur_id' => $vendeurId,
                'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $vendeurId),
                // ID dans la table vendeurs, 'vendeur' => $nomVendeur,
                // Nom de l'utilisateur connecté
                'remise' => $request->remise_global ?? 0,
                'remise_id' => $request->remise_id ?: null,
                'remise_uuid' => $request->remise_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('remises', $request->remise_id ?: null),
                'motif_remise_id' => $request->motif_remise_id ?: null,
                'motif_remise_uuid' => $request->motif_remise_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('motifs_remise', $request->motif_remise_id ?: null),
                'justification_remise' => $request->input('remise_info.justification'),
                'escompte' => $request->escompte_global ?? 0,
                'tva' => $request->tva_global ?? 0,
                'precompte' => $request->precompte_global ?? 0,
                'acompte' => $request->acompte ?? 0,
                'mode_paiement' => $request->mode_paiement === 'APRES_VALIDATION' ? 'APRES VALIDATION' : $this->getModePaiementLibelle($request->mode_paiement),
                'date_proforma' => now(),
                'date_validite' => $this->calculerDateEcheance($request),
                'commentaire' => $request->commentaire,
                'statut' => 'en_attente', // Statut en_attente pour proforma
            ];

            // Ajouter created_by seulement si le champ existe dans la table
            if (Schema::hasColumn('proformas', 'created_by') && Auth::check()) {
                $proformaData['created_by'] = Auth::id(); // L'utilisateur connecté qui crée le document
            }

            Log::info('Données du proforma',
                $proformaData);

            $proforma = Proforma::create($proformaData);

            // Vérifier que created_by est bien enregistré
            $createdByColumn = \App\Services\UuidForeignKeyResolver::hasColumn('proformas',
                'created_by') ? 'created_by' : 'created_by_uuid';
            $createdByFromDb = DB::table('proformas')->where('id',
                $proforma->id)->value($createdByColumn);
            Log::info('Proforma créé avec succès',
                [
                    'id' => $proforma->id,
                    'code' => $proforma->code_proforma,
                    'created_by_in_data' => $proformaData['created_by'] ?? 'NOT SET',
                    'created_by_in_model' => $proforma->created_by,
                    'created_by_from_db' => $createdByFromDb,
                    'auth_id' => Auth::id(),
                    'has_column' => Schema::hasColumn('proformas', 'created_by'),
                ]);

            // Vérifier le mode de facturation (HT ou TTC)
            $facturationTTC = ParametreFacturation::isFacturationTTC();

            // Récupérer la TVA globale (elle est utilisée pour toutes les lignes)
            $tvaGlobal = $request->tva_global ?? 0;
            $precompteGlobal = $request->precompte_global ?? 0;

            // Créer les lignes de proforma
            Log::info('Début création des lignes de proforma',
                ['nombre_articles' => count($request->articles)]);
            foreach ($request->articles as $index => $articleData) {
                Log::info("Traitement article {$index}", ['nom' => $articleData['nom']]);

                // Trouver l'article par son identifiant, puis par son nom en dernier recours
                $article = $this->resoudreArticle($articleData);

                if ($article) {
                    Log::info('Article trouvé', ['id' => $article->id, 'nom' => $article->nom]);

                    // Calculer les totaux de la ligne selon le mode de facturation
                    $quantite = $articleData['quantite'];
                    $prixSaisi = $articleData['prix_vente_ht']; // Peut être HT ou TTC selon le paramètre
                    $remise = $articleData['remise'] ?? 0;

                    if ($facturationTTC) {
                        // Mode TTC : le prix saisi est TTC (inclut HT + TVA + Précompte)
                        $sousTotalTTC = $quantite * $prixSaisi;
                        $montantRemise = $sousTotalTTC * ($remise / 100);
                        $sousTotalTTCNet = $sousTotalTTC - $montantRemise;

                        // Calculer le HT à partir du TTC
                        // En mode TTC, le TTC inclut HT + TVA + Précompte
                        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
                        $tauxTVA = $tvaGlobal / 100; // Utiliser la TVA globale
                        $tauxPrecompte = $precompteGlobal / 100;
                        $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                        if ($tauxTotal > 1) {
                            $totalLigneHT = $sousTotalTTCNet / $tauxTotal;
                        } else {
                            $totalLigneHT = $sousTotalTTCNet;
                        }

                        $montantTVA = $totalLigneHT * $tauxTVA;
                        // En mode TTC, le total_ligne_ttc est le prix TTC saisi (déjà TTC complet)
                        $totalLigneTTC = $sousTotalTTCNet;
                        $prixVenteHT = $totalLigneHT / $quantite; // Prix unitaire HT calculé
                    } else {
                        // Mode HT : le prix saisi est HT (comportement actuel)
                        $sousTotal = $quantite * $prixSaisi;
                        $montantRemise = $sousTotal * ($remise / 100);
                        $totalLigneHT = $sousTotal - $montantRemise;
                        $montantTVA = $totalLigneHT * ($tvaGlobal / 100); // Utiliser la TVA globale
                        $totalLigneTTC = $totalLigneHT + $montantTVA;
                        $prixVenteHT = $prixSaisi; // Prix unitaire HT (saisi tel quel)
                    }

                    // Déterminer type_unite à partir de type_unite ou prix_pour, sinon 'piece' par défaut
                    $typeUnite = $articleData['type_unite'] ?? $articleData['prix_pour'] ?? 'piece';
                    $conditionnement = $this->normaliserConditionnementArticle($articleData, $article, $typeUnite);
                    $uniteLigne = filled($articleData['unite'] ?? null) ? $articleData['unite'] : $conditionnement['unite'];

                    $ligneProforma = $proforma->lignes()->create([
                        'article_id' => $article->id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),
                        'nom' => $article->nom,
                        'quantite' => $quantite,
                        'prix_vente_ht' => $prixVenteHT, // Toujours stocker le prix HT (calculé ou saisi)
                        'remise' => $remise,
                        'taux_tva' => $tvaGlobal, // Utiliser la TVA globale
                        'unite' => $uniteLigne,
                        'type_unite' => $typeUnite,
                        'multiplicateur' => $conditionnement['multiplicateur'],
                        'total_ligne_ht' => $totalLigneHT,
                        'total_ligne_ttc' => $totalLigneTTC,
                    ]);
                    Log::info('Ligne de proforma créée', ['id' => $ligneProforma->id]);
                } else {
                    Log::warning('Article non trouvé', ['nom' => $articleData['nom']]);
                    // Pour les proformas, on peut créer des lignes même si l'article n'existe pas
                    // car c'est juste un devis en attente de validation

                    // Calculer les totaux de la ligne selon le mode de facturation
                    $quantite = $articleData['quantite'];
                    $prixSaisi = $articleData['prix_vente_ht']; // Peut être HT ou TTC selon le paramètre
                    $remise = $articleData['remise'] ?? 0;

                    if ($facturationTTC) {
                        // Mode TTC : le prix saisi est TTC (inclut HT + TVA + Précompte)
                        $sousTotalTTC = $quantite * $prixSaisi;
                        $montantRemise = $sousTotalTTC * ($remise / 100);
                        $sousTotalTTCNet = $sousTotalTTC - $montantRemise;

                        // Calculer le HT à partir du TTC
                        // En mode TTC, le TTC inclut HT + TVA + Précompte
                        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
                        $tauxTVA = $tvaGlobal / 100; // Utiliser la TVA globale
                        $tauxPrecompte = $precompteGlobal / 100;
                        $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                        if ($tauxTotal > 1) {
                            $totalLigneHT = $sousTotalTTCNet / $tauxTotal;
                        } else {
                            $totalLigneHT = $sousTotalTTCNet;
                        }

                        $montantTVA = $totalLigneHT * $tauxTVA;
                        // En mode TTC, le total_ligne_ttc est le prix TTC saisi (déjà TTC complet)
                        $totalLigneTTC = $sousTotalTTCNet;
                        $prixVenteHT = $totalLigneHT / $quantite; // Prix unitaire HT calculé
                    } else {
                        // Mode HT : le prix saisi est HT (comportement actuel)
                        $sousTotal = $quantite * $prixSaisi;
                        $montantRemise = $sousTotal * ($remise / 100);
                        $totalLigneHT = $sousTotal - $montantRemise;
                        $montantTVA = $totalLigneHT * ($tvaGlobal / 100); // Utiliser la TVA globale
                        $totalLigneTTC = $totalLigneHT + $montantTVA;
                        $prixVenteHT = $prixSaisi; // Prix unitaire HT (saisi tel quel)
                    }

                    // Déterminer type_unite à partir de type_unite ou prix_pour, sinon 'piece' par défaut
                    $typeUnite = $articleData['type_unite'] ?? $articleData['prix_pour'] ?? 'piece';

                    $ligneProforma = $proforma->lignes()->create([
                        'article_id' => null, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', null),
                        'nom' => $articleData['nom'],
                        'quantite' => $quantite,
                        'prix_vente_ht' => $prixVenteHT, // Toujours stocker le prix HT (calculé ou saisi)
                        'remise' => $remise,
                        'taux_tva' => $tvaGlobal, // Utiliser la TVA globale
                        'unite' => $articleData['unite'] ?? 'Unité',
                        'type_unite' => $typeUnite,
                        'multiplicateur' => $articleData['multiplicateur'] ?? 1,
                        'total_ligne_ht' => $totalLigneHT,
                        'total_ligne_ttc' => $totalLigneTTC,
                    ]);
                    Log::info('Ligne de proforma créée sans article', ['id' => $ligneProforma->id, 'nom' => $articleData['nom']]);
                }
            }
            Log::info('Fin création des lignes de proforma', ['total_lignes' => $proforma->lignes()->count()]);

            // Note: La gestion du stock et la comptabilisation se feront lors de la validation du proforma

            // Calculer et sauvegarder les totaux du proforma
            if ($facturationTTC) {
                // Mode TTC : calculer depuis les montants TTC des lignes
                $totalTTCBrut = $proforma->lignes->sum('total_ligne_ttc');

                // Appliquer remise et escompte sur le TTC
                $montantRemise = $totalTTCBrut * ($proforma->remise / 100);
                $totalApresRemiseTTC = $totalTTCBrut - $montantRemise;
                $montantEscompte = $totalApresRemiseTTC * ($proforma->escompte / 100);
                $totalTTCNet = $totalApresRemiseTTC + $montantEscompte;

                // Calculer le HT à partir du TTC net
                $tauxTVA = $proforma->tva / 100;
                $tauxPrecompte = $proforma->precompte / 100;
                $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                if ($tauxTotal > 1) {
                    $totalHTNet = $totalTTCNet / $tauxTotal;
                } else {
                    $totalHTNet = $totalTTCNet;
                }

                // Calculer TVA et précompte sur le HT (pour affichage)
                $montantTVA = $totalHTNet * $tauxTVA;
                $montantPrecompte = $totalHTNet * $tauxPrecompte;
                $totalTTC = $totalTTCNet;
            } else {
                // Mode HT : comportement actuel
                $totalHTBrut = $proforma->lignes->sum(function ($ligne) {
                    return $ligne->quantite * $ligne->prix_vente_ht;
                });

                // Calcul de la remise
                $montantRemise = $totalHTBrut * ($proforma->remise / 100);

                // Calcul de l'escompte (sur le montant après remise)
                $montantEscompte = ($totalHTBrut - $montantRemise) * ($proforma->escompte / 100);

                // Total HT Net (après remise et escompte)
                $totalHTNet = $totalHTBrut - $montantRemise + $montantEscompte;

                // Calcul de la TVA
                $montantTVA = $totalHTNet * ($proforma->tva / 100);

                // Calcul du précompte
                $montantPrecompte = $totalHTNet * ($proforma->precompte / 100);

                // Total TTC = Total HT Net + TVA + Précompte
                $totalTTC = $totalHTNet + $montantTVA + $montantPrecompte;
            }

            // Mettre à jour le proforma avec les totaux calculés
            $proforma->update([
                'total_ht' => $totalHTNet,
                'montant_ht' => $totalHTNet,
                'montant_tva' => $montantTVA,
                'montant_precompte' => $montantPrecompte,
                'montant_ttc' => $totalTTC,
                'total_ttc' => $totalTTC,
            ]);

            DB::commit();

            // Recharger le proforma avec toutes les relations nécessaires pour l'affichage
            $proforma->refresh();
            $proforma->load([
                'client',
                'lignes.article',
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'confirmePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ]);

            $codeProforma = $proforma->code_proforma ?? $proforma->code_facture ?? 'N/A';
            \App\Models\ActivityLog::log(
                action: 'created',
                user: auth()->user(),
                model: $proforma,
                description: "Proforma créé ({$codeProforma})",
                properties: ['code_proforma' => $codeProforma]
            );

            Log::info('Proforma après rechargement avec relations',
                [
                    'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                    'created_by' => $proforma->created_by, 'created_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $proforma->created_by),
                    'cree_par_nom' => $proforma->cree_par_nom,
                    'creePar_loaded' => $proforma->relationLoaded('creePar'),
                ]);

            return response()->json([
                'message' => 'Proforma créé avec succès',
                'code_facture' => $proforma->code_proforma, // Pour compatibilité frontend
                'proforma' => $proforma,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création du proforma',
                [
                    'erreur' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

            return response()->json(['error' => 'Erreur lors de la création du proforma'],
                500);
        }
    }

    /**
     * Confirmer un proforma et créer un bon de commande
     */
    public function confirmer(Request $request, Proforma $proforma)
    {
        try {
            // Charger les relations nécessaires
            $proforma->load(['lignes', 'client', 'agence']);

            // Vérifier que le proforma est en attente ou brouillon
            if (! in_array($proforma->statut, ['en_attente', 'brouillon'])) {
                return response()->json([
                    'error' => 'Seuls les proformas en attente peuvent être confirmés',
                ], 400);
            }

            // Vérifier que le proforma a des lignes
            if ($proforma->lignes->isEmpty()) {
                return response()->json([
                    'error' => 'Le proforma ne contient aucune ligne',
                ], 400);
            }

            // Vérifier l'authentification
            if (! Auth::check()) {
                return response()->json([
                    'error' => 'Utilisateur non authentifié',
                ], 401);
            }

            $userId = Auth::id();

            // Confirmer le proforma et créer le bon de commande
            $bonCommande = $proforma->confirmer($userId);

            // Recharger le proforma avec toutes les relations nécessaires pour l'affichage
            $proforma->refresh();
            $proforma->load([
                'client',
                'lignes.article',
                'bonCommande',
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'confirmePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ]);

            Log::info('Proforma après confirmation et rechargement',
                [
                    'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                    'code_proforma' => $proforma->code_proforma,
                    'confirme_par' => $proforma->confirme_par, 'confirme_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $proforma->confirme_par),
                    'confirme_par_nom' => $proforma->confirme_par_nom,
                    'confirmePar_loaded' => $proforma->relationLoaded('confirmePar'),
                ]);

            return response()->json([
                'message' => 'Proforma confirmé avec succès',
                'proforma' => $proforma,
                'bon_commande' => $bonCommande->load(['client', 'lignes']),
                'code_bon_commande' => $bonCommande->code_bon_commande,
            ]);

        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Erreur SQL lors de la confirmation du proforma',
                [
                    'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                    'erreur' => $e->getMessage(),
                    'sql' => $e->getSql() ?? 'N/A',
                    'bindings' => $e->getBindings() ?? [],
                    'trace' => $e->getTraceAsString(),
                ]);

            return response()->json([
                'error' => 'Erreur lors de la confirmation du proforma',
                'message' => 'Erreur de base de données: '.$e->getMessage(),
            ],
                500);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la confirmation du proforma',
                [
                    'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                    'proforma_code' => $proforma->code_proforma ?? $proforma->code_facture ?? 'N/A',
                    'statut' => $proforma->statut,
                    'erreur' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);

            return response()->json([
                'error' => 'Erreur lors de la confirmation du proforma',
                'message' => $e->getMessage(),
            ],
                500);
        }
    }

    /**
     * Valider un proforma (gestion stock + comptabilisation)
     */
    public function valider($id)
    {
        try {
            Log::info('Tentative de validation du proforma',
                ['id' => $id]);

            DB::beginTransaction();

            $proforma = Proforma::with(['lignes.article'])->findOrFail($id);

            Log::info('Proforma trouvé',
                [
                    'id' => $proforma->id,
                    'statut' => $proforma->statut,
                    'code_proforma' => $proforma->code_proforma,
                ]);

            // Vérifier que le proforma est confirmé (ou brouillon pour compatibilité)
            if (! in_array($proforma->statut, ['confirme', 'brouillon'])) {
                Log::warning('Statut incorrect', ['statut' => $proforma->statut]);

                return response()->json(['error' => 'Ce proforma ne peut pas être validé - Statut incorrect. Il doit d\'abord être confirmé.'], 400);
            }

            // Empêcher la validation si le proforma a déjà été transformé en bon de commande
            // La validation du stock se fera lors de la validation du bon de commande et de la livraison
            if ($proforma->bon_commande_id) {
                Log::warning('Tentative de validation d\'un proforma déjà transformé en bon de commande', [
                    'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                    'bon_commande_id' => $proforma->bon_commande_id, 'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $proforma->bon_commande_id),
                ]);

                return response()->json([
                    'error' => 'Ce proforma a déjà été transformé en bon de commande. La validation du stock se fera lors de la validation du bon de commande et de la livraison pour éviter une double déduction.',
                ], 400);
            }

            // Vérifier que l'agence existe, sinon utiliser l'agence par défaut
            $agence = Agence::find($proforma->agence_id);
            if (! $agence) {
                // Utiliser l'agence par défaut (première agence disponible)
                $agence = Agence::first();
                if (! $agence) {
                    return response()->json([
                        'error' => 'Aucune agence disponible dans le système',
                    ], 400);
                }
                Log::warning('Agence non trouvée pour le proforma, utilisation de l\'agence par défaut',
                    [
                        'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                        'agence_demandee' => $proforma->agence_id,
                        'agence_utilisee' => $agence->id,
                    ]);
            }

            // Vérifier le stock disponible
            foreach ($proforma->lignes as $ligne) {
                $article = $ligne->article;
                $quantiteReelle = $ligne->type_unite === 'pack'
                    ? $ligne->quantite * max(1,
                        (float) $ligne->multiplicateur)
                    : $ligne->quantite;
                if ($article && $article->stock_actuel < $quantiteReelle) {
                    return response()->json([
                        'error' => "Stock insuffisant pour l'article {$article->nom}. Stock disponible: {$article->stock_actuel}, Quantité demandée: {$ligne->quantite}",
                    ], 400);
                }
            }

            // Créer la sortie de stock en utilisant l'agence trouvée
            $sortie = SortieStock::create([
                'numero' => 'SD-'.$proforma->code_proforma,
                'date_sortie' => now(),
                'motif' => 'proforma',
                'entrepot_id' => $agence->id, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agence->id), // Utiliser l'agence trouvée, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agence->id),
                'commentaire' => 'Sortie liée au proforma '.$proforma->code_proforma,
            ]);

            // Créer les lignes de sortie de stock et mettre à jour le stock
            foreach ($proforma->lignes as $ligneProforma) {
                if ($ligneProforma->article_id) {
                    // Calculer la quantité réelle en tenant compte du type d'unité
                    $quantiteReelle = $ligneProforma->quantite;
                    if ($ligneProforma->type_unite === 'pack') {
                        $quantiteReelle = $ligneProforma->quantite * max(1, (float) $ligneProforma->multiplicateur);
                    }

                    LigneSortieStock::create([
                        'sortie_stock_id' => $sortie->id, 'sortie_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortie->id),
                        'article_id' => $ligneProforma->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneProforma->article_id),
                        'quantite' => $quantiteReelle, // Quantité en pièces
                    ]);

                    // Mettre à jour le stock de l'article
                    $article = Article::find($ligneProforma->article_id);
                    if ($article) {
                        $nouveauStock = $article->stock_actuel - $quantiteReelle;
                        $article->update(['stock_actuel' => $nouveauStock]);

                        // Mettre à jour le stock dans la table stocks_par_agence
                        $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid',
                            \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneProforma->article_id))
                            ->where('entrepot_uuid',
                                \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agence->id))
                            ->first();

                        if ($stockParEntrepot) {
                            $stockParEntrepot->retirerStock($quantiteReelle);

                            Log::info('Stock déduit pour validation proforma', [
                                'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                                'article_id' => $ligneProforma->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneProforma->article_id),
                                'quantite_commande' => $ligneProforma->quantite,
                                'type_unite' => $ligneProforma->type_unite,
                                'quantite_deduite' => $quantiteReelle,
                                'stock_restant' => $stockParEntrepot->stock_actuel,
                            ]);
                        } else {
                            // Si l'article n'existe pas dans stocks_par_agence, le créer avec un stock négatif
                            \App\Models\StockParEntrepot::create([
                                'article_id' => $ligneProforma->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneProforma->article_id),
                                'entrepot_id' => $agence->id, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agence->id),
                                'stock_actuel' => -$quantiteReelle,
                                'stock_min' => $article->stock_min ?? 0,
                                'stock_max' => $article->stock_max ?? 0,
                                'seuil_alerte' => $article->seuil_alerte ?? 0,
                            ]);
                        }
                    }
                }
            }

            // Comptabilisation (désactivée temporairement pour les proformas)
            // try {
            //     $comptabilisationService = new ComptabilisationService();
            //     $ecritures = $comptabilisationService->genererEcrituresProforma($proforma);
            //     $comptabilisationService->enregistrerEcritures($ecritures, $proforma->id);
            // } catch (\Exception $e) {
            //     Log::error('Erreur lors de la comptabilisation', [
            //         'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
            //         'erreur' => $e->getMessage()
            //     ]);
            //     // Ne pas faire échouer la validation si la comptabilisation échoue
            // }

            // Mettre à jour le statut du proforma et enregistrer qui a validé
            $updateData = [
                'statut' => 'validee',
                'date_validation' => now(),
                'converti' => true,
            ];

            // Ajouter valide_par si la colonne existe
            if (Schema::hasColumn('proformas', 'valide_par') && Auth::check()) {
                $updateData['valide_par'] = Auth::id();
            }

            $proforma->update($updateData);

            // Vérifier que valide_par est bien enregistré
            $valideParColumn = \App\Services\UuidForeignKeyResolver::hasColumn('proformas', 'valide_par') ? 'valide_par' : 'valide_par_uuid';
            $valideParFromDb = DB::table('proformas')->where('id', $proforma->id)->value($valideParColumn);
            Log::info('Proforma validé avec valide_par', [
                'proforma_id' => $proforma->id, 'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                'code_proforma' => $proforma->code_proforma,
                'valide_par_in_data' => $updateData['valide_par'] ?? 'NOT SET',
                'valide_par_in_model' => $proforma->valide_par,
                'valide_par_from_db' => $valideParFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('proformas', 'valide_par'),
            ]);

            DB::commit();

            // Recharger le proforma avec toutes les relations nécessaires pour l'affichage
            $proforma->refresh();
            $proforma->load([
                'client',
                'commercial',
                'agence',
                'lignes.article',
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'confirmePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ]);

            Log::info('Proforma après validation et rechargement', [
                'proforma_id' => $proforma->id,
                'code_proforma' => $proforma->code_proforma,
                'valide_par' => $proforma->valide_par,
                'valide_par_nom' => $proforma->valide_par_nom,
                'validePar_loaded' => $proforma->relationLoaded('validePar'),
            ]);

            return response()->json([
                'message' => 'Proforma validé avec succès',
                'proforma' => $proforma,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation du proforma', [
                'facture_id' => $id,
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de la validation'], 500);
        }
    }

    /**
     * Récupérer le libellé du mode de paiement à partir de l'ID
     */
    private function getModePaiementLibelle($modePaiementId)
    {
        // Cas spécial pour les proformas
        if ($modePaiementId === 'APRES_VALIDATION') {
            return 'APRES VALIDATION';
        }

        $modePaiement = ModePaiement::find($modePaiementId);

        return $modePaiement ? $modePaiement->libelle : 'Non spécifié';
    }

    /**
     * Calculer la date d'échéance
     */
    private function calculerDateEcheance(Request $request)
    {
        $dateFacture = now();

        // Cas spécial pour les proformas
        if ($request->mode_paiement === 'APRES_VALIDATION') {
            // Pour les proformas, l'échéance sera définie lors de la validation
            return $dateFacture->addDays(30); // Échéance par défaut de 30 jours
        }

        // Récupérer le mode de paiement
        $modePaiement = ModePaiement::find($request->mode_paiement);

        if (! $modePaiement) {
            // Mode de paiement non trouvé, utiliser une échéance par défaut
            return $dateFacture->addDays(7);
        }

        // Si c'est un paiement comptant, échéance = date facture
        if (strtolower($modePaiement->libelle) === 'comptant') {
            return $dateFacture;
        }

        // Si c'est un crédit, échéance = date facture + 30 jours par défaut
        if (strtolower($modePaiement->libelle) === 'crédit' || strtolower($modePaiement->libelle) === 'credit') {
            return $dateFacture->addDays(30);
        }

        // Pour les autres modes, utiliser le délai configuré ou 7 jours par défaut
        $delai = $modePaiement->delai_echeance ?? 7;

        return $dateFacture->addDays($delai);
    }

    /**
     * Consultation des factures en brouillon (proformas)
     */
    public function consultation(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        $query = Proforma::with([
            'client:id,code,nom',
            'creePar' => function ($query) {
                $query->with('authenticatable');
            },
            'validePar' => function ($query) {
                $query->with('authenticatable');
            },
            'confirmePar' => function ($query) {
                $query->with('authenticatable');
            },
            'annulePar' => function ($query) {
                $query->with('authenticatable');
            },
        ])
            ->filterByAgency() // Filtre automatique par agence selon le rôle
            ->whereIn('statut', ['en_attente', 'brouillon', 'confirme', 'validee', 'annulee'])
            ->orderBy('created_at', 'desc');

        // Exclure les agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        if (! empty($validAgencyIds)) {
            $query->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            // Si aucune agence valide, ne rien retourner
            $query->whereRaw('1 = 0');
        }

        // Filtres
        if ($request->filled('client')) {
            $query->where(function ($q) use ($request) {
                $q->where('acheteur', 'like', '%'.$request->client.'%')
                    ->orWhereHas('client', function ($clientQuery) use ($request) {
                        $clientQuery->where('nom', 'like', '%'.$request->client.'%');
                    });
            });
        }

        if ($request->filled('code_facture')) {
            $query->where('code_proforma', 'like', '%'.$request->code_facture.'%');
        }

        // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
        $user = auth()->user();
        $agenceId = $request->input('agence_id');
        if (\App\Services\UuidForeignKeyResolver::isUuid($agenceId)) {
            $agenceId = \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceId);
        }
        $agenceUuid = \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId);
        if ($user && $user->canViewAllAgencies() && $agenceUuid) {
            // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
            if (in_array((int) $agenceId, array_map('intval', $validAgencyIds), true)) {
                $query->where('agence_uuid', $agenceUuid);
            }
        }

        if ($request->filled('dateDebut')) {
            $query->whereDate('created_at', '>=', $request->dateDebut);
        }

        if ($request->filled('dateFin')) {
            $query->whereDate('created_at', '<=', $request->dateFin);
        }

        // Pagination
        $perPage = min(max((int) $request->get('per_page', 15), 1), 100);
        $proformas = $query->paginate($perPage);

        // Payload léger : les lignes et relations lourdes sont chargées via /details
        $data = $proformas->getCollection()
            ->map(fn (Proforma $proforma) => [
                'id' => $proforma->id,
                'code_proforma' => $proforma->code_proforma,
                'code_facture' => $proforma->code_proforma,
                'type_facture' => 'proforma',
                'reference_externe' => $proforma->reference_externe,
                'client' => $proforma->client ? [
                    'id' => $proforma->client->id,
                    'code' => $proforma->client->code,
                    'nom' => $proforma->client->nom,
                ] : null,
                'client_detail' => $proforma->client_detail,
                'acheteur' => $proforma->acheteur,
                'agence_id' => $proforma->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $proforma->agence_id),
                'commercial_id' => $proforma->commercial_id, 'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $proforma->commercial_id),
                'vendeur_id' => $proforma->vendeur_id, 'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $proforma->vendeur_id),
                'vendeur' => $proforma->vendeur,
                'total_ht' => $proforma->total_ht,
                'montant_ht' => $proforma->montant_ht,
                'montant_tva' => $proforma->montant_tva,
                'montant_precompte' => $proforma->montant_precompte,
                'total_ttc' => $proforma->total_ttc,
                'montant_ttc' => $proforma->montant_ttc,
                'remise' => $proforma->remise,
                'escompte' => $proforma->escompte,
                'tva' => $proforma->tva,
                'precompte' => $proforma->precompte,
                'acompte' => $proforma->acompte,
                'statut' => $proforma->statut,
                'converti' => $proforma->converti,
                'bon_commande_id' => $proforma->bon_commande_id, 'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $proforma->bon_commande_id),
                'date_proforma' => $proforma->date_proforma,
                'created_at' => $proforma->created_at,
                'cree_par_nom' => $proforma->cree_par_nom,
                'valide_par_nom' => $proforma->valide_par_nom,
                'confirme_par_nom' => $proforma->confirme_par_nom,
                'annule_par_nom' => $proforma->annule_par_nom,
            ])
            ->values();

        return response()->json([
            'data' => $data,
            'pagination' => [
                'current_page' => $proformas->currentPage(),
                'last_page' => $proformas->lastPage(),
                'per_page' => $proformas->perPage(),
                'total' => $proformas->total(),
                'from' => $proformas->firstItem(),
                'to' => $proformas->lastItem(),
            ],
        ]);
    }

    /**
     * Charger le détail complet d'un proforma pour l'affichage.
     */
    public function details(int $id)
    {
        $proforma = Proforma::with([
            'client',
            'agence',
            'commercial',
            'vendeur',
            'modePaiement',
            'remiseSelectionnee',
            'motifRemise',
            'lignes.article',
        ])->findOrFail($id);

        $proforma->setAttribute('code_facture', $proforma->code_proforma);
        $proforma->setAttribute('type_facture', 'proforma');

        return response()->json($proforma);
    }

    /**
     * Statistiques des proformas
     */
    public function stats()
    {
        $query = Proforma::query()->filterByAgency();

        $validAgencyIds = Agence::getValidAgencyIds();
        if (! empty($validAgencyIds)) {
            $query->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            $query->whereRaw('1 = 0');
        }

        $proformasActifs = (clone $query)->whereNotIn('statut', ['annulee']);

        return response()->json([
            'totalProformas' => (clone $proformasActifs)->count(),
            'montantTotal' => (float) (clone $proformasActifs)->sum('total_ttc'),
            'enAttente' => (clone $query)->whereIn('statut', ['en_attente', 'brouillon'])->count(),
            'convertis' => (clone $query)->where('converti', true)->count(),
            'montantConvertis' => (float) (clone $query)->where('converti', true)->sum('total_ttc'),
        ]);
    }

    /**
     * Générer le PDF de la liste des proformas filtrés
     */
    public function pdfListe(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les proformas avec les mêmes filtres que consultation
            $query = Proforma::with(['client', 'commercial', 'agence', 'lignes.article'])
                ->filterByAgency() // Filtre automatique par agence selon le rôle
                ->whereIn('statut', ['en_attente', 'brouillon', 'confirme', 'validee', 'annulee'])
                ->orderBy('created_at', 'desc');

            // Appliquer les filtres
            if ($request->filled('client')) {
                $query->where(function ($q) use ($request) {
                    $q->where('acheteur', 'like', '%'.$request->client.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($request) {
                            $clientQuery->where('nom', 'like', '%'.$request->client.'%');
                        });
                });
            }

            if ($request->filled('code_facture')) {
                $query->where('code_proforma', 'like', '%'.$request->code_facture.'%');
            }

            if ($request->filled('commercial')) {
                $query->whereHas('commercial', function ($q) use ($request) {
                    $q->where('nom', 'like', '%'.$request->commercial.'%');
                });
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            $user = auth()->user();
            if ($user && $user->canViewAllAgencies() && $request->filled('agence_id')) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id));
            }

            if ($request->filled('vendeur')) {
                $query->where('vendeur', 'like', '%'.$request->vendeur.'%');
            }

            if ($request->filled('mode_paiement')) {
                $query->where('mode_paiement', $request->mode_paiement);
            }

            if ($request->filled('total_ttc_min')) {
                $query->where('total_ttc', '>=', $request->total_ttc_min);
            }

            if ($request->filled('total_ttc_max')) {
                $query->where('total_ttc', '<=', $request->total_ttc_max);
            }

            if ($request->filled('dateDebut')) {
                $query->whereDate('created_at', '>=', $request->dateDebut);
            }

            if ($request->filled('dateFin')) {
                $query->whereDate('created_at', '<=', $request->dateFin);
            }

            if ($request->filled('converti')) {
                $isConverted = $request->converti === 'oui';
                $query->where('converti', $isConverted);
            }

            $proformas = $query->get();

            // Ajouter le champ code_facture et type_facture pour compatibilité
            $proformas->transform(function ($proforma) {
                $proforma->code_facture = $proforma->code_proforma;
                $proforma->type_facture = 'proforma'; // Ajouter le type pour l'affichage

                return $proforma;
            });

            // Calculer les statistiques
            $statistiques = [
                'total' => $proformas->count(),
                'en_attente' => $proformas->whereIn('statut', ['en_attente', 'brouillon'])->count(),
                'validees' => $proformas->where('statut', 'validee')->count(),
                'annulees' => $proformas->where('statut', 'annulee')->count(),
                'convertis' => $proformas->where('converti', true)->count(),
                'total_ht' => $proformas->sum('total_ht'),
                'total_tva' => $proformas->sum('montant_tva'),
                'total_precompte' => $proformas->sum('montant_precompte'),
                'montant_total' => $proformas->sum('total_ttc'),
            ];

            // Récupérer la note temporaire
            $note = $request->input('note');

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-proformas', [
                'proformas' => $proformas,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape'); // Format paysage pour la liste

            $filename = 'liste_proformas_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste proformas', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // Méthodes pour l'API de consultation des proformas
    public function getAgences()
    {
        try {
            // Exclure les agences en construction selon les paramètres société
            // Ne pas inclure 'nom' car cette colonne n'existe pas dans la table
            $agences = Agence::excludeConstruction()->get([
                'id', 'uuid',
                'libelle',
                'type_agence',
                'ville',
                'ville_uuid',
            ]);

            // Log pour debug
            \Log::info('Agences chargées pour Proforma', [
                'count' => $agences->count(),
                'first' => $agences->first(),
            ]);

            // Formater les données
            $agences = $agences->map(function ($agence) {
                return [
                    'id' => $agence->id,
                    'libelle' => $agence->libelle,
                    'nom' => $agence->libelle, // Utiliser libelle comme nom
                    'type_agence' => $agence->type_agence ?? 'agence',
                    'ville' => $agence->ville,
                    'ville_id' => $agence->ville_id, 'ville_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('villes', $agence->ville_id), // Inclure l'ID de la ville pour la génération du code, 'ville_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('villes', $agence->ville_id),
                ];
            });

            return response()->json($agences);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du chargement des agences pour Proforma', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des agences',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getTauxTVA()
    {
        try {
            // Récupérer les taux de TVA depuis les proformas
            $tauxTVA = Proforma::whereNotNull('tva')
                ->where('tva', '>', 0)
                ->distinct()
                ->pluck('tva')
                ->filter()
                ->values()
                ->sort()
                ->values();

            // Si aucun taux trouvé dans les proformas, utiliser des valeurs par défaut
            if ($tauxTVA->isEmpty()) {
                $tauxTVA = collect([19.25, 5.5, 0]); // Taux TVA courants au Cameroun
            }

            return response()->json($tauxTVA->map(function ($taux) {
                return ['taux' => $taux];
            }));
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des taux de TVA', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Retourner des valeurs par défaut en cas d'erreur
            return response()->json([
                ['taux' => 19.25],
                ['taux' => 5.5],
                ['taux' => 0],
            ]);
        }
    }

    public function getTauxRemise()
    {
        try {
            $tauxRemise = collect();

            // Priorité 1: Récupérer les taux de remise depuis la table remises (TauxRemise)
            try {
                if (Schema::hasTable('remises') && class_exists(TauxRemise::class)) {
                    try {
                        $tauxRemiseActifs = TauxRemise::actifs()
                            ->valides()
                            ->where('type_remise', 'pourcentage') // Seulement les remises en pourcentage
                            ->whereNotNull('taux_remise')
                            ->where('taux_remise', '>', 0)
                            ->distinct()
                            ->pluck('taux_remise')
                            ->filter()
                            ->values();

                        if ($tauxRemiseActifs->isNotEmpty()) {
                            $tauxRemise = $tauxRemiseActifs;
                        }
                    } catch (\Exception $e) {
                        Log::warning('Erreur lors de la récupération des taux de remise depuis la table remises', [
                            'error' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Erreur lors de la vérification de la table remises', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Priorité 2: Fallback vers les proformas si aucun taux trouvé dans remises
            if ($tauxRemise->isEmpty()) {
                try {
                    if (Schema::hasTable('proformas')) {
                        $tauxRemiseProformas = Proforma::whereNotNull('remise')
                            ->where('remise', '>', 0)
                            ->distinct()
                            ->pluck('remise')
                            ->filter()
                            ->values();

                        if ($tauxRemiseProformas->isNotEmpty()) {
                            $tauxRemise = $tauxRemiseProformas;
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('Erreur lors de la récupération des taux de remise depuis les proformas', [
                        'error' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);
                }
            }

            // Trier et formater les résultats
            $tauxRemise = $tauxRemise->sort()->values();

            return response()->json($tauxRemise->map(function ($taux) {
                return ['taux' => (float) $taux];
            }));
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la récupération des taux de remise', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            // Retourner un tableau vide avec un code 200 pour éviter l'erreur 500
            return response()->json([], 200);
        }
    }

    public function getModesPaiement()
    {
        $modesPaiement = FactureVenteDirect::distinct()->pluck('mode_paiement')->filter()->values();

        return response()->json($modesPaiement->map(function ($mode) {
            return ['libelle' => $mode];
        }));
    }

    public function getArticles()
    {
        try {
            $query = Article::query();

            // Filtrer les articles actifs
            if (\Schema::hasColumn('articles', 'actif')) {
                $query->where('actif', true);
            }

            $articles = $query->get(['id', 'nom', 'prix_detailant', 'prix_grossiste', 'unite']);

            // Formater les articles avec le prix de vente HT (prix_detailant par défaut)
            $articles = $articles->map(function ($article) {
                return [
                    'id' => $article->id,
                    'nom' => $article->nom,
                    'prix_vente_ht' => $article->prix_detailant ?? $article->prix_grossiste ?? 0,
                    'unite' => $article->unite,
                ];
            });

            return response()->json($articles);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des articles pour proforma', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des articles'], 500);
        }
    }

    public function getClients()
    {
        try {
            $query = Client::with(['tauxTva', 'tauxPrecompte', 'ville']);

            // Vérifier quelle colonne est utilisée pour le statut
            if (\Schema::hasColumn('clients', 'actif')) {
                $query->where('actif', true);
            } elseif (\Schema::hasColumn('clients', 'statut')) {
                $query->where('statut', 'actif');
            }

            $clients = $query->get([
                'id', 'uuid',
                'nom',
                'code',
                'telephone',
                'adresse',
                'ville_uuid',
                'type',
                'taux_tva_uuid',
                'taux_precompte_uuid',
            ]);

            // Formater les données pour inclure les relations
            $clients = $clients->map(function ($client) {
                return [
                    'id' => $client->id,
                    'nom' => $client->nom,
                    'code' => $client->code,
                    'telephone' => $client->telephone,
                    'adresse' => $client->adresse,
                    'ville' => $client->ville ? $client->ville->nom : null,
                    'type_client' => $client->type,
                    'taux_tva' => $client->tauxTva ? [
                        'id' => $client->tauxTva->id,
                        'libelle' => $client->tauxTva->libelle,
                        'taux_tva' => $client->tauxTva->taux_tva,
                    ] : null,
                    'taux_precompte' => $client->tauxPrecompte ? [
                        'id' => $client->tauxPrecompte->id,
                        'libelle' => $client->tauxPrecompte->libelle,
                        'taux_precompte' => $client->tauxPrecompte->taux_precompte,
                    ] : null,
                ];
            });

            return response()->json($clients);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des clients pour proforma', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des clients'], 500);
        }
    }

    public function getCommerciaux()
    {
        $commerciaux = Commercial::where('statut', 'actif')->get(['id', 'nom']);

        return response()->json($commerciaux);
    }

    /**
     * Récupérer un proforma par son ID
     */
    public function show($id)
    {
        try {
            $proforma = Proforma::with(['client', 'agence', 'commercial', 'remiseSelectionnee', 'motifRemise', 'lignes.article.categorie'])
                ->findOrFail($id);

            // Vérifier que le proforma est modifiable (en_attente ou brouillon)
            if (! in_array($proforma->statut, ['en_attente', 'brouillon'])) {
                return response()->json(['error' => 'Ce document n\'est pas un proforma modifiable'], 400);
            }

            // Si le précompte est à 0 mais que le client a un taux de précompte, on le récupère
            $precompteGlobal = $proforma->precompte ?? 0;
            if ($precompteGlobal == 0 && $proforma->client && $proforma->client->taux_precompte_id) {
                $tauxPrecompte = \App\Models\TauxPrecompte::find($proforma->client->taux_precompte_id);
                if ($tauxPrecompte) {
                    $precompteGlobal = $tauxPrecompte->taux_precompte;
                }
            }

            // Stock réel de l'agence du proforma (et non le stock global de l'article)
            $colonneArticleStock = \App\Services\UuidForeignKeyResolver::columnFor('stocks_par_agence', 'article_uuid');
            $stocksAgenceParArticle = collect();
            if ($proforma->agence_id) {
                $articleUuids = $proforma->lignes
                    ->map(fn ($ligne) => $ligne->article_uuid ?? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                    ->filter()
                    ->unique()
                    ->values();

                if ($articleUuids->isNotEmpty()) {
                    $stocksAgenceParArticle = StockParEntrepot::query()
                        ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $proforma->agence_id))
                        ->whereIn($colonneArticleStock, $articleUuids)
                        ->get()
                        ->keyBy($colonneArticleStock);
                }
            }

            // Formater les données pour le frontend
            $facturationTTC = ParametreFacturation::isFacturationTTC();
            $proformaData = [
                'id' => $proforma->id,
                'code_facture' => $proforma->code_proforma,
                'client_type' => $proforma->client_id ? 'client' : 'comptoir',
                'client_id' => $proforma->client_id,
                'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $proforma->client_id),
                'client_detail' => $proforma->client_detail,
                'agence_id' => $proforma->agence_id,
                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $proforma->agence_id),
                'commercial_id' => $proforma->commercial_id,
                'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $proforma->commercial_id),
                'acheteur' => $proforma->acheteur,
                'vendeur_id' => $proforma->vendeur_id,
                'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $proforma->vendeur_id),
                'vendeur' => $proforma->vendeur,
                'remise_global' => $proforma->remise,
                'remise_id' => $proforma->remise_id,
                'remise_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('remises', $proforma->remise_id),
                'motif_remise_id' => $proforma->motif_remise_id,
                'motif_remise_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('motifs_remise', $proforma->motif_remise_id),
                'justification_remise' => $proforma->justification_remise,
                'escompte_global' => $proforma->escompte,
                'tva_global' => $proforma->tva,
                'precompte_global' => $precompteGlobal,
                'mode_paiement' => $proforma->mode_paiement,
                'acompte' => $proforma->acompte,
                'commentaire' => $proforma->commentaire,
                'facturation_ttc' => $facturationTTC,
                'articles' => $proforma->lignes->map(function ($ligne) use ($facturationTTC, $stocksAgenceParArticle) {
                    $prixAffiche = $ligne->prix_vente_ht;
                    if ($facturationTTC && (float) $ligne->quantite > 0) {
                        $coefficientRemiseLigne = 1 - ((float) ($ligne->remise ?? 0) / 100);
                        $totalTTCBrut = $coefficientRemiseLigne > 0
                            ? (float) $ligne->total_ligne_ttc / $coefficientRemiseLigne
                            : (float) $ligne->total_ligne_ttc;
                        $prixAffiche = $totalTTCBrut / (float) $ligne->quantite;
                    }

                    $article = $ligne->article;
                    $typeUnite = $ligne->type_unite ?: 'piece';
                    $multiplicateur = (float) ($ligne->multiplicateur ?? 0);
                    if ($multiplicateur <= 0) {
                        $multiplicateur = $typeUnite === 'pack'
                            ? (float) ($article?->conditionnement_multiplicateur ?? 1)
                            : 1.0;
                    }

                    $cleArticleStock = $ligne->article_uuid
                        ?? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id);
                    $stockAgence = $stocksAgenceParArticle->get($cleArticleStock);

                    return [
                        'article_id' => $ligne->article_id,
                        'article_uuid' => $ligne->article_uuid ?? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                        'nom' => $ligne->nom ?? ($article ? $article->nom : ''),
                        'quantite' => $ligne->quantite,
                        'unite' => $ligne->unite,
                        'prix_vente_ht' => $prixAffiche,
                        'type' => $article ? ($article->type ?? 'marchandise') : 'marchandise',
                        'type_unite' => $typeUnite,
                        'prix_pour' => $typeUnite,
                        'multiplicateur' => $multiplicateur,
                        'conditionnement_nom' => $article?->conditionnement_nom,
                        'conditionnement_libelle' => $article?->conditionnement_libelle,
                        'conditionnement_multiplicateur' => $article?->conditionnement_multiplicateur,
                        'sous_conditionnement_nom' => $article?->sous_conditionnement_nom,
                        'sous_conditionnement_libelle' => $article?->sous_conditionnement_libelle,
                        'sous_conditionnement_multiplicateur' => $article?->sous_conditionnement_multiplicateur,
                        'stock_actuel' => $article && $article->type !== 'service'
                            ? (float) ($stockAgence?->stock_actuel ?? $article->stock_actuel ?? 0)
                            : null,
                    ];
                }),
            ];

            return response()->json($proformaData);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du proforma', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la récupération du proforma'], 500);
        }
    }

    /**
     * Mettre à jour un proforma
     */
    public function update(Request $request, $id)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        if ($request->filled('commercial_uuid') && ! $request->filled('commercial_id')) {
            $request->merge(['commercial_id' => \App\Services\UuidForeignKeyResolver::value($request, 'commercial', 'commerciaux')]);
        }
        if ($request->filled('vendeur_uuid') && ! $request->filled('vendeur_id')) {
            $request->merge(['vendeur_id' => \App\Services\UuidForeignKeyResolver::value($request, 'vendeur', 'vendeurs')]);
        }
        try {
            Log::info('Mise à jour du proforma', ['id' => $id, 'data' => $request->all()]);

            DB::beginTransaction();

            $proforma = Proforma::with(['lignes'])->findOrFail($id);

            // Vérifier que le proforma est modifiable (en_attente ou brouillon)
            if (! in_array($proforma->statut, ['en_attente', 'brouillon'])) {
                return response()->json(['error' => 'Seuls les proformas en attente ou brouillon peuvent être modifiés'], 400);
            }

            // Validation des données
            $request->validate([
                'client_type' => 'required|in:client,comptoir',
                'client_id' => 'required_without:client_uuid|nullable|exists:clients,id',

                'client_uuid' => 'required_without:client_id|nullable|exists:clients,uuid',
                'client_detail' => 'required_if:client_type,comptoir|nullable|string',
                'agence_id' => 'required', // Peut être un ID d'agence ou un nom de ville
                'commercial_id' => 'nullable|exists:commerciaux,id',

                'commercial_uuid' => 'nullable|exists:commerciaux,uuid',
                'acheteur' => 'nullable|string',
                'vendeur_id' => 'nullable|exists:vendeurs,id',

                'vendeur_uuid' => 'nullable|exists:vendeurs,uuid',
                'vendeur' => 'nullable|string',
                'remise_global' => 'nullable|numeric|min:0|max:100',
                'escompte_global' => 'nullable|numeric|min:0|max:100',
                'tva_global' => 'nullable|numeric|min:0|max:100',
                'precompte_global' => 'nullable|numeric|min:0|max:100',
                'mode_paiement' => 'required',
                'acompte' => 'nullable|numeric|min:0',
                'articles' => 'required|array|min:1',
                'articles.*.nom' => 'required|string',
                'articles.*.quantite' => 'required|numeric|min:0.01',
                'articles.*.unite' => 'nullable|string',
                'articles.*.type_unite' => 'nullable|in:piece,pack',
                'articles.*.prix_pour' => 'nullable|in:piece,pack',
                'articles.*.prix_vente_ht' => 'required|numeric|min:0',
                'articles.*.multiplicateur' => 'nullable|numeric|min:0.001',
                'remise_id' => 'nullable|exists:remises,id',

                'remise_uuid' => 'nullable|exists:remises,uuid',
                'motif_remise_id' => 'nullable|exists:motifs_remise,id',

                'motif_remise_uuid' => 'nullable|exists:motifs_remise,uuid',
                'remise_info.justification' => 'nullable|string|max:1000',
                'commentaire' => 'nullable|string|max:2000',
            ]);

            // Récupérer les informations du vendeur
            $vendeur = Vendeur::find($request->vendeur_id);
            $nomVendeur = $vendeur ? $vendeur->prenom.' '.$vendeur->nom : 'Non spécifié';

            // Gérer agence_id : si c'est une chaîne (ville), mettre à null, sinon vérifier si c'est un ID valide
            $agenceId = null;
            if ($request->agence_id && is_numeric($request->agence_id)) {
                $agenceId = $request->agence_id;
            }

            // Mettre à jour les données du proforma
            $proforma->update([
                'client_id' => $request->client_type === 'comptoir' ? null : $request->client_id,
                'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_type === 'comptoir' ? null : $request->client_id),
                'client_detail' => $request->client_type === 'comptoir' ? $request->client_detail : null,
                'agence_id' => $agenceId,
                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                'commercial_id' => $request->commercial_id,
                'commercial_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $request->commercial_id) ?? $request->commercial_uuid),
                'acheteur' => $request->acheteur ?? 'Non spécifié',
                'vendeur_id' => $request->vendeur_id,
                'vendeur_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $request->vendeur_id) ?? $request->vendeur_uuid),
                'vendeur' => $nomVendeur,
                'remise' => $request->remise_global ?? 0,
                'remise_id' => $request->remise_id ?: null,
                'remise_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('remises', $request->remise_id ?: null) ?? $request->remise_uuid),
                'motif_remise_id' => $request->motif_remise_id ?: null,
                'motif_remise_uuid' => (\App\Services\UuidForeignKeyResolver::uuidForId('motifs_remise', $request->motif_remise_id ?: null) ?? $request->motif_remise_uuid),
                'justification_remise' => $request->input('remise_info.justification'),
                'escompte' => $request->escompte_global ?? 0,
                'tva' => $request->tva_global ?? 0,
                'precompte' => $request->precompte_global ?? 0,
                'acompte' => $request->acompte ?? 0,
                'mode_paiement' => $request->mode_paiement === 'APRES_VALIDATION' ? 'APRES VALIDATION' : $this->getModePaiementLibelle($request->mode_paiement),
                'commentaire' => $request->commentaire,
            ]);

            Log::info('Proforma après update initial', [
                'precompte' => $proforma->precompte,
                'tva' => $proforma->tva,
            ]);

            // Supprimer les anciennes lignes
            $proforma->lignes()->delete();

            $facturationTTC = ParametreFacturation::isFacturationTTC();

            // Créer les nouvelles lignes (LigneProforma)
            foreach ($request->articles as $articleData) {
                $article = $this->resoudreArticle($articleData);
                $typeUnite = $articleData['type_unite'] ?? $articleData['prix_pour'] ?? 'piece';

                // Calculer les totaux de la ligne
                $quantite = $articleData['quantite'];
                $prixSaisi = $articleData['prix_vente_ht'];
                $remise = $articleData['remise'] ?? 0;
                $tauxTva = $request->tva_global ?? 0;
                $tauxPrecompte = $request->precompte_global ?? 0;

                if ($facturationTTC) {
                    $totalLigneTTCBrut = $quantite * $prixSaisi;
                    $totalLigneTTC = $totalLigneTTCBrut * (1 - ($remise / 100));
                    $diviseurTaxes = 1 + ($tauxTva / 100) + ($tauxPrecompte / 100);
                    $totalLigneHT = $diviseurTaxes > 1 ? $totalLigneTTC / $diviseurTaxes : $totalLigneTTC;
                    $prixVenteHT = $quantite > 0 ? $totalLigneHT / $quantite : 0;
                } else {
                    $prixVenteHT = $prixSaisi;
                    $sousTotal = $quantite * $prixVenteHT;
                    $totalLigneHT = $sousTotal * (1 - ($remise / 100));
                    $totalLigneTTC = $totalLigneHT * (1 + ($tauxTva / 100) + ($tauxPrecompte / 100));
                }

                if ($article) {
                    $conditionnement = $this->normaliserConditionnementArticle($articleData, $article, $typeUnite);
                    $uniteLigne = filled($articleData['unite'] ?? null) ? $articleData['unite'] : $conditionnement['unite'];
                    $proforma->lignes()->create([
                        'article_id' => $article->id,
                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),
                        'nom' => $article->nom,
                        'quantite' => $quantite,
                        'prix_vente_ht' => $prixVenteHT,
                        'remise' => $remise,
                        'taux_tva' => $tauxTva,
                        'unite' => $uniteLigne,
                        'type_unite' => $typeUnite,
                        'multiplicateur' => $conditionnement['multiplicateur'],
                        'total_ligne_ht' => $totalLigneHT,
                        'total_ligne_ttc' => $totalLigneTTC,
                    ]);
                } else {
                    $proforma->lignes()->create([
                        'article_id' => null,
                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', null),
                        'nom' => $articleData['nom'],
                        'quantite' => $quantite,
                        'prix_vente_ht' => $prixVenteHT,
                        'remise' => $remise,
                        'taux_tva' => $tauxTva,
                        'unite' => $articleData['unite'] ?? 'Unité',
                        'type_unite' => $typeUnite,
                        'multiplicateur' => $articleData['multiplicateur'] ?? 1,
                        'total_ligne_ht' => $totalLigneHT,
                        'total_ligne_ttc' => $totalLigneTTC,
                    ]);
                }
            }

            // Recharger le proforma pour avoir les nouvelles valeurs
            $proforma->refresh();

            // Recalculer les totaux en respectant le mode de saisie HT/TTC.
            if ($facturationTTC) {
                $totalTTCBrut = $proforma->lignes->sum('total_ligne_ttc');
                $montantRemise = $totalTTCBrut * ($proforma->remise / 100);
                $totalApresRemiseTTC = $totalTTCBrut - $montantRemise;
                $montantEscompte = $totalApresRemiseTTC * ($proforma->escompte / 100);
                $totalTTC = $totalApresRemiseTTC + $montantEscompte;
                $diviseurTaxes = 1 + ($proforma->tva / 100) + ($proforma->precompte / 100);
                $totalHTNet = $diviseurTaxes > 1 ? $totalTTC / $diviseurTaxes : $totalTTC;
                $montantTVA = $totalHTNet * ($proforma->tva / 100);
                $montantPrecompte = $totalHTNet * ($proforma->precompte / 100);
                $totalHTBrut = $diviseurTaxes > 1 ? $totalTTCBrut / $diviseurTaxes : $totalTTCBrut;
            } else {
                $totalHTBrut = $proforma->lignes->sum(function ($ligne) {
                    return $ligne->quantite * $ligne->prix_vente_ht;
                });
                $montantRemise = $totalHTBrut * ($proforma->remise / 100);
                $montantEscompte = ($totalHTBrut - $montantRemise) * ($proforma->escompte / 100);
                $totalHTNet = $totalHTBrut - $montantRemise + $montantEscompte;
                $montantTVA = $totalHTNet * ($proforma->tva / 100);
                $montantPrecompte = $totalHTNet * ($proforma->precompte / 100);
                $totalTTC = $totalHTNet + $montantTVA + $montantPrecompte;
            }

            Log::info('Calculs des totaux', [
                'totalHTBrut' => $totalHTBrut,
                'montantRemise' => $montantRemise,
                'montantEscompte' => $montantEscompte,
                'totalHTNet' => $totalHTNet,
                'tva' => $proforma->tva,
                'montantTVA' => $montantTVA,
                'precompte' => $proforma->precompte,
                'montantPrecompte' => $montantPrecompte,
                'totalTTC' => $totalTTC,
            ]);

            $proforma->update([
                'total_ht' => $totalHTNet,
                'montant_ht' => $totalHTNet,
                'montant_tva' => $montantTVA,
                'montant_precompte' => $montantPrecompte,
                'montant_ttc' => $totalTTC,
                'total_ttc' => $totalTTC,
            ]);

            DB::commit();

            $codeProforma = $proforma->code_proforma ?? 'N/A';
            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $proforma,
                description: "Proforma modifié ({$codeProforma})",
                properties: ['code_proforma' => $proforma->code_proforma]
            );

            Log::info('Proforma mis à jour avec succès', ['id' => $proforma->id, 'code' => $proforma->code_proforma]);

            return response()->json([
                'message' => 'Proforma mis à jour avec succès',
                'code_facture' => $proforma->code_proforma,
                'facture' => $proforma->load(['client', 'lignes.article']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour du proforma', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la mise à jour du proforma'], 500);
        }
    }

    /**
     * @param  array<string, mixed>  $articleData
     */
    private function resoudreArticle(array $articleData): ?Article
    {
        $article = null;

        if (! empty($articleData['article_uuid'])) {
            $article = Article::query()->where('uuid', $articleData['article_uuid'])->first();
        }

        if (! $article && ! empty($articleData['article_id'])) {
            $article = Article::query()->find($articleData['article_id']);
        }

        if (! $article && ! empty($articleData['nom'])) {
            $article = Article::query()->where('nom', $articleData['nom'])->first();
        }

        return $article;
    }

    /**
     * @param  array<string, mixed>  $articleData
     * @return array{unite: string, multiplicateur: float}
     */
    private function normaliserConditionnementArticle(array $articleData, Article $article, string $typeUnite): array
    {
        if ($article->type === 'service') {
            return [
                'unite' => filled($articleData['unite'] ?? null) ? $articleData['unite'] : ($article->unite ?: 'Service'),
                'multiplicateur' => 1.0,
            ];
        }

        $conditionnement = app(ConditionnementResolver::class)->forArticle($article);

        if ($typeUnite !== 'pack') {
            return [
                'unite' => $conditionnement['sous_conditionnement']['libelle']
                    ?? $conditionnement['sous_conditionnement']['conditionnement']
                    ?? 'Pièce',
                'multiplicateur' => 1.0,
            ];
        }

        return [
            'unite' => $conditionnement['conditionnement'],
            'multiplicateur' => $conditionnement['multiplicateur'],
        ];
    }

    /**
     * Annuler un proforma
     */
    public function annuler($id)
    {
        try {
            Log::info('Tentative d\'annulation du proforma', ['id' => $id]);

            DB::beginTransaction();

            $proforma = Proforma::findOrFail($id);

            Log::info('Proforma trouvé', [
                'id' => $proforma->id,
                'statut' => $proforma->statut,
                'code_proforma' => $proforma->code_proforma,
            ]);

            // Vérifier que le proforma peut être annulé
            // Empêcher l'annulation d'un proforma déjà annulé
            if (in_array($proforma->statut, ['annule', 'annulee', 'annulée'])) {
                Log::warning('Tentative d\'annulation d\'un proforma déjà annulé', ['statut' => $proforma->statut]);

                return response()->json(['error' => 'Ce proforma est déjà annulé'], 400);
            }

            // Empêcher l'annulation d'un proforma validé (le stock a déjà été déduit)
            if (in_array($proforma->statut, ['validee', 'validée'])) {
                Log::warning('Tentative d\'annulation d\'un proforma validé', ['statut' => $proforma->statut]);

                return response()->json([
                    'error' => 'Un proforma validé ne peut pas être annulé. Le stock a déjà été déduit et les opérations comptables ont été créées.',
                ], 400);
            }

            // Permettre l'annulation uniquement pour les proformas en brouillon ou en attente
            if (! in_array($proforma->statut, ['brouillon', 'en_attente'])) {
                Log::warning('Statut incorrect pour annulation', ['statut' => $proforma->statut]);

                return response()->json([
                    'error' => 'Seuls les proformas en brouillon ou en attente peuvent être annulés',
                ], 400);
            }

            // Mettre à jour le statut du proforma à 'annulé'
            $updateData = [
                'statut' => 'annulee',
                'date_annulation' => now(),
            ];

            // Ajouter annule_par si la colonne existe
            if (Schema::hasColumn('proformas', 'annule_par') && Auth::check()) {
                $updateData['annule_par'] = Auth::id();
            }

            $proforma->update($updateData);

            // Vérifier que annule_par est bien enregistré
            $annuleParColumn = \App\Services\UuidForeignKeyResolver::hasColumn('proformas', 'annule_par') ? 'annule_par' : 'annule_par_uuid';
            $annuleParFromDb = DB::table('proformas')->where('id', $proforma->id)->value($annuleParColumn);
            Log::info('Proforma annulé avec succès', [
                'id' => $proforma->id,
                'code_proforma' => $proforma->code_proforma,
                'annule_par_in_data' => $updateData['annule_par'] ?? 'NOT SET',
                'annule_par_in_model' => $proforma->annule_par,
                'annule_par_from_db' => $annuleParFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('proformas', 'annule_par'),
            ]);

            DB::commit();

            // Recharger le proforma avec toutes les relations nécessaires pour l'affichage
            $proforma->refresh();
            $proforma->load([
                'client',
                'commercial',
                'agence',
                'lignes.article',
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'confirmePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ]);

            Log::info('Proforma après annulation et rechargement', [
                'proforma_id' => $proforma->id,
                'proforma_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('proformas', $proforma->id),
                'code_proforma' => $proforma->code_proforma,
                'annule_par' => $proforma->annule_par,
                'annule_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $proforma->annule_par),
                'annule_par_nom' => $proforma->annule_par_nom,
                'annulePar_loaded' => $proforma->relationLoaded('annulePar'),
            ]);

            return response()->json([
                'message' => 'Proforma annulé avec succès',
                'proforma' => $proforma,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation du proforma', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de l\'annulation du proforma'], 500);
        }
    }

    public function getVendeurs()
    {
        try {
            $vendeurs = Vendeur::where(function ($q) {
                $q->where('statut', 'actif')
                    ->orWhereNull('statut');
            })
                ->where('actif', true)
                ->orderBy('nom')
                ->orderBy('prenom')
                ->get(['id', 'nom', 'prenom']);

            return response()->json($vendeurs);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des vendeurs pour proforma', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des vendeurs'], 500);
        }
    }

    public function getCodesFactures(Request $request)
    {
        $query = FactureVenteDirect::select('code_facture');

        if ($request->type_facture) {
            $query->where('type_facture', $request->type_facture);
        }

        $codes = $query->distinct()->pluck('code_facture')->filter()->values();

        return response()->json($codes->map(function ($code) {
            return ['code_facture' => $code];
        }));
    }

    /**
     * Imprimer un proforma en PDF
     */
    public function imprimer($id)
    {
        try {
            // Récupérer le proforma avec toutes ses relations
            $proforma = Proforma::with([
                'client',
                'agence',
                'commercial',
                'lignes.article.categorie',
            ])->findOrFail($id);

            Log::info('Génération PDF proforma', [
                'id' => $id,
                'code' => $proforma->code_proforma,
                'statut' => $proforma->statut,
                'converti' => $proforma->converti,
            ]);

            // Générer un code document unique
            $code_document = 'PROF-'.now()->format('Ymd-His').'-'.strtoupper(substr(md5($proforma->code_proforma), 0, 6));

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Préparer les données pour la vue
            $data = [
                'proforma' => $proforma,
                'entreprise' => $entreprise,
                'code_document' => $code_document,
            ];

            // Générer le PDF
            $pdf = Pdf::loadView('pdf.proforma-detail', $data);
            $pdf->setPaper('A4', 'portrait');

            // Configurer les marges directement via DomPDF (comme pour la liste de clients)
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            // Retourner le PDF pour téléchargement
            return $pdf->download('proforma_'.$proforma->code_proforma.'.pdf');

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF proforma', [
                'id' => $id,
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la génération du PDF'], 500);
        }
    }

    /**
     * Obtenir le commentaire d'impression d'un proforma
     */
    public function getCommentaireImpression($id)
    {
        try {
            $proforma = Proforma::findOrFail($id);

            return response()->json([
                'commentaire_impression' => $proforma->commentaire_impression,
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
     * Mettre à jour le commentaire d'impression d'un proforma
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $proforma = Proforma::findOrFail($id);

            $proforma->update([
                'commentaire_impression' => $request->commentaire_impression,
            ]);

            return response()->json([
                'message' => 'Commentaire d\'impression sauvegardé avec succès',
                'proforma' => $proforma,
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
}
