<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::dropIfExists('role_permissions');
    Schema::dropIfExists('permissions');
    Schema::dropIfExists('roles');

    Schema::create('permissions', function (Blueprint $table): void {
        $table->id();
        $table->string('name')->unique();
        $table->string('display_name')->nullable();
        $table->string('module')->nullable();
        $table->string('action')->nullable();
        $table->string('resource')->nullable();
        $table->string('description')->nullable();
        $table->text('metadata')->nullable();
        $table->boolean('is_system')->default(false);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name')->unique();
        $table->string('display_name')->nullable();
        $table->string('description')->nullable();
        $table->integer('level')->nullable();
        $table->boolean('is_system')->default(false);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('role_permissions', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('permission_id');
        $table->boolean('granted')->default(true);
        $table->timestamps();
    });
});

it('crée la permission de suivi directement dans Gestion Commerciale > Livraisons', function (): void {
    $migration = require database_path('migrations/2026_11_07_000003_add_suivi_livraisons_permission.php');
    $migration->up();

    $permission = DB::table('permissions')->where('name', 'view.suivi_livraisons')->first();
    $metadata = json_decode($permission->metadata, true);

    expect($permission->module)->toBe('gestion_commerciale')
        ->and($metadata['category'])->toBe('Gestion Commerciale')
        ->and($metadata['subcategory'])->toBe('Livraisons')
        ->and($metadata['type'])->toBe('view');
});

it('déplace une permission de suivi mal classée vers la sous-catégorie Livraisons', function (): void {
    $permissionId = DB::table('permissions')->insertGetId([
        'name' => 'view.suivi_livraisons',
        'display_name' => 'Voir le suivi de livraison',
        'module' => 'vente',
        'action' => 'view',
        'resource' => 'suivi_livraisons',
        'metadata' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_11_20_000001_move_suivi_livraisons_permission_to_livraisons.php');
    $migration->up();

    $permission = DB::table('permissions')->where('id', $permissionId)->first();
    $metadata = json_decode($permission->metadata, true);

    expect($permission->module)->toBe('gestion_commerciale')
        ->and($metadata['category'])->toBe('Gestion Commerciale')
        ->and($metadata['subcategory'])->toBe('Livraisons')
        ->and($metadata['menu_path'])->toBe('Gestion Commerciale > Livraisons > Voir le suivi de livraison');
});
