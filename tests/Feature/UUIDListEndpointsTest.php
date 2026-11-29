<?php

use App\Models\Avoir;
use App\Models\BonCommande;
use App\Models\BordereauLivraison;
use App\Models\Client;
use App\Models\FactureVenteDirect;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function creerUtilisateurSuperAdminUuid(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::query()->firstOrCreate([
        'name' => 'super_admin',
    ], [
        'display_name' => 'Super administrateur',
    ]));

    return $user;
}

function creerAgenceUuid(): App\Models\Agence
{
    return App\Models\Agence::query()->create([
        'identifiant' => 'AG-LISTE-UUID',
        'libelle' => 'Agence liste UUID',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Dépôt principal',
        'tel_1' => '690000099',
        'responsable' => 'Responsable',
        'email' => 'agence-liste-uuid@test.local',
    ]);
}

function creerFactureVenteDirectUuid(Client $client, App\Models\Agence $agence): FactureVenteDirect
{
    return FactureVenteDirect::query()->create([
        'code_facture' => 'FV-LISTE-UUID',
        'client_id' => $client->id,
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'acheteur' => $client->nom,
        'vendeur' => 'Vendeur test',
        'mode_paiement' => 'especes',
        'date_facture' => '2026-11-26',
        'total_ht' => 1000,
        'total_ttc' => 1193,
        'statut' => 'validée',
    ]);
}

function supprimerColonnesUuid(string $table, array $columns): void
{
    Schema::table($table, function (Blueprint $table) use ($columns): void {
        foreach ($columns as $column) {
            try {
                $table->dropForeign([$column]);
            } catch (Throwable) {
                // La contrainte n'existe pas sur toutes les versions du schéma.
            }
        }

        $table->dropColumn($columns);
    });
}

it('lists bons de commande when bordereaux integer foreign keys have been dropped', function (): void {
    $user = creerUtilisateurSuperAdminUuid();
    $agence = creerAgenceUuid();
    $client = Client::factory()->create();
    $facture = creerFactureVenteDirectUuid($client, $agence);

    $bonCommande = BonCommande::query()->create([
        'code_bon_commande' => 'BC-LISTE-UUID',
        'client_id' => $client->id,
        'client_uuid' => $client->uuid,
        'agence_uuid' => $agence->uuid,
        'acheteur' => $client->nom,
        'date_bon_commande' => '2026-11-26',
        'statut' => 'validee',
    ]);

    BordereauLivraison::query()->create([
        'numero_bordereau' => 'BL-LISTE-UUID',
        'date_bordereau' => '2026-11-26',
        'client_id' => $client->id,
        'client_uuid' => $client->uuid,
        'facture_id' => $facture->id,
        'bon_commande_uuid' => $bonCommande->uuid,
        'numero_livraison' => 'LIV-LISTE-UUID',
        'adresse_livraison' => 'Douala',
        'contact_livraison' => '690000099',
        'total_articles' => 1,
        'montant_ht' => 1000,
        'montant_ttc' => 1193,
        'date_livraison_prevue' => '2026-11-27',
        'statut' => 'en_attente',
    ]);

    supprimerColonnesUuid('bordereaux_livraison', ['bon_commande_id']);

    $response = $this->actingAs($user)->getJson('/api/bons-commande?per_page=15')
        ->assertSuccessful();

    $response->assertJsonPath('data.0.code_bon_commande', 'BC-LISTE-UUID')
        ->assertJsonPath('data.0.agence_uuid', $agence->uuid);
});

it('lists avoirs when invoice agency integer foreign keys have been dropped', function (): void {
    $user = creerUtilisateurSuperAdminUuid();
    $agence = creerAgenceUuid();
    $client = Client::factory()->create();
    $facture = creerFactureVenteDirectUuid($client, $agence);

    Avoir::query()->create([
        'code_avoir' => 'AV-LISTE-UUID',
        'date_avoir' => '2026-11-26',
        'client_id' => $client->id,
        'client_uuid' => $client->uuid,
        'facture_reference' => $facture->id,
        'motif' => 'Retour test',
        'montant_ht' => 100,
        'montant_tva' => 20,
        'montant_ttc' => 120,
    ]);

    supprimerColonnesUuid('facture_vente_directs', ['agence_id']);
    supprimerColonnesUuid('factures', ['agence_id']);

    $response = $this->actingAs($user)->getJson('/avoirs?per_page=15')
        ->assertSuccessful();

    $response->assertJsonPath('data.0.code_avoir', 'AV-LISTE-UUID')
        ->assertJsonPath('data.0.facture.agence_uuid', $agence->uuid);
});

it('returns factures autocomplete data as an array payload', function (): void {
    $user = creerUtilisateurSuperAdminUuid();
    $agence = creerAgenceUuid();
    $client = Client::factory()->create();
    creerFactureVenteDirectUuid($client, $agence);

    $response = $this->actingAs($user)->getJson('/factures')
        ->assertSuccessful();

    expect($response->json('data'))->toBeArray()->not->toBeEmpty()
        ->and($response->json('data.0.code_facture'))->toBe('FV-LISTE-UUID');
});
