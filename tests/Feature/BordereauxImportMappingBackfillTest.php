<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('transporteurs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('source_bon_commande_id')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('transporteur_uuid')->nullable();
        $table->unsignedBigInteger('facture_normale_id')->nullable();
        $table->string('facture_normale_uuid')->nullable();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->timestamps();
    });
});

afterEach(function (): void {
    config()->set('import.default_transporteur_uuid', null);
    config()->set('import.default_transporteur_id', null);
});

function creerTransporteurBackfillTest(string $uuid): object
{
    $id = DB::table('transporteurs')->insertGetId([
        'uuid' => $uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('transporteurs')->where('id', $id)->first();
}

function creerFactureBackfillTest(string $uuid, ?int $sourceBonCommandeId): object
{
    $id = DB::table('factures')->insertGetId([
        'uuid' => $uuid,
        'source_bon_commande_id' => $sourceBonCommandeId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('factures')->where('id', $id)->first();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function creerBordereauBackfillTest(array $attributes): object
{
    $id = DB::table('bordereaux_livraison')->insertGetId($attributes + [
        'uuid' => (string) Str::uuid(),
        'transporteur_id' => null,
        'transporteur_uuid' => null,
        'facture_normale_id' => null,
        'facture_normale_uuid' => null,
        'bon_commande_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('bordereaux_livraison')->where('id', $id)->first();
}

function appliquerBackfillBordereauxTest(): void
{
    $migration = require database_path('migrations/2026_11_27_240000_backfill_bordereaux_livraison_foreign_keys.php');
    $migration->up();
}

it('remplit les identifiants legacy depuis les UUID sans écraser les valeurs présentes', function (): void {
    $transporteur = creerTransporteurBackfillTest('transporteur-uuid');
    $facture = creerFactureBackfillTest('facture-uuid', null);

    $bordereauUuidSeul = creerBordereauBackfillTest([
        'transporteur_uuid' => $transporteur->uuid,
        'facture_normale_uuid' => $facture->uuid,
    ]);
    $bordereauDejaRenseigne = creerBordereauBackfillTest([
        'transporteur_id' => 99,
        'transporteur_uuid' => $transporteur->uuid,
        'facture_normale_id' => 98,
        'facture_normale_uuid' => $facture->uuid,
    ]);

    appliquerBackfillBordereauxTest();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereauUuidSeul->id)->first())
        ->toMatchObject([
            'transporteur_id' => $transporteur->id,
            'facture_normale_id' => $facture->id,
        ])
        ->and(DB::table('bordereaux_livraison')->where('id', $bordereauDejaRenseigne->id)->first())
        ->toMatchObject([
            'transporteur_id' => 99,
            'facture_normale_id' => 98,
        ]);
});

it('remplit la facture normale uniquement quand le bon de commande mène a une facture unique', function (): void {
    $factureUnique = creerFactureBackfillTest('facture-unique-uuid', 10);
    creerFactureBackfillTest('facture-ambiguous-1-uuid', 20);
    creerFactureBackfillTest('facture-ambiguous-2-uuid', 20);

    $bordereauUnique = creerBordereauBackfillTest(['bon_commande_id' => 10]);
    $bordereauAmbigu = creerBordereauBackfillTest(['bon_commande_id' => 20]);
    $bordereauSansFacture = creerBordereauBackfillTest(['bon_commande_id' => 30]);

    appliquerBackfillBordereauxTest();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereauUnique->id)->value('facture_normale_id'))
        ->toBe($factureUnique->id)
        ->and(DB::table('bordereaux_livraison')->where('id', $bordereauAmbigu->id)->value('facture_normale_id'))
        ->toBeNull()
        ->and(DB::table('bordereaux_livraison')->where('id', $bordereauSansFacture->id)->value('facture_normale_id'))
        ->toBeNull();
});

it('applique le transporteur défaut aux seuls bordereaux sans transporteur', function (): void {
    $transporteurDefaut = creerTransporteurBackfillTest('transporteur-defaut-uuid');
    $autreTransporteur = creerTransporteurBackfillTest('autre-transporteur-uuid');

    config()->set('import.default_transporteur_uuid', $transporteurDefaut->uuid);

    $bordereauSansTransporteur = creerBordereauBackfillTest([]);
    $bordereauAvecUuid = creerBordereauBackfillTest(['transporteur_uuid' => $autreTransporteur->uuid]);
    $bordereauAvecId = creerBordereauBackfillTest(['transporteur_id' => $autreTransporteur->id]);

    appliquerBackfillBordereauxTest();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereauSansTransporteur->id)->first())
        ->toMatchObject([
            'transporteur_id' => $transporteurDefaut->id,
            'transporteur_uuid' => $transporteurDefaut->uuid,
        ])
        ->and(DB::table('bordereaux_livraison')->where('id', $bordereauAvecUuid->id)->first())
        ->toMatchObject([
            'transporteur_id' => $autreTransporteur->id,
            'transporteur_uuid' => $autreTransporteur->uuid,
        ])
        ->and(DB::table('bordereaux_livraison')->where('id', $bordereauAvecId->id)->first())
        ->toMatchObject([
            'transporteur_id' => $autreTransporteur->id,
            'transporteur_uuid' => null,
        ]);
});

it('ne touche pas les bordereaux sans transporteur quand le défaut n est pas configuré', function (): void {
    config()->set('import.default_transporteur_uuid', null);
    config()->set('import.default_transporteur_id', null);

    $bordereau = creerBordereauBackfillTest([]);

    appliquerBackfillBordereauxTest();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereau->id)->first())
        ->toMatchObject([
            'transporteur_id' => null,
            'transporteur_uuid' => null,
        ]);
});
