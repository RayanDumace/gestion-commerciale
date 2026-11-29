<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code_proforma')->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('reference_externe')->nullable();
        $table->unsignedBigInteger('source_proforma_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('commercial_uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('reference_externe')->nullable();
        $table->unsignedBigInteger('proforma_id')->nullable();
        $table->string('proforma_uuid')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('commercial_uuid')->nullable();
        $table->timestamps();
    });
});

afterEach(function (): void {
    config()->set('import.default_commercial_uuid', null);
    config()->set('import.default_commercial_id', null);
});

function creerCommercialMappingTest(string $uuid): object
{
    $id = DB::table('commerciaux')->insertGetId([
        'uuid' => $uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('commerciaux')->where('id', $id)->first();
}

function creerProformaMappingTest(string $uuid, ?string $code = null): object
{
    $id = DB::table('proformas')->insertGetId([
        'uuid' => $uuid,
        'code_proforma' => $code,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('proformas')->where('id', $id)->first();
}

function creerFactureMappingTest(array $attributes): object
{
    $id = DB::table('factures')->insertGetId($attributes + [
        'uuid' => (string) Str::uuid(),
        'commercial_id' => null,
        'commercial_uuid' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('factures')->where('id', $id)->first();
}

function creerBonCommandeMappingTest(array $attributes): object
{
    $id = DB::table('bons_commande')->insertGetId($attributes + [
        'uuid' => (string) Str::uuid(),
        'proforma_id' => null,
        'proforma_uuid' => null,
        'facture_id' => null,
        'facture_uuid' => null,
        'commercial_id' => null,
        'commercial_uuid' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('bons_commande')->where('id', $id)->first();
}

function appliquerBackfillFacturesBonsCommandeTest(): void
{
    $migration = require database_path('migrations/2026_11_27_250000_backfill_factures_bons_commande_mappings.php');
    $migration->up();
}

it('remplit les identifiants legacy depuis les UUID sans écraser les valeurs présentes', function (): void {
    $commercial = creerCommercialMappingTest('commercial-uuid');
    $proforma = creerProformaMappingTest('proforma-uuid');
    $facture = creerFactureMappingTest([]);

    $factureUuidSeul = creerFactureMappingTest(['commercial_uuid' => $commercial->uuid]);
    $bonCommandeUuidSeul = creerBonCommandeMappingTest([
        'proforma_uuid' => $proforma->uuid,
        'facture_uuid' => $facture->uuid,
        'commercial_uuid' => $commercial->uuid,
    ]);
    $bonCommandeDejaRenseigne = creerBonCommandeMappingTest([
        'facture_id' => 98,
        'facture_uuid' => $facture->uuid,
    ]);
    $bonCommandeUuidInconnu = creerBonCommandeMappingTest([
        'facture_uuid' => 'facture-introuvable-uuid',
    ]);

    appliquerBackfillFacturesBonsCommandeTest();

    expect(DB::table('factures')->where('id', $factureUuidSeul->id)->value('commercial_id'))
        ->toBe($commercial->id)
        ->and(DB::table('bons_commande')->where('id', $bonCommandeUuidSeul->id)->first())
        ->toMatchObject([
            'proforma_id' => $proforma->id,
            'facture_id' => $facture->id,
            'commercial_id' => $commercial->id,
        ])
        ->and(DB::table('bons_commande')->where('id', $bonCommandeDejaRenseigne->id)->value('facture_id'))
        ->toBe(98)
        ->and(DB::table('bons_commande')->where('id', $bonCommandeUuidInconnu->id)->value('facture_id'))
        ->toBeNull();
});

it('applique le commercial défaut aux seuls documents sans commercial', function (): void {
    $commercialDefaut = creerCommercialMappingTest('commercial-defaut-uuid');
    $autreCommercial = creerCommercialMappingTest('autre-commercial-uuid');

    config()->set('import.default_commercial_uuid', $commercialDefaut->uuid);

    $factureSansCommercial = creerFactureMappingTest([]);
    $bonCommandeSansCommercial = creerBonCommandeMappingTest([]);
    $factureAvecCommercial = creerFactureMappingTest(['commercial_id' => $autreCommercial->id]);
    $bonCommandeAvecUuid = creerBonCommandeMappingTest(['commercial_uuid' => $autreCommercial->uuid]);

    appliquerBackfillFacturesBonsCommandeTest();

    expect(DB::table('factures')->where('id', $factureSansCommercial->id)->first())
        ->toMatchObject([
            'commercial_id' => $commercialDefaut->id,
            'commercial_uuid' => $commercialDefaut->uuid,
        ])
        ->and(DB::table('bons_commande')->where('id', $bonCommandeSansCommercial->id)->first())
        ->toMatchObject([
            'commercial_id' => $commercialDefaut->id,
            'commercial_uuid' => $commercialDefaut->uuid,
        ])
        ->and(DB::table('factures')->where('id', $factureAvecCommercial->id)->first())
        ->toMatchObject([
            'commercial_id' => $autreCommercial->id,
            'commercial_uuid' => null,
        ])
        ->and(DB::table('bons_commande')->where('id', $bonCommandeAvecUuid->id)->first())
        ->toMatchObject([
            'commercial_id' => $autreCommercial->id,
            'commercial_uuid' => $autreCommercial->uuid,
        ]);
});

it('ne touche pas les documents sans commercial quand le défaut n est pas configuré', function (): void {
    config()->set('import.default_commercial_uuid', null);
    config()->set('import.default_commercial_id', null);

    $facture = creerFactureMappingTest([]);
    $bonCommande = creerBonCommandeMappingTest([]);

    appliquerBackfillFacturesBonsCommandeTest();

    expect(DB::table('factures')->where('id', $facture->id)->first())
        ->toMatchObject([
            'commercial_id' => null,
            'commercial_uuid' => null,
        ])
        ->and(DB::table('bons_commande')->where('id', $bonCommande->id)->first())
        ->toMatchObject([
            'commercial_id' => null,
            'commercial_uuid' => null,
        ]);
});

function appliquerBackfillProformaReferenceTest(): void
{
    $migration = require database_path('migrations/2026_11_27_260000_backfill_proforma_id_from_reference.php');
    $migration->up();
}

it('reconnecte le proforma via reference_externe sans deviner à partir du suffixe', function (): void {
    $proforma = creerProformaMappingTest('proforma-code-uuid', 'PR0112260430090251');

    $bonCommande = creerBonCommandeMappingTest([
        'reference_externe' => 'pr0112260430090251',
    ]);
    $facture = creerFactureMappingTest(['reference_externe' => 'PR0112260430090251']);
    $bonCommandeSansReference = creerBonCommandeMappingTest([]);

    appliquerBackfillProformaReferenceTest();

    expect(DB::table('bons_commande')->where('id', $bonCommande->id)->value('proforma_id'))
        ->toBe($proforma->id)
        ->and(DB::table('bons_commande')->where('id', $bonCommandeSansReference->id)->value('proforma_id'))
        ->toBeNull()
        ->and(DB::table('factures')->where('id', $facture->id)->value('source_proforma_id'))
        ->toBe($proforma->id);
});
