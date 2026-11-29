<?php

use App\Support\NumberDisplay;

it('supprime uniquement les zéros décimaux inutiles', function (int|float|string|null $value, int $precision, string $expected) {
    expect(NumberDisplay::format($value, $precision, ',', ' '))->toBe($expected);
})->with([
    [45000, 2, '45 000'], ['45000.00', 2, '45 000'],
    [0, 2, '0'], [null, 2, '0'], [2, 4, '2'],
    [0.5, 2, '0,5'], [19.25, 2, '19,25'],
    [0.125, 3, '0,125'], [1.2345, 4, '1,2345'],
    [-1000.5, 2, '-1 000,5'], [0.9999, 2, '1'],
    [1000, 0, '1 000'], [1.239, 2, '1,24'],
]);

it('conserve les arrondis existants et les séparateurs de chaque document', function () {
    foreach ([0, 1, 1000, 10000.5, 19.25, -19.25, 0.001, 0.9999] as $value) {
        foreach ([0, 1, 2, 3, 4] as $precision) {
            $before = number_format($value, $precision, '.', '');
            $after = NumberDisplay::format($value, $precision, '.', '');
            expect((float) $after)->toBe((float) $before);
        }
    }
    expect(NumberDisplay::format(1200.5, 2))->toBe('1,200.5')
        ->and(NumberDisplay::format(1200.5, 2, ',', '.'))->toBe('1.200,5');
});
