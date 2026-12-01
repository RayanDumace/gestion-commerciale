<?php

use App\Models\Agence;
use App\Models\Client;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\SuiviCreance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerContexteTypeCreance(): array
{
    $user = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);

    $agence = Agence::query()->create([
        'identifiant' => 'AG-TYPE',
        'libelle' => 'AGENCE TYPE CREANCE',
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-TYPE',
        'tel_1' => '600000001',
        'responsable' => 'Responsable',
        'statut' => 'active',
    ]);

    $client = Client::query()->create([
        'code' => 'CLI-TYPE',
        'nom' => 'Client Type Créance',
        'type' => 'societe',
        'categorie' => 'taxable',
        'delai_echeance' => 30,
    ]);

    return [$user, $agence, $client];
}

it('classe les créances par origine et filtre sur le type demandé', function (): void {
    [$user, $agence, $client] = creerContexteTypeCreance();

    $factureLocation = Facture::query()->create([
        'code_facture' => 'LOCFAC-TYPE-001',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'source_location_id' => 1,
        'total_ttc' => 500000,
        'montant_ttc' => 500000,
        'acompte' => 0,
        'date_facture' => now()->subDays(10)->toDateString(),
        'date_echeance' => now()->addDays(20)->toDateString(),
        'statut' => 'validee',
    ]);

    $factureVente = Facture::query()->create([
        'code_facture' => 'FAC-TYPE-VENTE',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'total_ttc' => 300000,
        'montant_ttc' => 300000,
        'acompte' => 0,
        'date_facture' => now()->subDays(10)->toDateString(),
        'date_echeance' => now()->addDays(20)->toDateString(),
        'statut' => 'validee',
    ]);

    $fvdManuelle = FactureVenteDirect::query()->create([
        'code_facture' => 'BZFA-TYPE-MANU',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'acheteur' => $client->nom,
        'vendeur' => 'Vendeur test',
        'mode_paiement' => 'Crédit',
        'type_document' => 'creance_manuelle',
        'date_facture' => now()->subDays(10)->toDateString(),
        'date_echeance' => now()->addDays(20)->toDateString(),
        'statut' => 'validée',
        'total_ht' => 100000,
        'total_ttc' => 119000,
        'montant_ht' => 100000,
        'montant_ttc' => 119000,
    ]);

    SuiviCreance::query()->create([
        'reference' => 'SC-TYPE-MANU',
        'facture_id' => $fvdManuelle->id,
        'client_id' => $client->id,
        'montant_initial' => 119000,
        'acompte_initial' => 0,
        'montant_restant' => 119000,
        'statut_suivi' => 'actif',
    ]);

    expect($factureLocation->source_location_id)->not->toBeNull()
        ->and($factureVente->source_location_id)->toBeNull();

    $this->actingAs($user)->getJson('/api/factures/creances/liste')
        ->assertOk()
        ->assertJsonPath('pagination.total', 3)
        ->assertJsonFragment(['numero_facture' => 'LOCFAC-TYPE-001', 'type_creance' => 'location'])
        ->assertJsonFragment(['numero_facture' => 'FAC-TYPE-VENTE', 'type_creance' => 'vente'])
        ->assertJsonFragment(['numero_facture' => 'BZFA-TYPE-MANU', 'type_creance' => 'manuelle']);

    $this->actingAs($user)->getJson('/api/factures/creances/liste?type_creance=location')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1)
        ->assertJsonPath('statistiques.nombre_echeances', 1)
        ->assertJsonFragment(['numero_facture' => 'LOCFAC-TYPE-001', 'type_creance' => 'location'])
        ->assertJsonMissing(['numero_facture' => 'FAC-TYPE-VENTE'])
        ->assertJsonMissing(['numero_facture' => 'BZFA-TYPE-MANU']);

    $this->actingAs($user)->getJson('/api/factures/creances/liste?type_creance=vente')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1)
        ->assertJsonFragment(['numero_facture' => 'FAC-TYPE-VENTE', 'type_creance' => 'vente'])
        ->assertJsonMissing(['numero_facture' => 'LOCFAC-TYPE-001']);

    $this->actingAs($user)->getJson('/api/factures/creances/liste?type_creance=manuelle')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1)
        ->assertJsonFragment(['numero_facture' => 'BZFA-TYPE-MANU', 'type_creance' => 'manuelle'])
        ->assertJsonMissing(['numero_facture' => 'LOCFAC-TYPE-001']);

    $this->actingAs($user)->getJson('/api/factures/creances/liste?type_creance=inconnu')
        ->assertOk()
        ->assertJsonPath('pagination.total', 0)
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('statistiques.nombre_echeances', 0);
});

it('retrouve une facture issue de location via le filtre type_creance', function (): void {
    [$user, $agence, $client] = creerContexteTypeCreance();

    Facture::query()->create([
        'code_facture' => 'LOCFAC-REEL-001',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'reference_externe' => 'LOC-REEL-001',
        'source_location_id' => 99,
        'total_ttc' => 200000,
        'montant_ttc' => 200000,
        'acompte' => 0,
        'date_facture' => now()->toDateString(),
        'date_echeance' => now()->addDays(30)->toDateString(),
        'statut' => 'validee',
    ]);

    $this->actingAs($user)->getJson('/api/factures/creances/liste?type_creance=location&code_facture=LOCFAC-REEL-001')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1)
        ->assertJsonFragment([
            'numero_facture' => 'LOCFAC-REEL-001',
            'type_creance' => 'location',
            'source' => 'factures',
        ]);
});
