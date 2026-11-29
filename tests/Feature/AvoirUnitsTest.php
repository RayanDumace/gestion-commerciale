<?php

use App\Http\Controllers\AvoirController;
use App\Models\Article;
use App\Models\Avoir;
use App\Models\EntreeStock;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneAvoir;
use App\Models\LigneEntreeStock;
use App\Models\LigneFacture;
use App\Models\LigneFactureVenteDirect;
use App\Models\ParametreSociete;
use App\Models\StockParEntrepot;
use App\Services\ConditionnementResolver;
use App\Support\AvoirUnit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $resolver = Mockery::mock(ConditionnementResolver::class);
    $resolver->shouldReceive('forArticle')->andReturn([
        'conditionnement' => 'Carton-12', 'libelle' => 'Bouteille', 'multiplicateur' => 12.0,
    ]);
    app()->instance(ConditionnementResolver::class, $resolver);
});

function facturePourAvoir(string $typeFacture, string $typeUnite, float $multiplicateur): Facture|FactureVenteDirect
{
    $ligne = $typeFacture === 'directe' ? new LigneFactureVenteDirect : new LigneFacture;
    $ligne->forceFill([
        'article_id' => 10, 'quantite' => 2, 'multiplicateur' => $multiplicateur,
        $typeFacture === 'directe' ? 'prix_pour' : 'type_unite' => $typeUnite,
    ]);
    $article = new Article(['nom' => 'Vin', 'conditionnement' => 'Carton-12']);
    $article->setRelation('categorie', null);
    $ligne->setRelation('article', $article);
    $facture = $typeFacture === 'directe' ? new FactureVenteDirect : new Facture;
    $facture->id = 1;
    $facture->setRelation('lignes', collect([$ligne]));

    return $facture;
}

it('conserve les unités facturées et refuse le multiplicateur envoyé par le navigateur', function (string $typeFacture, string $typeRetour, float $attendu) {
    $facture = facturePourAvoir($typeFacture, 'pack', 6);
    $method = new ReflectionMethod(AvoirController::class, 'normaliserUnitesAvoir');
    $lignes = $method->invoke(new AvoirController, [[
        'article_id' => 10, 'quantite_avoir' => 0.5, 'type_saisie_retour' => $typeRetour, 'multiplicateur_retour' => 999,
    ]], $facture);

    expect($lignes[0]['multiplicateur_retour'])->toBe($attendu)
        ->and($lignes[0]['conditionnement'])->toBe('Carton-12')
        ->and($lignes[0]['conditionnement_libelle'])->toBe('Bouteille');
})->with([
    ['directe', 'pack', 6.0], ['convertie', 'pack', 6.0],
    ['directe', 'piece', 1.0], ['convertie', 'piece', 1.0],
]);

it('calcule les quantités facturées en pièces avec le multiplicateur historique', function (string $typeFacture, string $typeUnite, float $attendu) {
    $method = new ReflectionMethod(AvoirController::class, 'getQuantitesFactureEnPieces');
    expect($method->invoke(new AvoirController, facturePourAvoir($typeFacture, $typeUnite, 6)))->toBe([10 => $attendu]);
})->with([
    ['directe', 'pack', 12.0], ['convertie', 'pack', 12.0],
    ['directe', 'piece', 2.0], ['convertie', 'piece', 2.0],
]);

it('conserve un multiplicateur de un et les fractions lors des mouvements de stock', function (string $type, float $facteur, float $attendu) {
    $ligne = new LigneAvoir(['quantite_avoir' => 0.5, 'type_saisie_retour' => $type, 'multiplicateur_retour' => $facteur]);
    expect(AvoirUnit::quantiteStock($ligne))->toBe($attendu);
})->with([['pack', 6, 3.0], ['pack', 1, 0.5], ['piece', 6, 0.5]]);

it('retombe sur le conditionnement de l’article quand le pack est enregistré avec un multiplicateur de un', function () {
    $facture = facturePourAvoir('convertie', 'pack', 1);
    $method = new ReflectionMethod(AvoirController::class, 'normaliserUnitesAvoir');
    $lignes = $method->invoke(new AvoirController, [[
        'article_id' => 10, 'quantite_avoir' => 1, 'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 1,
    ]], $facture);

    expect($lignes[0]['multiplicateur_retour'])->toBe(12.0);
});

it('recalcule en pièces un ancien retour pack dont le multiplicateur vaut un', function () {
    $ligne = new LigneAvoir(['quantite_avoir' => 2, 'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 1]);
    $ligne->setRelation('article', new Article(['nom' => 'Vin', 'conditionnement' => 'Carton-12']));

    expect(AvoirUnit::multiplicateurRetour($ligne))->toBe(12.0)
        ->and(AvoirUnit::quantiteStock($ligne))->toBe(24.0);
});

it('conserve les libellés et le multiplicateur enregistrés à la modification', function () {
    $source = facturePourAvoir('convertie', 'pack', 12)->lignes->first();
    $existante = new LigneAvoir([
        'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 6,
        'conditionnement' => 'Pack-6', 'conditionnement_libelle' => 'Bouteille',
    ]);
    expect(AvoirUnit::retour($source, 'pack', $existante))->toBe([
        'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 6.0,
        'conditionnement' => 'Pack-6', 'conditionnement_libelle' => 'Bouteille',
    ]);
});

it('affiche le prix de retour cohérent avec le montant sans reconversion du prix historique', function () {
    $ligne = new LigneAvoir([
        'quantite_avoir' => 2, 'type_saisie_retour' => 'piece', 'prix_unitaire' => 45000, 'montant_ht' => 15000,
    ]);
    expect($ligne->prix_unitaire_retour)->toBe(7500.0)
        ->and($ligne->toArray()['prix_unitaire_retour'])->toBe(7500.0);
});

it('préserve les fractions après migration et relecture en base', function () {
    Schema::create('lignes_avoirs', function (Blueprint $table): void {
        $table->id();
        $table->integer('quantite_avoir');
        $table->decimal('multiplicateur_retour', 10, 2)->default(1);
        $table->timestamps();
    });
    $migration = require database_path('migrations/2026_09_17_193729_preserve_units_and_decimal_quantities_on_lignes_avoirs.php');
    $migration->up();
    $ligne = LigneAvoir::create(['quantite_avoir' => 0.5, 'multiplicateur_retour' => 6.125, 'conditionnement' => 'Pack', 'conditionnement_libelle' => 'Bouteille']);
    expect($ligne->fresh()->quantite_avoir)->toBe('0.5000')
        ->and($ligne->fresh()->multiplicateur_retour)->toBe('6.1250');
    $migration->down();
    expect((float) $ligne->fresh()->quantite_avoir)->toBe(0.5);
    Schema::dropIfExists('lignes_avoirs');
});

it('rend le PDF avec le conditionnement enregistré, la fraction et le prix du retour', function () {
    $ligne = new LigneAvoir([
        'quantite_avoir' => 0.5, 'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 6,
        'conditionnement' => 'Pack-6', 'conditionnement_libelle' => 'Bouteille',
        'prix_unitaire' => 7500, 'montant_ht' => 22500,
    ]);
    $ligne->setRelation('article', new Article(['nom' => 'Vin', 'conditionnement' => 'Carton-12']));
    $avoir = new Avoir(['code_avoir' => 'AV-TEST', 'motif' => 'retour_article', 'montant_ht' => 22500, 'montant_ttc' => 22500]);
    $avoir->setRelation('lignes', collect([$ligne]));
    foreach (['client', 'facture', 'factureConvertie', 'creePar', 'validePar'] as $relation) {
        $avoir->setRelation($relation, null);
    }
    $entreprise = new ParametreSociete(['nom' => 'Test', 'modele_header' => 'minimal', 'modele_footer' => 'simple']);
    $html = view('pdf.avoir-detail', compact('avoir', 'entreprise'))->render();
    expect($html)->toContain('0,5', 'Pack-6', '45 000 FCFA/Pack-6', '3 Bouteille');
});

it('refuse les unités inconnues et les articles hors facture', function (int $articleId, string $type) {
    $method = new ReflectionMethod(AvoirController::class, 'normaliserUnitesAvoir');
    $method->invoke(new AvoirController, [['article_id' => $articleId, 'type_saisie_retour' => $type]], facturePourAvoir('directe', 'pack', 6));
})->with([[10, 'inconnue'], [99, 'piece']])->throws(\Illuminate\Validation\ValidationException::class);

it('contrôle les restes en pièces et cumule les lignes du même article', function () {
    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->integer('facture_reference');
        $table->string('facture_type');
        $table->string('statut');
        $table->string('motif');
    });
    Schema::create('lignes_avoirs', function (Blueprint $table): void {
        $table->id();
        $table->integer('avoir_id');
        $table->integer('article_id');
        $table->decimal('quantite_avoir', 15, 4);
        $table->string('type_saisie_retour');
        $table->decimal('multiplicateur_retour', 12, 4);
    });
    $avoir = new Avoir(['facture_reference' => 1, 'facture_type' => 'facture', 'statut' => 'valide', 'motif' => 'retour_article']);
    $avoir->timestamps = false;
    $avoir->save();
    $ligne = new LigneAvoir(['avoir_id' => $avoir->id, 'article_id' => 10, 'quantite_avoir' => 0.5, 'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 6]);
    $ligne->timestamps = false;
    $ligne->save();
    $method = new ReflectionMethod(AvoirController::class, 'verifierQuantitesRetour');
    $facture = facturePourAvoir('convertie', 'pack', 6);
    $retour = ['article_id' => 10, 'quantite_avoir' => 1.5, 'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 6];
    expect($method->invoke(new AvoirController, [$retour], $facture))->toBeNull();
    expect(fn () => $method->invoke(new AvoirController, [$retour, $retour], $facture))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
    $avoir->motif = 'remise_commerciale';
    $avoir->save();
    $retour['quantite_avoir'] = 2;
    expect($method->invoke(new AvoirController, [$retour], $facture))->toBeNull();
    Schema::dropIfExists('lignes_avoirs');
    Schema::dropIfExists('avoirs');
});

it('utilise les unités mémorisées et les prix effectifs dans le helper des écrans', function () {
    $process = new \Symfony\Component\Process\Process(['node', '--input-type=module', '-e', <<<'JS'
import fs from 'node:fs';
import ts from 'typescript';
import assert from 'node:assert/strict';
import { parse, compileScript, compileTemplate } from '@vue/compiler-sfc';
for (const name of ['FactureAvoir', 'ConsultAvoir']) {
    const filename = `resources/js/components/viewsExSafe/${name}.vue`;
    const { descriptor, errors } = parse(fs.readFileSync(filename, 'utf8'), { filename });
    assert.equal(errors.length, 0);
    assert.ok(descriptor.template?.content);
    const script = compileScript(descriptor, { id: name });
    const template = compileTemplate({ source: descriptor.template.content, filename, id: name, compilerOptions: { bindingMetadata: script.bindings, expressionPlugins: ['typescript'] } });
    assert.deepEqual(template.errors, []);
}
const compile = path => ts.transpileModule(fs.readFileSync(path, 'utf8'), { compilerOptions: { module: ts.ModuleKind.ESNext } }).outputText;
const moduleUrl = source => `data:text/javascript;base64,${Buffer.from(source).toString('base64')}`;
const conditionnementUrl = moduleUrl(compile('resources/js/lib/conditionnement.ts'));
const source = compile('resources/js/lib/avoirUnits.ts').replace("'./conditionnement'", JSON.stringify(conditionnementUrl));
const { conditionnementAvoir, prixUnitaireAvoir, formaterNombreAvoir } = await import(moduleUrl(source));
assert.equal(formaterNombreAvoir("2.0000"), "2");
assert.equal(formaterNombreAvoir("0.5000"), "0,5");
assert.equal(formaterNombreAvoir("19.2500"), "19,25");
assert.equal(formaterNombreAvoir("45000.00", 2).replace(/\s/g, ""), "45000");
assert.equal(formaterNombreAvoir(null), "0");
assert.equal(formaterNombreAvoir(0.125), "0,125");
const ligne = { quantite_avoir: 2, montant_ht: 15000, prix_unitaire: 45000, conditionnement: 'Pack-6', conditionnement_libelle: 'Bouteille', multiplicateur_retour: 6, article: { conditionnement_nom: 'Carton-12', conditionnement_libelle: 'Bouteille', conditionnement_multiplicateur: 12 } };
assert.deepEqual(conditionnementAvoir(ligne), { conditionnement: 'Pack-6', libelle: 'Bouteille', multiplicateur: 6 });
assert.equal(prixUnitaireAvoir(ligne), 7500);
assert.equal(prixUnitaireAvoir({ ...ligne, montant_ht: 0 }), 0);
assert.equal(prixUnitaireAvoir({ ...ligne, prix_unitaire_retour: 8000 }), 8000);
JS], base_path());
    $process->mustRun();
    expect($process->isSuccessful())->toBeTrue();
});

it('corrige une ancienne entrée de retour enregistrée en pièces au lieu de packs', function () {
    foreach (['avoirs', 'lignes_avoirs', 'articles', 'factures', 'facture_vente_directs', 'entrees_stock', 'lignes_entree_stock', 'stocks_par_agence', 'mouvements_stock'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('nom');
        $table->decimal('stock_actuel', 15, 3)->default(0);
        $table->timestamps();
    });
    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->integer('agence_id');
    });
    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->integer('agence_id');
    });
    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->string('code_avoir');
        $table->integer('facture_reference');
        $table->string('facture_type');
        $table->string('motif');
        $table->string('statut');
        $table->timestamps();
    });
    Schema::create('lignes_avoirs', function (Blueprint $table): void {
        $table->id();
        $table->integer('avoir_id');
        $table->integer('article_id');
        $table->decimal('quantite_avoir', 15, 4);
        $table->string('type_saisie_retour');
        $table->decimal('multiplicateur_retour', 12, 4);
        $table->string('conditionnement')->nullable();
        $table->string('conditionnement_libelle')->nullable();
        $table->decimal('montant_ht', 15, 2);
        $table->decimal('prix_unitaire', 15, 2)->default(0);
        $table->timestamps();
    });
    Schema::create('entrees_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('numero');
        $table->timestamps();
        $table->softDeletes();
    });
    Schema::create('lignes_entree_stock', function (Blueprint $table): void {
        $table->id();
        $table->integer('entree_stock_id');
        $table->integer('article_id');
        $table->decimal('quantite', 12, 2);
        $table->string('unite');
        $table->string('type_saisie')->nullable();
        $table->decimal('multiplicateur', 12, 4)->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('montant_total_ht', 14, 2)->nullable();
        $table->timestamps();
    });
    Schema::create('stocks_par_agence', function (Blueprint $table): void {
        $table->id();
        $table->integer('article_id');
        $table->integer('entrepot_id');
        $table->decimal('stock_actuel', 15, 3)->default(0);
        $table->timestamps();
    });
    Schema::create('mouvements_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('numero');
        $table->integer('article_id');
        $table->string('type');
        $table->decimal('quantite', 12, 2);
        $table->decimal('prix_unitaire', 12, 2)->nullable();
        $table->decimal('montant_total_ht', 14, 2)->nullable();
        $table->timestamps();
    });

    Article::query()->insert(['id' => 10, 'nom' => 'Vin', 'stock_actuel' => 5]);
    Facture::query()->insert(['id' => 1, 'agence_id' => 7]);
    Avoir::query()->insert(['id' => 1, 'code_avoir' => 'FA-TEST', 'facture_reference' => 1, 'facture_type' => 'facture', 'motif' => 'retour_article', 'statut' => 'valide']);
    LigneAvoir::query()->insert([
        'id' => 1, 'avoir_id' => 1, 'article_id' => 10, 'quantite_avoir' => 2,
        'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 1,
        'conditionnement' => 'Carton-12', 'conditionnement_libelle' => 'Bouteille', 'montant_ht' => 200,
    ]);
    EntreeStock::query()->insert(['id' => 1, 'numero' => 'FA-TEST']);
    LigneEntreeStock::query()->insert([
        'id' => 1, 'entree_stock_id' => 1, 'article_id' => 10, 'quantite' => 1,
        'unite' => 'unité', 'type_saisie' => null, 'multiplicateur' => null,
        'conditionnement' => null, 'prix_achat' => 200, 'montant_total_ht' => 200,
    ]);
    StockParEntrepot::query()->insert(['article_id' => 10, 'entrepot_id' => 7, 'stock_actuel' => 0]);
    DB::table('mouvements_stock')->insert([
        'numero' => 'FA-TEST', 'article_id' => 10, 'type' => 'entrée', 'quantite' => 1,
        'prix_unitaire' => 200, 'montant_total_ht' => 200,
    ]);

    $this->artisan('avoirs:corriger-retours', ['--avoir' => 'FA-TEST'])->assertExitCode(0);

    $ligne = LigneAvoir::find(1);
    $ligneEntree = LigneEntreeStock::find(1);
    $mouvement = DB::table('mouvements_stock')->where('numero', 'FA-TEST')->first();

    expect((float) $ligne->multiplicateur_retour)->toBe(12.0)
        ->and((float) $ligneEntree->quantite)->toBe(24.0)
        ->and($ligneEntree->type_saisie)->toBe('pack')
        ->and((float) $ligneEntree->multiplicateur)->toBe(12.0)
        ->and((float) $ligneEntree->prix_achat)->toBe(8.33)
        ->and((float) $ligneEntree->montant_total_ht)->toBe(200.0)
        ->and((float) $mouvement->quantite)->toBe(24.0)
        ->and(round((float) $mouvement->prix_unitaire, 2))->toBe(8.33)
        ->and((float) Article::find(10)->stock_actuel)->toBe(28.0)
        ->and((float) StockParEntrepot::where('article_id', 10)->where('entrepot_id', 7)->value('stock_actuel'))->toBe(23.0);

    foreach (['avoirs', 'lignes_avoirs', 'articles', 'factures', 'facture_vente_directs', 'entrees_stock', 'lignes_entree_stock', 'stocks_par_agence', 'mouvements_stock'] as $table) {
        Schema::dropIfExists($table);
    }
});

it('rattache les retours de stock à la bonne agence pour chaque type de facture', function () {
    foreach (['factures', 'facture_vente_directs'] as $tableName) {
        Schema::create($tableName, function (Blueprint $table): void {
            $table->id();
            $table->integer('agence_id');
        });
    }
    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
    });
    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->integer('facture_reference');
        $table->string('facture_type')->nullable();
        $table->string('statut');
        $table->string('motif');
    });
    Schema::create('lignes_avoirs', function (Blueprint $table): void {
        $table->id();
        $table->integer('avoir_id');
        $table->integer('article_id');
        $table->decimal('quantite_avoir', 15, 4);
        $table->string('type_saisie_retour');
        $table->decimal('multiplicateur_retour', 12, 4);
    });
    Facture::query()->insert(['id' => 1, 'agence_id' => 2]);
    FactureVenteDirect::query()->insert(['id' => 1, 'agence_id' => 1]);
    foreach (['facture_vente_direct', 'facture'] as $index => $type) {
        Avoir::query()->insert(['id' => $index + 1, 'facture_reference' => 1, 'facture_type' => $type, 'statut' => 'valide', 'motif' => 'retour_article']);
        LigneAvoir::query()->insert(['id' => $index + 1, 'avoir_id' => $index + 1, 'article_id' => 10, 'quantite_avoir' => 0.5, 'type_saisie_retour' => 'pack', 'multiplicateur_retour' => 6]);
    }
    $method = new ReflectionMethod(\App\Http\Controllers\StockParEntrepotController::class, 'lignesRetourStock');
    foreach ([1, 2] as $agence) {
        $stock = new \App\Models\StockParEntrepot(['article_id' => 10, 'entrepot_id' => $agence]);
        $lignes = $method->invoke(new \App\Http\Controllers\StockParEntrepotController, $stock)->get();
        expect($lignes->pluck('avoir_id')->all())->toBe([$agence])
            ->and($lignes->sum(fn (LigneAvoir $ligne): float => AvoirUnit::quantiteStock($ligne)))->toBe(3.0);
    }
    foreach (['lignes_avoirs', 'avoirs', 'articles', 'factures', 'facture_vente_directs'] as $tableName) {
        Schema::dropIfExists($tableName);
    }
});
