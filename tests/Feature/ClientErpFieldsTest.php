<?php

use App\Models\Client;
use App\Models\User;
use App\Models\Ville;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('enregistre les champs ERP lors de la création dun client', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'code' => 'VILLE-ERP001',
        'nom' => 'Douala',
        'pays' => 'Cameroun',
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => '4111CLIERP',
            'code_client' => 'CLI-ERP-001',
            'nom' => 'Client ERP',
            'raison_sociale' => 'Client ERP SARL',
            'sigle' => 'CERP',
            'type' => 'societe',
            'forme_juridique' => 'SARL',
            'secteur_activite' => 'Commerce',
            'date_creation_entreprise' => '2015-03-12',
            'capital_social' => 5000000,
            'categorie' => 'taxable',
            'adresse' => 'Rue des Essais',
            'ville_uuid' => $ville->uuid,
            'pays' => 'Cameroun',
            'region' => 'Littoral',
            'departement' => 'Wouri',
            'quartier' => 'Bonanjo',
            'rue' => 'Avenue de la Liberté',
            'code_postal' => '00237',
            'telephone' => '677000111',
            'telephone_2' => '699000222',
            'whatsapp' => '699000222',
            'email' => 'contact@cerp.test',
            'site_web' => 'https://cerp.test',
            'nui' => 'NUI-ERP001',
            'siret' => '12345678900012',
            'numero_contribuable' => 'M031234567890',
            'rcc' => 'RC/DLA/2015/B/1234',
            'num_cnps' => 'CNPS-1234',
            'statut_client' => 'prospect',
            'langue' => 'fr',
            'devise' => 'XAF',
            'reference_externe' => 'EXT-001',
            'compte_collectif' => '41110000',
            'compte_collectif_libelle' => 'Clients collectifs',
            'notes_internes' => 'Client à suivre.',
            'nom_contact' => 'Jean Dupont',
            'contact_fonction' => 'Directeur achats',
            'tel_contact' => '677000333',
            'mail_contact' => 'jean@cerp.test',
            'contact_2_nom' => 'Marie Ngono',
            'contact_2_tel' => '699000444',
            'contact_2_email' => 'marie@cerp.test',
            'adresse_facturation' => 'BP 1234 Douala',
            'coordonnees_gps' => '4.0511, 9.7679',
            'tarif_categorie' => 'gros',
            'type_remise' => 'pourcentage',
            'remise_max' => 10,
            'majoration' => 2,
            'mode_paiement' => 'virement',
            'devise_tarif' => 'XAF',
            'incoterm' => 'FOB',
            'minimum_commande' => 100000,
            'franco_de_port' => true,
            'grille_tarifaire' => 'GRILLE-2026',
            'solde' => 25000,
            'solde_actuel' => 20000,
            'encours' => 15000,
            'delai_echeance' => 45,
            'credit' => 1000000,
            'credit_utilise' => 250000,
            'plafond_credit' => 1500000,
            'statut_credit' => 'suspendu',
            'blocage_automatique' => true,
            'mode_reglement' => 'virement',
            'conditions_paiement' => '30% à la commande',
            'escompte_paiement' => 2,
            'penalite_retard' => 1.5,
            'banque' => 'Afriland First Bank',
            'rib' => 'RIB-001',
            'iban' => 'CM21 1000 2000 3000',
            'numero_compte_bancaire' => '100020003000',
            'assurance_credit' => true,
            'organisme_assurance' => 'Assurex',
            'garantie' => 'Caution bancaire',
            'depot_garantie' => 500000,
            'chiffre_affaires_annuel' => 95000000,
            'date_derniere_transaction' => '2026-11-30',
            'date_derniere_relance' => '2026-12-01',
        ]);

    $response->assertSuccessful();

    $client = Client::query()->where('code', '4111CLIERP')->firstOrFail();

    expect($client->raison_sociale)->toBe('Client ERP SARL')
        ->and($client->code_client)->toBe('CLI-ERP-001')
        ->and($client->siret)->toBe('12345678900012')
        ->and($client->compte_collectif)->toBe('41110000')
        ->and($client->compte_collectif_libelle)->toBe('Clients collectifs')
        ->and($client->forme_juridique)->toBe('SARL')
        ->and($client->statut_client)->toBe('prospect')
        ->and($client->pays)->toBe('Cameroun')
        ->and($client->telephone_2)->toBe('699000222')
        ->and($client->tarif_categorie)->toBe('gros')
        ->and($client->mode_reglement)->toBe('virement')
        ->and($client->banque)->toBe('Afriland First Bank')
        ->and($client->assurance_credit)->toBeTrue()
        ->and($client->date_creation_entreprise?->toDateString())->toBe('2015-03-12');
});

it('met à jour les champs ERP dun client existant', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'code' => 'VILLE-ERP002',
        'nom' => 'Yaoundé',
        'pays' => 'Cameroun',
    ]);
    $client = Client::factory()->create([
        'code' => '4111CLIERP2',
        'nom' => 'Client ERP 2',
        'type' => 'societe',
        'telephone' => '677000555',
        'ville_uuid' => $ville->uuid,
        'ville_id' => $ville->id,
        'categorie' => 'taxable',
    ]);

    $response = $this
        ->actingAs($user)
        ->putJson("/clients/{$client->id}", [
            'nom' => 'Client ERP 2',
            'code_client' => 'CLI-ERP-002',
            'type' => 'societe',
            'adresse' => 'Rue de la Mise à jour',
            'ville_uuid' => $ville->uuid,
            'telephone' => '677000555',
            'nui' => 'NUI-ERP002',
            'siret' => '98765432100021',
            'categorie' => 'exonere',
            'raison_sociale' => 'Client ERP 2 SA',
            'forme_juridique' => 'SA',
            'statut_client' => 'suspendu',
            'pays' => 'Cameroun',
            'region' => 'Centre',
            'telephone_2' => '699000666',
            'tarif_categorie' => 'vip',
            'mode_reglement' => 'cheque',
            'banque' => 'BICEC',
            'statut_credit' => 'bloque',
            'depot_garantie' => 750000,
            'date_derniere_relance' => '2026-12-05',
        ]);

    $response->assertSuccessful();

    $client->refresh();

    expect($client->raison_sociale)->toBe('Client ERP 2 SA')
        ->and($client->code_client)->toBe('CLI-ERP-002')
        ->and($client->siret)->toBe('98765432100021')
        ->and($client->forme_juridique)->toBe('SA')
        ->and($client->statut_client)->toBe('suspendu')
        ->and($client->telephone_2)->toBe('699000666')
        ->and($client->tarif_categorie)->toBe('vip')
        ->and($client->mode_reglement)->toBe('cheque')
        ->and($client->banque)->toBe('BICEC')
        ->and($client->statut_credit)->toBe('bloque')
        ->and($client->date_derniere_relance?->toDateString())->toBe('2026-12-05');
});

it('indique si un code client généré existe déjà', function (): void {
    $user = User::factory()->create();
    $client = Client::factory()->create([
        'code' => '41111CLIEXIST',
        'nom' => 'Client Existant',
        'type' => 'societe',
    ]);

    $this->actingAs($user)
        ->getJson('/clients/verifier-code?code=41111CLIEXIST')
        ->assertOk()
        ->assertJsonPath('existe', true)
        ->assertJsonPath('client.id', $client->id)
        ->assertJsonPath('client.nom', 'Client Existant');

    $this->actingAs($user)
        ->getJson('/clients/verifier-code?code=41111CLIEXIST&exclude_id='.$client->id)
        ->assertOk()
        ->assertJsonPath('existe', false)
        ->assertJsonPath('client', null);
});

it('refuse la création avec un code client déjà utilisé', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'code' => 'VILLE-ERP003',
        'nom' => 'Douala',
        'pays' => 'Cameroun',
    ]);
    Client::factory()->create([
        'code' => '41111CLIDOUBLON',
        'nom' => 'Premier Client',
        'type' => 'societe',
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => '41111CLIDOUBLON',
            'nom' => 'Second Client',
            'type' => 'societe',
            'adresse' => 'Rue du Doublon',
            'ville_uuid' => $ville->uuid,
            'telephone' => '677000999',
            'nui' => 'NUI-DOUBLON',
            'categorie' => 'taxable',
        ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['code']);
});

it('autorise la mise à jour dun client en conservant son propre code', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'code' => 'VILLE-ERP004',
        'nom' => 'Yaoundé',
        'pays' => 'Cameroun',
    ]);
    $client = Client::factory()->create([
        'code' => '41111CLIPROPRE',
        'nom' => 'Client Propre',
        'type' => 'societe',
        'ville_uuid' => $ville->uuid,
        'ville_id' => $ville->id,
    ]);

    $response = $this
        ->actingAs($user)
        ->putJson("/clients/{$client->id}", [
            'code' => '41111CLIPROPRE',
            'nom' => 'Client Propre Modifié',
            'type' => 'societe',
            'adresse' => 'Rue du Client',
            'ville_uuid' => $ville->uuid,
            'telephone' => '677001000',
            'nui' => 'NUI-PROPRE',
            'categorie' => 'taxable',
        ]);

    $response->assertSuccessful();
    expect($client->fresh()->nom)->toBe('Client Propre Modifié');
});
