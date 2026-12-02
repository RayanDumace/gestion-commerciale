<?php

use App\Models\EtapeProjet;
use App\Models\Projet;
use App\Models\TacheProjet;
use App\Services\ProjectManagement\DocumentCodeService;
use App\Services\ProjectManagement\TaskSchedulingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('les codes projet, étape et tâche sont hiérarchiques et séquentiels', function () {
    $codes = app(DocumentCodeService::class);

    $codeProjet = $codes->projet();
    expect($codeProjet)->toMatch('/^PRJ-\d{4}-0001$/');

    $projet = Projet::create([
        'code' => $codeProjet,
        'libelle' => 'Projet de test',
        'statut' => Projet::STATUT_BROUILLON,
    ]);

    $codeEtape = $codes->etape($projet);
    expect($codeEtape)->toBe($codeProjet.'-E01');

    $etape = EtapeProjet::create([
        'projet_id' => $projet->id,
        'projet_uuid' => $projet->uuid,
        'code' => $codeEtape,
        'libelle' => 'Étape 1',
    ]);

    $codeTache = $codes->tache($etape);
    expect($codeTache)->toBe($codeEtape.'-T01');

    TacheProjet::create([
        'etape_id' => $etape->id,
        'etape_uuid' => $etape->uuid,
        'projet_id' => $projet->id,
        'projet_uuid' => $projet->uuid,
        'code' => $codeTache,
        'libelle' => 'Tâche 1',
    ]);

    expect($codes->etape($projet))->toBe($codeProjet.'-E02');
    expect($codes->tache($etape))->toBe($codeEtape.'-T02');
});

test('les numéros BE et BS conservent le format historique à 18 caractères', function () {
    $codes = app(DocumentCodeService::class);

    $bs = $codes->stock('BS');
    $be = $codes->stock('BE');

    expect($bs)->toHaveLength(18)
        ->and($be)->toHaveLength(18)
        ->and($bs)->toStartWith('BS')
        ->and($be)->toStartWith('BE')
        ->and($bs)->not->toBe($be);
});

test('l’agrégation distingue l’effort de la période calendaire en cas de parallélisme', function () {
    $projet = Projet::create([
        'code' => app(DocumentCodeService::class)->projet(),
        'libelle' => 'Projet parallèle',
        'statut' => Projet::STATUT_EN_COURS,
    ]);
    $etape = EtapeProjet::create([
        'projet_id' => $projet->id,
        'projet_uuid' => $projet->uuid,
        'code' => $projet->code.'-E01',
        'libelle' => 'Étape 1',
    ]);

    foreach (['Tâche A', 'Tâche B'] as $index => $libelle) {
        TacheProjet::create([
            'etape_id' => $etape->id,
            'etape_uuid' => $etape->uuid,
            'projet_id' => $projet->id,
            'projet_uuid' => $projet->uuid,
            'code' => $etape->code.'-T'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
            'libelle' => $libelle,
            'date_debut_reelle' => '2026-12-01',
            'date_fin_reelle' => '2026-12-03',
            'duree_reelle_minutes' => 3 * 1440,
        ]);
    }

    $resume = app(TaskSchedulingService::class)->resumeProjet($projet->refresh());

    expect($resume['effort_minutes'])->toBe(6 * 1440)
        ->and($resume['periode_minutes'])->toBe(3 * 1440)
        ->and($resume['periode_debut'])->toBe('2026-12-01')
        ->and($resume['periode_fin'])->toBe('2026-12-03');
});
