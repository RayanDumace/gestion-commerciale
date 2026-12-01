<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\Caisse;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneFacture;
use App\Models\ModePaiement;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use App\Models\SuiviCreance;
use App\Models\Vendeur;
use App\Services\UuidForeignKeyResolver;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class FactureController extends Controller
{
    private const CREANCES_PER_PAGE = 10;

    private const CREANCES_MAX_PER_PAGE = 50;

    /**
     * Résout la taille de page demandée en la bornant pour éviter les réponses trop lourdes.
     */
    private function resolveCreancesPerPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', self::CREANCES_PER_PAGE);

        if ($perPage <= 0) {
            return self::CREANCES_PER_PAGE;
        }

        return min($perPage, self::CREANCES_MAX_PER_PAGE);
    }

    /**
     * Classe une créance par origine métier. La liste est volontairement ouverte :
     * de nouveaux types pourront être ajoutés sans casser les filtres existants.
     */
    private function typeCreancePourDocument($facture): string
    {
        if (! $facture) {
            return 'manuelle';
        }

        if ($facture instanceof Facture && ($facture->source_location_id || $facture->source_location_uuid)) {
            return 'location';
        }

        if ($facture instanceof FactureVenteDirect && in_array($facture->type_document, ['Sur location', 'location', 'Sur Location'], true)) {
            return 'location';
        }

        if ($facture instanceof FactureVenteDirect && in_array($facture->type_document, ['creance_manuelle', 'proforma'], true)) {
            return 'manuelle';
        }

        return 'vente';
    }

    /**
     * Pagine une collection déjà filtrée (plusieurs sources de créances sont combinées en mémoire).
     *
     * @param  Collection<int, mixed>  $elements
     * @return array{data: array<int, mixed>, pagination: array<string, mixed>}
     */
    private function paginateCreancesCollection(Collection $elements, Request $request): array
    {
        $perPage = $this->resolveCreancesPerPage($request);
        $currentPage = max(1, (int) $request->input('page', 1));

        $paginator = new LengthAwarePaginator(
            $elements->forPage($currentPage, $perPage)->values()->all(),
            $elements->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return [
            'data' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'next_page_url' => $paginator->nextPageUrl(),
            ],
        ];
    }

    /**
     * Résoudre un identifiant d'agence (ID legacy ou UUID) vers sa clé primaire.
     */
    private function resolveAgenceId(mixed $identifier): ?int
    {
        $agence = UuidForeignKeyResolver::findModel(Agence::class, $identifier);

        return $agence ? (int) $agence->getKey() : null;
    }

    /**
     * Colonne réellement utilisée par le schéma courant pour une clé étrangère.
     */
    private function foreignKeyColumn(string $table, string $column): string
    {
        return UuidForeignKeyResolver::columnFor($table, $column);
    }

    /**
     * Valeur à comparer avec la colonne résolue d'une clé étrangère.
     */
    private function foreignKeyValue(
        string $table,
        string $column,
        string $refTable,
        mixed $id,
        bool $pivot = false
    ): mixed {
        $resolvedColumn = $this->foreignKeyColumn($table, $column);

        if (! str_ends_with($resolvedColumn, '_uuid')) {
            return UuidForeignKeyResolver::idForUuid($refTable, $id);
        }

        return $pivot
            ? UuidForeignKeyResolver::pivotValue($table, $resolvedColumn, $refTable, $id)
            : UuidForeignKeyResolver::keyValue($refTable, $id);
    }

    /**
     * Valeurs à comparer avec la colonne résolue d'une clé étrangère.
     *
     * @param  array<int, mixed>  $ids
     * @return array<int, mixed>
     */
    private function foreignKeyValues(string $table, string $column, string $refTable, array $ids): array
    {
        if (str_ends_with($this->foreignKeyColumn($table, $column), '_uuid')) {
            return UuidForeignKeyResolver::keyValues($refTable, $ids);
        }

        return UuidForeignKeyResolver::ids($refTable, $ids);
    }

    /**
     * Construit une requête de liste en filtrant sur `actif` uniquement lorsque
     * la colonne existe dans le schéma courant.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     * @param  list<string>  $columns
     */
    private function dropdownQuery(string $modelClass, string $table, array $columns): Builder
    {
        $query = $modelClass::query()
            ->select(UuidForeignKeyResolver::selectColumns($table, $columns));

        if (Schema::hasColumn($table, 'actif')) {
            $query->where('actif', true);
        }

        return $query;
    }

    /**
     * Afficher la liste des factures
     */
    public function index(Request $request)
    {
        try {
            $query = Facture::with(['client', 'commercial', 'agence', 'vendeur', 'lignes.article'])
                ->filterByAgency() // Filtre automatique par agence selon le rôle
                ->orderBy('created_at', 'desc');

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

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            $user = Auth::user();
            if ($user && $user->canViewAllAgencies() && $request->filled('agence_id')) {
                $agenceId = $this->resolveAgenceId($request->agence_id);
                if ($agenceId === null) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where(
                        $this->foreignKeyColumn('factures', 'agence_id'),
                        $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                    );
                }
            }

            if ($request->filled('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_facture', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_facture', '<=', $request->date_fin);
            }

            $factures = $query->get();

            return response()->json($factures);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des factures', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des factures'], 500);
        }
    }

    /**
     * Afficher une facture spécifique
     */
    public function show($id)
    {
        try {
            Log::info('🔍 Tentative de chargement de la facture', ['id' => $id]);

            $facture = UuidForeignKeyResolver::findModel(Facture::class, $id);

            if ($facture === null) {
                return response()->json(['error' => 'Facture introuvable'], 404);
            }

            $facture->load([
                'client',
                'agence',
                'commercial',
                'vendeur',
                'modePaiement',
                'lignes.article',
                'avoirsValides' => function ($query) {
                    $query->orderBy('date_avoir', 'desc');
                },
            ]);

            Log::info('✅ Facture chargée avec succès', [
                'id' => $id,
                'code' => $facture->code_facture ?? 'N/A',
                'lignes_count' => $facture->lignes->count(),
            ]);

            return response()->json($facture);
        } catch (\Exception $e) {
            Log::error('❌ Erreur lors du chargement de la facture', [
                'facture_id' => $id,
                'erreur' => $e->getMessage(),
                'type' => get_class($e),
            ]);

            return response()->json(['error' => 'Facture introuvable'], 404);
        }
    }

    /**
     * Créer une nouvelle facture
     */
    public function store(Request $request)
    {
        foreach (['client', 'agence', 'mode_paiement'] as $relation) {
            if ($request->filled($relation.'_uuid') && ! $request->filled($relation.'_id')) {
                $request->merge([
                    $relation.'_id' => UuidForeignKeyResolver::value($request, $relation, [
                        'client' => 'clients',
                        'agence' => 'agences',
                        'mode_paiement' => 'mode_paiements',
                    ][$relation]),
                ]);
            }
        }

        $articles = $request->input('articles', []);
        if (is_array($articles)) {
            foreach ($articles as $index => $articleData) {
                if (! empty($articleData['article_uuid']) && empty($articleData['article_id'])) {
                    $articles[$index]['article_id'] = UuidForeignKeyResolver::idForUuid('articles', $articleData['article_uuid']);
                }
            }
            $request->merge(['articles' => $articles]);
        }

        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'client_type' => 'required|in:client,comptoir',
                'client_id' => 'required_if:client_type,client|nullable|exists:clients,id',
                'client_uuid' => 'nullable|string',
                'client_detail' => 'required_if:client_type,comptoir|nullable|string',
                'agence_id' => 'required|exists:agences,id',
                'agence_uuid' => 'nullable|string',
                'commercial_id' => 'nullable|exists:commerciaux,id',
                'acheteur' => 'nullable|string',
                'vendeur_id' => 'nullable|exists:vendeurs,id',
                'mode_paiement' => 'required|string',
                'mode_paiement_id' => 'nullable|exists:mode_paiements,id',
                'mode_paiement_uuid' => 'nullable|string',
                'remise' => 'nullable|numeric|min:0|max:100',
                'escompte' => 'nullable|numeric|min:0|max:100',
                'tva' => 'nullable|numeric|min:0|max:100',
                'precompte' => 'nullable|numeric|min:0|max:100',
                'acompte' => 'nullable|numeric|min:0',
                'date_echeance' => 'nullable|date',
                'commentaire' => 'nullable|string',
                'articles' => 'required|array|min:1',
                'articles.*.article_id' => 'nullable|exists:articles,id',
                'articles.*.article_uuid' => 'nullable|string',
                'articles.*.nom' => 'required|string',
                'articles.*.quantite' => 'required|numeric|min:0.01',
                'articles.*.unite' => 'nullable|string',
                'articles.*.prix_vente_ht' => 'required|numeric|min:0',
                'articles.*.remise' => 'nullable|numeric|min:0|max:100',
                'articles.*.taux_tva' => 'required|numeric|min:0',
            ]);

            $validated += [
                'client_id' => null,
                'client_detail' => null,
                'agence_id' => null,
                'commercial_id' => null,
                'vendeur_id' => null,
                'mode_paiement_id' => null,
                'acheteur' => null,
                'commentaire' => null,
                'date_echeance' => null,
                'remise' => 0,
                'escompte' => 0,
                'tva' => 0,
                'precompte' => 0,
                'acompte' => 0,
            ];

            // Récupérer le vendeur
            $vendeur = $validated['vendeur_id'] ? Vendeur::find($validated['vendeur_id']) : null;
            $nomVendeur = $vendeur ? $vendeur->prenom.' '.$vendeur->nom : 'Non spécifié';

            // Calculer les totaux
            $totalHT = 0;
            $totalTVA = 0;
            $totalPrecompte = 0;

            foreach ($request->articles as $articleData) {
                $sousTotal = $articleData['quantite'] * $articleData['prix_vente_ht'];
                $remise = $sousTotal * (($articleData['remise'] ?? 0) / 100);
                $montantHT = $sousTotal - $remise;
                $montantTVA = $montantHT * (($articleData['taux_tva'] ?? 0) / 100);

                $totalHT += $montantHT;
                $totalTVA += $montantTVA;
            }

            // Appliquer remise et escompte globaux
            $remiseGlobale = $totalHT * (($validated['remise'] ?? 0) / 100);
            $totalApresRemise = $totalHT - $remiseGlobale;
            $escompteGlobal = $totalApresRemise * (($validated['escompte'] ?? 0) / 100);
            $montantHT = $totalApresRemise - $escompteGlobal;

            // Recalculer la TVA sur le montant après remise et escompte
            $montantTVA = $montantHT * (($validated['tva'] ?? 0) / 100);
            $totalPrecompte = $montantHT * (($validated['precompte'] ?? 0) / 100);
            $montantTTC = $montantHT + $montantTVA - $totalPrecompte;

            // Créer la facture
            $facture = Facture::create([
                'reference_externe' => $request->reference_externe,
                'client_id' => $validated['client_type'] === 'comptoir' ? null : $validated['client_id'],
                'client_uuid' => $validated['client_type'] === 'comptoir'
                    ? null
                    : ($validated['client_uuid'] ?? UuidForeignKeyResolver::uuidForId('clients', $validated['client_id'] ?? null)),
                'client_detail' => $validated['client_type'] === 'comptoir' ? $validated['client_detail'] : null,
                'agence_id' => $validated['agence_id'],
                'agence_uuid' => $validated['agence_uuid'] ?? UuidForeignKeyResolver::uuidForId('agences', $validated['agence_id']),
                'commercial_id' => $validated['commercial_id'],
                'acheteur' => $validated['acheteur'] ?? 'Non spécifié',
                'vendeur_id' => $validated['vendeur_id'],
                'vendeur' => $nomVendeur,
                'mode_paiement' => $validated['mode_paiement'],
                'mode_paiement_id' => $validated['mode_paiement_id'],
                'mode_paiement_uuid' => $validated['mode_paiement_uuid'] ?? UuidForeignKeyResolver::uuidForId('mode_paiements', $validated['mode_paiement_id'] ?? null),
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
                'date_facture' => now(),
                'date_echeance' => $validated['date_echeance'] ?? null,
                'commentaire' => $validated['commentaire'],
                'statut' => 'en_attente',
            ]);

            // Créer les lignes de facture
            foreach ($request->articles as $articleData) {
                $sousTotal = $articleData['quantite'] * $articleData['prix_vente_ht'];
                $remise = $sousTotal * (($articleData['remise'] ?? 0) / 100);
                $totalLigneHT = $sousTotal - $remise;
                $totalLigneTVA = $totalLigneHT * (($articleData['taux_tva'] ?? 0) / 100);
                $totalLigneTTC = $totalLigneHT + $totalLigneTVA;

                LigneFacture::create([
                    'facture_id' => $facture->id,
                    'facture_uuid' => $facture->uuid ?? UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                    'article_id' => $articleData['article_id'] ?? null,
                    'article_uuid' => $articleData['article_uuid'] ?? UuidForeignKeyResolver::uuidForId('articles', $articleData['article_id'] ?? null),
                    'nom' => $articleData['nom'],
                    'description' => $articleData['description'] ?? null,
                    'quantite' => $articleData['quantite'],
                    'unite' => $articleData['unite'] ?? null,
                    'prix_vente_ht' => $articleData['prix_vente_ht'],
                    'remise' => $articleData['remise'] ?? 0,
                    'taux_tva' => $articleData['taux_tva'] ?? 0,
                    'total_ligne_ht' => $totalLigneHT,
                    'total_ligne_ttc' => $totalLigneTTC,
                ]);
            }

            DB::commit();

            Log::info('Facture créée avec succès', ['facture_id' => $facture->id]);

            return response()->json([
                'message' => 'Facture créée avec succès',
                'facture' => $facture->load('lignes'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de la facture', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la création de la facture'], 500);
        }
    }

    /**
     * Valider une facture
     */
    public function valider($id)
    {
        try {
            $facture = Facture::findOrFail($id);

            if ($facture->statut !== 'en_attente') {
                return response()->json(['error' => 'Cette facture ne peut pas être validée'], 400);
            }

            $facture->valider();

            Log::info('Facture validée', ['facture_id' => $id]);

            return response()->json([
                'message' => 'Facture validée avec succès',
                'facture' => $facture->load('lignes'),
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la validation de la facture', [
                'facture_id' => $id,
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de la validation de la facture'], 500);
        }
    }

    /**
     * Annuler une facture
     */
    public function annuler(Request $request, $id)
    {
        try {
            $facture = Facture::findOrFail($id);

            $validated = $request->validate([
                'motif' => 'required|string',
            ]);

            $facture->annuler($validated['motif']);

            Log::info('Facture annulée', ['facture_id' => $id]);

            return response()->json([
                'message' => 'Facture annulée avec succès',
                'facture' => $facture,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'annulation de la facture', [
                'facture_id' => $id,
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de l\'annulation de la facture'], 500);
        }
    }

    /**
     * Générer et télécharger le PDF de la facture
     * Accepte en query : format_id ou format_code (BillingFormat) pour choisir le format d'export.
     */
    public function pdf(Request $request, $id)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $facture = Facture::with([
                'client',
                'agence',
                'commercial',
                'vendeur',
                'modePaiement',
                'lignes.article',
                'bordereauSource.livraisons',
            ])->findOrFail($id);

            $facture->refresh();

            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export PDF facture ({$facture->code_facture})",
                properties: [
                    'facture_id' => $facture->id,
                    'code_facture' => $facture->code_facture,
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
                'facture' => $facture,
                'document' => $facture,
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
                    // Tout autre code (ex. POS70, CUSTOM…) utilise ticket_pos avec les dimensions du format.
                    $viewData['document'] = $facture;
                    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, $viewData);
                    [$w, $h] = $format->getPaperSizeInPoints();
                    $pdf->setPaper([0, 0, $w, $h], 'portrait');
                    $pdf->setOption('margin-top', $format->margin_top.'mm');
                    $pdf->setOption('margin-bottom', $format->margin_bottom.'mm');
                    $pdf->setOption('margin-left', $format->margin_left.'mm');
                    $pdf->setOption('margin-right', $format->margin_right.'mm');
                } else {
                    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('prints.invoice_a4', $viewData);
                    [$w, $h] = $format->getPaperSizeInPoints();
                    $pdf->setPaper([0, 0, $w, $h], 'portrait');
                    $pdf->setOption('margin-top', $format->margin_top.'mm');
                    $pdf->setOption('margin-bottom', $format->margin_bottom.'mm');
                    $pdf->setOption('margin-left', $format->margin_left.'mm');
                    $pdf->setOption('margin-right', $format->margin_right.'mm');
                }
            } else {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.facture', $viewData);
                $pdf->setPaper('a4', 'portrait');
                $pdf->setOption('margin-top', '10mm');
                $pdf->setOption('margin-bottom', '10mm');
                $pdf->setOption('margin-left', '8mm');
                $pdf->setOption('margin-right', '8mm');
            }

            $filename = 'facture_'.$codeDocument.'.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur génération PDF facture: '.$e->getMessage(), [
                'facture_id' => $id ?? 'unknown',
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors de la génération du PDF: '.$e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les statistiques des factures
     */
    public function statistiques(Request $request)
    {
        try {
            $query = Facture::query();

            if ($request->filled('agence_id')) {
                $agenceId = $this->resolveAgenceId($request->agence_id);
                if ($agenceId === null) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where(
                        $this->foreignKeyColumn('factures', 'agence_id'),
                        $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                    );
                }
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_facture', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_facture', '<=', $request->date_fin);
            }

            $stats = [
                'total_factures' => $query->count(),
                'total_en_attente' => $query->where('statut', 'en_attente')->count(),
                'total_validees' => $query->where('statut', 'validée')->count(),
                'total_annulees' => $query->where('statut', 'annulée')->count(),
                'montant_total_ht' => $query->where('statut', '!=', 'annulée')->sum('montant_ht'),
                'montant_total_ttc' => $query->where('statut', '!=', 'annulée')->sum('montant_ttc'),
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
     * Obtenir les données pour les dropdowns
     */
    public function getData()
    {
        try {
            $clients = $this->dropdownQuery(Client::class, 'clients', ['id', 'uuid', 'nom', 'code'])
                ->orderBy('nom')
                ->get()
                ->map(fn ($client) => [
                    'id' => $client->id,
                    'uuid' => $client->uuid ?? null,
                    'nom' => $client->nom,
                    'code' => $client->code,
                ]);

            $agences = Agence::excludeConstruction()
                ->select(UuidForeignKeyResolver::selectColumns('agences', ['id', 'uuid', 'libelle', 'ville_id', 'ville_uuid']))
                ->orderBy('libelle')
                ->get()
                ->map(fn ($agence) => [
                    'id' => $agence->id,
                    'uuid' => $agence->uuid ?? null,
                    'libelle' => $agence->libelle,
                    'ville_id' => $agence->ville_id,
                    'ville_uuid' => $agence->ville_uuid,
                ]);

            $commerciaux = $this->dropdownQuery(Commercial::class, 'commerciaux', ['id', 'uuid', 'nom', 'prenom'])
                ->orderBy('nom')
                ->get()
                ->map(fn ($commercial) => [
                    'id' => $commercial->id,
                    'uuid' => $commercial->uuid ?? null,
                    'nom' => $commercial->nom,
                    'prenom' => $commercial->prenom,
                ]);

            $vendeurs = $this->dropdownQuery(Vendeur::class, 'vendeurs', ['id', 'uuid', 'nom', 'prenom'])
                ->orderBy('nom')
                ->get()
                ->map(fn ($vendeur) => [
                    'id' => $vendeur->id,
                    'uuid' => $vendeur->uuid ?? null,
                    'nom' => $vendeur->nom,
                    'prenom' => $vendeur->prenom,
                ]);

            $modesPaiement = $this->dropdownQuery(ModePaiement::class, 'mode_paiements', ['id', 'uuid', 'libelle'])
                ->orderBy('libelle')
                ->get()
                ->map(fn ($mode) => [
                    'id' => $mode->id,
                    'uuid' => $mode->uuid ?? null,
                    'libelle' => $mode->libelle,
                ]);

            $articles = $this->dropdownQuery(Article::class, 'articles', ['id', 'uuid', 'code', 'nom', 'prix_vente_ht', 'prix_detailant', 'taux_tva', 'unite'])
                ->orderBy('nom')
                ->get()
                ->map(fn ($article) => [
                    'id' => $article->id,
                    'uuid' => $article->uuid ?? null,
                    'code' => $article->code,
                    'nom' => $article->nom,
                    'prix_vente_ht' => $article->prix_vente_ht ?? $article->prix_detailant ?? null,
                    'taux_tva' => $article->taux_tva ?? null,
                    'unite' => $article->unite,
                ]);

            return response()->json([
                'clients' => $clients,
                'agences' => $agences,
                'commerciaux' => $commerciaux,
                'vendeurs' => $vendeurs,
                'modes_paiement' => $modesPaiement,
                'articles' => $articles,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des données', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des données'], 500);
        }
    }

    /**
     * Obtenir les créances et échéances
     */
    public function getCreances(Request $request)
    {
        try {
            // Log pour déboguer les paramètres reçus
            Log::info('Requête créances liste', [
                'agence_id' => $request->agence_id,
                'has_agence_id' => $request->has('agence_id'),
                'filled_agence_id' => $request->filled('agence_id'),
                'query_params' => $request->query(),
                'all_params' => $request->all(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'input_agence_id' => $request->input('agence_id'),
                'get_agence_id' => $request->get('agence_id'),
            ]);

            // 1. Charger les créances depuis suivi_creances (créances manuelles)
            $suiviCreancesQuery = SuiviCreance::with(['facture.agence', 'facture.avoirsValides', 'client'])
                ->where('montant_restant', '>', 0)
                ->where('statut_suivi', '!=', 'solde');

            // Appliquer le filtre par agence pour les créances manuelles
            $user = Auth::user();

            // Si un filtre manuel par agence est fourni, l'utiliser (priorité au filtre manuel)
            // Utiliser has() au lieu de filled() car filled() retourne false pour null
            // Vérifier si le paramètre existe dans la requête (même s'il est null)
            $agenceIdParam = $request->input('agence_id');
            if ($request->has('agence_id') && $agenceIdParam !== null && $agenceIdParam !== '') {
                $validAgencyIds = Agence::getValidAgencyIds();
                $agenceId = $this->resolveAgenceId($agenceIdParam);

                // Log pour déboguer
                Log::info('Filtre agence_id appliqué aux créances manuelles', [
                    'agence_id_param' => $agenceIdParam,
                    'agence_id' => $agenceId,
                    'valid_agencies' => $validAgencyIds,
                    'user_can_view_all' => $user ? $user->canViewAllAgencies() : false,
                ]);

                // Vérifier que l'agence est valide
                if (in_array($agenceId, $validAgencyIds)) {
                    // Si l'utilisateur peut voir toutes les agences, appliquer directement le filtre
                    if ($user && $user->canViewAllAgencies()) {
                        $suiviCreancesQuery->whereHas('facture', function ($q) use ($agenceId) {
                            $q->where(
                                $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                            );
                        });
                    } else {
                        // Si l'utilisateur ne peut voir que son agence, vérifier que c'est bien son agence
                        $userAgenceId = $user ? $user->getAgenceId() : null;
                        if ($userAgenceId && $agenceId === $userAgenceId) {
                            $suiviCreancesQuery->whereHas('facture', function ($q) use ($agenceId) {
                                $q->where(
                                    $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                    $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                                );
                            });
                        } else {
                            // L'utilisateur essaie de filtrer par une agence qu'il ne peut pas voir
                            $suiviCreancesQuery->whereRaw('1 = 0');
                        }
                    }
                } else {
                    // Agence invalide
                    Log::warning('Agence invalide dans le filtre', ['agence_id' => $agenceId, 'valid_agencies' => $validAgencyIds]);
                    $suiviCreancesQuery->whereRaw('1 = 0');
                }
            } else {
                // Pas de filtre manuel : appliquer le filtre automatique selon les permissions
                if ($user && ! $user->canViewAllAgencies()) {
                    // Utilisateur simple : filtrer par son agence
                    $agenceId = $user->getAgenceId();
                    if ($agenceId) {
                        $suiviCreancesQuery->whereHas('facture', function ($q) use ($agenceId) {
                            $q->where(
                                $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                            );
                        });
                    } else {
                        // Si l'utilisateur n'a pas d'agence, ne rien retourner
                        $suiviCreancesQuery->whereRaw('1 = 0');
                    }
                } else {
                    // Exclure les agences en construction
                    $validAgencyIds = Agence::getValidAgencyIds();
                    if (! empty($validAgencyIds)) {
                        $suiviCreancesQuery->whereHas('facture', function ($q) use ($validAgencyIds) {
                            $q->whereIn(
                                $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                $this->foreignKeyValues('facture_vente_directs', 'agence_id', 'agences', $validAgencyIds)
                            );
                        });
                    } else {
                        $suiviCreancesQuery->whereRaw('1 = 0');
                    }
                }
            }

            // Appliquer les filtres pour suivi_creances
            if ($request->filled('code_facture')) {
                $suiviCreancesQuery->whereHas('facture', function ($q) use ($request) {
                    $q->where('code_facture', 'like', '%'.$request->code_facture.'%');
                });
            }

            if ($request->filled('client_id')) {
                $suiviCreancesQuery->where(
                    $this->foreignKeyColumn('suivi_creances', 'client_id'),
                    $this->foreignKeyValue('suivi_creances', 'client_id', 'clients', $request->client_id, true)
                );
            }

            if ($request->filled('client_nom')) {
                $suiviCreancesQuery->whereHas('client', function ($q) use ($request) {
                    $q->where('nom', 'like', '%'.$request->client_nom.'%');
                });
            }

            if ($request->filled('date_debut')) {
                $suiviCreancesQuery->whereHas('facture', function ($q) use ($request) {
                    $q->whereDate('date_echeance', '>=', $request->date_debut);
                });
            }

            if ($request->filled('date_fin')) {
                $suiviCreancesQuery->whereHas('facture', function ($q) use ($request) {
                    $q->whereDate('date_echeance', '<=', $request->date_fin);
                });
            }

            if ($request->filled('montant_min')) {
                $suiviCreancesQuery->where('montant_restant', '>=', $request->montant_min);
            }

            if ($request->filled('montant_max')) {
                $suiviCreancesQuery->where('montant_restant', '<=', $request->montant_max);
            }

            $suiviCreances = $suiviCreancesQuery->get();

            // 2. Charger les factures pour le calcul des créances automatiques
            $query = Facture::with(['client', 'agence', 'paiements', 'avoirsValides'])
                ->where('statut', 'validee')
                ->whereNotNull('date_echeance');

            // Si un filtre manuel par agence est fourni, l'utiliser (priorité au filtre manuel)
            // Utiliser has() au lieu de filled() car filled() retourne false pour null
            // Vérifier si le paramètre existe dans la requête (même s'il est null)
            // Réutiliser la variable $agenceIdParam déjà définie pour les créances manuelles
            if ($request->has('agence_id') && $agenceIdParam !== null && $agenceIdParam !== '') {
                $validAgencyIds = Agence::getValidAgencyIds();
                $agenceId = $this->resolveAgenceId($agenceIdParam);

                // Log pour déboguer
                Log::info('Filtre agence_id appliqué aux factures', [
                    'agence_id_param' => $agenceIdParam,
                    'agence_id' => $agenceId,
                    'valid_agencies' => $validAgencyIds,
                    'user_can_view_all' => $user ? $user->canViewAllAgencies() : false,
                ]);

                // Vérifier que l'agence est valide
                if (in_array($agenceId, $validAgencyIds)) {
                    // Si l'utilisateur peut voir toutes les agences, appliquer directement le filtre
                    if ($user && $user->canViewAllAgencies()) {
                        $query->where(
                            $this->foreignKeyColumn('factures', 'agence_id'),
                            $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                        );
                    } else {
                        // Si l'utilisateur ne peut voir que son agence, vérifier que c'est bien son agence
                        $userAgenceId = $user ? $user->getAgenceId() : null;
                        if ($userAgenceId && $agenceId === $userAgenceId) {
                            $query->where(
                                $this->foreignKeyColumn('factures', 'agence_id'),
                                $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                            );
                        } else {
                            // L'utilisateur essaie de filtrer par une agence qu'il ne peut pas voir
                            $query->whereRaw('1 = 0');
                        }
                    }
                } else {
                    // Agence invalide
                    $query->whereRaw('1 = 0');
                }
            } else {
                // Pas de filtre manuel : appliquer le filtre automatique selon les permissions
                $query->filterByAgency(); // Filtre automatique par agence selon le rôle

                // Exclure les agences en construction
                $validAgencyIds = Agence::getValidAgencyIds();
                if (! empty($validAgencyIds)) {
                    $query->whereIn(
                        $this->foreignKeyColumn('factures', 'agence_id'),
                        $this->foreignKeyValues('factures', 'agence_id', 'agences', $validAgencyIds)
                    );
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            // Ne PAS exclure les factures qui ont déjà un suivi dans suivi_creances
            // pour afficher toutes les créances calculées
            // (Les créances manuelles et calculées seront distinguées par le champ 'source')
            $factureIdsAvecSuivi = $suiviCreances->pluck($this->foreignKeyColumn('suivi_creances', 'facture_id'))->toArray();
            // Commenté pour afficher toutes les créances calculées
            // if (!empty($factureIdsAvecSuivi)) {
            //     $query->whereNotIn('id', $factureIdsAvecSuivi);
            // }

            // Filtres
            if ($request->filled('code_facture')) {
                $query->where('code_facture', 'like', '%'.$request->code_facture.'%');
            }

            if ($request->filled('client_id')) {
                $query->where(
                    $this->foreignKeyColumn('factures', 'client_id'),
                    $this->foreignKeyValue('factures', 'client_id', 'clients', $request->client_id)
                );
            }

            if ($request->filled('client_nom')) {
                $query->whereHas('client', function ($q) use ($request) {
                    $q->where('nom', 'like', '%'.$request->client_nom.'%');
                });
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_echeance', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_echeance', '<=', $request->date_fin);
            }

            if ($request->filled('montant_min')) {
                $query->where('total_ttc', '>=', $request->montant_min);
            }

            if ($request->filled('montant_max')) {
                $query->where('total_ttc', '<=', $request->montant_max);
            }

            $factures = $query->get();

            // Log pour déboguer
            Log::info('Créances calculées - Factures chargées', [
                'count' => $factures->count(),
                'facture_ids' => $factures->pluck('id')->toArray(),
                'excluded_ids' => $factureIdsAvecSuivi ?? [],
            ]);

            // 3. Mapper les créances depuis suivi_creances (montants = créance manuelle, pas la FVD)
            // Ne garder que les FVD qui sont bien des documents créance (creance_manuelle, proforma ou ayant un suivi)
            $creancesSuivi = $suiviCreances->map(function ($suiviCreance) {
                $facture = $suiviCreance->facture;
                if (! $facture) {
                    return null;
                }
                if ($facture instanceof FactureVenteDirect && ! $facture->isDocumentCreance()) {
                    return null; // FVD "vente directe" ne doit pas apparaître en créance
                }

                // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
                $toleranceArrondi = 2.0;

                if ($suiviCreance->statut_suivi === 'solde') {
                    return null; // Créance soldée dans le suivi
                }

                // Utiliser les montants de la créance manuelle (suivi_creance), pas ceux de la FVD
                $montantInitial = (float) ($suiviCreance->montant_initial ?? 0);
                $montantRestant = max(0, (float) ($suiviCreance->montant_restant ?? 0));
                if ($montantRestant < $toleranceArrondi) {
                    return null; // Créance soldée (reste négligeable)
                }

                $totalPaye = $montantInitial > 0 ? max(0, $montantInitial - $montantRestant) : 0;
                $pourcentagePaye = $montantInitial > 0
                    ? round(($totalPaye / $montantInitial) * 100, 2)
                    : 0;

                $dateEcheance = $facture->date_echeance ? Carbon::parse($facture->date_echeance) : null;
                $aujourdhui = Carbon::now()->startOfDay();

                $joursRetard = 0;
                $joursRestants = 0;
                if ($dateEcheance) {
                    $joursRetard = max(0, $dateEcheance->diffInDays($aujourdhui, false));
                    $joursRestants = max(0, $aujourdhui->diffInDays($dateEcheance, false));
                }

                // Déterminer le statut (jours + suivi)
                $statut = 'en_cours';
                if ($suiviCreance->statut_suivi === 'en_retard' || $suiviCreance->statut_suivi === 'recouvrement') {
                    $statut = 'retard';
                } elseif ($joursRetard > 0) {
                    $statut = 'retard';
                } else {
                    $statut = 'a_venir';
                }

                return [
                    'id' => 'suivi_'.$suiviCreance->id,
                    'suivi_creance_id' => $suiviCreance->id,
                    'client_id' => $suiviCreance->client_id,
                    'client_nom' => $suiviCreance->client ? $suiviCreance->client->nom : ($facture->acheteur ?? 'Client inconnu'),
                    'client_code' => $suiviCreance->client ? $suiviCreance->client->code : '',
                    'numero_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture,
                    'date_echeance' => $facture->date_echeance,
                    'montant_ttc' => $montantInitial,
                    'montant_initial' => $montantInitial,
                    'montant_restant' => $montantRestant,
                    'acompte' => $suiviCreance->acompte_initial ?? 0,
                    'acompte_initial' => $suiviCreance->acompte_initial ?? 0,
                    'avance' => 0,
                    'total_paye' => $totalPaye,
                    'reste_a_payer' => $montantRestant,
                    'taux_remboursement' => $pourcentagePaye,
                    'pourcentage_paye' => $pourcentagePaye,
                    'dernier_versement' => 0,
                    'date_dernier_versement' => $suiviCreance->date_dernier_paiement,
                    'jours_retard' => $joursRetard,
                    'jours_restants' => $joursRestants,
                    'statut' => $statut,
                    'facture_id' => $facture->id,
                    'agence_nom' => $facture->agence ? ($facture->agence->libelle ?? $facture->agence->nom) : null,
                    'agence_libelle' => $facture->agence ? $facture->agence->libelle : null,
                    'source' => 'suivi_creances',
                    'type_creance' => $this->typeCreancePourDocument($facture),
                ];
            })->filter()->values();

            // 4. Calculer les créances automatiques depuis les factures (reste à payer via le modèle : total TTC − acompte − paiements − avoirs validés)
            $creancesFactures = $factures->map(function ($facture) {
                $totalTTC = $facture->total_ttc ?? 0;
                if ($totalTTC <= 0) {
                    return null; // Facture sans montant valide
                }

                $resteAPayer = $facture->reste_a_payer;

                // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
                $toleranceArrondi = 2.0;

                // Afficher uniquement les créances avec reste à payer > tolérance
                if ($resteAPayer <= 0 || $resteAPayer < $toleranceArrondi) {
                    return null; // Créance soldée (montant résiduel dû aux arrondis)
                }

                $totalPaye = $facture->total_paye;
                $dateEcheance = Carbon::parse($facture->date_echeance);
                $aujourdhui = Carbon::now()->startOfDay();
                $joursRetard = max(0, $dateEcheance->diffInDays($aujourdhui, false));
                $joursRestants = max(0, $aujourdhui->diffInDays($dateEcheance, false));

                // Déterminer le statut
                $statut = 'en_cours';
                if ($joursRetard > 0) {
                    $statut = 'retard';
                } else {
                    $statut = 'a_venir';
                }

                $tauxRemboursement = $totalTTC > 0 ? round(($totalPaye / $totalTTC) * 100, 2) : 0;

                return [
                    'id' => 'facture_'.$facture->id,
                    'facture_original_id' => $facture->id,
                    'client_id' => $facture->client_id,
                    'client_nom' => $facture->client ? $facture->client->nom : ($facture->acheteur ?? 'Client inconnu'),
                    'client_code' => $facture->client ? $facture->client->code : '',
                    'numero_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture,
                    'date_echeance' => $facture->date_echeance,
                    'montant_ttc' => $totalTTC,
                    'montant_initial' => $totalTTC, // Ajout pour compatibilité
                    'montant_restant' => $resteAPayer, // Ajout pour compatibilité
                    'acompte' => $facture->acompte ?? 0,
                    'acompte_initial' => $facture->acompte ?? 0, // Ajout pour compatibilité
                    'avance' => $facture->paiements ? $facture->paiements->sum('montant') : 0,
                    'total_paye' => $totalPaye,
                    'reste_a_payer' => $resteAPayer,
                    'taux_remboursement' => $tauxRemboursement,
                    'pourcentage_paye' => $tauxRemboursement, // Ajout pour compatibilité
                    'dernier_versement' => $facture->dernier_versement ?? 0,
                    'date_dernier_versement' => $facture->date_dernier_versement,
                    'jours_retard' => $joursRetard,
                    'jours_restants' => $joursRestants,
                    'statut' => $statut,
                    'facture_id' => $facture->id,
                    'agence_nom' => $facture->agence ? ($facture->agence->libelle ?? $facture->agence->nom) : null,
                    'agence_libelle' => $facture->agence ? $facture->agence->libelle : null,
                    'source' => 'factures', // Créances calculées depuis la table factures (factures converties)
                    'type_creance' => $this->typeCreancePourDocument($facture),
                ];
            })->filter()->values();

            // 5. Combiner les deux sources
            $creances = $creancesSuivi->concat($creancesFactures);

            // Appliquer le filtre par statut après le mapping
            if ($request->filled('statut')) {
                $creances = $creances->filter(function ($creance) use ($request) {
                    return $creance['statut'] === $request->statut;
                })->values();
            }

            // Filtrer par origine de la créance (manuelle, vente, location, ...)
            if ($request->filled('type_creance')) {
                $typeCreance = $request->string('type_creance')->toString();
                $creances = $creances->filter(function ($creance) use ($typeCreance) {
                    return ($creance['type_creance'] ?? null) === $typeCreance;
                })->values();
            }

            // Statistiques
            $statistiques = [
                'total_echeances' => $creances->sum('reste_a_payer'),
                'nombre_echeances' => $creances->count(),
                'a_venir_7j' => $creances->where('statut', 'a_venir')->sum('reste_a_payer'),
                'nombre_a_venir_7j' => $creances->where('statut', 'a_venir')->count(),
                'en_retard' => $creances->where('statut', 'retard')->sum('reste_a_payer'),
                'nombre_en_retard' => $creances->where('statut', 'retard')->count(),
                'recouvrement' => $creances->where('jours_retard', '>', 30)->sum('reste_a_payer'),
                'nombre_recouvrement' => $creances->where('jours_retard', '>', 30)->count(),
            ];

            return response()->json(array_merge(
                ['success' => true, 'statistiques' => $statistiques],
                $this->paginateCreancesCollection($creances, $request),
            ));

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des créances', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement des créances',
            ], 500);
        }
    }

    /**
     * Obtenir les échéances (similaire à getCreances mais format différent)
     */
    public function getEcheances(Request $request)
    {
        try {
            $query = Facture::with(['client', 'paiements', 'avoirsValides'])
                ->where('statut', 'validee')
                ->whereNotNull('date_echeance');

            // Filtres
            if ($request->filled('client_id')) {
                $query->where(
                    $this->foreignKeyColumn('factures', 'client_id'),
                    $this->foreignKeyValue('factures', 'client_id', 'clients', $request->client_id)
                );
            }

            if ($request->filled('statut')) {
                $aujourdhui = Carbon::now()->startOfDay();

                switch ($request->statut) {
                    case 'a_venir':
                        $query->where('date_echeance', '>=', $aujourdhui);
                        break;
                    case 'en_retard':
                        $query->where('date_echeance', '<', $aujourdhui);
                        break;
                }
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_echeance', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_echeance', '<=', $request->date_fin);
            }

            if ($request->filled('montant_min')) {
                $query->where('total_ttc', '>=', $request->montant_min);
            }

            $factures = $query->get();

            // Séparer en échéances à venir et en retard (reste à payer = total TTC − acompte − paiements − avoirs validés)
            $echeancesAVenir = [];
            $echeancesEnRetard = [];
            $aujourdhui = Carbon::now()->startOfDay();

            foreach ($factures as $facture) {
                $resteAPayer = $facture->reste_a_payer;

                if ($resteAPayer <= 0) {
                    continue; // Créance soldée
                }

                $dateEcheance = Carbon::parse($facture->date_echeance)->startOfDay();
                $joursRetard = $dateEcheance->isPast() ? $dateEcheance->diffInDays($aujourdhui) : 0;
                $joursRestants = $dateEcheance->isFuture() ? $aujourdhui->diffInDays($dateEcheance) : 0;

                $echeance = [
                    'id' => $facture->id,
                    'client_nom' => $facture->client ? $facture->client->nom : ($facture->acheteur ?? 'Client inconnu'),
                    'client_code' => $facture->client ? $facture->client->code : '',
                    'numero_facture' => $facture->code_facture,
                    'date_echeance' => $facture->date_echeance,
                    'montant' => $resteAPayer,
                    'jours_retard' => $joursRetard,
                    'jours_restants' => $joursRestants,
                ];

                if ($dateEcheance->isPast()) {
                    $echeancesEnRetard[] = $echeance;
                } else {
                    $echeancesAVenir[] = $echeance;
                }
            }

            return response()->json([
                'success' => true,
                'echeances_a_venir' => $echeancesAVenir,
                'echeances_en_retard' => $echeancesEnRetard,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des échéances', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement des échéances',
            ], 500);
        }
    }

    /**
     * Enregistrer un paiement pour une facture
     */
    public function enregistrerPaiement(Request $request)
    {
        try {
            // type_creance obligatoire pour éviter d'attacher le paiement à la mauvaise facture (même id = SuiviCreance vs Facture vs FVD)
            $validated = $request->validate([
                'facture_id' => ['nullable', 'integer', 'min:1', 'required_without:facture_uuid'],
                'facture_uuid' => ['nullable', 'string', 'required_without:facture_id'],
                'type_creance' => ['required', 'string', 'in:suivi_creance,facture_vente_direct,facture'],
                'code_facture' => ['nullable', 'string', 'max:100'],
                'montant' => 'required|numeric|min:0.01',
                'mode_paiement_id' => ['nullable', 'exists:mode_paiements,id', 'required_without:mode_paiement_uuid'],
                'mode_paiement_uuid' => ['nullable', 'string', 'exists:mode_paiements,uuid', 'required_without:mode_paiement_id'],
                'date_paiement' => 'required|date|before_or_equal:today',
                'reference' => 'nullable|string|max:255',
                'observations' => 'nullable|string|max:1000',
                'numero_cheque' => 'nullable|string|max:50',
                'banque_emetteur' => 'nullable|string|max:100',
                'caisse_id' => ['nullable', 'exists:caisses,id', 'required_without:caisse_uuid'],
                'caisse_uuid' => ['nullable', 'string', 'exists:caisses,uuid', 'required_without:caisse_id'],
            ]);

            DB::beginTransaction();

            $suiviCreance = null;
            $facture = null;
            $typeCreance = $validated['type_creance'] ?? null;
            $identifiantFacture = $validated['facture_uuid'] ?? $validated['facture_id'] ?? null;

            $classModele = match ($typeCreance) {
                'suivi_creance' => SuiviCreance::class,
                'facture_vente_direct' => FactureVenteDirect::class,
                'facture' => Facture::class,
                default => null,
            };

            if ($classModele === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le type de créance (type_creance) est obligatoire. Valeurs acceptées : suivi_creance, facture_vente_direct, facture.',
                ], 400);
            }

            // Distinguer explicitement les 3 types : créance manuelle (SuiviCreance), FVD (alertes), créance convertie (Facture)
            $entite = UuidForeignKeyResolver::findModel($classModele, $identifiantFacture);

            if ($typeCreance === 'suivi_creance') {
                if (! $entite) {
                    return response()->json(['success' => false, 'message' => 'Créance manuelle introuvable.'], 404);
                }
                $suiviCreance = $entite;
                $suiviCreance->load(['facture', 'client']);
                if (! $suiviCreance->facture) {
                    return response()->json(['success' => false, 'message' => 'La créance manuelle n\'a pas de facture associée.'], 400);
                }
                $facture = $suiviCreance->facture;
                $facture->load('paiements');
            } elseif ($typeCreance === 'facture_vente_direct') {
                if (! $entite) {
                    return response()->json(['success' => false, 'message' => 'Facture vente directe introuvable.'], 404);
                }
                $facture = $entite;
                $facture->load('paiements');
                $suiviCreance = SuiviCreance::with('client')
                    ->where(
                        $this->foreignKeyColumn('suivi_creances', 'facture_id'),
                        $this->foreignKeyValue('suivi_creances', 'facture_id', 'facture_vente_directs', $facture->id, true)
                    )
                    ->first();
            } elseif ($typeCreance === 'facture') {
                if (! $entite) {
                    return response()->json(['success' => false, 'message' => 'Facture (créance convertie) introuvable.'], 404);
                }
                $facture = $entite;
                $facture->load(['paiements', 'bordereauSource.client']);
            }

            // Validation optionnelle : si code_facture est fourni, il doit correspondre à la facture résolue
            $codeFactureSaisi = $validated['code_facture'] ?? null;
            if ($codeFactureSaisi !== null && $codeFactureSaisi !== '') {
                $codeFactureResolu = $facture->code_facture ?? null;
                if ($codeFactureResolu === null || trim((string) $codeFactureSaisi) !== trim((string) $codeFactureResolu)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La facture ne correspond pas au numéro saisi. Vérifiez que vous enregistrez le paiement sur la bonne créance.',
                    ], 400);
                }
            }

            // Vérifier que la caisse existe et est active
            $caisse = UuidForeignKeyResolver::findModel(
                Caisse::class,
                $validated['caisse_uuid'] ?? $validated['caisse_id'] ?? null
            );
            if (! $caisse) {
                return response()->json(['success' => false, 'message' => 'Caisse introuvable.'], 404);
            }
            $modePaiementId = UuidForeignKeyResolver::idForUuid(
                'mode_paiements',
                $validated['mode_paiement_uuid'] ?? null
            ) ?: ($validated['mode_paiement_id'] ?? null);
            if ($caisse->statut !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'La caisse sélectionnée n\'est pas active',
                ], 400);
            }

            // Calculer les montants (FactureVenteDirect n'a pas de colonne avance, utiliser la somme des paiements)
            $montantAvantPaiement = $facture instanceof FactureVenteDirect
                ? round(($facture->acompte ?? 0) + $facture->paiements()->sum('montant'), 2)
                : round(($facture->acompte ?? 0) + ($facture->avance ?? 0), 2);
            $resteAvantPaiement = round($facture->total_ttc - $montantAvantPaiement, 2);

            // Validation du montant (permettre un léger écart d'arrondi de 0.5 FCFA)
            $ecartMaximal = 0.5;
            if ($validated['montant'] > ($resteAvantPaiement + $ecartMaximal)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le montant dépasse le reste à payer ('.number_format($resteAvantPaiement, 2, ',', ' ').' FCFA)',
                ], 400);
            }

            // Si le montant dépasse légèrement à cause des arrondis, l'ajuster au reste exact
            if ($validated['montant'] > $resteAvantPaiement && $validated['montant'] <= ($resteAvantPaiement + $ecartMaximal)) {
                $validated['montant'] = round($resteAvantPaiement, 2);
            }

            $montantApresPaiement = round($montantAvantPaiement + $validated['montant'], 2);
            $resteApresPaiement = round($facture->total_ttc - $montantApresPaiement, 2);

            // Déterminer le type de paiement (considérer comme soldé si reste <= 0.5 FCFA à cause des arrondis)
            $typePaiement = 'paiement_partiel';
            if ($resteApresPaiement <= 0.5) {
                $typePaiement = 'paiement_final';
                // Ajuster le reste à 0 si c'est le paiement final
                $resteApresPaiement = 0;
            }

            // Créer le paiement : facture_vente_direct_id pour SuiviCreance (FactureVenteDirect), facture_id pour Facture (table factures)
            $paiementData = [
                'montant' => $validated['montant'],
                'mode_paiement_id' => $modePaiementId,
                'mode_paiement_uuid' => $validated['mode_paiement_uuid'] ?? UuidForeignKeyResolver::uuidForId('mode_paiements', $modePaiementId),
                'type_paiement' => $typePaiement,
                'montant_avant_paiement' => $montantAvantPaiement,
                'montant_apres_paiement' => $montantApresPaiement,
                'reste_a_payer_avant' => $resteAvantPaiement,
                'reste_a_payer_apres' => $resteApresPaiement,
                'numero_cheque' => $validated['numero_cheque'] ?? null,
                'banque_emetteur' => $validated['banque_emetteur'] ?? null,
                'date_paiement' => $validated['date_paiement'],
                'reference' => $validated['reference'] ?? null,
                'observations' => $validated['observations'] ?? null,
                'utilisateur_id' => Auth::id(),
                'date_validation' => now(),
            ];
            if ($facture instanceof FactureVenteDirect) {
                $paiementData['facture_vente_direct_id'] = $facture->id;
                $paiementData['facture_vente_direct_uuid'] = $facture->uuid ?? UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id);
                $paiementData['facture_id'] = null;
                $paiementData['facture_uuid'] = null;
            } else {
                $paiementData['facture_id'] = $facture->id;
                $paiementData['facture_uuid'] = $facture->uuid ?? UuidForeignKeyResolver::uuidForId('factures', $facture->id);
                $paiementData['facture_vente_direct_id'] = null;
                $paiementData['facture_vente_direct_uuid'] = null;
            }

            // Prévention doublon : même facture, même référence (si fournie), même montant, même date
            $queryDoublon = Paiement::where('montant', $validated['montant'])
                ->whereDate('date_paiement', Carbon::parse($validated['date_paiement'])->format('Y-m-d'));
            if ($facture instanceof FactureVenteDirect) {
                $queryDoublon->where(
                    $this->foreignKeyColumn('paiements', 'facture_vente_direct_id'),
                    $this->foreignKeyValue('paiements', 'facture_vente_direct_id', 'facture_vente_directs', $facture->id, true)
                );
            } else {
                $queryDoublon->where(
                    $this->foreignKeyColumn('paiements', 'facture_id'),
                    $this->foreignKeyValue('paiements', 'facture_id', 'factures', $facture->id, true)
                );
            }
            if (! empty(trim((string) ($validated['reference'] ?? '')))) {
                $queryDoublon->where('reference', trim($validated['reference']));
            } else {
                $queryDoublon->where(function ($q) {
                    $q->whereNull('reference')->orWhere('reference', '');
                });
            }
            if ($queryDoublon->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Un paiement identique a déjà été enregistré pour cette créance (même référence, montant et date).',
                ], 409);
            }

            $paiement = Paiement::create($paiementData);

            // Mettre à jour les champs de la facture (uniquement pour Facture / table factures qui a avance, dernier_versement)
            if ($facture instanceof Facture) {
                $totalPaiements = $facture->paiements()->sum('montant');
                $facture->update([
                    'avance' => $totalPaiements,
                    'dernier_versement' => $validated['montant'],
                    'date_dernier_versement' => Carbon::parse($validated['date_paiement']),
                ]);
            }

            // Mettre à jour le SuiviCreance (créance manuelle) s'il existe
            // Si on n'a pas déjà le SuiviCreance, le chercher
            if (! $suiviCreance) {
                $refTable = $facture instanceof FactureVenteDirect ? 'facture_vente_directs' : 'factures';
                $suiviCreance = SuiviCreance::where(
                    $this->foreignKeyColumn('suivi_creances', 'facture_id'),
                    $this->foreignKeyValue('suivi_creances', 'facture_id', $refTable, $facture->id, true)
                )->first();
            }

            if ($suiviCreance) {
                $totalPaiements = $facture->paiements()->sum('montant');
                // Calculer le nouveau reste à payer pour la créance manuelle
                $nouveauReste = $suiviCreance->montant_restant - $validated['montant'];

                // Tolérance pour les problèmes d'arrondi : considérer comme soldé si < 2 FCFA
                $toleranceArrondi = 2.0;
                if ($nouveauReste < 0 || $nouveauReste < $toleranceArrondi) {
                    $nouveauReste = 0; // Éviter les valeurs négatives et les montants résiduels dus aux arrondis
                }

                // Calculer le nouveau pourcentage payé
                $totalPaye = ($facture->acompte ?? 0) + $totalPaiements;
                $nouveauPourcentage = $facture->total_ttc > 0
                    ? round(($totalPaye / $facture->total_ttc) * 100, 2)
                    : 0;

                // Si le reste est à 0, mettre le pourcentage à 100%
                if ($nouveauReste == 0 && $facture->total_ttc > 0) {
                    $nouveauPourcentage = 100.00;
                }

                // Mettre à jour le suivi
                $suiviCreance->update([
                    'montant_restant' => $nouveauReste,
                    'pourcentage_paye' => $nouveauPourcentage,
                    'date_dernier_paiement' => Carbon::parse($validated['date_paiement']),
                ]);

                // Mettre à jour le statut (marquer comme soldé si reste <= 0 ou < tolérance)
                $suiviCreance->updateStatut();

                Log::info('SuiviCreance mis à jour après paiement', [
                    'suivi_creance_id' => $suiviCreance->id,
                    'facture_id' => $facture->id,
                    'montant_paye' => $validated['montant'],
                    'nouveau_reste' => $nouveauReste,
                    'nouveau_statut' => $suiviCreance->statut_suivi,
                ]);
            }

            // Note: Le statut reste 'validee' même si la facture est entièrement payée
            // Le reste à payer = 0 indique que la facture est soldée

            // Créer automatiquement une entrée en caisse
            $modePaiement = ModePaiement::find($modePaiementId);
            // Pour les factures converties (BL→Facture), priorité au client du bordereau source
            $nomClient = $suiviCreance
                ? ($suiviCreance->client->nom ?? $facture->client->nom ?? 'N/A')
                : (($facture instanceof Facture && $facture->bordereauSource && $facture->bordereauSource->client)
                    ? $facture->bordereauSource->client->nom
                    : ($facture->client->nom ?? $facture->acheteur ?? 'N/A'));
            $description = sprintf(
                'Encaissement créance - Facture %s - Client: %s - Mode: %s',
                $facture->code_facture ?? 'N/A',
                $nomClient,
                $modePaiement->libelle ?? 'N/A'
            );

            // Trouver un caissier pour le mouvement (utiliser le premier caissier actif de l'agence de la caisse)
            $caissier = \App\Models\Caissier::where(
                $this->foreignKeyColumn('caissiers', 'agence_id'),
                $this->foreignKeyValue('caissiers', 'agence_id', 'agences', $caisse->agence_id)
            )
                ->where('statut', 'actif')
                ->first();

            // Si aucun caissier n'est trouvé, utiliser le premier caissier actif disponible
            if (! $caissier) {
                $caissier = \App\Models\Caissier::where('statut', 'actif')->first();
            }

            // Si toujours aucun caissier, retourner une erreur
            if (! $caissier) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Aucun caissier actif trouvé pour enregistrer le mouvement de caisse',
                ], 400);
            }

            // Vérifier si la référence existe déjà dans les mouvements de caisse
            $reference = $paiement->reference ?? null;
            if ($reference) {
                // Si la référence existe déjà, générer une référence unique
                $referenceExists = MouvementCaisse::where('reference', $reference)->exists();
                if ($referenceExists) {
                    // Générer une référence unique en ajoutant un suffixe
                    $reference = $reference.'-'.strtoupper(substr(uniqid(), -6));
                }
            } else {
                // Si aucune référence n'est fournie, générer une référence automatique
                $reference = MouvementCaisse::genererReference();
            }

            // Récupérer le solde avant pour le log
            $soldeAvant = $caisse->solde_actuel;

            $mouvementCaisse = MouvementCaisse::create([
                'caisse_id' => $caisse->id,
                'caisse_uuid' => $caisse->uuid ?? UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
                'type_mouvement' => 'entree',
                'montant' => $validated['montant'],
                'description' => $description,
                'caissier_id' => $caissier->id,
                'date_operation' => Carbon::parse($validated['date_paiement']),
                'reference' => $reference,
                'statut' => 'valide',
                'motif' => 'Encaissement paiement de créance',
                'document' => $facture->code_facture ?? null,
            ]);

            // Le solde de la caisse est mis à jour automatiquement par le modèle MouvementCaisse
            // via l'event 'created' dans le boot() du modèle

            // Recharger la caisse pour avoir le solde mis à jour
            $caisse->refresh();
            $soldeApres = $caisse->solde_actuel;

            DB::commit();

            Log::info('Paiement enregistré pour facture', [
                'facture_id' => $facture->id,
                'paiement_id' => $paiement->id,
                'montant' => $validated['montant'],
                'caisse_id' => $caisse->id,
                'caisse_uuid' => $caisse->uuid ?? UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
                'caisse_nom' => $caisse->nom,
                'mouvement_caisse_id' => $mouvementCaisse->id,
                'solde_avant' => $soldeAvant,
                'solde_apres' => $soldeApres,
                'type_mouvement' => 'entree',
                'is_creance_manuelle' => $suiviCreance ? true : false,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Paiement enregistré avec succès',
                'paiement' => $paiement,
                'facture' => $facture->fresh(),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'enregistrement du paiement', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement du paiement',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir l'historique des paiements d'une facture
     */
    public function historiquePaiements($id)
    {
        try {
            $facture = Facture::with(['paiements.modePaiement', 'paiements.utilisateur'])
                ->findOrFail($id);

            $historique = [];
            $totalPaye = $facture->acompte ?? 0;

            // Ajouter l'acompte initial s'il existe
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

            // Ajouter tous les paiements (qui sont stockés dans avance)
            foreach ($facture->paiements()->orderBy('date_paiement')->get() as $paiement) {
                $totalPaye += $paiement->montant;
                $historique[] = [
                    'id' => $paiement->id,
                    'date' => $paiement->date_paiement,
                    'date_paiement' => $paiement->date_paiement,
                    'type' => $paiement->type_paiement,
                    'montant' => $paiement->montant,
                    'mode_paiement' => $paiement->modePaiement->libelle ?? 'N/A',
                    'reference' => $paiement->reference,
                    'total_paye' => $totalPaye,
                    'reste_apres' => $facture->total_ttc - $totalPaye,
                    'utilisateur' => $paiement->utilisateur->name ?? 'N/A',
                    'description' => $paiement->observations ?? 'Paiement',
                ];
            }

            $historique = $this->mergeEncaissementsCaisseHistorique($facture->code_facture ?? '', $historique, (float) ($facture->total_ttc ?? 0), $facture->id);

            return response()->json([
                'success' => true,
                'facture' => $facture,
                'historique' => $historique,
                'statistiques' => [
                    'montant_initial' => $facture->total_ttc,
                    'total_paye' => $totalPaye,
                    'reste_a_payer' => $facture->reste_a_payer,
                    'pourcentage_paye' => ($totalPaye / $facture->total_ttc) * 100,
                    'nombre_paiements' => count($historique),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement de l\'historique', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement de l\'historique',
            ], 500);
        }
    }

    /**
     * Fusionne les encaissements caisse (sans Paiement associé) dans l'historique pour l'API détail créance.
     *
     * @param  int|null  $factureId  ID de la facture (table factures) pour requête directe ; si fourni, prioritaire sur code_facture.
     */
    private function mergeEncaissementsCaisseHistorique(string $codeFacture, array $historique, float $totalTtc, ?int $factureId = null): array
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
        if ($factureId !== null) {
            $refsPaiementsFacture = Paiement::where(
                $this->foreignKeyColumn('paiements', 'facture_id'),
                $this->foreignKeyValue('paiements', 'facture_id', 'factures', $factureId, true)
            )->pluck('reference');
        } else {
            $refsPaiementsFacture = $codeFacture !== ''
                ? Paiement::where(function ($q) use ($codeFacture) {
                    $q->whereHas('factureVenteDirect', fn ($q2) => $q2->where('code_facture', $codeFacture))
                        ->orWhereHas('facture', fn ($q2) => $q2->where('code_facture', $codeFacture));
                })->pluck('reference')
                : collect();
        }
        $cumulPaye = 0;
        if (! empty($historique)) {
            $sorted = collect($historique)->sortBy(function ($h) {
                $d = $h['date'] ?? $h['date_paiement'] ?? null;

                return $d ? (Carbon::parse($d)->timestamp ?? 0) : 0;
            });
            $cumulPaye = (float) ($sorted->last()['total_paye'] ?? 0);
        }
        foreach ($mouvements as $m) {
            if (Paiement::where('reference', 'MC-'.($m->reference ?? $m->id))->exists()) {
                continue;
            }
            if ($refsPaiementsFacture->isNotEmpty()) {
                $mRef = (string) ($m->reference ?? '');
                $paiementLie = $refsPaiementsFacture->contains($mRef)
                    || $refsPaiementsFacture->contains(fn ($pRef) => $pRef !== '' && str_starts_with($mRef, $pRef.'-'));
                if ($paiementLie) {
                    continue;
                }
            }
            $montant = (float) $m->montant;
            $dateOp = $m->date_operation ? Carbon::parse($m->date_operation) : null;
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

            return $d ? (Carbon::parse($d)->timestamp ?? 0) : 0;
        })->values()->all();
    }

    /**
     * Fusionne les encaissements caisse dans l'historique pour le PDF détail créance.
     *
     * @param  int|null  $factureId  ID de la facture (table factures) pour requête directe ; si fourni, prioritaire sur code_facture.
     */
    private function mergeEncaissementsCaisseHistoriquePdf(string $codeFacture, array $historique, ?int $factureId = null): array
    {
        if ($codeFacture === '') {
            return $historique;
        }
        $mouvements = MouvementCaisse::where('document', $codeFacture)
            ->whereIn('type_mouvement', ['encaissement', 'entree'])
            ->where('statut', 'valide')
            ->orderBy('date_operation')
            ->get();
        if ($factureId !== null) {
            $refsPaiementsFacture = Paiement::where(
                $this->foreignKeyColumn('paiements', 'facture_id'),
                $this->foreignKeyValue('paiements', 'facture_id', 'factures', $factureId, true)
            )->pluck('reference');
        } else {
            $refsPaiementsFacture = $codeFacture !== ''
                ? Paiement::where(function ($q) use ($codeFacture) {
                    $q->whereHas('factureVenteDirect', fn ($q2) => $q2->where('code_facture', $codeFacture))
                        ->orWhereHas('facture', fn ($q2) => $q2->where('code_facture', $codeFacture));
                })->pluck('reference')
                : collect();
        }
        foreach ($mouvements as $m) {
            if (Paiement::where('reference', 'MC-'.($m->reference ?? $m->id))->exists()) {
                continue;
            }
            if ($refsPaiementsFacture->isNotEmpty()) {
                $mRef = (string) ($m->reference ?? '');
                $paiementLie = $refsPaiementsFacture->contains($mRef)
                    || $refsPaiementsFacture->contains(fn ($pRef) => $pRef !== '' && str_starts_with($mRef, $pRef.'-'));
                if ($paiementLie) {
                    continue;
                }
            }
            $dateOp = $m->date_operation ? Carbon::parse($m->date_operation) : null;
            $historique[] = [
                'date' => $dateOp,
                'type' => 'encaissement_caisse',
                'montant' => (float) $m->montant,
                'mode_paiement' => 'Caisse',
                'reste_apres' => 0,
                'reference' => $m->reference ?? ('MV-'.$m->id),
            ];
        }

        return collect($historique)->sortBy(function ($h) {
            $d = $h['date'] ?? null;
            if ($d instanceof \DateTimeInterface) {
                return $d->getTimestamp();
            }

            return $d ? (Carbon::parse($d)->timestamp ?? 0) : 0;
        })->values()->all();
    }

    /**
     * Obtenir la liste de tous les paiements avec filtres
     */
    public function getPaiements(Request $request)
    {
        try {
            $query = Paiement::with([
                'facture.client',
                'facture.bordereauSource.client',
                'factureVenteDirect.client',
                'suiviCreance.client',
                'modePaiement',
                'utilisateur',
            ]);

            // Filtres
            if ($request->filled('client_nom')) {
                $needle = $request->client_nom;
                $query->where(function ($q) use ($needle) {
                    // Paiements liés à la table factures (converties)
                    $q->whereHas('facture.client', function ($qq) use ($needle) {
                        $qq->where('nom', 'like', '%'.$needle.'%');
                    })->orWhereHas('facture', function ($qq) use ($needle) {
                        $qq->where('acheteur', 'like', '%'.$needle.'%');
                    })
                    // Paiements liés à FactureVenteDirect (créances manuelles / ancienne table)
                        ->orWhereHas('factureVenteDirect.client', function ($qq) use ($needle) {
                            $qq->where('nom', 'like', '%'.$needle.'%');
                        })->orWhereHas('factureVenteDirect', function ($qq) use ($needle) {
                            $qq->where('acheteur', 'like', '%'.$needle.'%');
                        })
                    // Paiements liés à une créance manuelle (SuiviCreance)
                        ->orWhereHas('suiviCreance.client', function ($qq) use ($needle) {
                            $qq->where('nom', 'like', '%'.$needle.'%');
                        });
                });
            }

            if ($request->filled('reference')) {
                $query->where('reference', 'like', '%'.$request->reference.'%');
            }

            if ($request->filled('mode_paiement_id')) {
                $query->where(
                    $this->foreignKeyColumn('paiements', 'mode_paiement_id'),
                    $this->foreignKeyValue('paiements', 'mode_paiement_id', 'mode_paiements', $request->mode_paiement_id)
                );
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

            if ($request->filled('montant_max')) {
                $query->where('montant', '<=', $request->montant_max);
            }

            // Filtrer par agence via la facture (filtre automatique selon le rôle)
            $user = Auth::user();
            if ($user && ! $user->canViewAllAgencies()) {
                // Utilisateur simple : filtrer par son agence
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $query->where(function ($q) use ($agenceId) {
                        $q->whereHas('facture', function ($qq) use ($agenceId) {
                            $qq->where(
                                $this->foreignKeyColumn('factures', 'agence_id'),
                                $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                            );
                        })->orWhereHas('factureVenteDirect', function ($qq) use ($agenceId) {
                            $qq->where(
                                $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                            );
                        });
                    });
                } else {
                    // Si l'utilisateur n'a pas d'agence, ne rien retourner
                    $query->whereRaw('1 = 0');
                }
            } elseif ($request->filled('agence_id')) {
                // Super admin/superviseur : permettre un filtre manuel par agence
                $validAgencyIds = Agence::getValidAgencyIds();
                $agenceId = $this->resolveAgenceId($request->agence_id);
                if (in_array($agenceId, $validAgencyIds)) {
                    $query->where(function ($q) use ($agenceId) {
                        $q->whereHas('facture', function ($qq) use ($agenceId) {
                            $qq->where(
                                $this->foreignKeyColumn('factures', 'agence_id'),
                                $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                            );
                        })->orWhereHas('factureVenteDirect', function ($qq) use ($agenceId) {
                            $qq->where(
                                $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                            );
                        });
                    });
                }
            }

            $paiements = $query->orderBy('date_paiement', 'desc')->get();

            // Formater les données
            $paiementsFormates = $paiements->map(function ($paiement) {
                $facture = $paiement->facture;
                $factureVd = $paiement->factureVenteDirect;
                $suiviCreance = $paiement->suiviCreance;

                $factureCode = $facture?->code_facture
                    ?? $factureVd?->code_facture
                    ?? ($suiviCreance ? ('CR-'.$suiviCreance->id) : 'N/A');

                // Pour les factures issues d'un bordereau, priorité au client du bordereau source
                $clientNom = ($facture && $facture->bordereauSource && $facture->bordereauSource->client)
                    ? $facture->bordereauSource->client->nom
                    : ($facture?->client?->nom
                        ?? $facture?->acheteur
                        ?? $factureVd?->client?->nom
                        ?? $factureVd?->acheteur
                        ?? $suiviCreance?->client?->nom
                        ?? 'N/A');

                return [
                    'id' => $paiement->id,
                    'numero' => 'PAI-'.str_pad($paiement->id, 6, '0', STR_PAD_LEFT),
                    'facture_code' => $factureCode,
                    'client_nom' => $clientNom,
                    'date_paiement' => $paiement->date_paiement,
                    'montant' => $paiement->montant,
                    'mode_paiement' => $paiement->modePaiement->libelle ?? 'N/A',
                    'mode_paiement_id' => $paiement->mode_paiement_id,
                    'reference' => $paiement->reference,
                    'type_paiement' => $paiement->type_paiement,
                    'observations' => $paiement->observations,
                    'utilisateur' => $paiement->utilisateur->name ?? 'N/A',
                    'numero_cheque' => $paiement->numero_cheque,
                    'banque_emetteur' => $paiement->banque_emetteur,
                ];
            });

            // Statistiques avec paiements par mode
            $paiementsParMode = $paiements->groupBy('mode_paiement_id')->map(function ($groupe) {
                $mode = $groupe->first()->modePaiement;

                return [
                    'mode_paiement' => $mode ? $mode->libelle : 'N/A',
                    'montant_total' => $groupe->sum('montant'),
                    'nombre' => $groupe->count(),
                ];
            })->values();

            $statistiques = [
                'total_paiements' => $paiements->count(),
                'nombre_paiements' => $paiements->count(),
                'montantTotal' => $paiements->sum('montant'),
                'montant_total' => $paiements->sum('montant'),
                'modes_utilises' => $paiements->pluck('mode_paiement_id')->unique()->count(),
                'par_mode' => $paiementsParMode,
            ];

            return response()->json([
                'success' => true,
                'data' => $paiementsFormates,
                'statistiques' => $statistiques,
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des paiements', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement des paiements',
            ], 500);
        }
    }

    /**
     * Obtenir la liste des créances en recouvrement
     */
    public function getCreancesRecouvrement(Request $request)
    {
        try {
            $joursRetardMin = $request->get('jours_retard_min', 1); // Par défaut 1 jour (dès que la date d'échéance est passée)

            $query = Facture::with(['client', 'paiements'])
                ->where('statut', 'validee')
                ->whereNotNull('date_echeance')
                ->filterByAgency(); // Filtre automatique par agence selon le rôle

            // Exclure les agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn(
                    $this->foreignKeyColumn('factures', 'agence_id'),
                    $this->foreignKeyValues('factures', 'agence_id', 'agences', $validAgencyIds)
                );
            } else {
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            $user = Auth::user();
            if ($user && $user->canViewAllAgencies() && $request->filled('agence_id')) {
                $agenceId = $this->resolveAgenceId($request->agence_id);
                if (in_array($agenceId, $validAgencyIds)) {
                    $query->where(
                        $this->foreignKeyColumn('factures', 'agence_id'),
                        $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                    );
                }
            }

            // Filtres
            if ($request->filled('client_id')) {
                $query->where(
                    $this->foreignKeyColumn('factures', 'client_id'),
                    $this->foreignKeyValue('factures', 'client_id', 'clients', $request->client_id)
                );
            }

            $query->with(['avoirsValides']);
            $factures = $query->get();

            // Filtrer les créances en recouvrement (en retard + pas soldées)
            $creancesRecouvrement = $factures->filter(function ($facture) use ($request, $joursRetardMin) {
                $resteAPayer = $facture->reste_a_payer;

                if ($resteAPayer <= 0) {
                    return false;
                }

                $dateEcheance = new \DateTime($facture->date_echeance);
                $dateAujourdhui = new \DateTime;
                $diffDays = $dateAujourdhui->diff($dateEcheance)->days;
                $joursRetard = $dateAujourdhui > $dateEcheance ? $diffDays : 0;

                if ($joursRetard < $joursRetardMin) {
                    return false;
                }

                if ($request->filled('montant_min') && $resteAPayer < $request->montant_min) {
                    return false;
                }

                if ($request->filled('montant_max') && $resteAPayer > $request->montant_max) {
                    return false;
                }

                return true;
            })->map(function ($facture) {
                $resteAPayer = $facture->reste_a_payer;

                // Calculer les jours de retard
                $dateEcheance = new \DateTime($facture->date_echeance);
                $dateAujourdhui = new \DateTime;
                $diffDays = $dateAujourdhui->diff($dateEcheance)->days;
                $joursRetard = $dateAujourdhui > $dateEcheance ? $diffDays : 0;

                // Déterminer le niveau de gravité et l'action recommandée
                $niveauGravite = 'normal';
                $actionRecommandee = '1ère relance';
                $statut_recouvrement = 'en_attente_relance_1';

                if ($joursRetard >= 60) {
                    $niveauGravite = 'contentieux';
                    $actionRecommandee = 'CONTENTIEUX - Action juridique';
                    $statut_recouvrement = 'contentieux';
                } elseif ($joursRetard >= 30) {
                    $niveauGravite = 'critique';
                    $actionRecommandee = '2ème relance urgente';
                    $statut_recouvrement = 'en_attente_relance_2';
                } elseif ($joursRetard >= 1) {
                    $niveauGravite = 'normal';
                    $actionRecommandee = '1ère relance';
                    $statut_recouvrement = 'en_attente_relance_1';
                }

                return [
                    'id' => $facture->id,
                    'client_id' => $facture->client_id,
                    'client_nom' => $facture->client->nom ?? $facture->acheteur ?? 'N/A',
                    'client_code' => $facture->client->code ?? 'N/A',
                    'numero_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture,
                    'date_echeance' => $facture->date_echeance,
                    'montant_initial' => $facture->total_ttc,
                    'montant_du' => $resteAPayer,
                    'jours_retard' => $joursRetard,
                    'niveau_gravite' => $niveauGravite,
                    'action_recommandee' => $actionRecommandee,
                    'statut_recouvrement' => $statut_recouvrement,
                    'nombre_relances' => 0, // À implémenter avec une table relances
                    'date_derniere_relance' => null,
                ];
            })->values();

            // Statistiques
            $statistiques = [
                'total_recouvrement' => $creancesRecouvrement->count(),
                'montant_total' => $creancesRecouvrement->sum('montant_du'),
                'total_relances' => $creancesRecouvrement->sum('nombre_relances'),
                'retard_moyen' => $creancesRecouvrement->count() > 0
                    ? round($creancesRecouvrement->avg('jours_retard'))
                    : 0,
            ];

            return response()->json(array_merge(
                ['success' => true, 'statistiques' => $statistiques],
                $this->paginateCreancesCollection($creancesRecouvrement, $request),
            ));

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des créances en recouvrement', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement des créances en recouvrement',
            ], 500);
        }
    }

    /**
     * Obtenir la liste des créances soldées
     */
    public function getCreancesSoldees(Request $request)
    {
        try {
            // 1. Récupérer les créances manuelles soldées (SuiviCreance)
            $suiviCreancesQuery = SuiviCreance::with(['facture', 'client'])
                ->where('statut_suivi', 'solde')
                ->where('montant_restant', '<=', 0);

            // Appliquer le filtre par agence pour les créances manuelles
            $user = Auth::user();
            if ($user && ! $user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $suiviCreancesQuery->whereHas('facture', function ($q) use ($agenceId) {
                        $q->where(
                            $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                            $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                        );
                    });
                } else {
                    $suiviCreancesQuery->whereRaw('1 = 0');
                }
            } else {
                $validAgencyIds = Agence::getValidAgencyIds();
                if (! empty($validAgencyIds)) {
                    $suiviCreancesQuery->whereHas('facture', function ($q) use ($validAgencyIds) {
                        $q->whereIn(
                            $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                            $this->foreignKeyValues('facture_vente_directs', 'agence_id', 'agences', $validAgencyIds)
                        );
                    });
                } else {
                    $suiviCreancesQuery->whereRaw('1 = 0');
                }
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            if ($user && $user->canViewAllAgencies() && $request->filled('agence_id')) {
                $validAgencyIds = Agence::getValidAgencyIds();
                $agenceId = $this->resolveAgenceId($request->agence_id);
                if (in_array($agenceId, $validAgencyIds)) {
                    $suiviCreancesQuery->whereHas('facture', function ($q) use ($agenceId) {
                        $q->where(
                            $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                            $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                        );
                    });
                }
            }

            // Filtres pour les créances manuelles
            if ($request->filled('client_id')) {
                $suiviCreancesQuery->where(
                    $this->foreignKeyColumn('suivi_creances', 'client_id'),
                    $this->foreignKeyValue('suivi_creances', 'client_id', 'clients', $request->client_id, true)
                );
            }

            $suiviCreances = $suiviCreancesQuery->get();

            // 2. Récupérer les créances calculées soldées (Facture)
            $query = Facture::with(['client', 'paiements', 'avoirsValides'])
                ->where('statut', 'validee')
                ->whereNotNull('date_echeance')
                ->filterByAgency(); // Filtre automatique par agence selon le rôle

            // Exclure les agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn(
                    $this->foreignKeyColumn('factures', 'agence_id'),
                    $this->foreignKeyValues('factures', 'agence_id', 'agences', $validAgencyIds)
                );
            } else {
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            if ($user && $user->canViewAllAgencies() && $request->filled('agence_id')) {
                $agenceId = $this->resolveAgenceId($request->agence_id);
                if (in_array($agenceId, $validAgencyIds)) {
                    $query->where(
                        $this->foreignKeyColumn('factures', 'agence_id'),
                        $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                    );
                }
            }

            // Filtres
            if ($request->filled('client_id')) {
                $query->where(
                    $this->foreignKeyColumn('factures', 'client_id'),
                    $this->foreignKeyValue('factures', 'client_id', 'clients', $request->client_id)
                );
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_facture', '>=', $request->date_debut);
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_facture', '<=', $request->date_fin);
            }

            $factures = $query->get();

            // 3. Mapper les créances manuelles soldées
            $creancesManuellesSoldees = $suiviCreances->map(function ($suiviCreance) {
                $facture = $suiviCreance->facture;
                if (! $facture) {
                    return null;
                }

                // Trouver la date du dernier paiement
                $dateSolde = $suiviCreance->date_dernier_paiement ?? $facture->updated_at;
                if (! $dateSolde) {
                    $dateSolde = $facture->updated_at;
                }

                // Calculer le délai de règlement
                try {
                    $dateEcheance = \Carbon\Carbon::parse($facture->date_echeance);
                    $dateSoldeObj = \Carbon\Carbon::parse($dateSolde);
                    $delaiReglement = $dateSoldeObj->diffInDays($dateEcheance);

                    if ($dateSoldeObj > $dateEcheance) {
                        $delaiReglement = $delaiReglement; // En retard (positif)
                    } else {
                        $delaiReglement = -$delaiReglement; // En avance (négatif)
                    }
                } catch (\Exception $e) {
                    $delaiReglement = 0;
                }

                // Compter le nombre de paiements pour cette créance
                $nombrePaiements = $facture->paiements ? $facture->paiements->count() : 0;

                return [
                    'id' => $suiviCreance->id,
                    'facture_id' => $facture->id, // ID facture vente direct pour détail /api/factures-vente-direct/{id}
                    'client_id' => $suiviCreance->client_id,
                    'client_nom' => $suiviCreance->client ? $suiviCreance->client->nom : ($facture->acheteur ?? 'N/A'),
                    'client_code' => $suiviCreance->client ? $suiviCreance->client->code : 'N/A',
                    'numero_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture ? \Carbon\Carbon::parse($facture->date_facture)->format('Y-m-d') : null,
                    'date_echeance' => $facture->date_echeance ? \Carbon\Carbon::parse($facture->date_echeance)->format('Y-m-d') : null,
                    'montant_initial' => $suiviCreance->montant_initial,
                    'acompte_initial' => $suiviCreance->acompte_initial ?? 0,
                    'montant_restant' => $suiviCreance->montant_restant ?? 0,
                    'pourcentage_paye' => $suiviCreance->pourcentage_paye ?? 0,
                    'date_solde' => $dateSolde instanceof \Carbon\Carbon ? $dateSolde->format('Y-m-d') : (\Carbon\Carbon::parse($dateSolde)->format('Y-m-d')),
                    'delai_reglement' => $delaiReglement,
                    'nombre_paiements' => $nombrePaiements,
                    'source' => 'suivi_creances', // Indicateur pour savoir d'où vient la créance
                ];
            })->filter()->values();

            // 4. Filtrer uniquement les factures soldées (reste à payer = 0, incluant avoirs validés)
            $creancesCalculeesSoldees = $factures->filter(function ($facture) use ($request) {
                if ($facture->reste_a_payer > 0) {
                    return false;
                }

                if ($request->filled('montant_min') && $facture->total_ttc < $request->montant_min) {
                    return false;
                }

                if ($request->filled('montant_max') && $facture->total_ttc > $request->montant_max) {
                    return false;
                }

                return true;
            })->map(function ($facture) {
                $totalPaye = $facture->total_paye;

                // Trouver la date du dernier paiement
                $dateSolde = $facture->updated_at;
                try {
                    // Essayer d'utiliser la relation paiements si elle existe
                    if (method_exists($facture, 'paiements')) {
                        $dernierPaiement = $facture->paiements()->orderBy('date_paiement', 'desc')->first();
                        if ($dernierPaiement) {
                            $dateSolde = $dernierPaiement->date_paiement;
                        }
                    }
                } catch (\Exception $e) {
                    // Si la relation n'existe pas, utiliser updated_at
                    $dateSolde = $facture->updated_at;
                }

                // Calculer le délai de règlement (jours entre date échéance et date soldé)
                try {
                    $dateEcheance = \Carbon\Carbon::parse($facture->date_echeance);
                    $dateSoldeObj = \Carbon\Carbon::parse($dateSolde);
                    $delaiReglement = $dateSoldeObj->diffInDays($dateEcheance);

                    // Ajouter un signe si en avance (négatif) ou en retard (positif)
                    if ($dateSoldeObj > $dateEcheance) {
                        $delaiReglement = $delaiReglement; // En retard (positif)
                    } else {
                        $delaiReglement = -$delaiReglement; // En avance (négatif)
                    }
                } catch (\Exception $e) {
                    $delaiReglement = 0;
                }

                return [
                    'id' => $facture->id,
                    'facture_id' => $facture->id, // ID table factures pour détail /api/factures/{id}
                    'client_id' => $facture->client_id,
                    'client_nom' => $facture->client->nom ?? $facture->acheteur ?? 'N/A',
                    'client_code' => $facture->client->code ?? 'N/A',
                    'numero_facture' => $facture->code_facture,
                    'date_facture' => $facture->date_facture ? \Carbon\Carbon::parse($facture->date_facture)->format('Y-m-d') : null,
                    'date_echeance' => $facture->date_echeance ? \Carbon\Carbon::parse($facture->date_echeance)->format('Y-m-d') : null,
                    'montant_initial' => $facture->total_ttc,
                    'date_solde' => $dateSolde instanceof \Carbon\Carbon ? $dateSolde->format('Y-m-d') : (\Carbon\Carbon::parse($dateSolde)->format('Y-m-d')),
                    'delai_reglement' => $delaiReglement,
                    'nombre_paiements' => method_exists($facture, 'paiements') ? $facture->paiements()->count() : 0,
                    'source' => 'factures', // Créances calculées depuis la table factures (factures converties)
                ];
            })->filter(function ($creance) use ($request) {
                if ($request->filled('date_debut') && $creance['date_solde']) {
                    try {
                        $dateSolde = \Carbon\Carbon::parse($creance['date_solde']);
                        $dateDebut = \Carbon\Carbon::parse($request->date_debut);
                        if ($dateSolde->lt($dateDebut)) {
                            return false;
                        }
                    } catch (\Exception $e) {
                    }
                }

                if ($request->filled('date_fin') && $creance['date_solde']) {
                    try {
                        $dateSolde = \Carbon\Carbon::parse($creance['date_solde']);
                        $dateFin = \Carbon\Carbon::parse($request->date_fin);
                        if ($dateSolde->gt($dateFin)) {
                            return false;
                        }
                    } catch (\Exception $e) {
                    }
                }

                return true;
            })->values();

            // 5. Combiner les créances manuelles et calculées soldées
            $creancesSoldees = $creancesManuellesSoldees->concat($creancesCalculeesSoldees);

            $statistiques = [
                'total_creances_soldees' => $creancesSoldees->count(),
                'montant_total' => $creancesSoldees->sum('montant_initial'),
                'delai_moyen_reglement' => $creancesSoldees->count() > 0
                    ? round($creancesSoldees->avg('delai_reglement'))
                    : 0,
            ];

            return response()->json(array_merge(
                ['success' => true, 'statistiques' => $statistiques],
                $this->paginateCreancesCollection($creancesSoldees, $request),
            ));

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des créances soldées', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Erreur lors du chargement des créances soldées',
            ], 500);
        }
    }

    /**
     * Obtenir la liste des clients avec créances
     */
    public function getClientsAvecCreances(Request $request)
    {
        try {
            // Récupérer les IDs des clients depuis les factures ET depuis suivi_creances
            // 1. Clients depuis les factures validées
            $facturesQuery = Facture::where('statut', 'validee')
                ->whereNotNull('date_echeance')
                ->whereNotNull($this->foreignKeyColumn('factures', 'client_id'))
                ->filterByAgency(); // Filtre automatique par agence selon le rôle

            // Exclure les agences en construction
            $validAgencyIds = Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $facturesQuery->whereIn(
                    $this->foreignKeyColumn('factures', 'agence_id'),
                    $this->foreignKeyValues('factures', 'agence_id', 'agences', $validAgencyIds)
                );
            } else {
                $facturesQuery->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
            $user = Auth::user();
            if ($user && $user->canViewAllAgencies() && $request->filled('agence_id')) {
                $agenceId = $this->resolveAgenceId($request->agence_id);
                if (in_array($agenceId, $validAgencyIds)) {
                    $facturesQuery->where(
                        $this->foreignKeyColumn('factures', 'agence_id'),
                        $this->foreignKeyValue('factures', 'agence_id', 'agences', $agenceId)
                    );
                }
            }

            $clientsIdsFactures = $facturesQuery->distinct()->pluck($this->foreignKeyColumn('factures', 'client_id'));

            // 2. Clients depuis suivi_creances (créances manuelles)
            $suiviCreancesQuery = SuiviCreance::with(['facture', 'client'])
                ->where('montant_restant', '>', 0)
                ->where('statut_suivi', '!=', 'solde')
                ->whereNotNull($this->foreignKeyColumn('suivi_creances', 'client_id'));

            // Appliquer le filtre par agence pour les créances manuelles
            if ($user && ! $user->canViewAllAgencies()) {
                $agenceId = $user->getAgenceId();
                if ($agenceId) {
                    $suiviCreancesQuery->whereHas('facture', function ($q) use ($agenceId) {
                        $q->where(
                            $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                            $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                        );
                    });
                } else {
                    $suiviCreancesQuery->whereRaw('1 = 0');
                }
            } else {
                if (! empty($validAgencyIds)) {
                    $suiviCreancesQuery->whereHas('facture', function ($q) use ($validAgencyIds) {
                        $q->whereIn(
                            $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                            $this->foreignKeyValues('facture_vente_directs', 'agence_id', 'agences', $validAgencyIds)
                        );
                    });
                } else {
                    $suiviCreancesQuery->whereRaw('1 = 0');
                }
            }

            $clientsIdsSuivi = $suiviCreancesQuery->distinct()->pluck($this->foreignKeyColumn('suivi_creances', 'client_id'));

            // Combiner les deux listes de clients
            $clientsIds = $clientsIdsFactures->concat($clientsIdsSuivi)->unique();

            $query = Client::whereIn(
                UuidForeignKeyResolver::keyColumn('clients'),
                UuidForeignKeyResolver::keyValues('clients', $clientsIds)
            );

            // Filtres
            if ($request->filled('type_client')) {
                $query->where('type_client', $request->type_client);
            }

            if ($request->filled('delai_min')) {
                $query->where('delai_echeance', '>=', $request->delai_min);
            }

            if ($request->filled('delai_max')) {
                $query->where('delai_echeance', '<=', $request->delai_max);
            }

            $clients = $query->get()->map(function ($client) use ($request, $validAgencyIds, $user) {
                $echeancesActives = 0;
                $montantTotal = 0;

                // 1. Récupérer les créances calculées depuis les factures
                $facturesQuery = Facture::where(
                    $this->foreignKeyColumn('factures', 'client_id'),
                    $this->foreignKeyValue('factures', 'client_id', 'clients', $client->id, true)
                )
                    ->where('statut', 'validee')
                    ->whereNotNull('date_echeance')
                    ->filterByAgency(); // Filtre automatique par agence selon le rôle

                if (! empty($validAgencyIds)) {
                    $facturesQuery->whereIn(
                        $this->foreignKeyColumn('factures', 'agence_id'),
                        $this->foreignKeyValues('factures', 'agence_id', 'agences', $validAgencyIds)
                    );
                }

                $factures = $facturesQuery->with(['paiements', 'avoirsValides'])->get();

                foreach ($factures as $facture) {
                    $resteAPayer = $facture->reste_a_payer;
                    if ($resteAPayer > 0) {
                        $echeancesActives++;
                        $montantTotal += $resteAPayer;
                    }
                }

                // 2. Récupérer les créances manuelles depuis suivi_creances
                $suiviCreancesQuery = SuiviCreance::where(
                    $this->foreignKeyColumn('suivi_creances', 'client_id'),
                    $this->foreignKeyValue('suivi_creances', 'client_id', 'clients', $client->id, true)
                )
                    ->where('montant_restant', '>', 0)
                    ->where('statut_suivi', '!=', 'solde');

                // Appliquer le filtre par agence
                if ($user && ! $user->canViewAllAgencies()) {
                    $agenceId = $user->getAgenceId();
                    if ($agenceId) {
                        $suiviCreancesQuery->whereHas('facture', function ($q) use ($agenceId) {
                            $q->where(
                                $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                $this->foreignKeyValue('facture_vente_directs', 'agence_id', 'agences', $agenceId)
                            );
                        });
                    } else {
                        $suiviCreancesQuery->whereRaw('1 = 0');
                    }
                } else {
                    if (! empty($validAgencyIds)) {
                        $suiviCreancesQuery->whereHas('facture', function ($q) use ($validAgencyIds) {
                            $q->whereIn(
                                $this->foreignKeyColumn('facture_vente_directs', 'agence_id'),
                                $this->foreignKeyValues('facture_vente_directs', 'agence_id', 'agences', $validAgencyIds)
                            );
                        });
                    } else {
                        $suiviCreancesQuery->whereRaw('1 = 0');
                    }
                }

                $suiviCreances = $suiviCreancesQuery->get();

                foreach ($suiviCreances as $suiviCreance) {
                    $echeancesActives++;
                    $montantTotal += $suiviCreance->montant_restant;
                }

                // Filtre par montant total
                if ($request->filled('montant_min') && $montantTotal < $request->montant_min) {
                    return null;
                }

                return [
                    'id' => $client->id,
                    'nom' => $client->nom,
                    'code' => $client->code,
                    'type_client' => $client->type_client ?? 'Autre',
                    'delai_echeance' => $client->delai_echeance ?? 0,
                    'echeances_actives' => $echeancesActives,
                    'montant_total' => $montantTotal,
                ];
            })->filter()->values();

            return response()->json($clients);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des clients', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des clients'], 500);
        }
    }

    /**
     * Exporter les créances en CSV
     */
    public function exporterCreances(Request $request)
    {
        try {
            $format = $request->input('format', 'pdf'); // Par défaut PDF

            $response = $this->getCreances($request);
            $data = json_decode($response->getContent(), true);

            if (! $data['success']) {
                return response()->json(['error' => 'Erreur lors de l\'export'], 500);
            }

            // Export PDF
            if ($format === 'pdf') {
                $entreprise = \App\Models\ParametreSociete::first();
                $code_document = 'CRE-'.now()->format('YmdHis');

                // Calculer les statistiques
                $stats = [
                    'total_creances' => array_sum(array_column($data['data'], 'montant_ttc')),
                    'nombre_factures' => count($data['data']),
                    'a_venir_7j' => array_sum(array_map(function ($c) {
                        return ($c['statut'] === 'À venir' || $c['statut'] === 'à venir') ? $c['montant_ttc'] : 0;
                    }, $data['data'])),
                    'en_retard' => array_sum(array_map(function ($c) {
                        return $c['statut'] === 'En retard' ? $c['montant_ttc'] : 0;
                    }, $data['data'])),
                    'recouvrement' => array_sum(array_map(function ($c) {
                        return $c['statut'] === 'Recouvrement' ? $c['montant_ttc'] : 0;
                    }, $data['data'])),
                ];

                // Préparer les filtres pour l'affichage
                $filtres = [
                    'code_facture' => $request->input('code_facture'),
                    'client_nom' => $request->input('client_nom'),
                    'statut' => $request->input('statut'),
                    'date_debut' => $request->input('date_debut'),
                    'date_fin' => $request->input('date_fin'),
                ];

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.creances', [
                    'creances' => $data['data'],
                    'stats' => $stats,
                    'filtres' => $filtres,
                    'entreprise' => $entreprise,
                    'code_document' => $code_document,
                ]);

                $pdf->setPaper('a4', 'landscape');

                return $pdf->download('creances_'.$code_document.'.pdf');
            }

            // Export CSV (format par défaut si autre que PDF)
            $filename = 'creances_factures_'.date('Y-m-d_H-i-s').'.csv';

            $headers = [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ];

            $callback = function () use ($data) {
                $file = fopen('php://output', 'w');

                // BOM UTF-8
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

                // En-têtes CSV
                fputcsv($file, [
                    'Client',
                    'Code Client',
                    'Numéro Facture',
                    'Date Facture',
                    'Date Échéance',
                    'Montant TTC',
                    'Total Payé',
                    'Reste à Payer',
                    'Dernier Versement',
                    'Date Dernier Versement',
                    'Jours Retard',
                    'Jours Restants',
                    'Statut',
                ]);

                // Données
                foreach ($data['data'] as $creance) {
                    fputcsv($file, [
                        $creance['client_nom'],
                        $creance['client_code'],
                        $creance['numero_facture'],
                        $creance['date_facture'],
                        $creance['date_echeance'],
                        number_format($creance['montant_ttc'], 0, ',', ' '),
                        number_format($creance['total_paye'], 0, ',', ' '),
                        number_format($creance['reste_a_payer'], 0, ',', ' '),
                        number_format($creance['dernier_versement'] ?? 0, 0, ',', ' '),
                        $creance['date_dernier_versement'] ?? 'N/A',
                        $creance['jours_retard'],
                        $creance['jours_restants'],
                        $creance['statut'],
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des créances', [
                'erreur' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de l\'export'], 500);
        }
    }

    /**
     * Obtenir le commentaire d'impression d'une facture
     */
    public function getCommentaireImpression($id)
    {
        try {
            $facture = Facture::findOrFail($id);

            return response()->json([
                'commentaire_impression' => $facture->commentaire_impression,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du commentaire d\'impression', [
                'facture_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Facture non trouvée'], 404);
        }
    }

    /**
     * Mettre à jour le commentaire d'impression d'une facture
     */
    public function updateCommentaireImpression(Request $request, $id)
    {
        try {
            $facture = Facture::findOrFail($id);

            $facture->update([
                'commentaire_impression' => $request->input('commentaire_impression'),
            ]);

            return response()->json([
                'message' => 'Commentaire mis à jour avec succès',
                'commentaire_impression' => $facture->commentaire_impression,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du commentaire d\'impression', [
                'facture_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de la mise à jour'], 500);
        }
    }

    /**
     * Générer le PDF de la liste des créances
     */
    public function pdfListeCreances(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les créances avec filtres en utilisant la méthode existante
            $creancesResponse = $this->getCreances($request);
            $data = json_decode($creancesResponse->getContent(), true);

            $creances = collect($data['data'] ?? []);

            // Statistiques
            $statistiques = [
                'total_creances' => $creances->count(),
                'a_venir' => $creances->where('jours_retard', 0)->count(),
                'en_retard' => $creances->where('jours_retard', '>', 0)->count(),
                'montant_total' => $creances->sum('reste_a_payer'),
                'montant_en_retard' => $creances->where('jours_retard', '>', 0)->sum('reste_a_payer'),
            ];

            $note = $request->input('note');
            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-creances', [
                'creances' => $creances,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => $note,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_creances_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste créances', [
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
     * Exporter les créances soldées en PDF
     */
    public function pdfListeCreancesSoldees(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les créances soldées avec filtres
            $creancesResponse = $this->getCreancesSoldees($request);
            $data = json_decode($creancesResponse->getContent(), true);

            if (! $data['success']) {
                return response()->json(['error' => 'Erreur lors de la récupération des données'], 500);
            }

            $creances = collect($data['data'] ?? []);

            // Statistiques
            $statistiques = [
                'total_creances' => $creances->count(),
                'total_creances_soldees' => $creances->count(),
                'montant_total' => $creances->sum('montant_initial'),
                'delai_moyen_reglement' => $creances->count() > 0 ? round($creances->avg('delai_reglement')) : 0,
                'taux_recouvrement' => 100, // Par définition, toutes les créances soldées ont un taux de 100%
            ];

            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-creances-soldees', [
                'creances' => $creances,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_creances_soldees_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF créances soldées', [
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
     * Exporter les créances en recouvrement en PDF
     */
    public function pdfListeCreancesRecouvrement(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les créances en recouvrement avec filtres
            $creancesResponse = $this->getCreancesRecouvrement($request);
            $data = json_decode($creancesResponse->getContent(), true);

            if (! $data['success']) {
                return response()->json(['error' => 'Erreur lors de la récupération des données'], 500);
            }

            $creances = collect($data['data'] ?? []);

            // Formater les créances pour le template (ajouter les colonnes nécessaires)
            $creancesFormatees = $creances->map(function ($creance) {
                return [
                    'id' => $creance['id'],
                    'client_nom' => $creance['client_nom'],
                    'client_code' => $creance['client_code'],
                    'numero_facture' => $creance['numero_facture'],
                    'date_facture' => $creance['date_facture'],
                    'date_echeance' => $creance['date_echeance'],
                    'montant_ttc' => $creance['montant_initial'],
                    'reste_a_payer' => $creance['montant_du'],
                    'jours_retard' => $creance['jours_retard'],
                    'jours_restants' => 0,
                    'statut' => 'en_retard',
                ];
            });

            // Statistiques
            $montantTotalRetard = $creances->sum('montant_du');
            $statistiques = [
                'total_creances' => $creances->count(),
                'en_retard' => $creances->count(),
                'montant_en_retard' => $montantTotalRetard,
                'montant_total' => $montantTotalRetard, // Pour compatibilité avec le template
            ];

            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-creances', [
                'creances' => $creancesFormatees,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'note' => null,
                'entreprise' => $entreprise,
                'date_generation' => now(),
                'titre' => 'LISTE DES CRÉANCES EN RECOUVREMENT',
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_creances_recouvrement_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF créances recouvrement', [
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
     * Exporter la liste des clients avec créances en PDF
     */
    public function pdfListeClients(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les clients avec créances avec filtres
            $clientsResponse = $this->getClientsAvecCreances($request);
            $clients = json_decode($clientsResponse->getContent(), true);

            if (! is_array($clients)) {
                return response()->json(['error' => 'Erreur lors de la récupération des données'], 500);
            }

            $clientsCollection = collect($clients);

            // Statistiques
            $statistiques = [
                'total_clients' => $clientsCollection->count(),
                'montant_total' => $clientsCollection->sum('montant_total'),
                'echeances_actives_total' => $clientsCollection->sum('echeances_actives'),
            ];

            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-clients', [
                'clients' => $clientsCollection,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_clients_creances_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste clients', [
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
     * Exporter les créances détaillées d'un client en PDF
     */
    public function pdfCreancesClient($clientId)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer le client
            $client = \App\Models\Client::findOrFail($clientId);

            // Récupérer les créances du client
            $request = new Request(['client_id' => $clientId]);
            $creancesResponse = $this->getCreances($request);
            $data = json_decode($creancesResponse->getContent(), true);

            if (! $data['success']) {
                return response()->json(['error' => 'Erreur lors de la récupération des données'], 500);
            }

            $creances = collect($data['data'] ?? []);

            // Statistiques
            $statistiques = [
                'delai_echeance' => $client->delai_echeance ?? 0,
                'echeances_actives' => $creances->count(),
                'montant_total' => $creances->sum('montant_ttc'),
                'reste_total' => $creances->sum('reste_a_payer'),
                'avance_total' => $creances->sum('montant_ttc') - $creances->sum('reste_a_payer'),
            ];

            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.creances-client', [
                'client' => $client,
                'creances' => $creances,
                'statistiques' => $statistiques,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'creances_client_'.$client->code.'_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF créances client', [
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
     * Exporter la liste des paiements en PDF
     */
    public function pdfListePaiements(Request $request)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Récupérer les paiements avec filtres
            $paiementsResponse = $this->getPaiements($request);
            $data = json_decode($paiementsResponse->getContent(), true);

            if (! $data['success']) {
                return response()->json(['error' => 'Erreur lors de la récupération des données'], 500);
            }

            $paiements = collect($data['data'] ?? []);
            $statistiques = $data['statistiques'] ?? [];

            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-paiements', [
                'paiements' => $paiements,
                'statistiques' => $statistiques,
                'filtres' => $request->all(),
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'liste_paiements_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF liste paiements', [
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
     * Générer le PDF du détail complet d'une créance
     */
    public function pdfDetailCreance($id)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $facture = Facture::with(['client', 'agence', 'commercial', 'vendeur', 'paiements.modePaiement', 'avoirsValides'])
                ->findOrFail($id);

            $resteAPayer = $facture->reste_a_payer;
            $totalPaye = $facture->total_paye;

            // Calculer les jours de retard/restants
            $dateEcheance = Carbon::parse($facture->date_echeance);
            $aujourdhui = Carbon::now()->startOfDay();
            $joursRetard = max(0, $dateEcheance->diffInDays($aujourdhui, false));
            $joursRestants = max(0, $aujourdhui->diffInDays($dateEcheance, false));

            // Récupérer l'historique des paiements
            $historique = \App\Models\Paiement::where(
                $this->foreignKeyColumn('paiements', 'facture_id'),
                $this->foreignKeyValue('paiements', 'facture_id', 'factures', $id, true)
            )
                ->with(['modePaiement'])
                ->orderBy('date_paiement', 'asc')
                ->get()
                ->map(function ($paiement) {
                    return [
                        'date' => $paiement->date_paiement,
                        'type' => $paiement->type_paiement,
                        'montant' => $paiement->montant,
                        'mode_paiement' => $paiement->modePaiement ? $paiement->modePaiement->libelle : 'N/A',
                        'reste_apres' => $paiement->reste_a_payer_apres ?? 0,
                        'reference' => $paiement->reference ?? 'N/A',
                    ];
                })
                ->all();
            $historique = $this->mergeEncaissementsCaisseHistoriquePdf($facture->code_facture ?? '', $historique, $facture->id);

            $entreprise = \App\Models\ParametreSociete::first();
            $suiviCreance = $facture->suiviCreances()->first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.detail-creance', [
                'facture' => $facture,
                'suiviCreance' => $suiviCreance,
                'reste_a_payer' => $resteAPayer,
                'total_paye' => $totalPaye,
                'jours_retard' => $joursRetard,
                'jours_restants' => $joursRestants,
                'historique' => $historique,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'portrait');
            $filename = 'detail_creance_'.$facture->code_facture.'_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF détail créance', [
                'facture_id' => $id,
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
     * Générer le PDF du reçu de paiement.
     * Supporte les paiements liés à une Facture (table factures) ou à une FactureVenteDirect.
     */
    public function pdfRecuPaiement($paiementId)
    {
        try {
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $paiement = \App\Models\Paiement::with([
                'facture.client',
                'facture.agence',
                'factureVenteDirect.client',
                'factureVenteDirect.agence',
                'modePaiement',
                'utilisateur',
                'valideur',
            ])->findOrFail($paiementId);

            $facture = $paiement->facture ?? $paiement->factureVenteDirect;

            if (! $facture) {
                return response()->json(['error' => 'Facture non trouvée'], 404);
            }

            // Calculer les montants (total_ttc et montant_* existent sur les deux modèles)
            $montantAvant = $paiement->reste_a_payer_avant ?? ($facture->total_ttc - ($paiement->montant_avant_paiement ?? 0));
            $montantApres = $paiement->reste_a_payer_apres ?? ($facture->total_ttc - ($paiement->montant_apres_paiement ?? 0));

            $entreprise = \App\Models\ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.recu-paiement', [
                'paiement' => $paiement,
                'facture' => $facture,
                'montant_avant' => $montantAvant,
                'montant_apres' => $montantApres,
                'entreprise' => $entreprise,
                'date_generation' => now(),
            ]);

            $pdf->setPaper('a4', 'portrait');
            $filename = 'recu_paiement_'.($paiement->reference ?? $paiement->id).'_'.date('Y-m-d_His').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF reçu paiement', [
                'paiement_id' => $paiementId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
