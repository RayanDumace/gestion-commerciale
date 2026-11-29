<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\Client;
use App\Models\ModePaiement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('accepts uuid foreign keys when creating a facture', function (): void {
    $user = User::factory()->create();
    $client = Client::factory()->create();
    $agence = Agence::query()->create([
        'identifiant' => 'AG-001',
        'libelle' => 'Agence Test',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Depot 1',
        'tel_1' => '690000000',
        'responsable' => 'Responsable',
        'email' => 'agence@test.local',
    ]);
    $modePaiement = ModePaiement::query()->create([
        'libelle' => 'Espèces',
        'code' => 'ESP',
    ]);
    $article = Article::query()->create([
        'code' => 'ART-F-1',
        'nom' => 'Article Facture',
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/api/factures', [
            'client_type' => 'client',
            'client_uuid' => $client->uuid,
            'agence_uuid' => $agence->uuid,
            'mode_paiement' => 'Espèces',
            'mode_paiement_uuid' => $modePaiement->uuid,
            'articles' => [
                [
                    'article_uuid' => $article->uuid,
                    'nom' => 'Article Facture',
                    'quantite' => 1,
                    'prix_vente_ht' => 1000,
                    'taux_tva' => 0,
                ],
            ],
        ]);

    $response->assertCreated();
    $this->assertDatabaseHas('factures', [
        'client_id' => $client->id,
        'client_uuid' => $client->uuid,
    ]);
});
