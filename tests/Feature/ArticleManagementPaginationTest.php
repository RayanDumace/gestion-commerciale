<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CategorieArticleController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('categorie_articles', function (Blueprint $table) {
        $table->id();
        $table->string('code')->unique();
        $table->string('libelle');
        $table->text('description')->nullable();
        $table->string('type_element')->nullable();
        $table->string('conditionnement')->nullable();
        $table->boolean('actif')->default(true);
        $table->foreignId('categorie_parente_id')->nullable();
        $table->foreignId('responsable_id')->nullable();
        $table->boolean('synchronisation_erp')->default(false);
        $table->decimal('seuil_alerte', 12, 3)->default(0);
        $table->foreignId('created_by')->nullable();
        $table->foreignId('updated_by')->nullable();
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table) {
        $table->id();
        $table->string('code')->unique();
        $table->string('nom');
        $table->foreignId('categorie_id')->nullable();
        $table->text('description')->nullable();
        $table->string('conditionnement')->nullable();
        $table->string('type')->nullable();
        $table->foreignId('localisation')->nullable();
        $table->decimal('prix_detailant', 12, 2)->nullable();
        $table->boolean('actif')->default(true);
        $table->foreignId('categorie_mp_id')->nullable();
        $table->foreignId('responsable_id')->nullable();
        $table->foreignId('created_by')->nullable();
        $table->foreignId('updated_by')->nullable();
        $table->timestamps();
    });

    Schema::create('conditionnements', function (Blueprint $table) {
        $table->id();
        $table->string('conditionnement')->nullable();
        $table->string('libelle');
        $table->decimal('multiplicateur', 12, 4)->default(1);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });
});

test('articles are ordered by newest and paginated ten at a time', function () {
    foreach (range(1, 15) as $index) {
        DB::table('articles')->insert([
            'code' => sprintf('ART-%02d', $index),
            'nom' => $index === 1 ? 'Article cible ancien' : sprintf('Article %02d', $index),
            'actif' => true,
            'created_at' => now()->subDays(16 - $index),
            'updated_at' => now()->subDays(16 - $index),
        ]);
    }

    $payload = app(ArticleController::class)->index(Request::create('/articles', 'GET', [
        'paginated' => '1',
    ]))->getData(true);

    expect($payload['total'])->toBe(15)
        ->and($payload['per_page'])->toBe(10)
        ->and($payload['data'])->toHaveCount(10)
        ->and($payload['data'][0]['code'])->toBe('ART-15')
        ->and($payload['data'][9]['code'])->toBe('ART-06');
});

test('article filters search the complete result set before pagination', function () {
    foreach (range(1, 15) as $index) {
        DB::table('articles')->insert([
            'code' => sprintf('ART-%02d', $index),
            'nom' => $index === 1 ? 'Article cible ancien' : sprintf('Article %02d', $index),
            'actif' => true,
            'created_at' => now()->subDays(16 - $index),
            'updated_at' => now()->subDays(16 - $index),
        ]);
    }

    $payload = app(ArticleController::class)->index(Request::create('/articles', 'GET', [
        'paginated' => '1',
        'recherche' => 'cible ancien',
    ]))->getData(true);

    expect($payload['total'])->toBe(1)
        ->and($payload['data'])->toHaveCount(1)
        ->and($payload['data'][0]['code'])->toBe('ART-01');
});

test('compact article lists avoid loading detail-only relations', function () {
    DB::table('categorie_articles')->insert([
        'id' => 1,
        'code' => 'FAM-01',
        'libelle' => 'Famille légère',
        'conditionnement' => 'Carton',
        'actif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('articles')->insert([
        'code' => 'ART-01',
        'nom' => 'Article léger',
        'categorie_id' => 1,
        'actif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $payload = app(ArticleController::class)->index(Request::create('/articles', 'GET', [
        'paginated' => '1',
        'compact' => '1',
    ]))->getData(true);

    expect($payload['data'][0]['categorie']['libelle'])->toBe('Famille légère')
        ->and($payload['data'][0])->not->toHaveKeys([
            'categorie_m_p',
            'responsable',
            'agence',
        ]);
});

test('article families are paginated and filtered across all records', function () {
    foreach (range(1, 15) as $index) {
        DB::table('categorie_articles')->insert([
            'code' => sprintf('FAM-%02d', $index),
            'libelle' => $index === 1 ? 'Famille cible ancienne' : sprintf('Famille %02d', $index),
            'type_element' => 'marchandise',
            'actif' => true,
            'created_at' => now()->subDays(16 - $index),
            'updated_at' => now()->subDays(16 - $index),
        ]);
    }

    $controller = app(CategorieArticleController::class);
    $pagePayload = $controller->index(Request::create('/categories', 'GET', [
        'paginated' => '1',
    ]))->getData(true);
    $filteredPayload = $controller->index(Request::create('/categories', 'GET', [
        'paginated' => '1',
        'recherche' => 'cible ancienne',
    ]))->getData(true);

    expect($pagePayload['total'])->toBe(15)
        ->and($pagePayload['per_page'])->toBe(10)
        ->and($pagePayload['data'])->toHaveCount(10)
        ->and($pagePayload['data'][0]['code'])->toBe('FAM-15')
        ->and($pagePayload['stats']['total'])->toBe(15)
        ->and($filteredPayload['total'])->toBe(1)
        ->and($filteredPayload['data'][0]['code'])->toBe('FAM-01');
});

test('the lightweight family endpoint can include inactive families', function () {
    DB::table('categorie_articles')->insert([
        [
            'code' => 'ACTIVE',
            'libelle' => 'Famille active',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'code' => 'INACTIVE',
            'libelle' => 'Famille inactive',
            'actif' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $controller = app(CategorieArticleController::class);
    $activePayload = $controller->getAll(Request::create('/categories/all'))->getData(true);
    $completePayload = $controller->getAll(Request::create('/categories/all', 'GET', [
        'include_inactive' => '1',
    ]))->getData(true);

    expect($activePayload)->toHaveCount(1)
        ->and($completePayload)->toHaveCount(2);
});
