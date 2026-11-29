<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
    });

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('user_uuid')->nullable();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('assigned_by');
        $table->string('assigned_by_uuid')->nullable();
    });

    Schema::create('livraison_points', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
    });

    Schema::create('livraison_point_articles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('livraison_point_id')->nullable();
        $table->string('livraison_point_uuid')->nullable();
    });
});

function appliquerRepairOrphelinsTest(): void
{
    $migration = require database_path('migrations/2026_11_28_073021_clear_orphan_legacy_uuid_ids.php');
    $migration->up();
}

it('remplit les UUID resolvables et vide les identifiants legacy caducs', function (): void {
    DB::table('users')->insert([
        ['id' => 2, 'uuid' => 'user-2-uuid'],
    ]);
    DB::table('livraison_points')->insert([
        ['id' => 1, 'uuid' => 'livraison-point-1-uuid'],
    ]);

    DB::table('activity_logs')->insert([
        ['id' => 1, 'user_id' => 2, 'user_uuid' => null],
        ['id' => 2, 'user_id' => 99, 'user_uuid' => null],
        ['id' => 3, 'user_id' => null, 'user_uuid' => null],
    ]);
    DB::table('user_roles')->insert([
        ['id' => 1, 'assigned_by' => 99, 'assigned_by_uuid' => null],
    ]);
    DB::table('livraison_point_articles')->insert([
        ['id' => 1, 'livraison_point_id' => 1, 'livraison_point_uuid' => null],
        ['id' => 2, 'livraison_point_id' => 8, 'livraison_point_uuid' => null],
    ]);

    appliquerRepairOrphelinsTest();

    expect(DB::table('activity_logs')->where('id', 1)->first())
        ->toMatchObject(['user_id' => 2, 'user_uuid' => 'user-2-uuid'])
        ->and(DB::table('activity_logs')->where('id', 2)->first())
        ->toMatchObject(['user_id' => null, 'user_uuid' => null])
        ->and(DB::table('activity_logs')->where('id', 3)->first())
        ->toMatchObject(['user_id' => null, 'user_uuid' => null])
        ->and(DB::table('user_roles')->where('id', 1)->first())
        ->toMatchObject(['assigned_by' => null, 'assigned_by_uuid' => null])
        ->and(DB::table('livraison_point_articles')->where('id', 1)->first())
        ->toMatchObject(['livraison_point_id' => 1, 'livraison_point_uuid' => 'livraison-point-1-uuid'])
        ->and(DB::table('livraison_point_articles')->where('id', 2)->first())
        ->toMatchObject(['livraison_point_id' => null, 'livraison_point_uuid' => null]);
});

it('peut être rejouee sans réintroduire les identifiants caducs', function (): void {
    DB::table('activity_logs')->insert([
        ['id' => 1, 'user_id' => 99, 'user_uuid' => null],
    ]);

    appliquerRepairOrphelinsTest();
    appliquerRepairOrphelinsTest();

    expect(DB::table('activity_logs')->where('id', 1)->first())
        ->toMatchObject(['user_id' => null, 'user_uuid' => null]);
});
