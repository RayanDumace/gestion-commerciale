<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

function recreateCloturesTableForMigration(): void
{
    Schema::dropIfExists('clotures_journalieres');

    Schema::create('clotures_journalieres', function (Blueprint $table): void {
        $table->id();
        $table->string('statut')->nullable();
        $table->timestamps();
    });
}

function loadCloturesJournalieresMigration(): object
{
    return require database_path('migrations/2026_11_23_000001_add_fenetre_to_clotures_journalieres_table.php');
}

test('la migration ajoute les colonnes quand la table users est absente', function (): void {
    Schema::dropIfExists('users');
    recreateCloturesTableForMigration();

    loadCloturesJournalieresMigration()->up();

    foreach (['ouverte_le', 'fermee_le', 'ouvert_par', 'ferme_par'] as $column) {
        expect(Schema::hasColumn('clotures_journalieres', $column))->toBeTrue();
    }
});

test('la migration ajoute et retire les colonnes quand la table users existe', function (): void {
    recreateCloturesTableForMigration();

    $migration = loadCloturesJournalieresMigration();
    $migration->up();

    foreach (['ouverte_le', 'fermee_le', 'ouvert_par', 'ferme_par'] as $column) {
        expect(Schema::hasColumn('clotures_journalieres', $column))->toBeTrue();
    }

    $migration->down();

    foreach (['ouverte_le', 'fermee_le', 'ouvert_par', 'ferme_par'] as $column) {
        expect(Schema::hasColumn('clotures_journalieres', $column))->toBeFalse();
    }
});
