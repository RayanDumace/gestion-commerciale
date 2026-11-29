<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\LigneEntreeStock;
use App\Models\LigneSortieStock;
use App\Models\MouvementStock;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuiviArticlesController extends Controller
{
    /**
     * Options pour les filtres (articles, agences).
     */
    public function getFilterOptions(): JsonResponse
    {
        $validAgencyIds = Agence::getValidAgencyIds();
        $agences = empty($validAgencyIds) ? [] : Agence::whereIn('id', $validAgencyIds)
            ->select('id', 'libelle', 'ville')
            ->orderBy('libelle')
            ->get();
        $articles = Article::select('id', 'code', 'nom')
            ->where('actif', 1)
            ->orderBy('nom')
            ->get();

        return response()->json([
            'agences' => $agences,
            'articles' => $articles,
        ]);
    }

    /**
     * Liste des mouvements pour le suivi d'un article (données issues des tables existantes).
     */
    public function index(Request $request): JsonResponse
    {
        if ($request->filled('article_uuid') && ! $request->filled('article_id')) {
            $request->merge(['article_id' => \App\Services\UuidForeignKeyResolver::value($request, 'article', 'articles')]);
        }
        $request->validate([
            'article_id' => 'required_without:article_uuid|nullable|exists:articles,id',

            'article_uuid' => 'required_without:article_id|nullable|exists:articles,uuid',
            'agency_id' => 'nullable|exists:agences,id',

            'agency_uuid' => 'nullable|exists:agences,uuid',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'type' => 'nullable|string|in:IN,OUT,TRANSFER',
        ]);

        $user = auth()->user();
        $validAgencyIds = Agence::getValidAgencyIds();
        if (empty($validAgencyIds)) {
            return response()->json([
                'summary' => ['stock_initial' => 0, 'total_in' => 0, 'total_out' => 0, 'stock_final' => 0],
                'chart_data' => ['evolution' => [], 'entries_vs_exits' => []],
                'movements_tree' => [],
                'movements' => ['data' => [], 'current_page' => 1, 'total' => 0, 'per_page' => 15],
            ]);
        }

        $articleId = (int) $request->article_id;
        $agencyId = $request->filled('agency_id') ? (int) $request->agency_id : null;
        $dateFrom = $request->date_from ? $request->date_from.' 00:00:00' : null;
        $dateTo = $request->date_to ? $request->date_to.' 23:59:59' : null;
        $typeFilter = $request->type;

        if ($agencyId && ! $user->canViewAllAgencies()) {
            $userAgencyId = $user->getAgenceId();
            if ($userAgencyId !== $agencyId) {
                $agencyId = $userAgencyId;
            }
        }

        $movements = $this->buildUnifiedMovements($articleId, $agencyId, $dateFrom, $dateTo, $typeFilter, $validAgencyIds, $user);
        $movements = $this->deduplicateUnifiedMovements($movements, $articleId);
        $movements = $movements->sortBy('date')->values();

        $dateFromForSummary = $dateFrom ? substr($dateFrom, 0, 10) : null;
        $dateToForSummary = $dateTo ? substr($dateTo, 0, 10) : null;

        $allForPeriod = $movements;
        if ($dateFromForSummary || $dateToForSummary) {
            $allForPeriod = $movements->filter(function ($m) use ($dateFromForSummary, $dateToForSummary) {
                $d = $m['date'] instanceof \Carbon\Carbon ? $m['date']->format('Y-m-d') : substr($m['date'], 0, 10);
                if ($dateFromForSummary && $d < $dateFromForSummary) {
                    return false;
                }
                if ($dateToForSummary && $d > $dateToForSummary) {
                    return false;
                }

                return true;
            });
        }

        $beforePeriod = $movements->filter(function ($m) use ($dateFromForSummary) {
            if (! $dateFromForSummary) {
                return false;
            }
            $d = $m['date'] instanceof \Carbon\Carbon ? $m['date']->format('Y-m-d') : substr($m['date'], 0, 10);

            return $d < $dateFromForSummary;
        });

        $stockInitial = $beforePeriod->reduce(function ($carry, $m) {
            $q = (float) $m['quantity'];
            if ($m['type'] === 'IN' || $m['type'] === 'RETURN') {
                return $carry + $q;
            }

            return $carry - $q;
        }, 0);

        $totalIn = $allForPeriod->whereIn('type', ['IN', 'RETURN'])->sum('quantity');
        $totalOut = $allForPeriod->whereIn('type', ['OUT', 'TRANSFER'])->sum('quantity');
        $stockFinal = $stockInitial + $totalIn - $totalOut;

        $evolution = $this->buildEvolutionData($allForPeriod, $stockInitial);
        $entriesVsExits = $this->buildEntriesVsExitsData($allForPeriod);

        $movementsTree = $this->buildMovementsTree($allForPeriod);
        $movementsTree = $this->serializeTreeDates($movementsTree);

        $perPage = min((int) ($request->per_page ?? 15), 100);
        $page = (int) ($request->page ?? 1);
        $paginated = $allForPeriod->forPage($page, $perPage)->values();

        return response()->json([
            'summary' => [
                'stock_initial' => round($stockInitial, 3),
                'total_in' => round($totalIn, 3),
                'total_out' => round($totalOut, 3),
                'stock_final' => round($stockFinal, 3),
            ],
            'chart_data' => [
                'evolution' => $evolution,
                'entries_vs_exits' => $entriesVsExits,
            ],
            'movements_tree' => $movementsTree,
            'movements' => [
                'data' => $paginated->toArray(),
                'current_page' => $page,
                'total' => $allForPeriod->count(),
                'per_page' => $perPage,
            ],
            'can_filter_all_agencies' => $user->canViewAllAgencies(),
        ]);
    }

    /**
     * Convertit les dates Carbon du tree en chaînes pour la sérialisation JSON.
     */
    private function serializeTreeDates(array $nodes): array
    {
        $out = [];
        foreach ($nodes as $node) {
            $n = $node;
            $n['date'] = $node['date'] instanceof \Carbon\Carbon
                ? $node['date']->format('Y-m-d H:i:s')
                : (is_string($node['date']) ? $node['date'] : null);
            $n['children'] = $this->serializeTreeDates($node['children'] ?? []);
            $out[] = $n;
        }

        return $out;
    }

    /**
     * Aplatit l'arbre pour le PDF avec profondeur et champs formatés.
     *
     * @return array<int, array{date: string, agence: string, type: string, provenance: string, destination: string, quantite: float, reference: string, utilisateur: string, depth: int}>
     */
    private function flattenTreeForPdf(array $nodes, int $depth = 0): array
    {
        $rows = [];
        foreach ($nodes as $node) {
            $dateRaw = $node['date'] ?? null;
            if ($dateRaw instanceof \Carbon\Carbon) {
                $d = $dateRaw->format('d/m/Y H:i');
            } else {
                $d = \Carbon\Carbon::parse($dateRaw ?? 'now')->format('d/m/Y H:i');
            }
            $rows[] = [
                'date' => $d,
                'agence' => $node['agency_name'] ?? '-',
                'type' => $node['type_label'] ?? $node['type'] ?? '-',
                'provenance' => $node['source_agency_name'] ?? '-',
                'destination' => $node['destination_agency_name'] ?? '-',
                'quantite' => (float) ($node['quantity'] ?? 0),
                'reference' => $node['reference'] ?? '-',
                'utilisateur' => $node['user_name'] ?? '-',
                'depth' => $depth,
            ];
            $children = $node['children'] ?? [];
            if (! empty($children)) {
                $rows = array_merge($rows, $this->flattenTreeForPdf($children, $depth + 1));
            }
        }

        return $rows;
    }

    /**
     * Export PDF du suivi (graphiques + tableau).
     */
    public function exportPdf(Request $request)
    {
        if ($request->filled('article_uuid') && ! $request->filled('article_id')) {
            $request->merge(['article_id' => \App\Services\UuidForeignKeyResolver::value($request, 'article', 'articles')]);
        }
        $request->validate([
            'article_id' => 'required_without:article_uuid|nullable|exists:articles,id',

            'article_uuid' => 'required_without:article_id|nullable|exists:articles,uuid',
            'agency_id' => 'nullable|exists:agences,id',

            'agency_uuid' => 'nullable|exists:agences,uuid',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $user = auth()->user();
        $validAgencyIds = Agence::getValidAgencyIds();
        if (empty($validAgencyIds)) {
            return response()->json(['error' => 'Aucune agence valide.'], 400);
        }

        $articleId = (int) $request->article_id;
        $agencyId = $request->filled('agency_id') ? (int) $request->agency_id : null;
        $dateFrom = $request->date_from ? $request->date_from.' 00:00:00' : null;
        $dateTo = $request->date_to ? $request->date_to.' 23:59:59' : null;

        $movements = $this->buildUnifiedMovements($articleId, $agencyId, $dateFrom, $dateTo, null, $validAgencyIds, $user);
        $movements = $this->deduplicateUnifiedMovements($movements, $articleId);
        $movements = $movements->sortByDesc('date')->values();

        $dateFromForSummary = $dateFrom ? substr($dateFrom, 0, 10) : null;
        $dateToForSummary = $dateTo ? substr($dateTo, 0, 10) : null;
        $beforePeriod = $movements->filter(function ($m) use ($dateFromForSummary) {
            if (! $dateFromForSummary) {
                return false;
            }
            $d = $m['date'] instanceof \Carbon\Carbon ? $m['date']->format('Y-m-d') : substr($m['date'], 0, 10);

            return $d < $dateFromForSummary;
        });
        $allForPeriod = $movements;
        if ($dateFromForSummary || $dateToForSummary) {
            $allForPeriod = $movements->filter(function ($m) use ($dateFromForSummary, $dateToForSummary) {
                $d = $m['date'] instanceof \Carbon\Carbon ? $m['date']->format('Y-m-d') : substr($m['date'], 0, 10);
                if ($dateFromForSummary && $d < $dateFromForSummary) {
                    return false;
                }
                if ($dateToForSummary && $d > $dateToForSummary) {
                    return false;
                }

                return true;
            });
        }

        $stockInitial = $beforePeriod->reduce(function ($carry, $m) {
            $q = (float) $m['quantity'];
            if ($m['type'] === 'IN' || $m['type'] === 'RETURN') {
                return $carry + $q;
            }

            return $carry - $q;
        }, 0);
        $totalIn = $allForPeriod->whereIn('type', ['IN', 'RETURN'])->sum('quantity');
        $totalOut = $allForPeriod->whereIn('type', ['OUT', 'TRANSFER'])->sum('quantity');
        $stockFinal = $stockInitial + $totalIn - $totalOut;

        $article = Article::with('categorie')->find($articleId);
        $summary = [
            'stock_initial' => round($stockInitial, 3),
            'total_in' => round($totalIn, 3),
            'total_out' => round($totalOut, 3),
            'stock_final' => round($stockFinal, 3),
        ];
        $chartEvolution = $this->buildEvolutionData($allForPeriod, $stockInitial);
        $chartEntriesVsExits = $this->buildEntriesVsExitsData($allForPeriod);
        $movementsTree = $this->buildMovementsTree($allForPeriod);
        $movementsTree = $this->serializeTreeDates($movementsTree);
        $movementsTreeFlat = $this->flattenTreeForPdf($movementsTree);

        $html = view('pdf.suivi-articles', [
            'article' => $article,
            'summary' => $summary,
            'chartEvolution' => $chartEvolution,
            'chartEntriesVsExits' => $chartEntriesVsExits,
            'movements_tree' => $movementsTreeFlat,
            'dateFrom' => $request->date_from,
            'dateTo' => $request->date_to,
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        $filename = 'suivi-article-'.($article->code ?? $articleId).'-'.date('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }

    private function buildUnifiedMovements(
        int $articleId,
        ?int $agencyId,
        ?string $dateFrom,
        ?string $dateTo,
        ?string $typeFilter,
        array $validAgencyIds,
        $user
    ): \Illuminate\Support\Collection {
        $list = collect();

        $agencyIdsFilter = $agencyId ? [$agencyId] : $validAgencyIds;
        if (! $user->canViewAllAgencies()) {
            $userAgencyId = $user->getAgenceId();
            if ($userAgencyId) {
                $agencyIdsFilter = in_array($userAgencyId, $agencyIdsFilter) ? [$userAgencyId] : [];
            }
        }

        if (empty($agencyIdsFilter)) {
            return $list;
        }

        $queryMouvements = MouvementStock::with(['article', 'agence'])
            ->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleId))
            ->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $agencyIdsFilter));
        if ($dateFrom) {
            $queryMouvements->where('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $queryMouvements->where('created_at', '<=', $dateTo);
        }
        $mouvements = $queryMouvements->get();

        foreach ($mouvements as $m) {
            $type = $m->type === 'entrée' ? 'IN' : 'OUT';
            if ($typeFilter && $type !== $typeFilter) {
                continue;
            }
            $list->push([
                'id' => 'M-'.$m->id,
                'date' => $m->created_at ?? $m->date,
                'agency_id' => $m->agence_id,
                'agency_name' => $m->agence->libelle ?? '-',
                'type' => $type,
                'type_label' => $type === 'IN' ? 'Entrée' : 'Sortie',
                'quantity' => (float) $m->quantite,
                'reference' => $m->numero,
                'user_name' => null,
                'source_agency_id' => null,
                'destination_agency_id' => null,
                'source_agency_name' => null,
                'destination_agency_name' => null,
            ]);
        }

        $queryEntrees = LigneEntreeStock::with(['entree.entrepot', 'entree.valideur'])
            ->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleId))
            ->whereHas('entree', function ($q) use ($agencyIdsFilter, $dateFrom, $dateTo) {
                $q->where('statut', 'validee')->whereIn('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $agencyIdsFilter));
                if ($dateFrom) {
                    $q->where('date_entree', '>=', substr($dateFrom, 0, 10));
                }
                if ($dateTo) {
                    $q->where('date_entree', '<=', substr($dateTo, 0, 10));
                }
            });
        $lignesEntree = $queryEntrees->get();

        foreach ($lignesEntree as $ligne) {
            $e = $ligne->entree;
            if (! $e) {
                continue;
            }
            $type = 'IN';
            if ($typeFilter && $type !== $typeFilter) {
                continue;
            }
            $date = $e->date_validation ?? $e->date_entree;
            $list->push([
                'id' => 'E-'.$e->id.'-'.$ligne->id,
                'date' => $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date),
                'agency_id' => $e->entrepot_id,
                'agency_name' => $e->entrepot->libelle ?? '-',
                'type' => $type,
                'type_label' => 'Entrée',
                'quantity' => (float) $ligne->quantite,
                'reference' => $e->numero,
                'user_name' => $e->valideur->name ?? null,
                'source_agency_id' => $e->entrepot_source ?? null,
                'destination_agency_id' => $e->entrepot_id,
                'source_agency_name' => $e->entrepot_source ? (Agence::find($e->entrepot_source)->libelle ?? null) : null,
                'destination_agency_name' => $e->entrepot->libelle ?? null,
            ]);
        }

        $querySorties = LigneSortieStock::with(['sortie.entrepot', 'sortie.valideur', 'sortie.entrepotDestination'])
            ->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleId))
            ->whereHas('sortie', function ($q) use ($agencyIdsFilter, $dateFrom, $dateTo) {
                $q->where('statut', 'validee')->whereIn('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $agencyIdsFilter));
                if ($dateFrom) {
                    $q->where('date_sortie', '>=', substr($dateFrom, 0, 10));
                }
                if ($dateTo) {
                    $q->where('date_sortie', '<=', substr($dateTo, 0, 10));
                }
            });
        $lignesSortie = $querySorties->get();

        foreach ($lignesSortie as $ligne) {
            $s = $ligne->sortie;
            if (! $s) {
                continue;
            }
            $type = ($s->motif === 'Transfert' || $s->motif === 'Approvisionnement') ? 'TRANSFER' : 'OUT';
            if ($typeFilter && $type !== $typeFilter) {
                continue;
            }
            $date = $s->date_validation ?? $s->date_sortie;
            $list->push([
                'id' => 'S-'.$s->id.'-'.$ligne->id,
                'date' => $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date),
                'agency_id' => $s->entrepot_id,
                'agency_name' => $s->entrepot->libelle ?? '-',
                'type' => $type,
                'type_label' => $type === 'TRANSFER' ? 'Transfert' : 'Sortie',
                'quantity' => (float) $ligne->quantite,
                'reference' => $s->numero,
                'user_name' => $s->valideur->name ?? null,
                'source_agency_id' => $s->entrepot_source ?? $s->entrepot_id,
                'destination_agency_id' => $s->entrepot_destination ?? null,
                'source_agency_name' => $s->entrepot->libelle ?? null,
                'destination_agency_name' => $s->entrepot_destination ? (Agence::find($s->entrepot_destination)->libelle ?? null) : null,
            ]);
        }

        return $list;
    }

    /**
     * Évite le double comptage lorsque le même mouvement physique est enregistré deux fois
     * (ex. livraison : ligne dans mouvements_stock « LIV-… » + bon de sortie validé « BS… » avec LigneSortieStock).
     * On conserve la trace documentaire prioritaire (E-/S-) plutôt que la copie dans mouvements_stock (M-).
     */
    private function deduplicateUnifiedMovements(\Illuminate\Support\Collection $movements, int $articleId): \Illuminate\Support\Collection
    {
        return $movements
            ->groupBy(function ($m) use ($articleId) {
                $type = $m['type'] ?? '';
                if (! in_array($type, ['IN', 'OUT', 'TRANSFER', 'RETURN'], true)) {
                    return 'single:'.($m['id'] ?? spl_object_hash((object) $m));
                }
                $d = $m['date'] instanceof \Carbon\Carbon
                    ? $m['date']->copy()
                    : \Carbon\Carbon::parse($m['date'] ?? 'now');
                // Même minute : même événement opérationnel (LIV + BS partagent souvent la même seconde)
                $dKey = $d->format('Y-m-d H:i');
                $qty = round((float) ($m['quantity'] ?? 0), 3);

                return $articleId.'|'.($m['agency_id'] ?? '').'|'.$type.'|'.$dKey.'|'.$qty;
            })
            ->map(function (\Illuminate\Support\Collection $group) {
                if ($group->count() <= 1) {
                    return $group->first();
                }
                $sorted = $group->sortBy(function ($m) {
                    $id = (string) ($m['id'] ?? '');
                    if (str_starts_with($id, 'E-') || str_starts_with($id, 'S-')) {
                        return 0;
                    }
                    if (str_starts_with($id, 'M-')) {
                        return 1;
                    }

                    return 2;
                });

                return $sorted->first();
            })
            ->values();
    }

    /**
     * Construit l'arborescence parent-enfant des mouvements (racines = entrées externes, puis sorties → entrées transfert → …).
     */
    private function buildMovementsTree(\Illuminate\Support\Collection $movements): array
    {
        $byId = $movements->keyBy('id');
        $indexed = $movements->all();

        foreach ($indexed as &$m) {
            $m = (array) $m;
        }
        unset($m);

        $byId = collect($indexed)->keyBy('id');

        foreach ($indexed as &$m) {
            $m['parent_id'] = $this->resolveParentId($m, $byId);
        }
        unset($m);

        $childrenMap = collect($indexed)->groupBy('parent_uuid');
        $roots = ($childrenMap->get(null) ?? collect())->values()->all();
        usort($roots, function ($a, $b) {
            $da = $a['date'] instanceof \Carbon\Carbon ? $a['date']->timestamp : strtotime($a['date'] ?? '');
            $db = $b['date'] instanceof \Carbon\Carbon ? $b['date']->timestamp : strtotime($b['date'] ?? '');

            return $da <=> $db;
        });

        $buildNode = function ($row) use ($childrenMap, &$buildNode) {
            $node = [
                'id' => $row['id'],
                'date' => $row['date'],
                'agency_id' => $row['agency_id'] ?? null,
                'agency_name' => $row['agency_name'] ?? '-',
                'type' => $row['type'],
                'type_label' => $row['type_label'] ?? $row['type'],
                'quantity' => (float) ($row['quantity'] ?? 0),
                'reference' => $row['reference'] ?? '-',
                'user_name' => $row['user_name'] ?? null,
                'source_agency_name' => $row['source_agency_name'] ?? null,
                'destination_agency_name' => $row['destination_agency_name'] ?? null,
                'children' => [],
            ];
            $children = $childrenMap->get($row['id']) ?? collect();
            $childrenArray = $children->all();
            usort($childrenArray, function ($a, $b) {
                $da = $a['date'] instanceof \Carbon\Carbon ? $a['date']->timestamp : strtotime($a['date'] ?? '');
                $db = $b['date'] instanceof \Carbon\Carbon ? $b['date']->timestamp : strtotime($b['date'] ?? '');

                return $da <=> $db;
            });
            foreach ($childrenArray as $child) {
                $node['children'][] = $buildNode($child);
            }

            return $node;
        };

        return array_map($buildNode, $roots);
    }

    private function resolveParentId(array $m, \Illuminate\Support\Collection $byId): ?string
    {
        $type = $m['type'] ?? null;
        $agencyId = $m['agency_id'] ?? null;
        $sourceAgencyId = $m['source_agency_id'] ?? null;
        $destinationAgencyId = $m['destination_agency_id'] ?? null;
        $date = $m['date'] instanceof \Carbon\Carbon ? $m['date'] : \Carbon\Carbon::parse($m['date'] ?? 'now');

        if ($type === 'IN') {
            if (empty($sourceAgencyId)) {
                return null;
            }
            $sorties = $byId->filter(function ($s) use ($sourceAgencyId, $agencyId, $date) {
                if (($s['type'] ?? '') !== 'TRANSFER' && ($s['type'] ?? '') !== 'OUT') {
                    return false;
                }
                $sAgency = $s['agency_id'] ?? null;
                $sDest = $s['destination_agency_id'] ?? null;
                if ($sAgency != $sourceAgencyId || $sDest != $agencyId) {
                    return false;
                }
                $sDate = $s['date'] instanceof \Carbon\Carbon ? $s['date'] : \Carbon\Carbon::parse($s['date'] ?? 'now');

                return $sDate->lte($date->copy()->addDay()) && $sDate->gte($date->copy()->subDays(7));
            });
            $best = $sorties->sortBy(function ($s) use ($date) {
                $sDate = $s['date'] instanceof \Carbon\Carbon ? $s['date'] : \Carbon\Carbon::parse($s['date'] ?? 'now');

                return abs($sDate->timestamp - $date->timestamp);
            })->first();

            return $best ? ($best['id'] ?? null) : null;
        }

        if ($type === 'OUT' || $type === 'TRANSFER') {
            $agencyMovements = $byId->filter(function ($x) use ($agencyId) {
                return ($x['agency_id'] ?? null) == $agencyId;
            });
            $entrees = $agencyMovements->filter(function ($x) {
                return ($x['type'] ?? '') === 'IN';
            })->sortBy(function ($x) {
                $d = $x['date'] ?? null;

                return $d instanceof \Carbon\Carbon ? $d->timestamp : \Carbon\Carbon::parse($d)->timestamp;
            })->values();
            $sorties = $agencyMovements->filter(function ($x) {
                return in_array($x['type'] ?? '', ['OUT', 'TRANSFER']);
            })->sortBy(function ($x) {
                $d = $x['date'] ?? null;

                return $d instanceof \Carbon\Carbon ? $d->timestamp : \Carbon\Carbon::parse($d)->timestamp;
            })->values();
            $remaining = [];
            foreach ($entrees as $e) {
                $remaining[$e['id']] = (float) ($e['quantity'] ?? 0);
            }
            $outQty = (float) ($m['quantity'] ?? 0);
            $parentId = null;
            foreach ($sorties as $s) {
                if (($s['id'] ?? '') === ($m['id'] ?? '')) {
                    foreach ($entrees as $e) {
                        if (($remaining[$e['id']] ?? 0) > 0 && $outQty > 0) {
                            $take = min($remaining[$e['id']], $outQty);
                            $remaining[$e['id']] -= $take;
                            $outQty -= $take;
                            if ($parentId === null) {
                                $parentId = $e['id'];
                            }
                        }
                    }
                    break;
                }
                $q = (float) ($s['quantity'] ?? 0);
                foreach ($entrees as $e) {
                    if (($remaining[$e['id']] ?? 0) <= 0) {
                        continue;
                    }
                    $take = min($remaining[$e['id']], $q);
                    $remaining[$e['id']] -= $take;
                    $q -= $take;
                    if ($q <= 0) {
                        break;
                    }
                }
            }

            return $parentId;
        }

        return null;
    }

    private function buildEvolutionData(\Illuminate\Support\Collection $movements, float $stockInitial): array
    {
        $byDate = $movements->groupBy(function ($m) {
            $d = $m['date'] instanceof \Carbon\Carbon ? $m['date'] : \Carbon\Carbon::parse($m['date']);

            return $d->format('Y-m-d');
        });
        $balance = $stockInitial;
        $result = [];
        foreach ($byDate->keys()->sort() as $date) {
            $dayMovements = $byDate[$date];
            foreach ($dayMovements as $m) {
                $q = (float) $m['quantity'];
                if ($m['type'] === 'IN' || $m['type'] === 'RETURN') {
                    $balance += $q;
                } else {
                    $balance -= $q;
                }
            }
            $result[] = ['date' => $date, 'balance' => round($balance, 3)];
        }

        return $result;
    }

    private function buildEntriesVsExitsData(\Illuminate\Support\Collection $movements): array
    {
        $byDate = $movements->groupBy(function ($m) {
            $d = $m['date'] instanceof \Carbon\Carbon ? $m['date'] : \Carbon\Carbon::parse($m['date']);

            return $d->format('Y-m-d');
        });
        $result = [];
        foreach ($byDate->keys()->sort() as $date) {
            $day = $byDate[$date];
            $in = $day->whereIn('type', ['IN', 'RETURN'])->sum('quantity');
            $out = $day->whereIn('type', ['OUT', 'TRANSFER'])->sum('quantity');
            $result[] = ['date' => $date, 'entrees' => round($in, 3), 'sorties' => round($out, 3)];
        }

        return $result;
    }
}
