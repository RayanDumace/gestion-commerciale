<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('un projet peut être créé puis démarré avec une étape et une tâche', function () {
    $projet = $this->postJson('/api/projets', ['libelle' => 'Nouveau projet'])
        ->assertCreated()
        ->json('projet');

    expect($projet['code'])->toMatch('/^PRJ-\d{4}-0001$/')
        ->and($projet['statut'])->toBe('brouillon');

    $etape = $this->postJson('/api/projets/'.$projet['uuid'].'/etapes', ['libelle' => 'Étape 1'])
        ->assertCreated()
        ->json('etape');

    $tache = $this->postJson('/api/projets/etapes/'.$etape['uuid'].'/taches', ['libelle' => 'Tâche 1'])
        ->assertCreated()
        ->json('tache');

    expect($etape['code'])->toBe($projet['code'].'-E01')
        ->and($tache['code'])->toBe($etape['code'].'-T01');

    $this->postJson('/api/projets/'.$projet['uuid'].'/demarrer')
        ->assertOk()
        ->assertJsonPath('projet.statut', 'en_cours');
});

test('un projet peut être consulté par son uuid', function () {
    $projet = $this->postJson('/api/projets', ['libelle' => 'Projet consultable'])->json('projet');

    $this->getJson('/api/projets/'.$projet['uuid'])
        ->assertOk()
        ->assertJsonPath('projet.uuid', $projet['uuid'])
        ->assertJsonPath('projet.libelle', 'Projet consultable')
        ->assertJsonStructure(['projet', 'resume']);
});

test('un projet sans structure ne peut pas être démarré', function () {
    $projet = $this->postJson('/api/projets', ['libelle' => 'Projet vide'])->json('projet');

    $this->postJson('/api/projets/'.$projet['uuid'].'/demarrer')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('projet');
});

test('un projet démarré peut être interrompu mais pas supprimé', function () {
    $projet = $this->postJson('/api/projets', ['libelle' => 'Projet actif'])->json('projet');
    $etape = $this->postJson('/api/projets/'.$projet['uuid'].'/etapes', ['libelle' => 'Étape'])->json('etape');
    $this->postJson('/api/projets/etapes/'.$etape['uuid'].'/taches', ['libelle' => 'Tâche']);
    $this->postJson('/api/projets/'.$projet['uuid'].'/demarrer')->assertOk();

    $this->postJson('/api/projets/'.$projet['uuid'].'/annuler', ['motif_annulation' => 'Changement de priorité'])
        ->assertOk()
        ->assertJsonPath('projet.statut', 'annule');

    $this->deleteJson('/api/projets/'.$projet['uuid'])->assertForbidden();
});

test('l’annulation d’un brouillon exige un motif', function () {
    $projet = $this->postJson('/api/projets', ['libelle' => 'Projet à annuler'])->json('projet');

    $this->postJson('/api/projets/'.$projet['uuid'].'/annuler', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('motif_annulation');

    $this->postJson('/api/projets/'.$projet['uuid'].'/annuler', ['motif_annulation' => 'Budget supprimé'])
        ->assertOk()
        ->assertJsonPath('projet.statut', 'annule');
});

test('le clonage recrée la structure avec de nouveaux codes et un statut brouillon', function () {
    $projet = $this->postJson('/api/projets', ['libelle' => 'Projet source'])->json('projet');
    $etape = $this->postJson('/api/projets/'.$projet['uuid'].'/etapes', ['libelle' => 'Étape'])->json('etape');
    $this->postJson('/api/projets/etapes/'.$etape['uuid'].'/taches', ['libelle' => 'Tâche']);
    $this->postJson('/api/projets/'.$projet['uuid'].'/demarrer')->assertOk();

    $copie = $this->postJson('/api/projets/'.$projet['uuid'].'/cloner')
        ->assertCreated()
        ->json('projet');

    expect($copie['code'])->not->toBe($projet['code'])
        ->and($copie['statut'])->toBe('brouillon')
        ->and($copie['libelle'])->toBe('Projet source (copie)')
        ->and($copie['etapes'])->toHaveCount(1)
        ->and($copie['etapes'][0]['taches'])->toHaveCount(1)
        ->and($copie['etapes'][0]['code'])->toBe($copie['code'].'-E01')
        ->and($copie['etapes'][0]['taches'][0]['code'])->toBe($copie['code'].'-E01-T01');
});
