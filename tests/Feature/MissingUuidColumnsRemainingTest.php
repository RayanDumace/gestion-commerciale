<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('locations', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('source_location_id')->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('source_location_id')->nullable();
        $table->timestamps();
    });

    Schema::create('livraisons', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('livraison_points', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('livraison_id')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('livraison_point_articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('livraison_point_id')->nullable();
        $table->unsignedBigInteger('ligne_livraison_id')->nullable();
        $table->unsignedBigInteger('article_id')->nullable();
        $table->timestamps();
    });

    Schema::create('user_presences', function (Blueprint $table): void {
        $table->string('session_hash')->primary();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('uuid')->nullable();
    });
});

function creerCibleUuidRestantTest(string $table, string $uuid): object
{
    $attributes = ['uuid' => $uuid];

    if (in_array($table, ['user_presences'], true)) {
        $attributes = ['session_hash' => $uuid, 'uuid' => $uuid];
    } else {
        $attributes['created_at'] = now();
        $attributes['updated_at'] = now();
    }

    $id = DB::table($table)->insertGetId($attributes);

    return DB::table($table)->where('id', $id)->first();
}

function appliquerMigrationUuidRestantsTest(string $method = 'up'): void
{
    $migration = require database_path('migrations/2026_11_28_020000_add_missing_uuid_columns_to_remaining_tables.php');
    $migration->{$method}();
}

it('ajoute les colonnes UUID manquantes et les remplit depuis les identifiants legacy', function (): void {
    $client = creerCibleUuidRestantTest('clients', 'client-uuid');
    $agence = creerCibleUuidRestantTest('agences', 'agence-uuid');
    $article = creerCibleUuidRestantTest('articles', 'article-uuid');
    $user = creerCibleUuidRestantTest('users', 'user-uuid');

    $locationId = DB::table('locations')->insertGetId([
        'uuid' => 'location-uuid',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $bonCommandeId = DB::table('bons_commande')->insertGetId([
        'uuid' => 'bc-uuid',
        'source_location_id' => $locationId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $factureId = DB::table('factures')->insertGetId([
        'uuid' => 'facture-uuid',
        'source_location_id' => $locationId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $livraisonId = DB::table('livraisons')->insertGetId([
        'uuid' => 'livraison-uuid',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $pointId = DB::table('livraison_points')->insertGetId([
        'uuid' => 'point-uuid',
        'livraison_id' => $livraisonId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ligneId = DB::table('lignes_livraison')->insertGetId([
        'uuid' => 'ligne-uuid',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $articlePointId = DB::table('livraison_point_articles')->insertGetId([
        'uuid' => 'article-point-uuid',
        'livraison_point_id' => $pointId,
        'ligne_livraison_id' => $ligneId,
        'article_id' => $article->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('user_presences')->insert([
        'session_hash' => 'session-1',
        'user_id' => $user->id,
    ]);

    expect(Schema::hasColumn('bons_commande', 'source_location_uuid'))->toBeFalse()
        ->and(Schema::hasColumn('livraison_point_articles', 'ligne_livraison_uuid'))->toBeFalse();

    appliquerMigrationUuidRestantsTest();

    expect(DB::table('bons_commande')->where('id', $bonCommandeId)->value('source_location_uuid'))->toBe('location-uuid')
        ->and(DB::table('factures')->where('id', $factureId)->value('source_location_uuid'))->toBe('location-uuid')
        ->and(DB::table('locations')->where('id', $locationId)->first())
        ->toMatchObject([
            'client_uuid' => $client->uuid,
            'agence_uuid' => $agence->uuid,
        ])
        ->and(DB::table('livraison_points')->where('id', $pointId)->value('livraison_uuid'))->toBe('livraison-uuid')
        ->and(DB::table('livraison_point_articles')->where('id', $articlePointId)->first())
        ->toMatchObject([
            'livraison_point_uuid' => 'point-uuid',
            'ligne_livraison_uuid' => 'ligne-uuid',
            'article_uuid' => $article->uuid,
        ])
        ->and(DB::table('user_presences')->where('session_hash', 'session-1')->value('user_uuid'))->toBe($user->uuid);
});

it('ne remplace pas les UUID déjà renseignés et reste rejouable', function (): void {
    appliquerMigrationUuidRestantsTest();

    $bonCommandeId = DB::table('bons_commande')->insertGetId([
        'uuid' => 'bc-uuid',
        'source_location_id' => 999,
        'source_location_uuid' => 'uuid-deja-present',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    appliquerMigrationUuidRestantsTest();

    expect(DB::table('bons_commande')->where('id', $bonCommandeId)->value('source_location_uuid'))
        ->toBe('uuid-deja-present');
});

it('retire les colonnes ajoutées lors du rollback', function (): void {
    appliquerMigrationUuidRestantsTest();

    expect(Schema::hasColumn('bons_commande', 'source_location_uuid'))->toBeTrue()
        ->and(Schema::hasColumn('user_presences', 'user_uuid'))->toBeTrue();

    appliquerMigrationUuidRestantsTest('down');

    expect(Schema::hasColumn('bons_commande', 'source_location_uuid'))->toBeFalse()
        ->and(Schema::hasColumn('user_presences', 'user_uuid'))->toBeFalse();
});
