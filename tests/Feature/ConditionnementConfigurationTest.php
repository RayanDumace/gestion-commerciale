<?php

use App\Http\Requests\StoreConditionnementRequest;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\Conditionnement;
use App\Services\ConditionnementResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    Schema::dropIfExists('conditionnements');
    Schema::create('conditionnements', function (Blueprint $table): void {
        $table->id();
        $table->string('conditionnement', 191)->nullable();
        $table->string('libelle', 191);
        $table->decimal('multiplicateur', 12, 4)->default(1);
        $table->text('description')->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });
    ConditionnementResolver::forgetCache();
});

afterEach(function () {
    ConditionnementResolver::forgetCache();
    Schema::dropIfExists('conditionnements');
});

it('résout le libellé et le multiplicateur configurés pour un article', function () {
    Conditionnement::create([
        'conditionnement' => 'Palette-24',
        'libelle' => 'Palette',
        'multiplicateur' => 36,
    ]);

    $article = new Article(['conditionnement' => 'PALETTE/24']);
    $conditionnement = app(ConditionnementResolver::class)->forArticle($article);

    expect($conditionnement)
        ->toBe(['conditionnement' => 'Palette-24', 'libelle' => 'Palette', 'multiplicateur' => 36.0])
        ->and($article->conditionnement_nom)->toBe('Palette-24')
        ->and($article->conditionnement_libelle)->toBe('Palette')
        ->and($article->conditionnement_multiplicateur)->toBe(36.0);
});

it('ignore les anciens conditionnements sans nom', function () {
    Conditionnement::create([
        'conditionnement' => null,
        'libelle' => 'Ancienne donnée',
        'multiplicateur' => 1,
    ]);

    expect(app(ConditionnementResolver::class)->fromLabel('P24'))
        ->toBe(['conditionnement' => 'P24', 'libelle' => 'P24', 'multiplicateur' => 24.0]);
});

it("utilise en priorité le conditionnement de la catégorie de l'article", function () {
    Conditionnement::create([
        'conditionnement' => 'Carton-6',
        'libelle' => 'Carton',
        'multiplicateur' => 6,
    ]);
    Conditionnement::create([
        'conditionnement' => 'Palette-24',
        'libelle' => 'Palette',
        'multiplicateur' => 24,
    ]);

    $article = new Article(['conditionnement' => 'Carton-6']);
    $article->setRelation('categorie', new CategorieArticle(['conditionnement' => 'Palette-24']));

    expect(app(ConditionnementResolver::class)->forArticle($article))
        ->toBe(['conditionnement' => 'Palette-24', 'libelle' => 'Palette', 'multiplicateur' => 24.0]);
});

it('refuse un multiplicateur inférieur à une pièce', function () {
    $request = new StoreConditionnementRequest;
    $validator = Validator::make([
        'conditionnement' => 'Carton de 12',
        'libelle' => 'Carton',
        'multiplicateur' => 0,
    ], $request->rules(), $request->messages());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('multiplicateur'))
        ->toBe('Le multiplicateur doit être supérieur ou égal à 1.');
});

it('exige un nom de conditionnement distinct du libellé affiché', function () {
    $request = new StoreConditionnementRequest;
    $validator = Validator::make([
        'conditionnement' => '',
        'libelle' => '',
        'multiplicateur' => 12,
    ], $request->rules(), $request->messages());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('conditionnement'))
        ->toBe('Le nom du conditionnement est obligatoire.')
        ->and($validator->errors()->first('libelle'))
        ->toBe('Le libellé est obligatoire.');
});
