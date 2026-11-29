<?php

namespace App\Http\Controllers;

use App\Models\EntreeStock;
use App\Models\MouvementStock;
use App\Models\ParametreSociete;
use App\Models\SortieStock;
use App\Support\StockPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class MouvementStockController extends Controller
{
    //
    public function index(Request $request): JsonResponse
    {
        if ($request->filled('article_uuid') && ! $request->filled('article_id')) {
            $request->merge(['article_id' => \App\Services\UuidForeignKeyResolver::value($request, 'article', 'articles')]);
        }
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        $mouvements = $this->buildMouvements($request);

        $total = $mouvements->count();
        $stats = [
            'total' => $total,
            'entrees' => $mouvements->where('type', 'entree')->count(),
            'sorties' => $mouvements->where('type', 'sortie')->count(),
            'articles_uniques' => $mouvements->pluck('article_uuid')->filter()->unique()->count(),
            'qte_entrees' => (float) $mouvements->where('type', 'entree')->sum(fn (array $mouvement): float => (float) $mouvement['quantite']),
            'qte_sorties' => (float) $mouvements->where('type', 'sortie')->sum(fn (array $mouvement): float => (float) $mouvement['quantite']),
        ];

        $perPage = max(1, min((int) $request->integer('per_page', 10), 500));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->integer('page', 1)), $lastPage);

        $data = $mouvements->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $data->isEmpty() ? 0 : (($page - 1) * $perPage) + 1,
                'to' => $data->isEmpty() ? 0 : (($page - 1) * $perPage) + $data->count(),
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Retourne l'identifiant UUID quand le schéma le porte, sinon l'identifiant local.
     */
    private function identite(string $table, mixed $id, mixed $uuid): mixed
    {
        if ($uuid) {
            return $uuid;
        }

        return \App\Services\UuidForeignKeyResolver::uuidForId($table, $id);
    }

    /**
     * Construire la liste complète des mouvements filtrés, sous forme de tableaux légers.
     */
    private function buildMouvements(Request $request): Collection
    {
        StockPayload::reset();

        $articleUuidFiltre = $request->article_id
            ? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $request->article_id)
            : null;

        $mouvements = collect();

        // Récupérer les mouvements de stock directs
        $queryMouvements = MouvementStock::with(['article.categorie', 'agence'])
            ->filterByAgency('agence_id'); // Filtre automatique par agence selon le rôle

        // Exclure les agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        if (! empty($validAgencyIds)) {
            $queryMouvements->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            // Si aucune agence valide, ne rien retourner
            $queryMouvements->whereRaw('1 = 0');
        }

        if ($request->type === 'entree') {
            $queryMouvements->whereIn('type', ['entree', 'entrée']);
        } elseif ($request->type) {
            $queryMouvements->where('type', $request->type);
        }

        if ($request->date_debut && $request->date_fin) {
            $queryMouvements->whereBetween('created_at', [$request->date_debut.' 00:00:00', $request->date_fin.' 23:59:59']);
        }

        if ($request->article_id) {
            $queryMouvements->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $request->article_id));
        }

        // Filtre par entrepôt (pour l'export, permettre même si l'utilisateur n'est pas superviseur)
        $user = auth()->user();
        if ($request->entrepot_id) {
            if ($user && $user->canViewAllAgencies()) {
                $queryMouvements->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
            } else {
                // Le filtre automatique par agence est déjà appliqué, on ajoute juste une vérification
                $queryMouvements->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
            }
        }

        if ($request->qte_min) {
            $queryMouvements->where('quantite', '>=', $request->qte_min);
        }

        if ($request->qte_max) {
            $queryMouvements->where('quantite', '<=', $request->qte_max);
        }

        // Recherche par numéro de bon
        if ($request->numero_bon) {
            $queryMouvements->where('numero', 'LIKE', '%'.$request->numero_bon.'%');
        }

        // Recherche globale pour les mouvements directs
        if ($request->recherche) {
            $recherche = $request->recherche;
            $queryMouvements->where(function ($q) use ($recherche) {
                $q->where('numero', 'LIKE', '%'.$recherche.'%')
                    ->orWhereHas('article', function ($q2) use ($recherche) {
                        $q2->where('nom', 'LIKE', '%'.$recherche.'%');
                    });
            });
        }

        $mouvementsDirects = $queryMouvements->latest()->get();

        // Récupérer les numéros de sorties de stock pour exclure les doublons
        // Les mouvements "LIV-" sont créés en même temps que les sorties "BS-" pour les livraisons
        // On doit exclure les mouvements "LIV-" qui ont une sortie correspondante
        $numerosSorties = SortieStock::where('statut', 'validee')
            ->where('motif', 'Livraison Client')
            ->pluck('numero')
            ->toArray();

        // Convertir les numéros de sortie BS en numéros de mouvement LIV correspondants
        // Format: BS0210260131075952 -> LIV-LI0210260131075952
        // Le code de livraison est créé avec str_replace('BL', 'LI', $bordereau->numero_bordereau)
        // Et le mouvement est créé avec 'LIV-' . $livraison->code_livraison
        // Donc si BS0210260131075952, alors LIV-LI0210260131075952
        $numerosMouvementsAExclure = [];
        foreach ($numerosSorties as $numeroSortie) {
            // Si le numéro commence par BS, créer le numéro LIV correspondant
            // BS0210260131075952 -> LIV-LI0210260131075952
            if (str_starts_with($numeroSortie, 'BS')) {
                $suffixe = substr($numeroSortie, 2); // Enlever "BS"
                $numerosMouvementsAExclure[] = 'LIV-LI'.$suffixe;
            }
        }

        // Convertir en format uniforme
        // Les retours d'avoir créent à la fois un mouvement direct ("entrée") et une entrée de stock.
        // On exclut le mouvement direct lorsqu'une entrée de stock validée couvre le même numéro et le même article.
        $articlesEntreesValidees = [];
        $numerosEntreesDirectes = $mouvementsDirects
            ->filter(fn (MouvementStock $mouvement): bool => in_array($mouvement->type, ['entrée', 'entree'], true))
            ->pluck('numero')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (! empty($numerosEntreesDirectes)) {
            $entreesValidees = EntreeStock::with('lignes:id,entree_stock_uuid,article_uuid')
                ->where('statut', 'validee')
                ->whereIn('numero', $numerosEntreesDirectes)
                ->get(['id', 'uuid', 'numero']);

            foreach ($entreesValidees as $entreeValidee) {
                foreach ($entreeValidee->lignes as $ligneEntreeValidee) {
                    $articlesEntreesValidees[$entreeValidee->numero][$this->identite('articles', $ligneEntreeValidee->article_id, $ligneEntreeValidee->article_uuid)] = true;
                }
            }
        }

        foreach ($mouvementsDirects as $mouvement) {
            // Exclure les mouvements "LIV-" qui ont une sortie correspondante
            if (str_starts_with($mouvement->numero, 'LIV-') && in_array($mouvement->numero, $numerosMouvementsAExclure)) {
                continue; // Ignorer ce mouvement car il est déjà représenté par une sortie de stock
            }

            // Exclure les mouvements d'entrée déjà représentés par une entrée de stock validée
            $articleUuid = $this->identite('articles', $mouvement->article_id, $mouvement->article_uuid);
            if (in_array($mouvement->type, ['entrée', 'entree'], true)
                && isset($articlesEntreesValidees[$mouvement->numero][$articleUuid])) {
                continue;
            }

            $mouvements->push([
                'id' => 'm_'.$mouvement->id,
                'type' => in_array($mouvement->type, ['entrée', 'entree'], true) ? 'entree' : 'sortie',
                'date' => StockPayload::date($mouvement->created_at),
                'numero' => $mouvement->numero,
                'article' => StockPayload::article($mouvement->article),
                'article_id' => $mouvement->article_id,
                'article_uuid' => $articleUuid,
                'quantite' => (float) $mouvement->quantite,
                'prix_unitaire' => (float) $mouvement->prix_unitaire,
                'montant_ht' => (float) $mouvement->montant_total_ht,
                'taux_tva' => $mouvement->article?->taux_tva,
                'entrepot' => StockPayload::agence($mouvement->agence),
                'entrepot_id' => $mouvement->agence_id,
                'entrepot_uuid' => $this->identite('agences', $mouvement->agence_id, $mouvement->agence_uuid),
                'motif' => $mouvement->motif ?? null,
                'client' => $mouvement->client ?? null,
                'fournisseur' => $mouvement->fournisseur ?? null,
                'source' => 'mouvement_direct',
            ]);
        }

        // Récupérer les sorties de stock avec leurs lignes
        $querySorties = SortieStock::with(['lignes.article.categorie', 'entrepot'])
            ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

        // Vérifier si on doit inclure les sorties
        $inclureSorties = true;
        if ($request->filled('type') && $request->type !== 'sortie') {
            $inclureSorties = false;
        }

        if ($inclureSorties) {
            // Filtrer uniquement les sorties validées (pas les sorties en attente ou rejetées)
            $querySorties->where('statut', 'validee');

            if ($request->date_debut && $request->date_fin) {
                $querySorties->whereBetween('created_at', [$request->date_debut.' 00:00:00', $request->date_fin.' 23:59:59']);
            }

            // Filtre par entrepôt (pour l'export, permettre même si l'utilisateur n'est pas superviseur)
            if ($request->entrepot_id) {
                if ($user && $user->canViewAllAgencies()) {
                    $querySorties->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                } else {
                    // Le filtre automatique par agence est déjà appliqué, on ajoute juste une vérification
                    $querySorties->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                }
            }

            // Recherche par numéro de bon pour les sorties
            if ($request->numero_bon) {
                $querySorties->where('numero', 'LIKE', '%'.$request->numero_bon.'%');
            }

            // Recherche globale pour les sorties (n° bon, motif)
            if ($request->recherche) {
                $recherche = $request->recherche;
                $querySorties->where(function ($q) use ($recherche) {
                    $q->where('numero', 'LIKE', '%'.$recherche.'%')
                        ->orWhere('motif', 'LIKE', '%'.$recherche.'%')
                        ->orWhere('client', 'LIKE', '%'.$recherche.'%')
                        ->orWhereHas('lignes.article', function ($q2) use ($recherche) {
                            $q2->where('nom', 'LIKE', '%'.$recherche.'%');
                        });
                });
            }

            // Filtre par client (le champ client est un string dans sorties_stock)
            if ($request->has('client_id') && $request->client_id) {
                $client = \App\Models\Client::find($request->client_id);
                if ($client) {
                    $querySorties->where('client', $client->nom);
                }
            } elseif ($request->has('client') && $request->client) {
                // Support aussi du paramètre 'client' directement
                if (is_numeric($request->client)) {
                    $client = \App\Models\Client::find($request->client);
                    if ($client) {
                        $querySorties->where('client', $client->nom);
                    }
                } else {
                    $querySorties->where('client', 'LIKE', '%'.$request->client.'%');
                }
            }

            $sorties = $querySorties->latest()->get();

            foreach ($sorties as $sortie) {
                foreach ($sortie->lignes as $ligne) {
                    // Filtrer par article si spécifié
                    if ($articleUuidFiltre !== null && $this->identite('articles', $ligne->article_id, $ligne->article_uuid) !== $articleUuidFiltre) {
                        continue;
                    }

                    // Vérifier les filtres de quantité pour les lignes
                    if ($request->qte_min && $ligne->quantite < $request->qte_min) {
                        continue;
                    }
                    if ($request->qte_max && $ligne->quantite > $request->qte_max) {
                        continue;
                    }

                    $mouvements->push([
                        'id' => 's_'.$sortie->id.'_'.$ligne->id,
                        'type' => 'sortie',
                        'date' => StockPayload::date($sortie->created_at),
                        'numero' => $sortie->numero,
                        'article' => StockPayload::article($ligne->article),
                        'article_id' => $ligne->article_id,
                        'article_uuid' => $this->identite('articles', $ligne->article_id, $ligne->article_uuid),
                        'quantite' => (float) $ligne->quantite,
                        'prix_unitaire' => (float) ($ligne->article?->prix_vente_ht ?? 0),
                        'montant_ht' => (float) ($ligne->article?->prix_vente_ht ?? 0) * (float) $ligne->quantite,
                        'taux_tva' => $ligne->article?->taux_tva,
                        'entrepot' => StockPayload::agence($sortie->entrepot),
                        'entrepot_id' => $sortie->entrepot_id,
                        'entrepot_uuid' => $this->identite('agences', $sortie->entrepot_id, $sortie->entrepot_uuid),
                        'motif' => $sortie->motif,
                        'client' => $sortie->client,
                        'fournisseur' => $sortie->fournisseur ?? null,
                        'source' => 'sortie_stock',
                    ]);
                }
            }
        }

        // Récupérer les entrées de stock avec leurs lignes
        $queryEntrees = EntreeStock::with(['lignes.article.categorie', 'entrepot'])
            ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

        // Vérifier si on doit inclure les entrées
        $inclureEntrees = true;
        if ($request->filled('type') && $request->type !== 'entree') {
            $inclureEntrees = false;
        }

        if ($inclureEntrees) {
            // Filtrer uniquement les entrées validées (pas les entrées en attente ou rejetées)
            $queryEntrees->where('statut', 'validee');

            if ($request->date_debut && $request->date_fin) {
                // Utiliser date_entree pour les entrées car c'est le champ approprié
                $queryEntrees->whereBetween('date_entree', [$request->date_debut, $request->date_fin]);
            }

            // Filtre par entrepôt (pour l'export, permettre même si l'utilisateur n'est pas superviseur)
            if ($request->entrepot_id) {
                if ($user && $user->canViewAllAgencies()) {
                    $queryEntrees->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                } else {
                    // Le filtre automatique par agence est déjà appliqué, on ajoute juste une vérification
                    $queryEntrees->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                }
            }

            // Recherche par numéro de bon pour les entrées
            if ($request->numero_bon) {
                $queryEntrees->where('numero', 'LIKE', '%'.$request->numero_bon.'%');
            }

            // Recherche globale pour les entrées (n° bon, motif)
            if ($request->recherche) {
                $recherche = $request->recherche;
                $queryEntrees->where(function ($q) use ($recherche) {
                    $q->where('numero', 'LIKE', '%'.$recherche.'%')
                        ->orWhere('motif', 'LIKE', '%'.$recherche.'%')
                        ->orWhereHas('lignes.article', function ($q2) use ($recherche) {
                            $q2->where('nom', 'LIKE', '%'.$recherche.'%');
                        });
                });
            }

            $entrees = $queryEntrees->latest()->get();

            foreach ($entrees as $entree) {
                foreach ($entree->lignes as $ligne) {
                    // Filtrer par article si spécifié
                    if ($articleUuidFiltre !== null && $this->identite('articles', $ligne->article_id, $ligne->article_uuid) !== $articleUuidFiltre) {
                        continue;
                    }

                    // Vérifier les filtres de quantité pour les lignes
                    if ($request->qte_min && $ligne->quantite < $request->qte_min) {
                        continue;
                    }
                    if ($request->qte_max && $ligne->quantite > $request->qte_max) {
                        continue;
                    }

                    $mouvements->push([
                        'id' => 'e_'.$entree->id.'_'.$ligne->id,
                        'type' => 'entree',
                        'date' => StockPayload::date($entree->created_at),
                        'numero' => $entree->numero,
                        'article' => StockPayload::article($ligne->article),
                        'article_id' => $ligne->article_id,
                        'article_uuid' => $this->identite('articles', $ligne->article_id, $ligne->article_uuid),
                        'quantite' => (float) $ligne->quantite,
                        'prix_unitaire' => (float) ($ligne->prix_achat ?? 0),
                        'montant_ht' => (float) $ligne->montant_total_ht,
                        'taux_tva' => $ligne->article?->taux_tva,
                        'entrepot' => StockPayload::agence($entree->entrepot),
                        'entrepot_id' => $entree->entrepot_id,
                        'entrepot_uuid' => $this->identite('agences', $entree->entrepot_id, $entree->entrepot_uuid),
                        'motif' => $entree->motif,
                        'client' => $entree->client ?? null,
                        'fournisseur' => $entree->fournisseur ?? $entree->fournisseur_nom ?? null,
                        'source' => 'entree_stock',
                    ]);
                }
            }
        }

        // Appliquer le filtrage par recherche globale côté serveur si nécessaire
        if ($request->recherche) {
            $search = strtolower((string) $request->recherche);
            $mouvements = $mouvements->filter(function (array $mouvement) use ($search): bool {
                return
                    (isset($mouvement['numero']) && stripos((string) $mouvement['numero'], $search) !== false) ||
                    (isset($mouvement['article']['nom']) && stripos((string) $mouvement['article']['nom'], $search) !== false) ||
                    (isset($mouvement['motif']) && stripos((string) $mouvement['motif'], $search) !== false);
            });
        }

        // Calculer les soldes cumulés par entrepôt et article, avant le tri d'affichage
        $mouvements = $this->calculerSoldes($mouvements->values());

        // Tri
        $sortBy = (string) $request->get('sort_by', 'date');
        $sortDirection = $request->get('sort_direction', 'desc') === 'asc' ? 'asc' : 'desc';

        return $mouvements->sort(function (array $a, array $b) use ($sortBy, $sortDirection): int {
            $aValue = match ($sortBy) {
                'type' => $a['type'] ?? '',
                'date' => $a['date'] ?? '',
                'numero' => $a['numero'] ?? '',
                'article' => $a['article']['nom'] ?? '',
                'quantite' => (float) ($a['quantite'] ?? 0),
                'montant_ht' => (float) ($a['montant_ht'] ?? 0),
                'taux_tva' => (float) ($a['taux_tva'] ?? 0),
                'entrepot' => $a['entrepot']['libelle'] ?? '',
                'client' => $a['client'] ?? '',
                default => $a['date'] ?? '',
            };

            $bValue = match ($sortBy) {
                'type' => $b['type'] ?? '',
                'date' => $b['date'] ?? '',
                'numero' => $b['numero'] ?? '',
                'article' => $b['article']['nom'] ?? '',
                'quantite' => (float) ($b['quantite'] ?? 0),
                'montant_ht' => (float) ($b['montant_ht'] ?? 0),
                'taux_tva' => (float) ($b['taux_tva'] ?? 0),
                'entrepot' => $b['entrepot']['libelle'] ?? '',
                'client' => $b['client'] ?? '',
                default => $b['date'] ?? '',
            };

            $comparaison = $aValue <=> $bValue;

            return $sortDirection === 'asc' ? $comparaison : -$comparaison;
        })->values();
    }

    /**
     * Ajouter à chaque mouvement le solde cumulé de son couple entrepôt/article.
     *
     * @param  Collection<int, array<string, mixed>>  $mouvements
     * @return Collection<int, array<string, mixed>>
     */
    private function calculerSoldes(Collection $mouvements): Collection
    {
        $chronologique = $mouvements->sort(function (array $a, array $b): int {
            $comparaison = strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? ''));

            return $comparaison !== 0 ? $comparaison : strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? ''));
        });

        $soldesParCle = [];
        $soldesParMouvement = [];

        foreach ($chronologique as $mouvement) {
            $cle = ($mouvement['entrepot_uuid'] ?? 'inconnu').'_'.($mouvement['article_uuid'] ?? 'inconnu');
            $quantite = (float) ($mouvement['quantite'] ?? 0);
            $solde = ($soldesParCle[$cle] ?? 0.0) + ($mouvement['type'] === 'entree' ? $quantite : -$quantite);

            $soldesParCle[$cle] = $solde;
            $soldesParMouvement[$mouvement['id']] = $solde;
        }

        return $mouvements->map(function (array $mouvement) use ($soldesParMouvement): array {
            $mouvement['solde'] = $soldesParMouvement[$mouvement['id']] ?? 0.0;

            return $mouvement;
        });
    }

    /**
     * Exporter les mouvements de stock
     */
    public function export(Request $request, $format)
    {
        if ($request->filled('article_uuid') && ! $request->filled('article_id')) {
            $request->merge(['article_id' => \App\Services\UuidForeignKeyResolver::value($request, 'article', 'articles')]);
        }
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Log des paramètres reçus pour debug
            Log::info('Export mouvements - Paramètres reçus', [
                'format' => $format,
                'all_params' => $request->all(),
                'type' => $request->type,
                'article_id' => $request->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $request->article_id),
                'date_debut' => $request->date_debut,
                'date_fin' => $request->date_fin,
            ]);

            // Récupérer les mouvements filtrés via la méthode de construction
            $mouvements = $this->buildMouvements($request);

            // Préparer les filtres pour l'affichage
            $filtres = [
                'type' => $request->type,
                'date_debut' => $request->date_debut,
                'date_fin' => $request->date_fin,
                'article_id' => $request->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $request->article_id),
                'article_nom' => null,
                'entrepot_id' => $request->entrepot_id, 'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id),
                'entrepot_nom' => null,
                'qte_min' => $request->qte_min,
                'qte_max' => $request->qte_max,
                'recherche' => $request->recherche,
                'numero_bon' => $request->numero_bon,
                'client_id' => $request->client_id,
                'client_nom' => null,
            ];

            // Récupérer le nom de l'entrepôt si entrepot_id est fourni
            if ($request->entrepot_id) {
                $entrepot = \App\Models\Agence::find($request->entrepot_id);
                $filtres['entrepot_nom'] = $entrepot ? $entrepot->libelle : null;
            }

            // Récupérer le nom de l'article si article_id est fourni
            if ($request->article_id) {
                $article = \App\Models\Article::find($request->article_id);
                $filtres['article_nom'] = $article ? $article->nom : null;
            }

            if ($request->client_id) {
                $client = \App\Models\Client::find($request->client_id);
                $filtres['client_nom'] = $client?->nom;
            }

            // Calculer les statistiques
            $stats = [
                'total' => $mouvements->count(),
                'entrees' => $mouvements->where('type', 'entree')->count(),
                'sorties' => $mouvements->where('type', 'sortie')->count(),
                'qte_entrees' => $mouvements->where('type', 'entree')->sum('quantite'),
                'qte_sorties' => $mouvements->where('type', 'sortie')->sum('quantite'),
            ];

            if ($format === 'pdf') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des mouvements de stock ($format)",
                    properties: [
                        'format' => $format,
                        'total_mouvements' => $mouvements->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;

                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                $entreprise = ParametreSociete::first();

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.mouvements-stock', [
                    'mouvements' => $mouvements,
                    'stats' => $stats,
                    'entreprise' => $entreprise,
                    'code_document' => $codeDocument,
                    'filtres' => $filtres,
                ]);

                $pdf->setPaper('a4', 'portrait');
                $filename = 'mouvements_stock_'.$codeDocument.'.pdf';

                return $pdf->download($filename);
            }

            if ($format === 'csv') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des mouvements de stock ($format)",
                    properties: [
                        'format' => $format,
                        'total_mouvements' => $mouvements->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;

                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                $filename = 'mouvements_stock_'.$codeDocument.'.csv';

                $callback = function () use ($mouvements, $codeDocument, $filtres) {
                    $file = fopen('php://output', 'w');

                    // Mentions légales
                    $mentionsLegales = [
                        '============================================',
                        'BOZA INVESTMENT',
                        'MOUVEMENTS DE STOCK',
                        '============================================',
                        '',
                        'CODE DU DOCUMENT : '.$codeDocument,
                        '',
                        "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré",
                        'Version 1.0 - (c) '.date('Y').' Exceltax Safe X I',
                        '',
                        'Ce document est généré automatiquement par BOZA INVESTMENT',
                        'Toute reproduction ou modification non autorisée est interdite',
                        '============================================',
                        '',
                    ];

                    foreach ($mentionsLegales as $ligne) {
                        fputcsv($file, [$ligne], ';');
                    }

                    // Afficher les filtres appliqués
                    $hasFiltres = false;
                    $filtresTexte = [];
                    if (! empty($filtres['type'])) {
                        $filtresTexte[] = 'Type : '.($filtres['type'] === 'entree' ? 'Entrée' : 'Sortie');
                        $hasFiltres = true;
                    }
                    if (! empty($filtres['article_nom'])) {
                        $filtresTexte[] = 'Article : '.$filtres['article_nom'];
                        $hasFiltres = true;
                    }
                    if (! empty($filtres['entrepot_nom'])) {
                        $filtresTexte[] = 'Entrepôt : '.$filtres['entrepot_nom'];
                        $hasFiltres = true;
                    }
                    if (! empty($filtres['date_debut']) || ! empty($filtres['date_fin'])) {
                        $periode = 'Période : ';
                        if (! empty($filtres['date_debut']) && ! empty($filtres['date_fin'])) {
                            $periode .= 'du '.\Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y').' au '.\Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y');
                        } elseif (! empty($filtres['date_debut'])) {
                            $periode .= 'à partir du '.\Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y');
                        } else {
                            $periode .= "jusqu'au ".\Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y');
                        }
                        $filtresTexte[] = $periode;
                        $hasFiltres = true;
                    }
                    if (! empty($filtres['recherche'])) {
                        $filtresTexte[] = 'Recherche : "'.$filtres['recherche'].'"';
                        $hasFiltres = true;
                    }
                    if (! empty($filtres['numero_bon'])) {
                        $filtresTexte[] = 'N° Bon : '.$filtres['numero_bon'];
                        $hasFiltres = true;
                    }
                    if (! empty($filtres['client_nom'])) {
                        $filtresTexte[] = 'Client : '.$filtres['client_nom'];
                        $hasFiltres = true;
                    }
                    if (! empty($filtres['qte_min']) || ! empty($filtres['qte_max'])) {
                        $qte = 'Quantité : ';
                        if (! empty($filtres['qte_min']) && ! empty($filtres['qte_max'])) {
                            $qte .= 'de '.$filtres['qte_min'].' à '.$filtres['qte_max'];
                        } elseif (! empty($filtres['qte_min'])) {
                            $qte .= '>= '.$filtres['qte_min'];
                        } else {
                            $qte .= '<= '.$filtres['qte_max'];
                        }
                        $filtresTexte[] = $qte;
                        $hasFiltres = true;
                    }

                    if ($hasFiltres) {
                        fputcsv($file, ['CRITÈRES DE FILTRAGE APPLIQUÉS :'], ';');
                        foreach ($filtresTexte as $filtre) {
                            fputcsv($file, ['  • '.$filtre], ';');
                        }
                        fputcsv($file, [''], ';');
                    }

                    fputcsv($file, ['LISTE DES MOUVEMENTS'], ';');
                    fputcsv($file, [''], ';');

                    fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

                    fputcsv($file, [
                        'Type', 'Date', 'N° Bon', 'Article', 'Catégorie',
                        'Quantité', 'Entrepôt', 'Motif', 'Client', 'Fournisseur',
                        'Prix unitaire HT', 'Montant HT', 'TVA %', 'Solde',
                    ], ';');

                    // Calculer les soldes cumulés
                    $solde = 0;
                    foreach ($mouvements as $mouvement) {
                        // Calculer le solde cumulé
                        if ($mouvement['type'] === 'entree') {
                            $solde += $mouvement['quantite'];
                        } else {
                            $solde -= $mouvement['quantite'];
                        }

                        fputcsv($file, [
                            $mouvement['type'] === 'entree' ? 'Entrée' : 'Sortie',
                            \Carbon\Carbon::parse($mouvement['date'])->format('d/m/Y H:i'),
                            $mouvement['numero'] ?? '-',
                            $mouvement['article']['nom'] ?? '-',
                            $mouvement['article']['categorie']['libelle'] ?? '-',
                            \App\Support\DocumentUnitFormatter::quantiteDeStock($mouvement, (float) ($mouvement['quantite'] ?? 0)),
                            $mouvement['entrepot']['libelle'] ?? '-',
                            $mouvement['motif'] ?? '-',
                            $mouvement['client'] ?? '-',
                            $mouvement['fournisseur'] ?? '-',
                            number_format((float) ($mouvement['prix_unitaire'] ?? 0), 2, ',', ' '),
                            number_format((float) ($mouvement['montant_ht'] ?? 0), 2, ',', ' '),
                            $mouvement['taux_tva'] ?? '-',
                            \App\Support\DocumentUnitFormatter::quantiteDeStock($mouvement, (float) $solde),
                        ], ';');
                    }

                    fclose($file);
                };

                return response()->stream($callback, 200, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => "attachment; filename=$filename",
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                ]);
            }

            if ($format === 'txt') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des mouvements de stock ($format)",
                    properties: [
                        'format' => $format,
                        'total_mouvements' => $mouvements->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;

                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                $filename = 'mouvements_stock_'.$codeDocument.'.txt';

                $content = str_repeat('=', 80)."\n";
                $content .= "BOZA INVESTMENT\n";
                $content .= "MOUVEMENTS DE STOCK\n";
                $content .= str_repeat('=', 80)."\n\n";
                $content .= 'CODE DU DOCUMENT : '.$codeDocument."\n\n";
                $content .= "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré\n";
                $content .= 'Version 1.0 - (c) '.date('Y')." Exceltax Safe X I\n\n";
                $content .= "Ce document est généré automatiquement par BOZA INVESTMENT\n";
                $content .= "Toute reproduction ou modification non autorisée est interdite\n";
                $content .= str_repeat('=', 80)."\n\n";

                // Afficher les filtres appliqués
                $hasFiltres = false;
                $filtresTexte = [];
                if (! empty($filtres['type'])) {
                    $filtresTexte[] = 'Type : '.($filtres['type'] === 'entree' ? 'Entrée' : 'Sortie');
                    $hasFiltres = true;
                }
                if (! empty($filtres['article_nom'])) {
                    $filtresTexte[] = 'Article : '.$filtres['article_nom'];
                    $hasFiltres = true;
                }
                if (! empty($filtres['entrepot_nom'])) {
                    $filtresTexte[] = 'Entrepôt : '.$filtres['entrepot_nom'];
                    $hasFiltres = true;
                }
                if (! empty($filtres['date_debut']) || ! empty($filtres['date_fin'])) {
                    $periode = 'Période : ';
                    if (! empty($filtres['date_debut']) && ! empty($filtres['date_fin'])) {
                        $periode .= 'du '.\Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y').' au '.\Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y');
                    } elseif (! empty($filtres['date_debut'])) {
                        $periode .= 'à partir du '.\Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y');
                    } else {
                        $periode .= "jusqu'au ".\Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y');
                    }
                    $filtresTexte[] = $periode;
                    $hasFiltres = true;
                }
                if (! empty($filtres['recherche'])) {
                    $filtresTexte[] = 'Recherche : "'.$filtres['recherche'].'"';
                    $hasFiltres = true;
                }
                if (! empty($filtres['numero_bon'])) {
                    $filtresTexte[] = 'N° Bon : '.$filtres['numero_bon'];
                    $hasFiltres = true;
                }
                if (! empty($filtres['client_nom'])) {
                    $filtresTexte[] = 'Client : '.$filtres['client_nom'];
                    $hasFiltres = true;
                }
                if (! empty($filtres['qte_min']) || ! empty($filtres['qte_max'])) {
                    $qte = 'Quantité : ';
                    if (! empty($filtres['qte_min']) && ! empty($filtres['qte_max'])) {
                        $qte .= 'de '.$filtres['qte_min'].' à '.$filtres['qte_max'];
                    } elseif (! empty($filtres['qte_min'])) {
                        $qte .= '>= '.$filtres['qte_min'];
                    } else {
                        $qte .= '<= '.$filtres['qte_max'];
                    }
                    $filtresTexte[] = $qte;
                    $hasFiltres = true;
                }

                if ($hasFiltres) {
                    $content .= "CRITÈRES DE FILTRAGE APPLIQUÉS :\n";
                    foreach ($filtresTexte as $filtre) {
                        $content .= '  • '.$filtre."\n";
                    }
                    $content .= "\n";
                }

                $content .= "STATISTIQUES :\n";
                $content .= 'Total mouvements : '.$stats['total']."\n";
                $content .= 'Entrées : '.$stats['entrees'].' | Qté : '.$stats['qte_entrees']."\n";
                $content .= 'Sorties : '.$stats['sorties'].' | Qté : '.$stats['qte_sorties']."\n\n";
                $content .= str_repeat('=', 80)."\n\n";

                // Calculer les soldes cumulés
                $solde = 0;
                foreach ($mouvements as $index => $mouvement) {
                    // Calculer le solde cumulé
                    if ($mouvement['type'] === 'entree') {
                        $solde += $mouvement['quantite'];
                    } else {
                        $solde -= $mouvement['quantite'];
                    }

                    $content .= ($index + 1).'. ['.strtoupper($mouvement['type']).'] '.$mouvement['numero']."\n";
                    $content .= str_repeat('-', 80)."\n";
                    $content .= '   Date             : '.\Carbon\Carbon::parse($mouvement['date'])->format('d/m/Y H:i')."\n";
                    $content .= '   Article          : '.($mouvement['article']['nom'] ?? '-')."\n";
                    $content .= '   Catégorie        : '.($mouvement['article']['categorie']['libelle'] ?? '-')."\n";
                    $content .= '   Quantité         : '.\App\Support\DocumentUnitFormatter::quantiteDeStock($mouvement, (float) $mouvement['quantite'])."\n";
                    $content .= '   Entrepôt         : '.($mouvement['entrepot']['libelle'] ?? '-')."\n";
                    $content .= '   Motif            : '.($mouvement['motif'] ?? '-')."\n";
                    $content .= '   Client           : '.($mouvement['client'] ?? '-')."\n";
                    $content .= '   Fournisseur      : '.($mouvement['fournisseur'] ?? '-')."\n";
                    $content .= '   Prix unitaire HT : '.number_format((float) ($mouvement['prix_unitaire'] ?? 0), 2, ',', ' ')." FCFA\n";
                    $content .= '   Montant HT       : '.number_format((float) ($mouvement['montant_ht'] ?? 0), 2, ',', ' ')." FCFA\n";
                    $content .= '   TVA              : '.($mouvement['taux_tva'] ?? '-')."%\n";
                    $content .= '   Solde cumulé     : '.\App\Support\DocumentUnitFormatter::quantiteDeStock($mouvement, (float) $solde)."\n";
                    $content .= "\n";
                }

                $content .= str_repeat('=', 80)."\n";
                $content .= "                     Fin du rapport - BOZA INVESTMENT\n";
                $content .= "                     Logiciel : Exceltax Safe X I\n";
                $content .= str_repeat('=', 80)."\n";

                return response($content, 200, [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                    'Content-Disposition' => "attachment; filename=$filename",
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                ]);
            }

            return response()->json(['error' => 'Format invalide'], 400);
        } catch (\Exception $e) {
            \Log::error('Erreur export mouvements de stock: '.$e->getMessage(), [
                'format' => $format ?? 'unknown',
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de l\'export: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer la fiche PDF d'un mouvement spécifique
     */
    public function fichePdf(Request $request)
    {
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $type = $request->input('type');
            $numero = $request->input('numero');

            $entreprise = ParametreSociete::first();

            $ligne = null;
            $article = null;
            $mouvement = null;

            // Si le numéro commence par "LIV-", c'est un mouvement de stock direct (livraison)
            if (str_starts_with($numero, 'LIV-')) {
                $mouvementStock = MouvementStock::where('numero', $numero)
                    ->with(['article.categorie', 'agence'])
                    ->first();

                if ($mouvementStock) {
                    // Créer un objet mouvement factice pour le template
                    $mouvement = (object) [
                        'id' => $mouvementStock->id,
                        'numero' => $mouvementStock->numero,
                        'type' => ($mouvementStock->type === 'entrée' || $mouvementStock->type === 'entree') ? 'entree' : 'sortie',
                        'date' => $mouvementStock->date ?? $mouvementStock->created_at,
                        'date_entree' => ($mouvementStock->type === 'entrée' || $mouvementStock->type === 'entree') ? $mouvementStock->date : null,
                        'date_sortie' => $mouvementStock->type === 'sortie' ? $mouvementStock->date : null,
                        'motif' => 'Livraison Client',
                        'entrepot' => $mouvementStock->agence,
                        'entrepot_id' => $mouvementStock->agence_id,
                        'entrepot_uuid' => $mouvementStock->agence_uuid,
                        'lignes' => collect([(object) [
                            'id' => $mouvementStock->id,
                            'article' => $mouvementStock->article,
                            'quantite' => $mouvementStock->quantite,
                            'prix_achat' => $mouvementStock->prix_unitaire ?? 0,
                            'prix_vente_ht' => $mouvementStock->prix_unitaire ?? 0,
                            'montant_total_ht' => $mouvementStock->montant_total_ht ?? 0,
                            'unite' => 'pcs',
                        ]]),
                        'statut' => 'validee',
                        'created_at' => $mouvementStock->created_at,
                        'updated_at' => $mouvementStock->updated_at,
                    ];
                    $article = $mouvementStock->article;
                    $ligne = $mouvement->lignes->first();
                }
            } else {
                // Récupérer le mouvement selon le type depuis EntreeStock ou SortieStock
                if ($type === 'entree') {
                    $mouvement = EntreeStock::where('numero', $numero)
                        ->with(['entrepot', 'lignes.article.categorie'])
                        ->first();

                    if ($mouvement && $mouvement->lignes->isNotEmpty()) {
                        $ligne = $mouvement->lignes->first();
                        $article = $ligne->article;
                    }
                } else {
                    $mouvement = SortieStock::where('numero', $numero)
                        ->with(['entrepot', 'lignes.article.categorie'])
                        ->first();

                    if ($mouvement && $mouvement->lignes->isNotEmpty()) {
                        $ligne = $mouvement->lignes->first();
                        $article = $ligne->article;
                    }
                }
            }

            if (! $mouvement) {
                return response()->json(['error' => 'Mouvement non trouvé'], 404);
            }

            // Créer le log pour avoir un code document unique
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export fiche mouvement de stock ($type - $numero)",
                properties: [
                    'type' => $type,
                    'numero' => $numero,
                    'exported_at' => now()->toISOString(),
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;

            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            // Ajouter le type au mouvement pour le template
            if (! isset($mouvement->type) || ! $mouvement->type) {
                $mouvement->type = $type;
            }

            // Ajouter la date au mouvement pour le template (utiliser date_entree ou date_sortie selon le type)
            if (! isset($mouvement->date) || ! $mouvement->date) {
                if ($type === 'entree' || $mouvement->type === 'entree') {
                    $mouvement->date = $mouvement->date_entree ?? $mouvement->created_at;
                } else {
                    $mouvement->date = $mouvement->date_sortie ?? $mouvement->created_at;
                }
            }

            // Préparer les données pour le template
            // Si c'est un mouvement de stock direct (LIV-), utiliser les données du mouvement
            if (str_starts_with($numero, 'LIV-') && isset($mouvement->lignes) && $mouvement->lignes->isNotEmpty() && ! $ligne) {
                $ligne = $mouvement->lignes->first();
            }

            // Si on n'a pas de ligne mais qu'on a des lignes dans le mouvement, prendre la première
            if (! $ligne && isset($mouvement->lignes) && $mouvement->lignes->isNotEmpty()) {
                $ligne = $mouvement->lignes->first();
            }

            $quantite = $ligne ? ($ligne->quantite ?? 0) : 0;
            $montant_ht = $ligne ? ($ligne->montant_total_ht ?? (($ligne->prix_achat ?? $ligne->prix_vente_ht ?? 0) * ($ligne->quantite ?? 0))) : 0;
            $prix_unitaire = $ligne ? ($ligne->prix_unitaire ?? ($ligne->prix_achat ?? $ligne->prix_vente_ht ?? 0)) : 0;

            // Si le prix unitaire est 0 mais qu'on a un montant HT, calculer le prix unitaire
            if ($prix_unitaire == 0 && $montant_ht > 0 && $quantite > 0) {
                $prix_unitaire = $montant_ht / $quantite;
            }

            $data = [
                'quantite' => $quantite,
                'prix_unitaire' => $prix_unitaire,
                'montant_ht' => $montant_ht,
                'taux_tva' => $article ? ($article->taux_tva ?? 0) : 0,
            ];

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.fiche-mouvement', [
                'mouvement' => $mouvement,
                'ligne' => $ligne,
                'article' => $article ?? null,
                'data' => $data,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            $pdf->setPaper('a4', 'portrait');
            $filename = 'fiche_'.($type === 'entree' ? 'entree' : 'sortie').'_'.$codeDocument.'.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            \Log::error('Erreur export fiche mouvement: '.$e->getMessage(), [
                'type' => $type ?? 'unknown',
                'numero' => $numero ?? 'unknown',
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de l\'export: '.$e->getMessage(),
            ], 500);
        }
    }
}
