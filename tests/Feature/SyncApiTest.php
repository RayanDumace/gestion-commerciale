<?php

use App\Services\Sync\SyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('does not require a csrf token for sync api requests', function () {
    config(['sync.remote_token' => 'expected-sync-token']);

    $response = $this->postJson('/api/sync/push', [
        'device_id' => 'test-device',
        'changes' => [],
    ], [
        'Authorization' => 'Bearer invalid-token',
    ]);

    $response->assertUnauthorized();
});

it('normalizes ISO 8601 datetime values before applying remote changes', function () {
    Schema::dropIfExists('sync_test_transporteurs');
    Schema::create('sync_test_transporteurs', function (Blueprint $table): void {
        $table->id();
        $table->uuid('uuid')->unique();
        $table->string('nom');
        $table->timestamp('created_at')->nullable();
        $table->timestamp('updated_at')->nullable();
    });

    $uuid = 'c91d6bd3-dfab-4dc9-9d6d-21bb18796c42';

    $result = app(SyncService::class)->applyRemoteChange([
        'table' => 'sync_test_transporteurs',
        'uuid' => $uuid,
        'operation' => 'created',
        'payload' => [
            'nom' => 'TRANSPORTEUR-DEFAUT',
            'created_at' => '2026-11-27T21:42:15.000000Z',
            'updated_at' => '2026-11-27T21:42:15.000000Z',
        ],
        'occurred_at' => '2026-11-27T21:42:15.000000Z',
    ]);

    expect($result)->toBe('applied');

    $row = DB::table('sync_test_transporteurs')->where('uuid', $uuid)->first();

    expect($row)->not->toBeNull()
        ->and($row->created_at)->toBe('2026-11-27 21:42:15');
});

it('keeps existing not-null values when remote payload sends null', function () {
    Schema::dropIfExists('sync_test_factures');
    Schema::create('sync_test_factures', function (Blueprint $table): void {
        $table->id();
        $table->uuid('uuid')->unique();
        $table->string('vendeur');
        $table->string('statut')->nullable();
        $table->timestamp('updated_at')->nullable();
    });

    $uuid = '2a37b9d5-e8ca-4a5b-a185-87c41bf70fa1';
    DB::table('sync_test_factures')->insert([
        'uuid' => $uuid,
        'vendeur' => 'Vendeur initial',
        'statut' => 'brouillon',
        'updated_at' => '2026-12-01 08:00:00',
    ]);

    $result = app(SyncService::class)->applyRemoteChange([
        'table' => 'sync_test_factures',
        'uuid' => $uuid,
        'operation' => 'updated',
        'payload' => [
            'vendeur' => null,
            'statut' => 'validee',
        ],
        'occurred_at' => '2026-12-01 08:02:38.000000Z',
    ]);

    expect($result)->toBe('applied');

    $row = DB::table('sync_test_factures')->where('uuid', $uuid)->first();

    expect($row)->not->toBeNull()
        ->and($row->vendeur)->toBe('Vendeur initial')
        ->and($row->statut)->toBe('validee');
});
