<?php

use App\Models\Client;
use App\Models\Fournisseur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exports the clients plan tiers as CSV with accounting ventilation', function (): void {
    $user = User::factory()->create();

    Client::factory()->create([
        'code' => 'CLI-ALPHA',
        'nom' => 'Alpha Client',
        'compte_collectif' => '411100',
        'compte_collectif_libelle' => 'Clients locaux',
        'solde' => 1500,
        'statut_client' => 'actif',
        'nui' => 'NUI-ALPHA',
        'telephone' => '690000001',
    ]);

    Client::factory()->create([
        'code' => 'CLI-BETA',
        'nom' => 'Beta Client',
        'compte_collectif' => '416000',
        'compte_collectif_libelle' => 'Clients douteux',
        'solde' => -250,
        'statut_client' => 'inactif',
        'nui' => 'NUI-BETA',
        'telephone' => '690000002',
    ]);

    $response = $this->actingAs($user)->get(
        '/export/plan-tiers/clients.csv?mode=auxiliaire&inclure_inactifs=1&inclure_solde_zero=1'
    );

    $response->assertOk();

    $contenu = $response->streamedContent();

    expect($contenu)
        ->toStartWith("\xEF\xBB\xBF")
        ->toContain('Type de ligne')
        ->toContain('Compte collectif')
        ->toContain('411100')
        ->toContain('Clients locaux')
        ->toContain('Alpha Client')
        ->toContain('416000')
        ->toContain('Beta Client')
        ->toContain('Sous-total')
        ->toContain('Total général')
        ->toContain('1500,00')
        ->toContain('250,00');
});

it('excludes inactive and zero-balance clients according to the export filters', function (): void {
    $user = User::factory()->create();

    Client::factory()->create([
        'code' => 'CLI-ACTIF',
        'nom' => 'Client Actif',
        'solde' => 100,
        'statut_client' => 'actif',
    ]);

    Client::factory()->create([
        'code' => 'CLI-INACTIF',
        'nom' => 'Client Inactif',
        'solde' => 50,
        'statut_client' => 'inactif',
    ]);

    Client::factory()->create([
        'code' => 'CLI-ZERO',
        'nom' => 'Client Solde Zero',
        'solde' => 0,
        'statut_client' => 'actif',
    ]);

    $parDefaut = $this->actingAs($user)
        ->get('/export/plan-tiers/clients.csv?mode=liste')
        ->streamedContent();

    expect($parDefaut)
        ->toContain('Client Actif')
        ->toContain('Client Solde Zero')
        ->not->toContain('Client Inactif');

    $sansSoldeZero = $this->actingAs($user)
        ->get('/export/plan-tiers/clients.csv?mode=liste&inclure_solde_zero=0')
        ->streamedContent();

    expect($sansSoldeZero)
        ->toContain('Client Actif')
        ->not->toContain('Client Solde Zero')
        ->not->toContain('Client Inactif');
});

it('matches export clients case-insensitively in the plan tiers export', function (): void {
    $user = User::factory()->create();

    Client::factory()->create([
        'nom' => 'Client Export Majuscule',
        'categorie' => 'EXPORTS',
        'solde' => 100,
        'statut_client' => 'actif',
    ]);

    Client::factory()->create([
        'nom' => 'Client Taxable Local',
        'categorie' => 'taxable',
        'solde' => 200,
        'statut_client' => 'actif',
    ]);

    $contenu = $this->actingAs($user)
        ->get('/export/plan-tiers/clients.csv?mode=liste&categorie=export')
        ->streamedContent();

    expect($contenu)
        ->toContain('Client Export Majuscule')
        ->not->toContain('Client Taxable Local');
});

it('exports the suppliers plan tiers as CSV by applying the screen filters', function (): void {
    $user = User::factory()->create();

    Fournisseur::query()->create([
        'nom' => 'Alpha Fournisseur',
        'categorie_fournisseur' => 'Matières premières',
        'compte_collectif' => '401100',
        'compte_collectif_libelle' => 'Fournisseurs locaux',
        'solde' => 5000,
        'statut' => 'actif',
        'nui' => 'NUI-FOU-ALPHA',
    ]);

    Fournisseur::query()->create([
        'nom' => 'Beta Fournisseur',
        'categorie_fournisseur' => 'Services',
        'compte_collectif' => '401200',
        'compte_collectif_libelle' => 'Fournisseurs services',
        'solde' => 2000,
        'statut' => 'actif',
        'nui' => 'NUI-FOU-BETA',
    ]);

    $response = $this->actingAs($user)->get(
        '/export/plan-tiers/fournisseurs.csv?mode=auxiliaire&inclure_inactifs=1&categorie=Matières%20premières'
    );

    $response->assertOk();

    $contenu = $response->streamedContent();

    expect($contenu)
        ->toContain('Alpha Fournisseur')
        ->toContain('401100')
        ->toContain('Fournisseurs locaux')
        ->toContain('Sous-total')
        ->not->toContain('Beta Fournisseur');
});

it('generates the PDF plan tiers for clients and suppliers', function (): void {
    $user = User::factory()->create();

    Client::factory()->create([
        'code' => 'CLI-PDF',
        'nom' => 'Client PDF',
        'compte_collectif' => '411100',
        'solde' => 750,
        'statut_client' => 'actif',
    ]);

    Fournisseur::query()->create([
        'nom' => 'Fournisseur PDF',
        'compte_collectif' => '401100',
        'solde' => 1200,
        'statut' => 'actif',
    ]);

    $clients = $this->actingAs($user)->get('/export/plan-tiers/clients.pdf?mode=auxiliaire');
    $clients->assertOk();
    expect($clients->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $clients->getContent(), 0, 4))->toBe('%PDF');

    $fournisseurs = $this->actingAs($user)->get('/export/plan-tiers/fournisseurs.pdf?mode=liste&inclure_inactifs=1');
    $fournisseurs->assertOk();
    expect($fournisseurs->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $fournisseurs->getContent(), 0, 4))->toBe('%PDF');
});

it('rejects an invalid plan tiers export mode', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/export/plan-tiers/clients.csv?mode=invalide')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['mode']);
});
