<?php

use App\Models\CompteStandard;
use App\Models\JournalComptable;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerPlanComptableAvecCompte(string $numero, string $libelle, string $type = 'actif'): CompteStandard
{
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-TEST-'.uniqid(),
        'nom' => 'Plan comptable de test',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    return CompteStandard::query()->create([
        'plan_standard_id' => $plan->id,
        'numero' => $numero,
        'libelle' => $libelle,
        'type' => $type,
        'niveau' => 1,
    ]);
}

it('retourne l’intitulé d’un compte existant lors du lookup', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('411000', 'Clients');

    $this->actingAs($user)
        ->getJson('/comptes-comptables/lookup?numero=411000')
        ->assertSuccessful()
        ->assertJsonPath('found', true)
        ->assertJsonPath('compte.numero', '411000')
        ->assertJsonPath('compte.libelle', 'Clients');
});

it('propose des comptes proches lorsqu’un compte est introuvable', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');

    $this->actingAs($user)
        ->getJson('/comptes-comptables/lookup?numero=512')
        ->assertSuccessful()
        ->assertJsonPath('found', false)
        ->assertJsonPath('suggestions.0.numero', '512000');
});

it('propose des comptes dès la saisie partielle', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('5211', 'Banque X');

    $this->actingAs($user)
        ->getJson('/comptes-comptables/lookup?numero=521')
        ->assertSuccessful()
        ->assertJsonPath('found', false)
        ->assertJsonPath('suggestions.0.numero', '5211')
        ->assertJsonPath('suggestions.0.libelle', 'Banque X');
});

it('exige un compte de trésorerie pour un journal de banque', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'BQX',
            'libelle' => 'Banque secondaire',
            'type' => 'banque',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('compte_tresorerie');
});

it('refuse un compte absent du plan comptable', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'BQX',
            'libelle' => 'Banque secondaire',
            'type' => 'banque',
            'compte_tresorerie' => '999999',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('compte_tresorerie');
});

it('enregistre les options comptables et fige l’identité d’un journal système', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');

    $journal = JournalComptable::query()->where('code', 'BQ')->firstOrFail();

    $this->actingAs($user)
        ->putJson("/journal-comptables/{$journal->id}", [
            'code' => 'ZZZ',
            'libelle' => 'Journal de banque modifié',
            'type' => 'caisse',
            'compte_tresorerie' => '512000',
            'mode_contrepartie' => 'detaillee',
            'numerotation' => 'mensuelle',
            'rapprochement' => true,
        ])
        ->assertSuccessful();

    $journal->refresh();

    expect($journal->code)->toBe('BQ')
        ->and($journal->type)->toBe('banque')
        ->and($journal->libelle)->toBe('Journal de banque modifié')
        ->and($journal->compte_tresorerie)->toBe('512000')
        ->and($journal->numerotation)->toBe('mensuelle');
});

it('enregistre le compte de rapprochement pour un journal de banque', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');
    creerPlanComptableAvecCompte('521100', 'Banque X');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'BQX',
            'libelle' => 'Banque X',
            'type' => 'banque',
            'compte_tresorerie' => '512000',
            'rapprochement' => true,
            'rapprochement_sur' => 'dedie',
            'compte_rapprochement' => '521100',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('journal_comptables', [
        'code' => 'BQX',
        'compte_tresorerie' => '512000',
        'rapprochement_sur' => 'dedie',
        'compte_rapprochement' => '521100',
    ]);
});

it('exige un compte lorsque le rapprochement est dédié', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'BQX',
            'libelle' => 'Banque X',
            'type' => 'banque',
            'compte_tresorerie' => '512000',
            'rapprochement' => true,
            'rapprochement_sur' => 'dedie',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('compte_rapprochement');
});

it('enregistre le rapprochement sur le compte de contrepartie', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');
    creerPlanComptableAvecCompte('471000', 'Compte d’attente');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'BQX',
            'libelle' => 'Banque X',
            'type' => 'banque',
            'mode_contrepartie' => 'centralisee',
            'compte_tresorerie' => '512000',
            'compte_contrepartie' => '471000',
            'rapprochement' => true,
            'rapprochement_sur' => 'contrepartie',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('journal_comptables', [
        'code' => 'BQX',
        'rapprochement_sur' => 'contrepartie',
        'compte_contrepartie' => '471000',
        'compte_rapprochement' => null,
    ]);
});

it('accepte le rapprochement sur contrepartie sans compte de contrepartie', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'BQY',
            'libelle' => 'Banque Y',
            'type' => 'banque',
            'compte_tresorerie' => '512000',
            'rapprochement' => true,
            'rapprochement_sur' => 'contrepartie',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('journal_comptables', [
        'code' => 'BQY',
        'rapprochement_sur' => 'contrepartie',
        'compte_contrepartie' => null,
    ]);
});

it('accepte le mode de contrepartie aucune et ignore le compte', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('471000', 'Compte d’attente');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'GEN',
            'libelle' => 'Journal général',
            'type' => 'general',
            'mode_contrepartie' => 'aucune',
            'compte_contrepartie' => '471000',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('journal_comptables', [
        'code' => 'GEN',
        'mode_contrepartie' => 'aucune',
        'compte_contrepartie' => null,
    ]);
});

it('ignore le compte de rapprochement lorsque le rapprochement est désactivé', function (): void {
    $user = User::factory()->create();
    creerPlanComptableAvecCompte('512000', 'Banque');
    creerPlanComptableAvecCompte('521100', 'Banque X');

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'BQX',
            'libelle' => 'Banque X',
            'type' => 'banque',
            'compte_tresorerie' => '512000',
            'rapprochement' => false,
            'compte_rapprochement' => '521100',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('journal_comptables', [
        'code' => 'BQX',
        'rapprochement_sur' => null,
        'compte_rapprochement' => null,
    ]);
});

it('accepte un journal général sans compte de contrepartie', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/journal-comptables', [
            'code' => 'GENX',
            'libelle' => 'Journal général sans contrepartie',
            'type' => 'general',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('journal_comptables', [
        'code' => 'GENX',
        'mode_contrepartie' => 'centralisee',
        'compte_contrepartie' => null,
    ]);
});

it('réinitialise un journal système à ses valeurs par défaut', function (): void {
    $user = User::factory()->create();

    $journal = JournalComptable::query()->where('code', 'BQ')->firstOrFail();
    $journal->update([
        'libelle' => 'Journal altéré',
        'numerotation' => 'mensuelle',
        'mode_contrepartie' => 'centralisee',
        'rapprochement' => false,
        'compte_rapprochement' => '521100',
    ]);

    $this->actingAs($user)
        ->postJson("/journal-comptables/{$journal->id}/reset")
        ->assertSuccessful();

    $journal->refresh();

    expect($journal->libelle)->toBe('Journal de banque')
        ->and($journal->numerotation)->toBe('continue')
        ->and($journal->mode_contrepartie)->toBe('detaillee')
        ->and($journal->rapprochement)->toBeTrue()
        ->and($journal->rapprochement_sur)->toBe('tresorerie')
        ->and($journal->compte_rapprochement)->toBeNull();
});
