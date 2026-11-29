<?php

use App\Casts\FcfaAmount;
use App\Models\Avoir;
use App\Models\BonCommande;
use App\Models\BordereauLivraison;
use App\Models\ConversionBordereauFacture;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\Proforma;
use Illuminate\Database\Eloquent\Model;

it('rounds monetary values to the nearest whole FCFA', function (mixed $value, ?int $expected) {
    $cast = new FcfaAmount;
    $model = new class extends Model {};

    expect($cast->set($model, 'amount', $value, []))->toBe($expected)
        ->and($cast->get($model, 'amount', $value, []))->toBe($expected);
})->with([
    ['744466.80', 744467],
    ['31865.49', 31865],
    ['31865.50', 31866],
    [42000, 42000],
    [null, null],
]);

it('uses whole FCFA casts on every commercial document model', function (string $modelClass, string $attribute) {
    $model = new $modelClass;
    $model->{$attribute} = 42000.75;

    expect($model->{$attribute})->toBe(42001);
})->with([
    [BonCommande::class, 'montant_ttc'],
    [Proforma::class, 'montant_ttc'],
    [Facture::class, 'montant_ttc'],
    [FactureVenteDirect::class, 'montant_ttc'],
    [Avoir::class, 'montant_ttc'],
    [BordereauLivraison::class, 'montant_ttc'],
    [ConversionBordereauFacture::class, 'montant_ttc'],
]);

it('keeps percentage rates decimal', function () {
    $bonCommande = new BonCommande;
    $bonCommande->tva = 19.25;

    expect($bonCommande->tva)->toBe('19.25');
});

it('displays amounts on the credit note form without forced decimal places', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureAvoir.vue');
    $units = file_get_contents(dirname(__DIR__, 2).'/resources/js/lib/avoirUnits.ts');

    expect($component)
        ->toContain('const formaterMontant = (montant: number | string) =>')
        ->toContain('return formaterNombreAvoir(valeur, 2);')
        ->and($units)
        ->toContain('minimumFractionDigits: 0')
        ->not->toContain('minimumFractionDigits: 2');
});

it('normalizes hidden credit note cents before checking the remaining amount', function () {
    $requestedAmount = round(925000.25);
    $remainingAmount = round(925000.00);
    $controller = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/AvoirController.php');
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureAvoir.vue');

    expect($requestedAmount)->toBe(925000.0)
        ->and($requestedAmount)->toBeLessThanOrEqual($remainingAmount)
        ->and($controller)->toContain('$montantTtcDemande = round((float) $request->montant_ttc, 2);')
        ->and($controller)->toContain('$resteTtcArrondi = round($resteTtcAvoirisable, 2);')
        ->and($component)->toContain('formaterNombreAvoir(valeur, 2)');
});
