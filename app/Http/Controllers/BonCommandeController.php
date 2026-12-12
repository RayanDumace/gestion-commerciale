<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\BonCommande;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\LigneBonCommande;
use App\Models\ModePaiement;
use App\Models\ParametreSociete;
use App\Models\StockParEntrepot;
use App\Models\Vendeur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BonCommandeController extends Controller
{
    private const STATUTS_ANNULE = ['annule', 'annulee', 'annulé', 'annulée'];

    private const STATUTS_VALIDE = ['valide', 'validee', 'validé', 'validée'];

    private const STATUTS_CONFIRME = ['confirme', 'confirmé'];

    /**
     * Normalise les statuts du filtre : l'interface envoie "annule" alors que
     * la base stocke "annulee" (même logique pour "valide" et "confirme").
     *
     * @return array<int, string>
     */
    public static function statutsPourFiltre(string $statut): array
    {
        $statutNormalise = Str::lower(Str::ascii($statut));

        return match ($statutNormalise) {
            'annule', 'annulee', 'annuler' => self::STATUTS_ANNULE,
            'valide', 'validee', 'valider' => self::STATUTS_VALIDE,
            'confirme', 'confirmer' => self::STATUTS_CONFIRME,
            default => [$statut],
        };
    }

    /**
     * Afficher la liste des bons de commande
     */
    public function index(Request $request)
    {
        try {
            $query = BonCommande::with([
                'client',
                'commercial',
                'agence',
                'vendeur',
                'bordereauxLivraison',
                'proforma', // Charger la relation proforma pour obtenir le document de référence
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'confirmePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ])
                ->filterByAgency() // Filtre automatique par agence selon le rôle
                ->orderBy('created_at', 'desc');

            // Exclure les agences en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('bons_commande', 'agence_id');
                $valeursAgence = str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValues('agences', $validAgencyIds)
                    : \App\Services\UuidForeignKeyResolver::ids('agences', $validAgencyIds);
                $query->whereIn($colonneAgence, $valeursAgence);
            } else {
                // Si aucune agence valide, ne rien retourner
                $query->whereRaw('1 = 0');
            }

            // Filtres
            if ($request->filled('code_bon_commande')) {
                $query->where('code_bon_commande', 'like', '%'.$request->code_bon_commande.'%');
            }

            if ($request->filled('client')) {
                $query->where(function ($q) use ($request) {
                    $q->where('acheteur', 'like', '%'.$request->client.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($request) {
                            $clientQuery->where('nom', 'like', '%'.$request->client.'%');
                        });
                });
            }

            if ($request->filled('reference_externe')) {
                $query->where('reference_externe', 'like', '%'.$request->reference_externe.'%');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            $user = auth()->user();
            $agenceIdentifier = $request->input('agence_id') ?? $request->input('agence_uuid');
            if ($user && $user->canViewAllAgencies() && $agenceIdentifier) {
                // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
                $agenceId = \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceIdentifier);
                if (in_array($agenceId, $validAgencyIds)) {
                    $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('bons_commande', 'agence_id');
                    $valeurAgence = str_ends_with($colonneAgence, '_uuid')
                        ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $agenceIdentifier)
                        : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceIdentifier);
                    $query->where($colonneAgence, $valeurAgence);
                }
            }

            if ($request->filled('statut')) {
                $query->whereIn('statut', self::statutsPourFiltre((string) $request->statut));
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_bon_commande', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_bon_commande', '<=', $request->date_fin);
            }

            // Filtre pour les bons non convertis
            if ($request->filled('non_converti') && $request->non_converti) {
                $query->where('converti', false);
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
            $bonsCommande = $query->paginate($perPage);

            // Ajouter l'information de livraison pour chaque BC et forcer le calcul des accesseurs
            $bonsCommande->getCollection()->transform(function ($bc) {
                $bc->est_livre = $bc->estLivre();
                $bc->statut_livraison = $bc->statut_livraison; // Accessor
                // Forcer le calcul des accesseurs pour inclure toutes les informations nécessaires
                $bc->cree_par_nom;
                $bc->confirme_par_nom;
                $bc->valide_par_nom;
                $bc->annule_par_nom;
                $bordereauLivre = $bc->bordereauxLivraison()
                    ->where('statut', 'livre')
                    ->first();
                $bc->bordereau_livre = $bordereauLivre ? [
                    'id' => $bordereauLivre->id,
                    'numero_bordereau' => $bordereauLivre->numero_bordereau,
                    'date_livraison' => $bordereauLivre->date_livraison_prevue,
                ] : null;

                return $bc;
            });

            return response()->json($bonsCommande);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des bons de commande', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des bons de commande'], 500);
        }
    }

    /**
     * Afficher un bon de commande spécifique
     */
    public function show($id)
    {
        try {
            $bonCommande = BonCommande::with([
                'client',
                'agence',
                'commercial',
                'vendeur',
                'modePaiement',
                'lignes.article',
                'facture',
            ])->findOrFail($id);

            return response()->json($bonCommande);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement du bon de commande', [
                'bon_commande_id' => $id,
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Bon de commande introuvable'], 404);
        }
    }

    /**
     * Modifier un bon de commande encore éditable.
     */
    public function update(Request $request, BonCommande $bonCommande)
    {
        if (! in_array($bonCommande->statut, ['brouillon', 'en_attente'], true)) {
            return response()->json(['error' => 'Seul un bon de commande en brouillon ou en attente peut être modifié.'], 422);
        }

        $validated = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'client_detail' => 'nullable|string|max:255',
            'agence_id' => 'required|exists:agences,id',
            'commercial_id' => 'nullable|exists:commerciaux,id',
            'vendeur_id' => 'nullable|exists:vendeurs,id',
            'acheteur' => 'nullable|string|max:255',
            'reference_externe' => 'nullable|string|max:255',
            'mode_paiement' => 'required|string|max:255',
            'mode_paiement_id' => 'nullable|exists:mode_paiements,id',
            'date_bon_commande' => 'required|date',
            'date_livraison_souhaitee' => 'nullable|date',
            'remise' => 'nullable|numeric|min:0|max:100',
            'escompte' => 'nullable|numeric|min:0|max:100',
            'tva' => 'nullable|numeric|min:0|max:100',
            'precompte' => 'nullable|numeric|min:0|max:100',
            'acompte' => 'nullable|numeric|min:0',
            'commentaire' => 'nullable|string',
            'commentaire_impression' => 'nullable|string',
            'conditions_paiement' => 'nullable|string',
            'articles' => 'required|array|min:1',
            'articles.*.article_id' => 'nullable|exists:articles,id',
            'articles.*.nom' => 'required|string|max:255',
            'articles.*.description' => 'nullable|string',
            'articles.*.quantite' => 'required|numeric|min:0.01',
            'articles.*.unite' => 'nullable|string|max:50',
            'articles.*.prix_pour' => 'nullable|in:piece,pack',
            'articles.*.multiplicateur' => 'nullable|numeric|min:0.01',
            'articles.*.prix_vente_ht' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($validated, $bonCommande) {
                $facturationTTC = \App\Models\ParametreFacturation::isFacturationTTC();
                $tva = (float) ($validated['tva'] ?? 0);
                $precompte = (float) ($validated['precompte'] ?? 0);
                $totalSaisi = collect($validated['articles'])->sum(
                    fn ($ligne) => (float) $ligne['quantite'] * (float) $ligne['prix_vente_ht']
                );
                $apresRemise = $totalSaisi * (1 - ((float) ($validated['remise'] ?? 0) / 100));
                $apresEscompte = $apresRemise * (1 + ((float) ($validated['escompte'] ?? 0) / 100));
                $diviseurTaxes = 1 + ($tva / 100) + ($precompte / 100);

                if ($facturationTTC) {
                    $montantTTC = $apresEscompte;
                    $montantHT = $diviseurTaxes > 1 ? $montantTTC / $diviseurTaxes : $montantTTC;
                    $totalBrutHT = $diviseurTaxes > 1 ? $totalSaisi / $diviseurTaxes : $totalSaisi;
                } else {
                    $montantHT = $apresEscompte;
                    $montantTTC = $montantHT * $diviseurTaxes;
                    $totalBrutHT = $totalSaisi;
                }
                $montantTVA = $montantHT * ($tva / 100);
                $montantPrecompte = $montantHT * ($precompte / 100);
                $vendeur = ! empty($validated['vendeur_id']) ? Vendeur::find($validated['vendeur_id']) : null;

                $bonCommande->update([
                    ...collect($validated)->except('articles')->all(),
                    'client_detail' => $validated['client_id'] ? null : ($validated['client_detail'] ?? null),
                    'vendeur' => $vendeur ? trim($vendeur->prenom.' '.$vendeur->nom) : null,
                    'total_ht' => $montantHT,
                    'montant_ht' => $montantHT,
                    'montant_tva' => $montantTVA,
                    'montant_precompte' => $montantPrecompte,
                    'montant_ttc' => $montantTTC,
                    'total_ttc' => $montantTTC,
                ]);

                $bonCommande->lignes()->delete();
                foreach ($validated['articles'] as $ligne) {
                    $quantite = (float) $ligne['quantite'];
                    $prixSaisi = (float) $ligne['prix_vente_ht'];
                    $totalLigneSaisi = $quantite * $prixSaisi;
                    if ($facturationTTC) {
                        $totalLigneTTC = $totalLigneSaisi;
                        $totalLigneHT = $diviseurTaxes > 1 ? $totalLigneTTC / $diviseurTaxes : $totalLigneTTC;
                        $prixVenteHT = $quantite > 0 ? $totalLigneHT / $quantite : 0;
                    } else {
                        $prixVenteHT = $prixSaisi;
                        $totalLigneHT = $totalLigneSaisi;
                        $totalLigneTTC = $totalLigneHT * $diviseurTaxes;
                    }
                    $bonCommande->lignes()->create([
                        ...$ligne,
                        'prix_vente_ht' => $prixVenteHT,
                        'type_unite' => $ligne['prix_pour'] ?? 'piece',
                        'multiplicateur' => $ligne['multiplicateur'] ?? 1,
                        'remise' => 0,
                        'taux_tva' => 0,
                        'total_ligne_ht' => $totalLigneHT,
                        'total_ligne_ttc' => $totalLigneTTC,
                    ]);
                }
            });

            $bonCommande->load(['client', 'agence', 'commercial', 'vendeur', 'lignes.article']);

            return response()->json([
                'message' => 'Bon de commande modifié avec succès.',
                'bon_commande' => $bonCommande,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors de la modification du bon de commande', [
                'bon_commande_id' => $bonCommande->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'La modification du bon de commande a échoué.'], 500);
        }
    }

    /**
     * Créer un nouveau bon de commande
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'client_type' => 'required|in:client,comptoir',
                'client_id' => 'required_if:client_type,client|nullable|exists:clients,id',
                'client_detail' => 'required_if:client_type,comptoir|nullable|string',
                'agence_id' => 'required|exists:agences,id',
                'commercial_id' => 'nullable|exists:commerciaux,id',
                'acheteur' => 'nullable|string',
                'vendeur_id' => 'nullable|exists:vendeurs,id',
                'mode_paiement' => 'required|string',
                'mode_paiement_id' => 'nullable|exists:mode_paiements,id',
                'remise' => 'nullable|numeric|min:0|max:100',
                'escompte' => 'nullable|numeric|min:0|max:100',
                'tva' => 'nullable|numeric|min:0|max:100',
                'precompte' => 'nullable|numeric|min:0|max:100',
                'acompte' => 'nullable|numeric|min:0',
                'date_livraison_souhaitee' => 'nullable|date',
                'commentaire' => 'nullable|string',
                'reference_externe' => 'nullable|string',
                'articles' => 'required|array|min:1',
                'articles.*.article_id' => 'nullable|exists:articles,id',
                'articles.*.nom' => 'required|string',
                'articles.*.quantite' => 'required|numeric|min:0.01',
                'articles.*.unite' => 'nullable|string',
                'articles.*.prix_pour' => 'nullable|in:piece,pack',
                'articles.*.multiplicateur' => 'nullable|numeric|min:0.01',
                'articles.*.prix_vente_ht' => 'required|numeric|min:0',
            ]);

            // Récupérer le vendeur
            $vendeur = $validated['vendeur_id'] ? Vendeur::find($validated['vendeur_id']) : null;
            $nomVendeur = $vendeur ? $vendeur->prenom.' '.$vendeur->nom : 'Non spécifié';

            // Vérifier le mode de facturation (HT ou TTC)
            $facturationTTC = \App\Models\ParametreFacturation::isFacturationTTC();

            // Récupérer la TVA globale (elle est utilisée pour toutes les lignes)
            $tvaGlobal = $validated['tva'] ?? 0;
            $precompteGlobal = $validated['precompte'] ?? 0;

            // Calculer les totaux (sans remises et TVA individuelles)
            // Note : Les prix en DB sont déjà pour un pack de 24 pièces
            $totalHT = 0;

            foreach ($request->articles as $articleData) {
                $quantite = $articleData['quantite'];
                $prixSaisi = $articleData['prix_vente_ht']; // Peut être HT ou TTC selon le paramètre
                $prixPour = $articleData['prix_pour'] ?? 'pack';
                $multiplicateur = floatval($articleData['multiplicateur'] ?? 1);

                if ($facturationTTC) {
                    // Mode TTC : le prix saisi est TTC (inclut HT + TVA + Précompte)
                    $montantTTCBrut = $quantite * $prixSaisi;
                    // Calculer le HT à partir du TTC
                    // En mode TTC, le TTC inclut HT + TVA + Précompte
                    // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
                    $tauxTVA = $tvaGlobal / 100; // Utiliser la TVA globale
                    $tauxPrecompte = $precompteGlobal / 100;
                    $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                    if ($tauxTotal > 1) {
                        $montantLigneHT = $montantTTCBrut / $tauxTotal;
                    } else {
                        $montantLigneHT = $montantTTCBrut;
                    }
                    $prixVenteHT = $montantLigneHT / $quantite; // Prix unitaire HT calculé
                } else {
                    // Mode HT : le prix saisi est HT (comportement actuel)
                    $montantLigneHT = $quantite * $prixSaisi;
                    $prixVenteHT = $prixSaisi; // Prix unitaire HT (saisi tel quel)
                }

                $totalHT += $montantLigneHT;
            }

            if ($facturationTTC) {
                // Mode TTC : calculer depuis les totaux TTC des lignes
                $totalTTCBrut = 0;
                foreach ($request->articles as $articleData) {
                    $quantite = $articleData['quantite'];
                    $prixSaisi = $articleData['prix_vente_ht']; // TTC
                    $totalTTCBrut += $quantite * $prixSaisi;
                }

                // Appliquer remise et escompte sur le TTC
                $remiseGlobale = $totalTTCBrut * (($validated['remise'] ?? 0) / 100);
                $totalApresRemiseTTC = $totalTTCBrut - $remiseGlobale;
                $escompteGlobal = $totalApresRemiseTTC * (($validated['escompte'] ?? 0) / 100);
                $montantTTC = $totalApresRemiseTTC + $escompteGlobal;

                // Calculer le HT à partir du TTC net
                $tauxTVA = ($validated['tva'] ?? 0) / 100;
                $tauxPrecompte = ($validated['precompte'] ?? 0) / 100;
                $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                if ($tauxTotal > 1) {
                    $montantHT = $montantTTC / $tauxTotal;
                } else {
                    $montantHT = $montantTTC;
                }

                // Calculer TVA et précompte sur le HT (pour affichage)
                $montantTVA = $montantHT * $tauxTVA;
                $totalPrecompte = $montantHT * $tauxPrecompte;
                $totalHT = $montantHT;
            } else {
                // Mode HT : comportement actuel
                // Appliquer remise et escompte globaux
                $remiseGlobale = $totalHT * (($validated['remise'] ?? 0) / 100);
                $totalApresRemise = $totalHT - $remiseGlobale;
                $escompteGlobal = $totalApresRemise * (($validated['escompte'] ?? 0) / 100);
                $montantHT = $totalApresRemise - $escompteGlobal;

                // Calculer TVA et précompte globaux (précompte AJOUTÉ)
                $montantTVA = $montantHT * (($validated['tva'] ?? 0) / 100);
                $totalPrecompte = $montantHT * (($validated['precompte'] ?? 0) / 100);
                $montantTTC = $montantHT + $montantTVA + $totalPrecompte; // Précompte ajouté
            }

            // Créer le bon de commande
            $bonCommandeData = [
                'reference_externe' => $validated['reference_externe'] ?? null,
                'client_id' => $validated['client_type'] === 'comptoir' ? null : $validated['client_id'],
                'client_detail' => $validated['client_type'] === 'comptoir' ? $validated['client_detail'] : null,
                'agence_id' => $validated['agence_id'],
                'commercial_id' => $validated['commercial_id'],
                'acheteur' => $validated['acheteur'] ?? 'Non spécifié',
                'vendeur_id' => $validated['vendeur_id'],
                'vendeur' => $nomVendeur,
                'mode_paiement' => $validated['mode_paiement'],
                'mode_paiement_id' => $validated['mode_paiement_id'],
                'remise' => $validated['remise'] ?? 0,
                'escompte' => $validated['escompte'] ?? 0,
                'tva' => $validated['tva'] ?? 0,
                'precompte' => $validated['precompte'] ?? 0,
                'acompte' => $validated['acompte'] ?? 0,
                'total_ht' => $totalHT,
                'montant_ht' => $montantHT,
                'montant_tva' => $montantTVA,
                'montant_precompte' => $totalPrecompte,
                'montant_ttc' => $montantTTC,
                'total_ttc' => $montantTTC,
                'date_bon_commande' => now(),
                'date_livraison_souhaitee' => $validated['date_livraison_souhaitee'] ?? null,
                'commentaire' => $validated['commentaire'],
                'statut' => 'brouillon',
            ];

            // Ajouter created_by seulement si le champ existe dans la table
            if (Schema::hasColumn('bons_commande', 'created_by') && Auth::check()) {
                $bonCommandeData['created_by'] = Auth::id(); // L'utilisateur connecté qui crée le document
            }

            $bonCommande = BonCommande::create($bonCommandeData);

            // Créer les lignes (sans remise ni TVA individuelles)
            foreach ($request->articles as $articleData) {
                $quantite = $articleData['quantite'];
                $prixSaisi = $articleData['prix_vente_ht']; // Peut être HT ou TTC selon le paramètre
                $prixPour = $articleData['prix_pour'] ?? 'pack';
                $multiplicateur = floatval($articleData['multiplicateur'] ?? 1);

                if ($facturationTTC) {
                    // Mode TTC : le prix saisi est TTC (inclut HT + TVA + Précompte)
                    $montantTTCBrut = $quantite * $prixSaisi;
                    // Calculer le HT à partir du TTC
                    // En mode TTC, le TTC inclut HT + TVA + Précompte
                    // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
                    $tauxTVA = $tvaGlobal / 100; // Utiliser la TVA globale
                    $tauxPrecompte = $precompteGlobal / 100;
                    $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                    if ($tauxTotal > 1) {
                        $totalLigneHT = $montantTTCBrut / $tauxTotal;
                    } else {
                        $totalLigneHT = $montantTTCBrut;
                    }
                    $prixVenteHT = $totalLigneHT / $quantite; // Prix unitaire HT calculé
                } else {
                    // Mode HT : le prix saisi est HT (comportement actuel)
                    $totalLigneHT = $quantite * $prixSaisi;
                    $prixVenteHT = $prixSaisi; // Prix unitaire HT (saisi tel quel)
                }

                // Déterminer type_unite à partir de prix_pour
                // Si prix_pour = 'pack', alors la quantité est en packs (type_unite = 'pack')
                // Si prix_pour = 'piece', alors la quantité est en pièces (type_unite = 'piece')
                $typeUnite = $prixPour === 'pack' ? 'pack' : 'piece';

                LigneBonCommande::create([
                    'bon_commande_id' => $bonCommande->id,
                    'article_id' => $articleData['article_id'] ?? null,
                    'nom' => $articleData['nom'],
                    'description' => $articleData['description'] ?? null,
                    'quantite' => $articleData['quantite'],
                    'unite' => $articleData['unite'] ?? null,
                    'type_unite' => $typeUnite, // ✨ Ajouter type_unite basé sur prix_pour
                    'prix_pour' => $prixPour,
                    'multiplicateur' => $multiplicateur,
                    'prix_vente_ht' => $prixVenteHT, // Toujours stocker le prix HT (calculé ou saisi)
                    'remise' => 0, // Remise globale uniquement
                    'taux_tva' => 0, // TVA globale uniquement
                    'total_ligne_ht' => $totalLigneHT,
                    'total_ligne_ttc' => $totalLigneHT, // Le TTC sera calculé globalement
                ]);
            }

            DB::commit();

            // Vérifier que created_by est bien enregistré
            $createdByFromDb = DB::table('bons_commande')->where('id', $bonCommande->id)
                ->value(\App\Services\UuidForeignKeyResolver::columnFor('bons_commande', 'created_by'));
            Log::info('Bon de commande créé avec succès', [
                'id' => $bonCommande->id,
                'code_bon_commande' => $bonCommande->code_bon_commande,
                'created_by_in_data' => $bonCommandeData['created_by'] ?? 'NOT SET',
                'created_by_in_model' => $bonCommande->created_by,
                'created_by_from_db' => $createdByFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('bons_commande', 'created_by'),
            ]);

            \App\Models\ActivityLog::log(
                action: 'created',
                user: auth()->user(),
                model: $bonCommande,
                description: "Bon de commande créé ({$bonCommande->code_bon_commande})",
                properties: ['code_bon_commande' => $bonCommande->code_bon_commande]
            );

            // Recharger le bon de commande avec toutes les relations nécessaires pour l'affichage
            $bonCommande->refresh();
            $bonCommande->load([
                'lignes',
                'client',
                'agence',
                'commercial',
                'proforma', // Charger la relation proforma pour obtenir le document de référence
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

            Log::info('Bon de commande après rechargement avec relations', [
                'bon_commande_id' => $bonCommande->id,
                'proforma_id' => $bonCommande->proforma_id,
                'reference_externe' => $bonCommande->reference_externe,
                'created_by' => $bonCommande->created_by,
                'cree_par_nom' => $bonCommande->cree_par_nom,
                'creePar_loaded' => $bonCommande->relationLoaded('creePar'),
                'proforma_loaded' => $bonCommande->relationLoaded('proforma'),
            ]);

            return response()->json([
                'message' => 'Bon de commande créé avec succès',
                'bon_commande' => $bonCommande,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            Log::error('Erreur de validation lors de la création du bon de commande', [
                'erreurs' => $e->errors(),
                'donnees' => $request->all(),
            ]);

            return response()->json([
                'error' => 'Erreur de validation',
                'message' => 'Les données fournies ne sont pas valides',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création du bon de commande', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'fichier' => $e->getFile(),
                'ligne' => $e->getLine(),
                'donnees' => $request->all(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la création du bon de commande',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Confirmer un bon de commande (brouillon ou en_attente → confirmé)
     */
    public function confirmer($id)
    {
        try {
            $bonCommande = BonCommande::findOrFail($id);

            if (! in_array($bonCommande->statut, ['brouillon', 'en_attente'])) {
                return response()->json(['error' => 'Seul un bon de commande en brouillon ou en attente peut être confirmé'], 400);
            }

            // Vérifier l'authentification
            if (! Auth::check()) {
                return response()->json(['error' => 'Utilisateur non authentifié'], 401);
            }

            $userId = Auth::id();
            $bonCommande->confirmer($userId);

            // Recharger le bon de commande avec toutes les relations nécessaires pour l'affichage
            $bonCommande->refresh();
            $bonCommande->load([
                'lignes',
                'client',
                'agence',
                'commercial',
                'proforma', // Charger la relation proforma pour obtenir le document de référence
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'confirmePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $bonCommande,
                description: "Bon de commande confirmé ({$bonCommande->code_bon_commande})",
                properties: ['code_bon_commande' => $bonCommande->code_bon_commande]
            );

            Log::info('Bon de commande confirmé', [
                'bon_commande_id' => $id,
                'code_bon_commande' => $bonCommande->code_bon_commande,
                'confirme_par' => $bonCommande->confirme_par,
                'confirme_par_nom' => $bonCommande->confirme_par_nom,
                'confirmePar_loaded' => $bonCommande->relationLoaded('confirmePar'),
            ]);

            return response()->json([
                'message' => 'Bon de commande confirmé avec succès',
                'bon_commande' => $bonCommande,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la confirmation du bon de commande', [
                'bon_commande_id' => $id,
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Valider un bon de commande (confirmé → validé)
     * Déduit automatiquement le stock de l'agence
     */
    public function valider($id)
    {
        try {
            $bonCommande = BonCommande::with('lignes')->findOrFail($id);

            if ($bonCommande->statut !== 'confirme') {
                return response()->json([
                    'error' => 'Seul un bon de commande confirmé peut être validé',
                ], 400);
            }

            $bonCommande->valider();
            $bonCommande->refresh();

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $bonCommande,
                description: "Bon de commande validé ({$bonCommande->code_bon_commande})",
                properties: ['code_bon_commande' => $bonCommande->code_bon_commande]
            );

            // Vérifier que valide_par est bien enregistré
            $valideParFromDb = DB::table('bons_commande')->where('id', $bonCommande->id)
                ->value(\App\Services\UuidForeignKeyResolver::columnFor('bons_commande', 'valide_par'));
            Log::info('Bon de commande validé', [
                'bon_commande_id' => $id,
                'code_bon_commande' => $bonCommande->code_bon_commande,
                'valide_par_in_model' => $bonCommande->valide_par,
                'valide_par_from_db' => $valideParFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('bons_commande', 'valide_par'),
            ]);

            // Recharger le bon de commande avec toutes les relations nécessaires pour l'affichage
            $bonCommande->refresh();
            $bonCommande->load([
                'lignes',
                'client',
                'agence',
                'commercial',
                'proforma', // Charger la relation proforma pour obtenir le document de référence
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

            Log::info('Bon de commande après validation et rechargement', [
                'bon_commande_id' => $bonCommande->id,
                'code_bon_commande' => $bonCommande->code_bon_commande,
                'proforma_id' => $bonCommande->proforma_id,
                'reference_externe' => $bonCommande->reference_externe,
                'cree_par_nom' => $bonCommande->cree_par_nom,
                'valide_par' => $bonCommande->valide_par,
                'valide_par_nom' => $bonCommande->valide_par_nom,
                'validePar_loaded' => $bonCommande->relationLoaded('validePar'),
                'proforma_loaded' => $bonCommande->relationLoaded('proforma'),
            ]);

            return response()->json([
                'message' => 'Bon de commande validé avec succès',
                'bon_commande' => $bonCommande,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la validation du bon de commande', [
                'bon_commande_id' => $id,
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la validation du bon de commande',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Annuler un bon de commande
     * Seul un BC en brouillon ou en_attente peut être annulé
     */
    public function annuler(Request $request, $id)
    {
        try {
            $bonCommande = BonCommande::findOrFail($id);

            // Seul un BC en brouillon ou en_attente peut être annulé
            if (! in_array($bonCommande->statut, ['brouillon', 'en_attente'])) {
                return response()->json([
                    'error' => 'Seul un bon de commande en brouillon ou en attente peut être annulé. Les BC confirmés doivent passer par un processus de gestion de stock.',
                ], 400);
            }

            $validated = $request->validate([
                'motif' => 'required|string',
            ]);

            $bonCommande->annuler($validated['motif']);
            $bonCommande->refresh();

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $bonCommande,
                description: "Bon de commande annulé ({$bonCommande->code_bon_commande})",
                properties: ['code_bon_commande' => $bonCommande->code_bon_commande]
            );

            // Vérifier que annule_par est bien enregistré
            $annuleParFromDb = DB::table('bons_commande')->where('id', $bonCommande->id)
                ->value(\App\Services\UuidForeignKeyResolver::columnFor('bons_commande', 'annule_par'));
            Log::info('Bon de commande annulé', [
                'bon_commande_id' => $id,
                'code_bon_commande' => $bonCommande->code_bon_commande,
                'annule_par_in_model' => $bonCommande->annule_par,
                'annule_par_from_db' => $annuleParFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('bons_commande', 'annule_par'),
            ]);

            // Recharger le bon de commande avec toutes les relations nécessaires pour l'affichage
            $bonCommande->refresh();
            $bonCommande->load([
                'lignes',
                'client',
                'agence',
                'commercial',
                'proforma', // Charger la relation proforma pour obtenir le document de référence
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

            Log::info('Bon de commande après annulation et rechargement', [
                'bon_commande_id' => $bonCommande->id,
                'code_bon_commande' => $bonCommande->code_bon_commande,
                'proforma_id' => $bonCommande->proforma_id,
                'reference_externe' => $bonCommande->reference_externe,
                'cree_par_nom' => $bonCommande->cree_par_nom,
                'annule_par' => $bonCommande->annule_par,
                'annule_par_nom' => $bonCommande->annule_par_nom,
                'annulePar_loaded' => $bonCommande->relationLoaded('annulePar'),
                'proforma_loaded' => $bonCommande->relationLoaded('proforma'),
            ]);

            return response()->json([
                'message' => 'Bon de commande annulé avec succès',
                'bon_commande' => $bonCommande,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'annulation du bon de commande', [
                'bon_commande_id' => $id,
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de l\'annulation du bon de commande'], 500);
        }
    }

    /**
     * Obtenir les statistiques des bons de commande
     */
    public function statistiques(Request $request)
    {
        try {
            $query = BonCommande::query();

            if ($request->filled('agence_id')) {
                $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('bons_commande', 'agence_id');
                $valeurAgence = str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $request->agence_id)
                    : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $request->agence_id);
                $query->where($colonneAgence, $valeurAgence);
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_bon_commande', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_bon_commande', '<=', $request->date_fin);
            }

            $stats = [
                'total_bons_commande' => $query->count(),
                'total_brouillon' => (clone $query)->where('statut', 'brouillon')->count(),
                'total_confirme' => (clone $query)->whereIn('statut', self::STATUTS_CONFIRME)->count(),
                'total_valide' => (clone $query)->whereIn('statut', self::STATUTS_VALIDE)->count(),
                'total_annule' => (clone $query)->whereIn('statut', self::STATUTS_ANNULE)->count(),
                'total_convertis' => (clone $query)->where('converti', true)->count(),
                'montant_total_ht' => (clone $query)->whereNotIn('statut', self::STATUTS_ANNULE)->sum('montant_ht'),
                'montant_total_ttc' => (clone $query)->whereNotIn('statut', self::STATUTS_ANNULE)->sum('montant_ttc'),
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
     * Obtenir les articles disponibles pour une agence spécifique
     */
    public function getArticlesParAgence(Request $request)
    {
        try {
            $agenceIdentifier = $request->input('agence_id') ?? $request->input('agence_uuid');

            if (! $agenceIdentifier) {
                return response()->json(['error' => 'L\'ID de l\'agence est requis'], 400);
            }

            $agenceId = \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceIdentifier);

            // Récupérer les stocks avec les articles pour l'agence spécifiée
            $colonneEntrepot = \App\Services\UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_id');
            $valeurEntrepot = str_ends_with($colonneEntrepot, '_uuid')
                ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $agenceIdentifier)
                : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceIdentifier);

            $stocks = StockParEntrepot::with(['article.categorie', 'entrepot'])
                ->where($colonneEntrepot, $valeurEntrepot)
                ->where('stock_actuel', '>', 0) // Seulement les articles en stock
                ->get();

            // Transformer les stocks en articles avec toutes les informations nécessaires
            $articles = $stocks->filter(function ($stock) {
                return $stock->article !== null; // Filtrer les stocks sans article
            })->map(function ($stock) {
                return [
                    'id' => $stock->article->id,
                    'code' => $stock->article->code,
                    'nom' => $stock->article->nom,
                    'unite' => $stock->article->unite,
                    'conditionnement' => $stock->article->conditionnement_nom,
                    'conditionnement_nom' => $stock->article->conditionnement_nom,
                    'conditionnement_libelle' => $stock->article->conditionnement_libelle,
                    'conditionnement_multiplicateur' => $stock->article->conditionnement_multiplicateur,
                    'sous_conditionnement_nom' => $stock->article->sous_conditionnement_nom,
                    'sous_conditionnement_libelle' => $stock->article->sous_conditionnement_libelle,
                    'sous_conditionnement_multiplicateur' => $stock->article->sous_conditionnement_multiplicateur,
                    'prix_vente_ht' => $stock->article->prix_detailant ?? $stock->article->prix_grossiste ?? 0,
                    'prix_grossiste' => $stock->article->prix_grossiste ?? 0,
                    'prix_detailant' => $stock->article->prix_detailant ?? 0,
                    'prix_relationnel' => $stock->article->prix_relationnel ?? 0,
                    'prix_passager' => $stock->article->prix_passager ?? 0,
                    'prix_supermarche' => $stock->article->prix_supermarche ?? 0,
                    'prix_caviste' => $stock->article->prix_caviste ?? 0,
                    'prix_special' => $stock->article->prix_special ?? 0,
                    'stock_actuel' => $stock->stock_actuel,
                    'taux_tva' => 19.25, // Taux de TVA par défaut
                ];
            })->sortBy('nom')->values()->all();

            Log::info('Articles chargés pour l\'agence', [
                'agence_id' => $agenceId,
                'nombre_articles' => count($articles),
            ]);

            return response()->json($articles);

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des articles par agence', [
                'agence_id' => $request->input('agence_id'),
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des articles',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les données pour les dropdowns
     */
    public function getData()
    {
        try {
            // Charger les clients avec leurs taux TVA et précompte
            $clients = Client::with(['tauxTva', 'tauxPrecompte'])->select(['id', 'nom', 'code', 'taux_tva_id', 'taux_precompte_id']);
            if (Schema::hasColumn('clients', 'actif')) {
                $clients = $clients->where('actif', true);
            }

            $commerciaux = Commercial::select(['id', 'nom', 'prenom']);
            if (Schema::hasColumn('commerciaux', 'actif')) {
                $commerciaux = $commerciaux->where('actif', true);
            }

            $vendeurs = Vendeur::select(['id', 'nom', 'prenom']);
            if (Schema::hasColumn('vendeurs', 'actif')) {
                $vendeurs = $vendeurs->where('actif', true);
            }

            $modesPaiement = ModePaiement::select(['id', 'libelle']);
            if (Schema::hasColumn('mode_paiements', 'actif')) {
                $modesPaiement = $modesPaiement->where('actif', true);
            }

            $articles = Article::select(['id', 'code', 'nom', 'prix_detailant as prix_vente_ht', 'unite']);
            if (Schema::hasColumn('articles', 'actif')) {
                $articles = $articles->where('actif', true);
            }

            $articlesData = $articles->get()->map(function ($article) {
                $article->taux_tva = 19.25; // TVA par défaut

                return $article;
            });

            return response()->json([
                'clients' => $clients->get(),
                'agences' => Agence::where('type_agence', 'agence')->excludeConstruction()->get(['id', 'libelle', 'ville_id', 'type_agence']),
                'commerciaux' => $commerciaux->get(),
                'vendeurs' => $vendeurs->get(),
                'modes_paiement' => $modesPaiement->get(),
                'articles' => $articlesData,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des données', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des données'], 500);
        }
    }

    /**
     * Générer le PDF d'un bon de commande
     */
    public function pdf($id)
    {
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Charger le bon de commande avec toutes ses relations
            $bonCommande = BonCommande::with([
                'client',
                'agence',
                'commercial',
                'vendeur',
                'modePaiement',
                'lignes.article.categorie',
            ])->findOrFail($id);

            // Créer le log pour avoir un code document unique
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export PDF bon de commande ({$bonCommande->code_bon_commande})",
                properties: [
                    'bon_commande_id' => $bonCommande->id,
                    'code_bon_commande' => $bonCommande->code_bon_commande,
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
            $entreprise = ParametreSociete::first();

            if (! $entreprise) {
                Log::error('ParametreSociete non trouvé pour PDF bon de commande', [
                    'bon_commande_id' => $id,
                ]);

                return response()->json([
                    'error' => 'Configuration entreprise manquante',
                ], 500);
            }

            // Vérifier que le bon de commande a des lignes
            if (! $bonCommande->lignes || $bonCommande->lignes->isEmpty()) {
                Log::warning('Bon de commande sans lignes pour PDF', [
                    'bon_commande_id' => $id,
                    'code_bon_commande' => $bonCommande->code_bon_commande,
                ]);
            }

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.bon-commande-detail', [
                'bonCommande' => $bonCommande,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Configuration du PDF
            $pdf->setPaper('a4', 'portrait');

            // Configurer les marges directement via DomPDF (comme pour la liste de clients)
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            // Nom du fichier avec code document
            $filename = 'bon_commande_'.$codeDocument.'.pdf';

            // Télécharger le PDF
            return $pdf->download($filename);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Bon de commande non trouvé pour PDF', [
                'bon_commande_id' => $id,
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'error' => 'Bon de commande non trouvé',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Erreur génération PDF bon de commande', [
                'bon_commande_id' => $id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Retourner une réponse JSON avec le code d'erreur approprié
            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer le PDF de la liste des bons de commande filtrés
     */
    public function pdfListe(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = BonCommande::with(['client', 'agence', 'commercial', 'lignes.article'])
                ->orderBy('created_at', 'desc');

            // Appliquer les filtres
            if ($request->filled('code_bon_commande')) {
                $query->where('code_bon_commande', 'like', '%'.$request->code_bon_commande.'%');
            }

            if ($request->filled('client')) {
                $query->where(function ($q) use ($request) {
                    $q->where('acheteur', 'like', '%'.$request->client.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($request) {
                            $clientQuery->where('nom', 'like', '%'.$request->client.'%');
                        });
                });
            }

            if ($request->filled('agence_id')) {
                $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('bons_commande', 'agence_id');
                $valeurAgence = str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $request->agence_id)
                    : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $request->agence_id);
                $query->where($colonneAgence, $valeurAgence);
            }

            if ($request->filled('statut') && $request->statut !== '') {
                $query->whereIn('statut', self::statutsPourFiltre((string) $request->statut));
            }

            if ($request->filled('reference_externe')) {
                $query->where('reference_externe', 'like', '%'.$request->reference_externe.'%');
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_bon_commande', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_bon_commande', '<=', $request->date_fin);
            }

            $bonsCommande = $query->get();

            // Calculer les statistiques
            $statistiques = [
                'total' => $bonsCommande->count(),
                'brouillon' => $bonsCommande->where('statut', 'brouillon')->count(),
                'confirme' => $bonsCommande->whereIn('statut', self::STATUTS_CONFIRME)->count(),
                'valide' => $bonsCommande->whereIn('statut', self::STATUTS_VALIDE)->count(),
                'annule' => $bonsCommande->whereIn('statut', self::STATUTS_ANNULE)->count(),
                'montant_total' => $bonsCommande->whereNotIn('statut', self::STATUTS_ANNULE)->sum('total_ttc'),
            ];

            $note = $request->input('note');
            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-bons-commande', [
                'bonsCommande' => $bonsCommande,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');

            // Configurer les marges directement via DomPDF (comme pour la liste de clients)
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            $filename = 'liste_bons_commande_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste BC', [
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
     * Obtenir le commentaire d'impression
     */
    public function getCommentaireImpression($id)
    {
        try {
            $bonCommande = BonCommande::findOrFail($id);

            return response()->json([
                'commentaire_impression' => $bonCommande->commentaire_impression,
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
     * Mettre à jour le commentaire d'impression
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $bonCommande = BonCommande::findOrFail($id);

            $bonCommande->update([
                'commentaire_impression' => $request->commentaire_impression,
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $bonCommande,
                description: "Bon de commande modifié ({$bonCommande->code_bon_commande})",
                properties: ['code_bon_commande' => $bonCommande->code_bon_commande]
            );

            return response()->json([
                'message' => 'Commentaire sauvegardé avec succès',
                'bonCommande' => $bonCommande,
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
}
