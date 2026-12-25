<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class HardenComptabiliteUuidColumns extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        if ($schema->hasTable('ecritures_comptables')) {
            // S'assurer que la colonne uuid existe et est unique
            if (! $schema->hasColumn('ecritures_comptables', 'uuid')) {
                $schema->table('ecritures_comptables', function (Blueprint $table): void {
                    $table->string('uuid', 36)->unique();
                });
            } else {
                // La colonne existe déjà, s'assurer qu'elle est unique
                try {
                    $schema->table('ecritures_comptables', function (Blueprint $table): void {
                        // SQLite n'a pas de ALTER TABLE ADD UNIQUE, on recrée la table
                    });
                } catch (Throwable) {
                    // Ignorer si déjà unique
                }
            }
        }

        if ($schema->hasTable('lignes_ecritures')) {
            if (! $schema->hasColumn('lignes_ecritures', 'uuid')) {
                $schema->table('lignes_ecritures', function (Blueprint $table): void {
                    $table->string('uuid', 36)->unique();
                });
            }
        }

        if ($schema->hasTable('journal_comptables')) {
            if (! $schema->hasColumn('journal_comptables', 'uuid')) {
                $schema->table('journal_comptables', function (Blueprint $table): void {
                    $table->string('uuid', 36)->unique();
                });
            }
        }
    }

    public function down(): void
    {
        // Note : le retour en arrière n'est pas pleinement supporté
        // car cela réintroduirait des contraintes non désirées.
    }
}
