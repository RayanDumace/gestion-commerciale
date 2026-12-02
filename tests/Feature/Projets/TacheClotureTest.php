<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\EntreeStock;
use App\Models\EtapeProjet;
use App\Models\Projet;
use App\Models\RapportCloture;
use App\Models\SortieStock;
use App\Models\TacheArticle;
use App\Models\TacheProjet;
use App\Models\User;
use App\Services\ProjectManagement\DocumentCodeService;
use App\Services\ProjectManagement\ProjetWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerTacheAvecArticle(): array
{
    $user = User::factory()->create();
    $agence = Agence::create([
        'identifiant' => 'AG-TEST',
        'libelle' => 'Agence test',
        'ville' => 'Douala',
        'localisation' => 'Centre',
        'depot' => 'Principal',
        'tel_1' => '000000000',
        'responsable' => 'Responsable test',
    ]);
    $categorie = CategorieArticle::create([
        'code' => 'CAT-TEST',
        'libelle' => 'Catégorie test',
        'conditionnement' => 'pièce',
        'compte_comptable' => '706000',
    ]);
    $article = Article::create([
        'code' => 'ART-TEST-'.fake()->unique()->numerify('####'),
        'nom' => 'Article test',
        'categorie_id' => $categorie->id,
        'unite' => 'pièce',
        'stock_actuel' => 10,
    ]);

    $codes = app(DocumentCodeService::class);
    $projet = Projet::create([
        'code' => $codes->projet(),
        'libelle' => 'Projet clôture',
        'agence_id' => $agence->id,
        'agence_uuid' => $agence->uuid,
        'statut' => Projet::STATUT_EN_COURS,
    ]);
    $etape = EtapeProjet::create([
        'projet_id' => $projet->id,
        'projet_uuid' => $projet->uuid,
        'code' => $codes->etape($projet),
        'libelle' => 'Étape 1',
    ]);
    $tache = TacheProjet::create([
        'etape_id' => $etape->id,
        'etape_uuid' => $etape->uuid,
        'projet_id' => $projet->id,
        'projet_uuid' => $projet->uuid,
        'code' => $codes->tache($etape),
        'libelle' => 'Tâche 1',
        'statut' => TacheProjet::STATUT_A_FAIRE,
    ]);
    TacheArticle::create([
        'tache_id' => $tache->id,
        'tache_uuid' => $tache->uuid,
        'article_id' => $article->id,
        'article_uuid' => $article->uuid,
        'quantite_prevue' => 4,
        'retourner_en_fin' => true,
        'unite' => 'pièce',
    ]);

    return [$user, $projet, $tache, $article];
}

test('le démarrage d’une tâche consomme le stock via un bon de sortie validé', function () {
    [$user, $projet, $tache, $article] = creerTacheAvecArticle();
    $this->actingAs($user);

    $tache = app(ProjetWorkflowService::class)->demarrerTache($tache);

    $sortie = SortieStock::query()->where('tache_uuid', $tache->uuid)->firstOrFail();

    expect($sortie->statut)->toBe('validee')
        ->and($sortie->reference_evenement)->toBe($tache->code)
        ->and($sortie->numero)->toHaveLength(18)
        ->and((float) $tache->articles()->first()->quantite_consommee)->toBe(4.0)
        ->and((float) $article->refresh()->stock_actuel)->toBe(6.0)
        ->and($tache->statut)->toBe(TacheProjet::STATUT_EN_COURS);
});

test('la clôture exige un rapport et génère le bon de retour pour les articles retournables', function () {
    [$user, $projet, $tache, $article] = creerTacheAvecArticle();
    $this->actingAs($user);
    $workflow = app(ProjetWorkflowService::class);
    $workflow->demarrerTache($tache);

    $rapport = $workflow->cloturerTache($tache, [
        'travaux_realises' => 'Montage et vérification des pièces terminés.',
    ]);

    $entree = EntreeStock::query()->where('tache_uuid', $tache->uuid)->firstOrFail();

    expect($rapport->code)->toBe('RAP-'.$tache->code)
        ->and(RapportCloture::query()->where('tache_uuid', $tache->uuid)->count())->toBe(1)
        ->and($entree->statut)->toBe('validee')
        ->and($entree->numero)->toHaveLength(18)
        ->and((float) $tache->articles()->first()->quantite_retournee)->toBe(4.0)
        ->and((float) $article->refresh()->stock_actuel)->toBe(10.0)
        ->and($tache->refresh()->statut)->toBe(TacheProjet::STATUT_TERMINEE)
        ->and($tache->duree_reelle_minutes)->toBe(1440)
        ->and($projet->refresh()->statut)->toBe(Projet::STATUT_TERMINE);
});

test('une tâche peut être démarrée sans article', function () {
    [$user, $projet, $tache, $article] = creerTacheAvecArticle();
    $tache->articles()->delete();
    $this->actingAs($user);

    $tache = app(ProjetWorkflowService::class)->demarrerTache($tache);

    expect($tache->statut)->toBe(TacheProjet::STATUT_EN_COURS)
        ->and(SortieStock::query()->where('tache_uuid', $tache->uuid)->count())->toBe(0);
});
