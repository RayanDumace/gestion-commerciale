<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    $uuidTables = [
        'livraisons', 'avoirs', 'commerciaux', 'caissiers', 'caisses',
    ];

    foreach ($uuidTables as $table) {
        Schema::create($table, function (Blueprint $table): void {
            $table->id();
            $table->string('uuid')->nullable();
            $table->timestamps();
        });
    }

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->timestamps();
    });

    Schema::create('ecritures_comptables', function (Blueprint $table): void {
        $table->id();
        $table->string('type_source')->nullable();
        $table->unsignedBigInteger('source_id')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->timestamps();
    });

    Schema::create('caissier_caisse', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('caissier_id')->nullable();
        $table->unsignedBigInteger('caisse_id')->nullable();
        $table->timestamps();
    });

    Schema::create('sessions', function (Blueprint $table): void {
        $table->string('session_hash')->primary();
        $table->unsignedBigInteger('user_id')->nullable();
    });

    Schema::create('location_retours', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_anomalie_id')->nullable();
        $table->timestamps();
    });
});

function creerCibleUuidPolymorphiqueTest(string $table, string $uuid): object
{
    $id = DB::table($table)->insertGetId([
        'uuid' => $uuid,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return DB::table($table)->where('id', $id)->first();
}

function appliquerMigrationUuidPolymorphiqueTest(string $method = 'up'): void
{
    $migration = require database_path('migrations/2026_11_28_040000_add_uuid_columns_to_polymorphic_and_remaining_tables.php');
    $migration->{$method}();
}

it('remplit les UUID polymorphiques depuis le type et l identifiant legacy', function (): void {
    $livraison = creerCibleUuidPolymorphiqueTest('livraisons', 'livraison-uuid');
    $avoir = creerCibleUuidPolymorphiqueTest('avoirs', 'avoir-uuid');
    $commercial = creerCibleUuidPolymorphiqueTest('commerciaux', 'commercial-uuid');
    $caissier = creerCibleUuidPolymorphiqueTest('caissiers', 'caissier-uuid');
    $caisse = creerCibleUuidPolymorphiqueTest('caisses', 'caisse-uuid');

    $logId = DB::table('activity_logs')->insertGetId([
        'model_type' => 'App\\Models\\Livraison',
        'model_id' => $livraison->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ecritureId = DB::table('ecritures_comptables')->insertGetId([
        'type_source' => 'avoir',
        'source_id' => $avoir->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $userId = DB::table('users')->insertGetId([
        'uuid' => 'user-uuid',
        'authenticatable_type' => 'App\\Models\\Commercial',
        'authenticatable_id' => $commercial->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $pivotId = DB::table('caissier_caisse')->insertGetId([
        'caissier_id' => $caissier->id,
        'caisse_id' => $caisse->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('sessions')->insert([
        'session_hash' => 'session-1',
        'user_id' => $userId,
    ]);

    appliquerMigrationUuidPolymorphiqueTest();

    expect(DB::table('activity_logs')->where('id', $logId)->value('model_uuid'))->toBe('livraison-uuid')
        ->and(DB::table('ecritures_comptables')->where('id', $ecritureId)->value('source_uuid'))->toBe('avoir-uuid')
        ->and(DB::table('users')->where('id', $userId)->value('authenticatable_uuid'))->toBe('commercial-uuid')
        ->and(DB::table('caissier_caisse')->where('id', $pivotId)->first())
        ->toMatchObject([
            'caissier_uuid' => 'caissier-uuid',
            'caisse_uuid' => 'caisse-uuid',
        ])
        ->and(DB::table('sessions')->where('session_hash', 'session-1')->value('user_uuid'))->toBe('user-uuid')
        ->and(Schema::hasColumn('location_retours', 'facture_anomalie_uuid'))->toBeTrue();
});

it('ajoute les colonnes même sans table cible et reste rejouable', function (): void {
    appliquerMigrationUuidPolymorphiqueTest();
    appliquerMigrationUuidPolymorphiqueTest();

    expect(Schema::hasColumn('location_retours', 'facture_anomalie_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('productions', 'entrepot_uuid'))->toBeFalse();
});

it('retire les colonnes lors du rollback', function (): void {
    appliquerMigrationUuidPolymorphiqueTest();

    expect(Schema::hasColumn('activity_logs', 'model_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('caissier_caisse', 'caisse_uuid'))->toBeTrue();

    appliquerMigrationUuidPolymorphiqueTest('down');

    expect(Schema::hasColumn('activity_logs', 'model_uuid'))->toBeFalse()
        ->and(Schema::hasColumn('caissier_caisse', 'caisse_uuid'))->toBeFalse();
});
