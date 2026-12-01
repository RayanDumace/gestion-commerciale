<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\BonCommande;
use App\Models\BordereauLivraison;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Facture;
use App\Models\LigneBonCommande;
use App\Models\LigneBordereauLivraison;
use App\Models\LigneFacture;
use App\Models\LigneLocation;
use App\Models\LigneLocationProlongation;
use App\Models\LigneLocationRetour;
use App\Models\LigneProforma;
use App\Models\Location;
use App\Models\LocationProlongation;
use App\Models\LocationRetour;
use App\Models\ModePaiement;
use App\Models\Proforma;
use App\Models\Vendeur;
use App\Models\Ville;
use App\Services\LocationService;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    private function ensurePermission(string ...$permissions): void
    {
        $user = Auth::user();
        abort_unless($user, 403);
        $allowed = collect($permissions)->contains(fn (string $p) => $user->hasPermission($p));
        abort_unless($allowed, 403, 'Action non autorisée.');
    }

    private function authorizeLocation(Location $location): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }
        if ((method_exists($user, 'isRoot') && $user->isRoot()) || (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())) {
            return;
        }
        $agenceId = $user->agence_id ?? null;
        if ($agenceId && (int) $location->agence_id !== (int) $agenceId) {
            abort(403, 'Accès non autorisé à cette location.');
        }
    }

    private function ensureAgenceAccess($agenceId): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }
        if ((method_exists($user, 'isRoot') && $user->isRoot()) || (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())) {
            return;
        }
        $userAgenceId = $user->agence_id ?? null;
        if ($userAgenceId && $agenceId && (int) $userAgenceId !== (int) $agenceId) {
            abort(403, 'Agence non autorisée.');
        }
    }

    private function applyForeignKeyFilter($query, Request $request, string $key, string $column, string $table): void
    {
        if (! $request->filled($key)) {
            return;
        }

        $ids = UuidForeignKeyResolver::ids($table, $request->input($key));
        if (empty($ids)) {
            return;
        }

        $filteredColumn = UuidForeignKeyResolver::columnFor('locations', $column);
        $value = str_ends_with($filteredColumn, '_uuid')
            ? UuidForeignKeyResolver::keyValue($table, $ids[0])
            : $ids[0];

        $query->where($filteredColumn, $value);
    }

    public function index(Request $request)
    {
        if ($request->filled('client_uuid') && ! $request->filled('client_id')) {
            $request->merge(['client_id' => \App\Services\UuidForeignKeyResolver::value($request, 'client', 'clients')]);
        }
        $query = Location::with(['client', 'agence', 'commercial', 'vendeur', 'facture'])
            ->withCount([
                'lignes',
                'retours',
                'prolongations',
                'prolongations as prolongations_en_attente_count' => fn ($q) => $q->where('statut', 'en_attente'),
            ])
            ->filterByAgency()
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('code_location', 'like', "%{$search}%")
                    ->orWhere('client_detail', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('nom', 'like', "%{$search}%"));
            });
        }
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        $this->applyForeignKeyFilter($query, $request, 'client_id', 'client_id', 'clients');
        $this->applyForeignKeyFilter($query, $request, 'agence_id', 'agence_id', 'agences');
        $this->applyForeignKeyFilter($query, $request, 'mode_paiement_id', 'mode_paiement_id', 'mode_paiements');
        $this->applyForeignKeyFilter($query, $request, 'commercial_id', 'commercial_id', 'commerciaux');
        $this->applyForeignKeyFilter($query, $request, 'vendeur_id', 'vendeur_id', 'vendeurs');

        if ($request->filled('mode_facturation')) {
            $modes = array_values(array_intersect(
                Arr::wrap($request->input('mode_facturation')),
                ['par_article', 'globale', 'journee', 'distance', 'autre']
            ));
            $query->whereIn('mode_facturation', $modes);
        }

        if ($request->filled('caution')) {
            $caution = $request->string('caution')->toString();
            if ($caution === 'avec') {
                $query->where('caution_active', true);
            } elseif ($caution === 'sans') {
                $query->where(function ($q) {
                    $q->where('caution_active', false)->orWhereNull('caution_active');
                });
            }
        }

        if ($request->filled('statut_caution')) {
            $statuts = array_values(array_intersect(
                Arr::wrap($request->input('statut_caution')),
                ['a_encaisser', 'non_requise', 'encaissee', 'partiellement_restituee', 'restituee']
            ));
            $query->whereIn('statut_caution', $statuts);
        }

        if ($request->filled('prorata')) {
            $query->where('prorata_actif', $request->boolean('prorata'));
        }

        $champPeriode = $request->input('periode_champ') === 'creation' ? 'date_location' : 'date_debut';
        $champFin = $request->input('periode_champ') === 'creation' ? 'date_location' : 'date_fin_prevue';
        if ($request->filled('date_debut')) {
            $query->whereDate($champPeriode, '>=', $request->date_debut);
        }
        if ($request->filled('date_fin')) {
            $query->whereDate($champFin, '<=', $request->date_fin);
        }

        $locations = $query->paginate($request->integer('per_page', 15));

        return response()->json($locations);
    }

    public function show(Location $location)
    {
        $this->authorizeLocation($location);
        $location->load([
            'client', 'agence', 'commercial', 'vendeur', 'modePaiement', 'ville',
            'lignes.article', 'facture.paiements.modePaiement', 'facture.paiements.utilisateur', 'proforma', 'bonCommande', 'bordereauLivraison',
            'prolongations.lignes', 'prolongations.facture',
            'retours.lignes.ligneLocation', 'retours.factureAnomalie', 'retours.prolongation',
            'validePar', 'annulePar', 'creePar',
        ]);

        $location->setAttribute('sorties_stock', \App\Models\SortieStock::where('numero_commande', $location->code_location)
            ->orderByDesc('created_at')
            ->get(['id', 'uuid', 'numero', 'date_sortie', 'motif', 'statut', 'entrepot_uuid', 'commentaire']));

        return response()->json($location);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $this->ensureAgenceAccess($this->resolveForeignKeyId('agences', $validated['agence_id'] ?? $validated['agence_uuid'] ?? null));
        $validated['lignes'] = $this->normalizeLignes($validated['lignes']);

        $location = DB::transaction(function () use ($validated) {
            $location = new Location($this->mapLocationData($validated));
            $location->created_by = Auth::id();
            $location->statut = $validated['statut'] ?? 'en_attente';
            $totals = $this->locationService->calculateTotals($location, $validated['lignes']);
            $location->fill($totals);
            $location->save();
            $this->locationService->syncLignes($location, $totals['lignes']);
            $this->locationService->creerProforma($location, Auth::id());

            return $location;
        });

        return response()->json($location->load(['client', 'agence', 'lignes.article', 'proforma']), 201);
    }

    public function update(Request $request, Location $location)
    {
        $this->authorizeLocation($location);
        if ($location->isValidee()) {
            throw ValidationException::withMessages(['statut' => 'Une location validée ne peut plus être modifiée.']);
        }

        $validated = $this->validatePayload($request);
        $this->ensureAgenceAccess($this->resolveForeignKeyId('agences', $validated['agence_id'] ?? $validated['agence_uuid'] ?? null));
        $validated['lignes'] = $this->normalizeLignes($validated['lignes']);

        $location = DB::transaction(function () use ($location, $validated) {
            $location->fill($this->mapLocationData($validated));
            $totals = $this->locationService->calculateTotals($location, $validated['lignes']);
            $location->fill($totals);
            $location->save();
            $this->locationService->syncLignes($location, $totals['lignes']);

            return $location;
        });

        return response()->json($location->load(['client', 'agence', 'lignes.article']));
    }

    public function destroy(Location $location)
    {
        $this->authorizeLocation($location);
        $this->ensurePermission('location.create', 'location.action');

        if ($location->isValidee()) {
            throw ValidationException::withMessages([
                'statut' => 'Une location déjà validée ou en cours ne peut plus être supprimée.',
            ]);
        }

        DB::transaction(function () use ($location) {
            $retourIds = LocationRetour::where('location_id', $location->id)->pluck('id');
            $prolongationIds = LocationProlongation::where('location_id', $location->id)->pluck('id');

            if ($retourIds->isNotEmpty()) {
                LigneLocationRetour::whereIn('location_retour_id', $retourIds)->delete();
            }
            if ($prolongationIds->isNotEmpty()) {
                LigneLocationProlongation::whereIn('location_prolongation_id', $prolongationIds)->delete();
            }

            LocationRetour::where('location_id', $location->id)->delete();
            LocationProlongation::where('location_id', $location->id)->delete();
            LigneLocation::where('location_id', $location->id)->delete();

            if ($location->proforma_id) {
                $proforma = Proforma::find($location->proforma_id);
                if ($proforma && $proforma->statut !== 'validee') {
                    LigneProforma::where('proforma_id', $proforma->id)->delete();
                    $proforma->delete();
                }
            }

            $location->delete();
        });

        return response()->json(['message' => 'Location supprimée avec succès.']);
    }

    public function valider(Location $location)
    {
        $this->authorizeLocation($location);
        $location = $this->locationService->valider($location, Auth::id());

        return response()->json(['message' => 'Location validée avec succès.', 'location' => $location]);
    }

    public function annuler(Request $request, Location $location)
    {
        $this->authorizeLocation($location);
        if ($location->statut === 'annulee') {
            return response()->json(['message' => 'Location déjà annulée.']);
        }
        if ($location->isValidee()) {
            throw ValidationException::withMessages(['statut' => 'Impossible d’annuler une location déjà validée sans procédure spécifique.']);
        }

        $location->update(array_merge([
            'statut' => 'annulee',
            'motif_annulation' => $request->string('motif_annulation'),
            'date_annulation' => now(),
        ], $this->foreignKeyAttributes('locations', [
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users', 'value' => Auth::id()],
        ])));

        return response()->json(['message' => 'Location annulée.', 'location' => $location->fresh()]);
    }

    public function storeRetour(Request $request, Location $location)
    {
        $this->authorizeLocation($location);
        $validated = $request->validate([
            'date_retour' => 'nullable|date',
            'type_retour' => 'required|in:partiel,final',
            'rapport_reception' => 'nullable|string',
            'empechement_type' => 'nullable|string|max:100',
            'empechement_details' => 'nullable|string',
            'jours_prolongation_empechement' => 'nullable|numeric|min:0',
            'has_anomalie' => 'nullable|boolean',
            'anomalie_details' => 'nullable|string',
            'commentaire' => 'nullable|string',
            'lignes' => 'required|array|min:1',
            'lignes.*.ligne_location_id' => 'required|exists:ligne_locations,id',
            'lignes.*.qte_attendue' => 'nullable|numeric|min:0',
            'lignes.*.qte_retournee' => 'nullable|numeric|min:0',
            'lignes.*.qte_endommagee' => 'nullable|numeric|min:0',
            'lignes.*.qte_perdue' => 'nullable|numeric|min:0',
            'lignes.*.etat' => 'nullable|string|max:50',
            'lignes.*.decision' => 'nullable|string|max:50',
            'lignes.*.commentaire' => 'nullable|string',
        ]);

        $retour = $this->locationService->createRetour($location, $validated, $validated['lignes']);

        return response()->json(['message' => 'Retour enregistré.', 'retour' => $retour, 'location' => $location->fresh(['lignes', 'retours.lignes'])], 201);
    }

    public function storeProlongation(Request $request, Location $location)
    {
        $this->authorizeLocation($location);
        if (! $location->isValidee()) {
            throw ValidationException::withMessages(['statut' => 'Seule une location validée peut faire l’objet d’une prolongation ou d’un avenant.']);
        }
        $validated = $request->validate([
            'type' => 'required|in:prorogation,avenant',
            'date_fin_apres' => 'nullable|date',
            'date_echeance' => 'nullable|date',
            'jours_prolongation' => 'required|numeric|min:0',
            'motif' => 'nullable|string',
            'empechement' => 'nullable|string',
            'impact_financier' => 'nullable|boolean',
            'mode_facturation' => 'nullable|string|max:50',
            'details_calcul' => 'nullable|array',
            'montant_ht' => 'nullable|numeric|min:0',
            'montant_tva' => 'nullable|numeric|min:0',
            'montant_ttc' => 'nullable|numeric|min:0',
            'commentaire' => 'nullable|string',
            'lignes' => 'nullable|array',
            'lignes.*.article_id' => 'nullable|exists:articles,id',
            'lignes.*.nom' => 'required_with:lignes|string',
            'lignes.*.description' => 'nullable|string',
            'lignes.*.quantite' => 'nullable|numeric|min:0.001',
            'lignes.*.unite' => 'nullable|string',
            'lignes.*.type_unite' => 'nullable|in:piece,pack',
            'lignes.*.multiplicateur' => 'nullable|numeric|min:1',
            'lignes.*.type_article_location' => 'nullable|in:retournable,consommable',
            'lignes.*.base_facturation' => 'nullable|string',
            'lignes.*.duree_facturee' => 'nullable|numeric|min:0',
            'lignes.*.prix_unitaire_ht' => 'nullable|numeric|min:0',
            'lignes.*.remise' => 'nullable|numeric|min:0',
            'lignes.*.taux_tva' => 'nullable|numeric|min:0',
            'lignes.*.total_ligne_ht' => 'nullable|numeric|min:0',
            'lignes.*.total_ligne_ttc' => 'nullable|numeric|min:0',
        ]);

        $prolongation = $this->locationService->createProlongation($location, $validated, $validated['lignes'] ?? [], false);

        return response()->json([
            'message' => 'Prolongation enregistrée. Elle est en attente d’application.',
            'prolongation' => $prolongation,
            'location' => $location->fresh(['prolongations.lignes', 'lignes.article']),
        ], 201);
    }

    public function updateProlongation(Request $request, LocationProlongation $prolongation)
    {
        $this->authorizeLocation($prolongation->location);
        $this->ensurePermission('location.extension.create', 'location.action');

        $validated = $request->validate([
            'type' => 'required|in:prorogation,avenant',
            'date_fin_apres' => 'nullable|date',
            'date_echeance' => 'nullable|date',
            'jours_prolongation' => 'required|numeric|min:0',
            'motif' => 'nullable|string',
            'empechement' => 'nullable|string',
            'impact_financier' => 'nullable|boolean',
            'mode_facturation' => 'nullable|string|max:50',
            'montant_ht' => 'nullable|numeric|min:0',
            'montant_tva' => 'nullable|numeric|min:0',
            'montant_ttc' => 'nullable|numeric|min:0',
            'commentaire' => 'nullable|string',
            'lignes' => 'nullable|array',
            'lignes.*.article_id' => 'nullable|exists:articles,id',
            'lignes.*.nom' => 'required_with:lignes|string',
            'lignes.*.description' => 'nullable|string',
            'lignes.*.quantite' => 'nullable|numeric|min:0.001',
            'lignes.*.unite' => 'nullable|string',
            'lignes.*.type_unite' => 'nullable|in:piece,pack',
            'lignes.*.multiplicateur' => 'nullable|numeric|min:1',
            'lignes.*.type_article_location' => 'nullable|in:retournable,consommable',
            'lignes.*.prix_unitaire_ht' => 'nullable|numeric|min:0',
            'lignes.*.remise' => 'nullable|numeric|min:0',
            'lignes.*.taux_tva' => 'nullable|numeric|min:0',
            'lignes.*.total_ligne_ht' => 'nullable|numeric|min:0',
            'lignes.*.total_ligne_ttc' => 'nullable|numeric|min:0',
        ]);

        $prolongation = $this->locationService->updatePendingProlongation($prolongation, $validated, $validated['lignes'] ?? []);

        return response()->json([
            'message' => 'Prolongation mise à jour.',
            'prolongation' => $prolongation,
            'location' => $prolongation->location,
        ]);
    }

    public function appliquerProlongation(LocationProlongation $prolongation)
    {
        $this->authorizeLocation($prolongation->location);
        $this->ensurePermission('location.extension.create', 'location.action');

        $prolongation = $this->locationService->appliquerProlongation($prolongation, Auth::id());

        return response()->json([
            'message' => 'Prolongation appliquée avec succès.',
            'prolongation' => $prolongation,
            'location' => $prolongation->location,
        ]);
    }

    public function terminer(Request $request, Location $location)
    {
        $this->authorizeLocation($location);
        $validated = $request->validate([
            'motif_fin' => 'required|string|max:500',
            'date_fin_effective' => 'nullable|date',
            'rapport_global' => 'nullable|string',
            'lignes' => 'required|array|min:1',
            'lignes.*.ligne_location_id' => 'required|exists:ligne_locations,id',
            'lignes.*.qte_retournee' => 'nullable|numeric|min:0',
            'lignes.*.qte_endommagee' => 'nullable|numeric|min:0',
            'lignes.*.qte_perdue' => 'nullable|numeric|min:0',
            'lignes.*.etat' => 'nullable|string|max:50',
            'lignes.*.decision' => 'nullable|string|max:50',
            'lignes.*.commentaire' => 'nullable|string',
        ]);

        $result = $this->locationService->terminer($location, $validated, $validated['lignes']);

        return response()->json(['message' => 'Location clôturée.', 'location' => $result['location'], 'retour' => $result['retour']]);
    }

    public function genererFactureProlongation(LocationProlongation $prolongation)
    {
        $this->authorizeLocation($prolongation->location);
        $facture = $this->locationService->genererFactureProlongation($prolongation, Auth::id());

        return response()->json(['message' => 'Facture de prolongation générée.', 'facture' => $facture, 'prolongation' => $prolongation->fresh('facture')]);
    }

    public function genererFactureAnomalie(Request $request, LocationRetour $retour)
    {
        $this->authorizeLocation($retour->location);
        $validated = $request->validate([
            'montant_ht' => 'required|numeric|min:0.01',
            'montant_tva' => 'nullable|numeric|min:0',
            'montant_ttc' => 'required|numeric|min:0.01',
            'description' => 'nullable|string',
        ]);

        if ($retour->getAttribute(UuidForeignKeyResolver::columnFor('location_retours', 'facture_anomalie_uuid'))) {
            throw ValidationException::withMessages(['facture' => 'Une facture d’anomalie existe déjà pour ce retour.']);
        }

        $location = $retour->location;
        $facture = DB::transaction(function () use ($retour, $location, $validated) {
            $facture = Facture::create(array_merge([
                'reference_externe' => $location->code_location,
                'source_location_id' => $location->id,
                'client_detail' => $location->client_detail,
                'acheteur' => $location->acheteur,
                'vendeur' => $location->vendeur,
                'mode_paiement' => $location->mode_paiement,
                'montant_ht' => $validated['montant_ht'],
                'total_ht' => $validated['montant_ht'],
                'montant_tva' => $validated['montant_tva'] ?? 0,
                'montant_ttc' => $validated['montant_ttc'],
                'total_ttc' => $validated['montant_ttc'],
                'date_facture' => now()->toDateString(),
                'statut' => 'validee',
                'commentaire' => $validated['description'] ?? ('Facture anomalie retour '.$retour->code_retour),
            ], $this->foreignKeyAttributes('factures', [
                'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $location->client_id],
                'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $location->agence_id],
                'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux', 'value' => $location->commercial_id],
                'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs', 'value' => $location->vendeur_id],
                'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $location->mode_paiement_id],
            ])));

            LigneFacture::create(array_merge([
                'nom' => 'Anomalie location '.$location->code_location,
                'description' => $validated['description'] ?? $retour->anomalie_details,
                'quantite' => 1,
                'unite' => 'forfait',
                'type_unite' => 'piece',
                'multiplicateur' => 1,
                'prix_vente_ht' => $validated['montant_ht'],
                'remise' => 0,
                'taux_tva' => $validated['montant_ht'] > 0 ? round(((float) ($validated['montant_tva'] ?? 0) / (float) $validated['montant_ht']) * 100, 2) : 0,
                'total_ligne_ht' => $validated['montant_ht'],
                'total_ligne_ttc' => $validated['montant_ttc'],
            ], $this->foreignKeyAttributes('ligne_factures', [
                'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures', 'value' => $facture->id],
            ])));

            $retour->update(array_merge(['has_anomalie' => true], $this->foreignKeyAttributes('location_retours', [
                'facture_anomalie_id' => ['uuid' => 'facture_anomalie_uuid', 'table' => 'factures', 'value' => $facture->id],
            ])));

            return $facture;
        });

        return response()->json(['message' => 'Facture d’anomalie générée.', 'facture' => $facture, 'retour' => $retour->fresh('factureAnomalie')]);
    }

    public function formData(Request $request)
    {
        $agenceId = $request->integer('agence_id') ?: null;
        $stocksByArticle = [];
        if ($agenceId) {
            $articleColumn = UuidForeignKeyResolver::hasColumn('stocks_par_agence', 'article_id') ? 'article_id' : 'article_uuid';
            $stocks = \App\Models\StockParEntrepot::query()
                ->where(
                    UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid'),
                    UuidForeignKeyResolver::pivotValue('stocks_par_agence', 'entrepot_uuid', 'agences', $agenceId)
                )
                ->get(array_merge(['stock_actuel'], UuidForeignKeyResolver::existingColumns('stocks_par_agence', [$articleColumn])));

            foreach ($stocks as $stock) {
                $articleId = $this->resolveForeignKeyId('articles', $stock->getAttribute($articleColumn));
                if ($articleId !== null) {
                    $stocksByArticle[$articleId] = $stock->stock_actuel;
                }
            }
        }

        return response()->json([
            'clients' => Client::query()
                ->select(UuidForeignKeyResolver::selectColumns('clients', ['id', 'nom', 'telephone', 'ville_id', 'ville_uuid', 'adresse', 'type', 'taux_tva_id', 'taux_precompte_id']))
                ->orderBy('nom')
                ->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'nom' => $c->nom,
                    'telephone' => $c->telephone,
                    'ville_id' => $c->ville_id, 'ville_uuid' => $c->ville_uuid ?: UuidForeignKeyResolver::uuidForId('villes', $c->ville_id),
                    'adresse' => $c->adresse,
                    'type_client' => $c->type,
                ]),
            'agences' => Agence::query()->select('id', 'libelle', 'identifiant')->orderBy('libelle')->get()->map(fn ($a) => [
                'id' => $a->id,
                'nom' => $a->libelle,
                'libelle' => $a->libelle,
            ]),
            'commerciaux' => Commercial::query()->select('id', 'nom', 'prenom')->orderBy('nom')->get(),
            'vendeurs' => Vendeur::query()->select('id', 'nom', 'prenom')->orderBy('nom')->get(),
            'modes_paiement' => ModePaiement::query()->select('id', 'libelle')->orderBy('libelle')->get()->map(fn ($m) => [
                'id' => $m->id,
                'nom' => $m->libelle,
                'libelle' => $m->libelle,
            ]),
            'villes' => Ville::query()->select('id', 'nom')->orderBy('nom')->get(),
            'articles' => Article::query()
                ->select('id', 'nom', 'code', 'prix_detailant', 'prix_grossiste', 'unite', 'stock_actuel', 'actif')
                ->where(function ($q) {
                    $q->where('actif', true)->orWhereNull('actif');
                })
                ->orderBy('nom')
                ->limit(500)
                ->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'nom' => $a->nom,
                    'code' => $a->code,
                    'prix_vente_ht' => (float) ($a->prix_detailant ?? $a->prix_grossiste ?? 0),
                    'prix_vente' => (float) ($a->prix_detailant ?? $a->prix_grossiste ?? 0),
                    'unite_mesure' => $a->unite,
                    'taux_tva' => 0,
                    'stock_actuel' => $agenceId ? (float) ($stocksByArticle[$a->id] ?? 0) : (float) ($a->stock_actuel ?? 0),
                ]),
        ]);
    }

    public function stats()
    {
        $base = Location::query()->filterByAgency();

        return response()->json([
            'total' => (clone $base)->count(),
            'en_cours' => (clone $base)->whereIn('statut', ['validee', 'en_cours', 'partiellement_retournee'])->count(),
            'terminees' => (clone $base)->whereIn('statut', ['terminee', 'cloturee'])->count(),
            'annulees' => (clone $base)->where('statut', 'annulee')->count(),
            'montant_ttc' => (clone $base)->whereNotIn('statut', ['annulee'])->sum('montant_ttc'),
        ]);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'client_type' => 'nullable|in:client,comptoir',
            'client_id' => 'nullable|exists:clients,id',

            'client_uuid' => 'nullable|exists:clients,uuid',
            'client_detail' => 'nullable|string',
            'agence_id' => 'required_without:agence_uuid|nullable|exists:agences,id',

            'agence_uuid' => 'required_without:agence_id|nullable|exists:agences,uuid',
            'commercial_id' => 'nullable|exists:commerciaux,id',

            'commercial_uuid' => 'nullable|exists:commerciaux,uuid',
            'acheteur' => 'nullable|string',
            'vendeur_id' => 'nullable|exists:vendeurs,id',

            'vendeur_uuid' => 'nullable|exists:vendeurs,uuid',
            'mode_paiement' => 'nullable|string',
            'mode_paiement_id' => 'nullable|exists:mode_paiements,id',

            'mode_paiement_uuid' => 'nullable|exists:mode_paiements,uuid',
            'date_location' => 'nullable|date',
            'date_debut' => 'required|date',
            'date_fin_prevue' => 'required|date|after:date_debut',
            'date_echeance' => 'nullable|date',
            'duree_valeur' => 'nullable|numeric|min:0',
            'duree_unite' => 'nullable|string|max:20',
            'lieu_nom' => 'nullable|string|max:255',
            'adresse_location' => 'nullable|string',
            'ville_libre' => 'nullable|string|max:100',
            'ville_id' => 'nullable|exists:villes,id',

            'ville_uuid' => 'nullable|exists:villes,uuid',
            'contact_sur_place' => 'nullable|string|max:255',
            'telephone_sur_place' => 'nullable|string|max:50',
            'instructions_lieu' => 'nullable|string',
            'mode_facturation' => 'required|in:par_article,globale,journee,distance,autre',
            'detail_mode_facturation' => 'nullable|array',
            'prorata_actif' => 'nullable|boolean',
            'prorata_base' => 'nullable|string|max:20',
            'tarif_global_ht' => 'nullable|numeric|min:0',
            'tarif_journalier_ht' => 'nullable|numeric|min:0',
            'distance_km' => 'nullable|numeric|min:0',
            'tarif_distance_ht' => 'nullable|numeric|min:0',
            'remise' => 'nullable|numeric|min:0|max:100',
            'escompte' => 'nullable|numeric|min:0|max:100',
            'tva' => 'nullable|numeric|min:0|max:100',
            'precompte' => 'nullable|numeric|min:0|max:100',
            'acompte' => 'nullable|numeric|min:0',
            'caution_active' => 'nullable|boolean',
            'montant_caution' => 'nullable|numeric|min:0',
            'type_caution' => 'nullable|string|max:50',
            'statut_caution' => 'nullable|string|max:50',
            'commentaire' => 'nullable|string',
            'commentaire_impression' => 'nullable|string',
            'conditions_paiement' => 'nullable|string',
            'statut' => 'nullable|string|max:30',
            'lignes' => 'required|array|min:1',
            'lignes.*.article_id' => 'nullable|exists:articles,id',
            'lignes.*.article_uuid' => 'nullable|exists:articles,uuid',
            'lignes.*.nom' => 'required|string',
            'lignes.*.description' => 'nullable|string',
            'lignes.*.quantite' => 'required|numeric|min:0.001',
            'lignes.*.unite' => 'nullable|string',
            'lignes.*.type_unite' => 'nullable|in:piece,pack',
            'lignes.*.multiplicateur' => 'nullable|numeric|min:1',
            'lignes.*.type_article_location' => 'required|in:retournable,consommable',
            'lignes.*.base_facturation' => 'nullable|string|max:20',
            'lignes.*.duree_facturee' => 'nullable|numeric|min:0',
            'lignes.*.prix_unitaire_ht' => 'required|numeric|min:0',
            'lignes.*.remise' => 'nullable|numeric|min:0|max:100',
            'lignes.*.taux_tva' => 'nullable|numeric|min:0|max:100',
        ]);
    }

    private function mapLocationData(array $validated): array
    {
        $clientId = ($validated['client_type'] ?? 'client') === 'client'
            ? $this->resolveForeignKeyId('clients', $validated['client_id'] ?? $validated['client_uuid'] ?? null)
            : null;
        $agenceId = $this->resolveForeignKeyId('agences', $validated['agence_id'] ?? $validated['agence_uuid'] ?? null);
        $commercialId = $this->resolveForeignKeyId('commerciaux', $validated['commercial_id'] ?? $validated['commercial_uuid'] ?? null);
        $vendeurId = $this->resolveForeignKeyId('vendeurs', $validated['vendeur_id'] ?? $validated['vendeur_uuid'] ?? null);
        $modePaiementId = $this->resolveForeignKeyId('mode_paiements', $validated['mode_paiement_id'] ?? $validated['mode_paiement_uuid'] ?? null);
        $villeId = $this->resolveForeignKeyId('villes', $validated['ville_id'] ?? $validated['ville_uuid'] ?? null);

        $nomVendeur = null;
        if ($vendeurId !== null) {
            $vendeur = UuidForeignKeyResolver::findModel(Vendeur::class, $vendeurId);
            $nomVendeur = $vendeur ? trim($vendeur->prenom.' '.$vendeur->nom) : null;
        }

        return array_merge([
            'client_detail' => ($validated['client_type'] ?? 'client') === 'comptoir' ? ($validated['client_detail'] ?? null) : null,
            'acheteur' => $validated['acheteur'] ?? null,
            'vendeur' => $nomVendeur,
            'mode_paiement' => $validated['mode_paiement'] ?? null,
            'date_location' => $validated['date_location'] ?? now()->toDateString(),
            'date_debut' => $validated['date_debut'] ?? null,
            'date_fin_prevue' => $validated['date_fin_prevue'] ?? null,
            'date_echeance' => $validated['date_echeance'] ?? null,
            'duree_valeur' => $validated['duree_valeur'] ?? null,
            'duree_unite' => $validated['duree_unite'] ?? null,
            'lieu_nom' => $validated['lieu_nom'] ?? null,
            'adresse_location' => $validated['adresse_location'] ?? null,
            'ville_libre' => $validated['ville_libre'] ?? null,
            'contact_sur_place' => $validated['contact_sur_place'] ?? null,
            'telephone_sur_place' => $validated['telephone_sur_place'] ?? null,
            'instructions_lieu' => $validated['instructions_lieu'] ?? null,
            'mode_facturation' => $validated['mode_facturation'],
            'detail_mode_facturation' => $validated['detail_mode_facturation'] ?? null,
            'prorata_actif' => (bool) ($validated['prorata_actif'] ?? false),
            'prorata_base' => $validated['prorata_base'] ?? null,
            'tarif_global_ht' => $validated['tarif_global_ht'] ?? 0,
            'tarif_journalier_ht' => $validated['tarif_journalier_ht'] ?? 0,
            'distance_km' => $validated['distance_km'] ?? null,
            'tarif_distance_ht' => $validated['tarif_distance_ht'] ?? 0,
            'remise' => $validated['remise'] ?? 0,
            'escompte' => $validated['escompte'] ?? 0,
            'tva' => $validated['tva'] ?? 0,
            'precompte' => $validated['precompte'] ?? 0,
            'acompte' => $validated['acompte'] ?? 0,
            'caution_active' => (bool) ($validated['caution_active'] ?? false),
            'montant_caution' => $validated['montant_caution'] ?? 0,
            'type_caution' => $validated['type_caution'] ?? null,
            'statut_caution' => $validated['statut_caution'] ?? ((bool) ($validated['caution_active'] ?? false) ? 'a_encaisser' : 'non_requise'),
            'commentaire' => $validated['commentaire'] ?? null,
            'commentaire_impression' => $validated['commentaire_impression'] ?? null,
            'conditions_paiement' => $validated['conditions_paiement'] ?? null,
        ], $this->foreignKeyAttributes('locations', [
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $clientId],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $agenceId],
            'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux', 'value' => $commercialId],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs', 'value' => $vendeurId],
            'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $modePaiementId],
            'ville_id' => ['uuid' => 'ville_uuid', 'table' => 'villes', 'value' => $villeId],
        ]));
    }

    public function genererProforma(Location $location)
    {
        $this->authorizeLocation($location);
        $proforma = $this->locationService->creerProforma($location, Auth::id());

        return response()->json(['message' => 'Proforma générée.', 'proforma' => $proforma->load('lignes')]);
    }

    public function genererBonCommande(Location $location)
    {
        $this->authorizeLocation($location);
        if ($location->getAttribute(UuidForeignKeyResolver::columnFor('locations', 'bon_commande_uuid'))) {
            return response()->json(['message' => 'Bon de commande déjà généré.', 'bon_commande' => $location->bonCommande()->with('lignes')->first()]);
        }

        $location->loadMissing('lignes', 'proforma');
        $bonCommande = DB::transaction(function () use ($location) {
            $statut = $location->isValidee() ? 'valide' : 'en_attente';
            $bonCommande = BonCommande::create(array_merge([
                'code_bon_commande' => $this->locationService->locationDocumentCode('LOCBC', $location),
                'source_location_id' => $location->id,
                'client_detail' => $location->client_detail,
                'acheteur' => $location->acheteur,
                'vendeur' => $location->vendeur,
                'mode_paiement' => $location->mode_paiement,
                'remise' => $location->remise,
                'escompte' => $location->escompte,
                'tva' => $location->tva,
                'precompte' => $location->precompte,
                'acompte' => $location->acompte,
                'total_ht' => $location->total_ht,
                'montant_ht' => $location->montant_ht,
                'montant_tva' => $location->montant_tva,
                'montant_precompte' => $location->montant_precompte,
                'montant_ttc' => $location->montant_ttc,
                'total_ttc' => $location->total_ttc,
                'date_bon_commande' => now()->toDateString(),
                'commentaire' => $this->locationService->buildLocationDocumentComment($location),
                'conditions_paiement' => $location->conditions_paiement,
                'statut' => $statut,
            ], $this->foreignKeyAttributes('bons_commande', [
                'proforma_id' => ['uuid' => 'proforma_uuid', 'table' => 'proformas', 'value' => $this->foreignKeyIdFrom($location, 'proforma', 'proformas')],
                'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $this->foreignKeyIdFrom($location, 'client', 'clients')],
                'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $this->foreignKeyIdFrom($location, 'agence', 'agences')],
                'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux', 'value' => $this->foreignKeyIdFrom($location, 'commercial', 'commerciaux')],
                'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs', 'value' => $this->foreignKeyIdFrom($location, 'vendeur', 'vendeurs')],
                'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $this->foreignKeyIdFrom($location, 'mode_paiement', 'mode_paiements')],
            ])));

            foreach ($location->lignes as $ligne) {
                LigneBonCommande::create(array_merge([
                    'nom' => $ligne->nom,
                    'description' => $ligne->description,
                    'quantite' => $ligne->quantite,
                    'unite' => $ligne->unite,
                    'type_unite' => $ligne->type_unite,
                    'prix_pour' => $ligne->type_unite === 'pack' ? 'pack' : 'piece',
                    'multiplicateur' => $ligne->multiplicateur ?? 1,
                    'prix_vente_ht' => $ligne->prix_unitaire_ht,
                    'remise' => $ligne->remise,
                    'taux_tva' => $ligne->taux_tva,
                    'total_ligne_ht' => $ligne->total_ligne_ht,
                    'total_ligne_ttc' => $ligne->total_ligne_ttc,
                ], $this->foreignKeyAttributes('ligne_bons_commande', [
                    'bon_commande_id' => ['uuid' => 'bon_commande_uuid', 'table' => 'bons_commande', 'value' => $bonCommande->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne->article_id],
                ])));
            }

            $location->update($this->foreignKeyAttributes('locations', [
                'bon_commande_id' => ['uuid' => 'bon_commande_uuid', 'table' => 'bons_commande', 'value' => $bonCommande->id],
            ]));

            return $bonCommande;
        });

        return response()->json(['message' => 'Bon de commande généré.', 'bon_commande' => $bonCommande->load('lignes')], 201);
    }

    public function genererBordereauLivraison(Location $location)
    {
        $this->authorizeLocation($location);
        if ($location->getAttribute(UuidForeignKeyResolver::columnFor('locations', 'bordereau_livraison_uuid'))) {
            return response()->json(['message' => 'Bordereau de livraison déjà généré.', 'bordereau' => $location->bordereauLivraison()->with('articles.article')->first()]);
        }

        $location->loadMissing('lignes.article', 'client');
        $bordereau = DB::transaction(function () use ($location) {
            $numero = $this->locationService->locationDocumentCode('LOCBL', $location);
            $statut = $location->isValidee() ? 'valide' : 'brouillon';
            $bordereau = BordereauLivraison::create(array_merge([
                'numero_bordereau' => $numero,
                'date_bordereau' => now()->toDateString(),
                'source_location_id' => $location->id,
                'adresse_livraison' => $location->adresse_location ?: ($location->lieu_nom ?: null),
                'contact_livraison' => $location->contact_sur_place ?: $location->telephone_sur_place,
                'total_articles' => $location->lignes->count(),
                'montant_ht' => $location->montant_ht,
                'montant_tva' => $location->montant_tva,
                'montant_precompte' => $location->montant_precompte,
                'montant_ttc' => $location->montant_ttc,
                'date_livraison_prevue' => $location->date_debut?->toDateString(),
                'observations' => $this->locationService->buildLocationDocumentComment($location),
                'statut' => $statut,
                'date_validation' => $location->isValidee() ? now() : null,
            ], $this->foreignKeyAttributes('bordereaux_livraison', [
                'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $this->foreignKeyIdFrom($location, 'client', 'clients')],
                'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $this->foreignKeyIdFrom($location, 'agence', 'agences')],
                'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users', 'value' => Auth::id()],
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $location->isValidee() ? Auth::id() : null],
            ])));

            foreach ($location->lignes as $ligne) {
                $qte = (int) ceil((float) $ligne->quantite);
                $pu = (float) $ligne->prix_unitaire_ht;
                $remise = (float) ($ligne->remise ?? 0);
                $tauxTva = (float) ($ligne->taux_tva ?? 0);
                $ht = $qte * $pu * max(1, (float) ($ligne->duree_facturee ?? 1));
                $ht -= $ht * ($remise / 100);
                $tva = $ht * ($tauxTva / 100);
                LigneBordereauLivraison::create(array_merge([
                    'quantite_commande' => $qte,
                    'quantite_livree' => 0,
                    'quantite_partielle' => $qte,
                    'type_unite' => $ligne->type_unite === 'pack' ? 'pack' : 'piece',
                    'conditionnement' => $ligne->type_unite === 'pack' ? ($ligne->unite ?: 'Pack') : 'Pièce',
                    'multiplicateur' => $ligne->multiplicateur ?? 1,
                    'prix_unitaire' => $pu,
                    'taux_tva' => $tauxTva,
                    'montant_ht' => round($ht, 2),
                    'montant_tva' => round($tva, 2),
                    'montant_precompte' => 0,
                    'montant_ttc' => round($ht + $tva, 2),
                ], $this->foreignKeyAttributes('lignes_bordereau_livraison', [
                    'bordereau_livraison_id' => ['uuid' => 'bordereau_livraison_uuid', 'table' => 'bordereaux_livraison', 'value' => $bordereau->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne->article_id],
                ])));
            }

            $location->update($this->foreignKeyAttributes('locations', [
                'bordereau_livraison_id' => ['uuid' => 'bordereau_livraison_uuid', 'table' => 'bordereaux_livraison', 'value' => $bordereau->id],
            ]));

            return $bordereau;
        });

        return response()->json(['message' => 'Bordereau de livraison généré.', 'bordereau' => $bordereau->load('articles.article')], 201);
    }

    public function pdfRetour(LocationRetour $retour)
    {
        $this->authorizeLocation($retour->location);
        $retour->load(['location.client', 'location.agence', 'lignes.ligneLocation', 'receptionnePar']);
        $entreprise = \App\Models\ParametreSociete::first();

        $pdf = Pdf::loadView('pdf.bordereau-retour-location', [
            'retour' => $retour,
            'location' => $retour->location,
            'entreprise' => $entreprise,
            'code_document' => $retour->code_retour,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('bordereau_retour_'.$retour->code_retour.'.pdf');
    }

    public function encaisserCaution(Request $request, Location $location)
    {
        $this->authorizeLocation($location);
        $this->ensurePermission('location.caution.manage', 'location.action', 'location.validate');
        if (! $location->caution_active) {
            throw ValidationException::withMessages(['caution' => 'Aucune caution active pour cette location.']);
        }
        $validated = $request->validate([
            'date_encaissement_caution' => 'nullable|date',
        ]);
        $location->update([
            'statut_caution' => 'encaissee',
            'date_encaissement_caution' => $validated['date_encaissement_caution'] ?? now()->toDateString(),
        ]);

        return response()->json(['message' => 'Caution encaissée.', 'location' => $location->fresh()]);
    }

    public function restituerCaution(Request $request, Location $location)
    {
        $this->authorizeLocation($location);
        $this->ensurePermission('location.caution.manage', 'location.action', 'location.validate');
        if (! $location->caution_active) {
            throw ValidationException::withMessages(['caution' => 'Aucune caution active pour cette location.']);
        }
        $validated = $request->validate([
            'montant_caution_retenu' => 'nullable|numeric|min:0',
            'motif_retenue_caution' => 'nullable|string',
            'date_restitution_caution' => 'nullable|date',
        ]);
        $retenu = (float) ($validated['montant_caution_retenu'] ?? 0);
        $location->update([
            'statut_caution' => $retenu > 0 ? 'partiellement_restituee' : 'restituee',
            'montant_caution_retenu' => $retenu,
            'motif_retenue_caution' => $validated['motif_retenue_caution'] ?? null,
            'date_restitution_caution' => $validated['date_restitution_caution'] ?? now()->toDateString(),
        ]);

        return response()->json(['message' => 'Caution restituée.', 'location' => $location->fresh()]);
    }

    private function genererNumeroBordereau(): string
    {
        $annee = date('Y');
        $dernier = BordereauLivraison::where('numero_bordereau', 'like', "BL-{$annee}-%")
            ->orderByDesc('numero_bordereau')
            ->first();
        $next = 1;
        if ($dernier && preg_match('/BL-\d{4}-(\d{4})/', $dernier->numero_bordereau, $m)) {
            $next = ((int) $m[1]) + 1;
        }
        do {
            $numero = sprintf('BL-%s-%04d', $annee, $next);
            $next++;
        } while (BordereauLivraison::where('numero_bordereau', $numero)->exists());

        return $numero;
    }

    /**
     * Build only the foreign key columns that exist in the active schema.
     *
     * @param  array<string, array{uuid: string, table: string, value: mixed}>  $map
     * @return array<string, mixed>
     */
    private function foreignKeyAttributes(string $table, array $map): array
    {
        $attributes = [];

        foreach ($map as $idColumn => $config) {
            $value = $this->resolveForeignKeyId($config['table'], $config['value']);

            if ($value === null || $value === '') {
                continue;
            }

            $attributes = array_merge($attributes, UuidForeignKeyResolver::pivotAttributes($table, [
                $idColumn => $value,
                $config['uuid'] => UuidForeignKeyResolver::uuidForId($config['table'], $value),
            ]));
        }

        return $attributes;
    }

    private function resolveForeignKeyId(string $table, mixed $value): mixed
    {
        return UuidForeignKeyResolver::isUuid($value)
            ? UuidForeignKeyResolver::idForUuid($table, $value)
            : $value;
    }

    private function foreignKeyIdFrom($model, string $key, string $table): mixed
    {
        $identifier = $model->getAttribute($key.'_id') ?? $model->getAttribute($key.'_uuid');

        return $this->resolveForeignKeyId($table, $identifier);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array<int, array<string, mixed>>
     */
    private function normalizeLignes(array $lignes): array
    {
        return array_map(function (array $ligne): array {
            $articleId = $this->resolveForeignKeyId('articles', $ligne['article_id'] ?? $ligne['article_uuid'] ?? null);
            if ($articleId !== null) {
                $ligne['article_id'] = $articleId;
            }

            return $ligne;
        }, $lignes);
    }
}
