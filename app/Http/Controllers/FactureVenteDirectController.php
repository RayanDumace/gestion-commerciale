<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Client;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneSortieStock;
use App\Models\ModePaiement;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use App\Models\ParametreFacturation;
use App\Models\SortieStock;
use App\Services\ComptabilisationService;
use App\Services\ConditionnementResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class FactureVenteDirectController extends Controller
{
    //
    public function index()
    {
        // Récupérer tous les articles avec leurs stocks par agence
        // Exclure les entrepôts en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $stocksQuery = \App\Models\StockParEntrepot::with(['article.categorie', 'entrepot'])
            ->filterByAgency('entrepot_id') // Filtre automatique par agence selon le rôle
            ->where('stock_actuel', '>', 0);

        if (! empty($validAgencyIds)) {
            $stocksQuery->whereIn('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            $stocksQuery->whereRaw('1 = 0');
        }

        $stocks = $stocksQuery->get()
            ->map(function ($stock) {
                return [
                    'id' => $stock->article->id,
                    'code' => $stock->article->code,
                    'nom' => $stock->article->nom,
                    'description' => $stock->article->description,
                    'unite' => $stock->article->unite,
                    'conditionnement' => $stock->article->conditionnement,
                    'conditionnement_libelle' => $stock->article->conditionnement_libelle,
                    'conditionnement_multiplicateur' => $stock->article->conditionnement_multiplicateur,
                    'prix_vente_ht' => $stock->article->prix_vente_ht,
                    'taux_tva' => $stock->article->taux_tva,
                    'stock_actuel' => $stock->stock_actuel,
                    'stock_min' => $stock->stock_min,
                    'stock_max' => $stock->stock_max,
                    'seuil_alerte' => $stock->seuil_alerte,
                    'agence_id' => $stock->entrepot_id,
                    'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id),
                    'agence_nom' => $stock->entrepot ? $stock->entrepot->libelle : null,
                    'categorie' => $stock->article->categorie ? [
                        'id' => $stock->article->categorie->id,
                        'nom' => $stock->article->categorie->nom,
                    ] : null,
                    'actif' => $stock->article->actif,
                ];
            })
            ->filter(function ($article) {
                return $article['actif']; // Seulement les articles actifs
            })
            ->values();

        return $stocks;
    }

    /**
     * Afficher la liste des factures avec filtres
     */
    public function listFactures(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        $query = FactureVenteDirect::with([
            'client.tauxTva',
            'client.tauxPrecompte',
            'commercial',
            'agence',
            'vendeur',
            'creePar' => function ($query) {
                $query->with('authenticatable');
            },
            'annulePar' => function ($query) {
                $query->with('authenticatable');
            },
            'validePar' => function ($query) {
                $query->with('authenticatable');
            },
        ])
            ->filterByAgency() // Filtre automatique par agence selon le rôle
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
        if ($request->filled('code_facture')) {
            $query->where('code_facture', 'like', '%'.$request->code_facture.'%');
        }

        if ($request->filled('client')) {
            $query->where(function ($q) use ($request) {
                $q->where('acheteur', 'like', '%'.$request->client.'%')
                    ->orWhereHas('client', function ($clientQuery) use ($request) {
                        $clientQuery->where('nom', 'like', '%'.$request->client.'%');
                    });
            });
        }

        if ($request->filled('commercial')) {
            $query->whereHas('commercial', function ($q) use ($request) {
                $q->where('nom', 'like', '%'.$request->commercial.'%');
            });
        }

        // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
        $user = Auth::user();
        $agenceId = $request->input('agence_id');
        $agenceUuid = $request->input('agence_uuid');
        if (! $agenceId && $agenceUuid) {
            $agenceId = \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceUuid);
        }
        if ($user && $user->canViewAllAgencies() && $agenceId) {
            // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
            if (in_array((int) $agenceId, array_map('intval', $validAgencyIds), true)) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            }
        }

        if ($request->filled('vendeur')) {
            $query->where('vendeur', 'like', '%'.$request->vendeur.'%');
        }

        if ($request->filled('article')) {
            $query->whereHas('lignes.article', function ($q) use ($request) {
                $q->where('nom', 'like', '%'.$request->article.'%');
            });
        }

        if ($request->filled('tva')) {
            $query->whereHas('lignes', function ($q) use ($request) {
                $q->where('tva', $request->tva);
            });
        }

        if ($request->filled('remise')) {
            $query->whereHas('lignes', function ($q) use ($request) {
                $q->where('remise', $request->remise);
            });
        }

        if ($request->filled('mode_paiement')) {
            $query->where('mode_paiement', $request->mode_paiement);
        }

        if ($request->filled('total_ht_min')) {
            $query->where('total_ht', '>=', $request->total_ht_min);
        }

        if ($request->filled('total_ttc_min')) {
            $query->where('total_ttc', '>=', $request->total_ttc_min);
        }

        if ($request->filled('total_ttc_max')) {
            $query->where('total_ttc', '<=', $request->total_ttc_max);
        }

        if ($request->filled('date_debut')) {
            $query->whereDate(DB::raw('COALESCE(date_facture, created_at)'), '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate(DB::raw('COALESCE(date_facture, created_at)'), '<=', $request->date_fin);
        }

        // Filtre par statut
        if ($request->filled('statut') && $request->statut !== '') {
            $query->where('statut', $request->statut);
        }

        // Filtre pour exclure les annulées (compatibilité avec l'ancien système)
        if ($request->filled('exclure_annulee') && $request->exclure_annulee) {
            $query->whereNotIn('statut', ['annulée', 'annulee']);
        }

        // Filtre par conversion
        if ($request->filled('converti') && $request->converti !== '') {
            if ($request->converti === 'oui') {
                // Afficher toutes les factures converties (peu importe le statut)
                $query->where('converti', 'oui');
            } elseif ($request->converti === 'non') {
                // Afficher les proformas non convertis (en brouillon)
                $query->where('statut', 'brouillon')
                    ->where(function ($q) {
                        $q->where('converti', 'non')
                            ->orWhereNull('converti');
                    });
            }
        } else {
            // Par défaut, afficher les proformas (factures en brouillon)
            if ($request->filled('type_facture') && $request->type_facture === 'proforma') {
                $query->where('statut', 'brouillon');
            }
        }

        $stats = $this->statistiquesFactures($query);

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $factures = $query->paginate($perPage);

        $data = $factures->getCollection()
            ->map(fn (FactureVenteDirect $facture) => $this->payloadFactureListe($facture))
            ->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $factures->currentPage(),
                'last_page' => $factures->lastPage(),
                'per_page' => $factures->perPage(),
                'total' => $factures->total(),
                'from' => $factures->firstItem(),
                'to' => $factures->lastItem(),
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Payload léger d'une facture pour l'écran de consultation.
     *
     * @return array<string, mixed>
     */
    private function payloadFactureListe(FactureVenteDirect $facture): array
    {
        $this->normaliserMontantsFacture($facture);

        return [
            'id' => $facture->id,
            'code_facture' => $facture->code_facture,
            'date_facture' => $facture->date_facture,
            'created_at' => $facture->created_at,
            'type_document' => $facture->type_document,
            'type_facture' => $facture->type_facture,
            'client_id' => $facture->client_id,
            'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $facture->client_id),
            'client' => $facture->client ? [
                'id' => $facture->client->id,
                'code' => $facture->client->code,
                'nom' => $facture->client->nom,
            ] : null,
            'client_detail' => $facture->client_detail,
            'acheteur' => $facture->acheteur,
            'agence_id' => $facture->agence_id,
            'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $facture->agence_id),
            'agence' => $facture->agence ? [
                'id' => $facture->agence->id,
                'libelle' => $facture->agence->libelle,
            ] : null,
            'commercial_id' => $facture->commercial_id,
            'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $facture->commercial_id),
            'commercial' => $facture->commercial ? [
                'id' => $facture->commercial->id,
                'nom' => $facture->commercial->nom,
                'prenom' => $facture->commercial->prenom,
            ] : null,
            'vendeur_id' => $facture->vendeur_id,
            'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $facture->vendeur_id),
            'vendeur' => $facture->vendeur,
            'mode_paiement_id' => $facture->mode_paiement_id,
            'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $facture->mode_paiement_id),
            'mode_paiement' => $facture->mode_paiement,
            'total_ht' => $facture->total_ht,
            'montant_ht' => $facture->montant_ht,
            'montant_tva' => $facture->montant_tva,
            'montant_precompte' => $facture->montant_precompte,
            'total_ttc' => $facture->total_ttc,
            'montant_ttc' => $facture->montant_ttc,
            'tva' => $facture->tva,
            'precompte' => $facture->precompte,
            'remise' => $facture->remise,
            'remise_id' => $facture->remise_id,
            'remise_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('remises', $facture->remise_id),
            'motif_remise_id' => $facture->motif_remise_id,
            'motif_remise_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('motifs_remise', $facture->motif_remise_id),
            'justification_remise' => $facture->justification_remise,
            'escompte' => $facture->escompte,
            'acompte' => $facture->acompte,
            'statut' => $facture->statut,
            'converti' => $facture->converti,
            'reference_externe' => $facture->reference_externe,
            'motif_annulation' => $facture->motif_annulation,
            'date_annulation' => $facture->date_annulation,
            'commentaire' => $facture->commentaire,
            'commentaire_impression' => $facture->commentaire_impression,
            'cree_par_nom' => $facture->cree_par_nom,
            'valide_par_nom' => $facture->valide_par_nom,
            'annule_par_nom' => $facture->annule_par_nom,
        ];
    }

    /**
     * Calculer les statistiques agrégées de la liste filtrée.
     *
     * @return array<string, int|float>
     */
    private function statistiquesFactures(\Illuminate\Database\Eloquent\Builder $query): array
    {
        $base = (clone $query)->reorder();
        $statutsValides = ['validée', 'validee', 'validé', 'valide'];

        $valides = (clone $base)->whereIn('statut', $statutsValides);

        return [
            'total' => (clone $base)->count(),
            'validees' => (clone $valides)->count(),
            'annulees' => (clone $base)->whereIn('statut', ['annulée', 'annulee', 'annulé', 'annule'])->count(),
            'brouillons' => (clone $base)->where('statut', 'brouillon')->count(),
            'en_attente' => (clone $base)->where('statut', 'en_attente')->count(),
            'total_ht' => (float) (clone $valides)->sum(DB::raw('COALESCE(NULLIF(total_ht, 0), montant_ht, 0)')),
            'total_tva' => (float) (clone $valides)->sum('montant_tva'),
            'total_precompte' => (float) (clone $valides)->sum('montant_precompte'),
            'total_remise' => (float) (clone $valides)->sum('remise'),
            'total_escompte' => (float) (clone $valides)->sum('escompte'),
            'montant_total' => (float) (clone $valides)->sum(DB::raw('COALESCE(NULLIF(total_ttc, 0), montant_ttc, 0)')),
        ];
    }

    private function normaliserMontantsFacture($facture)
    {
        $totalTtc = (float) ($facture->total_ttc ?: $facture->montant_ttc ?: 0);
        $montantTvaStocke = (float) ($facture->montant_tva ?? 0);
        $montantPrecompteStocke = (float) ($facture->montant_precompte ?? 0);

        $tauxTvaFacture = (float) ($facture->tva ?? 0);
        $tauxPrecompteFacture = (float) ($facture->precompte ?? 0);
        $tauxTvaClient = (float) ($facture->client?->tauxTva?->taux_tva ?? 0);
        $tauxPrecompteClient = (float) ($facture->client?->tauxPrecompte?->taux_precompte ?? 0);

        $tauxTva = $tauxTvaClient > 0 ? $tauxTvaClient : $tauxTvaFacture;
        $tauxPrecompte = $tauxPrecompteClient > 0 ? $tauxPrecompteClient : $tauxPrecompteFacture;
        $sourceTaux = ($tauxTvaClient > 0 || $tauxPrecompteClient > 0) ? 'client' : 'facture';

        $tauxTotal = $tauxTva + $tauxPrecompte;
        $montantsTaxesStockes = $montantTvaStocke + $montantPrecompteStocke;
        $taxesManquantes = $tauxTotal > 0 && $totalTtc > 0 && (
            ($tauxTva > 0 && $montantTvaStocke <= 0.01)
            || ($tauxPrecompte > 0 && $montantPrecompteStocke <= 0.01)
            || ($montantsTaxesStockes > 0 && ($montantsTaxesStockes / $totalTtc) < 0.001)
        );

        if ($taxesManquantes) {
            $baseHt = $totalTtc / (1 + ($tauxTotal / 100));
            $facture->setAttribute('total_ht', round($baseHt, 2));
            $facture->setAttribute('montant_ht', round($baseHt, 2));
            $facture->setAttribute('montant_tva', round($baseHt * ($tauxTva / 100), 2));
            $facture->setAttribute('montant_precompte', round($baseHt * ($tauxPrecompte / 100), 2));
            $facture->setAttribute('montant_ttc', round($totalTtc, 2));
            $facture->setAttribute('total_ttc', round($totalTtc, 2));
            $facture->setAttribute('tva', $tauxTva);
            $facture->setAttribute('precompte', $tauxPrecompte);
            $facture->setAttribute('montants_fiscaux_recalcules', true);
            $facture->setAttribute('source_taux_fiscaux', $sourceTaux);

            return $facture;
        }

        foreach (['total_ht', 'montant_ht', 'montant_tva', 'montant_precompte', 'montant_ttc', 'total_ttc', 'tva', 'precompte'] as $champ) {
            $facture->setAttribute($champ, round((float) ($facture->{$champ} ?? 0), 2));
        }
        $facture->setAttribute('montants_fiscaux_recalcules', false);
        $facture->setAttribute('source_taux_fiscaux', 'facture');

        return $facture;
    }

    /**
     * Rechercher des factures pour l'autocomplétion (vente directe et converties)
     */
    public function recherche(Request $request)
    {
        $query = $request->get('q', '');

        Log::info('🔍 Recherche de factures', ['query' => $query]);

        if (strlen($query) < 1) {
            return response()->json([]);
        }

        // Factures vente directe
        // Ne pas utiliser filterByAgency() ici pour permettre la recherche globale
        $facturesVenteDirect = FactureVenteDirect::with(['client', 'agence'])
            ->where(function ($q) use ($query) {
                $q->where('code_facture', 'like', '%'.$query.'%')
                    ->orWhere('acheteur', 'like', '%'.$query.'%')
                    ->orWhereHas('client', function ($clientQuery) use ($query) {
                        $clientQuery->where('nom', 'like', '%'.$query.'%')
                            ->orWhere('code', 'like', '%'.$query.'%');
                    });
            })
            ->whereIn('statut', ['validee', 'validée']) // Accepter les deux formats (avec et sans accent)
            ->orderBy('date_facture', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($facture) {
                return [
                    'id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture,
                    'total_ht' => $facture->total_ht ?? $facture->montant_ht ?? 0,
                    'total_ttc' => $facture->total_ttc ?? $facture->montant_ttc ?? 0,
                    'montant_ttc' => $facture->montant_ttc ?? $facture->total_ttc ?? 0,
                    'client_id' => $facture->client_id,
                    'acheteur' => $facture->acheteur,
                    'agence_id' => $facture->agence_id,
                    'type_document' => $facture->type_document ?? null,
                    'statut' => $facture->statut,
                    'type' => 'vente_direct',
                ];
            });

        Log::info('🔍 Factures vente directe trouvées', [
            'count' => $facturesVenteDirect->count(),
            'codes' => $facturesVenteDirect->pluck('code_facture')->toArray(),
        ]);

        // Factures converties (depuis bordereaux, proformas, etc.)
        // Ne pas utiliser filterByAgency() ici pour permettre la recherche globale
        $facturesConverties = Facture::with(['client', 'agence'])
            ->where(function ($q) use ($query) {
                $q->where('code_facture', 'like', '%'.$query.'%')
                    ->orWhere('acheteur', 'like', '%'.$query.'%')
                    ->orWhereHas('client', function ($clientQuery) use ($query) {
                        $clientQuery->where('nom', 'like', '%'.$query.'%')
                            ->orWhere('code', 'like', '%'.$query.'%');
                    });
            })
            ->whereIn('statut', ['validee', 'validée']) // Accepter les deux formats
            ->orderBy('date_facture', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($facture) {
                return [
                    'id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture,
                    'total_ht' => $facture->total_ht ?? $facture->montant_ht ?? 0,
                    'total_ttc' => $facture->total_ttc ?? $facture->montant_ttc ?? 0,
                    'montant_ttc' => $facture->montant_ttc ?? $facture->total_ttc ?? 0,
                    'client_id' => $facture->client_id,
                    'acheteur' => $facture->acheteur,
                    'agence_id' => $facture->agence_id,
                    'type_document' => null,
                    'statut' => $facture->statut,
                    'type' => 'convertie',
                ];
            });

        Log::info('🔍 Factures converties trouvées', [
            'count' => $facturesConverties->count(),
            'codes' => $facturesConverties->pluck('code_facture')->toArray(),
        ]);

        // Combiner et trier par date décroissante
        $toutesFactures = $facturesVenteDirect->concat($facturesConverties)
            ->sortByDesc('date_facture')
            ->values()
            ->take(50); // Limite globale de 50 résultats

        Log::info('✅ Résultats de recherche combinés', [
            'total' => $toutesFactures->count(),
            'vente_direct' => $facturesVenteDirect->count(),
            'converties' => $facturesConverties->count(),
            'codes' => $toutesFactures->pluck('code_facture')->toArray(),
        ]);

        return response()->json($toutesFactures);
    }

    /**
     * Annuler une facture
     */
    public function annuler(Request $request, $id)
    {
        Log::info('Tentative d\'annulation de facture', ['id' => $id, 'motif' => $request->motif]);

        $request->validate([
            'motif' => 'required|string|min:5|max:500',
        ], [
            'motif.required' => 'Le motif d\'annulation est obligatoire',
            'motif.min' => 'Le motif doit contenir au moins 5 caractères',
            'motif.max' => 'Le motif ne peut pas dépasser 500 caractères',
        ]);

        try {
            $facture = FactureVenteDirect::findOrFail($id);

            // Vérifier si la facture est déjà annulée (gérer les deux variantes de statut)
            if (in_array($facture->statut, ['annulée', 'annulee'])) {
                return response()->json([
                    'error' => 'Cette facture est déjà annulée',
                ], 400);
            }

            // Empêcher l'annulation d'une facture validée (gérer les deux variantes de statut)
            if (in_array($facture->statut, ['validée', 'validee'])) {
                return response()->json([
                    'error' => 'Une facture validée ne peut pas être annulée. Le stock a déjà été déduit et les opérations comptables ont été créées.',
                ], 400);
            }

            // Marquer la facture comme annulée
            $updateData = [
                'statut' => 'annulee', // Utiliser 'annulee' pour cohérence avec la base de données
                'motif_annulation' => $request->motif,
                'date_annulation' => now(),
            ];

            // Ajouter annule_par si la colonne existe et si un utilisateur est connecté
            if (Schema::hasColumn('facture_vente_directs', 'annule_par') && Auth::check()) {
                $updateData['annule_par'] = Auth::id();
            }

            $facture->update($updateData);

            // Restaurer le stock en supprimant la sortie de stock correspondante
            $sortieStock = SortieStock::where('numero', 'SD-'.$facture->code_facture)->first();
            if ($sortieStock) {
                // Remettre le stock dans stocks_par_agence avant de supprimer
                foreach ($sortieStock->lignes as $ligne) {
                    // Vérifier que l'agence n'est pas en construction
                    $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
                    if (! in_array($facture->agence_id, $validAgencyIds)) {
                        continue; // Ignorer cette ligne si l'agence est en construction
                    }

                    $stockParEntrepot = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id))
                        ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $facture->agence_id))
                        ->first();

                    if ($stockParEntrepot) {
                        $stockParEntrepot->ajouterStock($ligne->quantite);
                    }
                }

                // Supprimer les lignes de sortie de stock
                LigneSortieStock::where('sortie_stock_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortieStock->id))->delete();
                // Supprimer la sortie de stock principale
                $sortieStock->delete();
            }

            // Vérifier que annule_par est bien enregistré
            $annuleParColumn = \App\Services\UuidForeignKeyResolver::hasColumn('facture_vente_directs', 'annule_par') ? 'annule_par' : 'annule_par_uuid';
            $annuleParFromDb = DB::table('facture_vente_directs')->where('id', $facture->id)->value($annuleParColumn);
            Log::info('Facture annulée avec succès', [
                'id' => $id,
                'code_facture' => $facture->code_facture,
                'annule_par_in_data' => $updateData['annule_par'] ?? 'NOT SET',
                'annule_par_in_model' => $facture->annule_par,
                'annule_par_from_db' => $annuleParFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('facture_vente_directs', 'annule_par'),
            ]);

            // Recharger la facture avec toutes les relations nécessaires pour l'affichage
            $facture->refresh();
            $facture->load([
                'client',
                'commercial',
                'agence',
                'vendeur',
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

            Log::info('Facture après annulation et rechargement', [
                'facture_id' => $facture->id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'code_facture' => $facture->code_facture,
                'annule_par' => $facture->annule_par,
                'annule_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $facture->annule_par),
                'annule_par_nom' => $facture->annule_par_nom,
                'annulePar_loaded' => $facture->relationLoaded('annulePar'),
                'annulePar_user' => $facture->annulePar ? [
                    'id' => $facture->annulePar->id,
                    'authenticatable_type' => $facture->annulePar->authenticatable_type,
                    'authenticatable_loaded' => $facture->annulePar->relationLoaded('authenticatable'),
                    'authenticatable' => $facture->annulePar->authenticatable ? [
                        'nom' => $facture->annulePar->authenticatable->nom ?? null,
                        'prenom' => $facture->annulePar->authenticatable->prenom ?? null,
                        'nom_complet' => $facture->annulePar->authenticatable->nom_complet ?? null,
                    ] : null,
                ] : null,
            ]);

            return response()->json([
                'message' => 'Facture annulée avec succès',
                'facture' => $facture,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'annulation de la facture', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de l\'annulation de la facture',
            ], 500);
        }
    }

    /**
     * Générer le PDF d'un document
     */
    /**
     * Générer le PDF de la liste des factures filtrées
     */
    public function pdfListe(Request $request)
    {
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les factures avec les mêmes filtres que listFactures
            $query = FactureVenteDirect::with(['client', 'commercial', 'agence', 'lignes.article'])
                ->orderBy('created_at', 'desc');

            // Exclure les agences en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_id');
                $valeursAgence = str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValues('agences', $validAgencyIds)
                    : \App\Services\UuidForeignKeyResolver::ids('agences', $validAgencyIds);
                $query->whereIn($colonneAgence, $valeursAgence);
            } else {
                $query->whereRaw('1 = 0');
            }

            // Appliquer les filtres
            if ($request->filled('code_facture')) {
                $query->where('code_facture', 'like', '%'.$request->code_facture.'%');
            }

            if ($request->filled('client')) {
                $query->where(function ($q) use ($request) {
                    $q->where('acheteur', 'like', '%'.$request->client.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($request) {
                            $clientQuery->where('nom', 'like', '%'.$request->client.'%');
                        });
                });
            }

            if ($request->filled('commercial')) {
                $query->whereHas('commercial', function ($q) use ($request) {
                    $q->where('nom', 'like', '%'.$request->commercial.'%');
                });
            }

            if ($request->filled('agence_id')) {
                $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_id');
                $valeurAgence = str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $request->agence_id)
                    : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $request->agence_id);
                $query->where($colonneAgence, $valeurAgence);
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

            if ($request->filled('date_debut')) {
                $query->whereDate(DB::raw('COALESCE(date_facture, created_at)'), '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate(DB::raw('COALESCE(date_facture, created_at)'), '<=', $request->date_fin);
            }

            if ($request->filled('statut') && $request->statut !== '') {
                $query->where('statut', $request->statut);
            }

            $factures = $query->get();

            // Calculer les statistiques (utiliser 'validee' sans accent, cohérent avec la base de données)
            $statistiques = [
                'total' => $factures->count(),
                'validees' => $factures->whereIn('statut', ['validee', 'validée'])->count(), // Support des deux formats pour transition
                'brouillons' => $factures->where('statut', 'brouillon')->count(),
                'en_attente' => $factures->where('statut', 'en_attente')->count(),
                'annulees' => $factures->whereIn('statut', ['annulee', 'annulée'])->count(), // Support des deux formats
                'total_ht' => $factures->whereIn('statut', ['validee', 'validée'])->sum('total_ht'),
                'total_tva' => $factures->whereIn('statut', ['validee', 'validée'])->sum('montant_tva'),
                'total_precompte' => $factures->whereIn('statut', ['validee', 'validée'])->sum('montant_precompte'),
                'montant_total' => $factures->whereIn('statut', ['validee', 'validée'])->sum('total_ttc'),
            ];

            // Récupérer la note temporaire
            $note = $request->input('note');

            // Récupérer les informations de l'entreprise
            $entreprise = \App\Models\ParametreSociete::first();

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-factures', [
                'factures' => $factures,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape'); // Format paysage pour la liste

            $filename = 'liste_factures_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste', [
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
     * Mettre à jour le commentaire d'impression
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $facture = FactureVenteDirect::findOrFail($id);

            $facture->update([
                'commentaire_impression' => $request->commentaire_impression,
            ]);

            return response()->json([
                'message' => 'Commentaire d\'impression sauvegardé avec succès',
                'facture' => $facture,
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

    public function updateDraft(Request $request, FactureVenteDirect $facture)
    {
        if (! in_array($facture->statut, ['brouillon', 'en_attente'], true)) {
            return response()->json([
                'message' => 'Seules les factures non validées peuvent être modifiées.',
            ], 422);
        }

        $data = $request->validate([
            'client_type' => 'required|in:client,comptoir',
            'client_id' => 'nullable|exists:clients,id',
            'client_uuid' => 'nullable|exists:clients,uuid',
            'client_detail' => 'nullable|string|max:1000',
            'agence_id' => 'required_without:agence_uuid|nullable|exists:agences,id',
            'agence_uuid' => 'required_without:agence_id|nullable|exists:agences,uuid',
            'commercial_id' => 'nullable|exists:commerciaux,id',
            'acheteur' => 'required|string|max:255',
            'vendeur_id' => 'nullable|exists:vendeurs,id',
            'vendeur' => 'nullable|string|max:255',
            'remise_global' => 'nullable|numeric|min:0|max:100',
            'remise_id' => 'nullable|exists:remises,id',
            'motif_remise_id' => 'nullable|exists:motifs_remise,id',
            'remise_info.justification' => 'nullable|string|max:1000',
            'escompte_global' => 'nullable|numeric|min:0|max:100',
            'tva_global' => 'nullable|numeric|min:0|max:100',
            'precompte_global' => 'nullable|numeric|min:0|max:100',
            'mode_paiement' => 'required|string|max:100',
            'acompte' => 'nullable|numeric|min:0',
            'commentaire' => 'nullable|string|max:2000',
            'articles' => 'required|array|min:1',
            'articles.*.article_id' => 'nullable|exists:articles,id',
            'articles.*.article_uuid' => 'nullable|exists:articles,uuid',
            'articles.*.nom' => 'required|string',
            'articles.*.quantite' => 'required|numeric|min:0.01',
            'articles.*.unite' => 'nullable|string',
            'articles.*.prix_pour' => 'nullable|in:piece,pack',
            'articles.*.multiplicateur' => 'nullable|numeric|min:0.01',
            'articles.*.prix_vente_ht' => 'required|numeric|min:0',
            'articles.*.remise' => 'nullable|numeric|min:0|max:100',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'client' => 'clients',
            'agence' => 'agences',
            'commercial' => 'commerciaux',
            'vendeur' => 'vendeurs',
            'remise' => 'remises',
            'motif_remise' => 'motifs_remise',
        ]);

        return DB::transaction(function () use ($data, $facture) {
            $facturationTTC = ParametreFacturation::isFacturationTTC();
            $tvaGlobal = (float) ($data['tva_global'] ?? 0);
            $precompteGlobal = (float) ($data['precompte_global'] ?? 0);

            $facture->update([
                'client_id' => $data['client_type'] === 'client' ? ($data['client_id'] ?? null) : null,
                'client_uuid' => $data['client_type'] === 'client' ? ($data['client_uuid'] ?? null) : null,
                'client_detail' => $data['client_detail'] ?? null,
                'agence_id' => $data['agence_id'] ?? null,
                'agence_uuid' => $data['agence_uuid'] ?? null,
                'commercial_id' => $data['commercial_id'] ?? null,
                'commercial_uuid' => $data['commercial_uuid'] ?? null,
                'acheteur' => $data['acheteur'],
                'vendeur_id' => $data['vendeur_id'] ?? null,
                'vendeur_uuid' => $data['vendeur_uuid'] ?? null,
                'vendeur' => $data['vendeur'] ?? null,
                'remise' => $data['remise_global'] ?? 0,
                'remise_id' => $data['remise_id'] ?? null,
                'remise_uuid' => $data['remise_uuid'] ?? null,
                'motif_remise_id' => $data['motif_remise_id'] ?? null,
                'motif_remise_uuid' => $data['motif_remise_uuid'] ?? null,
                'justification_remise' => data_get($data, 'remise_info.justification'),
                'escompte' => $data['escompte_global'] ?? 0,
                'tva' => $tvaGlobal,
                'precompte' => $precompteGlobal,
                'mode_paiement' => $data['mode_paiement'],
                'acompte' => $data['acompte'] ?? 0,
                'commentaire' => $data['commentaire'] ?? null,
            ]);

            $facture->lignes()->delete();
            $sortie = SortieStock::firstOrCreate(
                ['numero' => 'SD-'.$facture->code_facture],
                [
                    'date_sortie' => now(),
                    'motif' => 'Vente directe - Facture '.$facture->code_facture,
                    'entrepot_id' => $data['agence_id'] ?? null,
                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $data['agence_id'] ?? null),
                    'commentaire' => 'Sortie automatique liée à la facture vente directe '.$facture->code_facture,
                    'statut' => 'en_attente',
                ]
            );
            $sortie->update([
                'entrepot_id' => $data['agence_id'] ?? null,
                'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $data['agence_id'] ?? $data['agence_uuid'] ?? null),
            ]);
            LigneSortieStock::where('sortie_stock_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortie->id))->delete();

            foreach ($data['articles'] as $articleData) {
                $articleData = \App\Services\UuidForeignKeyResolver::resolveRow($articleData, ['article' => 'articles']);
                $article = null;
                if (! empty($articleData['article_uuid'])) {
                    $article = Article::where('uuid', $articleData['article_uuid'])->first();
                }
                if (! $article && ! empty($articleData['article_id'])) {
                    $article = Article::find($articleData['article_id']);
                }
                if (! $article) {
                    $article = Article::where('nom', $articleData['nom'])->firstOrFail();
                }
                $quantite = (float) $articleData['quantite'];
                $prixSaisi = (float) $articleData['prix_vente_ht'];
                $prixPour = $articleData['prix_pour'] ?? 'piece';
                $conditionnement = $this->conditionnementPourArticle($article, $prixPour);
                $multiplicateur = $conditionnement['multiplicateur'];
                $articleData['unite'] = filled($articleData['unite'] ?? null) ? $articleData['unite'] : $conditionnement['unite'];
                $remiseLigne = (float) ($articleData['remise'] ?? 0);
                $quantiteReelle = $prixPour === 'pack' ? $quantite * $multiplicateur : $quantite;

                if ($article->type !== 'service') {
                    $stock = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                        ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $data['agence_id'] ?? null))
                        ->value('stock_actuel') ?? 0;
                    if ((float) $stock < $quantiteReelle) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'articles' => "Stock insuffisant pour l’article {$article->nom} : {$stock} pièce(s) disponible(s).",
                        ]);
                    }
                }

                if ($facturationTTC) {
                    $montantTTCBrut = $quantite * $prixSaisi;
                    $montantTTC = $montantTTCBrut * (1 - $remiseLigne / 100);
                    $diviseur = 1 + ($tvaGlobal / 100) + ($precompteGlobal / 100);
                    $montantHT = $diviseur > 1 ? $montantTTC / $diviseur : $montantTTC;
                    $montantTVA = $montantHT * ($tvaGlobal / 100);
                    $prixVenteHT = $quantite > 0 ? $montantHT / $quantite : 0;
                } else {
                    $prixVenteHT = $prixSaisi;
                    $montantHT = ($quantite * $prixSaisi) * (1 - $remiseLigne / 100);
                    $montantTVA = $montantHT * ($tvaGlobal / 100);
                    $montantTTC = $montantHT + $montantTVA;
                }

                $ligne = $facture->lignes()->create([
                    'article_id' => $article->id,
                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),
                    'designation' => $article->nom,
                    'quantite' => $quantite,
                    'unite' => $articleData['unite'] ?? $article->unite ?? '',
                    'prix_pour' => $prixPour,
                    'multiplicateur' => $multiplicateur,
                    'prix_vente_ht' => $prixVenteHT,
                    'remise' => $remiseLigne,
                    'tva' => $tvaGlobal,
                    'montant_ht' => $montantHT,
                    'montant_tva' => $montantTVA,
                    'montant_ttc' => $montantTTC,
                    'total_ligne_ht' => $montantHT,
                    'total_ligne_ttc' => $montantTTC,
                ]);

                LigneSortieStock::create([
                    'sortie_stock_id' => $sortie->id,
                    'sortie_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortie->id),
                    'article_id' => $article->id,
                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id),
                    'quantite' => $quantiteReelle,
                    'prix_vente' => $quantiteReelle > 0 ? $montantHT / $quantiteReelle : 0,
                    'montant_total_ht' => $montantHT,
                ]);
            }

            $facture->refresh();
            if ($facturationTTC) {
                $totalTTCBrut = (float) $facture->lignes()->sum('montant_ttc');
                $totalApresRemise = $totalTTCBrut * (1 - ((float) $facture->remise / 100));
                $totalTTC = $totalApresRemise * (1 + ((float) $facture->escompte / 100));
                $diviseur = 1 + ($tvaGlobal / 100) + ($precompteGlobal / 100);
                $totalHT = $diviseur > 1 ? $totalTTC / $diviseur : $totalTTC;
            } else {
                $totalLignesHT = (float) $facture->lignes()->sum('montant_ht');
                $apresRemise = $totalLignesHT * (1 - ((float) $facture->remise / 100));
                $totalHT = $apresRemise * (1 - ((float) $facture->escompte / 100));
                $totalTTC = $totalHT * (1 + ($tvaGlobal / 100) + ($precompteGlobal / 100));
            }
            $totalTVA = $totalHT * ($tvaGlobal / 100);
            $totalPrecompte = $totalHT * ($precompteGlobal / 100);

            if ((float) $facture->acompte > $totalTTC) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'acompte' => 'L’acompte ne peut pas dépasser le total TTC de la facture.',
                ]);
            }

            $facture->update([
                'total_ht' => $totalHT,
                'montant_ht' => $totalHT,
                'montant_tva' => $totalTVA,
                'montant_precompte' => $totalPrecompte,
                'total_ttc' => $totalTTC,
                'montant_ttc' => $totalTTC,
            ]);

            return response()->json([
                'message' => 'Toutes les informations de la facture ont été modifiées avec succès.',
                'facture' => $facture->fresh(['client', 'commercial', 'vendeur', 'agence', 'remiseSelectionnee', 'motifRemise', 'lignes.article']),
            ]);
        });
    }

    /**
     * Générer et télécharger le PDF de la facture vente directe.
     * Accepte en query : format_id ou format_code (BillingFormat) pour choisir le format d'export.
     */
    public function pdf(Request $request, $id)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $document = FactureVenteDirect::with(['client', 'commercial', 'vendeur', 'agence', 'remiseSelectionnee', 'motifRemise', 'lignes.article'])
                ->findOrFail($id);

            $document->refresh();

            if (! $document->montant_tva) {
                $document->montant_tva = $document->lignes->sum(function ($ligne) {
                    return ($ligne->quantite * $ligne->prix_vente_ht) * (($ligne->tva ?? 0) / 100);
                });
            }

            if (! $document->montant_precompte) {
                $document->montant_precompte = 0;
            }

            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export PDF facture vente directe ({$document->code_facture})",
                properties: [
                    'facture_vente_direct_id' => $document->id,
                    'code_facture' => $document->code_facture,
                    'exported_at' => now()->toISOString(),
                ]
            );

            $codeDocument = $log->code;
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $entreprise = \App\Models\ParametreSociete::first();

            $format = null;
            if ($request->filled('format_id')) {
                $format = \App\Models\BillingFormat::find($request->format_id);
            } elseif ($request->filled('format_code')) {
                $format = \App\Models\BillingFormat::findByCode($request->format_code);
            }
            if (! $format) {
                $format = \App\Models\BillingFormat::getDefault();
            }

            $viewData = [
                'document' => $document,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ];

            if ($format) {
                $viewData['format'] = $format;
                if ($format->type === 'ticket') {
                    // Vue par défaut pour tout format ticket ; dimensions/marges viennent du BillingFormat.
                    $viewName = 'prints.ticket_pos';
                    if ($format->code === 'BANK') {
                        $viewName = 'prints.bank_receipt';
                    } elseif ($format->code === 'POS80') {
                        $viewName = 'prints.ticket_80mm';
                    } elseif ($format->code === 'POS58') {
                        $viewName = 'prints.ticket_58mm';
                    }
                    // Tout autre code utilise ticket_pos avec les dimensions du format.
                    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, $viewData);
                    [$w, $h] = $format->getPaperSizeInPoints();
                    $pdf->setPaper([0, 0, $w, $h], 'portrait');
                    $pdf->setOption('margin-top', $format->margin_top.'mm');
                    $pdf->setOption('margin-bottom', $format->margin_bottom.'mm');
                    $pdf->setOption('margin-left', $format->margin_left.'mm');
                    $pdf->setOption('margin-right', $format->margin_right.'mm');
                } else {
                    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.facture-vente-directe', $viewData);
                    [$w, $h] = $format->getPaperSizeInPoints();
                    $pdf->setPaper([0, 0, $w, $h], 'portrait');
                    $pdf->setOption('margin-top', $format->margin_top.'mm');
                    $pdf->setOption('margin-bottom', $format->margin_bottom.'mm');
                    $pdf->setOption('margin-left', $format->margin_left.'mm');
                    $pdf->setOption('margin-right', $format->margin_right.'mm');
                }
            } else {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.facture-vente-directe', $viewData);
                $pdf->setPaper('a4', 'portrait');
            }

            $filename = 'facture_'.$codeDocument.'.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }

        // Log des données reçues pour debug
        Log::info('Données reçues pour facture vente direct', [
            'client_type' => $request->client_type,
            'client_id' => $request->client_id,
            'client_detail' => $request->client_detail,
            'client_detail_type' => gettype($request->client_detail),
            'all_data' => $request->all(),
        ]);

        // Validation des données
        $request->validate([
            'acheteur' => 'required|string',
            'vendeur' => 'required|string',
            'agence_id' => 'required|exists:agences,id',
            'caisse_id_pour_mouvement' => 'nullable|exists:caisses,id', // ID de la caisse pour créer le mouvement de caisse
            'articles' => 'required|array|min:1',
            'articles.*.nom' => 'required|string',
            'articles.*.quantite' => 'required|numeric|min:0.01',
            'articles.*.unite' => 'nullable|string',
            'articles.*.prix_pour' => 'nullable|in:piece,pack',
            'articles.*.multiplicateur' => 'nullable|numeric|min:0.01',
            'articles.*.prix_vente_ht' => 'required|numeric|min:0',
            'remise_id' => 'nullable|exists:remises,id',
            'motif_remise_id' => 'nullable|exists:motifs_remise,id',
            'remise_info.justification' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            Log::info('Début création facture vente direct', [
                'acheteur' => $request->acheteur,
                'agence_id' => $request->agence_id,
                'nombre_articles' => count($request->articles),
            ]);

            // Vérifier le stock pour chaque article AVANT de commencer la transaction
            // Les services n'ont pas de stock et sont exclus de cette vérification
            $articlesAvecStock = [];
            foreach ($request->articles as $index => $articleData) {
                $article = Article::where('nom', $articleData['nom'])->first();
                if (! $article) {
                    throw new \Exception("Article '{$articleData['nom']}' non trouvé");
                }

                // Calculer la quantité réelle en tenant compte du prix_pour et du multiplicateur
                $quantite = floatval($articleData['quantite']);
                $prixPour = $articleData['prix_pour'] ?? 'piece';
                $multiplicateur = floatval($articleData['multiplicateur'] ?? 1);
                $conditionnement = $this->conditionnementPourArticle($article, $prixPour);
                $articleData['unite'] = filled($articleData['unite'] ?? null) ? $articleData['unite'] : $conditionnement['unite'];

                // Le stock est toujours en pièces dans la base de données
                // Le multiplicateur indique combien de pièces il y a dans un pack
                if ($prixPour === 'pack') {
                    // Prix pour 1 pack : quantité (en packs) × multiplicateur (pièces/pack) = quantité en pièces
                    // Ex: 2 packs × 24 pièces/pack = 48 pièces
                    $quantiteReelle = $quantite * $multiplicateur;
                } else {
                    // Prix pour 1 pièce : la quantité est déjà en pièces, pas besoin de multiplier par le multiplicateur
                    // Ex: 2 pièces = 2 pièces (le multiplicateur ne s'applique pas ici)
                    $quantiteReelle = $quantite;
                }

                // Les services n'ont pas de stock, donc pas de vérification nécessaire
                if ($article->type === 'service') {
                    $articlesAvecStock[] = [
                        'article' => $article,
                        'stockParAgence' => null, // Les services n'ont pas de stock
                        'data' => $articleData,
                        'quantite_reelle' => $quantiteReelle,
                    ];

                    continue; // Passer au prochain article
                }

                // Vérifier le stock global de l'article (uniquement pour les articles non-services)
                $stockGlobal = $article->stock_actuel ?? $article->getStockCalcule();
                $stockGlobalFloat = (float) $stockGlobal;
                $quantiteReelleFloat = (float) $quantiteReelle;

                if ($quantiteReelleFloat > $stockGlobalFloat) {
                    throw new \Exception("Stock global insuffisant pour l'article '{$article->nom}'. Stock disponible: {$stockGlobalFloat} pièces, Quantité demandée: {$quantiteReelleFloat} pièces");
                }

                // Vérifier que l'agence n'est pas en construction
                $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
                if (! in_array($request->agence_id, $validAgencyIds)) {
                    throw new \Exception("L'agence sélectionnée est en construction et ne peut pas être utilisée pour les ventes.");
                }

                // Vérifier le stock spécifique à l'agence
                $stockParAgence = \App\Models\StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $article->id))
                    ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id))
                    ->first();

                // Convertir explicitement en float pour éviter les problèmes de comparaison
                $stockDisponible = $stockParAgence ? (float) $stockParAgence->stock_actuel : 0.0;
                $quantiteReelleFloat = (float) $quantiteReelle;

                if (! $stockParAgence || $stockDisponible < $quantiteReelleFloat) {
                    throw new \Exception("Stock insuffisant dans l'agence pour l'article '{$article->nom}'. Stock disponible: {$stockDisponible} pièces, Quantité demandée: {$quantiteReelleFloat} pièces");
                }

                $articlesAvecStock[] = [
                    'article' => $article,
                    'stockParAgence' => $stockParAgence,
                    'data' => $articleData,
                    'quantite_reelle' => $quantiteReelle,
                ];
            }

            Log::info('Validation des stocks terminée', ['articles_valides' => count($articlesAvecStock)]);

            // Stocker l'ID de la caisse pour créer le mouvement de caisse lors de la validation
            $caisseIdPourMouvement = $request->caisse_id_pour_mouvement;

            if ($caisseIdPourMouvement) {
                Log::info('Caisse sélectionnée pour le mouvement de caisse', [
                    'caisse_id' => $caisseIdPourMouvement, 'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisseIdPourMouvement),
                    'note' => 'Sera utilisée lors de la validation de la facture pour créer le mouvement de caisse',
                ]);
            }

            // Créer la facture vente directe (payée à la caisse à la facturation) — jamais une créance
            $clientId = $request->client_id ?: null;
            $clientUuid = $request->client_uuid ?: null;
            $factureData = [
                'type_facture' => 'vente_direct',
                'type_document' => 'bon_livraison', // vente directe, pas créance (creance_manuelle/proforma)
                'client_id' => $clientId,
                'client_uuid' => $clientUuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('clients', $clientId),
                'client_detail' => $request->client_detail ?? null, // Sauvegarde pour tous les types de clients
                'agence_id' => $request->agence_id,
                'agence_uuid' => $request->agence_uuid ?: \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id),
                'commercial_id' => ! empty($request->commercial_id) ? $request->commercial_id : null, // Convertir chaîne vide en null
                'commercial_uuid' => $request->commercial_uuid ?: null,
                'acheteur' => $request->acheteur,
                'vendeur' => $request->vendeur,
                'vendeur_id' => ! empty($request->vendeur_id) ? $request->vendeur_id : null, // ID du vendeur (peut être null)
                'vendeur_uuid' => $request->vendeur_uuid ?: null,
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
                'mode_paiement' => $request->mode_paiement ?? 'non_specifie',
                'commentaire' => $request->commentaire ?? null,
                'date_facture' => now(),
                'date_echeance' => $this->calculerDateEcheance($request),
                'statut' => 'en_attente', // Statut en attente pour permettre la validation ultérieure
            ];

            // Ajouter created_by seulement si le champ existe dans la table
            // Cela permet de fonctionner même si la migration n'a pas encore été exécutée
            if (Schema::hasColumn('facture_vente_directs', 'created_by') && Auth::check()) {
                $factureData['created_by'] = Auth::id(); // L'utilisateur connecté qui crée le document
                Log::info('created_by ajouté à factureData', [
                    'created_by' => $factureData['created_by'],
                    'created_by_uuid' => $factureData['created_by_uuid'] ?? null,
                    'auth_id' => Auth::id(),
                    'has_column' => true,
                ]);
            } else {
                Log::warning('created_by NON ajouté', [
                    'has_column' => Schema::hasColumn('facture_vente_directs', 'created_by'),
                    'auth_check' => Auth::check(),
                    'auth_id' => Auth::id(),
                ]);
            }

            // TODO: Lors de la validation de la facture, utiliser $caisseIdPourMouvement pour créer le mouvement de caisse

            $facture = FactureVenteDirect::create($factureData);

            // Vérifier que created_by a bien été enregistré
            $facture->refresh();
            $createdByColumn = \App\Services\UuidForeignKeyResolver::hasColumn('facture_vente_directs', 'created_by') ? 'created_by' : 'created_by_uuid';
            $createdByFromDb = DB::table('facture_vente_directs')->where('id', $facture->id)->value($createdByColumn);

            Log::info('Facture créée', [
                'id' => $facture->id,
                'code' => $facture->code_facture,
                'client_type' => $request->client_type,
                'client_id' => $facture->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $facture->client_id),
                'created_by_in_data' => $factureData['created_by'] ?? 'NOT SET',
                'created_by_in_model' => $facture->created_by,
                'created_by_from_db' => $createdByFromDb,
                'auth_id' => Auth::id(),
                'has_column' => Schema::hasColumn('facture_vente_directs', 'created_by'),
                'client_detail' => $facture->client_detail,
                'facture_data' => $factureData,
            ]);

            // Vérifier le mode de facturation (HT ou TTC)
            $facturationTTC = ParametreFacturation::isFacturationTTC();

            // Récupérer la TVA globale (elle est utilisée pour toutes les lignes)
            $tvaGlobal = $request->tva_global ?? 0;
            $precompteGlobal = $request->precompte_global ?? 0;

            // Créer les lignes de facture
            $lignesFacture = [];
            foreach ($articlesAvecStock as $item) {
                $quantite = $item['data']['quantite'];
                $prixSaisi = $item['data']['prix_vente_ht']; // Peut être HT ou TTC selon le paramètre
                $prixPour = $item['data']['prix_pour'] ?? 'piece';
                $multiplicateur = floatval($item['data']['multiplicateur'] ?? 1);
                $remise = $item['data']['remise'] ?? 0;
                $tva = $item['data']['taux_tva'] ?? $tvaGlobal; // Utiliser la TVA globale si pas de TVA par ligne

                // Calculer selon le mode de facturation
                if ($facturationTTC) {
                    // Mode TTC : le prix saisi est TTC (inclut HT + TVA + Précompte)
                    $montantTTCBrut = $quantite * $prixSaisi;
                    $montantRemise = $montantTTCBrut * ($remise / 100);
                    $montantTTCNet = $montantTTCBrut - $montantRemise;

                    // Calculer le HT à partir du TTC
                    // En mode TTC, le TTC inclut HT + TVA + Précompte
                    // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
                    $tauxTVA = $tvaGlobal / 100; // Utiliser la TVA globale
                    $tauxPrecompte = $precompteGlobal / 100;
                    $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                    if ($tauxTotal > 1) {
                        $montantHT = $montantTTCNet / $tauxTotal;
                    } else {
                        $montantHT = $montantTTCNet;
                    }

                    $montantTVA = $montantHT * $tauxTVA;
                    // En mode TTC, le montantTTC de la ligne est le prix saisi (déjà TTC complet)
                    $montantTTC = $montantTTCNet;
                    $prixVenteHT = $montantHT / $quantite; // Prix unitaire HT calculé
                } else {
                    // Mode HT : le prix saisi est HT (comportement actuel)
                    $montantHTBrut = $quantite * $prixSaisi;
                    $montantRemise = $montantHTBrut * ($remise / 100);
                    $montantHT = $montantHTBrut - $montantRemise;
                    $montantTVA = $montantHT * ($tvaGlobal / 100); // Utiliser la TVA globale
                    $montantTTC = $montantHT + $montantTVA;
                    $prixVenteHT = $prixSaisi; // Prix unitaire HT (saisi tel quel)
                }

                $ligneFacture = $facture->lignes()->create([
                    'article_id' => $item['article']->id,
                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $item['article']->id),
                    'designation' => $item['article']->nom,
                    'quantite' => $quantite,
                    'unite' => $item['data']['unite'] ?? $item['article']->unite ?? '',
                    'prix_pour' => $prixPour,
                    'multiplicateur' => $multiplicateur,
                    'prix_vente_ht' => $prixVenteHT, // Toujours stocker le prix HT (calculé ou saisi)
                    'remise' => $remise,
                    'tva' => $tvaGlobal, // Utiliser la TVA globale
                    'montant_ht' => $montantHT,
                    'montant_tva' => $montantTVA,
                    'montant_ttc' => $montantTTC,
                    'total_ligne_ht' => $montantHT,
                    'total_ligne_ttc' => $montantTTC,
                ]);
                $lignesFacture[] = [
                    'ligne' => $ligneFacture,
                    'quantite_reelle' => $item['quantite_reelle'],
                ];
            }

            Log::info('Lignes de facture créées', ['nombre_lignes' => count($lignesFacture)]);

            // Créer la sortie de stock en attente (sera validée avec la facture)
            $sortie = SortieStock::create([
                'numero' => 'SD-'.$facture->code_facture,
                'date_sortie' => now(),
                'motif' => 'Vente directe - Facture '.$facture->code_facture,
                'entrepot_id' => $request->agence_id, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id), // Utiliser l'agence de la facture, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->agence_id),
                'commentaire' => 'Sortie automatique liée à la facture vente directe '.$facture->code_facture,
                'statut' => 'en_attente', // En attente jusqu'à validation de la facture
            ]);

            Log::info('Sortie de stock créée', ['id' => $sortie->id, 'numero' => $sortie->numero]);

            // Créer les lignes de sortie SANS déduire le stock (sera fait lors de la validation)
            foreach ($lignesFacture as $item) {
                $ligneFacture = $item['ligne'];
                $quantiteReelle = $item['quantite_reelle'];

                // Calculer le prix unitaire par pièce pour la sortie
                $prixParPiece = $ligneFacture->montant_ht / $quantiteReelle;

                // Créer la ligne de sortie avec la quantité réelle (en pièces)
                LigneSortieStock::create([
                    'sortie_stock_id' => $sortie->id, 'sortie_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortie->id),
                    'article_id' => $ligneFacture->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneFacture->article_id),
                    'quantite' => $quantiteReelle, // Quantité en pièces
                    'prix_vente' => $prixParPiece,
                    'montant_total_ht' => $ligneFacture->montant_ht,
                ]);

                // NE PAS déduire le stock ici - sera fait lors de la validation finale
                Log::info('Ligne de sortie créée sans déduction de stock', [
                    'article_id' => $ligneFacture->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligneFacture->article_id),
                    'quantite_commande' => $ligneFacture->quantite,
                    'prix_pour' => $ligneFacture->prix_pour ?? 'pack',
                    'multiplicateur' => $ligneFacture->multiplicateur ?? 1,
                    'quantite_reelle' => $quantiteReelle,
                    'quantite' => $ligneFacture->quantite,
                    'montant_ht' => $ligneFacture->montant_ht,
                    'statut' => 'en_attente',
                ]);
            }

            // Calculer et sauvegarder les totaux de la facture
            if ($facturationTTC) {
                // Mode TTC : calculer depuis les montants TTC des lignes
                $totalTTCBrut = $facture->lignes->sum('montant_ttc');

                // Appliquer remise et escompte sur le TTC
                $remise = $totalTTCBrut * ($facture->remise / 100);
                $totalApresRemiseTTC = $totalTTCBrut - $remise;
                $escompte = $totalApresRemiseTTC * ($facture->escompte / 100);
                $totalTTCNet = $totalApresRemiseTTC + $escompte;

                // Calculer le HT à partir du TTC net
                $precompteGlobal = $request->precompte_global ?? 0;
                $tauxTVA = $facture->tva / 100;
                $tauxPrecompte = $precompteGlobal / 100;
                $tauxTotal = 1 + $tauxTVA + $tauxPrecompte;

                if ($tauxTotal > 1) {
                    $baseTVA = $totalTTCNet / $tauxTotal;
                } else {
                    $baseTVA = $totalTTCNet;
                }

                // Calculer TVA et précompte sur le HT (pour affichage)
                $totalTVA = $baseTVA * $tauxTVA;
                $totalPrecompte = $baseTVA * $tauxPrecompte;
                $totalHT = $baseTVA;
                $totalTTC = $totalTTCNet;
            } else {
                // Mode HT : comportement actuel
                // Utiliser les montants HT déjà calculés dans chaque ligne
                $totalHT = $facture->lignes->sum('montant_ht');

                // Appliquer les remises et escomptes globalement (si déjà appliqués au niveau ligne, ils sont déjà inclus)
                $remise = $totalHT * ($facture->remise / 100);
                $escompte = ($totalHT - $remise) * ($facture->escompte / 100);
                $baseTVA = $totalHT - $remise - $escompte;
                $totalTVA = $baseTVA * ($facture->tva / 100);

                // Calculer le précompte
                $precompteGlobal = $request->precompte_global ?? 0;
                $totalPrecompte = $baseTVA * ($precompteGlobal / 100);

                $totalTTC = $baseTVA + $totalTVA + $totalPrecompte;
            }

            // Mettre à jour la facture avec les totaux calculés
            $facture->update([
                'total_ht' => $totalHT,
                'montant_tva' => $totalTVA,
                'montant_precompte' => $totalPrecompte,
                'total_ttc' => $totalTTC,
            ]);

            // Ajouter les propriétés pour la comptabilisation
            $facture->total_tva = $totalTVA;
            $facture->montant_precompte = $totalPrecompte;

            Log::info('Totaux calculés', [
                'total_ht' => $totalHT,
                'total_tva' => $totalTVA,
                'total_precompte' => $totalPrecompte,
                'total_ttc' => $totalTTC,
            ]);

            // Comptabilisation
            try {
                // Charger la relation client si elle existe
                if ($facture->client_id) {
                    $facture->load('client');
                }

                $comptabilisationService = new ComptabilisationService;
                $ecritures = $comptabilisationService->genererEcrituresFacture($facture);
                $comptabilisationService->enregistrerEcritures($ecritures, $facture->id);
                Log::info('Comptabilisation réussie', ['facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id)]);
            } catch (\Exception $e) {
                Log::error('Erreur lors de la comptabilisation', [
                    'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                    'erreur' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                // Ne pas faire échouer la création si la comptabilisation échoue
            }

            DB::commit();

            Log::info('Facture vente direct créée avec succès', [
                'facture_id' => $facture->id,
                'code_facture' => $facture->code_facture,
                'sortie_stock_id' => $sortie->id,
            ]);

            return response()->json([
                'message' => 'Facture vente direct créée avec succès',
                'code_facture' => $facture->code_facture,
                'facture_id' => $facture->id,
                'sortie_stock_id' => $sortie->id,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de la facture vente direct', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la création de la facture : '.$e->getMessage(),
            ], 500);
        }
    }

    public function show(Article $article)
    {
        return $article->load(['categorie', 'agence']);
    }

    /**
     * Afficher les détails d'une facture
     */
    public function showFacture(FactureVenteDirect $facture)
    {
        // Charger la facture avec toutes les relations nécessaires
        $facture->load(['client.tauxTva', 'client.tauxPrecompte', 'lignes.article', 'agence', 'commercial', 'vendeur', 'modePaiement']);
        $this->normaliserMontantsFacture($facture);

        // Formater les dates si nécessaire (vérifier si c'est déjà une chaîne)
        $dateFacture = $facture->date_facture;
        if ($dateFacture && ! is_string($dateFacture)) {
            $dateFacture = $dateFacture->format('d/m/Y');
        }

        // S'assurer que les montants sont bien définis
        $montantHT = $facture->total_ht ?? $facture->montant_ht ?? 0;
        $montantTTC = $facture->total_ttc ?? $facture->montant_ttc ?? 0;
        $montantTVA = $facture->montant_tva ?? $facture->tva ?? 0;

        // Transformer les lignes en format attendu par le frontend (pour bordereau de livraison)
        $lignes = $facture->lignes->map(function ($ligne) {
            return [
                'id' => $ligne->id,
                'article_id' => $ligne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                'article' => $ligne->article ? [
                    'id' => $ligne->article->id,
                    'code' => $ligne->article->code,
                    'code_article' => $ligne->article->code,
                    'nom' => $ligne->article->nom,
                    'designation' => $ligne->article->designation ?? $ligne->article->nom,
                    'stock' => $ligne->article->stock ?? 0,
                    'taux_tva' => $ligne->article->taux_tva ?? 0,
                    'unite' => $ligne->article->unite,
                    'conditionnement' => $ligne->article->conditionnement,
                    'conditionnement_nom' => $ligne->article->conditionnement_nom,
                    'conditionnement_libelle' => $ligne->article->conditionnement_libelle,
                    'conditionnement_multiplicateur' => $ligne->article->conditionnement_multiplicateur,
                ] : null,
                'nom' => $ligne->article->nom ?? null,
                'unite' => $ligne->unite ?? $ligne->article->unite ?? null,
                'quantite' => $ligne->quantite,
                'prix_vente_ht' => $ligne->prix_vente_ht,
                'prix_unitaire' => $ligne->prix_vente_ht,
                'prix_pour' => $ligne->prix_pour, // Ajouter prix_pour pour savoir si le prix est par pack ou par pièce
                'multiplicateur' => $ligne->multiplicateur, // Ajouter multiplicateur pour la conversion
                'remise' => $ligne->remise ?? 0,
                'tva' => $ligne->tva ?? 0,
                'taux_tva' => $ligne->tva ?? 0,
                'total_ligne_ht' => $ligne->total_ligne_ht,
                'montant_ht' => $ligne->total_ligne_ht,
                'montant_tva' => ($ligne->total_ligne_ht * ($ligne->tva ?? 0)) / 100,
                'montant_ttc' => $ligne->total_ligne_ttc,
            ];
        });

        // Retourner les données complètes
        return [
            'id' => $facture->id,
            'code_facture' => $facture->code_facture,
            'date_facture' => $dateFacture,
            'created_at' => $facture->created_at,
            'updated_at' => $facture->updated_at,
            'type_document' => $facture->type_document ?? 'facture',
            'type_facture' => $facture->type_facture,
            'reference_externe' => $facture->reference_externe,
            'client_id' => $facture->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $facture->client_id),
            'client' => $facture->client,
            'client_detail' => $facture->client_detail,
            'agence_id' => $facture->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $facture->agence_id),
            'agence' => $facture->agence,
            'commercial_id' => $facture->commercial_id, 'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $facture->commercial_id),
            'commercial' => $facture->commercial,
            'vendeur_id' => $facture->vendeur_id, 'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $facture->vendeur_id),
            'vendeur' => $facture->vendeur,
            'acheteur' => $facture->acheteur,
            'mode_paiement_id' => $facture->mode_paiement_id, 'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $facture->mode_paiement_id),
            'mode_paiement' => $facture->mode_paiement ?: $facture->modePaiement?->libelle,
            'mode_paiement_detail' => $facture->modePaiement,
            'total_ht' => $montantHT,
            'montant_ht' => $montantHT,
            'total_ttc' => $montantTTC,
            'montant_ttc' => $montantTTC,
            'montant_tva' => $montantTVA,
            'tva' => $facture->tva ?? 0, // Pourcentage TVA de la facture
            'taux_tva' => $facture->tva ?? 0, // Alias pour compatibilité
            'remise' => $facture->remise ?? 0,
            'remise_id' => $facture->remise_id, 'remise_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('remises', $facture->remise_id),
            'remise_selectionnee' => $facture->remiseSelectionnee,
            'motif_remise_id' => $facture->motif_remise_id, 'motif_remise_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('motifs_remise', $facture->motif_remise_id),
            'motif_remise' => $facture->motifRemise,
            'justification_remise' => $facture->justification_remise,
            'escompte' => $facture->escompte ?? 0,
            'precompte' => $facture->precompte ?? 0, // Pourcentage précompte de la facture
            'taux_precompte' => $facture->precompte ?? 0, // Alias pour compatibilité
            'montant_precompte' => $facture->montant_precompte ?? 0, // Montant précompte
            'acompte' => $facture->acompte ?? 0,
            'commentaire' => $facture->commentaire,
            'commentaire_impression' => $facture->commentaire_impression,
            'statut' => $facture->statut,
            'converti' => $facture->converti,
            'motif_annulation' => $facture->motif_annulation,
            'date_annulation' => $facture->date_annulation,
            'lignes' => $lignes,
            'articles' => $lignes, // Alias pour compatibilité
            'reste_a_payer' => $facture->reste_a_payer,
            'total_paye' => $facture->total_paye,
            'nombre_paiements' => $facture->paiements()->count(),
        ];
    }

    /**
     * Obtenir l'historique des paiements d'une facture vente direct (pour créances SuiviCreance).
     * Les paiements sont liés via facture_vente_direct_id.
     */
    public function historiquePaiements($id)
    {
        try {
            $facture = FactureVenteDirect::with(['paiements.modePaiement', 'paiements.utilisateur'])
                ->findOrFail($id);

            $historique = [];
            $totalPaye = $facture->acompte ?? 0;

            if ($facture->acompte > 0) {
                $historique[] = [
                    'date' => $facture->date_facture,
                    'type' => 'acompte',
                    'montant' => $facture->acompte,
                    'total_paye' => $facture->acompte,
                    'reste_apres' => $facture->total_ttc - $facture->acompte,
                    'description' => 'Acompte initial',
                ];
            }

            foreach ($facture->paiements()->orderBy('date_paiement')->get() as $paiement) {
                $totalPaye += $paiement->montant;
                $historique[] = [
                    'id' => $paiement->id,
                    'date' => $paiement->date_paiement,
                    'date_paiement' => $paiement->date_paiement,
                    'type' => $paiement->type_paiement ?? 'paiement_partiel',
                    'montant' => $paiement->montant,
                    'mode_paiement' => $paiement->modePaiement->libelle ?? 'N/A',
                    'reference' => $paiement->reference,
                    'total_paye' => $totalPaye,
                    'reste_apres' => $facture->total_ttc - $totalPaye,
                    'utilisateur' => $paiement->utilisateur->name ?? 'N/A',
                    'description' => $paiement->observations ?? 'Paiement',
                ];
            }

            $historique = $this->mergeEncaissementsCaisseHistorique($facture->code_facture ?? '', $historique, (float) ($facture->total_ttc ?? 0));

            return response()->json([
                'success' => true,
                'facture' => $facture,
                'historique' => $historique,
                'statistiques' => [
                    'montant_initial' => $facture->total_ttc,
                    'total_paye' => $totalPaye,
                    'reste_a_payer' => $facture->reste_a_payer,
                    'pourcentage_paye' => $facture->total_ttc > 0 ? ($totalPaye / $facture->total_ttc) * 100 : 0,
                    'nombre_paiements' => count($historique),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement de l\'historique paiements FVD', [
                'id' => $id,
                'erreur' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement de l\'historique',
            ], 500);
        }
    }

    /**
     * Fusionne les encaissements caisse (sans Paiement associé) dans l'historique pour affichage détail créance.
     */
    private function mergeEncaissementsCaisseHistorique(string $codeFacture, array $historique, float $totalTtc): array
    {
        if ($codeFacture === '') {
            return $historique;
        }
        $mouvements = MouvementCaisse::with('caissier')
            ->where('document', $codeFacture)
            ->whereIn('type_mouvement', ['encaissement', 'entree'])
            ->where('statut', 'valide')
            ->orderBy('date_operation')
            ->get();
        $cumulPaye = 0;
        if (! empty($historique)) {
            $sorted = collect($historique)->sortBy(function ($h) {
                $d = $h['date'] ?? $h['date_paiement'] ?? null;

                return $d ? (\Carbon\Carbon::parse($d)->timestamp ?? 0) : 0;
            });
            $cumulPaye = (float) ($sorted->last()['total_paye'] ?? 0);
        }
        foreach ($mouvements as $m) {
            if (Paiement::where('reference', 'MC-'.($m->reference ?? $m->id))->exists()) {
                continue;
            }
            $montant = (float) $m->montant;
            $dateOp = $m->date_operation ? \Carbon\Carbon::parse($m->date_operation) : null;
            $cumulPaye += $montant;
            $historique[] = [
                'id' => 'mc-'.$m->id,
                'date' => $dateOp,
                'date_paiement' => $dateOp ? $dateOp->format('Y-m-d') : null,
                'type' => 'encaissement_caisse',
                'montant' => $montant,
                'mode_paiement' => 'Caisse',
                'reference' => $m->reference ?? ('MV-'.$m->id),
                'total_paye' => $cumulPaye,
                'reste_apres' => max(0, $totalTtc - $cumulPaye),
                'utilisateur' => $m->caissier ? $m->caissier->nom_complet : 'N/A',
                'description' => 'Encaissement caisse - Ref: '.($m->reference ?? $m->id),
            ];
        }

        return collect($historique)->sortBy(function ($h) {
            $d = $h['date'] ?? $h['date_paiement'] ?? null;
            if ($d instanceof \DateTimeInterface) {
                return $d->getTimestamp();
            }

            return $d ? (\Carbon\Carbon::parse($d)->timestamp ?? 0) : 0;
        })->values()->all();
    }

    public function update(Request $request, Article $article)
    {
        $data = $request->validate([
            'code' => 'required|string|unique:articles,code,'.$article->id,
            'nom' => 'required|string',
            'categorie_id' => 'required|exists:categorie_articles,id',
            'compte' => 'nullable|string',
            'description' => 'nullable|string',
            'unite' => 'required|string',
            'type' => 'nullable|string',
            'localisation' => 'nullable|integer|exists:agences,id',
            'stock_min' => 'nullable|integer|min:0',
            'stock_max' => 'nullable|integer|min:0',
            'prix_achat' => 'nullable|numeric|min:0',
            'prix_vente_ht' => 'nullable|numeric|min:0',
            'taux_tva' => 'required|numeric|min:0',
            'actif' => 'required|boolean',
            'remise' => 'required|numeric|min:0|max:100',
        ]);

        // Filtrer les champs qui existent dans la base de données
        $fillableData = array_intersect_key($data, array_flip($article->getFillable()));

        $article->update($fillableData);

        return $article;
    }

    public function destroy(Article $article)
    {
        $article->delete();

        return response()->noContent();
    }

    /**
     * Récupérer les créances (factures à crédit non payées)
     */
    public function creances(Request $request)
    {
        try {
            $query = FactureVenteDirect::with(['client', 'commercial', 'avoirsValides'])
                ->where('mode_paiement', 'Crédit')
                ->where('statut', 'validée');

            // Filtres
            if ($request->filled('client_id')) {
                $colonneClient = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'client_id');
                $valeurClient = str_ends_with($colonneClient, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValue('clients', $request->client_id)
                    : \App\Services\UuidForeignKeyResolver::idForUuid('clients', $request->client_id);
                $query->where($colonneClient, $valeurClient);
            }

            if ($request->filled('agence_id')) {
                $colonneAgence = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_id');
                $valeurAgence = str_ends_with($colonneAgence, '_uuid')
                    ? \App\Services\UuidForeignKeyResolver::keyValue('agences', $request->agence_id)
                    : \App\Services\UuidForeignKeyResolver::idForUuid('agences', $request->agence_id);
                $query->where($colonneAgence, $valeurAgence);
            }

            if ($request->filled('numero_facture')) {
                $query->where('code_facture', 'LIKE', '%'.$request->numero_facture.'%');
            }

            if ($request->filled('statut')) {
                switch ($request->statut) {
                    case 'en_cours':
                        $query->where('date_echeance', '>=', now());
                        break;
                    case 'retard':
                        $query->where('date_echeance', '<', now());
                        break;
                    case 'recouvre':
                        $query->where('reste_a_payer', 0);
                        break;
                }
            }

            if ($request->filled('date_debut')) {
                $query->where('date_facture', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->where('date_facture', '<=', $request->date_fin);
            }

            // Calculer le reste à payer (total TTC − acompte − paiements − avoirs validés) et les jours de retard
            $creances = $query->get()->map(function ($facture) {
                $resteAPayer = $facture->reste_a_payer;

                // Calculer les jours de retard
                $dateEcheance = $facture->date_echeance ?? $facture->date_facture;
                $joursRetard = 0;

                if ($dateEcheance) {
                    // Utiliser startOfDay() pour éviter les problèmes de fuseau horaire
                    $dateEcheance = \Carbon\Carbon::parse($dateEcheance)->startOfDay();
                    $aujourdhui = now()->startOfDay();
                    // Calculer combien de jours se sont écoulés depuis la date d'échéance
                    $joursRetard = max(0, $dateEcheance->diffInDays($aujourdhui, false));
                }

                // Déterminer le statut
                $statut = 'en_cours';
                if ($resteAPayer == 0) {
                    $statut = 'recouvre';
                } elseif ($joursRetard > 0) {
                    $statut = 'retard';
                }

                return [
                    'id' => $facture->id,
                    'client_nom' => $facture->client->nom ?? 'Client inconnu',
                    'client_code' => $facture->client->code ?? '',
                    'numero_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture,
                    'date_echeance' => $facture->date_echeance ?? $facture->date_facture,
                    'montant_ttc' => $facture->total_ttc,
                    'reste_a_payer' => $resteAPayer,
                    'jours_retard' => $joursRetard,
                    'statut' => $statut,
                    'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                ];
            });

            // Filtrer par reste à payer > 0 pour les créances actives
            $creances = $creances->filter(function ($creance) {
                return $creance['reste_a_payer'] > 0;
            });

            // Statistiques
            $statistiques = [
                'total_creances' => $creances->sum('reste_a_payer'),
                'en_retard' => $creances->where('statut', 'retard')->sum('reste_a_payer'),
                'recouvre' => $creances->where('statut', 'recouvre')->sum('reste_a_payer'),
                'echeance_30j' => $creances->where('jours_retard', '>', 30)->sum('reste_a_payer'),
            ];

            // Pagination
            $perPage = $request->get('per_page', 20);
            $page = $request->get('page', 1);
            $offset = ($page - 1) * $perPage;

            $creancesPaginated = $creances->slice($offset, $perPage);

            $pagination = [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $creances->count(),
                'last_page' => ceil($creances->count() / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $creances->count()),
            ];

            return response()->json([
                'data' => $creancesPaginated->values(),
                'pagination' => $pagination,
                'statistiques' => $statistiques,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des créances: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la récupération des créances'], 500);
        }
    }

    /**
     * Enregistrer un paiement sur une facture
     */
    public function paiement(Request $request)
    {
        try {
            $validated = $request->validate([
                'creance_id' => 'nullable|exists:facture_vente_directs,id',
                'creance_uuid' => 'nullable|exists:facture_vente_directs,uuid',
                'montant' => 'required|numeric|min:0.01',
                'mode_paiement' => 'required_without:mode_paiement_uuid|nullable|exists:mode_paiements,id',
                'mode_paiement_uuid' => 'required_without:mode_paiement|nullable|exists:mode_paiements,uuid',
                'date_paiement' => 'required|date',
                'reference' => 'nullable|string',
                'observations' => 'nullable|string',
            ]);

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'creance' => 'facture_vente_directs',
                'mode_paiement' => 'mode_paiements',
            ]);

            if (empty($validated['creance_id'] ?? null) && ! empty($validated['creance_uuid'])) {
                $validated['creance_id'] = \App\Services\UuidForeignKeyResolver::idForUuid('facture_vente_directs', $validated['creance_uuid']);
            }
            if (empty($validated['mode_paiement']) && ! empty($validated['mode_paiement_uuid'])) {
                $validated['mode_paiement'] = \App\Services\UuidForeignKeyResolver::idForUuid('mode_paiements', $validated['mode_paiement_uuid']);
            }
            if (empty($validated['creance_id'] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['creance_id' => 'Créance requise.']);
            }
            if (empty($validated['mode_paiement'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['mode_paiement' => 'Le mode de paiement est requis.']);
            }
            $request->merge($validated);

            DB::beginTransaction();

            $facture = FactureVenteDirect::findOrFail($request->creance_id);

            // Vérifier que la facture est à crédit ou a une échéance
            if ($facture->mode_paiement !== 'Crédit' && ! $facture->date_echeance) {
                return response()->json(['error' => 'Cette facture n\'est pas à crédit et n\'a pas d\'échéance'], 400);
            }

            // Calculer les montants avant/après avec la nouvelle logique
            $paiementsAvant = $facture->paiements()->sum('montant');
            $montantAvantPaiement = $facture->acompte + $paiementsAvant;
            $montantApresPaiement = $montantAvantPaiement + $request->montant;
            $resteAvantPaiement = $facture->total_ttc - $montantAvantPaiement;
            $resteApresPaiement = $facture->total_ttc - $montantApresPaiement;

            // Vérifier que le montant ne dépasse pas le reste à payer
            if ($request->montant > $resteAvantPaiement) {
                return response()->json([
                    'error' => 'Le montant dépasse le reste à payer ('.number_format($resteAvantPaiement, 0, ',', ' ').' FCFA)',
                ], 400);
            }

            // Déterminer le type de paiement
            $typePaiement = 'paiement_partiel';
            if ($resteApresPaiement <= 0) {
                $typePaiement = 'paiement_final';
            } elseif ($request->montant == $facture->acompte && $paiementsAvant == 0) {
                $typePaiement = 'acompte';
            }

            // Enregistrer le paiement avec tous les champs calculés
            $paiement = $facture->paiements()->create([
                'montant' => $request->montant,
                'mode_paiement_id' => $request->mode_paiement, 'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $request->mode_paiement),
                'type_paiement' => $typePaiement,
                'montant_avant_paiement' => $montantAvantPaiement,
                'montant_apres_paiement' => $montantApresPaiement,
                'reste_a_payer_avant' => $resteAvantPaiement,
                'reste_a_payer_apres' => $resteApresPaiement,
                'date_paiement' => $request->date_paiement,
                'reference' => $request->reference,
                'observations' => $request->observations,
                'valide_par' => Auth::id(),
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                'date_validation' => now(),
            ]);

            // Mettre à jour le statut de la facture si complètement payée
            if ($resteApresPaiement <= 0) {
                $facture->update(['statut' => 'payée']);
            }

            // Mettre à jour le suivi de créance si il existe
            $suiviCreance = \App\Models\SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))->first();
            if ($suiviCreance) {
                $nouveauReste = $suiviCreance->montant_restant - $request->montant;

                // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
                $toleranceArrondi = 2.0;
                if ($nouveauReste < 0 || $nouveauReste < $toleranceArrondi) {
                    $nouveauReste = 0; // Éviter les valeurs négatives et les montants résiduels dus aux arrondis
                }

                $nouveauPourcentage = $facture->total_ttc > 0 ? (($facture->acompte + $facture->paiements()->sum('montant')) / $facture->total_ttc) * 100 : 0;

                // Si le reste est à 0, mettre le pourcentage à 100%
                if ($nouveauReste == 0 && $facture->total_ttc > 0) {
                    $nouveauPourcentage = 100.00;
                }

                $suiviCreance->update([
                    'montant_restant' => $nouveauReste,
                    'pourcentage_paye' => $nouveauPourcentage,
                    'date_dernier_paiement' => $request->date_paiement,
                ]);

                // Mettre à jour le statut (marquer comme soldé si reste <= 0 ou < tolérance)
                $suiviCreance->updateStatut();
            }

            // Comptabiliser le paiement
            $this->comptabiliserPaiement($facture, $paiement);

            DB::commit();

            // Log du paiement
            Log::info('Paiement enregistré', [
                'paiement_id' => $paiement->id,
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'montant' => $request->montant,
                'type' => $typePaiement,
                'reste_apres' => $resteApresPaiement,
            ]);

            return response()->json([
                'message' => 'Paiement enregistré avec succès',
                'paiement' => $paiement,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'enregistrement du paiement', [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
            ]);

            return response()->json(['error' => 'Erreur lors de l\'enregistrement du paiement'], 500);
        }
    }

    /**
     * Comptabiliser un paiement
     */
    private function comptabiliserPaiement($facture, $paiement)
    {
        try {
            // Pour l'instant, juste logger le paiement
            // La comptabilisation sera implémentée plus tard
            Log::info('Paiement enregistré', [
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'montant' => $paiement->montant,
                'mode_paiement_id' => $paiement->mode_paiement_id, 'mode_paiement_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $paiement->mode_paiement_id),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la comptabilisation du paiement: '.$e->getMessage());
            throw $e;
        }
    }

    /**
     * Exporter les créances
     */
    public function exportCreances(Request $request)
    {
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        try {
            // Récupérer les données des créances
            $creances = $this->creances($request);
            $data = json_decode($creances->getContent(), true);

            $filename = 'creances_'.date('Y-m-d_H-i-s').'.csv';

            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ];

            $callback = function () use ($data) {
                $file = fopen('php://output', 'w');

                // En-têtes CSV
                fputcsv($file, [
                    'Client',
                    'Numéro Facture',
                    'Date Facture',
                    'Date Échéance',
                    'Montant TTC',
                    'Reste à Payer',
                    'Jours Retard',
                    'Statut',
                ]);

                // Données
                foreach ($data['data'] as $creance) {
                    fputcsv($file, [
                        $creance['client_nom'],
                        $creance['numero_facture'],
                        $creance['date_facture'],
                        $creance['date_echeance'],
                        $creance['montant_ttc'],
                        $creance['reste_a_payer'],
                        $creance['jours_retard'],
                        $creance['statut'],
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de l\'export'], 500);
        }
    }

    /**
     * Calculer la date d'échéance selon le client et le mode de paiement
     */
    private function calculerDateEcheance(Request $request)
    {
        // Si paiement comptant, échéance = date facture
        if ($request->mode_paiement === 'Comptant') {
            return now();
        }

        // Récupérer le délai du client seulement si client_id existe
        $delaiClient = 30; // Défaut 30 jours
        if ($request->client_id && $request->client_type === 'client') {
            $client = Client::find($request->client_id);
            $delaiClient = $client ? ($client->delai_echeance ?? 30) : 30;
        }

        // Récupérer le délai du mode de paiement si configuré
        $modePaiement = ModePaiement::where('libelle', $request->mode_paiement)->first();
        $delaiModePaiement = $modePaiement ? $modePaiement->delai_echeance : null;

        // Utiliser le délai du mode de paiement s'il existe, sinon celui du client
        $delaiFinal = $delaiModePaiement ?? $delaiClient;

        return now()->addDays($delaiFinal);
    }

    // Méthodes pour le suivi des échéances
    public function getEcheances(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        try {
            // Récupérer uniquement les proformas validés (vraies créances)
            // Les ventes directes ne sont pas des créances car paiement immédiat à la caisse
            $query = FactureVenteDirect::with(['client', 'paiements'])
                ->where('type_facture', 'proforma')
                ->where('statut', 'validée');

            // Appliquer les filtres
            if ($request->filled('client_uuid')) {
                $clientId = \App\Services\UuidForeignKeyResolver::idForUuid('clients', $request->client_uuid);
                if ($clientId) {
                    $query->where('client_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('clients', $clientId));
                }
            } elseif ($request->filled('client_id')) {
                $query->where('client_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id));
            }

            $agenceId = $request->input('agence_id');
            $agenceUuid = $request->input('agence_uuid');
            if (! $agenceId && $agenceUuid) {
                $agenceId = \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceUuid);
            }
            if ($agenceId) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            }

            if ($request->filled('statut')) {
                switch ($request->statut) {
                    case 'a_venir':
                        $query->where('date_echeance', '>=', now());
                        break;
                    case 'en_retard':
                        $query->where('date_echeance', '<', now());
                        break;
                    case 'recouvrement':
                        // Factures en recouvrement (statut = 'recouvrement')
                        $query->where('statut', 'recouvrement');
                        break;
                }
            }

            if ($request->filled('date_debut')) {
                $query->where('date_echeance', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->where('date_echeance', '<=', $request->date_fin);
            }

            if ($request->filled('montant_min')) {
                $query->where('total_ttc', '>=', $request->montant_min);
            }

            $query->with(['avoirsValides']);
            $factures = $query->get();

            // Traiter les données
            $echeancesAVenir = [];
            $echeancesEnRetard = [];
            $aujourdhui = now()->startOfDay();

            foreach ($factures as $facture) {
                $resteAPayer = $facture->reste_a_payer;

                if ($resteAPayer <= 0) {
                    continue;
                }

                $dateEcheance = \Carbon\Carbon::parse($facture->date_echeance)->startOfDay();
                $joursRetard = max(0, $dateEcheance->diffInDays($aujourdhui, false));
                $joursRestants = max(0, $aujourdhui->diffInDays($dateEcheance, false));

                // Déterminer le statut
                $statut = 'a_venir';
                if ($joursRetard > 0) {
                    // Calculer le seuil de recouvrement
                    $delaiClient = $facture->client->delai_echeance ?? 30;
                    $seuilRecouvrement = $delaiClient + 30; // 30 jours de marge après l'échéance

                    if ($joursRetard > $seuilRecouvrement) {
                        $statut = 'recouvrement';
                    } else {
                        $statut = 'en_retard';
                    }
                }

                $echeance = [
                    'id' => $facture->id,
                    'client_id' => $facture->client_id,
                    'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $facture->client_id),
                    'client_nom' => $facture->client ? $facture->client->nom : 'Client inconnu',
                    'client_code' => $facture->client ? $facture->client->code : '',
                    'numero_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture,
                    'date_echeance' => $facture->date_echeance,
                    'montant' => $resteAPayer,
                    'montant_ttc' => $facture->total_ttc,
                    'acompte' => $facture->acompte,
                    'reste_a_payer' => $resteAPayer,
                    'jours_retard' => $joursRetard,
                    'jours_restants' => $joursRestants,
                    'statut' => $statut,
                    'facture_id' => $facture->id,
                    'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                ];

                if ($statut === 'recouvrement') {
                    $echeancesEnRetard[] = $echeance; // Les factures en recouvrement sont aussi en retard
                } elseif ($joursRetard > 0) {
                    $echeancesEnRetard[] = $echeance;
                } else {
                    $echeancesAVenir[] = $echeance;
                }
            }

            // Combiner toutes les échéances
            $toutesEcheances = array_merge($echeancesAVenir, $echeancesEnRetard);

            // Calculer les statistiques
            $echeancesRecouvrement = array_filter($toutesEcheances, function ($e) {
                return $e['statut'] === 'recouvrement';
            });

            $statistiques = [
                'total_echeances' => array_sum(array_column($toutesEcheances, 'montant')),
                'nombre_echeances' => count($toutesEcheances),
                'a_venir_7j' => array_sum(array_column(array_filter($echeancesAVenir, function ($e) {
                    return $e['jours_restants'] <= 7;
                }), 'montant')),
                'nombre_a_venir_7j' => count(array_filter($echeancesAVenir, function ($e) {
                    return $e['jours_restants'] <= 7;
                })),
                'en_retard' => array_sum(array_column($echeancesEnRetard, 'montant')),
                'nombre_en_retard' => count($echeancesEnRetard),
                'recouvrement' => array_sum(array_column($echeancesRecouvrement, 'montant')),
                'nombre_recouvrement' => count($echeancesRecouvrement),
            ];

            return response()->json([
                'echeances' => $toutesEcheances,
                'statistiques' => $statistiques,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur dans getEcheances: '.$e->getMessage());

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function envoyerRappel($id)
    {
        try {
            $facture = FactureVenteDirect::with('client')->findOrFail($id);

            // Logique d'envoi de rappel (email, SMS, etc.)
            // Pour l'instant, on log l'action
            \Illuminate\Support\Facades\Log::info('Rappel envoyé pour la facture', [
                'facture_id' => $facture->id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'client' => $facture->client->nom,
                'date_echeance' => $facture->date_echeance,
            ]);

            return response()->json(['message' => 'Rappel envoyé avec succès']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function envoyerRelance($id)
    {
        try {
            $facture = FactureVenteDirect::with('client')->findOrFail($id);

            // Logique d'envoi de relance
            \Illuminate\Support\Facades\Log::info('Relance envoyée pour la facture', [
                'facture_id' => $facture->id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'client' => $facture->client->nom,
                'date_echeance' => $facture->date_echeance,
                'jours_retard' => now()->diffInDays($facture->date_echeance, false),
            ]);

            return response()->json(['message' => 'Relance envoyée avec succès']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function miseEnRecouvrement($id)
    {
        try {
            $facture = FactureVenteDirect::with('client')->findOrFail($id);

            // Marquer la facture comme mise en recouvrement
            $facture->update(['statut' => 'recouvrement']);

            \Illuminate\Support\Facades\Log::info('Facture mise en recouvrement', [
                'facture_id' => $facture->id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'client' => $facture->client->nom,
                'date_echeance' => $facture->date_echeance,
            ]);

            return response()->json(['message' => 'Facture mise en recouvrement']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function modifierEcheance(Request $request, $id)
    {
        try {
            $facture = FactureVenteDirect::findOrFail($id);

            $request->validate([
                'date_echeance' => 'required|date',
            ]);

            $facture->update([
                'date_echeance' => $request->date_echeance,
            ]);

            return response()->json(['message' => 'Échéance modifiée avec succès']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getClientsEcheances(Request $request)
    {
        try {
            // Clients avec proformas validés uniquement (vraies créances)
            $query = Client::with(['factures' => function ($query) {
                $query->where('type_facture', 'proforma')
                    ->where('statut', 'validée')
                    ->where('total_ttc', '>', 0);
            }]);

            // Filtres
            if ($request->filled('type_client')) {
                $query->where('type_client', $request->type_client);
            }

            $clients = $query->get()
                ->map(function ($client) {
                    $facturesActives = $client->factures->filter(function ($facture) {
                        $totalPaye = $facture->acompte + ($facture->paiements->sum('montant') ?? 0);

                        return $facture->total_ttc > $totalPaye;
                    });

                    return [
                        'id' => $client->id,
                        'nom' => $client->nom,
                        'code' => $client->code,
                        'type_client' => $client->type_client ?? 'particulier',
                        'delai_echeance' => $client->delai_echeance ?? 30,
                        'nombre_echeances' => $facturesActives->count(),
                        'montant_total' => $facturesActives->sum(function ($facture) {
                            $totalPaye = $facture->acompte + ($facture->paiements->sum('montant') ?? 0);

                            return $facture->total_ttc - $totalPaye;
                        }),
                    ];
                })
                ->filter(function ($client) use ($request) {
                    // Filtres supplémentaires après récupération
                    if ($request->filled('delai_min') && $client['delai_echeance'] < (int) $request->delai_min) {
                        return false;
                    }
                    if ($request->filled('delai_max') && $client['delai_echeance'] > (int) $request->delai_max) {
                        return false;
                    }
                    if ($request->filled('montant_min') && $client['montant_total'] < (float) $request->montant_min) {
                        return false;
                    }

                    return $client['nombre_echeances'] > 0;
                })
                ->values();

            return response()->json($clients);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur dans getClientsEcheances: '.$e->getMessage());

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getPaiementsEcheances(Request $request)
    {
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        try {
            $query = Paiement::with(['facture.client', 'modePaiement'])
                ->whereHas('facture', function ($query) {
                    $query->whereNotNull('date_echeance');
                });

            // Filtres
            if ($request->filled('client_uuid')) {
                $clientId = \App\Services\UuidForeignKeyResolver::idForUuid('clients', $request->client_uuid);
                if ($clientId) {
                    $query->whereHas('facture', function ($q) use ($clientId) {
                        $q->where('client_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('clients', $clientId));
                    });
                }
            } elseif ($request->filled('client_id')) {
                $query->whereHas('facture', function ($q) use ($request) {
                    $q->where('client_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('clients', $request->client_id));
                });
            }

            $modePaiementId = $request->input('mode_paiement');
            $modePaiementUuid = $request->input('mode_paiement_uuid');
            if (! $modePaiementId && $modePaiementUuid) {
                $modePaiementId = \App\Services\UuidForeignKeyResolver::idForUuid('mode_paiements', $modePaiementUuid);
            }
            if ($modePaiementId) {
                $query->where('mode_paiement_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('mode_paiements', $modePaiementId));
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_paiement', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_paiement', '<=', $request->date_fin);
            }

            if ($request->filled('montant_min')) {
                $query->where('montant', '>=', $request->montant_min);
            }

            $paiements = $query->orderBy('date_paiement', 'desc')
                ->get()
                ->map(function ($paiement) {
                    return [
                        'id' => $paiement->id,
                        'client_nom' => $paiement->facture->client->nom ?? 'N/A',
                        'numero_facture' => $paiement->facture->code_facture ?? 'N/A',
                        'date_paiement' => $paiement->date_paiement,
                        'montant' => $paiement->montant,
                        'mode_paiement' => $paiement->modePaiement->libelle ?? 'N/A',
                        'reference' => $paiement->reference,
                    ];
                });

            return response()->json($paiements);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur dans getPaiementsEcheances: '.$e->getMessage());

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Récupérer les alertes de créances
     */
    public function getAlertes(Request $request)
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            // Alertes uniquement pour les proformas validés (vraies créances)
            // On ne charge que les échéances pertinentes (retard ou à venir sous 7 jours)
            // et on utilise des agrégats SQL au lieu de charger toutes les lignes de paiements/avoirs.
            $query = FactureVenteDirect::where('type_facture', 'proforma')
                ->where('statut', 'validée')
                ->whereNotNull('date_echeance')
                ->whereDate('date_echeance', '<=', now()->addDays(7)->toDateString())
                ->with(['client'])
                ->withSum('paiements', 'montant')
                ->withSum('avoirsValides', 'montant_ttc')
                ->filterByAgency();

            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                $query->whereRaw('1 = 0');
            }

            $user = Auth::user();
            $agenceId = $request->input('agence_id');
            $agenceUuid = $request->input('agence_uuid');
            if (! $agenceId && $agenceUuid) {
                $agenceId = \App\Services\UuidForeignKeyResolver::idForUuid('agences', $agenceUuid);
            }
            if ($user && $user->canViewAllAgencies() && $agenceId) {
                if (in_array((int) $agenceId, array_map('intval', $validAgencyIds), true)) {
                    $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
                }
            }

            $calculReste = fn ($facture): float => (float) $facture->total_ttc
                - (float) $facture->acompte
                - (float) ($facture->paiements_sum_montant ?? 0)
                - (float) ($facture->avoirs_valides_sum_montant_ttc ?? 0);

            $creancesActives = $query->get()
                ->filter(fn ($facture) => $calculReste($facture) > 0);

            $alertes = [];

            foreach ($creancesActives as $facture) {
                $dateEcheance = \Carbon\Carbon::parse($facture->date_echeance);
                $aujourdhui = \Carbon\Carbon::now();
                $joursRetard = max(0, $dateEcheance->diffInDays($aujourdhui, false));
                $joursRestants = max(0, $aujourdhui->diffInDays($dateEcheance, false));

                $resteAPayer = $calculReste($facture);

                $clientNom = $facture->client ? $facture->client->nom : 'Client inconnu';

                // Échéance proche (7 jours avant)
                if ($joursRestants <= 7 && $joursRestants > 0) {
                    $alertes[] = [
                        'id' => $facture->id,
                        'type' => 'echeance_proche',
                        'facture_id' => $facture->id,
                        'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                        'client_nom' => $clientNom,
                        'numero_facture' => $facture->code_facture,
                        'date_echeance' => $dateEcheance->format('Y-m-d'),
                        'jours_restants' => $joursRestants,
                        'jours_retard' => 0,
                        'montant' => $resteAPayer,
                        'message' => "Échéance dans {$joursRestants} jour(s)",
                    ];
                }

                // Relance (1-30 jours de retard)
                if ($joursRetard > 0 && $joursRetard <= 30) {
                    $alertes[] = [
                        'id' => $facture->id,
                        'type' => 'relance',
                        'facture_id' => $facture->id,
                        'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                        'client_nom' => $clientNom,
                        'numero_facture' => $facture->code_facture,
                        'date_echeance' => $dateEcheance->format('Y-m-d'),
                        'jours_restants' => 0,
                        'jours_retard' => $joursRetard,
                        'montant' => $resteAPayer,
                        'message' => "En retard de {$joursRetard} jour(s)",
                    ];
                }

                // Recouvrement (>30 jours de retard)
                if ($joursRetard > 30) {
                    $alertes[] = [
                        'id' => $facture->id,
                        'type' => 'recouvrement',
                        'facture_id' => $facture->id,
                        'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                        'client_nom' => $clientNom,
                        'numero_facture' => $facture->code_facture,
                        'date_echeance' => $dateEcheance->format('Y-m-d'),
                        'jours_restants' => 0,
                        'jours_retard' => $joursRetard,
                        'montant' => $resteAPayer,
                        'message' => "En retard de {$joursRetard} jour(s) - Recouvrement nécessaire",
                    ];
                }
            }

            return response()->json($alertes);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur dans getAlertes: '.$e->getMessage());

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Générer un code de facture unique
     */
    public function genererCode()
    {
        try {
            $annee = date('Y');
            $derniereFacture = FactureVenteDirect::where('code_facture', 'like', "FACT-{$annee}-%")
                ->orderBy('code_facture', 'desc')
                ->first();

            if ($derniereFacture) {
                $dernierNumero = (int) substr($derniereFacture->code_facture, -4);
                $nouveauNumero = $dernierNumero + 1;
            } else {
                $nouveauNumero = 1;
            }

            $code = sprintf('FACT-%s-%04d', $annee, $nouveauNumero);

            return response()->json(['code' => $code]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la génération du code'], 500);
        }
    }

    /**
     * Confirmer une facture par un vendeur (passer de brouillon à en_attente)
     * Sans déduction de stock ni comptabilisation
     */
    public function confirmer($id)
    {
        try {
            $facture = FactureVenteDirect::findOrFail($id);

            // Vérifier que la facture est en brouillon
            if ($facture->statut !== 'brouillon') {
                return response()->json([
                    'error' => 'Cette facture ne peut pas être confirmée. Statut actuel : '.$facture->statut,
                ], 400);
            }

            // Vérifier que l'utilisateur connecté est un vendeur
            $user = Auth::user();
            if (! $user || $user->authenticatable_type !== 'App\Models\Vendeur') {
                return response()->json([
                    'error' => 'Seuls les vendeurs peuvent confirmer une facture',
                ], 403);
            }

            // Récupérer les données du vendeur
            $vendeur = $user->authenticatable;
            if (! $vendeur) {
                return response()->json([
                    'error' => 'Données du vendeur introuvables',
                ], 404);
            }

            // Mettre à jour la facture
            $facture->update([
                'statut' => 'en_attente',
                'vendeur' => ($vendeur->prenom ?? '').' '.($vendeur->nom ?? ''),
                'vendeur_id' => $vendeur->id,
                'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $vendeur->id),
                'confirme_par' => Auth::id(),
                'confirme_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
            ]);

            Log::info('Facture confirmée par vendeur', [
                'facture_id' => $id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $id),
                'code_facture' => $facture->code_facture,
                'vendeur_id' => $vendeur->id,
                'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $vendeur->id),
                'vendeur_nom' => $facture->vendeur,
                'nouveau_statut' => 'en_attente',
            ]);

            return response()->json([
                'message' => 'Facture confirmée avec succès',
                'facture' => $facture->fresh(),
                'statut' => $facture->statut,
                'vendeur' => $facture->vendeur,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la confirmation de la facture', [
                'facture_id' => $id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $id),
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la confirmation de la facture : '.$e->getMessage()], 500);
        }
    }

    /**
     * Valider une facture (changer le statut et le type_document)
     */
    public function valider(Request $request, $id)
    {
        if ($request->filled('caisse_uuid') && ! $request->filled('caisse_id')) {
            $request->merge(['caisse_id' => \App\Services\UuidForeignKeyResolver::value($request, 'caisse', 'caisses')]);
        }
        try {
            $facture = FactureVenteDirect::findOrFail($id);

            // Vérifier que la facture est en attente ou en brouillon
            if (! in_array($facture->statut, ['en_attente', 'brouillon'])) {
                return response()->json([
                    'error' => 'Cette facture ne peut pas être validée. Statut actuel : '.$facture->statut,
                ], 400);
            }

            // Récupérer le caisse_id depuis la requête si fourni
            $caisseId = $request->input('caisse_id');
            $caisseUuid = $request->input('caisse_uuid');
            if (! $caisseId && $caisseUuid) {
                $caisseId = \App\Services\UuidForeignKeyResolver::idForUuid('caisses', $caisseUuid);
            }

            // Valider la facture avec le caisse_id optionnel
            // La méthode valider() du modèle enregistrera automatiquement valide_par si Auth::check()
            $facture->valider($caisseId);

            // Recharger la facture depuis la base avec toutes les relations
            $facture->refresh();
            $facture->load([
                'creePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'validePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'annulePar' => function ($query) {
                    $query->with('authenticatable');
                },
                'client',
                'commercial',
                'agence',
                'vendeur',
            ]);

            // Debug : vérifier que valide_par est bien enregistré et que les relations fonctionnent
            Log::info('Facture après validation et rechargement', [
                'facture_id' => $facture->id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'code_facture' => $facture->code_facture,
                'valide_par' => $facture->valide_par,
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $facture->valide_par),
                'valide_par_nom' => $facture->valide_par_nom,
                'created_by' => $facture->created_by,
                'created_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $facture->created_by),
                'cree_par_nom' => $facture->cree_par_nom,
                'validePar_loaded' => $facture->relationLoaded('validePar'),
                'validePar_user' => $facture->validePar ? [
                    'id' => $facture->validePar->id,
                    'authenticatable_type' => $facture->validePar->authenticatable_type,
                    'authenticatable_loaded' => $facture->validePar->relationLoaded('authenticatable'),
                    'authenticatable' => $facture->validePar->authenticatable ? [
                        'nom' => $facture->validePar->authenticatable->nom ?? null,
                        'prenom' => $facture->validePar->authenticatable->prenom ?? null,
                        'nom_complet' => $facture->validePar->authenticatable->nom_complet ?? null,
                    ] : null,
                ] : null,
            ]);

            return response()->json([
                'message' => 'Facture validée avec succès',
                'facture' => $facture,
                'statut' => $facture->statut,
                'type_document' => $facture->type_document,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la validation de la facture', [
                'facture_id' => $id,
                'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $id),
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de la validation de la facture : '.$e->getMessage()], 500);
        }
    }

    /** @return array{unite: string, multiplicateur: float} */
    private function conditionnementPourArticle(Article $article, string $typeUnite): array
    {
        if ($typeUnite !== 'pack' || $article->type === 'service') {
            return [
                'unite' => $article->type === 'service' ? ($article->unite ?: 'Service') : 'Pièce',
                'multiplicateur' => 1.0,
            ];
        }

        $conditionnement = app(ConditionnementResolver::class)->forArticle($article);

        return [
            'unite' => $conditionnement['conditionnement'],
            'multiplicateur' => $conditionnement['multiplicateur'],
        ];
    }
}
