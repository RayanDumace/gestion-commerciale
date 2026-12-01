<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\BordereauLivraison;
use App\Models\Client;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\Location;
use App\Models\LocationProlongation;
use App\Models\LocationRetour;
use App\Models\ModePaiement;
use App\Models\Paiement;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\SuiviCreance;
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

it('stores a free-text city on a location', function () {
    $deps = createLocationDependencies();

    $response = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps, ['ville_libre' => 'Kribi']))
        ->assertCreated();

    $response->assertJsonPath('ville_libre', 'Kribi');
    $this->assertDatabaseHas('locations', [
        'id' => $response->json('id'),
        'ville_libre' => 'Kribi',
    ]);
});

it('requires rental dates with a coherent period', function () {
    $deps = createLocationDependencies();

    $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps, ['date_debut' => null]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['date_debut']);

    $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps, [
            'date_debut' => now()->toDateTimeString(),
            'date_fin_prevue' => now()->subDay()->toDateTimeString(),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['date_fin_prevue']);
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

it('creates a prolongation en attente then applies it and allows invoicing', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $dateAvant = Location::query()->findOrFail($locationId)->date_fin_prevue;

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
    expect($prolongation->statut)->toBe('en_attente');
    expect($prolongation->facture_id)->toBeNull();
    expect($prolongation->date_validation)->toBeNull();

    $location = Location::query()->findOrFail($locationId);
    expect($location->date_fin_prevue->equalTo($dateAvant))->toBeTrue();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/facturer")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('statut');

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/appliquer")
        ->assertOk();

    $prolongation->refresh();
    $location->refresh();
    expect($prolongation->statut)->toBe('validee');
    expect($prolongation->date_validation)->not->toBeNull();
    expect($location->date_fin_prevue->greaterThan($dateAvant))->toBeTrue();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/facturer")
        ->assertOk();

    $prolongation->refresh();
    expect($prolongation->facture_id)->not->toBeNull();
    $facture = Facture::query()->findOrFail($prolongation->facture_id);
    expect($facture->source_location_id)->toBe($locationId);
    expect((float) $facture->montant_ttc)->toBe(1000.0);
    expect($facture->reference_externe)
        ->toBe($location->code_location.'-PROLONGATION-'.$prolongation->code_prolongation)
        ->toContain($location->code_location.'-PROLONGATION');
});

it('appliquer une prolongation à impact financier crée une créance et met à jour le montant de la location', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $montantAvant = (float) Location::query()->findOrFail($locationId)->montant_ttc;

    $prolongationId = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'prorogation',
            'jours_prolongation' => 1,
            'impact_financier' => true,
            'montant_ht' => 2000,
            'montant_ttc' => 2000,
            'motif' => 'Supplément',
        ])->assertCreated()
        ->json('prolongation.id');

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/appliquer")
        ->assertOk();

    $prolongation = LocationProlongation::query()->findOrFail($prolongationId);
    expect($prolongation->statut)->toBe('validee');
    expect($prolongation->code_prolongation)->toContain('PRL-');

    // Montant de la location mis à jour
    $location = Location::query()->findOrFail($locationId);
    expect((float) $location->montant_ttc)->toBe($montantAvant + 2000.0);

    // Créance créée : FactureVenteDirect + SuiviCreance type location, référence location + suffixe
    $referenceAttendue = $location->code_location.'-PROLONGATION-'.$prolongation->code_prolongation;
    $factureCreance = FactureVenteDirect::query()->where('reference_externe', $referenceAttendue)->first();
    expect($factureCreance)->not->toBeNull();
    expect($factureCreance->type_document)->toBe('Sur location');
    expect((float) $factureCreance->montant_ttc)->toBe(2000.0);

    $creance = SuiviCreance::query()->where('reference', $referenceAttendue)->first();
    expect($creance)->not->toBeNull();
    expect((float) $creance->montant_restant)->toBe(2000.0);
    expect($creance->statut_suivi)->toBe('actif');
});

it('modifie une prolongation en attente avant application', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $prolongationId = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'prorogation',
            'jours_prolongation' => 1,
            'impact_financier' => true,
            'montant_ht' => 1000,
            'montant_ttc' => 1000,
            'motif' => 'Initial',
        ])->assertCreated()
        ->json('prolongation.id');

    $this->actingAs($deps['user'])
        ->putJson("/api/locations/prolongations/{$prolongationId}", [
            'type' => 'prorogation',
            'jours_prolongation' => 3,
            'impact_financier' => true,
            'montant_ht' => 2000,
            'montant_ttc' => 2000,
            'motif' => 'Corrigé',
        ])->assertOk();

    $prolongation = LocationProlongation::query()->findOrFail($prolongationId);
    expect($prolongation->statut)->toBe('en_attente');
    expect((int) $prolongation->jours_prolongation)->toBe(3);
    expect((float) $prolongation->montant_ttc)->toBe(2000.0);
    expect($prolongation->motif)->toBe('Corrigé');

    // Location non impactée tant que non appliquée
    expect(Location::query()->findOrFail($locationId)->montant_ttc)
        ->not->toBeNull();
});

it('refuse d’appliquer deux fois la même prolongation', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $prolongationId = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'prorogation',
            'jours_prolongation' => 1,
            'impact_financier' => false,
            'motif' => 'Test double application',
        ])->assertCreated()
        ->json('prolongation.id');

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/appliquer")
        ->assertOk();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/appliquer")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('statut');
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

it('supprime une location non validée avec ses lignes et son proforma', function () {
    $deps = createLocationDependencies();

    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');

    $location = Location::query()->with(['lignes', 'proforma'])->findOrFail($locationId);
    $ligneId = $location->lignes->first()->id;
    $proformaId = $location->proforma_id;

    $this->actingAs($deps['user'])
        ->deleteJson("/api/locations/{$locationId}")
        ->assertOk()
        ->assertJsonPath('message', 'Location supprimée avec succès.');

    $this->assertDatabaseMissing('locations', ['id' => $locationId]);
    $this->assertDatabaseMissing('ligne_locations', ['id' => $ligneId]);
    if ($proformaId) {
        $this->assertDatabaseMissing('proformas', ['id' => $proformaId]);
    }
});

it('refuse de supprimer une location validée ou en cours', function () {
    $deps = createLocationDependencies();

    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');

    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $this->actingAs($deps['user'])
        ->deleteJson("/api/locations/{$locationId}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('statut');

    $this->assertDatabaseHas('locations', ['id' => $locationId, 'statut' => 'en_cours']);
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

it('avenant waits for application before deducting stock and adding location lines', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $prolongationId = $this->actingAs($deps['user'])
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
        ])->assertCreated()
        ->json('prolongation.id');

    $stock = StockParEntrepot::query()->where('article_id', $deps['article']->id)->where('entrepot_id', $deps['agence']->id)->first();
    expect((float) $stock->stock_actuel)->toBe(8.0);

    $location = Location::query()->with('lignes')->findOrFail($locationId);
    expect($location->lignes)->toHaveCount(1);

    $this->assertDatabaseHas('location_prolongations', [
        'id' => $prolongationId,
        'location_id' => $locationId,
        'type' => 'avenant',
        'ajoute_articles' => true,
        'statut' => 'en_attente',
    ]);

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/appliquer")
        ->assertOk();

    $stock->refresh();
    expect((float) $stock->stock_actuel)->toBe(7.0);

    $location->refresh()->load('lignes');
    expect($location->lignes)->toHaveCount(2);

    // Sortie de stock créée pour les articles ajoutés par l'avenant
    $prolongation = LocationProlongation::query()->findOrFail($prolongationId);
    $sortie = SortieStock::query()->where('numero', $prolongation->code_prolongation)->first();
    expect($sortie)->not->toBeNull();
    expect($sortie->statut)->toBe('validee');
    expect($sortie->lignes()->count())->toBeGreaterThan(0);
    expect((int) $sortie->lignes()->sum('quantite'))->toBe(1);
});

it('prorogation only extends the expected end date after application', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();
    $before = Location::query()->findOrFail($locationId)->date_fin_prevue;

    $prolongationId = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'prorogation',
            'jours_prolongation' => 2,
            'impact_financier' => false,
            'motif' => 'Prolongation demandée',
        ])->assertCreated()
        ->json('prolongation.id');

    $unchanged = Location::query()->findOrFail($locationId)->date_fin_prevue;
    expect($unchanged->equalTo($before))->toBeTrue();

    $this->actingAs($deps['user'])
        ->postJson("/api/locations/prolongations/{$prolongationId}/appliquer")
        ->assertOk();

    $after = Location::query()->findOrFail($locationId)->date_fin_prevue;
    expect($after->greaterThan($before))->toBeTrue();
});

it('commande locations:reparer-prolongations corrige les données existantes', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $location = Location::query()->findOrFail($locationId);
    $core = (string) preg_replace('/^LOC-?/i', '', $location->code_location);
    $montantAvant = (float) $location->montant_ttc;

    // Simuler une prolongation appliquée à impact financier, ancienne numérotation, sans créance
    LocationProlongation::create([
        'code_prolongation' => 'PRL-261130185056-0001',
        'location_id' => $locationId,
        'type' => 'prorogation',
        'reference_location' => $location->code_location,
        'date_fin_avant' => $location->date_fin_prevue,
        'date_fin_apres' => $location->date_fin_prevue->copy()->addDays(1),
        'jours_prolongation' => 1,
        'impact_financier' => true,
        'montant_ht' => 2000,
        'montant_tva' => 0,
        'montant_ttc' => 2000,
        'statut' => 'validee',
        'date_validation' => now(),
    ]);

    $this->artisan('locations:reparer-prolongations', ['--location' => $locationId, '--montant-base' => $montantAvant])
        ->assertSuccessful();

    $prolongation = LocationProlongation::query()->where('location_id', $locationId)->where('montant_ttc', 2000)->first();
    expect($prolongation)->not->toBeNull();
    expect($prolongation->code_prolongation)->toBe('PRL-'.$core);
    expect($prolongation->facture_id)->not->toBeNull();

    $reference = $location->code_location.'-PROLONGATION-'.$prolongation->code_prolongation;
    expect(FactureVenteDirect::query()->where('reference_externe', $reference)->exists())->toBeTrue();
    expect(SuiviCreance::query()->where('reference', $reference)->exists())->toBeTrue();

    $location->refresh();
    expect((float) $location->montant_ttc)->toBe($montantAvant + 2000.0);
});

it('utilise date_echeance de la location (échéance pour solder) pour la créance, pas la période de location', function () {
    $deps = createLocationDependencies();
    $echeance = now()->addDays(45)->toDateString();

    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps, ['date_echeance' => $echeance]))
        ->assertCreated()
        ->json('id');

    $location = Location::query()->findOrFail($locationId);
    expect($location->date_echeance->toDateString())->toBe($echeance);

    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $facture = Facture::query()->where('source_location_id', $locationId)->where('code_facture', 'like', 'LOCFAC-%')->first();
    expect($facture)->not->toBeNull();
    expect($facture->date_echeance->toDateString())->toBe($echeance);
    expect($facture->date_echeance->toDateString())->not->toBe($location->date_fin_prevue->toDateString());
});

it('prolongation à impact financier permet de préciser l’échéance pour solder sa créance à part', function () {
    $deps = createLocationDependencies();
    $locationId = $this->actingAs($deps['user'])
        ->postJson('/api/locations', locationPayload($deps))
        ->assertCreated()
        ->json('id');
    $this->actingAs($deps['user'])->putJson("/api/locations/{$locationId}/valider")->assertOk();

    $echeance = now()->addDays(15)->toDateString();

    $prolongationId = $this->actingAs($deps['user'])
        ->postJson("/api/locations/{$locationId}/prolongations", [
            'type' => 'prorogation',
            'jours_prolongation' => 1,
            'impact_financier' => true,
            'montant_ht' => 3000,
            'montant_ttc' => 3000,
            'date_echeance' => $echeance,
            'motif' => 'Supplément',
        ])->assertCreated()
        ->json('prolongation.id');

    expect(LocationProlongation::query()->findOrFail($prolongationId)->date_echeance->toDateString())->toBe($echeance);

    $this->actingAs($deps['user'])->postJson("/api/locations/prolongations/{$prolongationId}/appliquer")->assertOk();

    $prolongation = LocationProlongation::query()->findOrFail($prolongationId);
    $reference = $prolongation->location->code_location.'-PROLONGATION-'.$prolongation->code_prolongation;
    $creance = FactureVenteDirect::query()->where('code_facture', $reference)->first();
    expect($creance)->not->toBeNull();
    expect($creance->date_echeance->toDateString())->toBe($echeance);
});
