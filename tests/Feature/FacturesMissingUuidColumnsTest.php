<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('source_proforma_id')->nullable();
        $table->unsignedBigInteger('source_bon_commande_id')->nullable();
        $table->timestamps();
    });
});

function creerProformaUuidFactureTest(string $uuid): object
{
    $id = DB::table('proformas')->insertGetId([
        'uuid' => $uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('proformas')->where('id', $id)->first();
}

function creerBonCommandeUuidFactureTest(string $uuid): object
{
    $id = DB::table('bons_commande')->insertGetId([
        'uuid' => $uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('bons_commande')->where('id', $id)->first();
}

function creerFactureSansUuidSourceTest(?int $proformaId, ?int $bonCommandeId): object
{
    $id = DB::table('factures')->insertGetId([
        'uuid' => 'facture-uuid',
        'source_proforma_id' => $proformaId,
        'source_bon_commande_id' => $bonCommandeId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('factures')->where('id', $id)->first();
}

function appliquerMigrationUuidFacturesTest(string $method = 'up'): void
{
    $migration = require database_path('migrations/2026_11_28_000000_add_missing_uuid_columns_to_factures.php');
    $migration->{$method}();
}

it('ajoute les colonnes UUID manquantes et les remplit depuis les identifiants legacy', function (): void {
    expect(Schema::hasColumn('factures', 'source_proforma_uuid'))->toBeFalse()
        ->and(Schema::hasColumn('factures', 'source_bon_commande_uuid'))->toBeFalse();

    $proforma = creerProformaUuidFactureTest('proforma-uuid');
    $bonCommande = creerBonCommandeUuidFactureTest('bon-commande-uuid');

    $factureLiee = creerFactureSansUuidSourceTest($proforma->id, $bonCommande->id);
    $factureSansSource = creerFactureSansUuidSourceTest(null, null);

    appliquerMigrationUuidFacturesTest();

    expect(Schema::hasColumn('factures', 'source_proforma_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('factures', 'source_bon_commande_uuid'))->toBeTrue()
        ->and(DB::table('factures')->where('id', $factureLiee->id)->first())
        ->toMatchObject([
            'source_proforma_uuid' => $proforma->uuid,
            'source_bon_commande_uuid' => $bonCommande->uuid,
        ])
        ->and(DB::table('factures')->where('id', $factureSansSource->id)->first())
        ->toMatchObject([
            'source_proforma_uuid' => null,
            'source_bon_commande_uuid' => null,
        ]);
});

it('peut être rejouée sans écraser les UUID déjà renseignés', function (): void {
    $proforma = creerProformaUuidFactureTest('proforma-uuid');
    $bonCommande = creerBonCommandeUuidFactureTest('bon-commande-uuid');
    $facture = creerFactureSansUuidSourceTest($proforma->id, $bonCommande->id);

    appliquerMigrationUuidFacturesTest();

    DB::table('factures')->where('id', $facture->id)->update([
        'source_proforma_uuid' => 'uuid-deja-present',
        'source_bon_commande_uuid' => 'uuid-deja-present',
    ]);

    appliquerMigrationUuidFacturesTest();

    expect(DB::table('factures')->where('id', $facture->id)->first())
        ->toMatchObject([
            'source_proforma_uuid' => 'uuid-deja-present',
            'source_bon_commande_uuid' => 'uuid-deja-present',
        ]);
});

it('retire les colonnes lors du rollback', function (): void {
    appliquerMigrationUuidFacturesTest();

    expect(Schema::hasColumn('factures', 'source_proforma_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('factures', 'source_bon_commande_uuid'))->toBeTrue();

    appliquerMigrationUuidFacturesTest('down');

    expect(Schema::hasColumn('factures', 'source_proforma_uuid'))->toBeFalse()
        ->and(Schema::hasColumn('factures', 'source_bon_commande_uuid'))->toBeFalse();
});
