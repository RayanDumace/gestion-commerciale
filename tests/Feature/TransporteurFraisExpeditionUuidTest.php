<?php

use App\Models\Transporteur;
use App\Models\TransporteurFraisExpedition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('resolves transporteur frais expedition keys through uuid', function (): void {
    $transporteur = Transporteur::query()->create(['nom' => 'Transporteur A']);
    $autre = Transporteur::query()->create(['nom' => 'Transporteur B']);

    expect($transporteur->uuid)->not->toBeEmpty();

    $frais = TransporteurFraisExpedition::query()->create([
        'transporteur_uuid' => $transporteur->uuid,
        'mode_calcul' => 'forfaitaire',
        'montant_base' => 1000,
    ]);

    expect((int) $frais->transporteur_id)->toBe((int) $transporteur->id)
        ->and($frais->transporteur?->uuid)->toBe($transporteur->uuid)
        ->and($transporteur->fraisExpeditions()->pluck('uuid')->all())->toContain($frais->uuid)
        ->and($autre->fraisExpeditions()->count())->toBe(0);
});

it('uses uuid rather than the legacy id for the transporteur relation', function (): void {
    $transporteur = Transporteur::query()->create(['nom' => 'Transporteur A']);
    $autre = Transporteur::query()->create(['nom' => 'Transporteur B']);

    DB::table('transporteur_frais_expeditions')->insert([
        'uuid' => (string) Str::uuid(),
        'transporteur_id' => $autre->id,
        'transporteur_uuid' => $transporteur->uuid,
        'mode_calcul' => 'quantite',
        'montant_base' => 0,
        'montant_par_unite' => 500,
        'actif' => true,
        'par_defaut' => false,
        'ordre' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect($transporteur->fraisExpeditions()->count())->toBe(1)
        ->and($autre->fraisExpeditions()->count())->toBe(0);
});
