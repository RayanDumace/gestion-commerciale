<?php

use App\Models\BordereauLivraison;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    foreach (['bordereaux_livraison', 'lignes_bordereau_livraison', 'clients'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('nom')->nullable();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('client_id')->nullable();
    });

    Schema::create('lignes_bordereau_livraison', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('bordereau_livraison_id');
    });
});

afterEach(function (): void {
    foreach (['lignes_bordereau_livraison', 'bordereaux_livraison', 'clients'] as $table) {
        Schema::dropIfExists($table);
    }
});

it('utilise les clés entières lorsque le schéma des bordereaux est legacy', function (): void {
    $bordereau = new BordereauLivraison;

    expect($bordereau->client()->getForeignKeyName())->toBe('client_id')
        ->and($bordereau->client()->getOwnerKeyName())->toBe('id')
        ->and($bordereau->articles()->getForeignKeyName())->toBe('bordereau_livraison_id')
        ->and($bordereau->articles()->getLocalKeyName())->toBe('id');
});

it('utilise les clés UUID lorsque le schéma des bordereaux est migré', function (): void {
    Schema::table('clients', fn (Blueprint $table) => $table->uuid('uuid')->nullable());
    Schema::table('bordereaux_livraison', function (Blueprint $table): void {
        $table->uuid('uuid')->nullable();
        $table->uuid('client_uuid')->nullable();
    });
    Schema::table('lignes_bordereau_livraison', function (Blueprint $table): void {
        $table->uuid('bordereau_livraison_uuid')->nullable();
    });

    $bordereau = new BordereauLivraison;

    expect($bordereau->client()->getForeignKeyName())->toBe('client_uuid')
        ->and($bordereau->client()->getOwnerKeyName())->toBe('uuid')
        ->and($bordereau->articles()->getForeignKeyName())->toBe('bordereau_livraison_uuid')
        ->and($bordereau->articles()->getLocalKeyName())->toBe('uuid');
});
