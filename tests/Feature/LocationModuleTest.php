<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\BordereauLivraison;
use App\Models\Client;
use App\Models\Facture;
use App\Models\Location;
use App\Models\LocationProlongation;
use App\Models\LocationRetour;
use App\Models\ModePaiement;
use App\Models\Paiement;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createLocationDependencies(): array
{
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'libelle' => 'Agence Test',
        'identifiant' => 'AGT',
        'ville' => 'Douala',
        'localisation' => 'Akwa',
        'depot' => 'Depot 1',
        'tel_1' => '690000000',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);
    $client = Client::query()->create([
        'code' => 'CLI-LOC-001',
        'nom' => 'Client Location',
        'type' => 'comptoire',
        'adresse' => 'Akwa',
        'telephone' => '690000001',
    ]);
    $article = Article::query()->create([
        'code' => 'ART-LOC-001',
        'nom' => 'Chaise',
        'prix_vente_ht' => 1000,
        'prix_vente' => 1000,
        'unite' => 'piece',
        'actif' => true,
    ]);
    StockParEntrepot::query()->create([
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 10,
        'stock_min' => 0,
        'stock_max' => 100,
        'seuil_alerte' => 0,
    ]);
    $modePaiement = ModePaiement::query()->create([
        'libelle' => 'Espèces',
    ]);

    return compact('user', 'agence', 'client', 'article', 'modePaiement');
}

function locationPayload(array $deps, array $overrides = []): array
{
    return array_merge([
        'client_type' => 'client',
        'client_id' => $deps['client']->id,
        'agence_id' => $deps['agence']->id,
        'mode_paiement_id' => $deps['modePaiement']->id,
        'date_location' => now()->toDateString(),
        'date_debut' => now()->toDateTimeString(),
        'date_fin_prevue' => now()->addDays(3)->toDateTimeString(),
        'duree_valeur' => 3,
        'duree_unite' => 'jour',
        'lieu_nom' => 'Salle des fêtes',
        'adresse_location' => 'Douala',
        'mode_facturation' => 'par_article',
        'remise' => 0,
        'escompte' => 0,
        'tva' => 0,
        'precompte' => 0,
        'acompte' => 2000,
        'caution_active' => true,
        'montant_caution' => 5000,
        'type_caution' => 'espece',
        'lignes' => [
            [
                'article_id' => $deps['article']->id,
                'nom' => 'Chaise',
                'quantite' => 2,
                'type_unite' => 'piece',
                'multiplicateur' => 1,
                'type_article_location' => 'retournable',
                'base_facturation' => 'article',
                'duree_facturee' => 3,
                'prix_unitaire_ht' => 1000,
                'remise' => 0,
                'taux_tva' => 0,
            ],
        ],
    ], $overrides);
}

it('creates a location and computes totals', function () {
    $deps = createLocationDependencies();

    $response = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps));

    $response->assertCreated();
    $response->assertJsonPath('agence_id', $deps['agence']->id);

    $location = Location::query()->first();
    expect($location)->not->toBeNull();
    expect((float) $location->montant_ht)->toBe(6000.0);
    expect((float) $location->montant_ttc)->toBe(6000.0);
    expect($location->statut)->toBe('en_attente');
    expect($location->lignes)->toHaveCount(1);
});

it('validates a location by creating facture, deducting stock and recording acompte', function () {
    $deps = createLocationDependencies();

    $create = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated();

    $locationId = $create->json('id');

    $validate = $this->actingAs($deps['user'])
        ->putJson("/api/locations/{$locationId}/valider");

    $validate->assertOk();
    $validate->assertJsonPath('location.statut', 'en_cours');

    $location = Location::query()->with('lignes')->findOrFail($locationId);
    expect($location->facture_id)->not->toBeNull();
    expect($location->date_validation)->not->toBeNull();

    $facture = Facture::query()->findOrFail($location->facture_id);
    expect($facture->source_location_id)->toBe($location->id);
    expect($facture->statut)->toBe('validee');
    expect((float) $facture->montant_ttc)->toBe(6000.0);

    $stock = StockParEntrepot::query()->where('article_id', $deps['article']->id)->where('entrepot_id', $deps['agence']->id)->first();
    expect((float) $stock->stock_actuel)->toBe(8.0);

    $paiement = Paiement::query()->where('facture_id', $facture->id)->first();
    expect($paiement)->not->toBeNull();
    expect((float) $paiement->montant)->toBe(2000.0);
    expect($paiement->type_paiement)->toBe('acompte');

    $this->assertDatabaseHas('ligne_locations', [
        'location_id' => $location->id,
        'qte_sortie' => 2,
        'statut_retour' => 'en_location',
    ]);
});

it('registers a partial return and reintegrates stock when decided', function () {
    $deps = createLocationDependencies();
    $location = Location::query()->create(array_merge(locationPayload($deps), [
        'created_by' => $deps['user']->id,
    ]));
    // easier to create through API for consistency
    $location->delete();

    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');

    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $location = Location::query()->with('lignes')->findOrFail($locationId);
    $ligne = $location->lignes->first();

    $response = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/retours", [
            'type_retour' => 'partiel',
            'rapport_reception' => 'Retour partiel',
            'lignes' => [
                [
                    'ligne_location_id' => $ligne->id,
                    'qte_retournee' => 1,
                    'qte_endommagee' => 0,
                    'qte_perdue' => 0,
                    'etat' => 'ok',
                    'decision' => 'reintegrer_stock',
                ],
            ],
        ]);

    $response->assertCreated();

    $location->refresh()->load('lignes');
    expect($location->statut)->toBe('partiellement_retournee');
    expect((float) $location->lignes->first()->qte_retournee_ok)->toBe(1.0);

    $stock = StockParEntrepot::query()->where('article_id', $deps['article']->id)->where('entrepot_id', $deps['agence']->id)->first();
    expect((float) $stock->stock_actuel)->toBe(9.0);
});

it('creates prolongation and generates facture only on explicit action', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $prolongationResponse = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'prorogation',
            'jours_prolongation' => 2,
            'impact_financier' => true,
            'montant_ht' => 1000,
            'montant_tva' => 0,
            'montant_ttc' => 1000,
            'motif' => 'Pluie',
        ])->assertCreated();

    $prolongationId = $prolongationResponse->json('prolongation.id');
    $prolongation = LocationProlongation::query()->findOrFail($prolongationId);
    expect($prolongation->facture_id)->toBeNull();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/facturer")
        ->assertOk();

    $prolongation->refresh();
    expect($prolongation->facture_id)->not->toBeNull();
    $facture = Facture::query()->findOrFail($prolongation->facture_id);
    expect($facture->source_location_id)->toBe($locationId);
    expect((float) $facture->montant_ttc)->toBe(1000.0);
});

it('does not auto-invoice anomaly and allows explicit anomaly invoicing', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $location = Location::query()->with('lignes')->findOrFail($locationId);
    $ligne = $location->lignes->first();

    $retour = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/retours", [
            'type_retour' => 'final',
            'rapport_reception' => 'Chaise cassée',
            'has_anomalie' => true,
            'anomalie_details' => 'Pied cassé',
            'lignes' => [
                [
                    'ligne_location_id' => $ligne->id,
                    'qte_retournee' => 1,
                    'qte_endommagee' => 1,
                    'qte_perdue' => 0,
                    'etat' => 'endommage',
                    'decision' => 'facturer',
                ],
            ],
        ])->assertCreated();

    $retourId = $retour->json('retour.id');
    $retourModel = LocationRetour::query()->findOrFail($retourId);
    expect($retourModel->has_anomalie)->toBeTrue();
    expect($retourModel->facture_anomalie_id)->toBeNull();

    $invoiceCountBefore = Facture::query()->count();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/retours/{$retourId}/facturer-anomalie", [
            'montant_ht' => 500,
            'montant_tva' => 0,
            'montant_ttc' => 500,
            'description' => 'Chaise endommagée',
        ])->assertOk();

    expect(Facture::query()->count())->toBe($invoiceCountBefore + 1);
    $retourModel->refresh();
    expect($retourModel->facture_anomalie_id)->not->toBeNull();
});

it('prevents cancelling a validated location', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/annuler", ['motif_annulation' => 'test'])
        ->assertStatus(422);
});

it('generates a bordereau de livraison from location', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');

    $response = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/generer-bordereau-livraison")
        ->assertCreated();

    $location = Location::query()->findOrFail($locationId);
    expect($location->bordereau_livraison_id)->not->toBeNull();

    $bl = BordereauLivraison::query()->with('articles')->findOrFail($location->bordereau_livraison_id);
    expect($bl->source_location_id)->toBe($location->id);
    expect($bl->client_id)->toBe($location->client_id);
    expect($bl->articles)->toHaveCount(1);

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/generer-bordereau-livraison")
        ->assertOk()
        ->assertJsonPath('message', 'Bordereau de livraison déjà généré.');
});

it('creates a linked prolongation when retour has empechement with days', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $location = Location::query()->with('lignes')->findOrFail($locationId);
    $ligne = $location->lignes->first();

    $response = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/retours", [
            'type_retour' => 'partiel',
            'rapport_reception' => 'Pluie sur site',
            'empechement_type' => 'pluie',
            'empechement_details' => 'Accès impossible',
            'jours_prolongation_empechement' => 2,
            'lignes' => [[
                'ligne_location_id' => $ligne->id,
                'qte_retournee' => 0,
                'qte_endommagee' => 0,
                'qte_perdue' => 0,
                'etat' => 'ok',
                'decision' => 'reintegrer_stock',
            ]],
        ])->assertCreated();

    $retour = LocationRetour::query()->findOrFail($response->json('retour.id'));
    expect($retour->prolongation_id)->not->toBeNull();

    $prolongation = LocationProlongation::query()->findOrFail($retour->prolongation_id);
    expect($prolongation->type)->toBe('prorogation');
    expect((float) $prolongation->jours_prolongation)->toBe(2.0);
    expect((bool) $prolongation->impact_financier)->toBeFalse();
});

it('encaisse and restitue caution on location', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/caution/encaisser")
        ->assertOk()
        ->assertJsonPath('location.statut_caution', 'encaissee');

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/caution/restituer", [
            'montant_caution_retenu' => 1000,
            'motif_retenue_caution' => 'Casse',
        ])
        ->assertOk()
        ->assertJsonPath('location.statut_caution', 'partiellement_restituee');

    $location = Location::query()->findOrFail($locationId);
    expect((float) $location->montant_caution_retenu)->toBe(1000.0);
    expect($location->motif_retenue_caution)->toBe('Casse');
});

it('generates retour pdf', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $location = Location::query()->with('lignes')->findOrFail($locationId);
    $ligne = $location->lignes->first();

    $retourId = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/retours", [
            'type_retour' => 'final',
            'rapport_reception' => 'RAS',
            'lignes' => [[
                'ligne_location_id' => $ligne->id,
                'qte_retournee' => 2,
                'qte_endommagee' => 0,
                'qte_perdue' => 0,
                'etat' => 'ok',
                'decision' => 'reintegrer_stock',
            ]],
        ])->assertCreated()->json('retour.id');

    $response = $this->actingAs($deps['user'])->get("/api/locations/retours/{$retourId}/pdf");
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

it('creates a proforma automatically on location creation with LOCPR code', function () {
    $deps = createLocationDependencies();

    $response = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated();

    $location = Location::query()->with('proforma')->findOrFail($response->json('id'));
    expect($location->proforma_id)->not->toBeNull();
    expect($location->proforma)->not->toBeNull();
    expect($location->proforma->statut)->toBe('en_attente');
    expect($location->proforma->code_proforma)->toStartWith('LOCPR');
    expect($location->proforma->source_location_id)->toBe($location->id);
});

it('validates location by creating FAC invoice, validating proforma and creating BS', function () {
    $deps = createLocationDependencies();

    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');

    $this->actingAs($deps['user'])
        ->putJson("/api/locations/{$locationId}/valider")
        ->assertOk();

    $location = Location::query()->with(['facture', 'proforma'])->findOrFail($locationId);

    expect($location->facture)->not->toBeNull();
    expect($location->facture->code_facture)->toStartWith('LOCFAC');
    expect($location->facture->statut)->toBe('validee');
    expect($location->facture->date_echeance)->not->toBeNull();

    expect($location->proforma)->not->toBeNull();
    expect($location->proforma->statut)->toBe('validee');

    $bs = SortieStock::query()->where('numero_commande', $location->code_location)->first();
    expect($bs)->not->toBeNull();
    expect($bs->numero)->toStartWith('LOCBS');
    expect($bs->statut)->toBe('validee');
    expect($bs->motif)->toBe('Livraison Client');
    expect($bs->lignes)->toHaveCount(1);
});

it('gives generated BC and BL validated status when location is already validated', function () {
    $deps = createLocationDependencies();

    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');

    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/generer-bon-commande")
        ->assertCreated();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/generer-bordereau-livraison")
        ->assertCreated();

    $location = Location::query()->with(['bonCommande', 'bordereauLivraison'])->findOrFail($locationId);
    expect($location->bonCommande)->not->toBeNull();
    expect($location->bonCommande->statut)->toBe('valide');
    expect($location->bordereauLivraison)->not->toBeNull();
    expect($location->bordereauLivraison->statut)->toBe('valide');
});

it('manually terminates a location with motif, return report and stock reintegration', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $location = Location::query()->with('lignes')->findOrFail($locationId);
    $ligne = $location->lignes->first();

    $response = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/terminer", [
            'motif_fin' => 'Fin de contrat anticipée',
            'rapport_global' => 'Tous les articles sont revenus en bon état.',
            'lignes' => [[
                'ligne_location_id' => $ligne->id,
                'qte_retournee' => 2,
                'qte_endommagee' => 0,
                'qte_perdue' => 0,
                'etat' => 'ok',
                'decision' => 'reintegrer_stock',
                'commentaire' => 'RAS',
            ]],
        ])->assertOk();

    $location->refresh();
    expect($location->statut)->toBe('cloturee');
    expect($location->motif_fin)->toBe('Fin de contrat anticipée');
    expect($location->date_fin_effective)->not->toBeNull();

    $stock = StockParEntrepot::query()->where('article_id', $deps['article']->id)->where('entrepot_id', $deps['agence']->id)->first();
    expect((float) $stock->stock_actuel)->toBe(10.0);

    $this->assertDatabaseHas('location_retours', [
        'location_id' => $locationId,
        'type_retour' => 'final',
    ]);
});

it('requires a motif to terminate a location', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $location = Location::query()->with('lignes')->findOrFail($locationId);

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/terminer", [
            'lignes' => [['ligne_location_id' => $location->lignes->first()->id, 'qte_retournee' => 2]],
        ])->assertStatus(422);
});

it('avenant adds articles with immediate stock deduction and new location lines', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'avenant',
            'jours_prolongation' => 0,
            'impact_financier' => true,
            'montant_ht' => 1000,
            'montant_tva' => 0,
            'montant_ttc' => 1000,
            'motif' => 'Ajout de chaises supplémentaires',
            'lignes' => [[
                'article_id' => $deps['article']->id,
                'nom' => 'Chaise',
                'quantite' => 1,
                'type_unite' => 'piece',
                'multiplicateur' => 1,
                'type_article_location' => 'retournable',
                'prix_unitaire_ht' => 1000,
                'taux_tva' => 0,
                'total_ligne_ht' => 1000,
                'total_ligne_ttc' => 1000,
            ]],
        ])->assertCreated();

    $stock = StockParEntrepot::query()->where('article_id', $deps['article']->id)->where('entrepot_id', $deps['agence']->id)->first();
    expect((float) $stock->stock_actuel)->toBe(7.0);

    $location = Location::query()->with('lignes')->findOrFail($locationId);
    expect($location->lignes)->toHaveCount(2);

    $this->assertDatabaseHas('location_prolongations', [
        'location_id' => $locationId,
        'type' => 'avenant',
        'ajoute_articles' => true,
    ]);
});

it('prorogation extends the expected end date', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $before = Location::query()->findOrFail($locationId)->date_fin_prevue;

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'prorogation',
            'jours_prolongation' => 2,
            'impact_financier' => false,
            'motif' => 'Prolongation demandée',
        ])->assertCreated();

    $after = Location::query()->findOrFail($locationId)->date_fin_prevue;
    expect($after->greaterThan($before))->toBeTrue();
});
