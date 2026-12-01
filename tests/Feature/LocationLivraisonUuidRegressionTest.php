<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\Client;
use App\Models\Location;
use App\Models\ModePaiement;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a location from uuid-only foreign keys', function (): void {
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'libelle' => 'Agence UUID',
        'identifiant' => 'AGUUID',
        'ville' => 'Douala',
        'localisation' => 'Akwa',
        'depot' => 'Depot UUID',
        'tel_1' => '690000099',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);
    $client = Client::query()->create([
        'code' => 'CLI-UUID-001',
        'nom' => 'Client UUID',
        'type' => 'comptoire',
        'adresse' => 'Akwa',
        'telephone' => '690000098',
    ]);
    $article = Article::query()->create([
        'code' => 'ART-UUID-001',
        'nom' => 'Table UUID',
        'prix_vente_ht' => 500,
        'prix_vente' => 500,
        'unite' => 'piece',
        'actif' => true,
    ]);
    StockParEntrepot::query()->create([
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 5,
        'stock_min' => 0,
        'stock_max' => 100,
        'seuil_alerte' => 0,
    ]);
    $modePaiement = ModePaiement::query()->create([
        'libelle' => 'Espèces UUID',
    ]);

    $response = $this->actingAs($user)->postJson('/api/locations', [
        'client_type' => 'client',
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'mode_paiement_uuid' => $modePaiement->uuid,
        'date_location' => now()->toDateString(),
        'date_debut' => now()->toDateTimeString(),
        'date_fin_prevue' => now()->addDays(2)->toDateTimeString(),
        'mode_facturation' => 'par_article',
        'lignes' => [[
            'article_uuid' => $article->uuid,
            'nom' => 'Table UUID',
            'quantite' => 1,
            'type_unite' => 'piece',
            'type_article_location' => 'retournable',
            'prix_unitaire_ht' => 500,
            'taux_tva' => 0,
        ]],
    ])->assertCreated();

    $location = Location::query()->with('lignes')->findOrFail($response->json('id'));

    expect($location->client_id)->toBe($client->id)
        ->and($location->agence_id)->toBe($agence->id)
        ->and($location->lignes->first()->article_id)->toBe($article->id);
});
