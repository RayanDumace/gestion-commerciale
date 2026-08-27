<?php

use App\Models\BillingFormat;

test('getPaperSizeInPoints converts mm to points for ticket with explicit height', function () {
    $format = new BillingFormat([
        'paper_width_mm' => 80,
        'paper_height_mm' => 150,
        'type' => 'ticket',
    ]);

    [$w, $h] = $format->getPaperSizeInPoints();

    expect($w)->toEqual(226.77);
    expect($h)->toEqual(425.2);
});

test('getPaperSizeInPoints converts mm to points for page with explicit height', function () {
    $format = new BillingFormat([
        'paper_width_mm' => 210,
        'paper_height_mm' => 297,
        'type' => 'page',
    ]);

    [$w, $h] = $format->getPaperSizeInPoints();

    expect($w)->toEqual(595.28);
    expect($h)->toEqual(841.89);
});

test('getPaperSizeInPoints uses default height 200 mm for ticket when paper_height_mm is null', function () {
    $format = new BillingFormat([
        'paper_width_mm' => 80,
        'paper_height_mm' => null,
        'type' => 'ticket',
    ]);

    [$w, $h] = $format->getPaperSizeInPoints();

    expect($w)->toEqual(226.77);
    expect($h)->toEqual(566.93);
});

test('getPaperSizeInPoints uses default height 297 mm for page when paper_height_mm is null', function () {
    $format = new BillingFormat([
        'paper_width_mm' => 210,
        'paper_height_mm' => null,
        'type' => 'page',
    ]);

    [$w, $h] = $format->getPaperSizeInPoints();

    expect($w)->toEqual(595.28);
    expect($h)->toEqual(841.89);
});
