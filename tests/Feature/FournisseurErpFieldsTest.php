<?php

use App\Models\Fournisseur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function fournisseurErpPayload(array $overrides = []): array
{
    return array_merge([
        'nom' => 'Alpha Industrie',
        'raison_sociale' => 'Alpha Industrie SARL',
        'abrege' => 'ALPHA',
        'sigle' => 'ALP',
        'forme_juridique' => 'SARL',
        'secteur_activite' => 'Industrie',
        'date_creation_entreprise' => '2010-01-15',
        'categorie_fournisseur' => 'Matières premières',
        'code_fournisseur' => 'FRS-ALPHA-01',
        'nui' => 'NUI-ALPHA',
        'siret' => 'SIRET-ALPHA',
        'rcc' => 'RCC-ALPHA',
        'numero_contribuable' => 'CONTRIB-ALPHA',
        'telephone' => '690000000',
        'telephone_2' => '691000000',
        'whatsapp' => '692000000',
        'fax' => '233000000',
        'email' => 'contact@alpha.test',
        'site_web' => 'https://alpha.test',
        'adresse' => 'Rue des usines',
        'adresse_facturation' => 'BP 1234 Douala',
        'pays' => 'Cameroun',
        'region' => 'Littoral',
        'departement' => 'Wouri',
        'quartier' => 'Akwa',
        'rue' => 'Rue 2',
        'code_postal' => '0000',
        'bp' => 'BP 1234',
        'contact_nom' => 'Jean Dupont',
        'contact_fonction' => 'Directeur commercial',
        'contact_2_nom' => 'Paul Martin',
        'contact_2_tel' => '693000000',
        'contact_2_email' => 'paul@alpha.test',
        'compte_collectif' => '401100',
        'compte_collectif_libelle' => 'Fournisseurs',
        'compte_auxiliaire' => '40110001',
        'mode_paiement' => 'Virement',
        'conditions_paiement' => '30 jours fin de mois',
        'delai_echeance' => 30,
        'escompte_paiement' => 2,
        'penalite_retard' => 1.5,
        'banque' => 'BICEC',
        'rib' => 'RIB-ALPHA',
        'iban' => 'IBAN-ALPHA',
        'numero_compte_bancaire' => 'ACC-ALPHA',
        'plafond_credit' => 500000,
        'statut_credit' => 'limite',
        'blocage_automatique' => true,
        'minimum_commande' => 10000,
        'statut' => 'actif',
        'notes' => 'Fournisseur stratégique',
    ], $overrides);
}

it('creates a supplier with ERP fields', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/achats/fournisseurs', fournisseurErpPayload())
        ->assertCreated();

    expect($response->json('code'))->toStartWith('FOU-');

    $fournisseur = Fournisseur::query()->findOrFail($response->json('id'));

    expect($fournisseur->raison_sociale)->toBe('Alpha Industrie SARL')
        ->and($fournisseur->code_fournisseur)->toBe('FRS-ALPHA-01')
        ->and($fournisseur->categorie_fournisseur)->toBe('Matières premières')
        ->and($fournisseur->siret)->toBe('SIRET-ALPHA')
        ->and($fournisseur->compte_collectif)->toBe('401100')
        ->and($fournisseur->compte_collectif_libelle)->toBe('Fournisseurs')
        ->and($fournisseur->compte_auxiliaire)->toBe('40110001')
        ->and($fournisseur->mode_paiement)->toBe('Virement')
        ->and($fournisseur->contact_fonction)->toBe('Directeur commercial')
        ->and($fournisseur->contact_2_email)->toBe('paul@alpha.test')
        ->and($fournisseur->adresse_facturation)->toBe('BP 1234 Douala')
        ->and((float) $fournisseur->plafond_credit)->toBe(500000.0)
        ->and((float) $fournisseur->minimum_commande)->toBe(10000.0)
        ->and($fournisseur->blocage_automatique)->toBeTrue()
        ->and($fournisseur->statut_credit)->toBe('limite');
});

it('updates the ERP fields of a supplier', function (): void {
    $user = User::factory()->create();
    $fournisseur = Fournisseur::query()->create(fournisseurErpPayload());

    $this->actingAs($user)
        ->putJson("/api/achats/fournisseurs/{$fournisseur->id}", fournisseurErpPayload([
            'nom' => 'Alpha Industrie Modifiée',
            'compte_collectif' => '401200',
            'mode_paiement' => 'Espèces',
            'statut_credit' => 'bloque',
            'blocage_automatique' => false,
        ]))
        ->assertOk();

    $fournisseur->refresh();

    expect($fournisseur->nom)->toBe('Alpha Industrie Modifiée')
        ->and($fournisseur->compte_collectif)->toBe('401200')
        ->and($fournisseur->mode_paiement)->toBe('Espèces')
        ->and($fournisseur->statut_credit)->toBe('bloque')
        ->and($fournisseur->blocage_automatique)->toBeFalse();
});

it('filters suppliers by search, status and category', function (): void {
    $user = User::factory()->create();

    Fournisseur::query()->create(fournisseurErpPayload([
        'nom' => 'Alpha Industrie',
        'abrege' => 'ALPHA',
        'categorie_fournisseur' => 'Matières premières',
    ]));
    Fournisseur::query()->create(fournisseurErpPayload([
        'nom' => 'Beta Services',
        'abrege' => 'BETA',
        'code_fournisseur' => 'FRS-BETA-01',
        'categorie_fournisseur' => 'Services',
        'statut' => 'inactif',
    ]));
    Fournisseur::query()->create(fournisseurErpPayload([
        'nom' => 'Gamma Logistique',
        'abrege' => 'GAMMA',
        'code_fournisseur' => 'FRS-GAMMA-01',
        'categorie_fournisseur' => 'Transport',
    ]));

    $this->actingAs($user)
        ->getJson('/api/achats/fournisseurs?search=BETA')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nom', 'Beta Services');

    $this->actingAs($user)
        ->getJson('/api/achats/fournisseurs?categorie=Transport')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nom', 'Gamma Logistique');

    $this->actingAs($user)
        ->getJson('/api/achats/fournisseurs?statut=inactif')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nom', 'Beta Services');
});

it('returns supplier statistics and form data', function (): void {
    $user = User::factory()->create();

    Fournisseur::query()->create(fournisseurErpPayload([
        'nom' => 'Alpha Industrie',
        'categorie_fournisseur' => 'Matières premières',
    ]));
    Fournisseur::query()->create(fournisseurErpPayload([
        'nom' => 'Beta Services',
        'code_fournisseur' => 'FRS-BETA-01',
        'categorie_fournisseur' => 'Services',
        'statut' => 'inactif',
        'solde' => 250000,
    ]));

    $this->actingAs($user)
        ->getJson('/api/achats/fournisseurs/stats')
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('actifs', 1)
        ->assertJsonPath('inactifs', 1)
        ->assertJsonPath('solde_total', 250000);

    $this->actingAs($user)
        ->getJson('/api/achats/fournisseurs/form-data')
        ->assertOk()
        ->assertJsonStructure([
            'villes',
            'modes_paiement',
            'categories',
        ])
        ->assertJsonFragment(['Matières premières'])
        ->assertJsonFragment(['Services']);
});

it('rejects duplicate supplier codes', function (): void {
    $user = User::factory()->create();
    $fournisseur = Fournisseur::query()->create(fournisseurErpPayload());

    $this->actingAs($user)
        ->postJson('/api/achats/fournisseurs', fournisseurErpPayload([
            'code' => $fournisseur->code,
            'code_fournisseur' => $fournisseur->code_fournisseur,
            'compte_auxiliaire' => '40110099',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code', 'code_fournisseur']);
});

it('rejects duplicate supplier auxiliary accounts', function (): void {
    $user = User::factory()->create();
    Fournisseur::query()->create(fournisseurErpPayload());

    $this->actingAs($user)
        ->postJson('/api/achats/fournisseurs', fournisseurErpPayload([
            'code' => 'FOU-000099',
            'code_fournisseur' => 'FRS-OTHER-01',
            'nom' => 'Beta Industrie',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['compte_auxiliaire']);
});
