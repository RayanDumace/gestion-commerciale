<?php

use App\Models\Agence;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function gestionCaissiersAgence(): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-CAI-REDESIGN',
        'libelle' => 'AGENCE CAISSIERS TEST',
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-CAI-REDESIGN',
        'tel_1' => '600000199',
        'responsable' => 'Responsable test',
        'statut' => 'active',
    ]);
}

function gestionCaissiersCaissier(Agence $agence, array $attributs = []): Caissier
{
    return Caissier::query()->create(array_merge([
        'nom' => fake()->lastName(),
        'prenom' => fake()->firstName(),
        'email' => fake()->unique()->safeEmail(),
        'telephone' => '6'.fake()->unique()->numerify('########'),
        'matricule' => 'MAT-'.fake()->unique()->numerify('######'),
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'role' => 'caissier',
        'limite_journaliere' => 0,
        'date_affectation' => '2026-01-15',
        'notes' => null,
    ], $attributs));
}

function gestionCaissiersSuperAdmin(): User
{
    return User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
}

it('returns paginated caissiers and fresh statistics for the redesigned view', function (): void {
    $agence = gestionCaissiersAgence();

    foreach (range(1, 12) as $index) {
        gestionCaissiersCaissier($agence, [
            'statut' => $index <= 9 ? 'actif' : 'suspendu',
            'role' => $index <= 10 ? 'caissier' : 'superviseur',
        ]);
    }

    $this->actingAs(gestionCaissiersSuperAdmin());

    $reponse = $this->getJson('/caissiers?page=1&per_page=10');

    $reponse->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('per_page', 10)
        ->assertJsonPath('last_page', 2)
        ->assertJsonPath('total', 12)
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('statistiques.total_caissiers', 12)
        ->assertJsonPath('statistiques.caissiers_actifs', 9)
        ->assertJsonPath('statistiques.caissiers_suspendus', 3)
        ->assertJsonPath('statistiques.superviseurs', 2)
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'nom',
                    'prenom',
                    'nom_complet',
                    'initials',
                    'email',
                    'telephone',
                    'matricule',
                    'agence_id',
                    'agence',
                    'statut',
                    'role',
                    'limite',
                    'limite_journaliere',
                    'date_affectation',
                    'date_affectation_formatee',
                    'notes',
                    'caisses',
                ],
            ],
            'statistiques' => [
                'total_caissiers',
                'caissiers_actifs',
                'caissiers_suspendus',
                'superviseurs',
                'chefs_caisse',
                'ordonnateurs',
                'caisses_associees',
            ],
        ]);
});

it('filters the paginated caissiers without losing the server pagination', function (): void {
    $agenceA = gestionCaissiersAgence();
    $agenceB = Agence::query()->create([
        'identifiant' => 'AG-CAI-REDESIGN-B',
        'libelle' => 'AGENCE CAISSIERS TEST B',
        'ville' => 'Yaoundé',
        'localisation' => 'Yaoundé',
        'depot' => 'DEP-CAI-REDESIGN-B',
        'tel_1' => '600000198',
        'responsable' => 'Responsable B',
        'statut' => 'active',
    ]);

    gestionCaissiersCaissier($agenceA, [
        'nom' => 'ALPHA',
        'prenom' => 'Jean',
        'statut' => 'actif',
        'role' => 'caissier',
    ]);
    gestionCaissiersCaissier($agenceA, [
        'nom' => 'GAMMA',
        'prenom' => 'Alpha',
        'statut' => 'actif',
        'role' => 'chef_caisse',
    ]);
    gestionCaissiersCaissier($agenceB, [
        'nom' => 'BETA',
        'prenom' => 'Paul',
        'statut' => 'suspendu',
        'role' => 'superviseur',
    ]);

    $this->actingAs(gestionCaissiersSuperAdmin());

    $this->getJson('/caissiers?page=1&per_page=10&recherche=alpha&statut=actif&agence_id='.$agenceA->id)
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonCount(2, 'data');

    $this->getJson('/caissiers?page=1&per_page=10&recherche=alpha&statut=actif&role=caissier&agence_id='.$agenceA->id)
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.nom', 'ALPHA');

    $this->getJson('/caissiers?page=2&per_page=1&agence_id='.$agenceA->id)
        ->assertOk()
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('per_page', 1)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(1, 'data');

    $this->getJson('/caissiers?page=2&per_page=1&agence_uuid='.$agenceA->uuid)
        ->assertOk()
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(1, 'data');
});

it('keeps the legacy flat response for callers that do not request pagination', function (): void {
    $agence = gestionCaissiersAgence();
    gestionCaissiersCaissier($agence);
    gestionCaissiersCaissier($agence);

    $this->actingAs(gestionCaissiersSuperAdmin());

    $donnees = $this->getJson('/caissiers')->assertOk()->json();

    expect($donnees)->toBeArray()
        ->toHaveCount(2)
        ->not->toHaveKey('data');
});

it('still updates a caissier through the redesign form payload', function (): void {
    $agence = gestionCaissiersAgence();
    $caissier = gestionCaissiersCaissier($agence);

    $this->actingAs(gestionCaissiersSuperAdmin());

    $this->putJson('/caissiers/'.$caissier->id, [
        'nom' => 'NOUVEAU',
        'prenom' => 'PRENOM',
        'email' => $caissier->email,
        'telephone' => '600000111',
        'matricule' => $caissier->matricule,
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'role' => 'chef_caisse',
        'limite_journaliere' => 150000,
        'date_affectation' => '2026-11-23',
        'notes' => 'Mise à jour via la nouvelle interface.',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('caissier.nom', 'NOUVEAU')
        ->assertJsonPath('caissier.role', 'chef_caisse');

    $this->assertDatabaseHas('caissiers', [
        'id' => $caissier->id,
        'nom' => 'NOUVEAU',
        'role' => 'chef_caisse',
        'limite_journaliere' => 150000,
    ]);
});

it('updates a caissier by uuid without rejecting its own email and matricule', function (): void {
    $agence = gestionCaissiersAgence();
    $caissier = gestionCaissiersCaissier($agence);

    $this->actingAs(gestionCaissiersSuperAdmin());

    $this->putJson('/caissiers/'.$caissier->uuid, [
        'nom' => 'KUATE',
        'prenom' => 'Auberline',
        'email' => $caissier->email,
        'telephone' => '673021865',
        'matricule' => $caissier->matricule,
        'agence_uuid' => $agence->uuid,
        'statut' => 'actif',
        'role' => 'caissier',
        'limite_journaliere' => 0,
        'date_affectation' => '2026-05-13',
        'notes' => 'Formation prévue en septembre.',
    ])
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('caissier.nom', 'KUATE');

    $this->assertDatabaseHas('caissiers', [
        'id' => $caissier->id,
        'nom' => 'KUATE',
        'email' => $caissier->email,
        'matricule' => $caissier->matricule,
    ]);
});

it('accepts numeric caisse identifiers sent in caisse_uuids by the legacy form', function (): void {
    $agence = gestionCaissiersAgence();
    $caisse = Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'Caisse legacy',
        'solde_initial' => 0,
        'solde_actuel' => 0,
        'statut' => 'active',
        'type' => 'principale',
    ]);
    $caissier = gestionCaissiersCaissier($agence);

    $this->actingAs(gestionCaissiersSuperAdmin());

    $this->putJson('/caissiers/'.$caissier->uuid, [
        'nom' => $caissier->nom,
        'prenom' => $caissier->prenom,
        'email' => $caissier->email,
        'matricule' => $caissier->matricule,
        'agence_uuid' => $agence->uuid,
        'statut' => 'actif',
        'role' => 'caissier',
        'limite_journaliere' => 0,
        'date_affectation' => '2026-05-13',
        'caisse_ids' => [],
        'caisse_uuids' => [(string) $caisse->id],
        'caisse_principale_id' => null,
        'caisse_principale_uuid' => (string) $caisse->id,
    ])
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    expect($caissier->fresh()->caisses->pluck('id')->all())->toContain($caisse->id);
});

it('still rejects an email or matricule owned by another caissier on update', function (): void {
    $agence = gestionCaissiersAgence();
    $caissier = gestionCaissiersCaissier($agence);
    $autre = gestionCaissiersCaissier($agence);

    $this->actingAs(gestionCaissiersSuperAdmin());

    $this->putJson('/caissiers/'.$caissier->uuid, [
        'nom' => 'KUATE',
        'prenom' => 'Auberline',
        'email' => $autre->email,
        'matricule' => $autre->matricule,
        'agence_uuid' => $agence->uuid,
        'statut' => 'actif',
        'role' => 'caissier',
        'limite_journaliere' => 0,
        'date_affectation' => '2026-05-13',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'matricule']);
});
