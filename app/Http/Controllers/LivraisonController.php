<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\BordereauLivraison;
use App\Models\Client;
use App\Models\LigneSortieStock;
use App\Models\Livraison;
use App\Models\SortieStock;
use App\Services\ConditionnementResolver;
use App\Services\LivraisonCreationService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LivraisonController extends Controller
{
    /**
     * Afficher la liste des livraisons
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Livraison::with(['bordereau', 'client', 'transporteur', 'commenceur', 'termineur', 'annuleur', 'points', 'tournee']);

            // Filtre par agence via la relation bordereau
            $user = auth()->user();
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();

            if ($user && ! $user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    $query->whereHas('bordereau', function ($bordereauQuery) use ($agenceId) {
                        $bordereauQuery->where(
                            UuidForeignKeyResolver::columnFor('bordereaux_livraison', 'agence_uuid'),
                            UuidForeignKeyResolver::pivotValue('bordereaux_livraison', 'agence_uuid', 'agences', $agenceId)
                        );
                    });
                } else {
                    // Si l'utilisateur n'a pas d'agence ou si l'agence est en construction, ne rien retourner
                    $query->whereRaw('1 = 0');
                }
            } else {
                // Pour les super admins/superviseurs, exclure les bordereaux des agences en construction
                if (! empty($validAgencyIds)) {
                    $query->whereHas('bordereau', function ($bordereauQuery) use ($validAgencyIds) {
                        $bordereauQuery->whereIn(
                            UuidForeignKeyResolver::columnFor('bordereaux_livraison', 'agence_uuid'),
                            UuidForeignKeyResolver::keyValues('agences', $validAgencyIds)
                        );
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            // Recherche par code livraison, client
            if ($request->has('recherche') && ! empty($request->recherche)) {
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
            if ($request->has('statut') && ! empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            // Livraisons disponibles pour une nouvelle tournée
            if ($request->boolean('sans_tournee')) {
                $query->whereNull('tournee_id');
            }

            // Filtre par date début
            if ($request->has('date_debut') && ! empty($request->date_debut)) {
                $query->where('date_livraison', '>=', $request->date_debut);
            }

            // Filtre par date fin
            if ($request->has('date_fin') && ! empty($request->date_fin)) {
                $query->where('date_livraison', '<=', $request->date_fin);
            }

            $formaterLivraison = function ($livraison) {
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
                    'mode_livraison' => $livraison->mode_livraison ?? 'directe',
                    'geolocalisation' => (bool) $livraison->geolocalisation,
                    'statut' => $livraison->statut,
                    'transporteur_id' => $livraison->transporteur_id, 'transporteur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('transporteurs', $livraison->transporteur_id),
                    'transporteur' => $livraison->transporteur?->nom,
                    'progression' => $livraison->progression,
                    'tournee_id' => $livraison->tournee_id,
                    'code_tournee' => $livraison->tournee?->code_tournee,
                    'ordre_tournee' => $livraison->ordre_tournee,
                    'points' => $livraison->points->map(fn ($point) => [
                        'id' => $point->id,
                        'ordre' => $point->ordre,
                        'libelle' => $point->libelle,
                        'statut' => $point->statut,
                        'date_validation' => $point->date_validation?->toIso8601String(),
                    ])->values(),
                    'commence_par' => $livraison->commenceur ? $livraison->commenceur->name : null, 'commence_par_uuid' => UuidForeignKeyResolver::keyValue('users', $livraison->commenceur?->id),
                    'termine_par' => $livraison->termineur ? $livraison->termineur->name : null, 'termine_par_uuid' => UuidForeignKeyResolver::keyValue('users', $livraison->termineur?->id),
                    'annule_par' => $livraison->annuleur ? $livraison->annuleur->name : null, 'annule_par_uuid' => UuidForeignKeyResolver::keyValue('users', $livraison->annuleur?->id),
                    'action_par' => $actionPar,
                    'action_label' => $actionLabel,
                ];
            };

            $query->orderBy('created_at', 'desc');

            if ($request->boolean('paginate')) {
                $parPage = (int) $request->integer('per_page', 10);
                $parPage = $parPage > 0 ? min($parPage, 100) : 10;

                $paginateur = $query->paginate($parPage);
                $paginateur->through($formaterLivraison);

                return response()->json($paginateur);
            }

            $livraisons = $query->get()->map($formaterLivraison);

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
            $livraison->load([
                'bordereau',
                'client',
                'transporteur.user',
                'tournee',
                'articles.article',
                'points.articles.article',
                'points.valideur',
                'positions.user',
            ]);

            $livraison->setAttribute('progression', $livraison->progression);

            if ($livraison->tournee) {
                $livraison->tournee->loadCount('livraisons');
            }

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
        if ($request->filled('transporteur_uuid') && ! $request->filled('transporteur_id')) {
            $request->merge(['transporteur_id' => \App\Services\UuidForeignKeyResolver::value($request, 'transporteur', 'transporteurs')]);
        }
        if ($request->filled('bordereau_uuid') && ! $request->filled('bordereau_id')) {
            $request->merge(['bordereau_id' => \App\Services\UuidForeignKeyResolver::value($request, 'bordereau', 'bordereaux_livraison')]);
        }
        $request->validate([
            'bordereau_id' => 'required_without:bordereau_uuid|nullable|exists:bordereaux_livraison,id',

            'bordereau_uuid' => 'required_without:bordereau_id|nullable|exists:bordereaux_livraison,uuid',
            'date_livraison' => 'required|date',
            'type_livraison' => 'required|in:complete,partielle,urgente,programmee',
            'transporteur_id' => 'nullable|exists:transporteurs,id',

            'transporteur_uuid' => 'nullable|exists:transporteurs,uuid',
            'date_prevue' => 'required|date',
            'heure_prevue' => 'nullable|string',
            'adresse_livraison' => 'required|string|max:500',
            'contact_livraison' => 'required|string|max:255',
            'observations' => 'nullable|string|max:1000',
            'remarques_livraison' => 'nullable|string|max:1000',
            'articles' => 'required|array|min:1',
        ]);

        try {
            $bordereau = UuidForeignKeyResolver::findModel(
                BordereauLivraison::class,
                $request->bordereau_uuid ?: $request->bordereau_id
            );
            abort_if(! $bordereau, 404, 'Le bordereau sélectionné est introuvable.');
            $bordereau->load('client');
            $this->chargerArticlesDuBordereau($bordereau);

            $livraison = app(LivraisonCreationService::class)->creer(
                $bordereau,
                $request->input('articles', []),
                [
                    'date_livraison' => $request->date_livraison,
                    'type_livraison' => $request->type_livraison,
                    'adresse_livraison' => $request->adresse_livraison,
                    'contact_livraison' => $request->contact_livraison,
                    'transporteur_id' => $request->transporteur_id, 'transporteur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('transporteurs', $request->transporteur_id),
                    'date_prevue' => $request->date_prevue,
                    'heure_prevue' => $request->heure_prevue,
                    'observations' => $request->observations,
                    'remarques_livraison' => $request->remarques_livraison,
                    'statut' => 'en_preparation',
                ]
            );

            \App\Models\ActivityLog::log(
                action: 'created',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison créée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );

            return response()->json($livraison->fresh(), 201);
        } catch (ValidationException $e) {
            return response()->json([
                'error' => collect($e->errors())->flatten()->first(),
                'details' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur création livraison: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la création de la livraison: '.$e->getMessage()], 500);
        }
    }

    /**
     * Configurer et affecter une livraison (livreur, mode, points, géolocalisation).
     * La livraison passe au statut "assignee" (Affectée), le livreur la démarrera ensuite.
     */
    public function configurer(Request $request, Livraison $livraison): JsonResponse
    {
        try {
            if (! in_array($livraison->statut, ['en_preparation', 'assignee'], true)) {
                return response()->json(['error' => 'Cette livraison ne peut plus être configurée'], 400);
            }

            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'transporteur_id' => 'required_without:transporteur_uuid|nullable|exists:transporteurs,id',

                'transporteur_uuid' => 'required_without:transporteur_id|nullable|exists:transporteurs,uuid',
                'mode_livraison' => 'required|in:directe,multi_points',
                'geolocalisation' => 'required|boolean',
                'points' => 'required_if:mode_livraison,multi_points|array|min:2',
                'points.*.libelle' => 'required|string|max:255',
                'points.*.adresse' => 'nullable|string|max:500',
                'points.*.contact' => 'nullable|string|max:255',
                'points.*.date_prevue' => 'nullable|date',
                'points.*.notes' => 'nullable|string|max:1000',
                'points.*.articles' => 'required|array|min:1',
                'points.*.articles.*.ligne_livraison_id' => 'required|integer',
                'points.*.articles.*.quantite' => 'required|integer|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => 'Erreur de validation', 'details' => $validator->errors()], 422);
            }

            $data = $validator->validated();

            $livraison->load('articles');

            if ($livraison->articles->isEmpty()) {
                return response()->json(['error' => 'Impossible de configurer une livraison sans article'], 422);
            }

            $lignesParId = $livraison->articles->keyBy('id');

            $points = $data['mode_livraison'] === 'multi_points'
                ? $data['points']
                : [[
                    'libelle' => 'Livraison directe',
                    'adresse' => $livraison->adresse_livraison,
                    'contact' => $livraison->contact_livraison,
                    'notes' => null,
                    'articles' => $livraison->articles->map(fn ($ligne) => [
                        'ligne_livraison_id' => $ligne->id,
                        'quantite' => $ligne->quantite,
                    ])->all(),
                ]];

            // Vérifier que les quantités réparties ne dépassent pas les quantités livrées
            $quantitesAllouees = [];
            foreach ($points as $index => $point) {
                foreach ($point['articles'] as $allocation) {
                    $ligneId = (int) $allocation['ligne_livraison_id'];
                    if (! $lignesParId->has($ligneId)) {
                        return response()->json([
                            'error' => 'Erreur de validation',
                            'details' => ['points.'.$index.'.articles' => ['La ligne de livraison ne fait pas partie de cette livraison.']],
                        ], 422);
                    }

                    $quantitesAllouees[$ligneId] = ($quantitesAllouees[$ligneId] ?? 0) + (int) $allocation['quantite'];
                }
            }

            foreach ($quantitesAllouees as $ligneId => $quantite) {
                $ligne = $lignesParId->get($ligneId);
                if ($quantite > $ligne->quantite) {
                    return response()->json([
                        'error' => 'Erreur de validation',
                        'details' => ['points' => ['La quantité répartie dépasse la quantité de la ligne pour l\'article #'.$ligne->article_id.'.']],
                    ], 422);
                }
            }

            DB::beginTransaction();

            $livraison->points()->delete();

            $livraison->update([
                'transporteur_id' => $data['transporteur_id'] ?? null,
                'transporteur_uuid' => UuidForeignKeyResolver::pivotValue('livraisons', 'transporteur_uuid', 'transporteurs', $data['transporteur_id'] ?? null),
                'mode_livraison' => $data['mode_livraison'],
                'geolocalisation' => (bool) $data['geolocalisation'],
                'statut' => 'assignee',
            ]);

            foreach ($points as $index => $point) {
                $pointCree = $livraison->points()->create([
                    'ordre' => $index + 1,
                    'libelle' => $point['libelle'],
                    'adresse' => $point['adresse'] ?? null,
                    'contact' => $point['contact'] ?? null,
                    'date_prevue' => $point['date_prevue'] ?? null,
                    'notes' => $point['notes'] ?? null,
                    'statut' => \App\Models\LivraisonPoint::STATUT_EN_ATTENTE,
                ]);

                foreach ($point['articles'] as $allocation) {
                    $ligne = $lignesParId->get((int) $allocation['ligne_livraison_id']);

                    $pointCree->articles()->create([
                        'ligne_livraison_id' => $ligne->id,
                        'article_id' => $ligne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                        'quantite' => (int) $allocation['quantite'],
                        'type_unite' => $ligne->type_unite,
                        'conditionnement' => $ligne->conditionnement,
                        'multiplicateur' => $ligne->multiplicateur,
                    ]);
                }
            }

            DB::commit();

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison configurée et affectée ({$livraison->code_livraison})",
                properties: [
                    'code_livraison' => $livraison->code_livraison,
                    'transporteur_id' => $livraison->transporteur_id, 'transporteur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('transporteurs', $livraison->transporteur_id),
                    'mode_livraison' => $livraison->mode_livraison,
                    'geolocalisation' => $livraison->geolocalisation,
                ]
            );

            return response()->json([
                'message' => 'Livraison configurée et affectée au livreur',
                'livraison' => $livraison->fresh()->load('points.articles.article', 'transporteur'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur configuration livraison: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la configuration de la livraison: '.$e->getMessage()], 500);
        }
    }

    /**
     * Commencer une livraison
     * C'est à ce moment que les produits sortent et que le stock est déduit
     */
    public function commencer(Request $request, Livraison $livraison): JsonResponse
    {
        try {
            Log::info('Démarrage livraison:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id), 'statut_actuel' => $livraison->statut]);

            // Vérifier que la livraison peut être démarrée
            if (! in_array($livraison->statut, ['en_preparation', 'assignee'], true)) {
                return response()->json(['error' => 'Cette livraison ne peut plus être démarrée'], 400);
            }

            DB::beginTransaction();

            // Mettre à jour le statut de la livraison
            $livraison->update([
                'statut' => 'en_cours',
                'date_debut' => now(),
                'commence_par' => auth()->id(),
                'commence_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison démarrée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );

            Log::info('Statut livraison mis à jour:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id), 'nouveau_statut' => 'en_cours']);

            // Charger le bordereau avec l'agence et ses articles (lignes)
            $livraison->load('bordereau.agence', 'bordereau.client', 'bordereau.bonCommande', 'transporteur', 'articles');
            $this->chargerArticlesDuBordereau($livraison->bordereau);

            // Si le bordereau est lié à une facture vente directe, NE PAS déduire le stock ni créer de mouvement
            if ($livraison->bordereau->facture_vente_direct_id) {
                Log::info('Livraison issue d\'une facture vente directe : pas de déduction du stock', [
                    'livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id),
                    'bordereau_id' => $livraison->bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau->id),
                    'facture_vente_direct_id' => $livraison->bordereau->facture_vente_direct_id, 'facture_vente_direct_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $livraison->bordereau->facture_vente_direct_id),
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
                    $numeroSortie = 'BS'.str_pad((string) $livraison->bordereau->agence_id, 2, '0', STR_PAD_LEFT).
                                    now()->format('ymdHis').str_pad((string) $livraison->id, 3, '0', STR_PAD_LEFT);
                }

                // Vérifier l'unicité du numéro (au cas où plusieurs sorties seraient créées pour le même bordereau)
                $compteur = 1;
                $numeroOriginal = $numeroSortie;
                while (SortieStock::where('numero', $numeroSortie)->exists()) {
                    $numeroSortie = $numeroOriginal.'-'.str_pad((string) $compteur, 2, '0', STR_PAD_LEFT);
                    $compteur++;
                }

                $sortieStock = SortieStock::create(UuidForeignKeyResolver::pivotAttributes('sorties_stock', [
                    'numero' => $numeroSortie,
                    'date_sortie' => now()->toDateString(),
                    'motif' => 'Livraison Client',
                    'entrepot_id' => $livraison->bordereau->agence_id,
                    'entrepot_uuid' => UuidForeignKeyResolver::pivotValue('sorties_stock', 'entrepot_uuid', 'agences', $livraison->bordereau->agence_id),
                    'client' => $clientNom,
                    'numero_commande' => $numeroCommande,
                    'date_commande' => $dateCommande,
                    'mode_livraison' => $modeLivraison,
                    'commentaire' => 'Sortie automatique pour livraison '.$livraison->code_livraison,
                    'statut' => 'validee',
                    'valide_par' => auth()->id(),
                    'valide_par_uuid' => UuidForeignKeyResolver::pivotValue('sorties_stock', 'valide_par_uuid', 'users', auth()->id()),
                    'date_validation' => now(),
                ]));

                Log::info('Sortie de stock créée pour livraison:', [
                    'sortie_stock_id' => $sortieStock->id, 'sortie_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortieStock->id),
                    'numero' => $numeroSortie,
                    'livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id),
                    'code_livraison' => $livraison->code_livraison,
                ]);

                // Déduire le stock pour chaque article au démarrage de la livraison
                foreach ($livraison->articles as $articleLigne) {
                    // Utiliser type_unite depuis LigneLivraison si disponible, sinon depuis le bordereau
                    $typeUnite = $articleLigne->type_unite ?? null;
                    if (! $typeUnite) {
                        // Trouver la ligne correspondante dans le bordereau pour obtenir le type_unite
                        $ligneBordereau = $livraison->bordereau->articles->firstWhere(
                            UuidForeignKeyResolver::columnFor('lignes_bordereau_livraison', 'article_uuid'),
                            UuidForeignKeyResolver::pivotValue('lignes_bordereau_livraison', 'article_uuid', 'articles', $articleLigne->article_id)
                        );
                        $typeUnite = $ligneBordereau ? ($ligneBordereau->type_unite ?? 'pack') : 'pack';
                    }

                    // Charger l'article pour obtenir le conditionnement
                    $article = Article::with('categorie')->find($articleLigne->article_id);

                    // Calculer la quantité en pièces unitaires en fonction du type_unite
                    $quantiteEnPieces = $articleLigne->quantite;

                    // Si c'est un pack, multiplier par le conditionnement
                    if ($typeUnite === 'pack' && $article) {
                        $piecesParPack = (float) $articleLigne->multiplicateur > 1
                            ? (float) $articleLigne->multiplicateur
                            : app(ConditionnementResolver::class)->forArticle($article)['multiplicateur'];
                        $quantiteEnPieces = $articleLigne->quantite * $piecesParPack;

                        Log::info('Conversion quantité en pièces (pack):', [
                            'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                            'conditionnement' => $article->conditionnement,
                            'quantite_packs' => $articleLigne->quantite,
                            'pieces_par_pack' => $piecesParPack,
                            'quantite_pieces' => $quantiteEnPieces,
                            'type_unite' => $typeUnite,
                        ]);
                    } else {
                        // C'est déjà en pièces, pas de conversion nécessaire
                        Log::info('Quantité déjà en pièces:', [
                            'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                            'quantite_pieces' => $quantiteEnPieces,
                            'type_unite' => $typeUnite,
                        ]);
                    }

                    Log::info('Traitement article pour déduction stock:', [
                        'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                        'quantite_livree' => $articleLigne->quantite,
                        'type_unite' => $typeUnite,
                        'quantite_pieces_a_deduire' => $quantiteEnPieces,
                    ]);

                    // Vérifier si le bordereau a une agence
                    if (! $livraison->bordereau->agence_id) {
                        Log::warning('Bordereau sans agence:', ['bordereau_id' => $livraison->bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau->id)]);

                        continue; // Passer à l'article suivant
                    }

                    // Diminuer le stock de l'article (en pièces)
                    $colonneArticleStock = UuidForeignKeyResolver::columnFor('stocks_par_agence', 'article_uuid');
                    $colonneEntrepotStock = UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid');
                    $valeurArticleStock = UuidForeignKeyResolver::pivotValue('stocks_par_agence', 'article_uuid', 'articles', $articleLigne->article_id);
                    $valeurEntrepotStock = UuidForeignKeyResolver::pivotValue('stocks_par_agence', 'entrepot_uuid', 'agences', $livraison->bordereau->agence_id);

                    $stock = DB::table('stocks_par_agence')
                        ->where($colonneArticleStock, $valeurArticleStock)
                        ->where($colonneEntrepotStock, $valeurEntrepotStock)
                        ->first();

                    if ($stock) {
                        $nouveauStock = $stock->stock_actuel - $quantiteEnPieces;

                        DB::table('stocks_par_agence')
                            ->where($colonneArticleStock, $valeurArticleStock)
                            ->where($colonneEntrepotStock, $valeurEntrepotStock)
                            ->update([
                                'stock_actuel' => $nouveauStock,
                                'updated_at' => now(),
                            ]);

                        Log::info('Stock déduit:', [
                            'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                            'ancien_stock' => $stock->stock_actuel,
                            'quantite_deduite_pieces' => $quantiteEnPieces,
                            'nouveau_stock' => $nouveauStock,
                        ]);
                    } else {
                        Log::warning('Stock non trouvé:', [
                            'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                            'entrepot_id' => $livraison->bordereau->agence_id, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $livraison->bordereau->agence_id),
                        ]);
                    }

                    // Créer un mouvement de stock de sortie (en pièces)
                    DB::table('mouvements_stock')->insert(UuidForeignKeyResolver::pivotAttributes('mouvements_stock', [
                        'article_id' => $articleLigne->article_id,
                        'article_uuid' => UuidForeignKeyResolver::pivotValue('mouvements_stock', 'article_uuid', 'articles', $articleLigne->article_id),
                        'agence_id' => $livraison->bordereau->agence_id,
                        'agence_uuid' => UuidForeignKeyResolver::pivotValue('mouvements_stock', 'agence_uuid', 'agences', $livraison->bordereau->agence_id),
                        'type' => 'sortie',
                        'quantite' => $quantiteEnPieces,  // En pièces
                        'date' => now(),
                        'numero' => 'LIV-'.$livraison->code_livraison,
                        'prix_unitaire' => 0,
                        'montant_total_ht' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));

                    Log::info('Mouvement de stock créé:', [
                        'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                        'quantite_livree' => $articleLigne->quantite,
                        'type_unite' => $typeUnite,
                        'quantite_pieces' => $quantiteEnPieces,
                        'type' => 'sortie',
                        'numero' => 'LIV-'.$livraison->code_livraison,
                    ]);

                    // Créer une ligne de sortie de stock (quantité en pièces)
                    LigneSortieStock::create(UuidForeignKeyResolver::pivotAttributes('lignes_sorties_stock', [
                        'sortie_stock_id' => $sortieStock->id,
                        'sortie_stock_uuid' => UuidForeignKeyResolver::pivotValue('lignes_sorties_stock', 'sortie_stock_uuid', 'sorties_stock', $sortieStock->id),
                        'article_id' => $articleLigne->article_id,
                        'article_uuid' => UuidForeignKeyResolver::pivotValue('lignes_sorties_stock', 'article_uuid', 'articles', $articleLigne->article_id),
                        'quantite' => (int) $quantiteEnPieces,
                    ]));

                    Log::info('Ligne de sortie de stock créée:', [
                        'sortie_stock_id' => $sortieStock->id, 'sortie_stock_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('sorties_stock', $sortieStock->id),
                        'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                        'quantite_pieces' => $quantiteEnPieces,
                    ]);

                    // Mettre à jour le statut de l'article en "en_cours"
                    $articleLigne->update(['statut' => 'en_cours']);
                }
            }

            // Mettre à jour le statut du bordereau en "en_cours"
            $livraison->bordereau->update(['statut' => 'en_cours']);

            Log::info('Statut du bordereau mis à jour:', [
                'bordereau_id' => $livraison->bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau->id),
                'numero' => $livraison->bordereau->numero_bordereau,
                'nouveau_statut' => 'en_cours',
            ]);

            DB::commit();
            Log::info('Livraison démarrée avec succès et stock déduit:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id)]);

            return response()->json([
                'message' => 'Livraison commencée avec succès. Le stock a été déduit.',
                'livraison' => $livraison->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur démarrage livraison: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());

            return response()->json(['error' => 'Erreur lors du démarrage de la livraison: '.$e->getMessage()], 500);
        }
    }

    /**
     * Terminer une livraison
     * Note: Le stock a déjà été déduit lors du démarrage de la livraison
     */
    public function terminer(Request $request, Livraison $livraison): JsonResponse
    {
        try {
            Log::info('Finalisation livraison:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id), 'statut_actuel' => $livraison->statut]);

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
                'termine_par' => auth()->id(),
                'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $livraison,
                description: "Livraison terminée ({$livraison->code_livraison})",
                properties: ['code_livraison' => $livraison->code_livraison]
            );

            Log::info('Statut livraison mis à jour:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id), 'nouveau_statut' => 'terminee']);

            // Mettre à jour le statut de tous les articles en "livre"
            foreach ($livraison->articles as $articleLigne) {
                $articleLigne->update(['statut' => 'livre']);

                Log::info('Article marqué comme livré:', [
                    'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                    'quantite' => $articleLigne->quantite,
                ]);
            }

            // Mettre à jour le statut du bordereau en "livre"
            $livraison->load('bordereau.bonCommande');
            $livraison->bordereau->update(['statut' => 'livre']);

            Log::info('Statut du bordereau mis à jour:', [
                'bordereau_id' => $livraison->bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau->id),
                'numero' => $livraison->bordereau->numero_bordereau,
                'nouveau_statut' => 'livre',
            ]);

            // Mettre à jour le statut du bon de commande associé en "valide"
            if ($livraison->bordereau->bon_commande_id && $livraison->bordereau->bonCommande) {
                $bonCommande = $livraison->bordereau->bonCommande;
                // Ne mettre à jour que si le BC n'est pas déjà validé ou annulé
                if (! in_array($bonCommande->statut, ['valide', 'validee', 'annule', 'annulee'])) {
                    $bonCommande->update(['statut' => 'valide']);
                    Log::info('Statut du bon de commande mis à jour en "valide" après livraison terminée', [
                        'bon_commande_id' => $bonCommande->id, 'bon_commande_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bons_commande', $bonCommande->id),
                        'code_bon_commande' => $bonCommande->code_bon_commande,
                        'bordereau_id' => $livraison->bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau->id),
                        'livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id),
                    ]);
                }
            }

            DB::commit();
            Log::info('Livraison terminée avec succès:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id)]);

            return response()->json([
                'message' => 'Livraison terminée avec succès',
                'livraison' => $livraison->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur finalisation livraison: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());

            return response()->json(['error' => 'Erreur lors de la finalisation de la livraison: '.$e->getMessage()], 500);
        }
    }

    /**
     * Annuler une livraison
     * Si la livraison était en cours, restaure le stock
     */
    public function annuler(Request $request, Livraison $livraison): JsonResponse
    {
        try {
            Log::info('Annulation livraison:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id), 'statut_actuel' => $livraison->statut]);

            // Vérifier que la livraison peut être annulée
            if ($livraison->statut === 'terminee') {
                return response()->json(['error' => 'Une livraison terminée ne peut pas être annulée'], 400);
            }

            if ($livraison->statut === 'annulee') {
                return response()->json(['error' => 'Cette livraison est déjà annulée'], 400);
            }

            // Validation du motif
            $request->validate([
                'motif' => 'required|string|max:500',
            ]);

            DB::beginTransaction();

            // Sauvegarder le statut actuel pour le message
            $statutAvantAnnulation = $livraison->statut;

            // Si la livraison était en cours, restaurer le stock
            // SAUF si le bordereau est lié à une facture vente directe (stock déjà déduit à la validation de la facture)
            if ($livraison->statut === 'en_cours') {
                $livraison->load('bordereau.agence');
                $this->chargerArticlesDuBordereau($livraison->bordereau);

                if ($livraison->bordereau->facture_vente_direct_id) {
                    Log::info('Livraison issue d\'une facture vente directe : pas de restauration du stock', [
                        'livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id),
                        'bordereau_id' => $livraison->bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau->id),
                        'facture_vente_direct_id' => $livraison->bordereau->facture_vente_direct_id, 'facture_vente_direct_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $livraison->bordereau->facture_vente_direct_id),
                    ]);
                } else {
                    Log::info('Restauration du stock pour livraison annulée');

                    foreach ($livraison->articles as $articleLigne) {
                        // Utiliser type_unite depuis LigneLivraison si disponible, sinon depuis le bordereau
                        $typeUnite = $articleLigne->type_unite ?? null;
                        if (! $typeUnite) {
                            // Trouver la ligne correspondante dans le bordereau pour obtenir le type_unite
                            $ligneBordereau = $livraison->bordereau->articles->firstWhere(
                                UuidForeignKeyResolver::columnFor('lignes_bordereau_livraison', 'article_uuid'),
                                UuidForeignKeyResolver::pivotValue('lignes_bordereau_livraison', 'article_uuid', 'articles', $articleLigne->article_id)
                            );
                            $typeUnite = $ligneBordereau ? ($ligneBordereau->type_unite ?? 'pack') : 'pack';
                        }

                        // Charger l'article pour obtenir le conditionnement
                        $article = Article::with('categorie')->find($articleLigne->article_id);

                        // Calculer la quantité en pièces unitaires en fonction du type_unite
                        $quantiteEnPieces = $articleLigne->quantite;

                        // Si c'est un pack, multiplier par le conditionnement
                        if ($typeUnite === 'pack' && $article) {
                            $piecesParPack = (float) $articleLigne->multiplicateur > 1
                                ? (float) $articleLigne->multiplicateur
                                : app(ConditionnementResolver::class)->forArticle($article)['multiplicateur'];
                            $quantiteEnPieces = $articleLigne->quantite * $piecesParPack;

                            Log::info('Conversion quantité en pièces pour restauration (pack):', [
                                'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                                'conditionnement' => $article->conditionnement,
                                'quantite_packs' => $articleLigne->quantite,
                                'pieces_par_pack' => $piecesParPack,
                                'quantite_pieces' => $quantiteEnPieces,
                                'type_unite' => $typeUnite,
                            ]);
                        } else {
                            // C'est déjà en pièces, pas de conversion nécessaire
                            Log::info('Quantité déjà en pièces pour restauration:', [
                                'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                                'quantite_pieces' => $quantiteEnPieces,
                                'type_unite' => $typeUnite,
                            ]);
                        }

                        // Restaurer le stock (en pièces)
                        $colonneArticleStock = UuidForeignKeyResolver::columnFor('stocks_par_agence', 'article_uuid');
                        $colonneEntrepotStock = UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid');
                        $valeurArticleStock = UuidForeignKeyResolver::pivotValue('stocks_par_agence', 'article_uuid', 'articles', $articleLigne->article_id);
                        $valeurEntrepotStock = UuidForeignKeyResolver::pivotValue('stocks_par_agence', 'entrepot_uuid', 'agences', $livraison->bordereau->agence_id);

                        $stock = DB::table('stocks_par_agence')
                            ->where($colonneArticleStock, $valeurArticleStock)
                            ->where($colonneEntrepotStock, $valeurEntrepotStock)
                            ->first();

                        if ($stock) {
                            $nouveauStock = $stock->stock_actuel + $quantiteEnPieces;

                            DB::table('stocks_par_agence')
                                ->where($colonneArticleStock, $valeurArticleStock)
                                ->where($colonneEntrepotStock, $valeurEntrepotStock)
                                ->update([
                                    'stock_actuel' => $nouveauStock,
                                    'updated_at' => now(),
                                ]);

                            Log::info('Stock restauré:', [
                                'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                                'ancien_stock' => $stock->stock_actuel,
                                'quantite_restauree_pieces' => $quantiteEnPieces,
                                'nouveau_stock' => $nouveauStock,
                            ]);
                        }

                        // Créer un mouvement de stock d'annulation (entrée en pièces)
                        DB::table('mouvements_stock')->insert(UuidForeignKeyResolver::pivotAttributes('mouvements_stock', [
                            'article_id' => $articleLigne->article_id,
                            'article_uuid' => UuidForeignKeyResolver::pivotValue('mouvements_stock', 'article_uuid', 'articles', $articleLigne->article_id),
                            'agence_id' => $livraison->bordereau->agence_id,
                            'agence_uuid' => UuidForeignKeyResolver::pivotValue('mouvements_stock', 'agence_uuid', 'agences', $livraison->bordereau->agence_id),
                            'type' => 'entrée',  // Avec accent
                            'quantite' => $quantiteEnPieces,  // En pièces
                            'date' => now(),
                            'numero' => 'ANN-'.$livraison->code_livraison,
                            'prix_unitaire' => 0,
                            'montant_total_ht' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]));

                        Log::info('Mouvement d\'annulation créé:', [
                            'article_id' => $articleLigne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleLigne->article_id),
                            'quantite_packs' => $articleLigne->quantite,
                            'quantite_pieces' => $quantiteEnPieces,
                            'numero' => 'ANN-'.$livraison->code_livraison,
                        ]);
                    }
                }
            }

            // Mettre à jour le statut de la livraison
            $livraison->update([
                'statut' => 'annulee',
                'motif_annulation' => $request->motif,
                'annule_par' => auth()->id(),
                'annule_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
                'date_annulation' => now(),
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
                'bordereau_id' => $livraison->bordereau->id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau->id),
                'numero' => $livraison->bordereau->numero_bordereau,
            ]);

            DB::commit();
            Log::info('Livraison annulée avec succès:', ['livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id)]);

            return response()->json([
                'message' => 'Livraison annulée avec succès'.($statutAvantAnnulation === 'en_cours' ? '. Le stock a été restauré.' : ''),
                'livraison' => $livraison->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur annulation livraison: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());

            return response()->json(['error' => 'Erreur lors de l\'annulation de la livraison: '.$e->getMessage()], 500);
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

        return sprintf('LIV-%s-%04d', $annee, $nouveauNumero);
    }

    /**
     * Obtenir les statistiques
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            $query = Livraison::query();

            $user = auth()->user();
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();

            if ($user && ! $user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                    $query->whereHas('bordereau', function ($bordereauQuery) use ($agenceId) {
                        $bordereauQuery->where(
                            UuidForeignKeyResolver::columnFor('bordereaux_livraison', 'agence_uuid'),
                            UuidForeignKeyResolver::pivotValue('bordereaux_livraison', 'agence_uuid', 'agences', $agenceId)
                        );
                    });
                } else {
                    $query->whereRaw('1 = 0');
                }
            } elseif (! empty($validAgencyIds)) {
                $query->whereHas('bordereau', function ($bordereauQuery) use ($validAgencyIds) {
                    $bordereauQuery->whereIn(
                        UuidForeignKeyResolver::columnFor('bordereaux_livraison', 'agence_uuid'),
                        UuidForeignKeyResolver::keyValues('agences', $validAgencyIds)
                    );
                });
            } else {
                $query->whereRaw('1 = 0');
            }

            $lignes = (clone $query)
                ->selectRaw('COUNT(*) as total_livraisons')
                ->selectRaw("SUM(CASE WHEN statut = 'en_preparation' THEN 1 ELSE 0 END) as livraisons_en_preparation")
                ->selectRaw("SUM(CASE WHEN statut = 'assignee' THEN 1 ELSE 0 END) as livraisons_assignees")
                ->selectRaw("SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as livraisons_en_cours")
                ->selectRaw("SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as livraisons_terminees")
                ->selectRaw("SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as livraisons_annulees")
                ->first();

            $stats = [
                'total_livraisons' => (int) ($lignes->total_livraisons ?? 0),
                'livraisons_en_preparation' => (int) ($lignes->livraisons_en_preparation ?? 0),
                'livraisons_assignees' => (int) ($lignes->livraisons_assignees ?? 0),
                'livraisons_en_cours' => (int) ($lignes->livraisons_en_cours ?? 0),
                'livraisons_terminees' => (int) ($lignes->livraisons_terminees ?? 0),
                'livraisons_annulees' => (int) ($lignes->livraisons_annulees ?? 0),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques de livraison', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json(['error' => 'Erreur lors du calcul des statistiques: '.$e->getMessage()], 500);
        }
    }

    /**
     * Générer le PDF d'une livraison
     */
    public function pdf(Livraison $livraison)
    {
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Charger toutes les relations nécessaires
            $livraison->load([
                'client',
                'bordereau.agence',
                'bordereau',
                'transporteur',
                'articles.article.categorie',
            ]);

            // Créer le log pour avoir un code document unique
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export PDF bon de livraison ({$livraison->code_livraison})",
                properties: [
                    'livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id),
                    'code_livraison' => $livraison->code_livraison,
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
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.livraison', [
                'livraison' => $livraison,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Définir les options du PDF
            $pdf->setPaper('a4', 'portrait');

            // Nom du fichier avec code document
            $filename = 'bon_livraison_'.$codeDocument.'.pdf';

            // Télécharger le PDF
            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur génération PDF livraison: '.$e->getMessage(), [
                'livraison_id' => $livraison->id ?? 'unknown',
                'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id ?? 'unknown'),
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la génération du PDF: '.$e->getMessage()], 500);
        }
    }

    /**
     * Générer le PDF de la liste des livraisons filtrées
     */
    public function pdfListe(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = Livraison::with(['client', 'bordereau', 'transporteur'])
                ->orderBy('created_at', 'desc');

            // Appliquer les filtres
            if ($request->filled('recherche')) {
                $query->where(function ($q) use ($request) {
                    $q->where('code_livraison', 'like', '%'.$request->recherche.'%')
                        ->orWhereHas('client', function ($clientQuery) use ($request) {
                            $clientQuery->where('nom', 'like', '%'.$request->recherche.'%');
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
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_livraisons_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste livraisons', [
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
     * Obtenir le commentaire d'impression d'une livraison
     */
    public function getCommentaireImpression($id)
    {
        try {
            $livraison = UuidForeignKeyResolver::findModel(Livraison::class, $id);
            abort_if(! $livraison, 404, 'La livraison sélectionnée est introuvable.');

            return response()->json([
                'commentaire_impression' => $livraison->commentaire_impression,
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
     * Mettre à jour le commentaire d'impression d'une livraison
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $livraison = UuidForeignKeyResolver::findModel(Livraison::class, $id);
            abort_if(! $livraison, 404, 'La livraison sélectionnée est introuvable.');

            $livraison->update([
                'commentaire_impression' => $request->commentaire_impression,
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
                'livraison' => $livraison,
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

    private function chargerArticlesDuBordereau(?BordereauLivraison $bordereau): void
    {
        if (! $bordereau) {
            return;
        }

        app(LivraisonCreationService::class)->chargerArticles($bordereau);
    }

    /**
     * @param  array<string, mixed>  $attributs
     * @return array<string, mixed>
     */
    private function attributsArticleLigne(array $attributs): array
    {
        return UuidForeignKeyResolver::pivotAttributes('lignes_livraison', $attributs);
    }
}
