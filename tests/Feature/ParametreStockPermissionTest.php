<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('déplace les permissions de conditionnement vers Gestion de Stock > Paramètre stock', function (): void {
    $permissionId = DB::table('permissions')->insertGetId([
        'name' => 'view.conditionnement',
        'display_name' => 'Voir Conditionnement',
        'module' => 'parametrage',
        'action' => 'view',
        'resource' => 'conditionnement',
        'metadata' => json_encode([
            'category' => 'Paramétrage',
            'subcategory' => 'Configurations de stocks',
            'menu_path' => 'Paramétrage > Configurations de stocks > Voir Conditionnement',
        ]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_12_07_000001_move_conditionnement_permissions_to_parametre_stock.php');
    $migration->up();

    $permission = DB::table('permissions')->where('id', $permissionId)->first();
    $metadata = json_decode((string) $permission->metadata, true);

    expect($permission->module)->toBe('gestion_stock')
        ->and($metadata['category'])->toBe('Gestion de Stock')
        ->and($metadata['subcategory'])->toBe('Paramètre stock')
        ->and($metadata['type'])->toBe('view')
        ->and($metadata['menu_path'])->toBe('Gestion de Stock > Paramètre stock > Voir Conditionnement');
});

it('restaure les permissions de conditionnement dans Paramétrage lors du rollback', function (): void {
    $permissionId = DB::table('permissions')->insertGetId([
        'name' => 'create.conditionnement',
        'display_name' => 'Créer Conditionnement',
        'module' => 'gestion_stock',
        'action' => 'create',
        'resource' => 'conditionnement',
        'metadata' => json_encode([
            'category' => 'Gestion de Stock',
            'subcategory' => 'Paramètre stock',
            'menu_path' => 'Gestion de Stock > Paramètre stock > Créer Conditionnement',
        ]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_12_07_000001_move_conditionnement_permissions_to_parametre_stock.php');
    $migration->down();

    $permission = DB::table('permissions')->where('id', $permissionId)->first();
    $metadata = json_decode((string) $permission->metadata, true);

    expect($permission->module)->toBe('parametrage')
        ->and($metadata['category'])->toBe('Paramétrage')
        ->and($metadata['subcategory'])->toBe('Configurations de stocks');
});
