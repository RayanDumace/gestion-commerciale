<?php

use App\Support\Database\LegacyForeignKey;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('normalizes legacy MySQL identifier types', function (string $dataType, string $columnType, array $expected): void {
    expect(LegacyForeignKey::resolveType($dataType, $columnType))->toBe($expected);
})->with([
    'int unsigned' => ['int', 'int(11) unsigned', ['data_type' => 'int', 'unsigned' => true, 'length' => null]],
    'int signed' => ['int', 'int(11)', ['data_type' => 'int', 'unsigned' => false, 'length' => null]],
    'bigint unsigned' => ['bigint', 'bigint unsigned', ['data_type' => 'bigint', 'unsigned' => true, 'length' => null]],
    'char uuid' => ['char', 'char(36)', ['data_type' => 'char', 'unsigned' => false, 'length' => 36]],
    'varchar' => ['varchar', 'varchar(191)', ['data_type' => 'varchar', 'unsigned' => false, 'length' => 191]],
]);

it('defines foreign key columns with the same type as the referenced id', function (): void {
    LegacyForeignKey::flushCache();

    Schema::create('legacy_reference_parents', function (Blueprint $table): void {
        $table->integer('id')->primary();
    });

    Schema::create('legacy_reference_children', function (Blueprint $table): void {
        $table->id();
        LegacyForeignKey::idColumn($table, 'parent_id', 'legacy_reference_parents');
        LegacyForeignKey::idColumn($table, 'optional_parent_id', 'legacy_reference_parents', true);
    });

    $columns = collect(Schema::getColumns('legacy_reference_children'))->keyBy('name');

    expect($columns['parent_id']['type_name'])->toBe('integer')
        ->and($columns['parent_id']['nullable'])->toBeFalse()
        ->and($columns['optional_parent_id']['type_name'])->toBe('integer')
        ->and($columns['optional_parent_id']['nullable'])->toBeTrue();
});
