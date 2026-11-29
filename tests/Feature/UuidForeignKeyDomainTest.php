<?php

use App\Models\Agence;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Facture;
use App\Models\ModePaiement;
use App\Models\Role;
use App\Models\Transporteur;
use App\Models\User;
use App\Models\Vendeur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('exposes uuid in compact endpoints used by forms', function (): void {
    $user = User::factory()->create();

    $client = Client::factory()->create(['code' => 'CLI-COMPACT-1']);
    $commercial = Commercial::factory()->create(['code' => 'COM-COMPACT-1']);
    $vendeur = Vendeur::query()->create([
        'code' => 'VEN-COMPACT-1',
        'nom' => 'Vendeur',
        'prenom' => 'Compact',
        'email' => 'vendeur-compact@test.local',
        'statut' => 'actif',
        'actif' => true,
    ]);
    $transporteur = Transporteur::query()->create(['nom' => 'Transporteur Compact']);

    $this->actingAs($user)->getJson('/clients?compact=1')
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $client->id, 'uuid' => $client->uuid]);

    $this->actingAs($user)->getJson('/commerciaux?compact=1&all=true')
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $commercial->id, 'uuid' => $commercial->uuid]);

    $this->actingAs($user)->getJson('/vendeurs?compact=1&all=true')
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $vendeur->id, 'uuid' => $vendeur->uuid]);

    $this->actingAs($user)->getJson('/transporteurs?compact=1')
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $transporteur->id, 'uuid' => $transporteur->uuid]);
});

it('resolves an integer foreign key to uuid when only the id is provided', function (): void {
    $client = Client::factory()->create();

    $facture = Facture::query()->create([
        'client_id' => $client->id,
        'client_detail' => 'Legacy payload',
        'date_facture' => now(),
        'statut' => 'en_attente',
        'total_ht' => 0,
        'montant_ht' => 0,
        'montant_tva' => 0,
        'montant_precompte' => 0,
        'montant_ttc' => 0,
        'total_ttc' => 0,
    ]);

    $facture->refresh();

    expect($facture->client_uuid)->toBe($client->uuid);
    $this->assertDatabaseHas('factures', [
        'id' => $facture->id,
        'client_uuid' => $client->uuid,
    ]);
});

it('keeps the integer accessor available when only uuid is provided', function (): void {
    $client = Client::factory()->create();

    $facture = Facture::query()->create([
        'client_uuid' => $client->uuid,
        'client_detail' => 'Uuid payload',
        'date_facture' => now(),
        'statut' => 'en_attente',
        'total_ht' => 0,
        'montant_ht' => 0,
        'montant_tva' => 0,
        'montant_precompte' => 0,
        'montant_ttc' => 0,
        'total_ttc' => 0,
    ]);

    $facture->refresh();

    expect($facture->client_id)->toBe($client->id);
});

it('accepts legacy ids and uuids on the same facture creation endpoint', function (): void {
    $user = User::factory()->create();
    $client = Client::factory()->create();
    $agence = Agence::query()->create([
        'identifiant' => 'AG-DOMAIN-1',
        'libelle' => 'Agence Domaine',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Depot',
        'tel_1' => '690000099',
        'responsable' => 'Responsable',
        'email' => 'agence-domaine@test.local',
    ]);
    $modePaiement = ModePaiement::query()->create([
        'libelle' => 'Espèces',
        'code' => 'ESP-DOMAIN',
    ]);
    $article = \App\Models\Article::query()->create([
        'code' => 'ART-DOMAIN-1',
        'nom' => 'Article Domaine',
    ]);

    foreach ([$client->id, $client->uuid] as $clientReference) {
        $this->actingAs($user)->postJson('/api/factures', [
            'client_type' => 'client',
            'client_id' => is_int($clientReference) ? $clientReference : null,
            'client_uuid' => is_string($clientReference) ? $clientReference : null,
            'agence_uuid' => $agence->uuid,
            'mode_paiement' => 'Espèces',
            'mode_paiement_uuid' => $modePaiement->uuid,
            'articles' => [
                [
                    'article_uuid' => $article->uuid,
                    'nom' => 'Article Domaine',
                    'quantite' => 1,
                    'prix_vente_ht' => 1000,
                    'taux_tva' => 0,
                ],
            ],
        ])->assertCreated();
    }

    expect(Facture::query()->where('client_uuid', $client->uuid)->count())->toBe(2);
});

it('assigns roles through uuid pivot keys', function (): void {
    $user = User::factory()->create();
    $role = Role::query()->create(['name' => 'uuid_role', 'display_name' => 'UUID role']);

    $user->assignRole($role);

    expect(DB::table('user_roles')
        ->where('user_uuid', $user->uuid)
        ->where('role_uuid', $role->uuid)
        ->exists())->toBeTrue()
        ->and($user->fresh()->hasRole('uuid_role'))->toBeTrue();
});

it('uses uuid foreign keys on relations whose integer columns were dropped', function (): void {
    $expectations = [
        [\App\Models\ConversionBordereauFacture::class, 'bordereau', 'bordereau_uuid'],
        [\App\Models\BonCommande::class, 'locationSource', 'source_location_uuid'],
        [\App\Models\BordereauLivraison::class, 'locationSource', 'source_location_uuid'],
        [\App\Models\Facture::class, 'locationSource', 'source_location_uuid'],
        [\App\Models\Facture::class, 'proformaSource', 'source_proforma_uuid'],
        [\App\Models\Facture::class, 'bonCommandeSource', 'source_bon_commande_uuid'],
        [\App\Models\Proforma::class, 'locationSource', 'source_location_uuid'],
        [\App\Models\LivraisonPoint::class, 'livraison', 'livraison_uuid'],
        [\App\Models\LivraisonPointArticle::class, 'ligne', 'ligne_livraison_uuid'],
        [\App\Models\LivraisonPointArticle::class, 'article', 'article_uuid'],
        [\App\Models\LivraisonPosition::class, 'livraison', 'livraison_uuid'],
        [\App\Models\LivraisonPosition::class, 'point', 'livraison_point_uuid'],
        [\App\Models\LivraisonPosition::class, 'user', 'user_uuid'],
        [\App\Models\EntreeStock::class, 'entrepot', 'entrepot_uuid'],
        [\App\Models\LigneEntreeStock::class, 'categorie', 'categorie_uuid'],
        [\App\Models\Livraison::class, 'bordereau', 'bordereau_uuid'],
        [\App\Models\Livraison::class, 'facture', 'facture_uuid'],
        [\App\Models\Paiement::class, 'utilisateur', 'utilisateur_uuid'],
        [\App\Models\SortieStock::class, 'entrepot', 'entrepot_uuid'],
        [\App\Models\MarchandiseProduite::class, 'ecrituresComptables', 'marchandise_produite_uuid'],
        [\App\Models\OrdreProductionMarchandise::class, 'productions', 'ordre_production_uuid'],
    ];

    foreach ($expectations as [$modelClass, $relationName, $foreignKey]) {
        expect((new $modelClass)->{$relationName}()->getForeignKeyName())->toBe($foreignKey);
    }
});

it('keeps integer keys for relations outside the uuid foreign key map', function (): void {
    $expectations = [
        [\App\Models\CategorieArticle::class, 'createdBy', 'created_by'],
        [\App\Models\CategorieArticle::class, 'updatedBy', 'updated_by'],
        [\App\Models\LivraisonPoint::class, 'valideur', 'valide_par'],
        [\App\Models\Location::class, 'validePar', 'valide_par'],
        [\App\Models\Location::class, 'creePar', 'created_by'],
        [\App\Models\LocationProlongation::class, 'creePar', 'created_by'],
        [\App\Models\LocationRetour::class, 'creePar', 'created_by'],
        [\App\Models\ParametreComptableMP::class, 'createdBy', 'created_by'],
        [\App\Models\Tournee::class, 'commenceur', 'commence_par'],
        [\App\Models\Tournee::class, 'annuleur', 'annule_par'],
    ];

    foreach ($expectations as [$modelClass, $relationName, $foreignKey]) {
        expect((new $modelClass)->{$relationName}()->getForeignKeyName())->toBe($foreignKey);
    }
});
