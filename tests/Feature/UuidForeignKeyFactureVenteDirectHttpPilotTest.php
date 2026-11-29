<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('accepts uuid foreign keys when creating a facture vente direct', function (): void {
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
    $article = Article::query()->create([
        'code' => 'SVC-FVD-1',
        'nom' => 'Service Test',
        'type' => 'service',
        'actif' => true,
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/vente-articles', [
            'client_id' => null,
            'client_uuid' => $client->uuid,
            'acheteur' => 'Acheteur Test',
            'vendeur' => 'Vendeur Test',
            'agence_uuid' => $agence->uuid,
            'articles' => [
                [
                    'article_uuid' => $article->uuid,
                    'nom' => 'Service Test',
                    'quantite' => 1,
                    'prix_vente_ht' => 1000,
                ],
            ],
        ]);

    $response->assertSuccessful();
    $this->assertDatabaseHas('facture_vente_directs', [
        'client_id' => $client->id,
        'client_uuid' => $client->uuid,
        'agence_id' => $agence->id,
        'agence_uuid' => $agence->uuid,
    ]);
});

it('accepts mode_paiement_uuid when paying a facture vente direct', function (): void {
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'identifiant' => 'AG-002',
        'libelle' => 'Agence Test 2',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Depot 1',
        'tel_1' => '690000001',
        'responsable' => 'Responsable',
        'email' => 'agence2@test.local',
    ]);
    $modePaiement = \App\Models\ModePaiement::query()->create([
        'libelle' => 'Espèces',
        'code' => 'ESP',
    ]);
    $facture = \App\Models\FactureVenteDirect::query()->create([
        'code_facture' => 'FVD-TEST-001',
        'type_facture' => 'proforma',
        'type_document' => 'proforma',
        'agence_id' => $agence->id,
        'acheteur' => 'Acheteur',
        'vendeur' => 'Vendeur',
        'mode_paiement' => 'Crédit',
        'date_facture' => now(),
        'date_echeance' => now()->addDays(30),
        'statut' => 'validée',
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'total_ttc' => 1000,
        'montant_ttc' => 1000,
        'acompte' => 0,
        'remise' => 0,
        'escompte' => 0,
        'tva' => 0,
        'precompte' => 0,
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/factures-vente-direct/paiement', [
            'creance_uuid' => $facture->uuid,
            'montant' => 500,
            'mode_paiement_uuid' => $modePaiement->uuid,
            'date_paiement' => now()->toDateString(),
        ]);

    $response->assertSuccessful();
});

it('accepts caisse_uuid when validating a facture vente direct', function (): void {
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'identifiant' => 'AG-003',
        'libelle' => 'Agence Valider',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Depot 1',
        'tel_1' => '690000003',
        'responsable' => 'Responsable',
        'email' => 'agence3@test.local',
    ]);
    $caisse = \App\Models\Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'Caisse Valider',
        'statut' => 'active',
    ]);
    $caissier = \App\Models\Caissier::query()->create([
        'nom' => 'Val',
        'prenom' => 'Caissier',
        'email' => 'caissier3@test.local',
        'telephone' => '690000013',
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'date_affectation' => now()->toDateString(),
    ]);
    $caisse->caissiers()->attach($caissier->uuid);

    $facture = \App\Models\FactureVenteDirect::query()->create([
        'code_facture' => 'FVD-VAL-001',
        'type_facture' => 'vente_direct',
        'type_document' => 'bon_livraison',
        'agence_id' => $agence->id,
        'acheteur' => 'Acheteur',
        'vendeur' => 'Vendeur',
        'mode_paiement' => 'espece',
        'date_facture' => now(),
        'statut' => 'en_attente',
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'total_ttc' => 1000,
        'montant_ttc' => 1000,
        'acompte' => 0,
        'remise' => 0,
        'escompte' => 0,
        'tva' => 0,
        'precompte' => 0,
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson("/factures/{$facture->id}/valider", [
            'caisse_uuid' => $caisse->uuid,
        ]);

    $response->assertSuccessful();
});
