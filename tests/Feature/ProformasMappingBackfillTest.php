<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->string('bon_commande_uuid')->nullable();
        $table->timestamps();
    });
});

function creerFactureProformaTest(string $uuid): object
{
    $id = DB::table('factures')->insertGetId([
        'uuid' => $uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('factures')->where('id', $id)->first();
}

function creerBonCommandeProformaTest(string $uuid): object
{
    $id = DB::table('bons_commande')->insertGetId([
        'uuid' => $uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('bons_commande')->where('id', $id)->first();
}

function creerProformaMappingBackfillTest(array $attributes): object
{
    $id = DB::table('proformas')->insertGetId($attributes + [
        'uuid' => (string) Str::uuid(),
        'facture_id' => null,
        'facture_uuid' => null,
        'bon_commande_id' => null,
        'bon_commande_uuid' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('proformas')->where('id', $id)->first();
}

function appliquerBackfillProformasTest(): void
{
    $migration = require database_path('migrations/2026_11_28_010000_backfill_proformas_foreign_keys.php');
    $migration->up();
}

it('remplit les identifiants legacy depuis les UUID sans écraser les valeurs présentes', function (): void {
    $facture = creerFactureProformaTest('facture-uuid');
    $bonCommande = creerBonCommandeProformaTest('bon-commande-uuid');

    $proformaUuidSeul = creerProformaMappingBackfillTest([
        'facture_uuid' => $facture->uuid,
        'bon_commande_uuid' => $bonCommande->uuid,
    ]);
    $proformaDejaRenseignee = creerProformaMappingBackfillTest([
        'facture_id' => 98,
        'facture_uuid' => $facture->uuid,
        'bon_commande_id' => 97,
        'bon_commande_uuid' => $bonCommande->uuid,
    ]);
    $proformaUuidInconnu = creerProformaMappingBackfillTest([
        'facture_uuid' => 'facture-introuvable-uuid',
        'bon_commande_uuid' => 'bc-introuvable-uuid',
    ]);

    appliquerBackfillProformasTest();

    expect(DB::table('proformas')->where('id', $proformaUuidSeul->id)->first())
        ->toMatchObject([
            'facture_id' => $facture->id,
            'bon_commande_id' => $bonCommande->id,
        ])
        ->and(DB::table('proformas')->where('id', $proformaDejaRenseignee->id)->first())
        ->toMatchObject([
            'facture_id' => 98,
            'bon_commande_id' => 97,
        ])
        ->and(DB::table('proformas')->where('id', $proformaUuidInconnu->id)->first())
        ->toMatchObject([
            'facture_id' => null,
            'bon_commande_id' => null,
        ]);
});

it('peut être rejouée sans changer les valeurs déjà réparées', function (): void {
    $facture = creerFactureProformaTest('facture-uuid');
    $proforma = creerProformaMappingBackfillTest(['facture_uuid' => $facture->uuid]);

    appliquerBackfillProformasTest();

    DB::table('proformas')->where('id', $proforma->id)->update(['facture_id' => 99]);

    appliquerBackfillProformasTest();

    expect(DB::table('proformas')->where('id', $proforma->id)->value('facture_id'))->toBe(99);
});
