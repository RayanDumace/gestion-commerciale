<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Schema::dropIfExists('bordereaux_livraison');
    Schema::dropIfExists('transporteurs');

    Schema::create('transporteurs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom')->nullable();
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->string('transporteur_uuid')->nullable();
        $table->timestamps();
    });
});

afterEach(function (): void {
    config()->set('import.default_transporteur_uuid', null);
    config()->set('import.default_transporteur_id', null);
});

function creerTransporteurDefautTest(string $nom, string $uuid): object
{
    $id = DB::table('transporteurs')->insertGetId([
        'uuid' => $uuid,
        'nom' => $nom,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('transporteurs')->where('id', $id)->first();
}

function creerBordereauTest(?int $transporteurId, ?string $transporteurUuid): object
{
    $id = DB::table('bordereaux_livraison')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'transporteur_id' => $transporteurId,
        'transporteur_uuid' => $transporteurUuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table('bordereaux_livraison')->where('id', $id)->first();
}

function appliquerTransporteurDefautTest(): void
{
    $migration = require database_path('migrations/2026_11_27_230000_apply_default_transporteur_to_bordereaux.php');
    $migration->up();
}

it('applique le transporteur défaut uniquement aux bordereaux sans transporteur', function (): void {
    $transporteurDefaut = creerTransporteurDefautTest('Transporteur défaut', 'transporteur-defaut-uuid');
    $autreTransporteur = creerTransporteurDefautTest('Autre transporteur', 'autre-transporteur-uuid');

    config()->set('import.default_transporteur_uuid', $transporteurDefaut->uuid);

    $sansTransporteur = creerBordereauTest(null, null);
    $dejaParId = creerBordereauTest($autreTransporteur->id, null);
    $dejaParUuid = creerBordereauTest(null, $autreTransporteur->uuid);

    appliquerTransporteurDefautTest();

    expect(DB::table('bordereaux_livraison')->where('id', $sansTransporteur->id)->first())
        ->toMatchObject([
            'transporteur_id' => $transporteurDefaut->id,
            'transporteur_uuid' => $transporteurDefaut->uuid,
        ])
        ->and(DB::table('bordereaux_livraison')->where('id', $dejaParId->id)->first())
        ->toMatchObject([
            'transporteur_id' => $autreTransporteur->id,
            'transporteur_uuid' => null,
        ])
        ->and(DB::table('bordereaux_livraison')->where('id', $dejaParUuid->id)->first())
        ->toMatchObject([
            'transporteur_id' => null,
            'transporteur_uuid' => $autreTransporteur->uuid,
        ]);
});

it('ne touche aucun bordereau quand aucun transporteur défaut n est configuré', function (): void {
    config()->set('import.default_transporteur_uuid', null);
    config()->set('import.default_transporteur_id', null);

    $bordereau = creerBordereauTest(null, null);

    appliquerTransporteurDefautTest();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereau->id)->first())
        ->toMatchObject([
            'transporteur_id' => null,
            'transporteur_uuid' => null,
        ]);
});

it('fonctionne sur le schema legacy sans colonne transporteur_uuid', function (): void {
    Schema::dropIfExists('bordereaux_livraison');

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('transporteur_id')->nullable();
        $table->timestamps();
    });

    $transporteurDefaut = creerTransporteurDefautTest('Transporteur défaut', 'transporteur-defaut-uuid');

    config()->set('import.default_transporteur_id', $transporteurDefaut->id);

    $bordereauId = DB::table('bordereaux_livraison')->insertGetId([
        'transporteur_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    appliquerTransporteurDefautTest();

    expect(DB::table('bordereaux_livraison')->where('id', $bordereauId)->value('transporteur_id'))
        ->toBe($transporteurDefaut->id);
});
