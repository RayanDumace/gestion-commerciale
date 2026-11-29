<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    config()->set('import.default_commercial_uuid', null);
    config()->set('import.default_commercial_id', null);

    Schema::disableForeignKeyConstraints();
    Schema::dropAllTables();
    Schema::enableForeignKeyConstraints();

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
    });

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('proforma_id')->nullable();
        $table->string('proforma_uuid')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('commercial_uuid')->nullable();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('commercial_uuid')->nullable();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
    });

    Schema::create('sorties_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
    });

    foreach (['ligne_factures', 'lignes_livraison', 'mouvements_stock'] as $table) {
        Schema::create($table, function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('article_id')->nullable();
            $table->string('article_uuid')->nullable();
        });
    }

    Schema::create('lignes_bordereau_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('article_id');
        $table->string('article_uuid')->nullable();
    });

    Schema::create('lignes_sorties_stock', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('article_id');
        $table->string('article_uuid')->nullable();
        $table->unsignedBigInteger('sortie_stock_id');
        $table->string('sortie_stock_uuid')->nullable();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
    });

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('utilisateur_id')->nullable();
        $table->string('utilisateur_uuid')->nullable();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->unsignedBigInteger('parent_id')->nullable();
        $table->string('parent_uuid')->nullable();
    });

    Schema::create('role_permissions', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('role_id');
        $table->string('role_uuid')->nullable();
        $table->string('permission_uuid')->nullable();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->string('user_uuid')->nullable();
        $table->string('role_uuid')->nullable();
    });

    Schema::create('clotures_journalieres', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
    });

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->string('model_uuid')->nullable();
    });
});

function appliquerRepairUuidResidusTest(): void
{
    $migration = require database_path('migrations/2026_11_28_050000_repair_remaining_uuid_backfills.php');
    $migration->up();
}

it('remplit les UUID résolvables et vide les identifiants legacy caducs', function (): void {
    DB::table('commerciaux')->insert(['id' => 8, 'uuid' => 'commercial-default-uuid', 'code' => 'COM0003']);
    DB::table('proformas')->insert(['id' => 147, 'uuid' => 'proforma-147-uuid']);
    DB::table('articles')->insert(['id' => 1, 'uuid' => 'article-1-uuid']);
    DB::table('sorties_stock')->insert(['id' => 1, 'uuid' => 'sortie-1-uuid']);
    DB::table('users')->insert(['id' => 2, 'uuid' => 'user-2-uuid']);
    DB::table('roles')->insert([
        ['id' => 1, 'uuid' => 'role-1-uuid', 'parent_id' => 1, 'parent_uuid' => null],
        ['id' => 2, 'uuid' => 'role-2-uuid', 'parent_id' => 99, 'parent_uuid' => null],
    ]);
    DB::table('clotures_journalieres')->insert(['id' => 3, 'uuid' => 'cloture-3-uuid']);

    DB::table('bons_commande')->insert([
        ['id' => 1, 'proforma_id' => 147, 'proforma_uuid' => null, 'commercial_id' => 3, 'commercial_uuid' => null],
    ]);
    DB::table('facture_vente_directs')->insert([
        ['id' => 1, 'commercial_id' => 3, 'commercial_uuid' => null],
    ]);
    DB::table('ligne_factures')->insert(['id' => 1, 'article_id' => 0, 'article_uuid' => null]);
    DB::table('lignes_bordereau_livraison')->insert(['id' => 1, 'article_id' => 0, 'article_uuid' => null]);
    DB::table('lignes_sorties_stock')->insert([
        ['id' => 1, 'article_id' => 1, 'article_uuid' => null, 'sortie_stock_id' => 90, 'sortie_stock_uuid' => null],
    ]);
    DB::table('paiements')->insert([
        ['id' => 1, 'utilisateur_id' => 1, 'utilisateur_uuid' => null],
    ]);
    DB::table('role_permissions')->insert([
        ['id' => 1, 'role_id' => 1, 'role_uuid' => null],
        ['id' => 2, 'role_id' => 99, 'role_uuid' => null],
    ]);
    DB::table('user_roles')->insert([
        ['id' => 1, 'user_id' => 2, 'user_uuid' => null],
        ['id' => 2, 'user_id' => 1, 'user_uuid' => null],
    ]);
    DB::table('activity_logs')->insert([
        ['id' => 1, 'model_type' => 'App\\Models\\Commercial', 'model_id' => 3, 'model_uuid' => null],
        ['id' => 2, 'model_type' => 'App\\Models\\ClotureJournaliere', 'model_id' => 1, 'model_uuid' => null],
        ['id' => 3, 'model_type' => 'App\\Models\\User', 'model_id' => 27, 'model_uuid' => null],
        ['id' => 4, 'model_type' => 'App\\Models\\User', 'model_id' => 2, 'model_uuid' => null],
    ]);

    appliquerRepairUuidResidusTest();

    expect(DB::table('bons_commande')->where('id', 1)->first())
        ->toMatchObject([
            'proforma_id' => 147,
            'proforma_uuid' => 'proforma-147-uuid',
            'commercial_id' => 8,
            'commercial_uuid' => 'commercial-default-uuid',
        ])
        ->and(DB::table('facture_vente_directs')->where('id', 1)->first())
        ->toMatchObject([
            'commercial_id' => 8,
            'commercial_uuid' => 'commercial-default-uuid',
        ])
        ->and(DB::table('ligne_factures')->where('id', 1)->first())
        ->toMatchObject(['article_id' => null, 'article_uuid' => null])
        ->and(DB::table('lignes_bordereau_livraison')->where('id', 1)->first())
        ->toMatchObject(['article_id' => null, 'article_uuid' => null])
        ->and(DB::table('lignes_sorties_stock')->where('id', 1)->first())
        ->toMatchObject([
            'article_id' => 1,
            'article_uuid' => 'article-1-uuid',
            'sortie_stock_id' => null,
            'sortie_stock_uuid' => null,
        ])
        ->and(DB::table('paiements')->where('id', 1)->first())
        ->toMatchObject(['utilisateur_id' => null, 'utilisateur_uuid' => null])
        ->and(DB::table('roles')->where('id', 1)->first())
        ->toMatchObject(['parent_id' => 1, 'parent_uuid' => 'role-1-uuid'])
        ->and(DB::table('roles')->where('id', 2)->first())
        ->toMatchObject(['parent_id' => null, 'parent_uuid' => null])
        ->and(DB::table('role_permissions')->where('id', 1)->first())
        ->toMatchObject(['role_id' => 1, 'role_uuid' => 'role-1-uuid'])
        ->and(DB::table('role_permissions')->where('id', 2)->first())
        ->toMatchObject(['role_id' => null, 'role_uuid' => null])
        ->and(DB::table('user_roles')->where('id', 1)->first())
        ->toMatchObject(['user_id' => 2, 'user_uuid' => 'user-2-uuid'])
        ->and(DB::table('user_roles')->where('id', 2)->first())
        ->toMatchObject(['user_id' => null, 'user_uuid' => null]);

    $logs = DB::table('activity_logs')->orderBy('id')->get();

    expect($logs[0])->toMatchObject(['model_id' => 8, 'model_uuid' => 'commercial-default-uuid'])
        ->and($logs[1])->toMatchObject(['model_id' => null, 'model_uuid' => null])
        ->and($logs[2])->toMatchObject(['model_id' => null, 'model_uuid' => null])
        ->and($logs[3])->toMatchObject(['model_id' => 2, 'model_uuid' => 'user-2-uuid']);
});

it('peut être rejouée sans réintroduire les identifiants caducs', function (): void {
    DB::table('commerciaux')->insert(['id' => 8, 'uuid' => 'commercial-default-uuid', 'code' => 'COM0003']);
    DB::table('articles')->insert(['id' => 1, 'uuid' => 'article-1-uuid']);
    DB::table('ligne_factures')->insert(['id' => 1, 'article_id' => 0, 'article_uuid' => null]);

    appliquerRepairUuidResidusTest();
    appliquerRepairUuidResidusTest();

    expect(DB::table('ligne_factures')->where('id', 1)->first())
        ->toMatchObject(['article_id' => null, 'article_uuid' => null]);
});
